# Applying Performance Optimizations

## Quick Start Guide

This guide explains how to apply the performance optimizations implemented in Task 10.

## Step 1: Apply Database Optimizations

### Create Covering Indexes

Run the optimization SQL script to create covering indexes:

```bash
# Windows (XAMPP)
cd C:\xampp\htdocs\losung360-php
mysql -u root -p bulk_order_assignment < sql/optimize_queries.sql

# Linux/Mac
mysql -u root -p bulk_order_assignment < sql/optimize_queries.sql
```

**What this does:**

- Creates covering indexes for high-frequency queries
- Runs ANALYZE TABLE to update statistics
- Executes EXPLAIN queries to verify index usage

**Expected output:**

- Index creation confirmations
- EXPLAIN query results showing index usage
- Table statistics updates

### Verify Index Creation

```sql
-- Connect to MySQL
mysql -u root -p bulk_order_assignment

-- Check indexes on orders table
SHOW INDEX FROM orders;

-- Check indexes on couriers table
SHOW INDEX FROM couriers;

-- Check indexes on courier_locations table
SHOW INDEX FROM courier_locations;

-- Check indexes on assignments table
SHOW INDEX FROM assignments;
```

**Expected indexes:**

- orders: `idx_status_location_covering`
- couriers: `idx_capacity_covering`
- courier_locations: `idx_location_courier`
- assignments: `idx_assignment_lookup`

## Step 2: Test Query Performance

Run the query performance test to verify optimizations:

```bash
php tests/test_query_performance.php
```

**Expected results:**

- All queries should show "✓ GOOD" status
- Execution times should be < 150ms
- Most queries should be < 50ms

**Sample output:**

```
Test 1: Fetch unassigned orders by location
-----------------------------------------------------------------
Execution time: 41.96ms
Orders found: 50 / Total: 50
Performance: ✓ GOOD
```

## Step 3: Tune Batch Size (Optional)

Test different batch sizes to find optimal configuration:

```bash
php tests/test_batch_size_tuning.php
```

**What this does:**

- Tests batch sizes: 10, 25, 50, 100, 200, 500
- Measures execution time and throughput
- Recommends optimal batch size

**Expected output:**

```
Batch Size Performance Summary
-----------------------------------------------------------------
Batch Size   | Time (ms)       | Throughput (ops/s)   | Status
----------------------------------------------------------------------
10           | 1234.56         | 81.00                | ✓ All
50           | 789.12          | 126.72               | ✓ All
100          | 567.89          | 176.11               | ✓ All  <- Best
200          | 678.90          | 147.28               | ✓ All
```

### Adjust Batch Size

If needed, adjust the default batch size in your code:

```php
// Default (recommended for most cases)
$result = $assignmentService->bulkAssign($orderIds, [
    'batch_size' => 100
]);

// For high concurrency
$result = $assignmentService->bulkAssign($orderIds, [
    'batch_size' => 50
]);

// For high volume, low concurrency
$result = $assignmentService->bulkAssign($orderIds, [
    'batch_size' => 200
]);
```

## Step 4: Verify Batch Processing Optimizations

The batch processing optimizations are already implemented in the code. Verify they're working:

```bash
# Run a bulk assignment test
php tests/test_api_endpoints.php
```

**What to check:**

- Bulk assignments complete successfully
- Processing time is reasonable (< 1 second for 100 orders)
- Success rate is high (> 95%)

## Step 5: Monitor Performance

### Enable Slow Query Log (Optional)

For production monitoring:

```sql
-- Enable slow query log
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 1;  -- Log queries > 1 second
SET GLOBAL log_output = 'TABLE';

-- View slow queries
SELECT * FROM mysql.slow_log
ORDER BY start_time DESC
LIMIT 20;
```

### Check Table Statistics

Regularly update table statistics:

```sql
-- Update statistics (run weekly)
ANALYZE TABLE orders;
ANALYZE TABLE couriers;
ANALYZE TABLE courier_locations;
ANALYZE TABLE assignments;
ANALYZE TABLE assignment_logs;
```

### Monitor Index Usage

Check which indexes are being used:

```sql
SELECT
    TABLE_NAME,
    INDEX_NAME,
    CARDINALITY
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = 'bulk_order_assignment'
AND TABLE_NAME IN ('orders', 'couriers', 'courier_locations', 'assignments')
ORDER BY TABLE_NAME, INDEX_NAME;
```

## Troubleshooting

### Issue: Indexes Not Created

**Symptom:** SHOW INDEX doesn't show new indexes

**Solution:**

```sql
-- Manually create missing indexes
ALTER TABLE orders
ADD INDEX idx_status_location_covering (status, delivery_location, order_id, order_date, order_value);

ALTER TABLE couriers
ADD INDEX idx_capacity_covering (current_assigned_count, daily_capacity, is_active, courier_id, name);

ALTER TABLE courier_locations
ADD INDEX idx_location_courier (location, courier_id);

ALTER TABLE assignments
ADD INDEX idx_assignment_lookup (order_id, courier_id, assignment_date, assignment_id);
```

### Issue: Slow Query Performance

**Symptom:** Queries taking > 150ms

**Solution:**

1. Run ANALYZE TABLE to update statistics
2. Check if indexes are being used with EXPLAIN
3. Verify sufficient data exists for testing
4. Check database server load

```sql
-- Update statistics
ANALYZE TABLE orders;

-- Check index usage
EXPLAIN SELECT * FROM orders
WHERE status IN ('NEW', 'UNASSIGNED')
AND delivery_location = 'New York';
```

### Issue: Batch Processing Slow

**Symptom:** Bulk assignments taking too long

**Solution:**

1. Reduce batch size (try 50 instead of 100)
2. Check for lock contention
3. Use partial mode instead of strict mode
4. Verify indexes are created

```php
// Try smaller batch size
$result = $assignmentService->bulkAssign($orderIds, [
    'mode' => 'partial',
    'batch_size' => 50
]);
```

### Issue: Lock Timeouts

**Symptom:** "Lock wait timeout exceeded" errors

**Solution:**

1. Reduce batch size
2. Use partial mode
3. Increase lock timeout (MySQL config)

```sql
-- Increase lock timeout (temporary)
SET SESSION innodb_lock_wait_timeout = 100;

-- Or in my.cnf (permanent)
[mysqld]
innodb_lock_wait_timeout = 100
```

## Performance Checklist

Use this checklist to verify all optimizations are applied:

- [ ] Run `sql/optimize_queries.sql` to create indexes
- [ ] Verify indexes created with `SHOW INDEX`
- [ ] Run `ANALYZE TABLE` on all tables
- [ ] Test query performance with `test_query_performance.php`
- [ ] All queries showing "✓ GOOD" status
- [ ] Test batch processing with `test_api_endpoints.php`
- [ ] Bulk assignments completing in < 1 second for 100 orders
- [ ] Optional: Tune batch size with `test_batch_size_tuning.php`
- [ ] Optional: Enable slow query log for monitoring
- [ ] Schedule weekly `ANALYZE TABLE` maintenance

## Expected Performance

After applying all optimizations:

### Query Performance

- Simple SELECT: < 50ms
- JOIN queries: < 150ms
- Bulk fetch (100 rows): < 100ms
- Duplicate check: < 5ms

### Batch Processing

- Throughput: 150-200 orders/second
- 100 orders: ~500-700ms
- 1,000 orders: ~5-7 seconds
- 10,000 orders: ~50-70 seconds

### Database Efficiency

- 80-90% reduction in database round trips
- Courier queries: N → L (L = number of locations)
- Courier updates: N → M (M = number of unique couriers)

## Next Steps

1. Apply optimizations in development environment
2. Test thoroughly with production-like data
3. Monitor performance metrics
4. Deploy to production
5. Continue monitoring and tuning as needed

## Support

For issues or questions:

1. Check troubleshooting section above
2. Review documentation in `docs/` folder
3. Check query performance with test scripts
4. Review MySQL slow query log

## References

- Query Optimization Guide: `docs/QUERY_OPTIMIZATION.md`
- Batch Processing Guide: `docs/BATCH_PROCESSING.md`
- Performance Summary: `docs/PERFORMANCE_OPTIMIZATION_SUMMARY.md`
