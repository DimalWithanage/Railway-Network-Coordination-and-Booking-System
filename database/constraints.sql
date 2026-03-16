USE railway_reservation;

DROP TRIGGER IF EXISTS before_booking_insert;
DELIMITER 
CREATE TRIGGER before_booking_insert
BEFORE INSERT ON BOOKING
FOR EACH ROW
BEGIN
    IF NEW.BookingReference IS NULL OR NEW.BookingReference = '' THEN
        SET NEW.BookingReference = CONCAT('BK', DATE_FORMAT(NOW(), '%Y%m%d'), LPAD(FLOOR(RAND() * 10000), 4, '0'));
    END IF;
END
DELIMITER ;

DROP TRIGGER IF EXISTS after_booking_insert;
DELIMITER 
CREATE TRIGGER after_booking_insert
AFTER INSERT ON BOOKING
FOR EACH ROW
BEGIN
    UPDATE SEAT_AVAILABILITY 
    SET AvailableSeats = AvailableSeats - 1,
        BookedSeats = BookedSeats + 1
    WHERE ScheduleID = NEW.ScheduleID 
      AND TravelDate = NEW.TravelDate 
      AND SeatClass = NEW.SeatClass
      AND AvailableSeats > 0;
END
DELIMITER ;

DROP TRIGGER IF EXISTS after_booking_cancel;
DELIMITER 
CREATE TRIGGER after_booking_cancel
AFTER UPDATE ON BOOKING
FOR EACH ROW
BEGIN
    IF NEW.BookingStatus = 'Cancelled' AND OLD.BookingStatus != 'Cancelled' THEN
        UPDATE SEAT_AVAILABILITY 
        SET AvailableSeats = AvailableSeats + 1,
            BookedSeats = BookedSeats - 1
        WHERE ScheduleID = NEW.ScheduleID 
          AND TravelDate = NEW.TravelDate 
          AND SeatClass = NEW.SeatClass;
    END IF;
END
DELIMITER ;

DROP TRIGGER IF EXISTS before_booking_validate;
DELIMITER 
CREATE TRIGGER before_booking_validate
BEFORE INSERT ON BOOKING
FOR EACH ROW
BEGIN
    DECLARE v_available INT;
    
    SELECT AvailableSeats INTO v_available
    FROM SEAT_AVAILABILITY
    WHERE ScheduleID = NEW.ScheduleID
      AND TravelDate = NEW.TravelDate
      AND SeatClass = NEW.SeatClass;
    
    IF v_available IS NULL OR v_available <= 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No seats available for this class on selected date';
    END IF;
END
DELIMITER ;

DROP VIEW IF EXISTS vw_available_trains;
CREATE VIEW vw_available_trains AS
SELECT 
    s.ScheduleID,
    t.TrainNumber,
    t.TrainName,
    t.TrainType,
    r.RouteName,
    src.StationName AS SourceStation,
    dest.StationName AS DestinationStation,
    s.DepartureTime,
    s.ArrivalTime,
    s.DaysOfWeek,
    r.TotalDistance,
    t.FirstClassSeats,
    t.SecondClassSeats,
    t.ThirdClassSeats
FROM SCHEDULE s
JOIN TRAIN t ON s.TrainID = t.TrainID
JOIN ROUTE r ON s.RouteID = r.RouteID
JOIN STATION src ON r.StartStationID = src.StationID
JOIN STATION dest ON r.EndStationID = dest.StationID
WHERE s.Status = 'Active' 
  AND t.Status = 'Active' 
  AND r.Status = 'Active'
  AND CURDATE() BETWEEN s.ValidFrom AND IFNULL(s.ValidUntil, '2099-12-31');

DROP VIEW IF EXISTS vw_booking_details;
CREATE VIEW vw_booking_details AS
SELECT 
    b.BookingID,
    b.BookingReference,
    CONCAT(p.FirstName, ' ', p.LastName) AS PassengerName,
    p.Email,
    p.NIC,
    t.TrainNumber,
    t.TrainName,
    src.StationName AS BoardingStation,
    dest.StationName AS AlightingStation,
    b.TravelDate,
    b.SeatClass,
    b.SeatNumber,
    b.TotalFare,
    b.BookingStatus,
    b.BookingDateTime,
    pay.PaymentStatus,
    pay.PaymentMethod
FROM BOOKING b
JOIN PASSENGER p ON b.PassengerID = p.PassengerID
JOIN SCHEDULE s ON b.ScheduleID = s.ScheduleID
JOIN TRAIN t ON s.TrainID = t.TrainID
JOIN STATION src ON b.BoardingStationID = src.StationID
JOIN STATION dest ON b.AlightingStationID = dest.StationID
LEFT JOIN PAYMENT pay ON b.BookingID = pay.BookingID;

DROP VIEW IF EXISTS vw_revenue_by_train;
CREATE VIEW vw_revenue_by_train AS
SELECT 
    t.TrainNumber,
    t.TrainName,
    COUNT(b.BookingID) AS TotalBookings,
    SUM(CASE WHEN b.BookingStatus = 'Confirmed' THEN 1 ELSE 0 END) AS ConfirmedBookings,
    SUM(CASE WHEN b.BookingStatus = 'Cancelled' THEN 1 ELSE 0 END) AS CancelledBookings,
    SUM(CASE WHEN b.BookingStatus = 'Confirmed' THEN b.TotalFare ELSE 0 END) AS TotalRevenue,
    AVG(CASE WHEN b.BookingStatus = 'Confirmed' THEN b.TotalFare ELSE NULL END) AS AverageFare
FROM TRAIN t
LEFT JOIN SCHEDULE s ON t.TrainID = s.TrainID
LEFT JOIN BOOKING b ON s.ScheduleID = b.ScheduleID
GROUP BY t.TrainID, t.TrainNumber, t.TrainName;

DROP VIEW IF EXISTS vw_seat_occupancy;
CREATE VIEW vw_seat_occupancy AS
SELECT 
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
JOIN TRAIN t ON s.TrainID = t.TrainID;

DROP PROCEDURE IF EXISTS sp_calculate_fare;
DELIMITER 
CREATE PROCEDURE sp_calculate_fare(
    IN p_route_id INT,
    IN p_boarding_station_id INT,
    IN p_alighting_station_id INT,
    IN p_seat_class VARCHAR(10),
    OUT p_fare DECIMAL(10,2)
)
BEGIN
    DECLARE v_distance DECIMAL(8,2);
    DECLARE v_base_fare DECIMAL(10,2);
    DECLARE v_boarding_distance DECIMAL(8,2);
    DECLARE v_alighting_distance DECIMAL(8,2);
    DECLARE v_total_distance DECIMAL(8,2);
    
    SELECT DistanceFromStart INTO v_boarding_distance
    FROM ROUTE_STATIONS
    WHERE RouteID = p_route_id AND StationID = p_boarding_station_id;
    
    SELECT DistanceFromStart INTO v_alighting_distance
    FROM ROUTE_STATIONS
    WHERE RouteID = p_route_id AND StationID = p_alighting_station_id;
    
    SELECT TotalDistance INTO v_total_distance
    FROM ROUTE
    WHERE RouteID = p_route_id;
    
    SET v_distance = ABS(v_alighting_distance - v_boarding_distance);
    
    SELECT BaseFare INTO v_base_fare
    FROM FARE
    WHERE RouteID = p_route_id 
      AND SeatClass = p_seat_class
      AND Status = 'Active'
      AND CURDATE() BETWEEN ValidFrom AND IFNULL(ValidUntil, '2099-12-31')
    LIMIT 1;
    
    IF v_total_distance > 0 AND v_base_fare IS NOT NULL THEN
        SET p_fare = ROUND((v_distance / v_total_distance) * v_base_fare, 2);
    ELSE
        SET p_fare = v_base_fare;
    END IF;
END
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_get_available_seats;
DELIMITER 
CREATE PROCEDURE sp_get_available_seats(
    IN p_schedule_id INT,
    IN p_travel_date DATE,
    IN p_seat_class VARCHAR(10)
)
BEGIN
    SELECT 
        SeatClass,
        TotalSeats,
        AvailableSeats,
        BookedSeats
    FROM SEAT_AVAILABILITY
    WHERE ScheduleID = p_schedule_id
      AND TravelDate = p_travel_date
      AND SeatClass = p_seat_class;
END
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_init_seat_availability;
DELIMITER 
CREATE PROCEDURE sp_init_seat_availability(
    IN p_schedule_id INT,
    IN p_travel_date DATE
)
BEGIN
    DECLARE v_train_id INT;
    DECLARE v_first_class INT;
    DECLARE v_second_class INT;
    DECLARE v_third_class INT;
    
    SELECT TrainID INTO v_train_id FROM SCHEDULE WHERE ScheduleID = p_schedule_id;
    SELECT FirstClassSeats, SecondClassSeats, ThirdClassSeats 
    INTO v_first_class, v_second_class, v_third_class
    FROM TRAIN WHERE TrainID = v_train_id;
    
    INSERT IGNORE INTO SEAT_AVAILABILITY (ScheduleID, TravelDate, SeatClass, TotalSeats, AvailableSeats, BookedSeats)
    VALUES 
        (p_schedule_id, p_travel_date, 'First', v_first_class, v_first_class, 0),
        (p_schedule_id, p_travel_date, 'Second', v_second_class, v_second_class, 0),
        (p_schedule_id, p_travel_date, 'Third', v_third_class, v_third_class, 0);
END
DELIMITER ;
