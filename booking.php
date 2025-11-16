<?php
require_once 'config/config.php';

$page_title = 'Complete Booking';

// Check if user is logged in
if (!is_logged_in()) {
    $_SESSION['error_message'] = 'Please login to make a booking.';
    redirect('login.php');
}

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $car_id = (int)$_POST['car_id'];
    $pickup_date = sanitize_input($_POST['pickup_date']);
    $return_date = sanitize_input($_POST['return_date']);
    $pickup_time = sanitize_input($_POST['pickup_time']);
    $return_time = sanitize_input($_POST['return_time']);
    $pickup_location = sanitize_input($_POST['pickup_location']);
    $return_location = sanitize_input($_POST['return_location']);
    
    // Validation
    if (empty($car_id) || empty($pickup_date) || empty($return_date) || empty($pickup_time) || empty($return_time)) {
        $_SESSION['error_message'] = 'Please fill in all required fields.';
        redirect('car-detail.php?id=' . $car_id);
    }
    
    // Validate dates
    $pickup_datetime = new DateTime($pickup_date . ' ' . $pickup_time);
    $return_datetime = new DateTime($return_date . ' ' . $return_time);
    $now = new DateTime();
    
    if ($pickup_datetime <= $now) {
        $_SESSION['error_message'] = 'Pickup date must be in the future.';
        redirect('car-detail.php?id=' . $car_id);
    }
    
    if ($return_datetime <= $pickup_datetime) {
        $_SESSION['error_message'] = 'Return date must be after pickup date.';
        redirect('car-detail.php?id=' . $car_id);
    }
    
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Get car details
        $car_query = "SELECT * FROM cars WHERE id = ? AND status = 'active' AND availability_status = 'available'";
        $car_stmt = $db->prepare($car_query);
        $car_stmt->execute([$car_id]);
        $car = $car_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$car) {
            $_SESSION['error_message'] = 'Car is not available for booking.';
            redirect('cars.php');
        }
        
        // Check if car is available for selected dates
        $availability_query = "SELECT COUNT(*) as conflicts 
                               FROM bookings 
                               WHERE car_id = ? 
                               AND booking_status IN ('confirmed', 'active') 
                               AND (
                                   (pickup_date <= ? AND return_date >= ?) OR
                                   (pickup_date <= ? AND return_date >= ?) OR
                                   (pickup_date >= ? AND return_date <= ?)
                               )";
        $availability_stmt = $db->prepare($availability_query);
        $availability_stmt->execute([
            $car_id, 
            $pickup_date, $pickup_date,
            $return_date, $return_date,
            $pickup_date, $return_date
        ]);
        $conflicts = $availability_stmt->fetch(PDO::FETCH_ASSOC)['conflicts'];
        
        if ($conflicts > 0) {
            $_SESSION['error_message'] = 'Car is not available for the selected dates.';
            redirect('car-detail.php?id=' . $car_id);
        }
        
        // Calculate pricing
        $total_days = $pickup_datetime->diff($return_datetime)->days;
        if ($total_days == 0) $total_days = 1; // Minimum 1 day
        
        $price_per_day = $car['price_per_day'];
        $subtotal = $price_per_day * $total_days;
        $tax_rate = 18; // 18% GST
        $tax_amount = $subtotal * ($tax_rate / 100);
        $total_amount = $subtotal + $tax_amount;
        
        // Generate booking ID
        $booking_id = generate_booking_id();
        
        // Create booking
        $booking_query = "INSERT INTO bookings (
            booking_id, user_id, car_id, pickup_date, return_date, pickup_time, return_time,
            pickup_location, return_location, total_days, price_per_day, subtotal, tax_amount, total_amount,
            payment_method, payment_status, booking_status, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending', 'pending', NOW())";
        
        $booking_stmt = $db->prepare($booking_query);
        $booking_stmt->execute([
            $booking_id, $_SESSION['user_id'], $car_id, $pickup_date, $return_date,
            $pickup_time, $return_time, $pickup_location, $return_location,
            $total_days, $price_per_day, $subtotal, $tax_amount, $total_amount
        ]);
        
        $new_booking_id = $db->lastInsertId();
        
        $_SESSION['success_message'] = 'Booking created successfully! Please complete the payment.';
        redirect('checkout.php?booking_id=' . $new_booking_id);
        
    } catch(PDOException $exception) {
        $_SESSION['error_message'] = 'Booking failed. Please try again.';
        redirect('car-detail.php?id=' . $car_id);
    }
} else {
    // If accessed directly, redirect to cars page
    redirect('cars.php');
}
?>
