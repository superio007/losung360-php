-- ============================================================================
-- Bulk Order Assignment System - Sample Data
-- ============================================================================
-- This script populates the database with realistic test data for development
-- and testing purposes.
--
-- Data Overview:
-- - 100 orders across 10 different locations with various statuses
-- - 20 couriers with different capacities and service areas
-- - Courier-location mappings (some couriers service multiple locations)
-- - Sample assignments to demonstrate the system in action
-- ============================================================================

-- ============================================================================
-- COURIERS - 20 sample couriers with varying capacities
-- ============================================================================

INSERT INTO couriers (name, daily_capacity, current_assigned_count, is_active) VALUES
-- High-capacity couriers (60-80 orders/day)
('John Smith', 80, 0, TRUE),
('Maria Garcia', 75, 0, TRUE),
('David Chen', 70, 0, TRUE),
('Sarah Johnson', 65, 0, TRUE),

-- Medium-capacity couriers (40-55 orders/day)
('Michael Brown', 55, 0, TRUE),
('Emily Davis', 50, 0, TRUE),
('James Wilson', 50, 0, TRUE),
('Lisa Anderson', 45, 0, TRUE),
('Robert Taylor', 45, 0, TRUE),
('Jennifer Martinez', 40, 0, TRUE),

-- Standard-capacity couriers (30-35 orders/day)
('William Thomas', 35, 0, TRUE),
('Jessica Moore', 35, 0, TRUE),
('Christopher Lee', 30, 0, TRUE),
('Amanda White', 30, 0, TRUE),

-- Lower-capacity couriers (20-25 orders/day)
('Daniel Harris', 25, 0, TRUE),
('Ashley Clark', 25, 0, TRUE),
('Matthew Lewis', 20, 0, TRUE),
('Stephanie Walker', 20, 0, TRUE),

-- Specialized/part-time couriers (10-15 orders/day)
('Joshua Hall', 15, 0, TRUE),
('Michelle Young', 10, 0, TRUE);

-- ============================================================================
-- COURIER LOCATIONS - Map couriers to serviceable locations
-- ============================================================================
-- Distribution strategy:
-- - Major cities (New York, Los Angeles, Chicago) have more couriers
-- - Some couriers service multiple nearby locations
-- - Ensures realistic coverage patterns
-- ============================================================================

INSERT INTO courier_locations (courier_id, location) VALUES
-- New York area (8 couriers)
(1, 'New York'), (1, 'Brooklyn'), (1, 'Queens'),
(2, 'New York'), (2, 'Manhattan'),
(3, 'New York'), (3, 'Bronx'),
(5, 'New York'),
(7, 'Brooklyn'), (7, 'Queens'),
(9, 'Manhattan'), (9, 'New York'),
(11, 'Queens'), (11, 'Brooklyn'),
(13, 'Bronx'),

-- Los Angeles area (6 couriers)
(4, 'Los Angeles'), (4, 'Santa Monica'),
(6, 'Los Angeles'), (6, 'Hollywood'),
(8, 'Los Angeles'),
(10, 'Santa Monica'), (10, 'Los Angeles'),
(12, 'Hollywood'),
(14, 'Los Angeles'),

-- Chicago area (5 couriers)
(15, 'Chicago'), (15, 'Evanston'),
(16, 'Chicago'),
(17, 'Chicago'), (17, 'Oak Park'),
(18, 'Evanston'),
(19, 'Oak Park'),

-- Other cities (distributed coverage)
(1, 'Boston'),
(2, 'Philadelphia'),
(3, 'San Francisco'),
(4, 'Seattle'),
(5, 'Miami'),
(6, 'Denver'),
(7, 'Austin'),
(8, 'Portland'),
(9, 'San Diego'),
(10, 'Phoenix'),
(20, 'Dallas'), (20, 'Houston');

-- ============================================================================
-- ORDERS - 100 sample orders with various statuses and locations
-- ============================================================================
-- Status distribution:
-- - 60 NEW orders (ready for assignment)
-- - 30 ASSIGNED orders (already assigned to couriers)
-- - 10 UNASSIGNED orders (no courier available previously)
-- ============================================================================

INSERT INTO orders (order_date, delivery_location, order_value, status) VALUES
-- NEW orders (60 total) - Ready for bulk assignment
-- New York area (20 orders)
(NOW() - INTERVAL 1 HOUR, 'New York', 125.50, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'New York', 89.99, 'NEW'),
(NOW() - INTERVAL 3 HOUR, 'Brooklyn', 156.75, 'NEW'),
(NOW() - INTERVAL 1 HOUR, 'Queens', 203.00, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Manhattan', 178.25, 'NEW'),
(NOW() - INTERVAL 4 HOUR, 'New York', 95.50, 'NEW'),
(NOW() - INTERVAL 5 HOUR, 'Brooklyn', 142.80, 'NEW'),
(NOW() - INTERVAL 1 HOUR, 'Queens', 167.90, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Bronx', 88.45, 'NEW'),
(NOW() - INTERVAL 3 HOUR, 'Manhattan', 210.00, 'NEW'),
(NOW() - INTERVAL 1 HOUR, 'New York', 134.60, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Brooklyn', 99.99, 'NEW'),
(NOW() - INTERVAL 3 HOUR, 'Queens', 187.30, 'NEW'),
(NOW() - INTERVAL 4 HOUR, 'New York', 156.00, 'NEW'),
(NOW() - INTERVAL 1 HOUR, 'Manhattan', 223.45, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Bronx', 76.80, 'NEW'),
(NOW() - INTERVAL 3 HOUR, 'Brooklyn', 145.20, 'NEW'),
(NOW() - INTERVAL 1 HOUR, 'New York', 198.75, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Queens', 112.50, 'NEW'),
(NOW() - INTERVAL 3 HOUR, 'Manhattan', 189.90, 'NEW'),

-- Los Angeles area (15 orders)
(NOW() - INTERVAL 1 HOUR, 'Los Angeles', 145.00, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Los Angeles', 167.50, 'NEW'),
(NOW() - INTERVAL 3 HOUR, 'Santa Monica', 198.25, 'NEW'),
(NOW() - INTERVAL 1 HOUR, 'Hollywood', 134.75, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Los Angeles', 156.90, 'NEW'),
(NOW() - INTERVAL 4 HOUR, 'Santa Monica', 189.00, 'NEW'),
(NOW() - INTERVAL 1 HOUR, 'Los Angeles', 123.45, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Hollywood', 178.60, 'NEW'),
(NOW() - INTERVAL 3 HOUR, 'Los Angeles', 145.80, 'NEW'),
(NOW() - INTERVAL 1 HOUR, 'Santa Monica', 201.25, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Los Angeles', 167.40, 'NEW'),
(NOW() - INTERVAL 3 HOUR, 'Hollywood', 134.90, 'NEW'),
(NOW() - INTERVAL 4 HOUR, 'Los Angeles', 189.75, 'NEW'),
(NOW() - INTERVAL 1 HOUR, 'Santa Monica', 156.30, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Los Angeles', 198.50, 'NEW'),

-- Chicago area (10 orders)
(NOW() - INTERVAL 1 HOUR, 'Chicago', 178.90, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Chicago', 145.60, 'NEW'),
(NOW() - INTERVAL 3 HOUR, 'Evanston', 167.25, 'NEW'),
(NOW() - INTERVAL 1 HOUR, 'Oak Park', 134.80, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Chicago', 189.40, 'NEW'),
(NOW() - INTERVAL 3 HOUR, 'Evanston', 156.70, 'NEW'),
(NOW() - INTERVAL 1 HOUR, 'Chicago', 201.15, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Oak Park', 123.90, 'NEW'),
(NOW() - INTERVAL 3 HOUR, 'Chicago', 178.35, 'NEW'),
(NOW() - INTERVAL 4 HOUR, 'Evanston', 145.50, 'NEW'),

-- Other cities (15 orders)
(NOW() - INTERVAL 1 HOUR, 'Boston', 167.80, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Philadelphia', 145.25, 'NEW'),
(NOW() - INTERVAL 3 HOUR, 'San Francisco', 198.60, 'NEW'),
(NOW() - INTERVAL 1 HOUR, 'Seattle', 156.40, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Miami', 189.90, 'NEW'),
(NOW() - INTERVAL 3 HOUR, 'Denver', 134.70, 'NEW'),
(NOW() - INTERVAL 1 HOUR, 'Austin', 178.20, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Portland', 145.85, 'NEW'),
(NOW() - INTERVAL 3 HOUR, 'San Diego', 167.50, 'NEW'),
(NOW() - INTERVAL 1 HOUR, 'Phoenix', 201.30, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Dallas', 156.95, 'NEW'),
(NOW() - INTERVAL 3 HOUR, 'Houston', 189.45, 'NEW'),
(NOW() - INTERVAL 4 HOUR, 'Boston', 134.60, 'NEW'),
(NOW() - INTERVAL 1 HOUR, 'San Francisco', 178.75, 'NEW'),
(NOW() - INTERVAL 2 HOUR, 'Seattle', 145.30, 'NEW'),

-- ASSIGNED orders (30 total) - Already assigned to couriers
(NOW() - INTERVAL 5 HOUR, 'New York', 156.80, 'ASSIGNED'),
(NOW() - INTERVAL 6 HOUR, 'Brooklyn', 189.25, 'ASSIGNED'),
(NOW() - INTERVAL 7 HOUR, 'Los Angeles', 134.90, 'ASSIGNED'),
(NOW() - INTERVAL 5 HOUR, 'Chicago', 178.40, 'ASSIGNED'),
(NOW() - INTERVAL 6 HOUR, 'Manhattan', 145.70, 'ASSIGNED'),
(NOW() - INTERVAL 7 HOUR, 'Queens', 201.60, 'ASSIGNED'),
(NOW() - INTERVAL 5 HOUR, 'Santa Monica', 167.35, 'ASSIGNED'),
(NOW() - INTERVAL 6 HOUR, 'New York', 156.20, 'ASSIGNED'),
(NOW() - INTERVAL 7 HOUR, 'Hollywood', 189.80, 'ASSIGNED'),
(NOW() - INTERVAL 5 HOUR, 'Chicago', 134.55, 'ASSIGNED'),
(NOW() - INTERVAL 6 HOUR, 'Brooklyn', 178.95, 'ASSIGNED'),
(NOW() - INTERVAL 7 HOUR, 'Los Angeles', 145.40, 'ASSIGNED'),
(NOW() - INTERVAL 5 HOUR, 'Evanston', 201.25, 'ASSIGNED'),
(NOW() - INTERVAL 6 HOUR, 'New York', 167.70, 'ASSIGNED'),
(NOW() - INTERVAL 7 HOUR, 'Bronx', 156.85, 'ASSIGNED'),
(NOW() - INTERVAL 5 HOUR, 'Los Angeles', 189.50, 'ASSIGNED'),
(NOW() - INTERVAL 6 HOUR, 'Manhattan', 134.65, 'ASSIGNED'),
(NOW() - INTERVAL 7 HOUR, 'Chicago', 178.30, 'ASSIGNED'),
(NOW() - INTERVAL 5 HOUR, 'Queens', 145.95, 'ASSIGNED'),
(NOW() - INTERVAL 6 HOUR, 'Santa Monica', 201.40, 'ASSIGNED'),
(NOW() - INTERVAL 7 HOUR, 'New York', 167.15, 'ASSIGNED'),
(NOW() - INTERVAL 5 HOUR, 'Brooklyn', 156.50, 'ASSIGNED'),
(NOW() - INTERVAL 6 HOUR, 'Los Angeles', 189.70, 'ASSIGNED'),
(NOW() - INTERVAL 7 HOUR, 'Oak Park', 134.80, 'ASSIGNED'),
(NOW() - INTERVAL 5 HOUR, 'New York', 178.60, 'ASSIGNED'),
(NOW() - INTERVAL 6 HOUR, 'Hollywood', 145.25, 'ASSIGNED'),
(NOW() - INTERVAL 7 HOUR, 'Chicago', 201.85, 'ASSIGNED'),
(NOW() - INTERVAL 5 HOUR, 'Manhattan', 167.45, 'ASSIGNED'),
(NOW() - INTERVAL 6 HOUR, 'Los Angeles', 156.75, 'ASSIGNED'),
(NOW() - INTERVAL 7 HOUR, 'New York', 189.30, 'ASSIGNED'),

-- UNASSIGNED orders (10 total) - No courier available
(NOW() - INTERVAL 8 HOUR, 'Remote City 1', 145.60, 'UNASSIGNED'),
(NOW() - INTERVAL 9 HOUR, 'Remote City 2', 167.90, 'UNASSIGNED'),
(NOW() - INTERVAL 8 HOUR, 'Remote City 3', 134.75, 'UNASSIGNED'),
(NOW() - INTERVAL 9 HOUR, 'Remote City 1', 189.40, 'UNASSIGNED'),
(NOW() - INTERVAL 8 HOUR, 'Remote City 2', 156.85, 'UNASSIGNED'),
(NOW() - INTERVAL 9 HOUR, 'Remote City 4', 178.20, 'UNASSIGNED'),
(NOW() - INTERVAL 8 HOUR, 'Remote City 3', 145.95, 'UNASSIGNED'),
(NOW() - INTERVAL 9 HOUR, 'Remote City 1', 201.50, 'UNASSIGNED'),
(NOW() - INTERVAL 8 HOUR, 'Remote City 5', 167.30, 'UNASSIGNED'),
(NOW() - INTERVAL 9 HOUR, 'Remote City 2', 156.70, 'UNASSIGNED');

-- ============================================================================
-- ASSIGNMENTS - Sample assignments for ASSIGNED orders
-- ============================================================================
-- These assignments correspond to the 30 ASSIGNED orders above
-- Courier assigned counts will be updated accordingly
-- ============================================================================

INSERT INTO assignments (order_id, courier_id, assignment_date) VALUES
-- Assignments for orders 61-90 (the ASSIGNED orders)
(61, 1, NOW() - INTERVAL 5 HOUR),
(62, 7, NOW() - INTERVAL 6 HOUR),
(63, 4, NOW() - INTERVAL 7 HOUR),
(64, 15, NOW() - INTERVAL 5 HOUR),
(65, 9, NOW() - INTERVAL 6 HOUR),
(66, 11, NOW() - INTERVAL 7 HOUR),
(67, 10, NOW() - INTERVAL 5 HOUR),
(68, 2, NOW() - INTERVAL 6 HOUR),
(69, 12, NOW() - INTERVAL 7 HOUR),
(70, 16, NOW() - INTERVAL 5 HOUR),
(71, 7, NOW() - INTERVAL 6 HOUR),
(72, 6, NOW() - INTERVAL 7 HOUR),
(73, 18, NOW() - INTERVAL 5 HOUR),
(74, 1, NOW() - INTERVAL 6 HOUR),
(75, 13, NOW() - INTERVAL 7 HOUR),
(76, 8, NOW() - INTERVAL 5 HOUR),
(77, 9, NOW() - INTERVAL 6 HOUR),
(78, 15, NOW() - INTERVAL 7 HOUR),
(79, 11, NOW() - INTERVAL 5 HOUR),
(80, 10, NOW() - INTERVAL 6 HOUR),
(81, 2, NOW() - INTERVAL 7 HOUR),
(82, 7, NOW() - INTERVAL 5 HOUR),
(83, 4, NOW() - INTERVAL 6 HOUR),
(84, 19, NOW() - INTERVAL 7 HOUR),
(85, 1, NOW() - INTERVAL 5 HOUR),
(86, 12, NOW() - INTERVAL 6 HOUR),
(87, 16, NOW() - INTERVAL 7 HOUR),
(88, 9, NOW() - INTERVAL 5 HOUR),
(89, 6, NOW() - INTERVAL 6 HOUR),
(90, 2, NOW() - INTERVAL 7 HOUR);

-- ============================================================================
-- UPDATE COURIER ASSIGNED COUNTS
-- ============================================================================
-- Update current_assigned_count to reflect the assignments above
-- ============================================================================

UPDATE couriers SET current_assigned_count = (
    SELECT COUNT(*) FROM assignments WHERE assignments.courier_id = couriers.courier_id
);

-- ============================================================================
-- SAMPLE ASSIGNMENT LOGS
-- ============================================================================
-- Add some sample logs to demonstrate the logging system
-- ============================================================================

INSERT INTO assignment_logs (batch_id, order_id, courier_id, status, error_message, retry_count) VALUES
-- Successful batch operation
('batch_20260116_080000', 61, 1, 'SUCCESS', NULL, 0),
('batch_20260116_080000', 62, 7, 'SUCCESS', NULL, 0),
('batch_20260116_080000', 63, 4, 'SUCCESS', NULL, 0),

-- Failed assignments with retry
('batch_20260116_090000', 91, NULL, 'RETRY', 'Lock wait timeout', 1),
('batch_20260116_090000', 91, NULL, 'RETRY', 'Lock wait timeout', 2),
('batch_20260116_090000', 91, NULL, 'FAILED', 'No available courier for location', 3),

-- Capacity-related failures
('batch_20260116_100000', 92, NULL, 'FAILED', 'No available courier for location: Remote City 2', 0),
('batch_20260116_100000', 93, NULL, 'FAILED', 'No available courier for location: Remote City 3', 0);

-- ============================================================================
-- DATA VERIFICATION QUERIES
-- ============================================================================
-- Run these queries to verify the sample data was inserted correctly:
--
-- 1. Count orders by status:
--    SELECT status, COUNT(*) as count FROM orders GROUP BY status;
--    Expected: NEW=60, ASSIGNED=30, UNASSIGNED=10
--
-- 2. Count couriers by capacity range:
--    SELECT 
--      CASE 
--        WHEN daily_capacity >= 60 THEN 'High (60+)'
--        WHEN daily_capacity >= 40 THEN 'Medium (40-59)'
--        WHEN daily_capacity >= 20 THEN 'Standard (20-39)'
--        ELSE 'Low (<20)'
--      END as capacity_range,
--      COUNT(*) as count
--    FROM couriers GROUP BY capacity_range;
--
-- 3. Count courier locations:
--    SELECT COUNT(*) as total_mappings FROM courier_locations;
--    Expected: ~60 mappings
--
-- 4. Verify assignments match ASSIGNED orders:
--    SELECT COUNT(*) FROM assignments;
--    Expected: 30
--
-- 5. Check courier assigned counts are accurate:
--    SELECT c.courier_id, c.name, c.current_assigned_count, 
--           COUNT(a.assignment_id) as actual_count
--    FROM couriers c
--    LEFT JOIN assignments a ON c.courier_id = a.courier_id
--    GROUP BY c.courier_id
--    HAVING c.current_assigned_count != COUNT(a.assignment_id);
--    Expected: 0 rows (all counts should match)
-- ============================================================================
