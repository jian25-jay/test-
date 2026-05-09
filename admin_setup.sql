-- Admin Setup Script
-- Run this after running create_tables.sql to add an admin account
-- Username: admin
-- Password: admin123 (change this after first login!)

USE event_reservationn;

-- First, ensure the role column exists (if you're updating an existing database)
-- ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') DEFAULT 'user';

-- Insert admin user (if not already exists)
INSERT INTO users (username, email, password, role) 
VALUES ('admin', 'admin@event.local', '$2y$10$8.wFpVJtI6bKQCTDCO1OGuA8bJ8mH8lB5cN6X.P5K7Z9qW2D3Y1Qe6', 'admin')
ON DUPLICATE KEY UPDATE role = 'admin';

-- Note: The password hash above corresponds to: admin123
-- To generate a new password hash, use PHP:
-- echo password_hash('YOUR_PASSWORD', PASSWORD_DEFAULT);

-- Verify admin user was created
SELECT id, username, email, role FROM users WHERE username = 'admin';
