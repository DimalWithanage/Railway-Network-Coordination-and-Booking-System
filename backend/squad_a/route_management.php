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
                getAllRoutes($conn);
            } elseif ($action === 'get' && isset($_GET['id'])) {
                getRouteById($conn, $_GET['id']);
            } elseif ($action === 'stations' && isset($_GET['id'])) {
                getRouteStations($conn, $_GET['id']);
            } else {
                getAllRoutes($conn);
            }
            break;

        case 'POST':
            if ($action === 'create') {
                createRoute($conn);
            } elseif ($action === 'add_station') {
                addStationToRoute($conn);
            }
            break;

        case 'PUT':
            if ($action === 'update') {
                updateRoute($conn);
            }
            break;

        case 'DELETE':
            if ($action === 'delete' && isset($_GET['id'])) {
                deleteRoute($conn, $_GET['id']);
            } elseif ($action === 'remove_station' && isset($_GET['id'])) {
                removeStationFromRoute($conn, $_GET['id']);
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

function getAllRoutes($conn) {
    $sql = "SELECT r.*, 
                   s1.StationName as StartStationName, s1.StationCode as StartStationCode,
                   s2.StationName as EndStationName, s2.StationCode as EndStationCode
            FROM ROUTE r
            INNER JOIN STATION s1 ON r.StartStationID = s1.StationID
            INNER JOIN STATION s2 ON r.EndStationID = s2.StationID
            ORDER BY r.RouteName";

    $result = $conn->query($sql);

    $routes = [];
    while ($row = $result->fetch_assoc()) {
        $routes[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $routes
    ]);
}

function getRouteById($conn, $id) {
    $sql = "SELECT r.*, 
                   s1.StationName as StartStationName, s1.StationCode as StartStationCode,
                   s2.StationName as EndStationName, s2.StationCode as EndStationCode
            FROM ROUTE r
            INNER JOIN STATION s1 ON r.StartStationID = s1.StationID
            INNER JOIN STATION s2 ON r.EndStationID = s2.StationID
            WHERE r.RouteID = ?";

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
        echo json_encode(['error' => 'Route not found']);
    }
}

function getRouteStations($conn, $routeId) {
    $sql = "SELECT rs.*, s.StationName, s.StationCode, s.City
            FROM ROUTE_STATIONS rs
            INNER JOIN STATION s ON rs.StationID = s.StationID
            WHERE rs.RouteID = ?
            ORDER BY rs.StopOrder ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $routeId);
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

function createRoute($conn) {
    $input = json_decode(file_get_contents('php://input'), true);

    $required = ['RouteName', 'StartStationID', 'EndStationID'];
    foreach ($required as $field) {
        if (!isset($input[$field])) {
            http_response_code(400);
            echo json_encode(['error' => "Field {$field} is required"]);
            return;
        }
    }

    if ($input['StartStationID'] == $input['EndStationID']) {
        http_response_code(400);
        echo json_encode(['error' => 'Start and end stations must be different']);
        return;
    }

    $conn->begin_transaction();

    try {
        
        $sql = "INSERT INTO ROUTE (
                    RouteName, RouteCode, StartStationID, EndStationID,
                    TotalDistance, EstimatedDuration, Status
                ) VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssiidss",
            $input['RouteName'],
            $input['RouteCode'] ?? null,
            $input['StartStationID'],
            $input['EndStationID'],
            $input['TotalDistance'] ?? null,
            $input['EstimatedDuration'] ?? null,
            $input['Status'] ?? 'Active'
        );

        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }

        $routeId = $conn->insert_id;

        if (isset($input['IntermediateStations']) && is_array($input['IntermediateStations'])) {
            foreach ($input['IntermediateStations'] as $index => $station) {
                $stationSql = "INSERT INTO ROUTE_STATIONS (
                                RouteID, StationID, StopOrder, DistanceFromStart,
                                ArrivalTimeOffset, DepartureTimeOffset, PlatformNumber
                            ) VALUES (?, ?, ?, ?, ?, ?, ?)";

                $stationStmt = $conn->prepare($stationSql);
                $stationStmt->bind_param(
                    "iiidsss",
                    $routeId,
                    $station['StationID'],
                    $station['StopOrder'],
                    $station['DistanceFromStart'] ?? null,
                    $station['ArrivalTimeOffset'] ?? null,
                    $station['DepartureTimeOffset'] ?? null,
                    $station['PlatformNumber'] ?? null
                );

                if (!$stationStmt->execute()) {
                    throw new Exception($stationStmt->error);
                }
            }
        }

        $conn->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Route created successfully',
            'routeId' => $routeId
        ]);
    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create route: ' . $e->getMessage()]);
    }
}

function addStationToRoute($conn) {
    $input = json_decode(file_get_contents('php://input'), true);

    $required = ['RouteID', 'StationID', 'StopOrder'];
    foreach ($required as $field) {
        if (!isset($input[$field])) {
            http_response_code(400);
            echo json_encode(['error' => "Field {$field} is required"]);
            return;
        }
    }

    $conn->begin_transaction();

    try {
        $sql = "INSERT INTO ROUTE_STATIONS (
                    RouteID, StationID, StopOrder, DistanceFromStart,
                    ArrivalTimeOffset, DepartureTimeOffset, PlatformNumber
                ) VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "iiidsss",
            $input['RouteID'],
            $input['StationID'],
            $input['StopOrder'],
            $input['DistanceFromStart'] ?? null,
            $input['ArrivalTimeOffset'] ?? null,
            $input['DepartureTimeOffset'] ?? null,
            $input['PlatformNumber'] ?? null
        );

        if ($stmt->execute()) {
            $conn->commit();
            echo json_encode([
                'success' => true,
                'message' => 'Station added to route successfully'
            ]);
        } else {
            throw new Exception($stmt->error);
        }
    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to add station: ' . $e->getMessage()]);
    }
}

function updateRoute($conn) {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['RouteID'])) {
        http_response_code(400);
        echo json_encode(['error' => 'RouteID is required']);
        return;
    }

    $conn->begin_transaction();

    try {
        $sql = "UPDATE ROUTE SET 
                    RouteName = ?, RouteCode = ?, StartStationID = ?, 
                    EndStationID = ?, TotalDistance = ?, EstimatedDuration = ?, Status = ?
                WHERE RouteID = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssiidssi",
            $input['RouteName'],
            $input['RouteCode'],
            $input['StartStationID'],
            $input['EndStationID'],
            $input['TotalDistance'],
            $input['EstimatedDuration'],
            $input['Status'],
            $input['RouteID']
        );

        if ($stmt->execute()) {
            $conn->commit();
            echo json_encode([
                'success' => true,
                'message' => 'Route updated successfully'
            ]);
        } else {
            throw new Exception($stmt->error);
        }
    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update route: ' . $e->getMessage()]);
    }
}

function deleteRoute($conn, $id) {
    
    $checkSql = "SELECT COUNT(*) as count FROM SCHEDULE WHERE RouteID = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("i", $id);
    $checkStmt->execute();
    $count = $checkStmt->get_result()->fetch_assoc()['count'];

    if ($count > 0) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Cannot delete route. It is being used in schedules.'
        ]);
        return;
    }

    $sql = "UPDATE ROUTE SET Status = 'Inactive' WHERE RouteID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Route deleted successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to delete route']);
    }
}

function removeStationFromRoute($conn, $routeStationId) {
    $sql = "DELETE FROM ROUTE_STATIONS WHERE RouteStationID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $routeStationId);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Station removed from route successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to remove station']);
    }
}
?>
