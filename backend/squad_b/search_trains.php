<?php

require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

function searchTrains($sourceStationID, $destinationStationID, $travelDate, $seatClass = null) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [
            'success' => false,
            'message' => 'Database connection failed'
        ];
    }
    
    try {
        
        $query = "SELECT DISTINCT
                    s.ScheduleID,
                    t.TrainID,
                    t.TrainNumber,
                    t.TrainName,
                    t.TrainType,
                    r.RouteID,
                    r.RouteName,
                    
                    -- Show user's selected boarding station (not route start)
                    boarding_station.StationName AS SourceStation,
                    boarding_station.StationCode AS SourceCode,
                    
                    -- Show user's selected alighting station (not route end)
                    alighting_station.StationName AS DestinationStation,
                    alighting_station.StationCode AS DestCode,
                    
                    s.DepartureTime,
                    s.ArrivalTime,
                    s.DaysOfWeek,
                    r.TotalDistance,
                    
                    -- Get available seats from SEAT_AVAILABILITY table
                    COALESCE((SELECT sa.AvailableSeats 
                     FROM SEAT_AVAILABILITY sa 
                     WHERE sa.ScheduleID = s.ScheduleID 
                       AND sa.TravelDate = ? 
                       AND sa.SeatClass = 'First'), t.FirstClassSeats) AS FirstClassAvailable,
                    
                    COALESCE((SELECT sa.AvailableSeats 
                     FROM SEAT_AVAILABILITY sa 
                     WHERE sa.ScheduleID = s.ScheduleID 
                       AND sa.TravelDate = ? 
                       AND sa.SeatClass = 'Second'), t.SecondClassSeats) AS SecondClassAvailable,
                    
                    COALESCE((SELECT sa.AvailableSeats 
                     FROM SEAT_AVAILABILITY sa 
                     WHERE sa.ScheduleID = s.ScheduleID 
                       AND sa.TravelDate = ? 
                       AND sa.SeatClass = 'Third'), t.ThirdClassSeats) AS ThirdClassAvailable,
                    
                    -- Get fare rates from FARE table
                    (SELECT f.BaseFare FROM FARE f 
                     WHERE f.RouteID = r.RouteID AND f.SeatClass = 'First' 
                       AND f.Status = 'Active' LIMIT 1) AS FirstClassFare,
                    (SELECT f.BaseFare FROM FARE f 
                     WHERE f.RouteID = r.RouteID AND f.SeatClass = 'Second' 
                       AND f.Status = 'Active' LIMIT 1) AS SecondClassFare,
                    (SELECT f.BaseFare FROM FARE f 
                     WHERE f.RouteID = r.RouteID AND f.SeatClass = 'Third' 
                       AND f.Status = 'Active' LIMIT 1) AS ThirdClassFare,
                    
                    -- Calculate distance between boarding and alighting stations
                    (SELECT ABS(rs_dest.DistanceFromStart - rs_src.DistanceFromStart)
                     FROM ROUTE_STATIONS rs_src
                     JOIN ROUTE_STATIONS rs_dest ON rs_src.RouteID = rs_dest.RouteID
                     WHERE rs_src.RouteID = r.RouteID
                       AND rs_src.StationID = ?
                       AND rs_dest.StationID = ?
                    ) AS JourneyDistance
                    
                FROM SCHEDULE s
                JOIN TRAIN t ON s.TrainID = t.TrainID
                JOIN ROUTE r ON s.RouteID = r.RouteID
                
                -- Join to get user's SELECTED boarding station
                JOIN STATION boarding_station ON boarding_station.StationID = ?
                
                -- Join to get user's SELECTED alighting station  
                JOIN STATION alighting_station ON alighting_station.StationID = ?
                
                -- Join with ROUTE_STATIONS to verify stations are on the route
                JOIN ROUTE_STATIONS rs_source ON rs_source.RouteID = r.RouteID 
                    AND rs_source.StationID = ?
                JOIN ROUTE_STATIONS rs_dest ON rs_dest.RouteID = r.RouteID 
                    AND rs_dest.StationID = ?
                
                WHERE s.Status = 'Active'
                  AND t.Status = 'Active'
                  AND r.Status = 'Active'
                  AND ? BETWEEN s.ValidFrom AND IFNULL(s.ValidUntil, '2099-12-31')
                  AND rs_source.StopOrder < rs_dest.StopOrder
                
                ORDER BY s.DepartureTime";
        
        $stmt = $conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception("Query prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("sssiiiiiis", 
            $travelDate, $travelDate, $travelDate,
            $sourceStationID, $destinationStationID,
            $sourceStationID, $destinationStationID,
            $sourceStationID, $destinationStationID,
            $travelDate
        );
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $trains = [];
        while ($row = $result->fetch_assoc()) {
            
            $journeyDistance = floatval($row['JourneyDistance'] ?? 0);
            $totalDistance = floatval($row['TotalDistance'] ?? 1);
            $proportion = ($totalDistance > 0) ? ($journeyDistance / $totalDistance) : 1;
            
            $row['EstimatedFirstClassFare'] = round(floatval($row['FirstClassFare'] ?? 0) * $proportion, 2);
            $row['EstimatedSecondClassFare'] = round(floatval($row['SecondClassFare'] ?? 0) * $proportion, 2);
            $row['EstimatedThirdClassFare'] = round(floatval($row['ThirdClassFare'] ?? 0) * $proportion, 2);
            
            $row['AvailableSeats'] = intval($row['FirstClassAvailable'] ?? 0) + 
                                     intval($row['SecondClassAvailable'] ?? 0) + 
                                     intval($row['ThirdClassAvailable'] ?? 0);
            
            if ($seatClass === 'First') {
                $row['Fare'] = $row['EstimatedFirstClassFare'];
            } elseif ($seatClass === 'Second') {
                $row['Fare'] = $row['EstimatedSecondClassFare'];
            } elseif ($seatClass === 'Third') {
                $row['Fare'] = $row['EstimatedThirdClassFare'];
            } else {
                $row['Fare'] = $row['EstimatedSecondClassFare']; 
            }
            
            $trains[] = $row;
        }
        
        $stmt->close();
        closeDBConnection($conn);
        
        return [
            'success' => true,
            'count' => count($trains),
            'data' => $trains
        ];
        
    } catch (Exception $e) {
        if (isset($conn)) {
            closeDBConnection($conn);
        }
        
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}

function getAllStations() {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [
            'success' => false,
            'message' => 'Database connection failed'
        ];
    }
    
    $query = "SELECT StationID, StationCode, StationName, City 
              FROM STATION 
              WHERE Status = 'Active'
              ORDER BY StationName";
    
    $result = $conn->query($query);
    
    if (!$result) {
        closeDBConnection($conn);
        return [
            'success' => false,
            'message' => 'Query failed: ' . $conn->error
        ];
    }
    
    $stations = [];
    while ($row = $result->fetch_assoc()) {
        $stations[] = $row;
    }
    
    closeDBConnection($conn);
    
    return [
        'success' => true,
        'data' => $stations
    ];
}

function getRouteStops($routeID) {
    $conn = getDBConnection();
    
    if (!$conn) {
        return [
            'success' => false,
            'message' => 'Database connection failed'
        ];
    }
    
    $query = "SELECT 
                rs.StopOrder,
                s.StationName,
                s.StationCode,
                rs.DistanceFromStart,
                rs.ArrivalTimeOffset,
                rs.DepartureTimeOffset
              FROM ROUTE_STATIONS rs
              JOIN STATION s ON rs.StationID = s.StationID
              WHERE rs.RouteID = ?
              ORDER BY rs.StopOrder";
    
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        closeDBConnection($conn);
        return [
            'success' => false,
            'message' => 'Query prepare failed'
        ];
    }
    
    $stmt->bind_param("i", $routeID);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $stops = [];
    while ($row = $result->fetch_assoc()) {
        $stops[] = $row;
    }
    
    $stmt->close();
    closeDBConnection($conn);
    
    return [
        'success' => true,
        'data' => $stops
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'search';
    
    switch ($action) {
        case 'search':
            
            $sourceStationID = $_GET['source_station'] ?? $_GET['source'] ?? 0;
            $destinationStationID = $_GET['destination_station'] ?? $_GET['destination'] ?? 0;
            $travelDate = $_GET['travel_date'] ?? $_GET['date'] ?? date('Y-m-d');
            $seatClass = $_GET['seat_class'] ?? $_GET['class'] ?? null;
            
            if (empty($sourceStationID) || empty($destinationStationID)) {
                $response = [
                    'success' => false,
                    'message' => 'Source and destination stations are required'
                ];
            } else {
                $response = searchTrains($sourceStationID, $destinationStationID, $travelDate, $seatClass);
            }
            break;
            
        case 'get_stations':
            $response = getAllStations();
            break;
            
        case 'get_route_stops':
            $routeID = $_GET['route_id'] ?? 0;
            $response = getRouteStops($routeID);
            break;
            
        default:
            
            $sourceStationID = $_GET['source_station'] ?? $_GET['source'] ?? 0;
            $destinationStationID = $_GET['destination_station'] ?? $_GET['destination'] ?? 0;
            $travelDate = $_GET['travel_date'] ?? $_GET['date'] ?? date('Y-m-d');
            $seatClass = $_GET['seat_class'] ?? $_GET['class'] ?? null;
            
            if (!empty($sourceStationID) && !empty($destinationStationID)) {
                $response = searchTrains($sourceStationID, $destinationStationID, $travelDate, $seatClass);
            } else {
                $response = [
                    'success' => false,
                    'message' => 'Invalid action or missing parameters'
                ];
            }
    }
    
    echo json_encode($response);
}
?>
