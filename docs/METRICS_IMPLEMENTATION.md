# Metrics and Monitoring Implementation

## Overview

This document describes the implementation of the metrics and monitoring feature for the Bulk Order Assignment System (Task 9).

## Implementation Summary

### Task 9.1: MetricsService Class

**Location:** `src/Services/MetricsService.php`

**Purpose:** Provides comprehensive metrics calculation for assignment operations.

**Methods Implemented:**

1. **getAssignmentSuccessRate($startDate, $endDate)**

   - Calculates the percentage of successful assignments
   - Formula: (successful assignments / total assignments) × 100
   - Supports optional date range filtering
   - Returns: float (0-100)

2. **getAverageProcessingTime($startDate, $endDate)**

   - Calculates average processing time for bulk operations
   - Extracts time from log messages containing "time=XXXms"
   - Supports optional date range filtering
   - Returns: float (milliseconds)

3. **getFailuresByErrorType($startDate, $endDate)**

   - Groups failures by error type using pattern matching
   - Categories:
     - No Available Courier
     - Capacity Exceeded
     - Duplicate Assignment
     - Database Error
     - Lock/Timeout Error
     - Other Error
   - Supports optional date range filtering
   - Returns: array of ['error_type' => string, 'count' => int]

4. **getCourierUtilizationRate()**

   - Calculates utilization rate for all active couriers
   - Formula: (current_assigned_count / daily_capacity) × 100
   - Provides both overall and per-courier metrics
   - Returns: array with overall stats and courier details

5. **getUnassignedOrdersByLocation()**

   - Counts unassigned orders grouped by delivery location
   - Includes orders with status 'NEW' or 'UNASSIGNED'
   - Sorted by count (descending)
   - Returns: array of ['location' => string, 'count' => int]

6. **getMetricsSummary($startDate, $endDate)**
   - Provides comprehensive metrics in a single call
   - Combines all above metrics
   - Supports optional date range filtering
   - Returns: complete metrics object

**Requirements Validated:**

- 11.5: Provide metrics on unassigned order counts by location
- 15.3: Provide metrics on assignment success rate, average processing time, and failure reasons

### Task 9.3: Metrics API Endpoint

**Location:** `api/metrics/index.php`

**Purpose:** REST API endpoint to expose metrics data.

**Endpoint:** `GET /api/metrics`

**Query Parameters:**

- `start_date` (optional): Start of date range (YYYY-MM-DD format)
- `end_date` (optional): End of date range (YYYY-MM-DD format)

**Features:**

- Date format validation
- Comprehensive error handling
- Standardized JSON response format
- CORS support

**Response Structure:**

```json
{
  "success": true,
  "data": {
    "assignment_success_rate": 74.34,
    "average_processing_time_ms": 159.7,
    "failure_breakdown": [...],
    "courier_utilization": {...},
    "unassigned_orders_by_location": [...]
  }
}
```

## Testing

### Unit Tests

**Location:** `tests/test_metrics_service.php`

**Tests Implemented:**

1. Get Assignment Success Rate
2. Get Average Processing Time
3. Get Failures by Error Type
4. Get Courier Utilization Rate
5. Get Unassigned Orders by Location
6. Get Comprehensive Metrics Summary
7. Test with Date Filters

**Results:** All 7 tests passing ✓

### API Tests

**Location:** `tests/test_metrics_api.php`

**Tests Implemented:**

1. Basic Metrics Request
2. Metrics with Date Filter
3. Invalid Date Format (validation test)

**Results:** All 3 tests passing ✓

## Documentation

### API Documentation

**Location:** `api/README.md`

**Added:**

- Complete endpoint documentation for GET /api/metrics
- Query parameter descriptions
- Example requests and responses
- Metrics explanation section
- Updated testing examples

## Usage Examples

### Using the MetricsService Directly

```php
use BulkOrderAssignment\Database;
use BulkOrderAssignment\Services\MetricsService;

$database = Database::getInstance();
$metricsService = new MetricsService($database);

// Get all-time metrics
$summary = $metricsService->getMetricsSummary();

// Get metrics for a specific date range
$summary = $metricsService->getMetricsSummary('2026-01-01', '2026-01-31');

// Get individual metrics
$successRate = $metricsService->getAssignmentSuccessRate();
$avgTime = $metricsService->getAverageProcessingTime();
$failures = $metricsService->getFailuresByErrorType();
$utilization = $metricsService->getCourierUtilizationRate();
$unassigned = $metricsService->getUnassignedOrdersByLocation();
```

### Using the API Endpoint

```bash
# Get all-time metrics
curl "http://localhost/losung360-php/api/metrics/"

# Get metrics for January 2026
curl "http://localhost/losung360-php/api/metrics/?start_date=2026-01-01&end_date=2026-01-31"

# Get metrics for today
TODAY=$(date +%Y-%m-%d)
curl "http://localhost/losung360-php/api/metrics/?start_date=$TODAY&end_date=$TODAY"
```

## Performance Considerations

1. **Database Queries:**

   - All metrics queries use indexes where applicable
   - Date filtering uses indexed `created_at` column
   - Courier queries use indexed `is_active` column

2. **Caching Recommendations:**

   - Consider caching metrics for frequently accessed date ranges
   - Implement cache invalidation on new assignments
   - Use Redis or similar for production deployments

3. **Query Optimization:**
   - Metrics queries aggregate data efficiently
   - Pattern matching for error types uses CASE statements
   - Courier utilization uses a single query with calculations

## Future Enhancements

1. **Real-time Metrics:**

   - Implement WebSocket support for live metrics updates
   - Add streaming metrics for monitoring dashboards

2. **Historical Trends:**

   - Add time-series data for trend analysis
   - Implement daily/weekly/monthly aggregations

3. **Alerting:**

   - Add threshold-based alerting
   - Integrate with monitoring systems (e.g., Prometheus, Grafana)

4. **Additional Metrics:**
   - Average order value by location
   - Peak assignment times
   - Courier performance rankings
   - Location-specific success rates

## Validation Against Requirements

### Requirement 11.5

✓ **Validated:** The system provides metrics on unassigned order counts by location through:

- `getUnassignedOrdersByLocation()` method
- Included in comprehensive metrics summary
- Accessible via API endpoint

### Requirement 15.3

✓ **Validated:** The system provides metrics on:

- Assignment success rate: `getAssignmentSuccessRate()`
- Average processing time: `getAverageProcessingTime()`
- Failure reasons: `getFailuresByErrorType()`
- All accessible via API endpoint with date filtering

## Conclusion

The metrics and monitoring feature has been successfully implemented with:

- ✓ Complete MetricsService class with 6 methods
- ✓ REST API endpoint with validation
- ✓ Comprehensive test coverage (10 tests, all passing)
- ✓ Complete API documentation
- ✓ All requirements validated

The implementation provides a solid foundation for monitoring system health and identifying areas for optimization.
