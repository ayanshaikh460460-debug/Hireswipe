-- HireSwipe database (MySQL / MariaDB). Import this once in phpMyAdmin.
CREATE DATABASE IF NOT EXISTS hireswipe CHARACTER SET utf8mb4;
USE hireswipe;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `phone` VARCHAR(255),
  `password_hash` VARCHAR(255),
  `first_name` VARCHAR(255),
  `last_name` VARCHAR(255),
  `google_id` VARCHAR(255),
  `facebook_id` VARCHAR(255),
  `phone_otp_hash` VARCHAR(255),
  `phone_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `phone_otp_expires` INT,
  `phone_otp_tries` INT,
  `phone_otp_sent_at` INT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS employees (
  id INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `age` INT,
  `seeded` TINYINT(1) NOT NULL DEFAULT 0,
  `full_name` VARCHAR(255),
  `location` VARCHAR(255),
  `nationality` VARCHAR(255),
  `qualification` VARCHAR(255),
  `experience` VARCHAR(255),
  `expected_salary` VARCHAR(255),
  `employment_type` VARCHAR(255),
  `picture` VARCHAR(255),
  `cv` VARCHAR(255),
  `industries` VARCHAR(500),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS employers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `company` VARCHAR(255) NOT NULL DEFAULT '',
  `location` VARCHAR(255) NOT NULL DEFAULT '',
  `industry` VARCHAR(255) NOT NULL DEFAULT '',
  `logo` VARCHAR(255),
  `logo_name` VARCHAR(255),
  `address` VARCHAR(255),
  `lat` DOUBLE,
  `lng` DOUBLE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS jobs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  `employer_id` INT NOT NULL,
  `company` VARCHAR(255),
  `position` VARCHAR(255),
  `industry` VARCHAR(255),
  `location` VARCHAR(255),
  `address` VARCHAR(255),
  `employment_type` VARCHAR(255),
  `job_type` VARCHAR(255),
  `workplace_type` VARCHAR(255),
  `experience` VARCHAR(255),
  `salary` VARCHAR(255),
  `job_detail` TEXT,
  `lat` DOUBLE,
  `lng` DOUBLE,
  `status` VARCHAR(20) NOT NULL DEFAULT 'open',
  `posted_at` VARCHAR(32),
  FOREIGN KEY (employer_id) REFERENCES employers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  `job_id` INT NOT NULL,
  `employee_id` INT NOT NULL,
  `status` VARCHAR(255),
  `applied_at` VARCHAR(32),
  `employer_interest` TINYINT(1) NOT NULL DEFAULT 0,
  `interest_at` VARCHAR(32),
  FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS swipes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `job_id` INT NOT NULL,
  `action` VARCHAR(255),
  `at` VARCHAR(32)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS candidate_swipes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  `employer_user_id` INT NOT NULL,
  `employee_id` INT NOT NULL,
  `action` VARCHAR(255),
  `at` VARCHAR(32)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS invites (
  id INT AUTO_INCREMENT PRIMARY KEY,
  `employer_user_id` INT,
  `employee_id` INT,
  `job_id` INT,
  `status` VARCHAR(255),
  `at` VARCHAR(32),
  `responded_at` VARCHAR(32)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS interviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  `job_id` INT,
  `employee_id` INT,
  `employer_user_id` INT,
  `employee_user_id` INT,
  `source` VARCHAR(255),
  `link` VARCHAR(255),
  `at` VARCHAR(32)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `type` VARCHAR(255),
  `title` VARCHAR(255),
  `text` TEXT,
  `link` VARCHAR(255),
  `read` TINYINT(1) NOT NULL DEFAULT 0,
  `seeded` TINYINT(1) NOT NULL DEFAULT 0,
  `at` VARCHAR(32),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
