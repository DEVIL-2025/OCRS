-- Performance Optimization Indexes for Car Rental System
-- Run this after the main schema to improve query performance

USE car_rental_system;

-- Cars table indexes for better performance (with IF NOT EXISTS check)
CREATE INDEX IF NOT EXISTS idx_cars_status ON cars(status);
CREATE INDEX IF NOT EXISTS idx_cars_availability ON cars(availability_status);
CREATE INDEX IF NOT EXISTS idx_cars_category ON cars(category_id);
CREATE INDEX IF NOT EXISTS idx_cars_status_availability ON cars(status, availability_status);
CREATE INDEX IF NOT EXISTS idx_cars_created_at ON cars(created_at);
CREATE INDEX IF NOT EXISTS idx_cars_price ON cars(price_per_day);
CREATE INDEX IF NOT EXISTS idx_cars_fuel_type ON cars(fuel_type);
CREATE INDEX IF NOT EXISTS idx_cars_transmission ON cars(transmission);

-- Bookings table indexes
CREATE INDEX IF NOT EXISTS idx_bookings_car_id ON bookings(car_id);
CREATE INDEX IF NOT EXISTS idx_bookings_user_id ON bookings(user_id);
CREATE INDEX IF NOT EXISTS idx_bookings_status ON bookings(booking_status);
CREATE INDEX IF NOT EXISTS idx_bookings_payment_status ON bookings(payment_status);
CREATE INDEX IF NOT EXISTS idx_bookings_created_at ON bookings(created_at);
CREATE INDEX IF NOT EXISTS idx_bookings_car_payment ON bookings(car_id, payment_status);

-- Users table indexes
CREATE INDEX IF NOT EXISTS idx_users_status ON users(status);

-- Car categories table indexes
CREATE INDEX IF NOT EXISTS idx_categories_status ON car_categories(status);
CREATE INDEX IF NOT EXISTS idx_categories_name ON car_categories(name);

-- Composite indexes for common query patterns
CREATE INDEX IF NOT EXISTS idx_cars_active_available ON cars(status, availability_status, created_at);
CREATE INDEX IF NOT EXISTS idx_bookings_car_completed ON bookings(car_id, booking_status);
