# Design Document: Bulk Order Assignment System

## Overview

The Bulk Order Assignment System is a PHP-based backend service that efficiently assigns thousands of daily orders to available couriers. The system uses MySQL for data persistence and provides RESTful APIs for order management, courier management, and bulk assignment operations.

The design emphasizes:

- **Performance**: Optimized database schema with strategic indexes for high-volume operations
- **Consistency**: ACID transactions and row-level locking to prevent race conditions
- **Scalability**: Batch processing and pagination to handle 1,000-10,000 orders per day
- **Reliability**: Comprehensive error handling, retry logic, and monitoring

## Architecture

### System Components

```
┌─────────────────┐
│   REST API      │
│   (PHP)         │
└────────┬────────┘
         │
         ▼
┌─────────────────┐
│  Business Logic │
│  - Assignment   │
│  - Validation   │
│  - Retry Logic  │
└────────┬────────┘
         │
         ▼
┌─────────────────┐
│  Data Access    │
│  Layer (PDO)    │
└────────┬────────┘
         │
         ▼
┌─────────────────┐
│  MySQL Database │
│  - Orders       │
│  - Couriers     │
│  - Assignments  │
│  - Logs         │
└─────────────────┘
```

### Technology Stack

- **Backend**: PHP 7.4+ with PDO for database access
- **Database**: MySQL 8.0+ with InnoDB storage engine
- **Web Server**: Apache (via XAMPP)
- **API Format**: RESTful JSON APIs
- **Transaction Management**: MySQL transactions with row-level locking

## Components and Interfaces

### 1. Database Schema

#### Orders Table

```sql
CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    delivery_location VARCHAR(100) NOT NULL,
    order_value DECIMAL(10, 2) NOT NULL,
    status ENUM('NEW', 'ASSIGNED', 'UNASSIGNED') NOT NULL DEFAULT 'NEW',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status_location (status, delivery_location),
    INDEX idx_order_date (order_date)
) ENGINE=InnoDB;
```

**Index Rationale**:

- `idx_status_location`: Composite index for fetching unassigned orders by location (most common query pattern)
- `idx_order_date`: For date-range queries and reporting
- Primary key on `order_id` for fast lookups

#### Couriers Table

```sql
CREATE TABLE couriers (
    courier_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    daily_capacity INT NOT NULL DEFAULT 50,
    current_assigned_count INT NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_capacity (current_assigned_count, daily_capacity),
    INDEX idx_active (is_active),
    CHECK (current_assigned_count >= 0),
    CHECK (current_assigned_count <= daily_capacity)
) ENGINE=InnoDB;
```

**Index Rationale**:

- `idx_capacity`: For finding available couriers (WHERE current_assigned_count < daily_capacity)
- `idx_active`: For filtering active couriers
- CHECK constraints ensure data integrity

#### Courier Locations Table (Many-to-Many)

```sql
CREATE TABLE courier_locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    courier_id INT NOT NULL,
    location VARCHAR(100) NOT NULL,
    FOREIGN KEY (courier_id) REFERENCES couriers(courier_id) ON DELETE CASCADE,
    UNIQUE KEY unique_courier_location (courier_id, location),
    INDEX idx_location (location)
) ENGINE=InnoDB;
```

**Index Rationale**:

- `idx_location`: For finding couriers by serviceable location
- `unique_courier_location`: Prevents duplicate location entries per courier

#### Assignments Table

```sql
CREATE TABLE assignments (
    assignment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    courier_id INT NOT NULL,
    assignment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (courier_id) REFERENCES couriers(courier_id) ON DELETE CASCADE,
    UNIQUE KEY unique_order_assignment (order_id),
    INDEX idx_courier_date (courier_id, assignment_date),
    INDEX idx_assignment_date (assignment_date)
) ENGINE=InnoDB;
```

**Index Rationale**:

- `unique_order_assignment`: Prevents duplicate assignments (critical for correctness)
- `idx_courier_date`: For querying courier assignments by date
- `idx_assignment_date`: For date-range queries and reporting

#### Assignment Logs Table

```sql
CREATE TABLE assignment_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    batch_id VARCHAR(50) NOT NULL,
    order_id INT,
    courier_id INT,
    status ENUM('SUCCESS', 'FAILED', 'RETRY') NOT NULL,
    error_message TEXT,
    retry_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_batch_id (batch_id),
    INDEX idx_status_date (status, created_at)
) ENGINE=InnoDB;
```

**Index Rationale**:

- `idx_batch_id`: For tracking all logs in a bulk operation
- `idx_status_date`: For monitoring and analytics on failures

### 2. REST API Endpoints

#### API 1: Fetch Unassigned Orders

**Endpoint**: `GET /api/orders/unassigned`

**Query Parameters**:

- `location` (optional): Filter by delivery location
- `page` (optional, default: 1): Page number
- `limit` (optional, default: 100, max: 1000): Results per page

**Response** (200 OK):

```json
{
  "success": true,
  "data": {
    "orders": [
      {
        "order_id": 123,
        "order_date": "2026-01-16 10:30:00",
        "delivery_location": "New York",
        "order_value": 150.5,
        "status": "NEW"
      }
    ],
    "pagination": {
      "total": 500,
      "page": 1,
      "limit": 100,
      "total_pages": 5
    }
  }
}
```

#### API 2: Fetch Available Couriers

**Endpoint**: `GET /api/couriers/available`

**Query Parameters**:

- `location` (optional): Filter by serviceable location
- `page` (optional, default: 1): Page number
- `limit` (optional, default: 100, max: 1000): Results per page

**Response** (200 OK):

```json
{
  "success": true,
  "data": {
    "couriers": [
      {
        "courier_id": 45,
        "name": "John Doe",
        "serviceable_locations": ["New York", "Brooklyn"],
        "daily_capacity": 50,
        "current_assigned_count": 30,
        "available_capacity": 20
      }
    ],
    "pagination": {
      "total": 150,
      "page": 1,
      "limit": 100,
      "total_pages": 2
    }
  }
}
```

#### API 3: Bulk Assign Orders

**Endpoint**: `POST /api/assignments/bulk`

**Request Body**:

```json
{
  "order_ids": [123, 124, 125, 126],
  "assignment_mode": "strict",
  "batch_size": 100
}
```

**Parameters**:

- `order_ids`: Array of order IDs to assign (required)
- `assignment_mode`: "strict" (all-or-nothing) or "partial" (best-effort), default: "strict"
- `batch_size`: Number of orders to process per batch, default: 100

**Response** (200 OK):

```json
{
  "success": true,
  "data": {
    "batch_id": "batch_20260116_103045",
    "total_orders": 4,
    "assigned": 3,
    "failed": 1,
    "results": [
      {
        "order_id": 123,
        "courier_id": 45,
        "status": "assigned"
      },
      {
        "order_id": 124,
        "courier_id": 45,
        "status": "assigned"
      },
      {
        "order_id": 125,
        "courier_id": 46,
        "status": "assigned"
      },
      {
        "order_id": 126,
        "status": "failed",
        "error": "No available courier for location"
      }
    ],
    "processing_time_ms": 1250
  }
}
```

#### API 4: View Assignment Results

**Endpoint**: `GET /api/assignments`

**Query Parameters**:

- `order_id` (optional): Filter by specific order
- `courier_id` (optional): Filter by specific courier
- `start_date` (optional): Start of date range (YYYY-MM-DD)
- `end_date` (optional): End of date range (YYYY-MM-DD)
- `page` (optional, default: 1): Page number
- `limit` (optional, default: 100, max: 1000): Results per page

**Response** (200 OK):

```json
{
  "success": true,
  "data": {
    "assignments": [
      {
        "assignment_id": 789,
        "order_id": 123,
        "courier_id": 45,
        "courier_name": "John Doe",
        "delivery_location": "New York",
        "order_value": 150.5,
        "assignment_date": "2026-01-16 10:35:00"
      }
    ],
    "pagination": {
      "total": 3500,
      "page": 1,
      "limit": 100,
      "total_pages": 35
    }
  }
}
```

### 3. Bulk Assignment Algorithm

The assignment algorithm processes orders in batches to optimize performance while maintaining consistency.

**Algorithm Steps**:

1. **Batch Preparation**

   - Validate input order IDs
   - Split orders into batches (default: 100 orders per batch)
   - Generate unique batch_id for tracking

2. **For Each Batch**:

   ```
   BEGIN TRANSACTION

   a. Lock and fetch unassigned orders
      SELECT * FROM orders
      WHERE order_id IN (batch_order_ids)
      AND status IN ('NEW', 'UNASSIGNED')
      FOR UPDATE

   b. Group orders by delivery_location

   c. For each location group:
      - Fetch available couriers for that location
        SELECT c.* FROM couriers c
        JOIN courier_locations cl ON c.courier_id = cl.courier_id
        WHERE cl.location = ?
        AND c.current_assigned_count < c.daily_capacity
        AND c.is_active = TRUE
        ORDER BY (c.daily_capacity - c.current_assigned_count) DESC
        FOR UPDATE

      - For each order in location group:
        * Find courier with most available capacity
        * If courier found:
          - Create assignment record
          - Update order status to 'ASSIGNED'
          - Increment courier current_assigned_count
          - Log success
        * If no courier found:
          - Update order status to 'UNASSIGNED'
          - Log failure

   COMMIT TRANSACTION (if strict mode) or COMMIT per order (if partial mode)
   ```

3. **Post-Processing**
   - Aggregate results across all batches
   - Return summary with success/failure counts

**Optimization Techniques**:

- **Batch Processing**: Process 100 orders at a time to reduce transaction overhead
- **Location Grouping**: Group orders by location to minimize courier queries
- **Capacity Sorting**: Prioritize couriers with more available capacity for load balancing
- **Row Locking**: Use `FOR UPDATE` to prevent race conditions
- **Prepared Statements**: Reuse prepared statements within batches

### 4. Error Handling Strategy

#### Transient Errors (Retryable)

- Database connection timeouts
- Lock wait timeouts
- Deadlocks

**Retry Logic**:

```php
function retryOperation($operation, $maxRetries = 3) {
    $attempt = 0;
    $backoff = 1; // seconds

    while ($attempt < $maxRetries) {
        try {
            return $operation();
        } catch (TransientException $e) {
            $attempt++;
            if ($attempt >= $maxRetries) {
                throw $e;
            }
            sleep($backoff);
            $backoff *= 2; // Exponential backoff
        }
    }
}
```

#### Permanent Errors (Non-Retryable)

- Invalid order IDs
- Data validation failures
- Foreign key constraint violations

**Handling**: Log error, mark assignment as failed, continue with next order (in partial mode)

#### Transaction Modes

**Strict Mode** (default):

- All assignments in a batch must succeed
- Single transaction for entire batch
- Rollback on any failure
- Use case: Critical operations requiring atomicity

**Partial Mode**:

- Best-effort assignment
- Individual transactions per order
- Continue on failures
- Use case: High-volume operations where partial success is acceptable

## Data Models

### PHP Class Structure

```php
class Order {
    public int $order_id;
    public DateTime $order_date;
    public string $delivery_location;
    public float $order_value;
    public string $status; // 'NEW', 'ASSIGNED', 'UNASSIGNED'
}

class Courier {
    public int $courier_id;
    public string $name;
    public array $serviceable_locations;
    public int $daily_capacity;
    public int $current_assigned_count;
    public bool $is_active;

    public function getAvailableCapacity(): int {
        return $this->daily_capacity - $this->current_assigned_count;
    }

    public function hasCapacity(): bool {
        return $this->current_assigned_count < $this->daily_capacity;
    }
}

class Assignment {
    public int $assignment_id;
    public int $order_id;
    public int $courier_id;
    public DateTime $assignment_date;
}

class AssignmentResult {
    public string $batch_id;
    public int $total_orders;
    public int $assigned;
    public int $failed;
    public array $results; // Array of individual order results
    public float $processing_time_ms;
}

class AssignmentLog {
    public string $batch_id;
    public ?int $order_id;
    public ?int $courier_id;
    public string $status; // 'SUCCESS', 'FAILED', 'RETRY'
    public ?string $error_message;
    public int $retry_count;
}
```

## Correctness Properties

_A property is a characteristic or behavior that should hold true across all valid executions of a system—essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees._

After analyzing the acceptance criteria, I've identified the following testable properties. Some redundant properties have been consolidated:

### Core Assignment Properties

**Property 1: New orders have NEW status**
_For any_ order creation operation, the created order should have status set to 'NEW'.
**Validates: Requirements 1.2**

**Property 2: Assignment updates courier count**
_For any_ successful assignment operation, the courier's current_assigned_count should increase by exactly 1.
**Validates: Requirements 2.3**

**Property 3: Capacity constraint invariant**
_For any_ courier at any point in time, current_assigned_count should never exceed daily_capacity.
**Validates: Requirements 2.4**

**Property 4: Assignment timestamp is set**
_For any_ created assignment, the assignment_date should be set to a timestamp within 1 second of creation time.
**Validates: Requirements 3.2**

**Property 5: No duplicate assignments**
_For any_ order, attempting to create a second assignment should fail with an error, and the order should remain assigned to the original courier.
**Validates: Requirements 3.4, 13.2**

**Property 6: Assigned orders are skipped**
_For any_ bulk assignment operation, orders with status 'ASSIGNED' should be skipped and not reassigned.
**Validates: Requirements 13.3**

### Query and Filter Properties

**Property 7: Unassigned orders filter**
_For any_ call to fetch unassigned orders, all returned orders should have status 'NEW' or 'UNASSIGNED', and no orders with status 'ASSIGNED' should be returned.
**Validates: Requirements 4.2**

**Property 8: Pagination correctness**
_For any_ paginated query with page number P and limit L, the returned results should be a subset of all matching records starting at offset (P-1)\*L with at most L items, and the total count should match the total number of matching records.
**Validates: Requirements 4.4**

**Property 9: Response contains required fields**
_For any_ API response returning orders, each order object should contain all required fields: order_id, order_date, delivery_location, order_value, and status.
**Validates: Requirements 4.5**

**Property 10: Available couriers filter**
_For any_ call to fetch available couriers, all returned couriers should have current_assigned_count < daily_capacity.
**Validates: Requirements 5.2**

**Property 11: Location filter correctness**
_For any_ courier query with a location filter, all returned couriers should have that location in their serviceable_locations list.
**Validates: Requirements 5.3**

**Property 12: Courier response contains capacity info**
_For any_ API response returning couriers, each courier object should contain courier_id, name, serviceable_locations, daily_capacity, and current_assigned_count fields.
**Validates: Requirements 5.5**

### Assignment Logic Properties

**Property 13: Location matching**
_For any_ successful assignment, the assigned courier's serviceable_locations should contain the order's delivery_location.
**Validates: Requirements 6.3, 9.1**

**Property 14: Strict mode atomicity**
_For any_ bulk assignment in strict mode where at least one assignment fails, all orders in the batch should remain unassigned (no partial commits).
**Validates: Requirements 6.4, 6.6**

**Property 15: Assignment state consistency**
_For any_ successful assignment, both the order status should be updated to 'ASSIGNED' AND the courier's current_assigned_count should be incremented, or neither should change.
**Validates: Requirements 6.5**

**Property 16: Assignment response completeness**
_For any_ bulk assignment operation, the response should include batch_id, total_orders count, assigned count, failed count, and a results array with an entry for each input order.
**Validates: Requirements 6.7**

**Property 17: Capacity-based courier selection**
_For any_ order assignment where multiple couriers service the delivery location and all have available capacity, the courier with the highest available capacity (daily_capacity - current_assigned_count) should be selected.
**Validates: Requirements 9.2**

**Property 18: Unavailable location handling**
_For any_ order where no courier services the delivery_location or all servicing couriers are at capacity, the order status should be set to 'UNASSIGNED'.
**Validates: Requirements 9.4, 11.1**

### Partial Assignment Properties

**Property 19: Partial mode independence**
_For any_ bulk assignment in partial mode, if order A fails assignment and order B succeeds, order B should remain assigned (failures don't affect successes).
**Validates: Requirements 10.1, 10.2**

**Property 20: Result tracking accuracy**
_For any_ bulk assignment operation, the counts in the response (assigned, failed) should exactly match the number of success and failure entries in the results array.
**Validates: Requirements 10.3, 10.4**

**Property 21: Failure logging**
_For any_ failed assignment in a bulk operation, an entry should be created in assignment_logs with status 'FAILED' and the error message.
**Validates: Requirements 10.5**

### Unavailability and Error Handling Properties

**Property 22: Unavailability logging**
_For any_ order that cannot be assigned due to no available couriers, an entry should be created in assignment_logs with the order_id and appropriate error message.
**Validates: Requirements 11.2**

**Property 23: Unavailable orders in response**
_For any_ bulk assignment response, orders that could not be assigned should appear in the results array with status 'failed' and an error message indicating the reason.
**Validates: Requirements 11.3**

**Property 24: Unassigned orders are reassignable**
_For any_ order with status 'UNASSIGNED', including it in a subsequent bulk assignment operation should attempt to assign it (not skip it).
**Validates: Requirements 11.4**

**Property 25: Courier exhaustion fallback**
_For any_ assignment attempt where the initially selected courier reaches capacity during the operation, the system should attempt to assign to an alternative courier servicing the same location.
**Validates: Requirements 12.3**

**Property 26: Capacity failure logging**
_For any_ assignment that fails due to capacity constraints, an entry should be created in assignment_logs with status 'FAILED' and error message indicating capacity issue.
**Validates: Requirements 12.5**

**Property 27: Duplicate detection logging**
_For any_ attempt to assign an already-assigned order, an entry should be created in assignment_logs with appropriate error message.
**Validates: Requirements 13.5**

### Retry and Resilience Properties

**Property 28: Retry attempt limit**
_For any_ assignment that fails with a transient error, the system should retry up to 3 times before marking it as permanently failed.
**Validates: Requirements 14.1**

**Property 29: Exponential backoff**
_For any_ retry sequence, the delay between attempts should follow exponential backoff: 1 second, 2 seconds, 4 seconds.
**Validates: Requirements 14.2**

**Property 30: Error type classification**
_For any_ assignment error, transient errors (timeouts, lock failures) should trigger retries, while non-retryable errors (invalid data, constraint violations) should immediately fail without retries.
**Validates: Requirements 14.3**

**Property 31: Permanent failure after max retries**
_For any_ assignment that fails after 3 retry attempts, the assignment should be marked with status 'FAILED' and not retried further in the current operation.
**Validates: Requirements 14.4**

**Property 32: Retry logging**
_For any_ retry attempt, an entry should be created in assignment_logs with status 'RETRY', the attempt number, and error details.
**Validates: Requirements 14.5**

### Monitoring and Logging Properties

**Property 33: Bulk operation logging**
_For any_ bulk assignment operation, an entry should be created in assignment_logs with the batch_id, start timestamp, end timestamp, and result summary (total, assigned, failed counts).
**Validates: Requirements 15.1**

**Property 34: Individual failure logging**
_For any_ individual assignment failure, an entry should be created in assignment_logs containing order_id, courier_id (if applicable), error message, and timestamp.
**Validates: Requirements 15.2**

**Property 35: Metrics calculation accuracy**
_For any_ time period, the calculated success rate should equal (successful_assignments / total_attempts) \* 100, and average processing time should equal sum(processing_times) / count(operations).
**Validates: Requirements 15.3**

### Assignment Results Query Properties

**Property 36: Assignment results completeness**
_For any_ assignment results query, each returned assignment should include assignment_id, order_id, courier_id, courier_name, delivery_location, order_value, and assignment_date.
**Validates: Requirements 7.2**

**Property 37: Date range filter correctness**
_For any_ assignment results query with start_date and end_date filters, all returned assignments should have assignment_date >= start_date AND assignment_date <= end_date.
**Validates: Requirements 7.3**

**Property 38: Assignment results JSON format**
_For any_ assignment results response, the data should be valid JSON and include all required assignment fields.
**Validates: Requirements 7.6**

### Validation Properties

**Property 39: Required field validation**
_For any_ API request missing required fields, the system should return a 400 Bad Request response with an error message indicating which fields are missing.
**Validates: Requirements 17.1**

**Property 40: Data type validation**
_For any_ API request with parameters of incorrect data types, the system should return a 400 Bad Request response with an error message indicating the type mismatch.
**Validates: Requirements 17.2**

**Property 41: Pagination bounds validation**
_For any_ API request with page_size < 1 or page_size > 1000, the system should return a 400 Bad Request response with an error message indicating the valid range.
**Validates: Requirements 17.3**

**Property 42: Order ID list validation**
_For any_ bulk assignment request with an empty order_ids array or array containing non-existent order IDs, the system should return a 400 Bad Request response with appropriate error message.
**Validates: Requirements 17.4**

**Property 43: Validation error response format**
_For any_ validation failure, the response should have HTTP status 400, success field set to false, and an error message describing the validation failure.
**Validates: Requirements 17.5**

### Response Format Properties

**Property 44: JSON response format**
_For any_ API response, the content should be valid JSON parseable by standard JSON parsers.
**Validates: Requirements 18.1**

**Property 45: Success field presence**
_For any_ API response, the JSON object should contain a 'success' boolean field.
**Validates: Requirements 18.2**

**Property 46: Success response format**
_For any_ successful API operation, the response should have HTTP status 200 and success field set to true.
**Validates: Requirements 18.3**

**Property 47: Error response format**
_For any_ failed API operation, the response should have an appropriate HTTP error status (400, 404, 500), success field set to false, and an error message.
**Validates: Requirements 18.4**

**Property 48: Pagination metadata presence**
_For any_ paginated API response, the response should include pagination metadata with total, page, limit, and total_pages fields.
**Validates: Requirements 18.5**

### Concurrency Properties

**Property 49: No double assignment under concurrency**
_For any_ two concurrent bulk assignment operations that include the same order ID, the order should be assigned to exactly one courier, not both.
**Validates: Requirements 8.1**

**Property 50: Lock retry with backoff**
_For any_ assignment operation that encounters a lock wait timeout, the system should retry with exponentially increasing delays (1s, 2s, 4s) up to the maximum retry count.
**Validates: Requirements 8.4**

## Error Handling

### Error Categories

1. **Validation Errors** (HTTP 400)

   - Missing required fields
   - Invalid data types
   - Out-of-range values
   - Empty or invalid order ID lists

2. **Not Found Errors** (HTTP 404)

   - Non-existent order IDs
   - Non-existent courier IDs
   - No matching assignments

3. **Business Logic Errors** (HTTP 409)

   - Duplicate assignment attempts
   - Capacity exceeded
   - No available couriers

4. **Transient Errors** (Retryable)

   - Database connection timeouts
   - Lock wait timeouts
   - Deadlocks

5. **System Errors** (HTTP 500)
   - Database connection failures
   - Unexpected exceptions
   - Transaction rollback failures

### Error Response Format

All errors follow a consistent JSON structure:

```json
{
  "success": false,
  "error": {
    "code": "ERROR_CODE",
    "message": "Human-readable error message",
    "details": {
      "field": "Additional context"
    }
  }
}
```

### Logging Strategy

**Log Levels**:

- **ERROR**: System failures, permanent assignment failures after retries
- **WARN**: Transient errors, retry attempts, capacity issues
- **INFO**: Bulk operation start/end, assignment counts
- **DEBUG**: Individual assignment details, query execution times

**Log Storage**:

- Structured logs in `assignment_logs` table for assignment-related events
- Application logs for system-level events
- Separate error log file for critical failures

## Testing Strategy

### Dual Testing Approach

The system will be validated using both unit tests and property-based tests:

**Unit Tests**:

- Specific examples demonstrating correct behavior
- Edge cases (empty inputs, boundary values, single vs. multiple items)
- Error conditions (invalid inputs, constraint violations)
- Integration points between components (API → Business Logic → Database)

**Property-Based Tests**:

- Universal properties that hold for all inputs
- Comprehensive input coverage through randomization
- Invariant validation (capacity constraints, no duplicates)
- Consistency checks (atomic updates, transaction rollbacks)

### Property-Based Testing Configuration

**Framework**: PHPUnit with [php-quickcheck](https://github.com/steos/php-quickcheck) or similar property-based testing library

**Configuration**:

- Minimum 100 iterations per property test
- Each test tagged with: **Feature: bulk-order-assignment, Property {N}: {property_text}**
- Random seed logging for reproducibility
- Shrinking enabled to find minimal failing cases

### Test Data Generation

**Generators**:

- Random orders with various statuses, locations, and values
- Random couriers with different capacities and service areas
- Random assignment scenarios (available/unavailable couriers, at-capacity scenarios)
- Edge cases (empty lists, single items, maximum batch sizes)

### Example Property Test Structure

```php
/**
 * Feature: bulk-order-assignment, Property 3: Capacity constraint invariant
 * Validates: Requirements 2.4
 */
public function testCapacityNeverExceeded() {
    $this->forAll(
        Generator::courier(),
        Generator::listOf(Generator::order())
    )->then(function($courier, $orders) {
        $assignmentService = new AssignmentService($this->db);

        // Attempt to assign all orders to this courier
        $result = $assignmentService->bulkAssign(
            array_column($orders, 'order_id'),
            ['mode' => 'partial']
        );

        // Verify capacity constraint
        $updatedCourier = $this->db->getCourier($courier->courier_id);
        $this->assertLessThanOrEqual(
            $updatedCourier->daily_capacity,
            $updatedCourier->current_assigned_count,
            "Courier capacity exceeded"
        );
    });
}
```

### Test Coverage Goals

- **Unit Test Coverage**: 80%+ of business logic code
- **Property Test Coverage**: All 50 correctness properties implemented
- **Integration Test Coverage**: All 4 API endpoints with success and failure scenarios
- **Edge Case Coverage**: Empty inputs, boundary values, concurrent operations

### Testing Phases

1. **Unit Testing**: Test individual functions and classes
2. **Property Testing**: Validate universal properties across random inputs
3. **Integration Testing**: Test API endpoints end-to-end
4. **Performance Testing**: Validate 10,000 order batch completes within 30 seconds
5. **Concurrency Testing**: Validate race condition prevention with parallel requests

## Performance Optimization

### Database Optimizations

1. **Strategic Indexing**

   - Composite indexes on frequently joined columns
   - Covering indexes for common queries
   - Index on (status, delivery_location) for unassigned order queries

2. **Query Optimization**

   - Batch inserts/updates to reduce round trips
   - Use of prepared statements for repeated queries
   - LIMIT clauses for pagination

3. **Connection Pooling**
   - Persistent database connections
   - Connection reuse across requests

### Application Optimizations

1. **Batch Processing**

   - Process orders in batches of 100
   - Commit transactions per batch (partial mode) or per operation (strict mode)

2. **Caching**

   - Cache courier location mappings
   - Cache available courier lists (with TTL)

3. **Parallel Processing** (Future Enhancement)
   - Process independent location groups in parallel
   - Use job queues for asynchronous assignment

### Scalability Considerations

**Current Design** (1,000-10,000 orders/day):

- Single database server
- Synchronous API processing
- Row-level locking for concurrency

**Future Scaling** (>10,000 orders/day):

- Read replicas for query endpoints
- Message queue for asynchronous bulk assignments
- Sharding by location for horizontal scaling
- Redis cache for courier availability

## Deployment Considerations

### Environment Setup

**Development**:

- XAMPP with PHP 7.4+ and MySQL 8.0+
- Local database with test data
- Error reporting enabled

**Production**:

- Apache with mod_php or PHP-FPM
- MySQL with InnoDB engine
- Error logging to file
- Monitoring and alerting configured

### Database Migration

SQL scripts provided for:

1. Initial schema creation
2. Index creation
3. Sample data insertion
4. Schema versioning for future updates

### Monitoring

**Key Metrics**:

- Assignment success rate
- Average processing time per batch
- Failed assignment count by error type
- Courier utilization rate
- Unassigned order count by location

**Alerts**:

- Success rate drops below 95%
- Processing time exceeds 30 seconds
- Critical error count exceeds threshold
- Database connection failures

## Security Considerations

1. **SQL Injection Prevention**: Use PDO prepared statements for all queries
2. **Input Validation**: Validate and sanitize all API inputs
3. **Authentication**: Add API key or JWT authentication (future enhancement)
4. **Rate Limiting**: Prevent abuse of bulk assignment endpoint (future enhancement)
5. **Audit Logging**: Log all assignment operations with user context
