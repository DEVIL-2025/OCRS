<?php
require_once 'config/config.php';

$page_title = 'Contact Us';
$meta_description = 'Get in touch with us for any queries, support, or feedback. We are here to help you with all your car rental needs.';

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize_input($_POST['name']);
    $email = sanitize_input($_POST['email']);
    $phone = sanitize_input($_POST['phone']);
    $subject = sanitize_input($_POST['subject']);
    $message = sanitize_input($_POST['message']);
    $priority = sanitize_input($_POST['priority']);
    
    // Validation
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error_message = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Generate ticket ID
            $ticket_id = 'TK' . date('Ymd') . rand(1000, 9999);
            
            // Get user ID if logged in
            $user_id = is_logged_in() ? $_SESSION['user_id'] : null;
            
            // Insert support ticket
            $query = "INSERT INTO support_tickets (ticket_id, user_id, name, email, subject, message, priority, status, created_at) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, 'open', NOW())";
            $stmt = $db->prepare($query);
            $stmt->execute([$ticket_id, $user_id, $name, $email, $subject, $message, $priority]);
            
            $success_message = "Thank you for contacting us! Your ticket ID is <strong>$ticket_id</strong>. We will get back to you soon.";
            
            // Clear form data
            $name = $email = $phone = $subject = $message = '';
            
        } catch(PDOException $exception) {
            $error_message = 'Failed to submit your message. Please try again.';
        }
    }
}

// Get contact information from settings
try {
    $database = new Database();
    $db = $database->getConnection();
    
    $settings_query = "SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('contact_email', 'contact_phone', 'address', 'support_hours', 'whatsapp_number')";
    $settings_stmt = $db->prepare($settings_query);
    $settings_stmt->execute();
    $settings_result = $settings_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $contact_settings = [];
    foreach ($settings_result as $setting) {
        $contact_settings[$setting['setting_key']] = $setting['setting_value'];
    }
    
} catch(PDOException $exception) {
    $contact_settings = [
        'contact_email' => 'contact@rentcarpro.com',
        'contact_phone' => '+91 9876543210',
        'address' => '123 Business Street, City, State 12345',
        'support_hours' => '9:00 AM - 6:00 PM (Mon-Sat)',
        'whatsapp_number' => '+919876543210'
    ];
}

include 'includes/header.php';
?>

<!-- Page Header -->
<section class="py-5 bg-primary text-white">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h1 class="display-5 fw-bold mb-3">Contact Us</h1>
                <p class="lead mb-0">
                    We're here to help! Get in touch with us for any questions, support, or feedback.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <i class="fas fa-headset fa-4x opacity-75"></i>
            </div>
        </div>
    </div>
</section>

<div class="container my-5">
    <div class="row">
        <!-- Contact Form -->
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h3 class="card-title mb-4">
                        <i class="fas fa-envelope me-2 text-primary"></i>Send us a Message
                    </h3>
                    
                    <!-- Success/Error Messages -->
                    <?php if ($success_message): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="needs-validation" novalidate>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-outline mb-3">
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo isset($name) ? htmlspecialchars($name) : (is_logged_in() ? $_SESSION['user_name'] : ''); ?>" 
                                           required>
                                    <label class="form-label" for="name">Full Name *</label>
                                    <div class="invalid-feedback">
                                        Please provide your name.
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-outline mb-3">
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo isset($email) ? htmlspecialchars($email) : (is_logged_in() ? $_SESSION['user_email'] : ''); ?>" 
                                           required>
                                    <label class="form-label" for="email">Email Address *</label>
                                    <div class="invalid-feedback">
                                        Please provide a valid email address.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-outline mb-3">
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>">
                                    <label class="form-label" for="phone">Phone Number</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label" for="priority">Priority</label>
                                    <select class="form-select" id="priority" name="priority">
                                        <option value="low">Low</option>
                                        <option value="medium" selected>Medium</option>
                                        <option value="high">High</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-outline mb-3">
                            <input type="text" class="form-control" id="subject" name="subject" 
                                   value="<?php echo isset($subject) ? htmlspecialchars($subject) : ''; ?>" 
                                   required>
                            <label class="form-label" for="subject">Subject *</label>
                            <div class="invalid-feedback">
                                Please provide a subject.
                            </div>
                        </div>
                        
                        <div class="form-outline mb-4">
                            <textarea class="form-control" id="message" name="message" rows="6" required><?php echo isset($message) ? htmlspecialchars($message) : ''; ?></textarea>
                            <label class="form-label" for="message">Message *</label>
                            <div class="invalid-feedback">
                                Please provide your message.
                            </div>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-paper-plane me-2"></i>Send Message
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Contact Information -->
        <div class="col-lg-4">
            <!-- Contact Details -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="fas fa-info-circle me-2 text-primary"></i>Contact Information
                    </h5>
                    
                    <div class="contact-item mb-3">
                        <div class="d-flex align-items-center">
                            <div class="contact-icon me-3">
                                <i class="fas fa-envelope text-primary"></i>
                            </div>
                            <div>
                                <strong>Email</strong><br>
                                <a href="mailto:<?php echo $contact_settings['contact_email']; ?>" class="text-decoration-none">
                                    <?php echo $contact_settings['contact_email']; ?>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="contact-item mb-3">
                        <div class="d-flex align-items-center">
                            <div class="contact-icon me-3">
                                <i class="fas fa-phone text-primary"></i>
                            </div>
                            <div>
                                <strong>Phone</strong><br>
                                <a href="tel:<?php echo $contact_settings['contact_phone']; ?>" class="text-decoration-none">
                                    <?php echo $contact_settings['contact_phone']; ?>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="contact-item mb-3">
                        <div class="d-flex align-items-center">
                            <div class="contact-icon me-3">
                                <i class="fab fa-whatsapp text-success"></i>
                            </div>
                            <div>
                                <strong>WhatsApp</strong><br>
                                <a href="https://wa.me/<?php echo str_replace(['+', ' ', '-'], '', $contact_settings['whatsapp_number']); ?>" 
                                   target="_blank" class="text-decoration-none">
                                    <?php echo $contact_settings['whatsapp_number']; ?>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="contact-item mb-3">
                        <div class="d-flex align-items-start">
                            <div class="contact-icon me-3">
                                <i class="fas fa-map-marker-alt text-primary"></i>
                            </div>
                            <div>
                                <strong>Address</strong><br>
                                <span class="text-muted"><?php echo nl2br($contact_settings['address']); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="contact-item">
                        <div class="d-flex align-items-center">
                            <div class="contact-icon me-3">
                                <i class="fas fa-clock text-primary"></i>
                            </div>
                            <div>
                                <strong>Support Hours</strong><br>
                                <span class="text-muted"><?php echo $contact_settings['support_hours']; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="fas fa-bolt me-2 text-primary"></i>Quick Actions
                    </h5>
                    
                    <div class="d-grid gap-2">
                        <a href="https://wa.me/<?php echo str_replace(['+', ' ', '-'], '', $contact_settings['whatsapp_number']); ?>?text=Hi, I need help with car rental" 
                           target="_blank" class="btn btn-success">
                            <i class="fab fa-whatsapp me-2"></i>Chat on WhatsApp
                        </a>
                        
                        <a href="tel:<?php echo $contact_settings['contact_phone']; ?>" class="btn btn-outline-primary">
                            <i class="fas fa-phone me-2"></i>Call Now
                        </a>
                        
                        <a href="faq.php" class="btn btn-outline-secondary">
                            <i class="fas fa-question-circle me-2"></i>View FAQ
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Emergency Contact -->
            <div class="card shadow-sm bg-danger text-white">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="fas fa-exclamation-triangle me-2"></i>Emergency Support
                    </h5>
                    <p class="card-text">
                        For urgent issues during your rental period, call our 24/7 emergency helpline.
                    </p>
                    <a href="tel:+919876543210" class="btn btn-light">
                        <i class="fas fa-phone me-2"></i>Emergency: +91 9876543210
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- FAQ Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto text-center mb-5">
                <h2 class="display-6 fw-bold">Frequently Asked Questions</h2>
                <p class="lead text-muted">Find quick answers to common questions</p>
            </div>
        </div>
        
        <div class="row">
            <div class="col-lg-10 mx-auto">
                <div class="accordion" id="faqAccordion">
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="faq1">
                            <button class="accordion-button" type="button" data-mdb-toggle="collapse" data-mdb-target="#collapse1">
                                How do I book a car?
                            </button>
                        </h2>
                        <div id="collapse1" class="accordion-collapse collapse show" data-mdb-parent="#faqAccordion">
                            <div class="accordion-body">
                                You can book a car by browsing our car listings, selecting your preferred vehicle, choosing your rental dates, and completing the payment process. It's that simple!
                            </div>
                        </div>
                    </div>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="faq2">
                            <button class="accordion-button collapsed" type="button" data-mdb-toggle="collapse" data-mdb-target="#collapse2">
                                What documents do I need?
                            </button>
                        </h2>
                        <div id="collapse2" class="accordion-collapse collapse" data-mdb-parent="#faqAccordion">
                            <div class="accordion-body">
                                You need a valid driving license, government ID proof (Aadhar/Passport), and a credit/debit card for security deposit.
                            </div>
                        </div>
                    </div>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="faq3">
                            <button class="accordion-button collapsed" type="button" data-mdb-toggle="collapse" data-mdb-target="#collapse3">
                                Can I cancel my booking?
                            </button>
                        </h2>
                        <div id="collapse3" class="accordion-collapse collapse" data-mdb-parent="#faqAccordion">
                            <div class="accordion-body">
                                Yes, you can cancel your booking up to 24 hours before the pickup time for a full refund. Cancellations within 24 hours may incur charges.
                            </div>
                        </div>
                    </div>
                    
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="faq4">
                            <button class="accordion-button collapsed" type="button" data-mdb-toggle="collapse" data-mdb-target="#collapse4">
                                Is fuel included in the rental?
                            </button>
                        </h2>
                        <div id="collapse4" class="accordion-collapse collapse" data-mdb-parent="#faqAccordion">
                            <div class="accordion-body">
                                No, fuel is not included. You will receive the car with a full tank and should return it with a full tank to avoid additional charges.
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <a href="faq.php" class="btn btn-primary">
                        <i class="fas fa-question-circle me-2"></i>View All FAQs
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Map Section (Optional) -->
<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto text-center mb-4">
                <h2 class="display-6 fw-bold">Find Us</h2>
                <p class="lead text-muted">Visit our office for in-person assistance</p>
            </div>
        </div>
        
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body p-0">
                        <!-- Placeholder for Google Maps -->
                        <div class="bg-light text-center py-5" style="min-height: 400px;">
                            <i class="fas fa-map-marked-alt fa-4x text-muted mb-3"></i>
                            <h5>Interactive Map</h5>
                            <p class="text-muted">Google Maps integration can be added here</p>
                            <a href="https://maps.google.com" target="_blank" class="btn btn-primary">
                                <i class="fas fa-external-link-alt me-2"></i>Open in Google Maps
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// Form validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();

// Character counter for message
document.getElementById('message').addEventListener('input', function() {
    const maxLength = 1000;
    const currentLength = this.value.length;
    const remaining = maxLength - currentLength;
    
    let counter = document.getElementById('message-counter');
    if (!counter) {
        counter = document.createElement('small');
        counter.id = 'message-counter';
        counter.className = 'text-muted';
        this.parentNode.appendChild(counter);
    }
    
    counter.textContent = `${currentLength}/${maxLength} characters`;
    
    if (remaining < 50) {
        counter.className = 'text-warning';
    } else if (remaining < 0) {
        counter.className = 'text-danger';
    } else {
        counter.className = 'text-muted';
    }
});
</script>

<?php include 'includes/footer.php'; ?>
