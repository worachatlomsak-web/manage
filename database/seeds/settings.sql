-- การตั้งค่าเริ่มต้น
INSERT INTO settings (setting_key, setting_value, setting_type, description) VALUES
('hotel_name', 'โรงแรมตัวอย่าง', 'string', 'ชื่อโรงแรม'),
('hotel_address', '123 ถนนตัวอย่าง กรุงเทพฯ 10100', 'string', 'ที่อยู่โรงแรม'),
('hotel_phone', '02-123-4567', 'string', 'เบอร์โทรศัพท์โรงแรม'),
('hotel_email', 'info@hotel.com', 'string', 'อีเมลโรงแรม'),
('electricity_rate', '7.00', 'number', 'ค่าไฟต่อหน่วย (บาท)'),
('water_rate', '200.00', 'number', 'ค่าน้ำเหมาจ่าย (บาท)'),
('monthly_deposit', '2000.00', 'number', 'ค่ามัดจำห้องพักรายเดือน (บาท)'),
('invoice_prefix', 'INV', 'string', 'คำนำหน้าเลขที่ใบเสร็จ'),
('invoice_counter', '1', 'number', 'ตัวนับเลขที่ใบเสร็จ'),
('tax_rate', '7.00', 'number', 'อัตราภาษี (%)'),
('currency', 'THB', 'string', 'สกุลเงิน'),
('timezone', 'Asia/Bangkok', 'string', 'เขตเวลา'),
('date_format', 'd/m/Y', 'string', 'รูปแบบวันที่'),
('time_format', 'H:i', 'string', 'รูปแบบเวลา')
ON DUPLICATE KEY UPDATE setting_key=setting_key;

