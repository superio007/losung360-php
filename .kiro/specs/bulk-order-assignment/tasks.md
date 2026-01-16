# Implementation Plan: Bulk Order Assignment System

## Overview

This implementation plan breaks down the Bulk Order Assignment System into discrete, manageable tasks. The system will be built incrementally, starting with database setup, then core business logic, API endpoints, and finally testing and optimization. Each task builds on previous work to ensure a working system at each checkpoint.

## Tasks

- [x] 1. Set up project structure and database schema

  - Create project directory structure (api/, src/, config/, tests/, sql/)
  - Create database connection configuration file
  - Write SQL scripts for all tables (orders, couriers, courier_locations, assignments, assignment_logs)
  - Execute SQL scripts to create database schema with indexes
  - Create sample data insertion script for testing
  - _Requirements: 1.1, 2.1, 3.1, 15.4, 16.1, 16.2, 16.3_

- [x] 2. Implement database access layer

  - [x] 2.1 Create Database connection class with PDO

    - Implement singleton pattern for connection management
    - Add error handling for connection failures
    - Support for transactions (begin, commit, rollback)
    - _Requirements: 6.4, 13.4_

  - [x] 2.2 Create Order repository class

    - Implement methods: create, getById, getUnassigned, updateStatus
    - Use prepared statements for all queries
    - Add pagination support for getUnassigned
    - _Requirements: 1.2, 1.3, 4.2, 4.3, 4.4_

  - [x] 2.3 Create Courier repository class

    - Implement methods: getById, getAvailable, getByLocation, updateAssignedCount
    - Support location filtering and pagination
    - Add row locking (FOR UPDATE) for capacity updates
    - _Requirements: 2.3, 2.4, 5.2, 5.3, 8.1, 8.3_

  - [x] 2.4 Create Assignment repository class

    - Implement methods: create, getByOrderId, getByDateRange, checkDuplicate
    - Enforce unique constraint on order_id
    - Support pagination for queries
    - _Requirements: 3.2, 3.4, 7.2, 7.3, 13.1, 13.2_

  - [x] 2.5 Create AssignmentLog repository class

    - Implement methods: logOperation, logFailure, logRetry, getMetrics
    - Support batch logging for bulk operations
    - _Requirements: 14.5, 15.1, 15.2, 15.3_

  - [ ]\* 2.6 Write property test for database repositories
    - **Property 1: New orders have NEW status**
    - **Property 2: Assignment updates courier count**
    - **Property 3: Capacity constraint invariant**
    - **Property 4: Assignment timestamp is set**
    - **Property 5: No duplicate assignments**
    - **Validates: Requirements 1.2, 2.3, 2.4, 3.2, 3.4**

- [x] 3. Implement core business logic classes

  - [x] 3.1 Create Order, Courier, Assignment, AssignmentResult model classes

    - Define properties matching database schema
    - Add helper methods (e.g., Courier::hasCapacity(), Courier::getAvailableCapacity())
    - Implement JSON serialization for API responses
    - _Requirements: 4.5, 5.5, 6.7, 7.6_

  - [x] 3.2 Create ValidationService class

    - Implement input validation for all API parameters
    - Validate required fields, data types, and ranges
    - Return structured validation error messages
    - _Requirements: 17.1, 17.2, 17.3, 17.4, 17.5_

  - [ ]\* 3.3 Write property tests for validation

    - **Property 39: Required field validation**
    - **Property 40: Data type validation**
    - **Property 41: Pagination bounds validation**
    - **Property 42: Order ID list validation**
    - **Property 43: Validation error response format**
    - **Validates: Requirements 17.1, 17.2, 17.3, 17.4, 17.5**

  - [x] 3.4 Create AssignmentService class - core assignment logic

    - Implement assignOrder method (single order assignment)
    - Match order location with courier serviceable locations
    - Select courier with most available capacity
    - Handle unavailable courier scenarios
    - _Requirements: 6.3, 9.1, 9.2, 9.4, 11.1_

  - [ ]\* 3.5 Write property tests for assignment logic

    - **Property 13: Location matching**
    - **Property 17: Capacity-based courier selection**
    - **Property 18: Unavailable location handling**
    - **Validates: Requirements 6.3, 9.1, 9.2, 9.4, 11.1**

  - [x] 3.6 Implement bulk assignment with transaction support

    - Add bulkAssign method with strict and partial modes
    - Implement batch processing (100 orders per batch)
    - Use database transactions with row locking
    - Handle rollback on failure (strict mode)
    - _Requirements: 6.4, 6.6, 9.3, 10.1, 10.2_

  - [ ]\* 3.7 Write property tests for bulk assignment

    - **Property 14: Strict mode atomicity**
    - **Property 15: Assignment state consistency**
    - **Property 19: Partial mode independence**
    - **Property 49: No double assignment under concurrency**
    - **Validates: Requirements 6.4, 6.5, 6.6, 10.1, 10.2, 8.1**

  - [x] 3.8 Implement retry logic with exponential backoff

    - Create RetryService class
    - Distinguish retryable vs non-retryable errors
    - Implement exponential backoff (1s, 2s, 4s)
    - Limit retries to 3 attempts
    - _Requirements: 8.4, 14.1, 14.2, 14.3, 14.4_

  - [ ]\* 3.9 Write property tests for retry logic

    - **Property 28: Retry attempt limit**
    - **Property 29: Exponential backoff**
    - **Property 30: Error type classification**
    - **Property 31: Permanent failure after max retries**
    - **Property 50: Lock retry with backoff**
    - **Validates: Requirements 8.4, 14.1, 14.2, 14.3, 14.4**

  - [x] 3.10 Implement logging and monitoring

    - Add logging to all assignment operations
    - Log bulk operation start/end with summary
    - Log individual failures with details
    - Log retry attempts with attempt numbers
    - _Requirements: 10.5, 11.2, 12.5, 13.5, 14.5, 15.1, 15.2_

  - [ ]\* 3.11 Write property tests for logging
    - **Property 21: Failure logging**
    - **Property 22: Unavailability logging**
    - **Property 32: Retry logging**
    - **Property 33: Bulk operation logging**
    - **Property 34: Individual failure logging**
    - **Validates: Requirements 10.5, 11.2, 14.5, 15.1, 15.2**

- [x] 4. Checkpoint - Test core business logic

  - Run all property tests for business logic
  - Verify assignment algorithm works correctly
  - Test retry logic with simulated failures
  - Ensure all tests pass, ask the user if questions arise

- [x] 5. Implement REST API endpoints

  - [x] 5.1 Create base API response handler

    - Implement standardized JSON response format
    - Add success/error response helpers
    - Include HTTP status code handling
    - Add CORS headers if needed
    - _Requirements: 18.1, 18.2, 18.3, 18.4_

  - [ ]\* 5.2 Write property tests for response format

    - **Property 44: JSON response format**
    - **Property 45: Success field presence**
    - **Property 46: Success response format**
    - **Property 47: Error response format**
    - **Validates: Requirements 18.1, 18.2, 18.3, 18.4**

  - [x] 5.3 Implement GET /api/orders/unassigned endpoint

    - Accept location, page, limit query parameters
    - Validate pagination parameters
    - Call OrderRepository::getUnassigned with filters
    - Return paginated results with metadata
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5_

  - [ ]\* 5.4 Write property tests for unassigned orders API

    - **Property 7: Unassigned orders filter**
    - **Property 8: Pagination correctness**
    - **Property 9: Response contains required fields**
    - **Validates: Requirements 4.2, 4.4, 4.5**

  - [x] 5.5 Implement GET /api/couriers/available endpoint

    - Accept location, page, limit query parameters
    - Validate pagination parameters
    - Call CourierRepository::getAvailable with filters
    - Return paginated results with capacity information
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5_

  - [ ]\* 5.6 Write property tests for available couriers API

    - **Property 10: Available couriers filter**
    - **Property 11: Location filter correctness**
    - **Property 12: Courier response contains capacity info**
    - **Validates: Requirements 5.2, 5.3, 5.5**

  - [x] 5.7 Implement POST /api/assignments/bulk endpoint

    - Accept order_ids, assignment_mode, batch_size in request body
    - Validate request parameters
    - Generate unique batch_id
    - Call AssignmentService::bulkAssign
    - Return detailed results with success/failure counts
    - _Requirements: 6.1, 6.2, 6.7, 10.4_

  - [ ]\* 5.8 Write property tests for bulk assignment API

    - **Property 16: Assignment response completeness**
    - **Property 20: Result tracking accuracy**
    - **Property 23: Unavailable orders in response**
    - **Validates: Requirements 6.7, 10.3, 10.4, 11.3**

  - [x] 5.9 Implement GET /api/assignments endpoint

    - Accept order_id, courier_id, start_date, end_date, page, limit query parameters
    - Validate date range and pagination parameters
    - Call AssignmentRepository with filters
    - Return paginated results with order and courier details
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5, 7.6_

  - [ ]\* 5.10 Write property tests for assignment results API
    - **Property 36: Assignment results completeness**
    - **Property 37: Date range filter correctness**
    - **Property 38: Assignment results JSON format**
    - **Property 48: Pagination metadata presence**
    - **Validates: Requirements 7.2, 7.3, 7.6, 18.5**

- [x] 6. Implement error handling and edge cases

  - [x] 6.1 Add comprehensive error handling to all API endpoints

    - Catch and handle validation errors (400)
    - Catch and handle not found errors (404)
    - Catch and handle business logic errors (409)
    - Catch and handle system errors (500)
    - Return consistent error response format
    - _Requirements: 17.5, 18.4_

  - [x] 6.2 Implement edge case handling

    - Handle empty order lists in bulk assignment
    - Handle no available couriers scenario
    - Handle partial assignment results
    - Handle courier capacity updates during assignment
    - Handle duplicate assignment prevention
    - _Requirements: 9.4, 11.1, 11.3, 11.4, 12.3, 13.2, 13.3_

  - [ ]\* 6.3 Write property tests for edge cases
    - **Property 6: Assigned orders are skipped**
    - **Property 24: Unassigned orders are reassignable**
    - **Property 25: Courier exhaustion fallback**
    - **Property 27: Duplicate detection logging**
    - **Validates: Requirements 11.4, 12.3, 13.3, 13.5**

- [x] 7. Checkpoint - Test API endpoints

  - Test all 4 API endpoints with various inputs
  - Verify error handling works correctly
  - Test pagination across all endpoints
  - Ensure all tests pass, ask the user if questions arise

- [x] 8. Create SQL setup and sample data scripts

  - [x] 8.1 Create schema.sql with all table definitions

    - Include all CREATE TABLE statements
    - Include all indexes and constraints
    - Add comments explaining design decisions
    - _Requirements: 1.1, 2.1, 3.1, 16.1, 16.2, 16.3_

  - [x] 8.2 Create sample_data.sql with test data

    - Insert 100 sample orders with various statuses and locations
    - Insert 20 sample couriers with different capacities and service areas
    - Insert sample courier_locations mappings
    - Insert some sample assignments
    - _Requirements: 1.1, 2.1_

  - [x] 8.3 Create README.md with setup instructions
    - Document XAMPP setup requirements
    - Provide step-by-step database setup instructions
    - Document how to run SQL scripts
    - Include API endpoint documentation with examples
    - Add troubleshooting section

- [x] 9. Implement metrics and monitoring

  - [x] 9.1 Create MetricsService class

    - Calculate assignment success rate
    - Calculate average processing time
    - Group failures by error type
    - Calculate courier utilization rate
    - Calculate unassigned orders by location
    - _Requirements: 11.5, 15.3_

  - [ ]\* 9.2 Write property tests for metrics

    - **Property 35: Metrics calculation accuracy**
    - **Property 25: Unassigned order metrics by location**
    - **Validates: Requirements 11.5, 15.3**

  - [x] 9.3 Add GET /api/metrics endpoint (optional)
    - Return assignment success rate
    - Return average processing time
    - Return failure breakdown by type
    - Return courier utilization statistics
    - Return unassigned orders by location

- [x] 10. Performance optimization and testing

  - [x] 10.1 Optimize database queries

    - Review and optimize slow queries using EXPLAIN
    - Ensure all indexes are being used
    - Add covering indexes where beneficial
    - Test query performance with large datasets
    - _Requirements: 16.4, 16.5_

  - [x] 10.2 Implement batch processing optimization

    - Tune batch size for optimal performance
    - Implement prepared statement reuse
    - Optimize transaction commit frequency
    - _Requirements: 9.3, 16.5_

  - [ ]\* 10.3 Write performance tests
    - Test bulk assignment with 1,000 orders
    - Test bulk assignment with 10,000 orders
    - Verify completion within 30 seconds
    - Measure and log processing times
    - _Requirements: 9.5_

- [x] 11. Final integration and documentation

  - [x] 11.1 Create API documentation

    - Document all 4 API endpoints with examples
    - Include request/response samples
    - Document error codes and messages
    - Add usage examples with curl commands

  - [x] 11.2 Create deployment guide

    - Document XAMPP configuration
    - Document PHP configuration requirements
    - Document MySQL configuration
    - Include security considerations

  - [ ]\* 11.3 Write integration tests
    - Test complete order assignment workflow
    - Test concurrent bulk assignments
    - Test error recovery scenarios
    - Test retry logic with real database

- [x] 12. Final checkpoint - Complete system validation
  - Run all unit tests and property tests
  - Test all API endpoints manually
  - Verify performance with large datasets
  - Review code for security issues
  - Ensure all tests pass, ask the user if questions arise

## Notes

- Tasks marked with `*` are optional and can be skipped for faster MVP
- Each task references specific requirements for traceability
- Checkpoints ensure incremental validation at key milestones
- Property tests validate universal correctness properties (minimum 100 iterations each)
- Unit tests validate specific examples and edge cases
- All database operations use prepared statements to prevent SQL injection
- Transaction management ensures data consistency across operations
