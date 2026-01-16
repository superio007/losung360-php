<?php

/**
 * Database Configuration
 * 
 * This file contains database connection settings for the Bulk Order Assignment System.
 * Modify these settings according to your XAMPP MySQL configuration.
 */

return [
    'host' => 'localhost',
    'port' => '3306',
    'database' => 'order_assignment_system',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
];
