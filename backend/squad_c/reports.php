<?php

require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

function getRevenueByTrain($startDate = null, $endDate = null) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'error' => 'Database connection failed'];
    }
    
    $query = "SELECT 
                t.TrainNumber,
                t.TrainName,
                t.TrainType,
                COUNT(DISTINCT b.BookingID) AS TotalBookings,
                SUM(CASE WHEN b.BookingStatus = 'Confirmed' THEN 1 ELSE 0 END) AS ConfirmedBookings,
                SUM(CASE WHEN b.BookingStatus = 'Cancelled' THEN 1 ELSE 0 END) AS CancelledBookings,
                SUM(CASE WHEN b.BookingStatus = 'Confirmed' THEN b.TotalFare ELSE 0 END) AS TotalRevenue,
                AVG(CASE WHEN b.BookingStatus = 'Confirmed' THEN b.TotalFare ELSE NULL END) AS AverageFare,
                MIN(b.TravelDate) AS FirstBookingDate,
                MAX(b.TravelDate) AS LastBookingDate
              FROM TRAIN t
              LEFT JOIN SCHEDULE s ON t.TrainID = s.TrainID
              LEFT JOIN BOOKING b ON s.ScheduleID = b.ScheduleID";
    
    if ($startDate && $endDate) {
        $query .= " WHERE b.TravelDate BETWEEN ? AND ?";
    }
    
    $query .= " GROUP BY t.TrainID, t.TrainNumber, t.TrainName, t.TrainType
                ORDER BY TotalRevenue DESC";
    
    try {
        if ($startDate && $endDate) {
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ss", $startDate, $endDate);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query($query);
        }
        
        if (!$result) {
            throw new Exception("Query failed: " . $conn->error);
        }
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        
        closeDBConnection($conn);
        
        return [
            'success' => true,
            'data' => $data
        ];
        
    } catch (Exception $e) {
        closeDBConnection($conn);
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function getOccupancyReport($scheduleID = null, $travelDate = null) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'error' => 'Database connection failed'];
    }
    
    $query = "SELECT 
                s.ScheduleID,
                t.TrainNumber,
                t.TrainName,
                sa.TravelDate,
                sa.SeatClass,
                sa.TotalSeats,
                sa.BookedSeats,
                sa.AvailableSeats,
                ROUND((sa.BookedSeats / sa.TotalSeats) * 100, 2) AS OccupancyPercentage
              FROM SEAT_AVAILABILITY sa
              JOIN SCHEDULE s ON sa.ScheduleID = s.ScheduleID
              JOIN TRAIN t ON s.TrainID = t.TrainID
              WHERE 1=1";
    
    $params = [];
    $types = "";
    
    if ($scheduleID) {
        $query .= " AND s.ScheduleID = ?";
        $params[] = $scheduleID;
        $types .= "i";
    }
    
    if ($travelDate) {
        $query .= " AND sa.TravelDate = ?";
        $params[] = $travelDate;
        $types .= "s";
    }
    
    $query .= " ORDER BY sa.TravelDate DESC, s.ScheduleID, sa.SeatClass";
    
    try {
        if (!empty($params)) {
            $stmt = $conn->prepare($query);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query($query);
        }
        
        if (!$result) {
            throw new Exception("Query failed: " . $conn->error);
        }
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        
        closeDBConnection($conn);
        
        return [
            'success' => true,
            'data' => $data
        ];
        
    } catch (Exception $e) {
        closeDBConnection($conn);
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function getPassengerBookingHistory($passengerID) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'error' => 'Database connection failed'];
    }
    
    $query = "SELECT 
                b.BookingID,
                b.BookingReference,
                b.TravelDate,
                b.BookingDateTime,
                b.BookingStatus,
                t.TrainNumber,
                t.TrainName,
                src.StationName AS BoardingStation,
                src.StationCode AS BoardingCode,
                dest.StationName AS AlightingStation,
                dest.StationCode AS AlightingCode,
                s.DepartureTime,
                s.ArrivalTime,
                b.SeatClass,
                b.SeatNumber,
                b.TotalFare,
                p.PaymentStatus,
                p.PaymentMethod,
                p.PaymentDateTime
              FROM BOOKING b
              JOIN SCHEDULE s ON b.ScheduleID = s.ScheduleID
              JOIN TRAIN t ON s.TrainID = t.TrainID
              JOIN STATION src ON b.BoardingStationID = src.StationID
              JOIN STATION dest ON b.AlightingStationID = dest.StationID
              LEFT JOIN PAYMENT p ON b.BookingID = p.BookingID
              WHERE b.PassengerID = ?
              ORDER BY b.TravelDate DESC, b.BookingDateTime DESC";
    
    try {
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
        closeDBConnection($conn);
        
        return [
            'success' => true,
            'count' => count($bookings),
            'data' => $bookings
        ];
        
    } catch (Exception $e) {
        closeDBConnection($conn);
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function getPopularRoutes($limit = 10) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'error' => 'Database connection failed'];
    }
    
    $query = "SELECT 
                r.RouteID,
                r.RouteName,
                src.StationName AS SourceStation,
                dest.StationName AS DestinationStation,
                r.TotalDistance,
                COUNT(b.BookingID) AS TotalBookings,
                SUM(b.TotalFare) AS TotalRevenue,
                AVG(b.TotalFare) AS AverageFare
              FROM ROUTE r
              JOIN STATION src ON r.StartStationID = src.StationID
              JOIN STATION dest ON r.EndStationID = dest.StationID
              JOIN SCHEDULE s ON r.RouteID = s.RouteID
              JOIN BOOKING b ON s.ScheduleID = b.ScheduleID
              WHERE b.BookingStatus = 'Confirmed'
              GROUP BY r.RouteID, r.RouteName, src.StationName, dest.StationName, r.TotalDistance
              ORDER BY TotalBookings DESC
              LIMIT ?";
    
    try {
        $stmt = $conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception("Query preparation failed: " . $conn->error);
        }
        
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $routes = [];
        while ($row = $result->fetch_assoc()) {
            $routes[] = $row;
        }
        
        $stmt->close();
        closeDBConnection($conn);
        
        return [
            'success' => true,
            'data' => $routes
        ];
        
    } catch (Exception $e) {
        closeDBConnection($conn);
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function getDailyBookingSummary($date = null) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return ['success' => false, 'error' => 'Database connection failed'];
    }
    
    $date = $date ?? date('Y-m-d');
    
    $query = "SELECT 
                DATE(b.BookingDateTime) as BookingDate,
                COUNT(*) as TotalBookings,
                SUM(CASE WHEN b.BookingStatus = 'Confirmed' THEN 1 ELSE 0 END) as Confirmed,
                SUM(CASE WHEN b.BookingStatus = 'Cancelled' THEN 1 ELSE 0 END) as Cancelled,
                SUM(CASE WHEN b.BookingStatus = 'Pending' THEN 1 ELSE 0 END) as Pending,
                SUM(b.TotalFare) as TotalRevenue
              FROM BOOKING b
              WHERE DATE(b.BookingDateTime) = ?
              GROUP BY DATE(b.BookingDateTime)";
    
    try {
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $date);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $data = $result->fetch_assoc();
        
        $stmt->close();
        closeDBConnection($conn);
        
        return [
            'success' => true,
            'data' => $data ?? [
                'BookingDate' => $date,
                'TotalBookings' => 0,
                'Confirmed' => 0,
                'Cancelled' => 0,
                'Pending' => 0,
                'TotalRevenue' => 0
            ]
        ];
        
    } catch (Exception $e) {
        closeDBConnection($conn);
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'revenue':
        case 'revenue_by_train':
            $startDate = $_GET['start_date'] ?? null;
            $endDate = $_GET['end_date'] ?? null;
            $response = getRevenueByTrain($startDate, $endDate);
            break;
            
        case 'occupancy':
        case 'occupancy_report':
            $scheduleID = $_GET['schedule_id'] ?? null;
            $travelDate = $_GET['travel_date'] ?? null;
            $response = getOccupancyReport($scheduleID, $travelDate);
            break;
            
        case 'booking_history':
            $passengerID = $_GET['passenger_id'] ?? 0;
            $response = getPassengerBookingHistory($passengerID);
            break;
            
        case 'popular_routes':
            $limit = $_GET['limit'] ?? 10;
            $response = getPopularRoutes($limit);
            break;
            
        case 'daily_summary':
            $date = $_GET['date'] ?? null;
            $response = getDailyBookingSummary($date);
            break;
            
        default:
            $response = [
                'success' => false,
                'error' => 'Invalid action. Available actions: revenue, occupancy, booking_history, popular_routes, daily_summary'
            ];
    }
    
    echo json_encode($response);
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Only GET requests are supported'
    ]);
}
?>
