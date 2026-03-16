<?php

require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function createBooking($data) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [
            'success' => false,
            'error' => 'Database connection failed'
        ];
    }
    
    try {
        
        $conn->begin_transaction(MYSQLI_TRANS_START_READ_WRITE);
        
        $passengerID = $data['passenger_id'] ?? null;
        $scheduleID = $data['schedule_id'] ?? null;
        $boardingStationID = $data['boarding_station_id'] ?? null;
        $alightingStationID = $data['alighting_station_id'] ?? null;
        $travelDate = $data['travel_date'] ?? null;
        $seatClass = $data['seat_class'] ?? null;
        $seatNumber = $data['seat_number'] ?? null;
        
        if (!$passengerID || !$scheduleID || !$boardingStationID || !$alightingStationID || !$travelDate || !$seatClass) {
            throw new Exception("Missing required booking information");
        }
        
        $checkSeatQuery = "SELECT AvailabilityID, AvailableSeats, BookedSeats, TotalSeats 
                          FROM SEAT_AVAILABILITY 
                          WHERE ScheduleID = ? 
                            AND TravelDate = ? 
                            AND SeatClass = ? 
                          FOR UPDATE"; 
        
        $stmt = $conn->prepare($checkSeatQuery);
        if (!$stmt) {
            throw new Exception("Failed to prepare seat check query: " . $conn->error);
        }
        
        $stmt->bind_param("iss", $scheduleID, $travelDate, $seatClass);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            
            $initResult = initializeSeatAvailability($conn, $scheduleID, $travelDate, $seatClass);
            if (!$initResult['success']) {
                throw new Exception("No seat availability record found for this schedule");
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                throw new Exception("Failed to initialize seat availability");
            }
        }
        
        $availability = $result->fetch_assoc();
        $stmt->close();
        
        if ($availability['AvailableSeats'] <= 0) {
            throw new Exception("No seats available for this class");
        }
        
        $availabilityID = $availability['AvailabilityID'];
        
        $routeQuery = "SELECT RouteID FROM SCHEDULE WHERE ScheduleID = ?";
        $stmt = $conn->prepare($routeQuery);
        $stmt->bind_param("i", $scheduleID);
        $stmt->execute();
        $routeResult = $stmt->get_result()->fetch_assoc();
        $routeID = $routeResult['RouteID'];
        $stmt->close();
        
        $fareQuery = "SELECT BaseFare FROM FARE 
                      WHERE RouteID = ? AND SeatClass = ? AND Status = 'Active'
                      AND CURDATE() BETWEEN ValidFrom AND IFNULL(ValidUntil, '2099-12-31')
                      LIMIT 1";
        $stmt = $conn->prepare($fareQuery);
        $stmt->bind_param("is", $routeID, $seatClass);
        $stmt->execute();
        $fareResult = $stmt->get_result();
        
        if ($fareResult->num_rows > 0) {
            $fareRow = $fareResult->fetch_assoc();
            $totalFare = $fareRow['BaseFare'];
        } else {
            
            $totalFare = 100.00;
        }
        $stmt->close();
        
        if (!$seatNumber) {
            $seatNumber = generateSeatNumber($seatClass, $availability['BookedSeats'] + 1);
        }
        
        $bookingReference = generateBookingReference();
        
        $insertBookingQuery = "INSERT INTO BOOKING 
            (BookingReference, PassengerID, ScheduleID, BoardingStationID, AlightingStationID, 
             TravelDate, SeatClass, SeatNumber, TotalFare, BookingStatus)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Confirmed')";
        
        $stmt = $conn->prepare($insertBookingQuery);
        if (!$stmt) {
            throw new Exception("Failed to prepare booking insert: " . $conn->error);
        }
        
        $stmt->bind_param("siiiisssd", 
            $bookingReference, $passengerID, $scheduleID, $boardingStationID, 
            $alightingStationID, $travelDate, $seatClass, 
            $seatNumber, $totalFare
        );
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to create booking: " . $stmt->error);
        }
        
        $bookingID = $conn->insert_id;
        $stmt->close();
        
        $updateSeatQuery = "UPDATE SEAT_AVAILABILITY 
                           SET AvailableSeats = AvailableSeats - 1, 
                               BookedSeats = BookedSeats + 1 
                           WHERE AvailabilityID = ? AND AvailableSeats > 0";
        
        $stmt = $conn->prepare($updateSeatQuery);
        $stmt->bind_param("i", $availabilityID);
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to update seat availability: " . $stmt->error);
        }
        
        if ($stmt->affected_rows === 0) {
            throw new Exception("Seat became unavailable during booking process");
        }
        
        $stmt->close();
        
        $conn->commit();
        
        return [
            'success' => true,
            'message' => 'Booking created successfully',
            'data' => [
                'booking_id' => $bookingID,
                'booking_reference' => $bookingReference,
                'total_fare' => $totalFare,
                'seat_number' => $seatNumber,
                'seat_class' => $seatClass
            ]
        ];
        
    } catch (Exception $e) {
        
        if (isset($conn)) {
            $conn->rollback();
        }
        
        return [
            'success' => false,
            'error' => $e->getMessage(),
            'error_code' => 'BOOKING_FAILED'
        ];
        
    } finally {
        closeDBConnection($conn);
    }
}

function initializeSeatAvailability($conn, $scheduleID, $travelDate, $seatClass) {
    try {
        
        $query = "SELECT t.FirstClassSeats, t.SecondClassSeats, t.ThirdClassSeats 
                  FROM SCHEDULE s 
                  JOIN TRAIN t ON s.TrainID = t.TrainID 
                  WHERE s.ScheduleID = ?";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $scheduleID);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return ['success' => false, 'error' => 'Schedule not found'];
        }
        
        $train = $result->fetch_assoc();
        $stmt->close();
        
        $seatCount = 0;
        switch ($seatClass) {
            case 'First':
                $seatCount = $train['FirstClassSeats'];
                break;
            case 'Second':
                $seatCount = $train['SecondClassSeats'];
                break;
            case 'Third':
                $seatCount = $train['ThirdClassSeats'];
                break;
        }
        
        if ($seatCount <= 0) {
            return ['success' => false, 'error' => 'No seats available for this class'];
        }
        
        $insertQuery = "INSERT INTO SEAT_AVAILABILITY 
                        (ScheduleID, TravelDate, SeatClass, TotalSeats, AvailableSeats, BookedSeats)
                        VALUES (?, ?, ?, ?, ?, 0)
                        ON DUPLICATE KEY UPDATE AvailabilityID = AvailabilityID";
        
        $stmt = $conn->prepare($insertQuery);
        $stmt->bind_param("issii", $scheduleID, $travelDate, $seatClass, $seatCount, $seatCount);
        $stmt->execute();
        $stmt->close();
        
        return ['success' => true];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function generateBookingReference() {
    return 'BK' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function generateSeatNumber($seatClass, $sequence) {
    $prefix = substr($seatClass, 0, 1); 
    $row = ceil($sequence / 4);
    $seat = chr(65 + (($sequence - 1) % 4)); 
    return $prefix . $row . $seat;
}

function cancelBooking($bookingID, $passengerID) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'error' => 'Database connection failed'];
    }
    
    try {
        
        $conn->begin_transaction();
        
        $verifyQuery = "SELECT BookingID, BookingStatus, ScheduleID, TravelDate, SeatClass 
                       FROM BOOKING 
                       WHERE BookingID = ? AND PassengerID = ? 
                       FOR UPDATE";
        
        $stmt = $conn->prepare($verifyQuery);
        $stmt->bind_param("ii", $bookingID, $passengerID);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("Booking not found or unauthorized");
        }
        
        $booking = $result->fetch_assoc();
        $stmt->close();
        
        if ($booking['BookingStatus'] === 'Cancelled') {
            throw new Exception("Booking already cancelled");
        }
        
        $cancelQuery = "UPDATE BOOKING 
                       SET BookingStatus = 'Cancelled' 
                       WHERE BookingID = ?";
        
        $stmt = $conn->prepare($cancelQuery);
        $stmt->bind_param("i", $bookingID);
        $stmt->execute();
        $stmt->close();
        
        $updateSeatQuery = "UPDATE SEAT_AVAILABILITY 
                           SET AvailableSeats = AvailableSeats + 1, 
                               BookedSeats = BookedSeats - 1 
                           WHERE ScheduleID = ? 
                             AND TravelDate = ? 
                             AND SeatClass = ?
                             AND BookedSeats > 0";
        
        $stmt = $conn->prepare($updateSeatQuery);
        $stmt->bind_param("iss", $booking['ScheduleID'], $booking['TravelDate'], $booking['SeatClass']);
        $stmt->execute();
        $stmt->close();
        
        $conn->commit();
        
        return [
            'success' => true,
            'message' => 'Booking cancelled successfully'
        ];
        
    } catch (Exception $e) {
        
        if (isset($conn)) {
            $conn->rollback();
        }
        
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
        
    } finally {
        closeDBConnection($conn);
    }
}

function getUserBookings($passengerID) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'error' => 'Database connection failed'];
    }
    
    try {
        $query = "SELECT 
                    b.BookingID, 
                    b.BookingReference, 
                    b.TravelDate, 
                    b.BookingStatus as Status, 
                    b.TotalFare, 
                    b.SeatClass,
                    b.SeatNumber,
                    b.BookingDateTime,
                    t.TrainName, 
                    t.TrainNumber,
                    s1.StationName as SourceStation, 
                    s2.StationName as DestinationStation,
                    sch.DepartureTime,
                    sch.ArrivalTime
                  FROM BOOKING b
                  JOIN SCHEDULE sch ON b.ScheduleID = sch.ScheduleID
                  JOIN TRAIN t ON sch.TrainID = t.TrainID
                  JOIN STATION s1 ON b.BoardingStationID = s1.StationID
                  JOIN STATION s2 ON b.AlightingStationID = s2.StationID
                  WHERE b.PassengerID = ?
                  ORDER BY b.TravelDate DESC, b.BookingDateTime DESC";
                  
        $stmt = $conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception("Query preparation failed: " . $conn->error);
        }
        
        $stmt->bind_param("i", $passengerID);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $bookings = [];
        while ($row = $result->fetch_assoc()) {
            $bookings[] = $row;
        }
        
        $stmt->close();
        
        return [
            'success' => true,
            'data' => $bookings
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    } finally {
        closeDBConnection($conn);
    }
}

function getBookingDetails($bookingID) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'error' => 'Database connection failed'];
    }
    
    try {
        $query = "SELECT 
                    b.*, 
                    t.TrainName, 
                    t.TrainNumber,
                    s1.StationName as SourceStation, 
                    s2.StationName as DestinationStation,
                    sch.DepartureTime,
                    sch.ArrivalTime,
                    p.PaymentStatus,
                    p.PaymentMethod,
                    p.Amount as PaymentAmount
                  FROM BOOKING b
                  JOIN SCHEDULE sch ON b.ScheduleID = sch.ScheduleID
                  JOIN TRAIN t ON sch.TrainID = t.TrainID
                  JOIN STATION s1 ON b.BoardingStationID = s1.StationID
                  JOIN STATION s2 ON b.AlightingStationID = s2.StationID
                  LEFT JOIN PAYMENT p ON b.BookingID = p.BookingID
                  WHERE b.BookingID = ?";
                  
        $stmt = $conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception("Query preparation failed: " . $conn->error);
        }
        
        $stmt->bind_param("i", $bookingID);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("Booking not found");
        }
        
        return [
            'success' => true,
            'data' => $result->fetch_assoc()
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    } finally {
        closeDBConnection($conn);
    }
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (strpos($contentType, 'application/json') !== false) {
    $jsonData = json_decode(file_get_contents('php://input'), true);
    if ($jsonData) {
        $_POST = array_merge($_POST, $jsonData);
    }
}

if ($method === 'POST') {
    switch ($action) {
        case 'create':
        case 'create_booking':
            $response = createBooking($_POST);
            break;
            
        case 'cancel':
        case 'cancel_booking':
            $bookingID = $_POST['bookingID'] ?? $_POST['booking_id'] ?? 0;
            $passengerID = $_SESSION['user_id'] ?? $_POST['passenger_id'] ?? 0;
            $response = cancelBooking($bookingID, $passengerID);
            break;
            
        default:
            $response = [
                'success' => false,
                'error' => 'Invalid POST action: ' . $action
            ];
    }
} elseif ($method === 'GET') {
    switch ($action) {
        case 'list':
            $passengerID = $_SESSION['user_id'] ?? $_GET['passenger_id'] ?? 0;
            if (!$passengerID) {
                $response = ['success' => false, 'error' => 'User not authenticated'];
            } else {
                $response = getUserBookings($passengerID);
            }
            break;
            
        case 'get':
            $bookingID = $_GET['id'] ?? 0;
            $response = getBookingDetails($bookingID);
            break;
            
        default:
            $response = [
                'success' => false,
                'error' => 'Invalid GET action: ' . $action
            ];
    }
} else {
    $response = [
        'success' => false,
        'error' => 'Invalid request method'
    ];
}

echo json_encode($response);
?>
