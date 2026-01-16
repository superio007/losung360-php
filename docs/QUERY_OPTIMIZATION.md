# Query Optimization Guide

## Overview

This document describes the query optimization strategies implemented for the Bulk Order Assignment System to meet performance requirements 16.4 and 16.5.

## Performance Requirements

- **Requirement 16.4**: Review and optimize slow queries using EXPLAIN
- **Requirement 16.5**: Execute bulk assignment operations using batch inserts and updates to minimize database round trips

## Index Strategy

### 1. Composite Indexes

Composite indexes are created for common multi-column query patterns:

#### Orders Table

- **idx_status_location**: `(status, delivery_location)`
  - Optimizes: Fetching unassigned orders by location
  - Query: `SELECT * FROM orders WHERE status IN ('NEW', 'UNASSIGNED') AND delivery_location = ?`
- **idx_status_location_covering**: `(status, delivery_location, order_id, order_date, order_value)`
  - Covering index that includes all selected columns
  - Eliminates table lookups for unassigned order queries
  - Significant performance improvement for high-volume queries

#### Couriers Table

- **idx_capacity**: `(current_assigned_count, daily_capacity)`

  - Optimizes: Finding available couriers
  - Query: `SELECT * FROM couriers WHERE current_assigned_count < daily_capacity`

- **idx_capacity_covering**: `(current_assigned_count, daily_capacity, is_active, courier_id, name)`
  - Covering index for availability checks
  - Eliminates table lookups

#### Courier Locations Table

- **idx_location**: `(location)`
  - Optimizes: Finding couriers by location
- **idx_location_courier**: `(location, courier_id)`
  - Composite index for join operations
  - Improves performance of location-based courier lookups

#### Assignments Table

- **unique_order_assignment**: `(order_id)`

  - Enforces one-order-one-courier constraint
  - Also serves as index for duplicate checks

- **idx_courier_date**: `(courier_id, assignment_date)`

  - Optimizes: Querying courier assignments by date

- **idx_assignment_lookup**: `(order_id, courier_id, assignment_date, assignment_id)`
  - Covering index for assignment detail queries

### 2. Covering Indexes

Covering indexes include all columns needed by a query, allowing the database to satisfy the query entirely from the index without accessing the table:

**Benefits:**

- Eliminates table lookups (index-only scans)
- Reduces I/O operations
- Significantly faster for high-volume queries

**Trade-offs:**

- Larger index size
- Slightly slower writes (more index maintenance)
- Worth it for read-heavy workloads

## Query Optimization Techniques

### 1. Using EXPLAIN

Always use EXPLAIN to verify index usage:

```sql
EXPLAIN SELECT * FROM orders
WHERE status IN ('NEW', 'UNASSIGNED')
AND delivery_location = 'New York'
ORDER BY order_date ASC
LIMIT 100;
```

**Look for:**

- `type: ref` or `type: range` (good - using index)
- `type: ALL` (bad - full table scan)
- `key: idx_status_location` (confirms index usage)
- `Extra: Using index` (best - covering index)

### 2. Batch Processing

Process orders in batches to optimize database operations:

```php
// Process 100 orders per batch (configurable)
$batchSize = 100;
$batches = array_chunk($orderIds, $batchSize);

foreach ($batches as $batch) {
    // Process batch in single transaction
    $this->database->beginTransaction();
    // ... process orders ...
    $this->database->commit();
}
```

**Benefits:**

- Reduces transaction overhead
- Limits lock duration
- Balances performance vs. memory usage

### 3. Prepared Statement Reuse

Repositories use prepared statements that are automatically reused by PDO:

```php
// PDO automatically caches prepared statements
$stmt = $this->db->prepare($sql);
foreach ($items as $item) {
    $stmt->execute($params);
}
```

### 4. Row-Level Locking

Use `FOR UPDATE` to prevent race conditions:

```php
$sql = "SELECT * FROM orders
        WHERE order_id IN (?)
        AND status IN ('NEW', 'UNASSIGNED')
        FOR UPDATE";
```

**Trade-offs:**

- Prevents concurrent modifications (good for consistency)
- Increases lock contention (may slow concurrent operations)
- Use only when necessary

## Performance Benchmarks

### Target Performance

| Query Type            | Target Time | Notes                         |
| --------------------- | ----------- | ----------------------------- |
| Simple SELECT         | < 50ms      | Single table, indexed columns |
| JOIN queries          | < 150ms     | 2-3 table joins               |
| Bulk fetch (100 rows) | < 100ms     | Using IN clause               |
| Duplicate check       | < 5ms       | Using unique index            |
| WITH locking          | < 150ms     | FOR UPDATE adds overhead      |

### Testing Performance

Run the performance test script:

```bash
php tests/test_query_performance.php
```

This tests:

1. Unassigned orders by location
2. Available couriers by location
3. Duplicate assignment checks
4. Join queries with details
5. Bulk fetches with locking
6. Pagination with large offsets

## Monitoring and Maintenance

### 1. Enable Slow Query Log

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 1;  -- Log queries > 1 second
```

### 2. Analyze Tables Regularly

Update table statistics for the query optimizer:

```sql
ANALYZE TABLE orders;
ANALYZE TABLE couriers;
ANALYZE TABLE courier_locations;
ANALYZE TABLE assignments;
```

Run this:

- After bulk data loads
- Weekly for active tables
- When query performance degrades

### 3. Monitor Index Usage

Check which indexes are being used:

```sql
SELECT
    TABLE_NAME,
    INDEX_NAME,
    CARDINALITY,
    ROUND(CARDINALITY / TABLE_ROWS * 100, 2) as selectivity_pct
FROM information_schema.STATISTICS s
JOIN information_schema.TABLES t USING (TABLE_SCHEMA, TABLE_NAME)
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY selectivity_pct DESC;
```

### 4. Check Table Sizes

Monitor table and index sizes:

```sql
SELECT
    TABLE_NAME,
    TABLE_ROWS,
    ROUND(DATA_LENGTH / 1024 / 1024, 2) as data_size_mb,
    ROUND(INDEX_LENGTH / 1024 / 1024, 2) as index_size_mb
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE();
```

## Common Performance Issues

### Issue 1: Full Table Scans

**Symptom:** EXPLAIN shows `type: ALL`

**Solutions:**

- Add appropriate index
- Verify WHERE clause uses indexed columns
- Check for functions on indexed columns (prevents index use)

### Issue 2: Slow Joins

**Symptom:** Join queries > 200ms

**Solutions:**

- Ensure foreign key columns are indexed
- Use covering indexes for frequently joined columns
- Consider denormalization for very frequent joins

### Issue 3: Lock Contention

**Symptom:** Queries timeout waiting for locks

**Solutions:**

- Reduce transaction duration
- Process smaller batches
- Use partial mode for bulk operations
- Implement retry logic with exponential backoff

### Issue 4: Large Offset Pagination

**Symptom:** Queries slow with large page numbers

**Solutions:**

- Use cursor-based pagination instead of OFFSET
- Cache frequently accessed pages
- Limit maximum page number

## Optimization Checklist

- [x] Create composite indexes for multi-column queries
- [x] Add covering indexes for high-frequency queries
- [x] Use prepared statements in all repositories
- [x] Implement batch processing (100 orders per batch)
- [x] Use row-level locking (FOR UPDATE) for consistency
- [x] Run ANALYZE TABLE to update statistics
- [x] Test query performance with large datasets
- [x] Document optimization strategies
- [ ] Enable slow query log in production
- [ ] Set up monitoring for query performance
- [ ] Schedule regular ANALYZE TABLE maintenance

## Future Optimizations

### For Very Large Datasets (> 1M orders)

1. **Partitioning**: Partition orders table by order_date
2. **Read Replicas**: Separate read and write operations
3. **Caching**: Implement Redis for frequently accessed data
4. **Denormalization**: Consider materialized views for reporting
5. **Sharding**: Distribute data across multiple databases

### For High Concurrency

1. **Connection Pooling**: Reuse database connections
2. **Queue-Based Processing**: Async processing for bulk operations
3. **Optimistic Locking**: Reduce lock contention
4. **Read-Write Splitting**: Route reads to replicas

## References

- MySQL 8.0 Optimization Guide: https://dev.mysql.com/doc/refman/8.0/en/optimization.html
- Index Design Best Practices: https://dev.mysql.com/doc/refman/8.0/en/optimization-indexes.html
- EXPLAIN Output Format: https://dev.mysql.com/doc/refman/8.0/en/explain-output.html
