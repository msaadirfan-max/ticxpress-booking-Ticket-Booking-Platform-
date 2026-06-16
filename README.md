# TicXpress - Online Ticket Booking System

## Overview
TicXpress is a centralized platform designed to simplify ticket booking and event hosting for movies, concerts, and VIP shows. The system is built utilizing Node.js, PostgreSQL, and Bootstrap[cite: 1]. It features secure authentication, role-based access control, and real-time transaction processing.

## User Roles and Features

*   **Customers:** Users can create an account, browse available events, book tickets, and view their booking history.
*   **Event Hosts:** Hosts are provided with a dedicated dashboard to create new events, track total tickets sold, and monitor revenue.
*   **Administrators:** Admins utilize a dashboard to approve or reject pending events, oversee all platform transactions, and manage user accounts.

## System Workflow and Transaction Logic

*   **Real-Time Availability:** Seat availability is updated in real-time during the booking process to prevent double booking.
*   **Automated Cancellations:** Bookings are initially marked with a "Pending" status and are automatically canceled if the payment process is not completed within 10 minutes.
*   **Exception Handling:** The platform includes comprehensive exception handling for scenarios such as unavailable seats or failed payment confirmations.

## Database Architecture and Security

*   **Normalized Schema:** The PostgreSQL database is structured with distinct tables for users, admins, events, bookings, booked_seats, and event_seats.
*   **Data Integrity:** The relational coherence of the database is maintained through the strict use of primary keys, foreign keys, and ENUM constraints for specific fields like user roles and booking statuses.
*   **Cascading Actions:** The system utilizes ON DELETE CASCADE operations, ensuring that if a user or event is removed, all associated bookings and payments are also deleted automatically.
*   **Security Measures:** The platform implements backend-level data validation and protections against SQL injection to secure the system from unauthorized manipulation.