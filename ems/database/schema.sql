-- Event Management System schema (MySQL 8 / MariaDB 10.4+, InnoDB, utf8mb4)
CREATE DATABASE IF NOT EXISTS ems_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ems_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS feedback, notifications, password_resets, audit_logs, registration_history, registrations, events, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','organizer','participant') NOT NULL DEFAULT 'participant',
  phone VARCHAR(20) NULL,
  organization VARCHAR(150) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role)
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB;

CREATE TABLE events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizer_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  venue VARCHAR(200) NOT NULL,
  start_datetime DATETIME NOT NULL,
  end_datetime DATETIME NOT NULL,
  registration_opens_at DATETIME NOT NULL,
  registration_closes_at DATETIME NOT NULL,
  capacity INT UNSIGNED NOT NULL,
  image VARCHAR(255) NULL,
  publication_status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  event_status ENUM('scheduled','cancelled','completed') NOT NULL DEFAULT 'scheduled',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_events_organizer FOREIGN KEY (organizer_id) REFERENCES users(id),
  CONSTRAINT fk_events_category FOREIGN KEY (category_id) REFERENCES categories(id),
  CONSTRAINT chk_events_capacity CHECK (capacity > 0),
  CONSTRAINT chk_events_dates CHECK (end_datetime > start_datetime),
  CONSTRAINT chk_events_reg CHECK (registration_closes_at > registration_opens_at),
  KEY idx_events_list (publication_status, event_status, start_datetime),
  KEY idx_events_organizer (organizer_id),
  KEY idx_events_category (category_id),
  FULLTEXT KEY ft_events_search (title, description, venue)
) ENGINE=InnoDB;

CREATE TABLE registrations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  ticket_code CHAR(10) NOT NULL,
  status ENUM('registered','waitlisted','cancelled') NOT NULL DEFAULT 'registered',
  attendance_status ENUM('pending','present','absent') NOT NULL DEFAULT 'pending',
  registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cancelled_at DATETIME NULL,
  attendance_marked_at DATETIME NULL,
  attendance_marked_by INT UNSIGNED NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  -- One row per (event, user): duplicate registrations are impossible at DB level.
  -- Re-registering after a cancellation re-activates the row; history is kept below.
  UNIQUE KEY uq_registration (event_id, user_id),
  UNIQUE KEY uq_ticket_code (ticket_code),
  KEY idx_reg_user (user_id),
  KEY idx_reg_event_status (event_id, status),
  CONSTRAINT fk_reg_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  CONSTRAINT fk_reg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_reg_marker FOREIGN KEY (attendance_marked_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE registration_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  registration_id INT UNSIGNED NOT NULL,
  action ENUM('registered','waitlisted','promoted','cancelled','re-registered','present','absent','pending','cancelled_by_staff') NOT NULL,
  performed_by INT UNSIGNED NULL,
  note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_hist_reg (registration_id),
  CONSTRAINT fk_hist_reg FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE,
  CONSTRAINT fk_hist_user FOREIGN KEY (performed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action VARCHAR(60) NOT NULL,
  entity_type VARCHAR(40) NULL,
  entity_id INT UNSIGNED NULL,
  details VARCHAR(500) NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_created (created_at),
  KEY idx_audit_user (user_id),
  KEY idx_audit_action (action),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reset_token (token_hash),
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  message VARCHAR(255) NOT NULL,
  link VARCHAR(255) NULL,
  read_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif_user (user_id, read_at),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE feedback (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment VARCHAR(1000) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_feedback (event_id, user_id),
  CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT fk_fb_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  CONSTRAINT fk_fb_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------- Seed data ----------------
-- All demo accounts use the password:  Admin@123   (change after first login!)
INSERT INTO users (name,email,password_hash,role,phone,organization) VALUES
('System Admin','admin@ems.local','$2y$10$t76CNy55iWdg8s92Vsx.een5mhzbRNRjET/gHgg8jB1NsD0/nQ8fO','admin','9800000001',NULL),
('Olivia Organizer','organizer@ems.local','$2y$10$t76CNy55iWdg8s92Vsx.een5mhzbRNRjET/gHgg8jB1NsD0/nQ8fO','organizer','9800000002','Himal Events Co.'),
('Omar Organizer','organizer2@ems.local','$2y$10$t76CNy55iWdg8s92Vsx.een5mhzbRNRjET/gHgg8jB1NsD0/nQ8fO','organizer','9800000003','Tech Nepal'),
('Paula Participant','participant@ems.local','$2y$10$t76CNy55iWdg8s92Vsx.een5mhzbRNRjET/gHgg8jB1NsD0/nQ8fO','participant','9800000004',NULL),
('Pranav Participant','participant2@ems.local','$2y$10$t76CNy55iWdg8s92Vsx.een5mhzbRNRjET/gHgg8jB1NsD0/nQ8fO','participant','9800000005',NULL);

INSERT INTO categories (name,description) VALUES
('Conference','Professional conferences and summits'),
('Workshop','Hands-on learning sessions'),
('Concert','Live music and performances'),
('Sports','Tournaments and fitness events'),
('Networking','Meetups and community gatherings');

INSERT INTO events (organizer_id,category_id,title,description,venue,start_datetime,end_datetime,registration_opens_at,registration_closes_at,capacity,publication_status) VALUES
(2,1,'Web Dev Summit 2026','A full-day conference on modern web development, covering PHP, databases, performance and security.','Soaltee Crowne Plaza, Kathmandu', DATE_ADD(NOW(), INTERVAL 20 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 20 DAY), INTERVAL 8 HOUR), DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 18 DAY), 100,'published'),
(2,2,'PHP MVC Workshop','Build a custom MVC framework from scratch. Bring a laptop with XAMPP installed.','Patan Tech Hub, Lalitpur', DATE_ADD(NOW(), INTERVAL 7 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 7 DAY), INTERVAL 4 HOUR), DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_ADD(NOW(), INTERVAL 5 DAY), 2,'published'),
(3,3,'Acoustic Night','An unplugged evening with local artists.','Moksh Garden, Jhamsikhel', DATE_ADD(NOW(), INTERVAL 12 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 12 DAY), INTERVAL 3 HOUR), DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 11 DAY), 150,'published'),
(3,5,'Startup Networking Mixer','Meet founders, investors and engineers.','Hotel Annapurna, Kathmandu', DATE_ADD(NOW(), INTERVAL 30 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 30 DAY), INTERVAL 3 HOUR), DATE_ADD(NOW(), INTERVAL 5 DAY), DATE_ADD(NOW(), INTERVAL 28 DAY), 60,'published'),
(2,4,'City 5K Fun Run','Community run - all fitness levels welcome. (Draft)','Tudikhel, Kathmandu', DATE_ADD(NOW(), INTERVAL 45 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 45 DAY), INTERVAL 3 HOUR), DATE_ADD(NOW(), INTERVAL 10 DAY), DATE_ADD(NOW(), INTERVAL 40 DAY), 300,'draft');

-- Sample registrations (capacity-2 workshop is full, so a third user can test the waitlist)
INSERT INTO registrations (event_id,user_id,status,ticket_code) VALUES
(2,4,'registered','TKT0000001'),(2,5,'registered','TKT0000002'),
(1,4,'registered','TKT0000003'),(3,5,'registered','TKT0000004');
INSERT INTO registration_history (registration_id,action,performed_by) VALUES (1,'registered',4),(2,'registered',5),(3,'registered',4),(4,'registered',5);

-- Extra demo participants + registrations spread over the last two weeks (makes the dashboard charts meaningful)
INSERT INTO users (name,email,password_hash,role,phone) SELECT CONCAT('Demo User ',n), CONCAT('demo',n,'@ems.local'), password_hash, 'participant', NULL
FROM (SELECT 1 n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8) t, (SELECT password_hash FROM users WHERE id=1) p;
INSERT INTO registrations (event_id,user_id,status,ticket_code,registered_at)
SELECT e.ev, u.id, 'registered', CONCAT('DM', LPAD(u.id,3,'0'), LPAD(e.ev,3,'0'), 'X'), DATE_SUB(NOW(), INTERVAL ((u.id*3 + e.ev*5) % 14) DAY)
FROM (SELECT 1 ev UNION SELECT 3 UNION SELECT 4) e JOIN users u ON u.email LIKE 'demo%@ems.local' AND (u.id + e.ev) % 3 <> 0;
INSERT INTO registrations (event_id,user_id,status,ticket_code,registered_at)
SELECT 2, u.id, 'waitlisted', CONCAT('WL', LPAD(u.id,3,'0'), '0002X'), DATE_SUB(NOW(), INTERVAL 1 DAY) FROM users u WHERE u.email IN ('demo1@ems.local','demo2@ems.local');
INSERT INTO registration_history (registration_id, action) SELECT id, status FROM registrations WHERE id > 4;
UPDATE registrations SET status='cancelled', cancelled_at=NOW() WHERE ticket_code LIKE 'DM%' AND MOD(id,7)=0;
