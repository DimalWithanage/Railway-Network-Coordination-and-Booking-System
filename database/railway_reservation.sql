DROP DATABASE IF EXISTS railway_reservation;
CREATE DATABASE railway_reservation 
    DEFAULT CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;

USE railway_reservation;

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE STATION (
    StationID INT AUTO_INCREMENT PRIMARY KEY,
    StationCode VARCHAR(10) NOT NULL UNIQUE,
    StationName VARCHAR(100) NOT NULL,
    City VARCHAR(50) NOT NULL,
    Province VARCHAR(50),
    Latitude DECIMAL(10, 8),
    Longitude DECIMAL(11, 8),
    Status ENUM('Active', 'Inactive', 'UnderMaintenance') DEFAULT 'Active',
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE PASSENGER (
    PassengerID INT AUTO_INCREMENT PRIMARY KEY,
    FirstName VARCHAR(50) NOT NULL,
    LastName VARCHAR(50) NOT NULL,
    NIC VARCHAR(50) UNIQUE,
    Email VARCHAR(100) UNIQUE,
    Phone VARCHAR(20) NOT NULL,
    DateOfBirth DATE,
    Gender ENUM('Male', 'Female', 'Other'),
    IdentificationType ENUM('NIC', 'Passport', 'DrivingLicense'),
    IdentificationNumber VARCHAR(50),
    Address TEXT,
    City VARCHAR(50),
    Country VARCHAR(50) DEFAULT 'Sri Lanka',
    PostalCode VARCHAR(10),
    Password VARCHAR(255) NOT NULL,
    UserType ENUM('Passenger', 'Admin', 'SuperAdmin') DEFAULT 'Passenger',
    IsActive BOOLEAN DEFAULT TRUE,
    AccountStatus ENUM('Active', 'Suspended', 'Inactive') DEFAULT 'Active',
    RegistrationDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    LastLogin TIMESTAMP NULL,
    LastLoginAt TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE TRAIN (
    TrainID INT AUTO_INCREMENT PRIMARY KEY,
    TrainNumber VARCHAR(20) NOT NULL UNIQUE,
    TrainName VARCHAR(100) NOT NULL,
    TrainType ENUM('Express', 'Intercity', 'Local', 'Commuter') NOT NULL,
    TotalSeats INT NOT NULL,
    FirstClassSeats INT DEFAULT 0,
    SecondClassSeats INT DEFAULT 0,
    ThirdClassSeats INT DEFAULT 0,
    HasAC BOOLEAN DEFAULT FALSE,
    HasSleeper BOOLEAN DEFAULT FALSE,
    Status ENUM('Active', 'Inactive', 'UnderMaintenance') DEFAULT 'Active',
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ROUTE (
    RouteID INT AUTO_INCREMENT PRIMARY KEY,
    RouteName VARCHAR(100) NOT NULL,
    RouteCode VARCHAR(20) UNIQUE,
    StartStationID INT NOT NULL,
    EndStationID INT NOT NULL,
    TotalDistance DECIMAL(8, 2),
    EstimatedDuration TIME,
    Status ENUM('Active', 'Inactive') DEFAULT 'Active',
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (StartStationID) REFERENCES STATION(StationID) ON DELETE RESTRICT,
    FOREIGN KEY (EndStationID) REFERENCES STATION(StationID) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ROUTE_STATIONS (
    RouteStationID INT AUTO_INCREMENT PRIMARY KEY,
    RouteID INT NOT NULL,
    StationID INT NOT NULL,
    StopOrder INT NOT NULL,
    DistanceFromStart DECIMAL(8, 2),
    ArrivalTimeOffset TIME,
    DepartureTimeOffset TIME,
    PlatformNumber VARCHAR(10),
    
    FOREIGN KEY (RouteID) REFERENCES ROUTE(RouteID) ON DELETE CASCADE,
    FOREIGN KEY (StationID) REFERENCES STATION(StationID) ON DELETE RESTRICT,
    
    UNIQUE KEY unique_route_station_order (RouteID, StopOrder)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE SCHEDULE (
    ScheduleID INT AUTO_INCREMENT PRIMARY KEY,
    ScheduleCode VARCHAR(30) UNIQUE,
    TrainID INT NOT NULL,
    RouteID INT NOT NULL,
    DepartureTime TIME NOT NULL,
    ArrivalTime TIME NOT NULL,
    ValidFrom DATE NOT NULL,
    ValidUntil DATE,
    DaysOfWeek VARCHAR(20) NOT NULL,
    Status ENUM('Active', 'Cancelled', 'Delayed', 'Completed') DEFAULT 'Active',
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (TrainID) REFERENCES TRAIN(TrainID) ON DELETE RESTRICT,
    FOREIGN KEY (RouteID) REFERENCES ROUTE(RouteID) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE FARE (
    FareID INT AUTO_INCREMENT PRIMARY KEY,
    RouteID INT NOT NULL,
    SeatClass ENUM('First', 'Second', 'Third') NOT NULL,
    BaseFare DECIMAL(10, 2) NOT NULL,
    ACCharge DECIMAL(10, 2) DEFAULT 0.00,
    SleeperCharge DECIMAL(10, 2) DEFAULT 0.00,
    ValidFrom DATE NOT NULL,
    ValidUntil DATE,
    Status ENUM('Active', 'Inactive') DEFAULT 'Active',
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (RouteID) REFERENCES ROUTE(RouteID) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE BOOKING (
    BookingID INT AUTO_INCREMENT PRIMARY KEY,
    BookingReference VARCHAR(20) NOT NULL UNIQUE,
    PassengerID INT NOT NULL,
    ScheduleID INT NOT NULL,
    BoardingStationID INT NOT NULL,
    AlightingStationID INT NOT NULL,
    TravelDate DATE NOT NULL,
    SeatClass ENUM('First', 'Second', 'Third') NOT NULL,
    SeatNumber VARCHAR(10) NOT NULL,
    TotalFare DECIMAL(10, 2) NOT NULL,
    BookingStatus ENUM('Confirmed', 'Pending', 'Cancelled', 'Completed') DEFAULT 'Pending',
    BookingDateTime TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (PassengerID) REFERENCES PASSENGER(PassengerID) ON DELETE RESTRICT,
    FOREIGN KEY (ScheduleID) REFERENCES SCHEDULE(ScheduleID) ON DELETE RESTRICT,
    FOREIGN KEY (BoardingStationID) REFERENCES STATION(StationID) ON DELETE RESTRICT,
    FOREIGN KEY (AlightingStationID) REFERENCES STATION(StationID) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE PAYMENT (
    PaymentID INT AUTO_INCREMENT PRIMARY KEY,
    BookingID INT NOT NULL,
    PaymentReference VARCHAR(50) UNIQUE,
    Amount DECIMAL(10, 2) NOT NULL,
    PaymentMethod ENUM('CreditCard', 'DebitCard', 'Cash', 'BankTransfer', 'Online') NOT NULL,
    PaymentStatus ENUM('Pending', 'Completed', 'Failed', 'Refunded') DEFAULT 'Pending',
    TransactionID VARCHAR(100),
    PaymentDateTime TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (BookingID) REFERENCES BOOKING(BookingID) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE TICKET (
    TicketID INT AUTO_INCREMENT PRIMARY KEY,
    BookingID INT NOT NULL,
    TicketNumber VARCHAR(30) NOT NULL UNIQUE,
    QRCode TEXT,
    IssueDateTime TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ValidUntil TIMESTAMP NULL DEFAULT NULL,
    TicketStatus ENUM('Valid', 'Used', 'Cancelled', 'Expired') DEFAULT 'Valid',
    
    FOREIGN KEY (BookingID) REFERENCES BOOKING(BookingID) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ADMIN (
    AdminID INT AUTO_INCREMENT PRIMARY KEY,
    Username VARCHAR(50) NOT NULL UNIQUE,
    Email VARCHAR(100) NOT NULL UNIQUE,
    Password VARCHAR(255) NOT NULL,
    FirstName VARCHAR(50) NOT NULL,
    LastName VARCHAR(50) NOT NULL,
    Role ENUM('SuperAdmin', 'Admin', 'Staff', 'Support') DEFAULT 'Staff',
    Status ENUM('Active', 'Inactive') DEFAULT 'Active',
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    LastLoginAt TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE SEAT_AVAILABILITY (
    AvailabilityID INT AUTO_INCREMENT PRIMARY KEY,
    ScheduleID INT NOT NULL,
    TravelDate DATE NOT NULL,
    SeatClass ENUM('First', 'Second', 'Third') NOT NULL,
    TotalSeats INT NOT NULL,
    AvailableSeats INT NOT NULL,
    BookedSeats INT DEFAULT 0,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (ScheduleID) REFERENCES SCHEDULE(ScheduleID) ON DELETE CASCADE,
    
    UNIQUE KEY unique_schedule_date_class (ScheduleID, TravelDate, SeatClass)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE CANCELLATION (
    CancellationID INT AUTO_INCREMENT PRIMARY KEY,
    BookingID INT NOT NULL,
    CancellationReason TEXT,
    CancellationCharge DECIMAL(10, 2) DEFAULT 0.00,
    RefundAmount DECIMAL(10, 2) DEFAULT 0.00,
    RefundStatus ENUM('Pending', 'Processed', 'Rejected') DEFAULT 'Pending',
    CancelledBy ENUM('Passenger', 'Admin', 'System') NOT NULL,
    CancellationDateTime TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (BookingID) REFERENCES BOOKING(BookingID) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

INSERT IGNORE INTO STATION (StationCode, StationName, City, Province, Status) VALUES
('CMB', 'Colombo Fort', 'Colombo', 'Western', 'Active'),
('MDA', 'Maradana', 'Colombo', 'Western', 'Active'),
('RGM', 'Ragama', 'Ragama', 'Western', 'Active'),
('GLE', 'Gampaha', 'Gampaha', 'Western', 'Active'),
('VYA', 'Veyangoda', 'Veyangoda', 'Western', 'Active'),
('PDN', 'Polgahawela', 'Polgahawela', 'North Western', 'Active'),
('KRN', 'Kurunegala', 'Kurunegala', 'North Western', 'Active'),
('KDT', 'Kandy', 'Kandy', 'Central', 'Active'),
('MDA2', 'Matale', 'Matale', 'Central', 'Active'),
('ANU', 'Anuradhapura', 'Anuradhapura', 'North Central', 'Active');

INSERT IGNORE INTO PASSENGER (FirstName, LastName, NIC, Email, Phone, DateOfBirth, Gender, Password, UserType, IsActive) VALUES
('System', 'Administrator', '199012345671', 'admin@railway.lk', '+94112345678', '1990-01-01', 'Male', 'password', 'Admin', TRUE);

INSERT IGNORE INTO PASSENGER (FirstName, LastName, NIC, Email, Phone, DateOfBirth, Gender, Password, UserType, IsActive) VALUES
('Nimal', 'Perera', '199112345672', 'nimal.perera@email.com', '+94771234567', '1991-05-15', 'Male', 'password123', 'Passenger', TRUE);
