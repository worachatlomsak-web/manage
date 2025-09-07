-- สร้างตาราง monthly_bookings (การจองรายเดือน)
CREATE TABLE IF NOT EXISTS monthly_bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    room_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE,
    monthly_rate DECIMAL(10,2) NOT NULL DEFAULT 5000.00,
    deposit_amount DECIMAL(10,2) NOT NULL DEFAULT 2000.00,
    electricity_start_reading INT DEFAULT 0,
    electricity_end_reading INT DEFAULT 0,
    electricity_rate DECIMAL(5,2) DEFAULT 7.00,
    water_rate DECIMAL(10,2) DEFAULT 200.00,
    payment_method ENUM('cash', 'transfer') NOT NULL,
    payment_status ENUM('deposit', 'paid', 'pending') NOT NULL,
    status ENUM('active', 'ended', 'cancelled') DEFAULT 'active',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

