# Bulk Order Assignment System - API Documentation

This document provides comprehensive documentation for all REST API endpoints in the Bulk Order Assignment System.

## Base URL

When running on XAMPP, the base URL will be:

```
http://localhost/losung360-php/api
```

## Response Format

All API responses follow a standardized JSON format:

### Success Response

```json
{
  "success": true,
  "data": {
    // Response data here
  }
}
```

### Error Response

```json
{
  "success": false,
  "error": {
    "code": "ERROR_CODE",
    "message": "Human-readable error message",
    "details": {
      // Additional error details (optional)
    }
  }
}
```

## HTTP Status Codes

- `200 OK` - Request succeeded
- `400 Bad Request` - Validation error or invalid request
- `404 Not Found` - Resource not found
- `405 Method Not Allowed` - Wrong HTTP method used
- `409 Conflict` - Business logic error (e.g., duplicate assignment)
- `500 Internal Server Error` - Server error

---

## Endpoints

### 1. GET /api/orders/unassigned

Fetch unassigned orders with optional location filter and pagination.

**Requirements:** 4.1, 4.2, 4.3, 4.4, 4.5

#### Query Parameters

| Parameter | Type    | Required | Default | Description                 |
| --------- | ------- | -------- | ------- | --------------------------- |
| location  | string  | No       | -       | Filter by delivery location |
| page      | integer | No       | 1       | Page number (must be ≥ 1)   |
| limit     | integer | No       | 100     | Results per page (1-1000)   |

#### Example Request

```bash
# Get all unassigned orders (first page)
curl "http://localhost/losung360-php/api/orders/unassigned.php"

# Get unassigned orders for New York
curl "http://localhost/losung360-php/api/orders/unassigned.php?location=New%20York"

# Get page 2 with 50 results per page
curl "http://localhost/losung360-php/api/orders/unassigned.php?page=2&limit=50"
```

#### Example Response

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
      },
      {
        "order_id": 124,
        "order_date": "2026-01-16 10:35:00",
        "delivery_location": "New York",
        "order_value": 200.0,
        "status": "UNASSIGNED"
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

---

### 2. GET /api/couriers/available

Fetch available couriers with optional location filter and pagination.

**Requirements:** 5.1, 5.2, 5.3, 5.4, 5.5

#### Query Parameters

| Parameter | Type    | Required | Default | Description                    |
| --------- | ------- | -------- | ------- | ------------------------------ |
| location  | string  | No       | -       | Filter by serviceable location |
| page      | integer | No       | 1       | Page number (must be ≥ 1)      |
| limit     | integer | No       | 100     | Results per page (1-1000)      |

#### Example Request

```bash
# Get all available couriers
curl "http://localhost/losung360-php/api/couriers/available.php"

# Get available couriers for Brooklyn
curl "http://localhost/losung360-php/api/couriers/available.php?location=Brooklyn"

# Get page 1 with 20 results per page
curl "http://localhost/losung360-php/api/couriers/available.php?page=1&limit=20"
```

#### Example Response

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
      },
      {
        "courier_id": 46,
        "name": "Jane Smith",
        "serviceable_locations": ["Brooklyn", "Queens"],
        "daily_capacity": 40,
        "current_assigned_count": 15,
        "available_capacity": 25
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

---

### 3. POST /api/assignments/bulk

Bulk assign multiple orders to couriers.

**Requirements:** 6.1, 6.2, 6.7, 10.4

#### Request Body

| Field           | Type           | Required | Default  | Description                                          |
| --------------- | -------------- | -------- | -------- | ---------------------------------------------------- |
| order_ids       | array[integer] | Yes      | -        | Array of order IDs to assign                         |
| assignment_mode | string         | No       | "strict" | "strict" (all-or-nothing) or "partial" (best-effort) |
| batch_size      | integer        | No       | 100      | Number of orders per batch (1-1000)                  |

#### Assignment Modes

- **strict**: All assignments in a batch must succeed, or the entire batch is rolled back
- **partial**: Best-effort assignment; successful assignments are committed even if some fail

#### Example Request

```bash
# Strict mode (all-or-nothing)
curl -X POST "http://localhost/losung360-php/api/assignments/bulk.php" \
  -H "Content-Type: application/json" \
  -d '{
    "order_ids": [123, 124, 125, 126],
    "assignment_mode": "strict",
    "batch_size": 100
  }'

# Partial mode (best-effort)
curl -X POST "http://localhost/losung360-php/api/assignments/bulk.php" \
  -H "Content-Type: application/json" \
  -d '{
    "order_ids": [123, 124, 125, 126],
    "assignment_mode": "partial"
  }'
```

#### Example Response

```json
{
  "success": true,
  "data": {
    "batch_id": "batch_20260116_103045_abc123",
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
    "processing_time_ms": 1250.5
  }
}
```

---

### 4. GET /api/assignments

View assignment results with optional filters and pagination.

**Requirements:** 7.1, 7.2, 7.3, 7.4, 7.5, 7.6

#### Query Parameters

| Parameter  | Type    | Required | Default | Description                      |
| ---------- | ------- | -------- | ------- | -------------------------------- |
| order_id   | integer | No       | -       | Filter by specific order ID      |
| courier_id | integer | No       | -       | Filter by specific courier ID    |
| start_date | string  | No       | -       | Start of date range (YYYY-MM-DD) |
| end_date   | string  | No       | -       | End of date range (YYYY-MM-DD)   |
| page       | integer | No       | 1       | Page number (must be ≥ 1)        |
| limit      | integer | No       | 100     | Results per page (1-1000)        |

#### Example Request

```bash
# Get all assignments
curl "http://localhost/losung360-php/api/assignments/index.php"

# Get assignments for a specific order
curl "http://localhost/losung360-php/api/assignments/index.php?order_id=123"

# Get assignments for a specific courier
curl "http://localhost/losung360-php/api/assignments/index.php?courier_id=45"

# Get assignments within a date range
curl "http://localhost/losung360-php/api/assignments/index.php?start_date=2026-01-01&end_date=2026-01-31"

# Combine filters with pagination
curl "http://localhost/losung360-php/api/assignments/index.php?courier_id=45&start_date=2026-01-15&page=1&limit=50"
```

#### Example Response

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
      },
      {
        "assignment_id": 790,
        "order_id": 124,
        "courier_id": 45,
        "courier_name": "John Doe",
        "delivery_location": "Brooklyn",
        "order_value": 200.0,
        "assignment_date": "2026-01-16 10:35:01"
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

---

### 5. GET /api/metrics

Get comprehensive metrics for assignment operations including success rates, processing times, failure breakdowns, courier utilization, and unassigned orders by location.

**Requirements:** 11.5, 15.3

#### Query Parameters

| Parameter  | Type   | Required | Default | Description                      |
| ---------- | ------ | -------- | ------- | -------------------------------- |
| start_date | string | No       | -       | Start of date range (YYYY-MM-DD) |
| end_date   | string | No       | -       | End of date range (YYYY-MM-DD)   |

#### Example Request

```bash
# Get all-time metrics
curl "http://localhost/losung360-php/api/metrics/"

# Get metrics for a specific date range
curl "http://localhost/losung360-php/api/metrics/?start_date=2026-01-01&end_date=2026-01-31"

# Get metrics for today
curl "http://localhost/losung360-php/api/metrics/?start_date=2026-01-16&end_date=2026-01-16"
```

#### Example Response

```json
{
  "success": true,
  "data": {
    "assignment_success_rate": 74.34,
    "average_processing_time_ms": 159.7,
    "failure_breakdown": [
      {
        "error_type": "No Available Courier",
        "count": 88
      },
      {
        "error_type": "Capacity Exceeded",
        "count": 5
      },
      {
        "error_type": "Other Error",
        "count": 1
      }
    ],
    "courier_utilization": {
      "overall_utilization_rate": 26.37,
      "total_capacity": 1020,
      "total_assigned": 269,
      "couriers": [
        {
          "courier_id": 1,
          "name": "John Doe",
          "daily_capacity": 50,
          "current_assigned_count": 50,
          "utilization_rate": 100.0
        },
        {
          "courier_id": 2,
          "name": "Jane Smith",
          "daily_capacity": 50,
          "current_assigned_count": 45,
          "utilization_rate": 90.0
        }
      ]
    },
    "unassigned_orders_by_location": [
      {
        "location": "New York",
        "count": 50
      },
      {
        "location": "Brooklyn",
        "count": 49
      },
      {
        "location": "Los Angeles",
        "count": 10
      }
    ]
  }
}
```

#### Metrics Explanation

- **assignment_success_rate**: Percentage of successful assignments (0-100)
- **average_processing_time_ms**: Average time to process bulk assignment operations in milliseconds
- **failure_breakdown**: Count of failures grouped by error type
- **courier_utilization**: Overall and per-courier capacity utilization
  - **overall_utilization_rate**: Percentage of total capacity currently used
  - **total_capacity**: Sum of all active couriers' daily capacity
  - **total_assigned**: Sum of all active couriers' current assigned count
  - **couriers**: Array of individual courier utilization data
- **unassigned_orders_by_location**: Count of unassigned orders grouped by delivery location

---

## Error Codes

### Validation Errors (400)

| Code                    | Description                                    |
| ----------------------- | ---------------------------------------------- |
| MISSING_REQUIRED_FIELDS | One or more required fields are missing        |
| INVALID_DATA_TYPE       | Field has incorrect data type                  |
| INVALID_PAGINATION      | Invalid page or limit parameter                |
| EMPTY_ORDER_IDS         | Order IDs array is empty                       |
| INVALID_ORDER_IDS       | Order IDs contain invalid values               |
| INVALID_ASSIGNMENT_MODE | Assignment mode must be "strict" or "partial"  |
| INVALID_BATCH_SIZE      | Batch size must be between 1 and 1000          |
| INVALID_DATE_FORMAT     | Date must be in YYYY-MM-DD format              |
| INVALID_DATE_RANGE      | Start date must be before or equal to end date |
| INVALID_JSON            | Request body contains invalid JSON             |

### Client Errors

| Code               | Status | Description            |
| ------------------ | ------ | ---------------------- |
| METHOD_NOT_ALLOWED | 405    | Wrong HTTP method used |
| NOT_FOUND          | 404    | Resource not found     |

### Server Errors (500)

| Code           | Description             |
| -------------- | ----------------------- |
| INTERNAL_ERROR | Unexpected server error |

---

## Testing the API

### Using cURL

```bash
# Test unassigned orders endpoint
curl "http://localhost/losung360-php/api/orders/unassigned.php?limit=5"

# Test available couriers endpoint
curl "http://localhost/losung360-php/api/couriers/available.php?limit=5"

# Test bulk assignment endpoint
curl -X POST "http://localhost/losung360-php/api/assignments/bulk.php" \
  -H "Content-Type: application/json" \
  -d '{"order_ids": [1, 2, 3], "assignment_mode": "partial"}'

# Test assignments endpoint
curl "http://localhost/losung360-php/api/assignments/index.php?limit=5"

# Test metrics endpoint
curl "http://localhost/losung360-php/api/metrics/"
```

### Using PHP Test Script

Run the included test script:

```bash
php tests/test_api_endpoints.php
```

---

## CORS Support

All endpoints include CORS headers to allow cross-origin requests. By default, all origins are allowed (`*`). You can customize CORS settings in the `ResponseHandler::setCorsHeaders()` method.

---

## Performance Considerations

1. **Pagination**: Always use pagination for large result sets. The default limit is 100, with a maximum of 1000.

2. **Batch Size**: For bulk assignments, the default batch size is 100. Adjust based on your server capacity and transaction timeout settings.

3. **Assignment Mode**:

   - Use "strict" mode when atomicity is critical
   - Use "partial" mode for better throughput when some failures are acceptable

4. **Indexes**: The database schema includes optimized indexes for common query patterns. See `sql/schema.sql` for details.

---

## Security Notes

1. **SQL Injection**: All queries use prepared statements to prevent SQL injection attacks.

2. **Input Validation**: All inputs are validated before processing.

3. **Error Messages**: Error messages are sanitized to avoid exposing sensitive information.

4. **Authentication**: This API does not include authentication. In production, add authentication middleware before deploying.

---

## Support

For issues or questions, refer to the main project README or contact the development team.
