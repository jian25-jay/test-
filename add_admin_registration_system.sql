-- Migration to add Admin Registration System
-- Run this SQL if you have an existing database and want to add the admin registration feature

USE event_reservationn;

-- Create pending_admin_registrations table
CREATE TABLE IF NOT EXISTS pending_admin_registrations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(255) NOT NULL UNIQUE,
  email VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  confirmation_token VARCHAR(255) NOT NULL UNIQUE,
  registered_by INT NOT NULL,
  status ENUM('pending', 'confirmed', 'rejected', 'expired') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  confirmed_at TIMESTAMP NULL,
  expired_at TIMESTAMP NULL,
  FOREIGN KEY (registered_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Verify table was created
SELECT 'pending_admin_registrations table created successfully' as result;
