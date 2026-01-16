# Bulk Order Assignment System

A PHP-based backend service that efficiently assigns thousands of daily orders to available couriers based on location, capacity, and availability constraints.

## Features

- **Bulk Order Assignment**: Assign multiple orders to couriers in a single operation
- **Race Condition Prevention**: Database row-level locking prevents double assignments
- **Capacity Management**: Automatic tracking of courier capacity and availability
- **Location-Based Matching**: Smart assignment based on courier service areas
- **Comprehensive Logging**: Detailed logs for monitoring and troubleshooting
- **RESTful APIs**: JSON-based APIs for all operations
- **Retry Logic**: Automatic retry with exponential backoff for transient errors

## System Requirements

- **PHP**: 7.4 or higher
- **MySQL**: 8.0 or higher
- **Web Server**: Apache (via XAMPP recommended)
- **Extensions**: PDO, PDO_MySQL

## Installation & Setup

### Prerequisites

Before you begin, ensure you have:

- Windows, macOS, or Linux operating system
- At least 2GB of free disk space
- Administrator/root access for installation

### Step 1: Install XAMPP

XAMPP provides Apache, MySQL, and PHP in a single package.

#### Windows

1. Download XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)
2. Run the installer (e.g., `xampp-windows-x64-8.2.12-0-VS16-installer.exe`)
3. Choose installation directory (default: `C:\xampp`)
4. Select components: Apache, MySQL, PHP, phpMyAdmin (required)
5. Complete the installation wizard
6. Launch XAMPP Control Panel from Start Menu

#### macOS

1. Download XAMPP for macOS from [https://www.apachefriends.org/](https://www.apachefriends.org/)
2. Open the downloaded DMG file
3. Drag XAMPP to Applications folder
4. Open Terminal and run: `sudo /Applications/XAMPP/xamppfiles/xampp start`

#### Linux

```bash
# Download XAMPP
wget https://www.apachefriends.org/xampp-files/8.2.12/xampp-linux-x64-8.2.12-0-installer.run

# Make installer executable
chmod +x xampp-linux-x64-8.2.12-0-installer.run

# Run installer
sudo ./xampp-linux-x64-8.2.12-0-installer.run

# Start services
sudo /opt/lampp/lampp start
```

#### Verify XAMPP Installation

1. Open XAMPP Control Panel
2. Click "Start" for Apache module (should turn green)
3. Click "Start" for MySQL module (should turn green)
4. Open browser and navigate to `http://localhost` - you should see XAMPP welcome page
5. Navigate to `http://localhost/phpmyadmin` - you should see phpMyAdmin interface

### Step 2: Clone/Copy Project

Copy this project to your XAMPP htdocs directory:

**Windows:**

```
C:\xampp\htdocs\order-assignment-system\
```

**macOS:**

```
/Applications/XAMPP/xamppfiles/htdocs/order-assignment-system/
```

**Linux:**

```
/opt/lampp/htdocs/order-assignment-system/
```

### Step 3: Create Database

You can create the database using either phpMyAdmin (GUI) or MySQL command line.

#### Option A: Using phpMyAdmin (Recommended for Beginners)

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Click "New" in the left sidebar
3. Enter database name: `order_assignment_system`
4. Select collation: `utf8mb4_unicode_ci`
5. Click "Create"

#### Option B: Using MySQL Command Line

**Windows:**

```bash
# Navigate to XAMPP MySQL bin directory
cd C:\xampp\mysql\bin

# Login to MySQL (default password is empty)
mysql -u root -p

# Create database
CREATE DATABASE order_assignment_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# Exit MySQL
exit;
```

**macOS/Linux:**

```bash
# Login to MySQL
/Applications/XAMPP/xamppfiles/bin/mysql -u root -p

# Create database
CREATE DATABASE order_assignment_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# Exit MySQL
exit;
```

### Step 4: Execute SQL Scripts

Now we'll create the database schema (tables, indexes, constraints).

#### Option A: Using phpMyAdmin (Recommended)

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Select `order_assignment_system` database from left sidebar
3. Click "Import" tab at the top
4. Click "Choose File" and select `sql/schema.sql` from your project directory
5. Scroll down and click "Go" button
6. You should see a success message: "Import has been successfully finished"
7. Click "Structure" tab to verify all 5 tables were created:
   - orders
   - couriers
   - courier_locations
   - assignments
   - assignment_logs

#### Option B: Using MySQL Command Line

**Windows:**

```bash
cd C:\xampp\mysql\bin
mysql -u root -p order_assignment_system < C:\xampp\htdocs\order-assignment-system\sql\schema.sql
```

**macOS:**

```bash
/Applications/XAMPP/xamppfiles/bin/mysql -u root -p order_assignment_system < /Applications/XAMPP/xamppfiles/htdocs/order-assignment-system/sql/schema.sql
```

**Linux:**

```bash
/opt/lampp/bin/mysql -u root -p order_assignment_system < /opt/lampp/htdocs/order-assignment-system/sql/schema.sql
```

#### Verify Schema Creation

Run this query in phpMyAdmin SQL tab or MySQL command line:

```sql
USE order_assignment_system;
SHOW TABLES;
```

Expected output:

```
+------------------------------------+
| Tables_in_order_assignment_system  |
+------------------------------------+
| assignment_logs                    |
| assignments                        |
| courier_locations                  |
| couriers                           |
| orders                             |
+------------------------------------+
```

### Step 5: Load Sample Data (Optional but Recommended)

Sample data includes 100 orders, 20 couriers, and sample assignments for testing.

#### Option A: Using phpMyAdmin

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Select `order_assignment_system` database
3. Click "Import" tab
4. Choose `sql/sample_data.sql` file
5. Click "Go"
6. Verify success message

#### Option B: Using MySQL Command Line

**Windows:**

```bash
cd C:\xampp\mysql\bin
mysql -u root -p order_assignment_system < C:\xampp\htdocs\order-assignment-system\sql\sample_data.sql
```

**macOS:**

```bash
/Applications/XAMPP/xamppfiles/bin/mysql -u root -p order_assignment_system < /Applications/XAMPP/xamppfiles/htdocs/order-assignment-system/sql/sample_data.sql
```

**Linux:**

```bash
/opt/lampp/bin/mysql -u root -p order_assignment_system < /opt/lampp/htdocs/order-assignment-system/sql/sample_data.sql
```

#### Verify Sample Data

Run these queries to verify data was loaded:

```sql
-- Count orders by status (should show 60 NEW, 30 ASSIGNED, 10 UNASSIGNED)
SELECT status, COUNT(*) as count FROM orders GROUP BY status;

-- Count couriers (should show 20)
SELECT COUNT(*) as total_couriers FROM couriers;

-- Count assignments (should show 30)
SELECT COUNT(*) as total_assignments FROM assignments;
```

### Step 6: Configure Database Connection

The default configuration should work for most XAMPP installations. If needed, edit `config/database.php`:

```php
<?php
return [
    'host' => 'localhost',        // MySQL host
    'port' => '3306',             // MySQL port (default: 3306)
    'database' => 'order_assignment_system',
    'username' => 'root',         // MySQL username (default: root)
    'password' => '',             // MySQL password (default: empty for XAMPP)
    'charset' => 'utf8mb4',
];
```

**Note:** If you set a MySQL root password during XAMPP installation, update the `password` field.

### Step 7: Test the Installation

#### Test Database Connection

Create a test file `test_connection.php` in your project root:

```php
<?php
require_once 'src/autoload.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    echo "✓ Database connection successful!\n";

    // Test query
    $stmt = $conn->query("SELECT COUNT(*) as count FROM orders");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "✓ Found {$result['count']} orders in database\n";

} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
```

Run from command line:

```bash
# Windows
cd C:\xampp\htdocs\order-assignment-system
C:\xampp\php\php.exe test_connection.php

# macOS/Linux
cd /Applications/XAMPP/xamppfiles/htdocs/order-assignment-system
/Applications/XAMPP/xamppfiles/bin/php test_connection.php
```

#### Test API Endpoints

Open your browser and test these URLs:

1. **Test API is accessible:**

   ```
   http://localhost/order-assignment-system/api/test.html
   ```

2. **Fetch unassigned orders:**

   ```
   http://localhost/order-assignment-system/api/orders/unassigned.php
   ```

3. **Fetch available couriers:**
   ```
   http://localhost/order-assignment-system/api/couriers/available.php
   ```

You should see JSON responses with data from the sample database.

### Step 8: Test Bulk Assignment (Optional)

Use the provided test HTML page or curl:

**Using test.html:**

1. Open `http://localhost/order-assignment-system/api/test.html`
2. Click "Test Bulk Assignment"
3. Review the results

**Using curl:**

```bash
curl -X POST http://localhost/order-assignment-system/api/assignments/bulk.php \
  -H "Content-Type: application/json" \
  -d '{"order_ids":[1,2,3,4,5],"assignment_mode":"partial","batch_size":100}'
```

Expected response:

```json
{
  "success": true,
  "data": {
    "batch_id": "batch_20260116_...",
    "total_orders": 5,
    "assigned": 5,
    "failed": 0,
    "results": [...]
  }
}
```

## Database Schema

### Tables

1. **orders**: Stores order information with delivery location and status
2. **couriers**: Stores courier information with capacity tracking
3. **courier_locations**: Maps couriers to their serviceable locations (many-to-many)
4. **assignments**: Links orders to couriers (one-to-one)
5. **assignment_logs**: Detailed logs of all assignment operations

### Key Indexes

- `orders(status, delivery_location)`: Fast unassigned order queries
- `couriers(current_assigned_count, daily_capacity)`: Fast available courier queries
- `courier_locations(location)`: Fast courier lookup by location
- `assignments(order_id)`: Unique constraint prevents duplicate assignments

## API Endpoints

All API endpoints return JSON responses and follow RESTful conventions.

### Base URL

```
http://localhost/order-assignment-system/api
```

### Response Format

All responses follow this structure:

**Success Response:**

```json
{
  "success": true,
  "data": {
    // Response data here
  }
}
```

**Error Response:**

```json
{
  "success": false,
  "error": {
    "code": "ERROR_CODE",
    "message": "Human-readable error message",
    "details": {}
  }
}
```

### 1. Fetch Unassigned Orders

Retrieves orders that are ready for assignment (status: NEW or UNASSIGNED).

**Endpoint:**

```
GET /api/orders/unassigned
```

**Query Parameters:**

| Parameter | Type    | Required | Default | Description                  |
| --------- | ------- | -------- | ------- | ---------------------------- |
| location  | string  | No       | -       | Filter by delivery location  |
| page      | integer | No       | 1       | Page number (starts at 1)    |
| limit     | integer | No       | 100     | Results per page (max: 1000) |

**Example Requests:**

```bash
# Get all unassigned orders (first page)
curl "http://localhost/order-assignment-system/api/orders/unassigned.php"

# Get unassigned orders for New York
curl "http://localhost/order-assignment-system/api/orders/unassigned.php?location=New%20York"

# Get page 2 with 50 results per page
curl "http://localhost/order-assignment-system/api/orders/unassigned.php?page=2&limit=50"

# Combine filters
curl "http://localhost/order-assignment-system/api/orders/unassigned.php?location=Los%20Angeles&page=1&limit=25"
```

**Success Response (200 OK):**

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
        "order_date": "2026-01-16 11:15:00",
        "delivery_location": "New York",
        "order_value": 89.99,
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

**Error Response (400 Bad Request):**

```json
{
  "success": false,
  "error": {
    "code": "INVALID_PARAMETER",
    "message": "Invalid page size. Must be between 1 and 1000.",
    "details": {
      "parameter": "limit",
      "value": 2000
    }
  }
}
```

### 2. Fetch Available Couriers

Retrieves couriers who have available capacity (current_assigned_count < daily_capacity).

**Endpoint:**

```
GET /api/couriers/available
```

**Query Parameters:**

| Parameter | Type    | Required | Default | Description                    |
| --------- | ------- | -------- | ------- | ------------------------------ |
| location  | string  | No       | -       | Filter by serviceable location |
| page      | integer | No       | 1       | Page number (starts at 1)      |
| limit     | integer | No       | 100     | Results per page (max: 1000)   |

**Example Requests:**

```bash
# Get all available couriers
curl "http://localhost/order-assignment-system/api/couriers/available.php"

# Get couriers servicing Brooklyn
curl "http://localhost/order-assignment-system/api/couriers/available.php?location=Brooklyn"

# Get page 1 with 20 results
curl "http://localhost/order-assignment-system/api/couriers/available.php?page=1&limit=20"
```

**Success Response (200 OK):**

```json
{
  "success": true,
  "data": {
    "couriers": [
      {
        "courier_id": 45,
        "name": "John Doe",
        "serviceable_locations": ["New York", "Brooklyn", "Queens"],
        "daily_capacity": 50,
        "current_assigned_count": 30,
        "available_capacity": 20,
        "is_active": true
      },
      {
        "courier_id": 46,
        "name": "Jane Smith",
        "serviceable_locations": ["Brooklyn", "Manhattan"],
        "daily_capacity": 40,
        "current_assigned_count": 15,
        "available_capacity": 25,
        "is_active": true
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

### 3. Bulk Assign Orders

Assigns multiple orders to couriers in a single operation based on location matching and capacity.

**Endpoint:**

```
POST /api/assignments/bulk
```

**Request Headers:**

```
Content-Type: application/json
```

**Request Body:**

| Field           | Type    | Required | Default  | Description                                          |
| --------------- | ------- | -------- | -------- | ---------------------------------------------------- |
| order_ids       | array   | Yes      | -        | Array of order IDs to assign                         |
| assignment_mode | string  | No       | "strict" | "strict" (all-or-nothing) or "partial" (best-effort) |
| batch_size      | integer | No       | 100      | Orders per batch (for performance tuning)            |

**Example Requests:**

```bash
# Strict mode - all orders must be assigned or none
curl -X POST "http://localhost/order-assignment-system/api/assignments/bulk.php" \
  -H "Content-Type: application/json" \
  -d '{
    "order_ids": [1, 2, 3, 4, 5],
    "assignment_mode": "strict",
    "batch_size": 100
  }'

# Partial mode - assign as many as possible
curl -X POST "http://localhost/order-assignment-system/api/assignments/bulk.php" \
  -H "Content-Type: application/json" \
  -d '{
    "order_ids": [10, 11, 12, 13, 14, 15],
    "assignment_mode": "partial"
  }'

# Large batch with custom batch size
curl -X POST "http://localhost/order-assignment-system/api/assignments/bulk.php" \
  -H "Content-Type: application/json" \
  -d '{
    "order_ids": [1, 2, 3, ..., 1000],
    "assignment_mode": "partial",
    "batch_size": 50
  }'
```

**Success Response (200 OK):**

```json
{
  "success": true,
  "data": {
    "batch_id": "batch_20260116_103045",
    "total_orders": 5,
    "assigned": 4,
    "failed": 1,
    "results": [
      {
        "order_id": 1,
        "courier_id": 45,
        "courier_name": "John Doe",
        "status": "assigned",
        "assignment_date": "2026-01-16 10:30:45"
      },
      {
        "order_id": 2,
        "courier_id": 45,
        "courier_name": "John Doe",
        "status": "assigned",
        "assignment_date": "2026-01-16 10:30:45"
      },
      {
        "order_id": 3,
        "courier_id": 46,
        "courier_name": "Jane Smith",
        "status": "assigned",
        "assignment_date": "2026-01-16 10:30:46"
      },
      {
        "order_id": 4,
        "courier_id": 47,
        "courier_name": "Bob Johnson",
        "status": "assigned",
        "assignment_date": "2026-01-16 10:30:46"
      },
      {
        "order_id": 5,
        "status": "failed",
        "error": "No available courier for location: Remote City"
      }
    ],
    "processing_time_ms": 1250
  }
}
```

**Error Response (400 Bad Request):**

```json
{
  "success": false,
  "error": {
    "code": "INVALID_REQUEST",
    "message": "order_ids array is required and cannot be empty",
    "details": {}
  }
}
```

**Error Response (409 Conflict) - Strict Mode Failure:**

```json
{
  "success": false,
  "error": {
    "code": "ASSIGNMENT_FAILED",
    "message": "Bulk assignment failed in strict mode. All assignments rolled back.",
    "details": {
      "batch_id": "batch_20260116_103045",
      "total_orders": 5,
      "failed_orders": [5],
      "failure_reasons": {
        "5": "No available courier for location"
      }
    }
  }
}
```

### 4. View Assignment Results

Retrieves assignment records with filtering and pagination.

**Endpoint:**

```
GET /api/assignments
```

**Query Parameters:**

| Parameter  | Type    | Required | Default | Description                      |
| ---------- | ------- | -------- | ------- | -------------------------------- |
| order_id   | integer | No       | -       | Filter by specific order         |
| courier_id | integer | No       | -       | Filter by specific courier       |
| start_date | string  | No       | -       | Start of date range (YYYY-MM-DD) |
| end_date   | string  | No       | -       | End of date range (YYYY-MM-DD)   |
| page       | integer | No       | 1       | Page number (starts at 1)        |
| limit      | integer | No       | 100     | Results per page (max: 1000)     |

**Example Requests:**

```bash
# Get all assignments
curl "http://localhost/order-assignment-system/api/assignments/index.php"

# Get assignments for specific order
curl "http://localhost/order-assignment-system/api/assignments/index.php?order_id=123"

# Get assignments for specific courier
curl "http://localhost/order-assignment-system/api/assignments/index.php?courier_id=45"

# Get assignments for date range
curl "http://localhost/order-assignment-system/api/assignments/index.php?start_date=2026-01-16&end_date=2026-01-17"

# Combine filters
curl "http://localhost/order-assignment-system/api/assignments/index.php?courier_id=45&start_date=2026-01-16&page=1&limit=50"
```

**Success Response (200 OK):**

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
        "order_value": 89.99,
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

**Error Response (400 Bad Request):**

```json
{
  "success": false,
  "error": {
    "code": "INVALID_DATE_FORMAT",
    "message": "Invalid date format. Use YYYY-MM-DD.",
    "details": {
      "parameter": "start_date",
      "value": "16-01-2026"
    }
  }
}
```

### HTTP Status Codes

| Status Code               | Description          | When Used                                                        |
| ------------------------- | -------------------- | ---------------------------------------------------------------- |
| 200 OK                    | Success              | Request completed successfully                                   |
| 400 Bad Request           | Invalid input        | Missing required fields, invalid data types, out-of-range values |
| 404 Not Found             | Resource not found   | Order ID or courier ID doesn't exist                             |
| 409 Conflict              | Business logic error | Duplicate assignment, capacity exceeded, strict mode failure     |
| 500 Internal Server Error | Server error         | Database connection failure, unexpected exception                |

### Rate Limiting

Currently, no rate limiting is implemented. For production use, consider implementing:

- Rate limiting per IP address
- API key authentication
- Request throttling for bulk operations

## Project Structure

```
order-assignment-system/
├── api/                    # REST API endpoints
├── src/                    # Business logic and data access layer
├── config/                 # Configuration files
│   └── database.php       # Database connection settings
├── tests/                  # Unit and property-based tests
├── sql/                    # Database scripts
│   ├── schema.sql         # Database schema creation
│   └── sample_data.sql    # Sample data for testing
└── README.md              # This file
```

## Testing

The system uses both unit tests and property-based tests:

- **Unit Tests**: Specific examples and edge cases
- **Property-Based Tests**: Universal properties across all inputs (minimum 100 iterations)

Run tests using PHPUnit:

```bash
vendor/bin/phpunit tests/
```

## Troubleshooting

### Database Connection Issues

**Problem:** "Connection refused" or "Can't connect to MySQL server"

**Solutions:**

1. **Verify MySQL is running:**

   - Open XAMPP Control Panel
   - Check if MySQL status shows "Running" (green)
   - If not, click "Start" button for MySQL
   - If it fails to start, check port 3306 is not in use by another application

2. **Check database credentials:**

   - Open `config/database.php`
   - Verify username is `root`
   - Verify password matches your MySQL root password (default is empty for XAMPP)
   - Verify database name is `order_assignment_system`

3. **Verify database exists:**

   ```sql
   -- Run in phpMyAdmin SQL tab
   SHOW DATABASES LIKE 'order_assignment_system';
   ```

   If no results, recreate the database (see Step 3 in Installation)

4. **Check MySQL port:**
   - Default port is 3306
   - If you changed it during XAMPP installation, update `config/database.php`
   - Check XAMPP Control Panel → MySQL → Config → my.ini for port number

**Problem:** "Access denied for user 'root'@'localhost'"

**Solutions:**

1. Reset MySQL root password in XAMPP:

   - Stop MySQL in XAMPP Control Panel
   - Click "Shell" button in XAMPP Control Panel
   - Run: `mysqladmin -u root password NEWPASSWORD`
   - Update `config/database.php` with new password
   - Restart MySQL

2. Or use phpMyAdmin to reset password:
   - Login to phpMyAdmin (if possible)
   - Go to User Accounts → root → Edit Privileges
   - Change password
   - Update `config/database.php`

### Permission Issues

**Problem:** "Permission denied" when accessing files

**Solutions:**

1. **Windows:**

   - Right-click project folder → Properties → Security
   - Ensure "Users" group has Read & Execute permissions
   - Run XAMPP Control Panel as Administrator

2. **macOS/Linux:**

   ```bash
   # Give Apache read permissions
   sudo chmod -R 755 /Applications/XAMPP/xamppfiles/htdocs/order-assignment-system

   # Or for Linux
   sudo chmod -R 755 /opt/lampp/htdocs/order-assignment-system
   ```

**Problem:** "Failed to write to log file"

**Solutions:**

1. Create logs directory if it doesn't exist:

   ```bash
   mkdir logs
   chmod 777 logs  # macOS/Linux
   ```

2. Ensure PHP has write permissions to the logs directory

### API Endpoint Issues

**Problem:** "404 Not Found" when accessing API endpoints

**Solutions:**

1. **Verify Apache is running:**

   - Check XAMPP Control Panel - Apache should be green
   - Test by visiting `http://localhost` - should show XAMPP welcome page

2. **Check project path:**

   - Ensure project is in htdocs directory
   - URL should be: `http://localhost/order-assignment-system/api/orders/unassigned.php`
   - Adjust path if you placed project in a different location

3. **Verify .htaccess is not blocking requests:**

   - Check if `.htaccess` file exists in api/ directory
   - Ensure it's not restricting access

4. **Check Apache error logs:**
   - Windows: `C:\xampp\apache\logs\error.log`
   - macOS: `/Applications/XAMPP/xamppfiles/logs/error_log`
   - Linux: `/opt/lampp/logs/error_log`

**Problem:** "500 Internal Server Error"

**Solutions:**

1. **Enable error reporting:**

   - Edit `php.ini` (XAMPP Control Panel → Apache → Config → php.ini)
   - Set: `display_errors = On`
   - Set: `error_reporting = E_ALL`
   - Restart Apache

2. **Check PHP error logs:**

   - Windows: `C:\xampp\php\logs\php_error_log`
   - macOS/Linux: `/Applications/XAMPP/xamppfiles/logs/php_error_log`

3. **Verify autoload.php exists:**

   ```bash
   # Should exist at:
   src/autoload.php
   ```

4. **Check file syntax:**
   ```bash
   # Test PHP syntax
   php -l api/orders/unassigned.php
   ```

### Performance Issues

**Problem:** Bulk assignment takes too long (>30 seconds)

**Solutions:**

1. **Verify indexes are created:**

   ```sql
   -- Run in phpMyAdmin SQL tab
   SHOW INDEX FROM orders;
   SHOW INDEX FROM couriers;
   SHOW INDEX FROM courier_locations;
   SHOW INDEX FROM assignments;
   ```

   If indexes are missing, re-run `sql/schema.sql`

2. **Analyze slow queries:**

   ```sql
   -- Enable slow query log
   SET GLOBAL slow_query_log = 'ON';
   SET GLOBAL long_query_time = 2;

   -- Check slow queries
   SHOW VARIABLES LIKE 'slow_query_log_file';
   ```

3. **Optimize batch size:**

   - Reduce `batch_size` parameter in bulk assignment request
   - Try values: 50, 100, 200 to find optimal size for your system

4. **Check MySQL configuration:**
   - Edit `my.ini` (XAMPP Control Panel → MySQL → Config)
   - Increase `innodb_buffer_pool_size` (default: 128M, try 256M or 512M)
   - Restart MySQL after changes

**Problem:** High memory usage

**Solutions:**

1. Reduce batch size in bulk operations
2. Increase PHP memory limit in `php.ini`:
   ```ini
   memory_limit = 256M
   ```
3. Restart Apache after changes

### Data Issues

**Problem:** "No available courier for location" errors

**Solutions:**

1. **Verify courier locations are set:**

   ```sql
   SELECT c.name, GROUP_CONCAT(cl.location) as locations
   FROM couriers c
   LEFT JOIN courier_locations cl ON c.courier_id = cl.courier_id
   GROUP BY c.courier_id;
   ```

2. **Check courier capacity:**

   ```sql
   SELECT courier_id, name, current_assigned_count, daily_capacity,
          (daily_capacity - current_assigned_count) as available
   FROM couriers
   WHERE is_active = TRUE;
   ```

3. **Verify order locations match courier service areas:**
   ```sql
   SELECT DISTINCT delivery_location FROM orders WHERE status = 'NEW';
   SELECT DISTINCT location FROM courier_locations;
   ```

**Problem:** Duplicate assignment errors

**Solutions:**

1. **Check for existing assignments:**

   ```sql
   SELECT order_id, COUNT(*) as count
   FROM assignments
   GROUP BY order_id
   HAVING count > 1;
   ```

   If duplicates exist, this indicates a data integrity issue

2. **Verify unique constraint exists:**

   ```sql
   SHOW INDEX FROM assignments WHERE Key_name = 'unique_order_assignment';
   ```

   If missing, re-run `sql/schema.sql`

3. **Reset order status:**
   ```sql
   -- For orders that should be unassigned
   UPDATE orders SET status = 'NEW' WHERE order_id IN (SELECT order_id FROM assignments);
   ```

### Testing Issues

**Problem:** Tests fail with database errors

**Solutions:**

1. Ensure test database exists or tests use the main database
2. Verify database connection in test configuration
3. Check that sample data is loaded

**Problem:** Property-based tests timeout

**Solutions:**

1. Reduce number of test iterations (default: 100)
2. Optimize test data generators
3. Increase PHP max_execution_time in `php.ini`:
   ```ini
   max_execution_time = 300
   ```

### Common Error Messages

| Error Message                                          | Cause                     | Solution                             |
| ------------------------------------------------------ | ------------------------- | ------------------------------------ |
| "Table 'order_assignment_system.orders' doesn't exist" | Schema not created        | Run `sql/schema.sql`                 |
| "SQLSTATE[HY000] [1045] Access denied"                 | Wrong credentials         | Check `config/database.php`          |
| "SQLSTATE[HY000] [2002] Connection refused"            | MySQL not running         | Start MySQL in XAMPP                 |
| "Call to undefined function PDO::\_\_construct()"      | PDO extension not enabled | Enable PDO in `php.ini`              |
| "Maximum execution time exceeded"                      | Query too slow            | Add indexes, reduce batch size       |
| "Duplicate entry for key 'unique_order_assignment'"    | Order already assigned    | Check order status before assignment |
| "Lock wait timeout exceeded"                           | Concurrent operations     | Retry with exponential backoff       |

### Getting Help

If you continue to experience issues:

1. **Check the logs:**

   - `assignment_logs` table in database
   - Apache error log
   - PHP error log

2. **Review the design document:**

   - `.kiro/specs/bulk-order-assignment/design.md`
   - Contains detailed architecture and design decisions

3. **Verify system requirements:**

   - PHP 7.4+
   - MySQL 8.0+
   - Required PHP extensions: PDO, PDO_MySQL

4. **Test with minimal data:**
   - Try assigning just 1-2 orders first
   - Gradually increase to identify bottlenecks

## Security Considerations

- All database queries use prepared statements to prevent SQL injection
- Input validation on all API endpoints
- Transaction management ensures data consistency
- Row-level locking prevents race conditions

## License

This project is for educational and demonstration purposes.

## Support

For issues or questions, please refer to the design document in `.kiro/specs/bulk-order-assignment/design.md`
