USE railway_reservation;

SET FOREIGN_KEY_CHECKS = 0;

INSERT IGNORE INTO STATION (StationCode, StationName, City, Province) VALUES
('CMB', 'Colombo Fort', 'Colombo', 'Western'),
('MDA', 'Maradana', 'Colombo', 'Western'),
('RGM', 'Ragama', 'Ragama', 'Western'),
('GLE', 'Gampaha', 'Gampaha', 'Western'),
('VYA', 'Veyangoda', 'Veyangoda', 'Western'),
('PDN', 'Polgahawela', 'Polgahawela', 'North Western'),
('KDT', 'Kandy', 'Kandy', 'Central'),
('PRD', 'Peradeniya', 'Peradeniya', 'Central'),
('GAL', 'Galle', 'Galle', 'Southern'),
('MTR', 'Matara', 'Matara', 'Southern'),
('ANU', 'Anuradhapura', 'Anuradhapura', 'North Central'),
('PLW', 'Polonnaruwa', 'Polonnaruwa', 'North Central'),
('BDL', 'Badulla', 'Badulla', 'Uva'),
('ELA', 'Ella', 'Ella', 'Uva'),
('NEB', 'Nanu Oya', 'Nuwara Eliya', 'Central'),
('HTN', 'Hatton', 'Hatton', 'Central'),
('AMB', 'Ambalangoda', 'Ambalangoda', 'Southern'),
('HKD', 'Hikkaduwa', 'Hikkaduwa', 'Southern'),
('KLT', 'Kalutara South', 'Kalutara', 'Western'),
('ALG', 'Aluthgama', 'Aluthgama', 'Western'),
('KRN', 'Kurunegala', 'Kurunegala', 'North Western'),
('MDA2', 'Matale', 'Matale', 'Central');

INSERT IGNORE INTO TRAIN (TrainNumber, TrainName, TrainType, TotalSeats, FirstClassSeats, SecondClassSeats, ThirdClassSeats) VALUES
('1001', 'Udarata Menike', 'Express', 240, 40, 80, 120),
('1002', 'Podi Menike', 'Express', 200, 30, 70, 100),
('1003', 'Rajarata Rajini', 'Intercity', 150, 50, 100, 0),
('1004', 'Ruhunu Kumari', 'Express', 220, 35, 75, 110),
('1005', 'Galu Kumari', 'Intercity', 135, 45, 90, 0),
('1006', 'Yal Devi', 'Express', 220, 40, 80, 100),
('1007', 'Upcountry Express', 'Express', 180, 30, 60, 90),
('1008', 'Colombo Commuter', 'Commuter', 200, 0, 50, 150),
('1009', 'Badulla Night Mail', 'Express', 150, 25, 50, 75),
('1010', 'Southern Express', 'Express', 240, 40, 80, 120);

INSERT IGNORE INTO ROUTE (RouteName, StartStationID, EndStationID, TotalDistance) VALUES
('Colombo - Kandy', 1, 7, 115.0),
('Colombo - Galle', 1, 9, 115.8),
('Colombo - Matara', 1, 10, 160.5),
('Colombo - Badulla', 1, 13, 290.0),
('Colombo - Anuradhapura', 1, 11, 205.0),
('Kandy - Badulla', 7, 13, 175.0),
('Colombo - Kalutara', 1, 19, 42.5);

INSERT IGNORE INTO FARE (RouteID, SeatClass, BaseFare, ValidFrom) VALUES
(1, 'First', 402.50, '2026-01-01'),
(1, 'Second', 230.00, '2026-01-01'),
(1, 'Third', 138.00, '2026-01-01'),
(2, 'First', 347.40, '2026-01-01'),
(2, 'Second', 208.44, '2026-01-01'),
(2, 'Third', 115.80, '2026-01-01'),
(3, 'First', 513.60, '2026-01-01'),
(3, 'Second', 304.95, '2026-01-01'),
(3, 'Third', 176.55, '2026-01-01'),
(4, 'First', 1160.00, '2026-01-01'),
(4, 'Second', 725.00, '2026-01-01'),
(4, 'Third', 435.00, '2026-01-01'),
(5, 'First', 779.00, '2026-01-01'),
(5, 'Second', 471.50, '2026-01-01'),
(5, 'Third', 287.00, '2026-01-01'),
(6, 'First', 647.50, '2026-01-01'),
(6, 'Second', 385.00, '2026-01-01'),
(6, 'Third', 227.50, '2026-01-01'),
(7, 'First', 106.25, '2026-01-01'),
(7, 'Second', 63.75, '2026-01-01'),
(7, 'Third', 38.25, '2026-01-01');

INSERT IGNORE INTO ROUTE_STATIONS (RouteID, StationID, StopOrder, DistanceFromStart, ArrivalTimeOffset, DepartureTimeOffset) VALUES
(1, 1, 1, 0.0, NULL, '00:00:00'),
(1, 2, 2, 3.5, '00:08:00', '00:10:00'),
(1, 3, 3, 18.2, '00:25:00', '00:27:00'),
(1, 4, 4, 29.5, '00:40:00', '00:42:00'),
(1, 5, 5, 42.8, '00:58:00', '01:00:00'),
(1, 6, 6, 78.3, '01:35:00', '01:37:00'),
(1, 7, 7, 115.0, '02:30:00', NULL);

INSERT IGNORE INTO ROUTE_STATIONS (RouteID, StationID, StopOrder, DistanceFromStart, ArrivalTimeOffset, DepartureTimeOffset) VALUES
(2, 1, 1, 0.0, NULL, '00:00:00'),
(2, 19, 2, 42.5, '00:50:00', '00:52:00'),
(2, 20, 3, 63.8, '01:15:00', '01:17:00'),
(2, 17, 4, 85.2, '01:40:00', '01:42:00'),
(2, 18, 5, 98.5, '02:00:00', '02:02:00'),
(2, 9, 6, 115.8, '02:30:00', NULL);

INSERT IGNORE INTO ROUTE_STATIONS (RouteID, StationID, StopOrder, DistanceFromStart, ArrivalTimeOffset, DepartureTimeOffset) VALUES
(4, 1, 1, 0.0, NULL, '00:00:00'),
(4, 7, 2, 115.0, '02:30:00', '02:40:00'),
(4, 8, 3, 122.5, '02:55:00', '02:57:00'),
(4, 16, 4, 185.0, '04:20:00', '04:25:00'),
(4, 15, 5, 220.0, '05:30:00', '05:35:00'),
(4, 14, 6, 265.0, '06:45:00', '06:47:00'),
(4, 13, 7, 290.0, '07:30:00', NULL);

INSERT IGNORE INTO SCHEDULE (TrainID, RouteID, DepartureTime, ArrivalTime, DaysOfWeek, ValidFrom, ValidUntil) VALUES
(1, 1, '05:55:00', '08:25:00', '1,2,3,4,5,6,7', '2026-01-01', '2026-12-31'),
(2, 1, '09:30:00', '12:00:00', '1,2,3,4,5,6,7', '2026-01-01', '2026-12-31'),
(3, 5, '06:00:00', '09:30:00', '1,2,3,4,5,6,7', '2026-01-01', '2026-12-31'),
(4, 2, '07:00:00', '09:30:00', '1,2,3,4,5,6,7', '2026-01-01', '2026-12-31'),
(5, 2, '15:30:00', '18:00:00', '1,2,3,4,5,6,7', '2026-01-01', '2026-12-31'),
(9, 4, '20:00:00', '03:30:00', '1,2,3,4,5,6,7', '2026-01-01', '2026-12-31'),
(10, 3, '06:30:00', '09:50:00', '1,2,3,4,5,6,7', '2026-01-01', '2026-12-31'),
(7, 6, '08:45:00', '13:15:00', '1,3,5', '2026-01-01', '2026-12-31');

INSERT IGNORE INTO PASSENGER (FirstName, LastName, NIC, Email, Phone, DateOfBirth, Gender, Password, UserType) VALUES
('Admin', 'User', '199012345678', 'admin@railway.lk', '+94112345678', '1990-05-15', 'Male', 'password', 'Admin'),
('Nimal', 'Perera', '199112345679', 'nimal.perera@email.com', '+94771234567', '1991-03-20', 'Male', 'password123', 'Passenger'),
('Kamala', 'Silva', '199212345680', 'kamala.silva@email.com', '+94772345678', '1992-07-10', 'Female', 'password123', 'Passenger'),
('Sunil', 'Fernando', '199312345681', 'sunil.fernando@email.com', '+94773456789', '1993-11-25', 'Male', 'password123', 'Passenger'),
('Dilini', 'Jayawardena', '199412345682', 'dilini.j@email.com', '+94774567890', '1994-02-14', 'Female', 'password123', 'Passenger');

INSERT IGNORE INTO SEAT_AVAILABILITY (ScheduleID, TravelDate, SeatClass, TotalSeats, AvailableSeats, BookedSeats) VALUES
(1, CURDATE(), 'First', 40, 40, 0),
(1, CURDATE(), 'Second', 80, 80, 0),
(1, CURDATE(), 'Third', 120, 120, 0),
(1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'First', 40, 40, 0),
(1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'Second', 80, 80, 0),
(1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'Third', 120, 120, 0),
(1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'First', 40, 39, 1),
(1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Second', 80, 78, 2),
(1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Third', 120, 120, 0),
(1, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'First', 40, 40, 0),
(1, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Second', 80, 79, 1),
(1, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Third', 120, 120, 0),
(1, DATE_ADD(CURDATE(), INTERVAL 4 DAY), 'First', 40, 40, 0),
(1, DATE_ADD(CURDATE(), INTERVAL 4 DAY), 'Second', 80, 80, 0),
(1, DATE_ADD(CURDATE(), INTERVAL 4 DAY), 'Third', 120, 120, 0),
(1, DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'First', 40, 40, 0),
(1, DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'Second', 80, 80, 0),
(1, DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'Third', 120, 119, 1),
(1, DATE_ADD(CURDATE(), INTERVAL 6 DAY), 'First', 40, 40, 0),
(1, DATE_ADD(CURDATE(), INTERVAL 6 DAY), 'Second', 80, 80, 0),
(1, DATE_ADD(CURDATE(), INTERVAL 6 DAY), 'Third', 120, 120, 0);

INSERT IGNORE INTO BOOKING (BookingReference, PassengerID, ScheduleID, BoardingStationID, AlightingStationID, TravelDate, SeatClass, SeatNumber, TotalFare, BookingStatus) VALUES
('BK20260128001', 2, 1, 1, 7, DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Second', '1B', 230.00, 'Confirmed'),
('BK20260128002', 3, 1, 1, 7, DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'First', '1A', 402.50, 'Confirmed'),
('BK20260128003', 4, 4, 1, 9, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Second', '2B', 208.44, 'Confirmed'),
('BK20260128004', 5, 1, 1, 6, DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'Third', '1C', 93.96, 'Confirmed');

INSERT IGNORE INTO PAYMENT (BookingID, PaymentReference, Amount, PaymentMethod, PaymentStatus, TransactionID) VALUES
(1, 'PAY20260128001', 230.00, 'CreditCard', 'Completed', 'TXN20260128001'),
(2, 'PAY20260128002', 402.50, 'DebitCard', 'Completed', 'TXN20260128002'),
(3, 'PAY20260128003', 208.44, 'Online', 'Completed', 'TXN20260128003'),
(4, 'PAY20260128004', 93.96, 'Online', 'Completed', 'TXN20260128004');

SET FOREIGN_KEY_CHECKS = 1;

SELECT 'Stations' AS TableName, COUNT(*) AS RecordCount FROM STATION
UNION ALL
SELECT 'Trains', COUNT(*) FROM TRAIN
UNION ALL
SELECT 'Routes', COUNT(*) FROM ROUTE
UNION ALL
SELECT 'Fares', COUNT(*) FROM FARE
UNION ALL
SELECT 'Route Stations', COUNT(*) FROM ROUTE_STATIONS
UNION ALL
SELECT 'Schedules', COUNT(*) FROM SCHEDULE
UNION ALL
SELECT 'Passengers', COUNT(*) FROM PASSENGER
UNION ALL
SELECT 'Seat Availability', COUNT(*) FROM SEAT_AVAILABILITY
UNION ALL
SELECT 'Bookings', COUNT(*) FROM BOOKING
UNION ALL
SELECT 'Payments', COUNT(*) FROM PAYMENT;
