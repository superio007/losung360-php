-- ============================================================================
-- Query Optimization Analysis and Improvements
-- ============================================================================
-- This script analyzes query performance and adds optimizations
-- Requirements: 16.4, 16.5
-- ============================================================================

-- ============================================================================
-- PART 1: ANALYZE EXISTING INDEXES
-- ============================================================================

-- Show all indexes on orders table
SELECT 
    TABLE_NAME,
    INDEX_NAME,
    COLUMN_NAME,
    SEQ_IN_INDEX,
    CARDINALITY,
    INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME = 'orders'
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;

-- Show all indexes on couriers table
SELECT 
    TABLE_NAME,
    INDEX_NAME,
    COLUMN_NAME,
    SEQ_IN_INDEX,
    CARDINALITY,
    INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME = 'couriers'
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;

-- Show all indexes on courier_locations table
SELECT 
    TABLE_NAME,
    INDEX_NAME,
    COLUMN_NAME,
    SEQ_IN_INDEX,
    CARDINALITY,
    INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME = 'courier_locations'
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;

-- Show all indexes on assignments table
SELECT 
    TABLE_NAME,
    INDEX_NAME,
    COLUMN_NAME,
    SEQ_IN_INDEX,
    CARDINALITY,
    INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME = 'assignments'
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;

-- ============================================================================
-- PART 2: ADD COVERING INDEXES FOR COMMON QUERIES
-- ============================================================================

-- Covering index for getUnassigned query (includes all selected columns)
-- This allows the query to be satisfied entirely from the index without table lookup
-- Query: SELECT * FROM orders WHERE status IN ('NEW', 'UNASSIGNED') AND delivery_location = ?
ALTER TABLE orders 
ADD INDEX idx_status_location_covering (status, delivery_location, order_id, order_date, order_value);

-- Covering index for courier availability with location
-- Query: SELECT c.* FROM couriers c JOIN courier_locations cl WHERE cl.location = ? AND c.current_assigned_count < c.daily_capacity
ALTER TABLE couriers
ADD INDEX idx_capacity_covering (current_assigned_count, daily_capacity, is_active, courier_id, name);

-- Covering index for assignment lookups with details
-- Query: SELECT a.*, o.*, c.* FROM assignments a JOIN orders o JOIN couriers c
ALTER TABLE assignments
ADD INDEX idx_assignment_lookup (order_id, courier_id, assignment_date, assignment_id);

-- ============================================================================
-- PART 3: OPTIMIZE COURIER LOCATION LOOKUPS
-- ============================================================================

-- Composite index for location + courier_id lookups (used in joins)
ALTER TABLE courier_locations
ADD INDEX idx_location_courier (location, courier_id);

-- ============================================================================
-- PART 4: ANALYZE TABLE STATISTICS
-- ============================================================================

-- Update table statistics for query optimizer
ANALYZE TABLE orders;
ANALYZE TABLE couriers;
ANALYZE TABLE courier_locations;
ANALYZE TABLE assignments;
ANALYZE TABLE assignment_logs;

-- ============================================================================
-- PART 5: QUERY PERFORMANCE TESTING
-- ============================================================================

-- Test Query 1: Fetch unassigned orders by location
EXPLAIN SELECT * FROM orders 
WHERE status IN ('NEW', 'UNASSIGNED') 
AND delivery_location = 'New York'
ORDER BY order_date ASC 
LIMIT 100;

-- Test Query 2: Fetch available couriers for location
EXPLAIN SELECT DISTINCT c.* FROM couriers c
INNER JOIN courier_locations cl ON c.courier_id = cl.courier_id
WHERE cl.location = 'New York'
AND c.current_assigned_count < c.daily_capacity 
AND c.is_active = TRUE
ORDER BY (c.daily_capacity - c.current_assigned_count) DESC;

-- Test Query 3: Check for duplicate assignment
EXPLAIN SELECT COUNT(*) as count FROM assignments WHERE order_id = 123;

-- Test Query 4: Get assignments with details (join query)
EXPLAIN SELECT 
    a.assignment_id,
    a.order_id,
    a.courier_id,
    a.assignment_date,
    c.name as courier_name,
    o.delivery_location,
    o.order_value
FROM assignments a
INNER JOIN couriers c ON a.courier_id = c.courier_id
INNER JOIN orders o ON a.order_id = o.order_id
WHERE a.assignment_date >= '2026-01-01'
ORDER BY a.assignment_date DESC 
LIMIT 100;

-- Test Query 5: Bulk order fetch with locking
EXPLAIN SELECT * FROM orders 
WHERE order_id IN (1, 2, 3, 4, 5, 6, 7, 8, 9, 10)
AND status IN ('NEW', 'UNASSIGNED')
FOR UPDATE;

-- ============================================================================
-- PART 6: PERFORMANCE MONITORING QUERIES
-- ============================================================================

-- Show slow queries (if slow query log is enabled)
-- SET GLOBAL slow_query_log = 'ON';
-- SET GLOBAL long_query_time = 1;

-- Check index usage statistics
SELECT 
    TABLE_NAME,
    INDEX_NAME,
    CARDINALITY,
    ROUND(CARDINALITY / (SELECT TABLE_ROWS FROM information_schema.TABLES 
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = s.TABLE_NAME) * 100, 2) as selectivity_pct
FROM information_schema.STATISTICS s
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME IN ('orders', 'couriers', 'courier_locations', 'assignments')
ORDER BY TABLE_NAME, selectivity_pct DESC;

-- ============================================================================
-- PART 7: RECOMMENDATIONS
-- ============================================================================

/*
OPTIMIZATION RECOMMENDATIONS:

1. COVERING INDEXES (Added above):
   - idx_status_location_covering on orders: Eliminates table lookups for unassigned order queries
   - idx_capacity_covering on couriers: Speeds up availability checks
   - idx_assignment_lookup on assignments: Optimizes assignment detail queries
   - idx_location_courier on courier_locations: Improves join performance

2. QUERY PATTERNS TO MONITOR:
   - Unassigned orders by location (most frequent)
   - Available couriers by location (most frequent)
   - Duplicate assignment checks (high volume during bulk operations)
   - Assignment detail queries with joins (reporting)

3. BATCH PROCESSING OPTIMIZATIONS:
   - Use prepared statements (implemented in repositories)
   - Process in batches of 100 orders (configurable)
   - Use row-level locking (FOR UPDATE) to prevent race conditions
   - Commit transactions per batch to reduce lock duration

4. MONITORING:
   - Enable slow query log for queries > 1 second
   - Monitor index usage with SHOW INDEX FROM table
   - Use EXPLAIN to verify index usage for new queries
   - Track query execution times in application logs

5. FUTURE OPTIMIZATIONS:
   - Consider partitioning orders table by order_date for very large datasets
   - Add read replicas for reporting queries
   - Implement query result caching for frequently accessed data
   - Consider denormalization for high-frequency read patterns
*/

-- ============================================================================
-- VERIFICATION QUERIES
-- ============================================================================

-- Verify all indexes were created
SHOW INDEX FROM orders WHERE Key_name LIKE 'idx_%';
SHOW INDEX FROM couriers WHERE Key_name LIKE 'idx_%';
SHOW INDEX FROM courier_locations WHERE Key_name LIKE 'idx_%';
SHOW INDEX FROM assignments WHERE Key_name LIKE 'idx_%';

-- Check table sizes and row counts
SELECT 
    TABLE_NAME,
    TABLE_ROWS,
    ROUND(DATA_LENGTH / 1024 / 1024, 2) as data_size_mb,
    ROUND(INDEX_LENGTH / 1024 / 1024, 2) as index_size_mb,
    ROUND((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024, 2) as total_size_mb
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME IN ('orders', 'couriers', 'courier_locations', 'assignments', 'assignment_logs')
ORDER BY (DATA_LENGTH + INDEX_LENGTH) DESC;
