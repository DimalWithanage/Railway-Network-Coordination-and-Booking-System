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
                getAllTrains($conn);
            } elseif ($action === 'get' && isset($_GET['id'])) {
                getTrainById($conn, $_GET['id']);
            } elseif ($action === 'search') {
                searchTrains($conn);
            } else {
                getAllTrains($conn);
            }
            break;

        case 'POST':
            if ($action === 'create') {
                createTrain($conn);
            }
            break;

        case 'PUT':
            if ($action === 'update') {
                updateTrain($conn);
            }
            break;

        case 'DELETE':
            if ($action === 'delete' && isset($_GET['id'])) {
                deleteTrain($conn, $_GET['id']);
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

function getAllTrains($conn) {
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
    $offset = ($page - 1) * $limit;

    $countSql = "SELECT COUNT(*) as total FROM TRAIN";
    $countResult = $conn->query($countSql);
    $total = $countResult->fetch_assoc()['total'];

    $sql = "SELECT TrainID, TrainNumber, TrainName, TrainType, 
                   TotalSeats, FirstClassSeats, SecondClassSeats, ThirdClassSeats,
                   HasAC, HasSleeper, Status, CreatedAt
            FROM TRAIN 
            ORDER BY TrainID DESC 
            LIMIT ? OFFSET ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();

    $trains = [];
    while ($row = $result->fetch_assoc()) {
        $trains[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $trains,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => ceil($total / $limit)
        ]
    ]);
}

function getTrainById($conn, $id) {
    $sql = "SELECT * FROM TRAIN WHERE TrainID = ?";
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
        echo json_encode(['error' => 'Train not found']);
    }
}

function searchTrains($conn) {
    $query = isset($_GET['q']) ? $_GET['q'] : '';
    $type = isset($_GET['type']) ? $_GET['type'] : '';

    $sql = "SELECT * FROM TRAIN WHERE 1=1";
    $params = [];
    $types = "";

    if (!empty($query)) {
        $sql .= " AND (TrainNumber LIKE ? OR TrainName LIKE ?)";
        $searchTerm = "%{$query}%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $types .= "ss";
    }

    if (!empty($type)) {
        $sql .= " AND TrainType = ?";
        $params[] = $type;
        $types .= "s";
    }

    $sql .= " ORDER BY TrainName";

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $trains = [];
    while ($row = $result->fetch_assoc()) {
        $trains[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $trains
    ]);
}

function createTrain($conn) {
    
    $input = json_decode(file_get_contents('php://input'), true);

    $required = ['TrainNumber', 'TrainName', 'TrainType', 'TotalSeats'];
    foreach ($required as $field) {
        if (!isset($input[$field])) {
            http_response_code(400);
            echo json_encode(['error' => "Field {$field} is required"]);
            return;
        }
    }

    $conn->begin_transaction();

    try {
        $sql = "INSERT INTO TRAIN (
                    TrainNumber, TrainName, TrainType, TotalSeats,
                    FirstClassSeats, SecondClassSeats, ThirdClassSeats,
                    HasAC, HasSleeper, Status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssiiiiiis",
            $input['TrainNumber'],
            $input['TrainName'],
            $input['TrainType'],
            $input['TotalSeats'],
            $input['FirstClassSeats'] ?? 0,
            $input['SecondClassSeats'] ?? 0,
            $input['ThirdClassSeats'] ?? 0,
            $input['HasAC'] ?? 0,
            $input['HasSleeper'] ?? 0,
            $input['Status'] ?? 'Active'
        );

        if ($stmt->execute()) {
            $trainId = $conn->insert_id;
            $conn->commit();

            echo json_encode([
                'success' => true,
                'message' => 'Train created successfully',
                'trainId' => $trainId
            ]);
        } else {
            throw new Exception($stmt->error);
        }
    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create train: ' . $e->getMessage()]);
    }
}

function updateTrain($conn) {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['TrainID'])) {
        http_response_code(400);
        echo json_encode(['error' => 'TrainID is required']);
        return;
    }

    $conn->begin_transaction();

    try {
        $sql = "UPDATE TRAIN SET 
                    TrainNumber = ?, TrainName = ?, TrainType = ?, 
                    TotalSeats = ?, FirstClassSeats = ?, SecondClassSeats = ?, 
                    ThirdClassSeats = ?, HasAC = ?, HasSleeper = ?, Status = ?
                WHERE TrainID = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssiiiiiisi",
            $input['TrainNumber'],
            $input['TrainName'],
            $input['TrainType'],
            $input['TotalSeats'],
            $input['FirstClassSeats'],
            $input['SecondClassSeats'],
            $input['ThirdClassSeats'],
            $input['HasAC'],
            $input['HasSleeper'],
            $input['Status'],
            $input['TrainID']
        );

        if ($stmt->execute()) {
            $conn->commit();
            echo json_encode([
                'success' => true,
                'message' => 'Train updated successfully'
            ]);
        } else {
            throw new Exception($stmt->error);
        }
    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update train: ' . $e->getMessage()]);
    }
}

function deleteTrain($conn, $id) {
    
    $checkSql = "SELECT COUNT(*) as count FROM SCHEDULE WHERE TrainID = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("i", $id);
    $checkStmt->execute();
    $count = $checkStmt->get_result()->fetch_assoc()['count'];

    if ($count > 0) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Cannot delete train. It is being used in schedules.'
        ]);
        return;
    }

    $sql = "UPDATE TRAIN SET Status = 'Inactive' WHERE TrainID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Train deleted successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to delete train']);
    }
}
?>
