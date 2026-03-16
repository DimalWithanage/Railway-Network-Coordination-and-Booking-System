<?php

require_once '../../config/database.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';
$conn = getDBConnection();

try {
    switch ($method) {
        case 'GET':
            if ($action === 'list') {
                getAllSchedules($conn);
            } elseif ($action === 'get' && isset($_GET['id'])) {
                getScheduleById($conn, $_GET['id']);
            } elseif ($action === 'by_train' && isset($_GET['train_id'])) {
                getSchedulesByTrain($conn, $_GET['train_id']);
            } elseif ($action === 'active') {
                getActiveSchedules($conn);
            } else {
                getAllSchedules($conn);
            }
            break;

        case 'POST':
            if ($action === 'create') {
                createSchedule($conn);
            }
            break;

        case 'PUT':
            if ($action === 'update') {
                updateSchedule($conn);
            }
            break;

        case 'DELETE':
            if ($action === 'delete' && isset($_GET['id'])) {
                deleteSchedule($conn, $_GET['id']);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

$conn->close();

function getAllSchedules($conn) {
    $sql = "SELECT s.*, 
                   t.TrainNumber, t.TrainName, t.TrainType,
                   r.RouteName, 
                   st1.StationName as StartStation,
                   st2.StationName as EndStation
            FROM SCHEDULE s
            INNER JOIN TRAIN t ON s.TrainID = t.TrainID
            INNER JOIN ROUTE r ON s.RouteID = r.RouteID
            INNER JOIN STATION st1 ON r.StartStationID = st1.StationID
            INNER JOIN STATION st2 ON r.EndStationID = st2.StationID
            ORDER BY s.DepartureTime DESC";

    $result = $conn->query($sql);

    $schedules = [];
    while ($row = $result->fetch_assoc()) {
        $schedules[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $schedules
    ]);
}

function getScheduleById($conn, $id) {
    $sql = "SELECT s.*, 
                   t.TrainNumber, t.TrainName, t.TrainType, t.TotalSeats,
                   t.FirstClassSeats, t.SecondClassSeats, t.ThirdClassSeats,
                   r.RouteName, r.TotalDistance,
                   st1.StationName as StartStation, st1.StationCode as StartCode,
                   st2.StationName as EndStation, st2.StationCode as EndCode
            FROM SCHEDULE s
            INNER JOIN TRAIN t ON s.TrainID = t.TrainID
            INNER JOIN ROUTE r ON s.RouteID = r.RouteID
            INNER JOIN STATION st1 ON r.StartStationID = st1.StationID
            INNER JOIN STATION st2 ON r.EndStationID = st2.StationID
            WHERE s.ScheduleID = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode([
            'success' => true,
            'data' => $result->fetch_assoc()
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Schedule not found']);
    }
}

function getSchedulesByTrain($conn, $trainId) {
    $sql = "SELECT s.*, r.RouteName,
                   st1.StationName as StartStation,
                   st2.StationName as EndStation
            FROM SCHEDULE s
            INNER JOIN ROUTE r ON s.RouteID = r.RouteID
            INNER JOIN STATION st1 ON r.StartStationID = st1.StationID
            INNER JOIN STATION st2 ON r.EndStationID = st2.StationID
            WHERE s.TrainID = ?
            ORDER BY s.DepartureTime";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $trainId);
    $stmt->execute();
    $result = $stmt->get_result();

    $schedules = [];
    while ($row = $result->fetch_assoc()) {
        $schedules[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $schedules
    ]);
}

function getActiveSchedules($conn) {
    $sql = "SELECT s.*, 
                   t.TrainNumber, t.TrainName,
                   r.RouteName,
                   st1.StationName as StartStation,
                   st2.StationName as EndStation
            FROM SCHEDULE s
            INNER JOIN TRAIN t ON s.TrainID = t.TrainID
            INNER JOIN ROUTE r ON s.RouteID = r.RouteID
            INNER JOIN STATION st1 ON r.StartStationID = st1.StationID
            INNER JOIN STATION st2 ON r.EndStationID = st2.StationID
            WHERE s.Status = 'Active' 
            AND (s.ValidUntil IS NULL OR s.ValidUntil >= CURDATE())
            ORDER BY s.DepartureTime";

    $result = $conn->query($sql);

    $schedules = [];
    while ($row = $result->fetch_assoc()) {
        $schedules[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $schedules
    ]);
}

function createSchedule($conn) {
    $input = json_decode(file_get_contents('php://input'), true);

    $required = ['TrainID', 'RouteID', 'DepartureTime', 'ArrivalTime', 'ValidFrom', 'DaysOfWeek'];
    foreach ($required as $field) {
        if (!isset($input[$field])) {
            http_response_code(400);
            echo json_encode(['error' => "Field {$field} is required"]);
            return;
        }
    }

    $conn->begin_transaction();

    try {
        $sql = "INSERT INTO SCHEDULE (
                    ScheduleCode, TrainID, RouteID, DepartureTime, ArrivalTime,
                    ValidFrom, ValidUntil, DaysOfWeek, Status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "siissssss",
            $input['ScheduleCode'] ?? null,
            $input['TrainID'],
            $input['RouteID'],
            $input['DepartureTime'],
            $input['ArrivalTime'],
            $input['ValidFrom'],
            $input['ValidUntil'] ?? null,
            $input['DaysOfWeek'],
            $input['Status'] ?? 'Active'
        );

        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }

        $scheduleId = $conn->insert_id;

        $trainSql = "SELECT FirstClassSeats, SecondClassSeats, ThirdClassSeats 
                     FROM TRAIN WHERE TrainID = ?";
        $trainStmt = $conn->prepare($trainSql);
        $trainStmt->bind_param("i", $input['TrainID']);
        $trainStmt->execute();
        $train = $trainStmt->get_result()->fetch_assoc();

        $validFrom = new DateTime($input['ValidFrom']);
        $validUntil = isset($input['ValidUntil']) ? new DateTime($input['ValidUntil']) : (clone $validFrom)->modify('+30 days');
        
        $daysOfWeek = explode(',', $input['DaysOfWeek']);
        
        $currentDate = clone $validFrom;
        while ($currentDate <= $validUntil) {
            $dayOfWeek = $currentDate->format('w'); 
            
            if (in_array($dayOfWeek, $daysOfWeek)) {
                
                $classes = [
                    'First' => $train['FirstClassSeats'],
                    'Second' => $train['SecondClassSeats'],
                    'Third' => $train['ThirdClassSeats']
                ];

                foreach ($classes as $class => $seatCount) {
                    if ($seatCount > 0) {
                        $seatSql = "INSERT INTO SEAT_AVAILABILITY 
                                    (ScheduleID, TravelDate, SeatClass, TotalSeats, AvailableSeats, BookedSeats)
                                    VALUES (?, ?, ?, ?, ?, 0)";
                        $seatStmt = $conn->prepare($seatSql);
                        $dateStr = $currentDate->format('Y-m-d');
                        $seatStmt->bind_param("issii", $scheduleId, $dateStr, $class, $seatCount, $seatCount);
                        $seatStmt->execute();
                    }
                }
            }
            
            $currentDate->modify('+1 day');
        }

        $conn->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Schedule created successfully',
            'scheduleId' => $scheduleId
        ]);
    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create schedule: ' . $e->getMessage()]);
    }
}

function updateSchedule($conn) {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['ScheduleID'])) {
        http_response_code(400);
        echo json_encode(['error' => 'ScheduleID is required']);
        return;
    }

    $conn->begin_transaction();

    try {
        $sql = "UPDATE SCHEDULE SET 
                    ScheduleCode = ?, TrainID = ?, RouteID = ?, 
                    DepartureTime = ?, ArrivalTime = ?, ValidFrom = ?, 
                    ValidUntil = ?, DaysOfWeek = ?, Status = ?
                WHERE ScheduleID = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "siissssssi",
            $input['ScheduleCode'],
            $input['TrainID'],
            $input['RouteID'],
            $input['DepartureTime'],
            $input['ArrivalTime'],
            $input['ValidFrom'],
            $input['ValidUntil'],
            $input['DaysOfWeek'],
            $input['Status'],
            $input['ScheduleID']
        );

        if ($stmt->execute()) {
            $conn->commit();
            echo json_encode([
                'success' => true,
                'message' => 'Schedule updated successfully'
            ]);
        } else {
            throw new Exception($stmt->error);
        }
    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update schedule: ' . $e->getMessage()]);
    }
}

function deleteSchedule($conn, $id) {
    
    $checkSql = "SELECT COUNT(*) as count FROM BOOKING WHERE ScheduleID = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("i", $id);
    $checkStmt->execute();
    $count = $checkStmt->get_result()->fetch_assoc()['count'];

    if ($count > 0) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Cannot delete schedule. It has existing bookings.'
        ]);
        return;
    }

    $sql = "UPDATE SCHEDULE SET Status = 'Cancelled' WHERE ScheduleID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Schedule deleted successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to delete schedule']);
    }
}
?>
