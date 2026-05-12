-- ============================================================
-- HR Portal - Database Initialization
-- VULNERABLE: Passwords stored as plain text (CWE-256)
-- ============================================================

CREATE DATABASE IF NOT EXISTS hrportal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hrportal;

-- -------------------------------------------------------
-- Table: users
-- VULNERABLE: password column stores plain text
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50)  NOT NULL,
    password VARCHAR(255) NOT NULL,   -- VULNERABLE: Plain Text Password
    email    VARCHAR(100),
    role     VARCHAR(20)  DEFAULT 'employee',
    department VARCHAR(50),
    created_at TIMESTAMP  DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- Table: employees  (contains PII / salary data)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS employees (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT,
    full_name   VARCHAR(100),
    department  VARCHAR(50),
    position    VARCHAR(100),
    salary      DECIMAL(10,2),
    phone       VARCHAR(20),
    address     TEXT,
    national_id VARCHAR(20),
    hire_date   DATE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- -------------------------------------------------------
-- Table: comments  (for Stored XSS demo)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS comments (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    author     VARCHAR(100),
    content    TEXT,          -- VULNERABLE: Stored without sanitisation
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- Table: logs
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS logs (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50),
    action     TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- Seed: users  (VULNERABLE: all passwords in plain text)
-- -------------------------------------------------------
INSERT INTO users (username, password, email, role, department) VALUES
('admin',          'admin123',    'admin@corp.local',         'admin',    'IT'),
('john.doe',       'password123', 'john.doe@corp.local',      'employee', 'Engineering'),
('jane.smith',     'jane2024',    'jane.smith@corp.local',    'employee', 'Marketing'),
('bob.wilson',     'bob@123',     'bob.wilson@corp.local',    'employee', 'Finance'),
('alice.johnson',  'alice456',    'alice.johnson@corp.local', 'manager',  'Engineering'),
('charlie.brown',  'charlie789',  'charlie.brown@corp.local', 'employee', 'HR'),
('diana.prince',   'diana2024',   'diana.prince@corp.local',  'employee', 'Legal'),
('eve.anderson',   'eve@pass',    'eve.anderson@corp.local',  'employee', 'IT'),
('frank.miller',   'frank123',    'frank.miller@corp.local',  'employee', 'Operations'),
('grace.taylor',   'grace@hr',    'grace.taylor@corp.local',  'hr',       'HR');

-- -------------------------------------------------------
-- Seed: employees
-- -------------------------------------------------------
INSERT INTO employees (user_id, full_name, department, position, salary, phone, address, national_id, hire_date) VALUES
(1,  'System Administrator', 'IT',          'System Administrator',   150000.00, '02-123-4567',  '99 Corp Tower, Chatuchak, Bangkok 10900',           '1-1001-00001-00-0', '2020-01-01'),
(2,  'John Doe',             'Engineering', 'Senior Software Engineer', 85000.00, '081-234-5678', '123 Sukhumvit Soi 11, Watthana, Bangkok 10110',          '1-1002-00002-00-0', '2021-03-15'),
(3,  'Jane Smith',           'Marketing',   'Marketing Specialist',    75000.00, '082-345-6789',  '456 Silom Rd, Bang Rak, Bangkok 10500',                  '1-1003-00003-00-0', '2021-06-01'),
(4,  'Bob Wilson',           'Finance',     'Financial Analyst',       90000.00, '083-456-7890',  '789 Sathorn Rd, Yannawa, Bangkok 10120',                 '1-1004-00004-00-0', '2020-09-10'),
(5,  'Alice Johnson',        'Engineering', 'Engineering Manager',    120000.00, '084-567-8901',  '321 Rama IV Rd, Khlong Toei, Bangkok 10110',             '1-1005-00005-00-0', '2019-04-20'),
(6,  'Charlie Brown',        'HR',          'HR Officer',              70000.00, '085-678-9012',  '654 Ratchadaphisek Rd, Din Daeng, Bangkok 10400',        '1-1006-00006-00-0', '2022-01-05'),
(7,  'Diana Prince',         'Legal',       'Legal Counsel',          110000.00, '086-789-0123',  '987 Wireless Rd, Pathum Wan, Bangkok 10330',             '1-1007-00007-00-0', '2020-07-15'),
(8,  'Eve Anderson',         'IT',          'Network Engineer',        88000.00, '087-890-1234',  '246 Phahon Yothin Rd, Phaya Thai, Bangkok 10400',        '1-1008-00008-00-0', '2021-11-20'),
(9,  'Frank Miller',         'Operations',  'Operations Analyst',      72000.00, '088-901-2345',  '135 Lat Phrao Rd, Lat Phrao, Bangkok 10230',             '1-1009-00009-00-0', '2022-03-01'),
(10, 'Grace Taylor',         'HR',          'HR Manager',              95000.00, '089-012-3456',  '468 On Nut Rd, Suan Luang, Bangkok 10250',               '1-1010-00010-00-0', '2019-08-12');

-- -------------------------------------------------------
-- Seed: comments
-- -------------------------------------------------------
INSERT INTO comments (author, content) VALUES
('admin',         'Welcome to HR Portal. Please review and update your profile information.'),
('john.doe',      'Q1 performance reviews are due next Friday. Please submit your self-evaluation form.'),
('alice.johnson', 'Team building event scheduled for next month at Kasetsart Conference Center.'),
('grace.taylor',  'Annual leave requests for December must be submitted by November 15.');

-- -------------------------------------------------------
-- Seed: logs
-- -------------------------------------------------------
INSERT INTO logs (username, action, ip_address, user_agent) VALUES
('admin',         'User login successful',                      '192.168.1.1',   'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
('john.doe',      'Viewed employee profile ID: 2',             '192.168.1.10',  'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
('admin',         'Created new user account: frank.miller',    '192.168.1.1',   'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
('alice.johnson', 'Downloaded file: salary_report_2024.pdf',   '192.168.1.15',  'Mozilla/5.0 (Macintosh; Intel Mac OS X)'),
('admin',         'System configuration backup completed',      '192.168.1.1',   'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');
