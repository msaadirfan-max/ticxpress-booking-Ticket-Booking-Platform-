<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "ticxpress";

// Connecting with Database
$connection = new mysqli($servername, $username, $password);

// Checking connection
if ($connection->connect_error) {
    die("Connection Error: " . $connection->connect_error);
}

// Creating database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if (!$connection->query($sql)) {
    die("Error creating database: " . $connection->error);
}

// Selecting the database
$connection->select_db($dbname);

// Creating users table if not exists
$sql = "CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone_number VARCHAR(20), 
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer', 'event_host') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);";
if (!$connection->query($sql)) {
    die("Error creating users table: " . $connection->error);
}

// Creating admins table if not exists
$sql = "CREATE TABLE IF NOT EXISTS admins (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone_number VARCHAR(20), 
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);";
if (!$connection->query($sql)) {
    die("Error creating admins table: " . $connection->error);
}


// Creating events table if not exists
$sql = "CREATE TABLE IF NOT EXISTS events (
    event_id INT AUTO_INCREMENT PRIMARY KEY,
    event_name VARCHAR(150) NOT NULL,
    description TEXT,
    category ENUM('movie', 'concert', 'vip_show') NOT NULL,
    location VARCHAR(255),
    event_date DATETIME NOT NULL,
    total_seats INT DEFAULT 0,
    price DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    event_host_id INT,
    FOREIGN KEY (event_host_id) REFERENCES users(user_id) ON DELETE CASCADE
);";
if (!$connection->query($sql)) {
    die("Error creating table: " . $connection->error);
}

// Creating bookings table if not exists
$sql = "CREATE TABLE IF NOT EXISTS bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    user_id INT NOT NULL,
    booking_date DATETIME NOT NULL,
    ticket_count INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
    payment_method VARCHAR(50),
    payment_date DATETIME,
    FOREIGN KEY (event_id) REFERENCES events(event_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);";
if (!$connection->query($sql)) {
    die("Error creating table: " . $connection->error);
}

// Creating payments table if not exists
$sql = "CREATE TABLE IF NOT EXISTS payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    amount DECIMAL(10,2),
    method VARCHAR(20),
    txn_id VARCHAR(50),
    status VARCHAR(20),
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
);";
if (!$connection->query($sql)) {
    die("Error creating payment  table: " . $connection->error);
}

// Creating Seats table if not exists
$sql = "CREATE TABLE IF NOT EXISTS booked_seats (
    seat_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    event_id INT NOT NULL,
    seat_number VARCHAR(10) NOT NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id),
    FOREIGN KEY (event_id) REFERENCES events(event_id),
    UNIQUE KEY (event_id, seat_number)
);";
if (!$connection->query($sql)) {
    die("Error creating seats table: " . $connection->error);
}

// Creating Seats table if not exists
$sql = "CREATE TABLE IF NOT EXISTS event_seats (
    seat_id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    seat_number VARCHAR(10) NOT NULL,
    is_booked BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (event_id) REFERENCES events(event_id),
    UNIQUE KEY (event_id, seat_number)
);";
if (!$connection->query($sql)) {
    die("Error creating seats table: " . $connection->error);
}


?>