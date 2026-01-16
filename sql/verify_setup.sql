-- ============================================================================
-- Database Setup Verification Script
-- ============================================================================
-- Run this script to verify the database setup is complete and correct
-- ============================================================================

USE order_assignment_system;

-- Check all tables exist
SELECT 'Checking tables...' as status;
SHOW TABLES;

-- Verify orders table
SELECT 'Orders table summary:' as status;
SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'NEW' THEN 1 ELSE 0 END) as new_orders,
    SUM(CASE WHEN status = 'ASSIGNED' THEN 1 ELSE 0 END) as assigned_orders,
    SUM(CASE WHEN status = 'UNASSIGNED' THEN 1 ELSE 0 END) as unassigned_orders
FROM orders;

-- Verify couriers table
SELECT 'Couriers table summary:' as status;
SELECT 
    COUNT(*) as total_couriers,
    SUM(current_assigned_count) as total_assignments,
    AVG(daily_capacity) as avg_capacity,
    SUM(CASE WHEN is_active = TRUE THEN 1 ELSE 0 END) as active_couriers
FROM couriers;

-- Verify courier_locations table
SELECT 'Courier locations summary:' as status;
SELECT 
    COUNT(*) as total_mappings,
    COUNT(DISTINCT courier_id) as couriers_with_locations,
    COUNT(DISTINCT location) as unique_locations
FROM courier_locations;

-- Verify assignments table
SELECT 'Assignments table summary:' as status;
SELECT 
    COUNT(*) as total_assignments,
    COUNT(DISTINCT order_id) as unique_orders,
    COUNT(DISTINCT courier_id) as unique_couriers
FROM assignments;

-- Verify indexes on orders table
SELECT 'Orders table indexes:' as status;
SHOW INDEX FROM orders;

-- Verify indexes on couriers table
SELECT 'Couriers table indexes:' as status;
SHOW INDEX FROM couriers;

-- Verify indexes on courier_locations table
SELECT 'Courier_locations table indexes:' as status;
SHOW INDEX FROM courier_locations;

-- Verify indexes on assignments table
SELECT 'Assignments table indexes:' as status;
SHOW INDEX FROM assignments;

-- Verify foreign key constraints
SELECT 'Foreign key constraints:' as status;
SELECT 
    TABLE_NAME,
    COLUMN_NAME,
    CONSTRAINT_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'order_assignment_system'
AND REFERENCED_TABLE_NAME IS NOT NULL;

SELECT 'Setup verification complete!' as status;
