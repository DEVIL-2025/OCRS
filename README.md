# RentCar Pro - Online Car Rental System

A comprehensive car rental management system built with PHP, MySQL, and MDBootstrap. Features a modern responsive design with both user and admin interfaces.

## 🚀 Features

### User Features
- **Authentication System**: Secure login/signup with password hashing
- **Responsive Design**: Mobile-first design with dark/light theme support
- **Car Browsing**: Advanced search and filtering options
- **Booking System**: Complete booking workflow with payment integration
- **User Dashboard**: Manage bookings, profile, and download invoices
- **Support System**: Contact forms, FAQ, and ticket system

### Admin Features
- **Car Management**: Add, edit, delete cars with image uploads
- **Booking Management**: View and manage all bookings
- **User Management**: Manage registered users
- **Payment Settings**: Configure multiple payment gateways
- **Reports & Analytics**: Comprehensive reporting dashboard
- **Coupon System**: Create and manage discount codes

## 🛠️ Tech Stack

- **Frontend**: PHP, MDBootstrap 6, HTML5, CSS3, JavaScript
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Server**: Apache (XAMPP recommended)
- **Icons**: Font Awesome 6
- **Fonts**: Google Fonts (Inter)

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache Web Server
- XAMPP/WAMP/LAMP (recommended)
- Modern web browser

## 🚀 Installation

### 1. Download and Setup
1. Clone or download the project to your XAMPP htdocs folder:
   ```
   c:\xampp\htdocs\CAR RENTAL\
   ```

### 2. Database Setup
1. Start XAMPP and ensure Apache and MySQL are running
2. Open phpMyAdmin (http://localhost/phpmyadmin)
3. Import the database schema:
   - Go to the SQL tab
   - Copy and paste the contents of `database/schema.sql`
   - Click "Go" to execute

### 3. Configuration
1. Update database credentials in `config/config.php` if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'car_rental_system');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

2. Configure site URL in `config/config.php`:
   ```php
   define('SITE_URL', 'http://localhost/CAR%20RENTAL/');
   ```

### 4. File Permissions
1. Create upload directories:
   ```
   mkdir uploads
   mkdir uploads/cars
   mkdir uploads/users
   ```

2. Set proper permissions (Linux/Mac):
   ```bash
   chmod 755 uploads/
   chmod 755 uploads/cars/
   chmod 755 uploads/users/
   ```

### 5. Access the Application
- **User Interface**: http://localhost/CAR%20RENTAL/
- **Admin Panel**: http://localhost/CAR%20RENTAL/admin/
- **Default Admin**: admin@rentcarpro.com / password (change after first login)

## 📱 Mobile Support

The system includes:
- **Responsive Design**: Adapts to all screen sizes
- **Mobile Navigation**: Bottom navigation bar for mobile devices
- **Touch-Friendly**: Large buttons and touch targets
- **Native App Feel**: Material Design inspired UI

## 🎨 Customization

### Theme Colors
Update CSS variables in `assets/css/style.css`:
```css
:root {
    --primary-color: #1266f1;
    --secondary-color: #6c757d;
    /* Add your custom colors */
}
```

### Site Branding
Update in `config/config.php`:
```php
define('SITE_NAME', 'Your Car Rental');
define('ADMIN_EMAIL', 'your-email@domain.com');
```

## 💳 Payment Gateway Setup

### Razorpay
1. Get API keys from Razorpay Dashboard
2. Update in `config/config.php`:
   ```php
   define('RAZORPAY_KEY_ID', 'your_key_id');
   define('RAZORPAY_KEY_SECRET', 'your_key_secret');
   ```

### Stripe
1. Get API keys from Stripe Dashboard
2. Update in `config/config.php`:
   ```php
   define('STRIPE_PUBLISHABLE_KEY', 'your_publishable_key');
   define('STRIPE_SECRET_KEY', 'your_secret_key');
   ```

## 📧 Email Configuration

Update SMTP settings in `config/config.php`:
```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
```

## 🔒 Security Features

- Password hashing with PHP's `password_hash()`
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- CSRF protection for forms
- Session security with proper configuration
- File upload validation and restrictions

## 📊 Database Structure

### Main Tables
- `users` - User accounts and profiles
- `admin_users` - Admin accounts with roles
- `cars` - Vehicle information and specifications
- `car_categories` - Vehicle categories
- `bookings` - Rental bookings and transactions
- `coupons` - Discount codes and promotions
- `reviews` - Customer reviews and ratings
- `support_tickets` - Customer support system
- `site_settings` - System configuration

## 🚀 Deployment

### Production Deployment
1. Upload files to your web server
2. Import database schema
3. Update configuration for production:
   - Set proper database credentials
   - Update SITE_URL
   - Configure SSL certificates
   - Set up email server
   - Configure payment gateways

### Security Checklist
- [ ] Change default admin password
- [ ] Update database credentials
- [ ] Enable SSL/HTTPS
- [ ] Set proper file permissions
- [ ] Configure firewall rules
- [ ] Set up regular backups
- [ ] Enable error logging

## 🐛 Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check MySQL service is running
   - Verify database credentials
   - Ensure database exists

2. **File Upload Issues**
   - Check upload directory permissions
   - Verify PHP upload settings
   - Check file size limits

3. **Session Issues**
   - Ensure session directory is writable
   - Check PHP session configuration
   - Clear browser cookies

## 📞 Support

For support and questions:
- Email: support@rentcarpro.com
- Documentation: Check code comments
- Issues: Create detailed bug reports

## 📄 License

This project is licensed under the MIT License. See LICENSE file for details.

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📝 Changelog

### Version 1.0.0
- Initial release
- User authentication system
- Car browsing and booking
- Admin panel
- Payment integration
- Mobile responsive design
- Dark/light theme support

---

**RentCar Pro** - Premium Car Rental Management System
Built with ❤️ using PHP, MySQL, and MDBootstrap
