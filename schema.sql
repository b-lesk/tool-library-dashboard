-- Tool Library Dashboard schema + sample data (MySQL 8).
-- Running this drops and recreates the database.
DROP DATABASE IF EXISTS tool_library;
CREATE DATABASE tool_library CHARACTER SET utf8mb4;
USE tool_library;

CREATE TABLE staff (
  username      VARCHAR(40) PRIMARY KEY,
  full_name     VARCHAR(80) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_manager    BOOLEAN NOT NULL DEFAULT FALSE,
  joined_on     DATE NOT NULL
);

CREATE TABLE category (
  name VARCHAR(40) PRIMARY KEY
);

CREATE TABLE tool (
  tool_id     INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(80) NOT NULL,
  category    VARCHAR(40) NOT NULL,
  serial_no   VARCHAR(40) NULL UNIQUE,
  donated_on  DATE NOT NULL,
  retired     BOOLEAN NOT NULL DEFAULT FALSE,
  added_by    VARCHAR(40) NOT NULL,
  FOREIGN KEY (category) REFERENCES category(name),
  FOREIGN KEY (added_by) REFERENCES staff(username)
);

CREATE TABLE member (
  member_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(80) NOT NULL,
  email     VARCHAR(120) NOT NULL UNIQUE,
  phone     VARCHAR(20) NOT NULL
);

CREATE TABLE loan (
  loan_id     INT AUTO_INCREMENT PRIMARY KEY,
  tool_id     INT NOT NULL,
  member_id   INT NOT NULL,
  out_on      DATE NOT NULL,
  due_on      DATE NOT NULL,
  returned_on DATE NULL,
  FOREIGN KEY (tool_id) REFERENCES tool(tool_id),
  FOREIGN KEY (member_id) REFERENCES member(member_id),
  CHECK (due_on >= out_on),
  CHECK (returned_on IS NULL OR returned_on >= out_on)
);

CREATE TABLE repair (
  repair_id   INT AUTO_INCREMENT PRIMARY KEY,
  tool_id     INT NOT NULL,
  repaired_on DATE NOT NULL,
  cost        DECIMAL(8,2) NOT NULL CHECK (cost >= 0),
  note        VARCHAR(200) NOT NULL,
  FOREIGN KEY (tool_id) REFERENCES tool(tool_id)
);

-- Sample data. Both accounts use the password "demo123".
INSERT INTO staff VALUES
 ('manager', 'Morgan Lee', '$2y$10$TXvMM5lJciJZDMsEoJDHqOjOKLOLKzhOLMhg3XLwmIU0L8P7FFsNy', TRUE,  '2024-03-01'),
 ('helper',  'Sam Ortiz',  '$2y$10$TXvMM5lJciJZDMsEoJDHqOjOKLOLKzhOLMhg3XLwmIU0L8P7FFsNy', FALSE, '2025-06-15');

INSERT INTO category VALUES ('Power tools'), ('Hand tools'), ('Garden'), ('Ladders');

INSERT INTO tool (name, category, serial_no, donated_on, retired, added_by) VALUES
 ('Cordless drill',     'Power tools', 'DR-1001', '2025-01-10', FALSE, 'manager'),
 ('Circular saw',       'Power tools', 'CS-2040', '2025-02-02', FALSE, 'manager'),
 ('Orbital sander',     'Power tools', NULL,      '2025-04-18', FALSE, 'helper'),
 ('Socket set',         'Hand tools',  NULL,      '2025-01-22', FALSE, 'helper'),
 ('Pipe wrench',        'Hand tools',  NULL,      '2025-07-09', TRUE,  'manager'),
 ('Hedge trimmer',      'Garden',      'HT-0007', '2025-03-30', FALSE, 'manager'),
 ('Wheelbarrow',        'Garden',      NULL,      '2025-05-05', FALSE, 'helper'),
 ('8 ft step ladder',   'Ladders',     'LD-0800', '2025-02-14', FALSE, 'manager');

INSERT INTO member (full_name, email, phone) VALUES
 ('Priya Nair',    'priya@example.com',  '404-555-0101'),
 ('Jordan Kim',    'jordan@example.com', '404-555-0102'),
 ('Alex Romero',   'alex@example.com',   '404-555-0103'),
 ('Taylor Brooks', 'taylor@example.com', '404-555-0104');

INSERT INTO loan (tool_id, member_id, out_on, due_on, returned_on) VALUES
 (1, 1, '2026-08-02', '2026-08-09', '2026-08-08'),
 (2, 2, '2026-08-15', '2026-08-22', '2026-08-25'),
 (6, 3, '2026-09-03', '2026-09-10', '2026-09-09'),
 (1, 4, '2026-09-20', '2026-09-27', '2026-09-26'),
 (8, 1, '2026-10-05', '2026-10-12', '2026-10-12'),
 (4, 2, '2026-10-18', '2026-10-25', '2026-10-30'),
 (7, 3, '2026-11-01', '2026-11-08', '2026-11-07'),
 (3, 4, '2026-11-12', '2026-11-19', NULL),
 (1, 2, '2026-12-01', '2026-12-08', NULL);

INSERT INTO repair (tool_id, repaired_on, cost, note) VALUES
 (1, '2026-08-20', 18.50, 'New battery contacts'),
 (2, '2026-09-01', 42.00, 'Blade replacement'),
 (6, '2026-09-15', 12.75, 'Sharpened blades'),
 (5, '2026-10-02', 25.00, 'Cracked jaw, retired after repair attempt'),
 (2, '2026-11-10', 9.99,  'Dust bag');
