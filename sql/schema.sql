-- ============================================================================
-- Bulk Order Assignment System - Database Schema
-- ============================================================================
-- This schema supports a high-volume order assignment system that efficiently
-- assigns thousands of daily orders to available couriers based on location,
-- capacity, and availability constraints.
--
-- Key Design Decisions:
-- 1. InnoDB engine for ACID transactions and row-level locking
-- 2. Strategic indexes for high-volume query patterns
-- 3. Foreign key constraints for referential integrity
-- 4. CHECK constraints for business rule enforcement
-- 5. Composite indexes for common multi-column queries
-- ============================================================================

-- Drop existing tables if they exist (for clean reinstall)
DROP TABLE IF EXISTS assignment_logs;
DROP TABLE IF EXISTS assignments;
DROP TABLE IF EXISTS courier_locations;
DROP TABLE IF EXISTS couriers;
DROP TABLE IF EXISTS orders;

-- ============================================================================
-- ORDERS TABLE
-- ============================================================================
-- Stores delivery order information with status tracking
--
-- Design Notes:
-- - status ENUM enforces valid state transitions (NEW -> ASSIGNED/UNASSIGNED)
-- - idx_status_location composite index optimizes the most common query:
--   "fetch unassigned orders for a specific location"
-- - idx_order_date supports date-range queries for reporting
-- - DECIMAL(10,2) for order_value provides precision for currency
-- ============================================================================

CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    delivery_location VARCHAR(100) NOT NULL,
    order_value DECIMAL(10, 2) NOT NULL,
    status ENUM('NEW', 'ASSIGNED', 'UNASSIGNED') NOT NULL DEFAULT 'NEW',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Composite index for fetching unassigned orders by location
    -- This is the most frequent query pattern in the system
    INDEX idx_status_location (status, delivery_location),
    
    -- Index for date-range queries and reporting
    INDEX idx_order_date (order_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Stores delivery orders with status tracking for assignment workflow';

-- ============================================================================
-- COURIERS TABLE
-- ============================================================================
-- Stores courier information with capacity tracking
--
-- Design Notes:
-- - daily_capacity: Maximum orders a courier can handle per day
-- - current_assigned_count: Real-time tracking of assigned orders
-- - CHECK constraints enforce capacity invariant (count <= capacity)
-- - idx_capacity optimizes "find available couriers" queries
-- - is_active flag allows soft-deletion without breaking foreign keys
-- ============================================================================

CREATE TABLE couriers (
    courier_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    daily_capacity INT NOT NULL DEFAULT 50,
    current_assigned_count INT NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Index for finding available couriers (WHERE current < capacity)
    INDEX idx_capacity (current_assigned_count, daily_capacity),
    
    -- Index for filtering active couriers
    INDEX idx_active (is_active),
    
    -- Business rule: assigned count cannot be negative
    CHECK (current_assigned_count >= 0),
    
    -- Business rule: assigned count cannot exceed capacity
    CHECK (current_assigned_count <= daily_capacity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Stores courier information with real-time capacity tracking';

-- ============================================================================
-- COURIER_LOCATIONS TABLE
-- ============================================================================
-- Many-to-many relationship between couriers and serviceable locations
--
-- Design Notes:
-- - Normalized design allows couriers to service multiple locations
-- - idx_location optimizes "find couriers for location X" queries
-- - unique_courier_location prevents duplicate entries
-- - CASCADE delete removes locations when courier is deleted
-- ============================================================================

CREATE TABLE courier_locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    courier_id INT NOT NULL,
    location VARCHAR(100) NOT NULL,
    
    -- Foreign key with CASCADE delete
    FOREIGN KEY (courier_id) REFERENCES couriers(courier_id) ON DELETE CASCADE,
    
    -- Prevent duplicate location entries per courier
    UNIQUE KEY unique_courier_location (courier_id, location),
    
    -- Index for finding couriers by location (most common query)
    INDEX idx_location (location)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Maps couriers to their serviceable delivery locations';

-- ============================================================================
-- ASSIGNMENTS TABLE
-- ============================================================================
-- Records the assignment relationship between orders and couriers
--
-- Design Notes:
-- - unique_order_assignment enforces "one order, one courier" rule
-- - idx_courier_date supports "courier assignments by date" queries
-- - idx_assignment_date supports date-range reporting
-- - CASCADE delete maintains referential integrity
-- - assignment_date defaults to current timestamp for audit trail
-- ============================================================================

CREATE TABLE assignments (
    assignment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    courier_id INT NOT NULL,
    assignment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Foreign keys with CASCADE delete
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (courier_id) REFERENCES couriers(courier_id) ON DELETE CASCADE,
    
    -- CRITICAL: Prevents duplicate assignments (one order = one courier)
    UNIQUE KEY unique_order_assignment (order_id),
    
    -- Index for querying courier assignments by date
    INDEX idx_courier_date (courier_id, assignment_date),
    
    -- Index for date-range queries and reporting
    INDEX idx_assignment_date (assignment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Records order-to-courier assignments with timestamp audit trail';

-- ============================================================================
-- ASSIGNMENT_LOGS TABLE
-- ============================================================================
-- Comprehensive logging for assignment operations, failures, and retries
--
-- Design Notes:
-- - batch_id groups all logs from a single bulk operation
-- - status ENUM tracks operation outcome (SUCCESS/FAILED/RETRY)
-- - error_message stores detailed failure information
-- - retry_count tracks retry attempts for transient failures
-- - idx_batch_id supports "show all logs for batch X" queries
-- - idx_status_date supports monitoring and analytics queries
-- - No foreign keys to preserve logs even if orders/couriers are deleted
-- ============================================================================

CREATE TABLE assignment_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    batch_id VARCHAR(50) NOT NULL,
    order_id INT,
    courier_id INT,
    status ENUM('SUCCESS', 'FAILED', 'RETRY') NOT NULL,
    error_message TEXT,
    retry_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Index for tracking all logs in a bulk operation
    INDEX idx_batch_id (batch_id),
    
    -- Index for monitoring and analytics (e.g., "failed assignments today")
    INDEX idx_status_date (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Audit log for all assignment operations, failures, and retry attempts';

-- ============================================================================
-- SCHEMA VERIFICATION QUERIES
-- ============================================================================
-- Run these queries after schema creation to verify setup:
--
-- 1. Verify all tables exist:
--    SHOW TABLES;
--
-- 2. Verify indexes on orders table:
--    SHOW INDEX FROM orders;
--
-- 3. Verify foreign key constraints:
--    SELECT * FROM information_schema.TABLE_CONSTRAINTS 
--    WHERE CONSTRAINT_SCHEMA = DATABASE();
--
-- 4. Verify CHECK constraints (MySQL 8.0+):
--    SELECT * FROM information_schema.CHECK_CONSTRAINTS 
--    WHERE CONSTRAINT_SCHEMA = DATABASE();
-- ============================================================================
