-- ======================================================
-- Database: fk_sc_ems
-- ======================================================
CREATE DATABASE IF NOT EXISTS `fk_sc_ems`;
USE `fk_sc_ems`;

-- ======================================================
-- Table: user
-- ======================================================
CREATE TABLE `user` (
  `userID` VARCHAR(10) NOT NULL,
  `username` VARCHAR(150) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `phoneNumber` VARCHAR(20) NOT NULL,
  `position` ENUM('Student', 'Admin', 'Committee') NOT NULL,
  `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `first_login` TINYINT(1) NOT NULL DEFAULT 1,
  `reset_token` VARCHAR(255) DEFAULT NULL,
  `reset_expires` DATETIME DEFAULT NULL,
  PRIMARY KEY (`userID`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE `user` 
ADD COLUMN `security_question` VARCHAR(255) DEFAULT NULL,
ADD COLUMN `security_answer` VARCHAR(255) DEFAULT NULL;

-- ======================================================
-- Table: student
-- ======================================================
CREATE TABLE `student` (
  `studentID` VARCHAR(10) NOT NULL,
  `studentName` VARCHAR(100) NOT NULL,
  `studentEmail` VARCHAR(100) NOT NULL,
  `phoneNumber` VARCHAR(20) NOT NULL,
  `program` VARCHAR(100) NOT NULL,
  `yearOfStudy` INT NOT NULL,
  `totalPoints` INT NOT NULL DEFAULT 0,
  `recognition` VARCHAR(50) DEFAULT NULL,
  `student_card_upload` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`studentID`),
  FOREIGN KEY (`studentID`) REFERENCES `user`(`userID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ======================================================
-- Table: admin
-- ======================================================
CREATE TABLE `admin` (
  `adminID` INT NOT NULL AUTO_INCREMENT,
  `userID` VARCHAR(10) NOT NULL,
  `role` VARCHAR(10) NOT NULL DEFAULT 'Admin',
  `createdAt` DATETIME NOT NULL,
  PRIMARY KEY (`adminID`),
  FOREIGN KEY (`userID`) REFERENCES `user`(`userID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ======================================================
-- Table: club
-- ======================================================
CREATE TABLE `club` (
  `clubID` VARCHAR(10) NOT NULL,
  `clubName` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  `advisor` VARCHAR(150) NOT NULL,
  `adminID` INT DEFAULT NULL,
  `dateEstablished` DATE DEFAULT NULL,
  `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`clubID`),
  UNIQUE KEY `clubName` (`clubName`),
  FOREIGN KEY (`adminID`) REFERENCES `admin`(`adminID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ======================================================
-- Table: club_committee
-- ======================================================
CREATE TABLE `club_committee` (
  `committeeID` INT NOT NULL AUTO_INCREMENT,
  `studentID` VARCHAR(10) NOT NULL,
  `clubID` VARCHAR(10) NOT NULL,
  `position` VARCHAR(50) NOT NULL,
  `assignedDate` DATE NOT NULL,
  PRIMARY KEY (`committeeID`),
  FOREIGN KEY (`studentID`) REFERENCES `student`(`studentID`) ON DELETE CASCADE,
  FOREIGN KEY (`clubID`) REFERENCES `club`(`clubID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ======================================================
-- Table: membership
-- ======================================================
CREATE TABLE `membership` (
  `membershipID` INT NOT NULL AUTO_INCREMENT,
  `studentID` VARCHAR(10) NOT NULL,
  `clubID` VARCHAR(10) NOT NULL,
  `joinDate` DATE NOT NULL,
  `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`membershipID`),
  FOREIGN KEY (`studentID`) REFERENCES `student`(`studentID`) ON DELETE CASCADE,
  FOREIGN KEY (`clubID`) REFERENCES `club`(`clubID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ======================================================
-- Table: event
-- ======================================================
CREATE TABLE `event` (
  `eventID` VARCHAR(10) NOT NULL,
  `clubID` VARCHAR(10) NOT NULL,
  `committeeID` INT NOT NULL,
  `eventName` VARCHAR(100) NOT NULL,
  `eventDescription` TEXT,
  `eventDate` DATE NOT NULL,
  `eventTime` TIME NOT NULL,
  `venueLocation` VARCHAR(100) NOT NULL,
  `maxParticipants` INT NOT NULL CHECK (`maxParticipants` > 0),
  `registrationDeadline` DATETIME NOT NULL,
  `eventStatus` ENUM('Open', 'Closed', 'Cancelled', 'Completed') NOT NULL DEFAULT 'Open',
  `eventGeoLocationLat` DECIMAL(10,8) DEFAULT NULL,
  `eventGeoLocationLng` DECIMAL(11,8) DEFAULT NULL,
  `poster_data` LONGBLOB,
  `poster_type` VARCHAR(30),
  `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`eventID`),
  FOREIGN KEY (`clubID`) REFERENCES `club`(`clubID`) ON DELETE CASCADE,
  FOREIGN KEY (`committeeID`) REFERENCES `club_committee`(`committeeID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ======================================================
-- Table: event_registration
-- ======================================================
CREATE TABLE `event_registration` (
  `registrationID` INT NOT NULL AUTO_INCREMENT,
  `eventID` VARCHAR(10) NOT NULL,
  `studentID` VARCHAR(10) NOT NULL,
  `registrationDate` DATE NOT NULL,
  `registrationStatus` ENUM('Registered', 'Waitlisted', 'Cancelled') NOT NULL DEFAULT 'Registered',
  `waitlistPosition` INT NOT NULL DEFAULT 0,
  `cancellationDate` DATETIME DEFAULT NULL,
  PRIMARY KEY (`registrationID`),
  FOREIGN KEY (`eventID`) REFERENCES `event`(`eventID`) ON DELETE CASCADE,
  FOREIGN KEY (`studentID`) REFERENCES `student`(`studentID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ======================================================
-- Table: attendance
-- ======================================================
CREATE TABLE `attendance` (
  `attendanceID` VARCHAR(10) NOT NULL,
  `registrationID` INT NOT NULL,
  `eventID` VARCHAR(10) NOT NULL,
  `studentID` VARCHAR(10) NOT NULL,
  `attendanceStatus` ENUM('On time', 'Late', 'Absent') NOT NULL,
  `volunteer` TINYINT(1) NOT NULL DEFAULT 0,
  `points` INT NOT NULL,
  `checkInTime` DATETIME DEFAULT NULL,
  PRIMARY KEY (`attendanceID`),
  FOREIGN KEY (`registrationID`) REFERENCES `event_registration`(`registrationID`) ON DELETE CASCADE,
  FOREIGN KEY (`eventID`) REFERENCES `event`(`eventID`) ON DELETE CASCADE,
  FOREIGN KEY (`studentID`) REFERENCES `student`(`studentID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ======================================================
-- SAMPLE DATA (Based on your image)
-- ======================================================

-- Users
INSERT INTO `user` (`userID`, `username`, `email`, `password`, `phoneNumber`, `position`, `status`) VALUES
('101', 'Ainul Mardhiah', 'Ainul@fklclub.com', 'ainul123', '0145908765', 'Student', 'Active'),
('102', 'Diyan Lily', 'diyan@fklclub.com', 'diyan123', '0136542356', 'Student', 'Active'),
('103', 'Emir Eriyan', 'emir@fklclub.com', 'emir123', '0190876547', 'Student', 'Active'),
('104', 'Akma Diani', 'akma@fklclub.com', 'akma123', '019076478', 'Committee', 'Active'),
('105', 'Amira Khalid', 'mira@fklclub.com', 'mira123', '019382190', 'Committee', 'Active'),
('106', 'Fatin Hanan', 'anan@fklclub.com', 'anan123', '0199586900', 'Committee', 'Active'),
('107', 'ADMIN FK', 'Admin@fklclub.com', 'admin123', '0395647269', 'Admin', 'Active');

-- Students (all users except admin)
INSERT INTO `student` (`studentID`, `studentName`, `studentEmail`, `phoneNumber`, `program`, `yearOfStudy`, `totalPoints`, `recognition`) VALUES
('101', 'Ainul Mardhiah', 'Ainul@fklclub.com', '0145908765', 'Data Science', 1, 0, NULL),
('102', 'Diyan Lily', 'diyan@fklclub.com', '0136542356', 'Network Security', 3, 0, NULL),
('103', 'Emir Eriyan', 'emir@fklclub.com', '0190876547', 'Software Engineering', 2, 0, NULL),
('104', 'Akma Diani', 'akma@fklclub.com', '019076478', 'Artificial Intelligence', 4, 0, NULL),
('105', 'Amira Khalid', 'mira@fklclub.com', '019382190', 'Computer Science', 3, 0, NULL),
('106', 'Fatin Hanan', 'anan@fklclub.com', '0199586900', 'Information Technology', 2, 0, NULL);

-- Admin entry
INSERT INTO `admin` (`userID`, `role`, `createdAt`) VALUES
('107', 'Super Admin', NOW());

-- Clubs
INSERT INTO `club` (`clubID`, `clubName`, `description`, `email`, `status`, `advisor`) VALUES
('CLUB01', 'Programming Club', 'Learn coding and web development', 'prog@club.com', 'Active', 'Dr. Ali'),
('CLUB02', 'Innovation Club', 'Creative problem solving', 'innovate@club.com', 'Active', 'Prof. Sarah');

-- Club Committee assignments (using student IDs for committee members)
INSERT INTO `club_committee` (`studentID`, `clubID`, `position`, `assignedDate`) VALUES
('104', 'CLUB01', 'President', CURDATE()),
('105', 'CLUB01', 'Secretary', CURDATE()),
('106', 'CLUB02', 'President', CURDATE());

-- Membership (students join clubs)
INSERT INTO `membership` (`studentID`, `clubID`, `joinDate`, `status`) VALUES
('101', 'CLUB01', CURDATE(), 'Active'),
('102', 'CLUB01', CURDATE(), 'Active'),
('103', 'CLUB02', CURDATE(), 'Active'),
('104', 'CLUB01', CURDATE(), 'Active');

-- Events (committeeID refers to club_committee.committeeID)
INSERT INTO `event` (`eventID`, `clubID`, `committeeID`, `eventName`, `eventDescription`, `eventDate`, `eventTime`, `venueLocation`, `maxParticipants`, `registrationDeadline`, `eventStatus`, `eventGeoLocationLat`, `eventGeoLocationLng`) VALUES
('EVT001', 'CLUB01', 1, 'AI Ethics Workshop', 'Workshop on AI ethics', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '14:00:00', 'Multimedia Hall', 50, DATE_ADD(NOW(), INTERVAL 5 DAY), 'Open', 3.54320000, 103.42840000),
('EVT002', 'CLUB01', 1, 'Charity Run 2026', 'Annual charity run', DATE_ADD(CURDATE(), INTERVAL 14 DAY), '07:00:00', 'University Stadium', 100, DATE_ADD(NOW(), INTERVAL 10 DAY), 'Open', NULL, NULL);

-- Event Registrations
INSERT INTO `event_registration` (`eventID`, `studentID`, `registrationDate`, `registrationStatus`, `waitlistPosition`) VALUES
('EVT001', '101', CURDATE(), 'Registered', 0),
('EVT001', '102', CURDATE(), 'Registered', 0),
('EVT002', '103', CURDATE(), 'Registered', 0);

-- Attendance
INSERT INTO `attendance` (`attendanceID`, `registrationID`, `eventID`, `studentID`, `attendanceStatus`, `volunteer`, `points`, `checkInTime`) VALUES
('A001', 1, 'EVT001', '101', 'On time', 0, 10, NOW()),
('A002', 2, 'EVT001', '102', 'Late', 1, 15, NOW());