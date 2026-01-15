# ShopEasy E-Commerce Platform - Deployment Guide

## Overview

ShopEasy is a vulnerable e-commerce platform built with PHP, MyS### Responsive Design

The application is fully responsive and works on:

- **Desktop**: 1200px and above
- **Laptop**: 992px - 1199px
- **Tablet**: 768px - 991px
- **Mobile**: Below 768px

All admin pages include collapsible sidebars for mobile devices.

#### Hamburger Menu Features

- **Mobile Navigation**: Hamburger menu appears on screens < 768px
- **Smooth Animations**: CSS transitions for opening/closing menu
- **Auto-close**: Menu closes when clicking navigation links or outside area
- **Accessibility**: Proper ARIA labels and keyboard navigation
- **Touch-friendly**: Optimized for mobile touch interactions

#### Responsive Breakpoints

- **Mobile First**: Design starts from mobile (320px) and scales up
- **Tablet**: 768px - Enhanced layout for tablets
- **Desktop**: 992px - Full desktop experience
- **Large Desktop**: 1200px - Optimized for large screensodern frontend technologies. This guide provides instructions for deploying the application.

## Folder Structure

```
vulnerable-shop/
├── admin/                    # Admin panel files
│   ├── admin_categories.php  # Category management
│   ├── admin_logs.php        # Activity logs
│   ├── admin_orders.php      # Order management
│   ├── admin_products.php    # Product management
│   ├── admin_users.php       # User management
│   ├── handle_*.php          # AJAX handlers
│   ├── logout.php           # Admin logout
│   ├── order_detail.php     # Order details view
│   ├── product_detail.php   # Product details view
│   └── professional.php     # Main admin dashboard
├── assets/                   # Static assets
│   ├── css/
│   │   └── style.css        # Main stylesheet
│   ├── images/              # Static images
│   └── js/
│       └── script.js        # Main JavaScript
├── database/                 # Database files
│   ├── database.sql         # Basic database schema
│   └── database_enhanced.sql # Enhanced schema with logs
├── docs/                     # Documentation
│   ├── ADMIN_PANEL_GUIDE.md # Admin panel usage guide
│   ├── ERROR_FIXES_COMPLETED.md # Bug fixes documentation
│   └── README.md            # Main project README
├── includes/                 # Shared PHP includes
│   ├── config.php           # Database configuration
│   ├── footer.php           # Site footer
│   └── header.php           # Site header
├── uploads/                  # User uploaded files
│   └── ...                  # Product images, avatars, etc.
├── about.php                # About page
├── add_to_cart.php          # Add to cart functionality
├── cart.php                 # Shopping cart
├── categories.php           # Product categories
├── checkout.php             # Checkout process
├── contact.php              # Contact page
├── index.php                # Homepage
├── login.php                # User login
├── logout.php               # User logout
├── order.php                # Checkout page
├── orders.php               # User order history
├── order_confirmation.php   # Order confirmation
├── privacy.php              # Privacy policy
├── products.php             # Product listing
├── product_detail.php       # Individual product view
└── register.php             # User registration
```

## System Requirements

- **Web Server**: Apache/Nginx with PHP support
- **PHP**: Version 8.0 or higher
- **Database**: MySQL 5.7+ or MariaDB 10.0+
- **Extensions**: PDO, mysqli, GD (for image processing)
- **Browser Support**: Modern browsers with JavaScript enabled

## Installation Steps

### 1. Environment Setup

1. Ensure you have a web server (XAMPP, WAMP, or similar) installed
2. Create a new database in MySQL
3. Copy the project files to your web server's document root

### 2. Database Configuration

1. Import the database schema:

   ```sql
   -- Use either database/database.sql or database/database_enhanced.sql
   -- database_enhanced.sql includes admin logging features
   ```

2. Update database credentials in `includes/config.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'your_database_name');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   ```

### 3. File Permissions

Ensure the web server has write permissions for:

- `uploads/` directory (for product images and user avatars)
- `admin/` directory (if needed for file uploads)

### 4. Initial Setup

1. Access the site through your web browser
2. Register a new user account
3. Manually set admin privileges in the database:
   ```sql
   UPDATE users SET role = 'admin' WHERE username = 'your_admin_username';
   ```

## Features

### User Features

- User registration and authentication
- Product browsing and search
- Shopping cart functionality
- Secure checkout process
- Order history and tracking
- Responsive design for mobile/tablet

### Admin Features

- Complete admin dashboard
- Product management (CRUD operations)
- Category management
- Order management and status updates
- User management
- Activity logging
- Responsive admin interface

### Security Features (Intentionally Vulnerable)

- SQL injection vulnerabilities
- XSS vulnerabilities
- Weak password policies
- Session management issues
- File upload vulnerabilities

## Responsive Design

The application is fully responsive and works on:

- **Desktop**: 1200px and above
- **Laptop**: 992px - 1199px
- **Tablet**: 768px - 991px
- **Mobile**: Below 768px

All admin pages include collapsible sidebars for mobile devices.

## Testing the Application

### User Flow

1. Register a new account
2. Browse products and add to cart
3. Complete checkout process
4. View order history

### Admin Flow

1. Login to admin panel (`/admin/professional.php`)
2. Manage products, categories, orders, and users
3. View activity logs

### Security Testing

The application contains intentional vulnerabilities for educational purposes:

- Test SQL injection in search forms
- Test XSS in user inputs
- Test file upload restrictions

## Troubleshooting

### Common Issues

1. **Database Connection Errors**

   - Verify database credentials in `config.php`
   - Ensure database server is running
   - Check database name and user permissions

2. **File Upload Issues**

   - Check `uploads/` directory permissions
   - Verify PHP upload limits in `php.ini`

3. **Admin Access Issues**

   - Ensure user has `role = 'admin'` in database
   - Check session configuration

4. **Responsive Design Issues**
   - Clear browser cache
   - Test on actual mobile devices
   - Check for custom CSS conflicts

## Maintenance

### Regular Tasks

- Monitor database size and performance
- Clean up old log entries
- Backup database regularly
- Update PHP and server software

### File Organization

- Keep uploaded files in `uploads/` directory
- Store custom modifications in appropriate folders
- Maintain documentation in `docs/` directory

## Support

For issues or questions:

1. Check the documentation in `docs/` folder
2. Review error logs
3. Test on different devices/browsers
4. Verify server configuration

---

**Note**: This application contains intentional security vulnerabilities for educational purposes. Do not use in production environments without proper security hardening.
