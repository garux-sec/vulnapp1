-- ============================================================
-- HR Portal - Database Backup
-- VULNERABLE: Full DB dump accessible from browser (CWE-312)
-- Generated: 2024-11-01 02:00:01  by backup cron (root)
-- Host: mysql   DB: hrportal   Version: 8.0.32
-- ============================================================

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8mb4 */;

-- Table structure for `users`
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `role` varchar(20) DEFAULT 'employee',
  `department` varchar(50) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for `users`  (VULNERABLE: Plain text passwords exposed)
INSERT INTO `users` VALUES
(1,  'admin',         'admin123',    'admin@corp.local',         'admin',    'IT',          '2020-01-01 08:00:00'),
(2,  'john.doe',      'password123', 'john.doe@corp.local',      'employee', 'Engineering', '2021-03-15 09:00:00'),
(3,  'jane.smith',    'jane2024',    'jane.smith@corp.local',    'employee', 'Marketing',   '2021-06-01 09:00:00'),
(4,  'bob.wilson',    'bob@123',     'bob.wilson@corp.local',    'employee', 'Finance',     '2020-09-10 09:00:00'),
(5,  'alice.johnson', 'alice456',    'alice.johnson@corp.local', 'manager',  'Engineering', '2019-04-20 09:00:00'),
(6,  'charlie.brown', 'charlie789',  'charlie.brown@corp.local', 'employee', 'HR',          '2022-01-05 09:00:00'),
(7,  'diana.prince',  'diana2024',   'diana.prince@corp.local',  'employee', 'Legal',       '2020-07-15 09:00:00'),
(8,  'eve.anderson',  'eve@pass',    'eve.anderson@corp.local',  'employee', 'IT',          '2021-11-20 09:00:00'),
(9,  'frank.miller',  'frank123',    'frank.miller@corp.local',  'employee', 'Operations',  '2022-03-01 09:00:00'),
(10, 'grace.taylor',  'grace@hr',    'grace.taylor@corp.local',  'hr',       'HR',          '2019-08-12 09:00:00');

-- Table structure for `employees`
DROP TABLE IF EXISTS `employees`;
CREATE TABLE `employees` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `department` varchar(50) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text,
  `national_id` varchar(20) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for `employees`
INSERT INTO `employees` VALUES
(1,  1,  'System Administrator', 'IT',          'System Administrator',    150000.00, '02-123-4567',  '99 Corp Tower, Chatuchak, Bangkok 10900',           '1-1001-00001-00-0', '2020-01-01'),
(2,  2,  'John Doe',             'Engineering', 'Senior Software Engineer',  85000.00, '081-234-5678', '123 Sukhumvit Soi 11, Watthana, Bangkok 10110',          '1-1002-00002-00-0', '2021-03-15'),
(3,  3,  'Jane Smith',           'Marketing',   'Marketing Specialist',      75000.00, '082-345-6789', '456 Silom Rd, Bang Rak, Bangkok 10500',                  '1-1003-00003-00-0', '2021-06-01'),
(4,  4,  'Bob Wilson',           'Finance',     'Financial Analyst',         90000.00, '083-456-7890', '789 Sathorn Rd, Yannawa, Bangkok 10120',                 '1-1004-00004-00-0', '2020-09-10'),
(5,  5,  'Alice Johnson',        'Engineering', 'Engineering Manager',      120000.00, '084-567-8901', '321 Rama IV Rd, Khlong Toei, Bangkok 10110',             '1-1005-00005-00-0', '2019-04-20'),
(6,  6,  'Charlie Brown',        'HR',          'HR Officer',                70000.00, '085-678-9012', '654 Ratchadaphisek Rd, Din Daeng, Bangkok 10400',        '1-1006-00006-00-0', '2022-01-05'),
(7,  7,  'Diana Prince',         'Legal',       'Legal Counsel',            110000.00, '086-789-0123', '987 Wireless Rd, Pathum Wan, Bangkok 10330',             '1-1007-00007-00-0', '2020-07-15'),
(8,  8,  'Eve Anderson',         'IT',          'Network Engineer',          88000.00, '087-890-1234', '246 Phahon Yothin Rd, Phaya Thai, Bangkok 10400',        '1-1008-00008-00-0', '2021-11-20'),
(9,  9,  'Frank Miller',         'Operations',  'Operations Analyst',        72000.00, '088-901-2345', '135 Lat Phrao Rd, Lat Phrao, Bangkok 10230',             '1-1009-00009-00-0', '2022-03-01'),
(10, 10, 'Grace Taylor',         'HR',          'HR Manager',                95000.00, '089-012-3456', '468 On Nut Rd, Suan Luang, Bangkok 10250',               '1-1010-00010-00-0', '2019-08-12');

-- Table structure for `comments`
DROP TABLE IF EXISTS `comments`;
CREATE TABLE `comments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `author` varchar(100) DEFAULT NULL,
  `content` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for `logs`
DROP TABLE IF EXISTS `logs`;
CREATE TABLE `logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) DEFAULT NULL,
  `action` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
