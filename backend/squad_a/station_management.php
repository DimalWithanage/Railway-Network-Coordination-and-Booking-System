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
                getAllStations($conn);
            } elseif ($action === 'get' && isset($_GET['id'])) {
                getStationById($conn, $_GET['id']);
            } elseif ($action === 'search') {
                searchStations($conn);
            } elseif ($action === 'active') {
                getActiveStations($conn);
            } else {
                getAllStations($conn);
            }
            break;

        case 'POST':
            if ($action === 'create') {
                createStation($conn);
            }
            break;

        case 'PUT':
            if ($action === 'update') {
                updateStation($conn);
            }
            break;

        case 'DELETE':
            if ($action === 'delete' && isset($_GET['id'])) {
                deleteStation($conn, $_GET['id']);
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

function getAllStations($conn) {
    $sql = "SELECT * FROM STATION ORDER BY StationName";
    $result = $conn->query($sql);

    $stations = [];
    while ($row = $result->fetch_assoc()) {
        $stations[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $stations
    ]);
}

function getActiveStations($conn) {
    $sql = "SELECT StationID, StationCode, StationName, City 
            FROM STATION 
            WHERE Status = 'Active' 
            ORDER BY StationName";
    $result = $conn->query($sql);

    $stations = [];
    while ($row = $result->fetch_assoc()) {
        $stations[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $stations
    ]);
}

function getStationById($conn, $id) {
    $sql = "SELECT * FROM STATION WHERE StationID = ?";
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
        echo json_encode(['error' => 'Station not found']);
    }
}

function searchStations($conn) {
    $query = isset($_GET['q']) ? $_GET['q'] : '';

    $sql = "SELECT * FROM STATION 
            WHERE StationCode LIKE ? OR StationName LIKE ? OR City LIKE ?
            ORDER BY StationName";

    $searchTerm = "%{$query}%";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();

    $stations = [];
    while ($row = $result->fetch_assoc()) {
        $stations[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $stations
    ]);
}

function createStation($conn) {
    $input = json_decode(file_get_contents('php://input'), true);

    $required = ['StationCode', 'StationName', 'City'];
    foreach ($required as $field) {
        if (!isset($input[$field])) {
            http_response_code(400);
            echo json_encode(['error' => "Field {$field} is required"]);
            return;
        }
    }

    $conn->begin_transaction();

    try {
        $sql = "INSERT INTO STATION (
                    StationCode, StationName, City, Province,
                    Latitude, Longitude, Status
                ) VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssdds",
            $input['StationCode'],
            $input['StationName'],
            $input['City'],
            $input['Province'] ?? null,
            $input['Latitude'] ?? null,
            $input['Longitude'] ?? null,
            $input['Status'] ?? 'Active'
        );

        if ($stmt->execute()) {
            $stationId = $conn->insert_id;
            $conn->commit();

            echo json_encode([
                'success' => true,
                'message' => 'Station created successfully',
                'stationId' => $stationId
            ]);
        } else {
            throw new Exception($stmt->error);
        }
    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create station: ' . $e->getMessage()]);
    }
}

function updateStation($conn) {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['StationID'])) {
        http_response_code(400);
        echo json_encode(['error' => 'StationID is required']);
        return;
    }

    $conn->begin_transaction();

    try {
        $sql = "UPDATE STATION SET 
                    StationCode = ?, StationName = ?, City = ?, 
                    Province = ?, Latitude = ?, Longitude = ?, Status = ?
                WHERE StationID = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssddsi",
            $input['StationCode'],
            $input['StationName'],
            $input['City'],
            $input['Province'],
            $input['Latitude'],
            $input['Longitude'],
            $input['Status'],
            $input['StationID']
        );

        if ($stmt->execute()) {
            $conn->commit();
            echo json_encode([
                'success' => true,
                'message' => 'Station updated successfully'
            ]);
        } else {
            throw new Exception($stmt->error);
        }
    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update station: ' . $e->getMessage()]);
    }
}

function deleteStation($conn, $id) {
    
    $checkSql = "SELECT COUNT(*) as count FROM ROUTE 
                 WHERE StartStationID = ? OR EndStationID = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("ii", $id, $id);
    $checkStmt->execute();
    $count = $checkStmt->get_result()->fetch_assoc()['count'];

    if ($count > 0) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Cannot delete station. It is being used in routes.'
        ]);
        return;
    }

    $sql = "UPDATE STATION SET Status = 'Inactive' WHERE StationID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Station deleted successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to delete station']);
    }
}
?>
