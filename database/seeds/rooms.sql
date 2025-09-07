-- ข้อมูลห้องพักเริ่มต้น
INSERT INTO rooms (room_number, building, room_type, daily_rate, monthly_rate) VALUES
('101', 'B', 'single', 400.00, 5000.00),
('102', 'B', 'double', 600.00, 5000.00),
('103', 'B', 'single', 400.00, 5000.00),
('104', 'B', 'double', 600.00, 5000.00),
('105', 'B', 'single', 400.00, 5000.00),
('106', 'B', 'double', 600.00, 5000.00),
('201', 'A', 'single', 500.00, 5000.00),
('202', 'A', 'double', 500.00, 5000.00),
('203', 'A', 'single', 500.00, 5000.00),
('204', 'A', 'double', 500.00, 5000.00),
('205', 'A', 'single', 500.00, 5000.00),
('206', 'A', 'double', 500.00, 5000.00)
ON DUPLICATE KEY UPDATE room_number=room_number;

