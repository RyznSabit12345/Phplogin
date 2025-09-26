-- =====================================================
-- Email Activation System Database Setup
-- =====================================================
-- This SQL file creates the database and table structure
-- for the email activation system
-- =====================================================

-- Create database (uncomment if needed)
-- CREATE DATABASE IF NOT EXISTS `login_email_verification` 
-- CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `login_email_verification`;

-- =====================================================
-- Table: tbl_user
-- Purpose: Stores user information and activation data
-- =====================================================

CREATE TABLE IF NOT EXISTS `tbl_user` (
  `tbl_user_id` int(11) NOT NULL AUTO_INCREMENT,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `contact_number` varchar(20) NOT NULL,
  `email` varchar(255) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `activation_token_hash` varchar(64) NULL,
  `activation_status` enum('pending', 'activated', 'suspended') DEFAULT 'pending',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`tbl_user_id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `activation_status` (`activation_status`),
  KEY `activation_token_hash` (`activation_token_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Sample Data (Optional - for testing)
-- =====================================================

-- Uncomment the following lines to insert sample data
-- INSERT INTO `tbl_user` (`first_name`, `last_name`, `contact_number`, `email`, `username`, `password`, `activation_status`) 
-- VALUES 
-- ('John', 'Doe', '09123456789', 'john.doe@example.com', 'johndoe', '$2y$10$example_hash_here', 'activated'),
-- ('Jane', 'Smith', '09987654321', 'jane.smith@example.com', 'janesmith', '$2y$10$example_hash_here', 'pending');

-- =====================================================
-- Database Setup Complete
-- =====================================================
-- Your email activation system is now ready to use!
-- 
-- Table Structure:
-- - tbl_user_id: Primary key, auto-increment
-- - first_name, last_name: User's full name
-- - contact_number: Phone number
-- - email: Email address (unique)
-- - username: Username (unique)
-- - password: Hashed password
-- - activation_token_hash: Token for email activation
-- - activation_status: 'pending', 'activated', or 'suspended'
-- - created_at, updated_at: Timestamps
-- =====================================================
