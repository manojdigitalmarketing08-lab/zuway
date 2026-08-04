-- Run this once in Hostinger's phpMyAdmin (or via CLI) against the
-- database referenced in config.php, before the site accepts bookings.

CREATE TABLE IF NOT EXISTS bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pickup VARCHAR(120) NOT NULL,
    drop_location VARCHAR(120) NOT NULL,
    travel_date DATE NOT NULL,
    travel_time TIME NOT NULL,
    trip_type VARCHAR(60) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    whatsapp_sent TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    INDEX (phone),
    INDEX (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
