-- Sample Data for Car Rental System
USE car_rental_system;

-- Insert sample cars
INSERT INTO cars (title, description, category_id, brand, model, year, fuel_type, transmission, seats, price_per_day, mileage, features, main_image, availability_status, rating, total_bookings, views) VALUES 
('Toyota Camry 2023', 'Comfortable and reliable sedan perfect for business trips and family outings. Features advanced safety systems and excellent fuel economy.', 1, 'Toyota', 'Camry', 2023, 'petrol', 'automatic', 5, 2500.00, '15 km/l', '["Air Conditioning", "GPS Navigation", "Bluetooth", "Backup Camera", "Cruise Control"]', 'uploads/cars/camry.jpg', 'available', 4.5, 45, 234),

('Honda CR-V 2023', 'Spacious SUV with excellent ground clearance and cargo space. Perfect for family adventures and long road trips.', 3, 'Honda', 'CR-V', 2023, 'petrol', 'automatic', 7, 3500.00, '12 km/l', '["All-Wheel Drive", "Sunroof", "Leather Seats", "Apple CarPlay", "Lane Assist"]', 'uploads/cars/crv.jpg', 'available', 4.7, 67, 456),

('Maruti Swift 2023', 'Compact and fuel-efficient hatchback ideal for city driving. Easy to park and maneuver in traffic.', 2, 'Maruti', 'Swift', 2023, 'petrol', 'manual', 5, 1800.00, '18 km/l', '["Air Conditioning", "Power Steering", "Central Locking", "Music System"]', 'uploads/cars/swift.jpg', 'available', 4.2, 89, 567),

('BMW 3 Series 2023', 'Luxury sedan with premium features and exceptional performance. Perfect for special occasions and business meetings.', 4, 'BMW', '3 Series', 2023, 'petrol', 'automatic', 5, 5500.00, '10 km/l', '["Leather Interior", "Premium Sound", "Heated Seats", "Wireless Charging", "Adaptive Cruise"]', 'uploads/cars/bmw3.jpg', 'available', 4.8, 23, 345),

('Hyundai Creta 2023', 'Modern SUV with advanced technology and comfortable interiors. Great for both city and highway driving.', 3, 'Hyundai', 'Creta', 2023, 'diesel', 'automatic', 5, 3200.00, '16 km/l', '["Touchscreen Infotainment", "Automatic Climate Control", "Rear Parking Sensors", "Alloy Wheels"]', 'uploads/cars/creta.jpg', 'available', 4.4, 56, 432),

('Tata Nexon EV', 'Electric SUV with zero emissions and modern features. Environmentally friendly choice for conscious travelers.', 3, 'Tata', 'Nexon EV', 2023, 'electric', 'automatic', 5, 2800.00, '300 km range', '["Fast Charging", "Digital Cluster", "Connected Car Tech", "Regenerative Braking"]', 'uploads/cars/nexon-ev.jpg', 'available', 4.3, 34, 289),

('Mahindra Thar 2023', 'Rugged off-road SUV perfect for adventure trips and rough terrain. Built for thrill-seekers and outdoor enthusiasts.', 3, 'Mahindra', 'Thar', 2023, 'diesel', 'manual', 4, 4200.00, '14 km/l', '["4WD", "Convertible Top", "Off-Road Tires", "Rock Crawling Mode", "Waterproof Interior"]', 'uploads/cars/thar.jpg', 'available', 4.6, 78, 623),

('Audi A4 2023', 'Premium luxury sedan with cutting-edge technology and superior comfort. Ideal for executive travel and special events.', 4, 'Audi', 'A4', 2023, 'petrol', 'automatic', 5, 6200.00, '11 km/l', '["Virtual Cockpit", "Bang & Olufsen Audio", "Matrix LED Headlights", "Quattro AWD"]', 'uploads/cars/audi-a4.jpg', 'available', 4.9, 12, 198),

('Kia Seltos 2023', 'Stylish compact SUV with modern design and feature-rich interior. Perfect balance of style and functionality.', 3, 'Kia', 'Seltos', 2023, 'petrol', 'automatic', 5, 3000.00, '15 km/l', '["10.25 Touchscreen", "Ventilated Seats", "Ambient Lighting", "Wireless Phone Charger"]', 'uploads/cars/seltos.jpg', 'available', 4.3, 67, 445),

('Ford Mustang 2023', 'Iconic sports car with powerful engine and thrilling performance. Perfect for special occasions and weekend getaways.', 5, 'Ford', 'Mustang', 2023, 'petrol', 'automatic', 4, 8500.00, '8 km/l', '["V8 Engine", "Sport Suspension", "Premium Audio", "Performance Tires", "Launch Control"]', 'uploads/cars/mustang.jpg', 'available', 4.7, 15, 567);

-- Insert sample users
INSERT INTO users (name, email, password, phone, address, status, created_at) VALUES 
('John Doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+91 9876543210', '123 Main Street, Mumbai, Maharashtra', 'active', NOW()),
('Jane Smith', 'jane@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+91 9876543211', '456 Park Avenue, Delhi, Delhi', 'active', NOW()),
('Mike Johnson', 'mike@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+91 9876543212', '789 Oak Road, Bangalore, Karnataka', 'active', NOW()),
('Sarah Wilson', 'sarah@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+91 9876543213', '321 Pine Street, Chennai, Tamil Nadu', 'active', NOW()),
('David Brown', 'david@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+91 9876543214', '654 Elm Avenue, Pune, Maharashtra', 'active', NOW());

-- Insert sample bookings
INSERT INTO bookings (booking_id, user_id, car_id, pickup_date, return_date, pickup_time, return_time, pickup_location, return_location, total_days, price_per_day, subtotal, tax_amount, total_amount, payment_method, payment_status, booking_status, created_at) VALUES 
('BK20241101001', 1, 1, '2024-11-15', '2024-11-18', '10:00:00', '10:00:00', 'Airport', 'Airport', 3, 2500.00, 7500.00, 1350.00, 8850.00, 'razorpay', 'completed', 'completed', NOW()),
('BK20241102001', 2, 3, '2024-11-20', '2024-11-22', '09:00:00', '18:00:00', 'City Center', 'City Center', 2, 1800.00, 3600.00, 648.00, 4248.00, 'stripe', 'completed', 'active', NOW()),
('BK20241103001', 3, 2, '2024-11-25', '2024-11-30', '11:00:00', '11:00:00', 'Hotel', 'Hotel', 5, 3500.00, 17500.00, 3150.00, 20650.00, 'razorpay', 'completed', 'confirmed', NOW()),
('BK20241104001', 4, 4, '2024-12-01', '2024-12-03', '14:00:00', '14:00:00', 'Railway Station', 'Railway Station', 2, 5500.00, 11000.00, 1980.00, 12980.00, 'paypal', 'pending', 'pending', NOW()),
('BK20241105001', 5, 5, '2024-12-05', '2024-12-08', '08:00:00', '20:00:00', 'Airport', 'City Center', 3, 3200.00, 9600.00, 1728.00, 11328.00, 'razorpay', 'completed', 'confirmed', NOW());

-- Insert sample reviews
INSERT INTO reviews (booking_id, user_id, car_id, rating, review_text, status, created_at) VALUES 
(1, 1, 1, 5, 'Excellent car and service! The Toyota Camry was in perfect condition and very comfortable for our business trip. Highly recommended!', 'approved', NOW()),
(2, 2, 3, 4, 'Good experience overall. The Swift was fuel efficient and easy to drive in city traffic. Minor delay in pickup but otherwise satisfied.', 'approved', NOW()),
(3, 3, 2, 5, 'Amazing SUV for our family vacation! The Honda CR-V had plenty of space and was very comfortable for long drives. Will book again!', 'approved', NOW()),
(5, 5, 5, 4, 'Great car with modern features. The Hyundai Creta performed well on highways. Good value for money.', 'approved', NOW());

-- Insert sample coupons
INSERT INTO coupons (code, description, discount_type, discount_value, minimum_amount, maximum_discount, usage_limit, valid_from, valid_until, status) VALUES 
('WELCOME10', 'Welcome discount for new users', 'percentage', 10.00, 2000.00, 500.00, 100, '2024-11-01', '2024-12-31', 'active'),
('SAVE500', 'Flat ₹500 off on bookings above ₹5000', 'flat', 500.00, 5000.00, 500.00, 50, '2024-11-01', '2024-11-30', 'active'),
('WEEKEND20', 'Weekend special - 20% off', 'percentage', 20.00, 3000.00, 1000.00, 200, '2024-11-01', '2024-12-31', 'active'),
('LUXURY15', 'Luxury car discount', 'percentage', 15.00, 8000.00, 1500.00, 30, '2024-11-01', '2024-12-31', 'active'),
('FIRSTRIDE', 'First time user special offer', 'percentage', 25.00, 1500.00, 750.00, 500, '2024-11-01', '2025-01-31', 'active');

-- Insert sample support tickets
INSERT INTO support_tickets (ticket_id, user_id, name, email, subject, message, priority, status, created_at) VALUES 
('TK20241101001', 1, 'John Doe', 'john@example.com', 'Booking Confirmation Issue', 'I have not received the booking confirmation email for my recent reservation. Please help.', 'medium', 'resolved', NOW()),
('TK20241102001', 2, 'Jane Smith', 'jane@example.com', 'Payment Problem', 'My payment was deducted but booking status shows pending. Please check and resolve.', 'high', 'in_progress', NOW()),
('TK20241103001', NULL, 'Guest User', 'guest@example.com', 'Car Availability Query', 'Do you have luxury cars available for wedding events? What are the packages?', 'low', 'open', NOW()),
('TK20241104001', 3, 'Mike Johnson', 'mike@example.com', 'Damage Report', 'Minor scratch noticed on the car during pickup. Want to report to avoid future issues.', 'medium', 'resolved', NOW());

-- Update car ratings based on reviews
UPDATE cars SET rating = (
    SELECT AVG(rating) 
    FROM reviews 
    WHERE reviews.car_id = cars.id AND reviews.status = 'approved'
) WHERE id IN (SELECT DISTINCT car_id FROM reviews WHERE status = 'approved');

-- Update car booking counts
UPDATE cars SET total_bookings = (
    SELECT COUNT(*) 
    FROM bookings 
    WHERE bookings.car_id = cars.id AND bookings.booking_status IN ('completed', 'active', 'confirmed')
) WHERE id IN (SELECT DISTINCT car_id FROM bookings);

-- Insert additional site settings
INSERT INTO site_settings (setting_key, setting_value, setting_type, description) VALUES 
('maintenance_mode', '0', 'boolean', 'Enable maintenance mode'),
('allow_registration', '1', 'boolean', 'Allow new user registrations'),
('email_notifications', '1', 'boolean', 'Send email notifications'),
('sms_notifications', '0', 'boolean', 'Send SMS notifications'),
('google_analytics_id', '', 'text', 'Google Analytics tracking ID'),
('facebook_pixel_id', '', 'text', 'Facebook Pixel ID'),
('whatsapp_number', '+919876543210', 'text', 'WhatsApp support number'),
('support_hours', '9:00 AM - 6:00 PM (Mon-Sat)', 'text', 'Customer support hours'),
('min_booking_hours', '2', 'number', 'Minimum booking duration in hours'),
('max_booking_days', '30', 'number', 'Maximum booking duration in days'),
('security_deposit', '2000', 'number', 'Security deposit amount'),
('late_return_fee', '500', 'number', 'Late return fee per hour'),
('cancellation_fee', '10', 'number', 'Cancellation fee percentage'),
('fuel_policy', 'full_to_full', 'text', 'Fuel policy (full_to_full, same_to_same)'),
('age_requirement', '21', 'number', 'Minimum age requirement for rental'),
('license_validity', '1', 'number', 'Minimum license validity in years');

-- Insert payment gateway settings (with dummy data - replace with actual keys)
INSERT INTO payment_settings (gateway_name, api_key, api_secret, is_active, is_test_mode) VALUES 
('razorpay', 'rzp_test_dummy_key', 'dummy_secret_key', 1, 1),
('stripe', 'pk_test_dummy_key', 'sk_test_dummy_key', 1, 1),
('paypal', 'dummy_client_id', 'dummy_client_secret', 0, 1);

-- Create indexes for better performance
CREATE INDEX idx_cars_status ON cars(status, availability_status);
CREATE INDEX idx_cars_category ON cars(category_id);
CREATE INDEX idx_cars_price ON cars(price_per_day);
CREATE INDEX idx_bookings_user ON bookings(user_id);
CREATE INDEX idx_bookings_car ON bookings(car_id);
CREATE INDEX idx_bookings_dates ON bookings(pickup_date, return_date);
CREATE INDEX idx_bookings_status ON bookings(booking_status);
CREATE INDEX idx_reviews_car ON reviews(car_id, status);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_status ON users(status);
