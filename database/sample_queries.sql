USE railway_reservation;

SELECT * FROM STATION;

SELECT TrainID, TrainNumber, TrainName, TrainType, TotalSeats, Status 
FROM TRAIN 
WHERE Status = 'Active';

SELECT PassengerID, FirstName, LastName, Email, Phone, UserType 
FROM PASSENGER 
WHERE UserType = 'Passenger';

SELECT 
    r.RouteID,
    r.RouteName,
    r.TotalDistance,
    src.StationName AS StartStation,
    dest.StationName AS EndStation
FROM ROUTE r
JOIN STATION src ON r.StartStationID = src.StationID
JOIN STATION dest ON r.EndStationID = dest.StationID;

SELECT 
    s.ScheduleID,
    t.TrainName,
    r.RouteName,
    s.DepartureTime,
    s.ArrivalTime,
    s.DaysOfWeek,
    s.Status
FROM SCHEDULE s
JOIN TRAIN t ON s.TrainID = t.TrainID
JOIN ROUTE r ON s.RouteID = r.RouteID
WHERE s.Status = 'Active';

SELECT 
    b.BookingID,
    b.BookingReference,
    CONCAT(p.FirstName, ' ', p.LastName) AS PassengerName,
    t.TrainName,
    b.TravelDate,
    b.SeatClass,
    b.SeatNumber,
    b.TotalFare,
    b.BookingStatus
FROM BOOKING b
JOIN PASSENGER p ON b.PassengerID = p.PassengerID
JOIN SCHEDULE s ON b.ScheduleID = s.ScheduleID
JOIN TRAIN t ON s.TrainID = t.TrainID;

SELECT * FROM BOOKING 
WHERE TravelDate = CURDATE() 
AND BookingStatus = 'Confirmed';

SELECT 
    f.FareID,
    r.RouteName,
    f.SeatClass,
    f.BaseFare,
    f.ACCharge,
    f.SleeperCharge
FROM FARE f
JOIN ROUTE r ON f.RouteID = r.RouteID
WHERE f.Status = 'Active';

SELECT 
    sa.ScheduleID,
    t.TrainName,
    sa.TravelDate,
    sa.SeatClass,
    sa.TotalSeats,
    sa.AvailableSeats,
    sa.BookedSeats
FROM SEAT_AVAILABILITY sa
JOIN SCHEDULE s ON sa.ScheduleID = s.ScheduleID
JOIN TRAIN t ON s.TrainID = t.TrainID
WHERE sa.TravelDate = CURDATE();

SELECT 
    t.TrainName,
    COUNT(b.BookingID) AS TotalBookings,
    SUM(b.TotalFare) AS TotalRevenue
FROM BOOKING b
JOIN SCHEDULE s ON b.ScheduleID = s.ScheduleID
JOIN TRAIN t ON s.TrainID = t.TrainID
WHERE b.BookingStatus = 'Confirmed'
GROUP BY t.TrainID, t.TrainName;

SELECT DISTINCT 
    p.PassengerID,
    p.FirstName,
    p.LastName,
    p.Email,
    p.Phone
FROM PASSENGER p
JOIN BOOKING b ON p.PassengerID = b.PassengerID
WHERE b.BookingDateTime >= DATE_SUB(NOW(), INTERVAL 7 DAY);

SELECT 
    rs.StopOrder,
    st.StationName,
    rs.DistanceFromStart,
    rs.ArrivalTimeOffset,
    rs.DepartureTimeOffset
FROM ROUTE_STATIONS rs
JOIN STATION st ON rs.StationID = st.StationID
WHERE rs.RouteID = 1
ORDER BY rs.StopOrder;

INSERT INTO STATION (StationCode, StationName, City, Province, Status) 
VALUES ('BTL', 'Batticaloa', 'Batticaloa', 'Eastern', 'Active');

INSERT INTO PASSENGER (FirstName, LastName, NIC, Email, Phone, DateOfBirth, Gender, Password, UserType) 
VALUES ('Kamal', 'Silva', '199512345678', 'kamal.silva@email.com', '+94771112233', '1995-06-15', 'Male', 'password123', 'Passenger');

INSERT INTO TRAIN (TrainNumber, TrainName, TrainType, TotalSeats, FirstClassSeats, SecondClassSeats, ThirdClassSeats, HasAC, HasSleeper, Status) 
VALUES ('1011', 'Eastern Express', 'Express', 200, 30, 70, 100, TRUE, FALSE, 'Active');

INSERT INTO ROUTE (RouteName, RouteCode, StartStationID, EndStationID, TotalDistance, Status) 
VALUES ('Colombo - Batticaloa', 'CMB-BTL', 1, 11, 315.0, 'Active');

INSERT INTO ROUTE_STATIONS (RouteID, StationID, StopOrder, DistanceFromStart, ArrivalTimeOffset, DepartureTimeOffset) 
VALUES 
    (8, 1, 1, 0.0, NULL, '00:00:00'),
    (8, 2, 2, 3.5, '00:08:00', '00:10:00'),
    (8, 11, 3, 315.0, '08:00:00', NULL);

INSERT INTO SCHEDULE (TrainID, RouteID, DepartureTime, ArrivalTime, DaysOfWeek, ValidFrom, ValidUntil, Status) 
VALUES (11, 8, '06:00:00', '14:00:00', '1,2,3,4,5,6,7', '2026-01-01', '2026-12-31', 'Active');

INSERT INTO FARE (RouteID, SeatClass, BaseFare, ACCharge, SleeperCharge, ValidFrom, Status) 
VALUES 
    (8, 'First', 850.00, 150.00, 0.00, '2026-01-01', 'Active'),
    (8, 'Second', 500.00, 100.00, 0.00, '2026-01-01', 'Active'),
    (8, 'Third', 300.00, 0.00, 0.00, '2026-01-01', 'Active');

INSERT INTO SEAT_AVAILABILITY (ScheduleID, TravelDate, SeatClass, TotalSeats, AvailableSeats, BookedSeats) 
VALUES 
    (9, CURDATE(), 'First', 30, 30, 0),
    (9, CURDATE(), 'Second', 70, 70, 0),
    (9, CURDATE(), 'Third', 100, 100, 0);

INSERT INTO BOOKING (BookingReference, PassengerID, ScheduleID, BoardingStationID, AlightingStationID, TravelDate, SeatClass, SeatNumber, TotalFare, BookingStatus) 
VALUES ('BK20260129001', 2, 1, 1, 8, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Second', '5A', 230.00, 'Confirmed');

INSERT INTO PAYMENT (BookingID, PaymentReference, Amount, PaymentMethod, PaymentStatus, TransactionID) 
VALUES (5, 'PAY20260129001', 230.00, 'CreditCard', 'Completed', 'TXN20260129001');

INSERT INTO TICKET (BookingID, TicketNumber, QRCode, TicketStatus) 
VALUES (5, 'TKT20260129001', 'QR-DATA-BK20260129001', 'Valid');

INSERT INTO CANCELLATION (BookingID, CancellationReason, CancellationCharge, RefundAmount, RefundStatus, CancelledBy) 
VALUES (1, 'Change of travel plans', 50.00, 180.00, 'Pending', 'Passenger');

UPDATE STATION SET Status = 'UnderMaintenance' WHERE StationCode = 'BTL';

UPDATE PASSENGER SET Phone = '+94779998877' WHERE Email = 'kamal.silva@email.com';

UPDATE TRAIN SET TotalSeats = 220, FirstClassSeats = 40 WHERE TrainNumber = '1011';

UPDATE BOOKING SET BookingStatus = 'Cancelled' WHERE BookingID = 5;

UPDATE PAYMENT SET PaymentStatus = 'Refunded' WHERE BookingID = 5;

UPDATE SCHEDULE SET Status = 'Cancelled' WHERE ScheduleID = 9;

UPDATE FARE SET BaseFare = 900.00 WHERE RouteID = 8 AND SeatClass = 'First';

UPDATE SEAT_AVAILABILITY 
SET AvailableSeats = AvailableSeats - 1, BookedSeats = BookedSeats + 1 
WHERE ScheduleID = 1 AND TravelDate = CURDATE() AND SeatClass = 'Second';

DELETE FROM CANCELLATION WHERE CancellationID = 1;

DELETE FROM TICKET WHERE TicketNumber = 'TKT20260129001';

DELETE FROM PAYMENT WHERE PaymentReference = 'PAY20260129001';

DELETE FROM BOOKING WHERE BookingReference = 'BK20260129001';

DELETE FROM SEAT_AVAILABILITY WHERE ScheduleID = 9;

DELETE FROM SCHEDULE WHERE ScheduleID = 9;

DELETE FROM FARE WHERE RouteID = 8;

DELETE FROM ROUTE_STATIONS WHERE RouteID = 8;

DELETE FROM ROUTE WHERE RouteCode = 'CMB-BTL';

DELETE FROM TRAIN WHERE TrainNumber = '1011';

DELETE FROM PASSENGER WHERE Email = 'kamal.silva@email.com';

DELETE FROM STATION WHERE StationCode = 'BTL';

SELECT 
    t.TrainName,
    COUNT(b.BookingID) AS BookingCount
FROM TRAIN t
LEFT JOIN SCHEDULE s ON t.TrainID = s.TrainID
LEFT JOIN BOOKING b ON s.ScheduleID = b.ScheduleID
GROUP BY t.TrainID
ORDER BY BookingCount DESC
LIMIT 5;

SELECT 
    p.FirstName,
    p.LastName,
    COUNT(b.BookingID) AS TotalBookings,
    SUM(b.TotalFare) AS TotalSpent
FROM PASSENGER p
JOIN BOOKING b ON p.PassengerID = b.PassengerID
WHERE b.BookingStatus = 'Confirmed'
GROUP BY p.PassengerID
ORDER BY TotalBookings DESC
LIMIT 10;

SELECT r.RouteName, r.RouteCode
FROM ROUTE r
WHERE r.RouteID NOT IN (
    SELECT DISTINCT s.RouteID 
    FROM SCHEDULE s 
    JOIN BOOKING b ON s.ScheduleID = b.ScheduleID
);

SELECT 
    SeatClass,
    AVG(BaseFare) AS AverageFare,
    MIN(BaseFare) AS MinFare,
    MAX(BaseFare) AS MaxFare
FROM FARE
WHERE Status = 'Active'
GROUP BY SeatClass;

SELECT 
    DATE(BookingDateTime) AS BookingDate,
    COUNT(*) AS TotalBookings,
    SUM(TotalFare) AS TotalRevenue,
    AVG(TotalFare) AS AverageFare
FROM BOOKING
WHERE BookingStatus = 'Confirmed'
GROUP BY DATE(BookingDateTime)
ORDER BY BookingDate DESC;

SELECT 
    t.TrainName,
    sa.TravelDate,
    sa.SeatClass,
    ROUND((sa.BookedSeats / sa.TotalSeats) * 100, 2) AS OccupancyPercentage
FROM SEAT_AVAILABILITY sa
JOIN SCHEDULE s ON sa.ScheduleID = s.ScheduleID
JOIN TRAIN t ON s.TrainID = t.TrainID
WHERE sa.TravelDate >= CURDATE()
ORDER BY OccupancyPercentage DESC;
