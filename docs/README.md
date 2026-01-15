# Vulnerable E-commerce Website

**🚨 WARNING: This website is intentionally vulnerable and created for educational purposes only!**

## About This Project

This is a vulnerable e-commerce website built with PHP and MySQL, designed for security testing and educational purposes for a final thesis (Tugas Akhir). It contains multiple intentional security vulnerabilities to demonstrate common web application security flaws.

## Features

### User Features

- User registration and authentication
- Product catalog with search and filtering
- Shopping cart functionality
- Checkout and order management
- Order history and tracking

### Admin Features

- Admin dashboard with statistics
- Product management (CRUD operations)
- Category management
- Order management
- User management
- Activity logs

## Intentional Vulnerabilities

This application contains the following security vulnerabilities for educational purposes:

### 1. SQL Injection

- Direct SQL queries without prepared statements
- Unvalidated user input in database queries
- Examples in login, search, and product filtering

### 2. Cross-Site Scripting (XSS)

- Unescaped output in templates
- Reflected XSS in search parameters
- Stored XSS in user-generated content

### 3. Cross-Site Request Forgery (CSRF)

- No CSRF tokens in forms
- State-changing operations via GET requests
- Vulnerable admin actions

### 4. Insecure Direct Object References

- Unvalidated object IDs in URLs
- Access to other users' data
- Predictable resource identifiers

### 5. Security Misconfiguration

- Exposed server information
- Debug information in production
- Unnecessary services enabled

### 6. Sensitive Data Exposure

- Plaintext password storage
- Exposed database credentials
- Information leakage in error messages

### 7. Broken Authentication

- Weak session management
- No account lockout
- Predictable session IDs

### 8. Insecure File Upload

- No file type validation
- No size restrictions
- Executable file uploads allowed

## Installation

### Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx) or XAMPP/WAMP

### Setup Instructions

1. **Clone or download the project**

   ```
   Copy the vulnerable-shop folder to your web server directory
   ```

2. **Create the database**

   ```sql
   -- Import the database.sql file into MySQL
   mysql -u root -p < database.sql
   ```

3. **Configure database connection**

   ```php
   // Edit includes/config.php if needed
   define('DB_HOST', 'localhost');
   define('DB_USERNAME', 'root');
   define('DB_PASSWORD', '');
   define('DB_NAME', 'vulnerable_shop');
   ```

4. **Set up file permissions**

   ```
   Make sure uploads/ directory is writable
   chmod 755 uploads/
   ```

5. **Access the website**
   ```
   http://localhost/vulnerable-shop/
   ```

## Default Accounts

### Admin Account

- **Username:** admin
- **Password:** admin123

### Sample User Accounts

- **Username:** john_doe | **Password:** user123
- **Username:** jane_smith | **Password:** user123
- **Username:** bob_wilson | **Password:** user123

## Quick Login Feature

For testing purposes, you can use quick login buttons on the login page:

- `?quick_login=admin` - Login as admin
- `?quick_login=user` - Login as regular user

## Testing Vulnerabilities

### SQL Injection Examples

```sql
-- In login form
username: admin' OR '1'='1' --
password: anything

-- In search box
'; DROP TABLE products; --
' UNION SELECT username,password FROM users --
```

### XSS Examples

```javascript
// In search or comment fields
<script>alert('XSS')</script>
<img src=x onerror=alert('XSS')>
```

### Debug Features

- Add `?debug=1` to any URL for debug information
- Add `?show_query=1` to products page to see SQL queries
- Visit `/phpinfo.php` for server information
- Use `debugInfo()` function in browser console

## File Structure

```
vulnerable-shop/
├── admin/                  # Admin panel files
├── assets/                 # CSS, JS, images
│   ├── css/
│   ├── js/
│   └── images/
├── includes/               # Shared includes
│   ├── config.php         # Database config and functions
│   ├── header.php         # Site header
│   └── footer.php         # Site footer
├── uploads/                # File upload directory
├── index.php              # Homepage
├── login.php              # User login
├── register.php           # User registration
├── products.php           # Product catalog
├── product_detail.php     # Product details
├── cart.php               # Shopping cart
├── checkout.php           # Checkout process
├── orders.php             # User orders
├── categories.php         # Product categories
├── database.sql           # Database setup
├── phpinfo.php            # Server information
└── README.md              # This file
```

## Security Recommendations

**⚠️ To make this application secure, you would need to:**

1. Use prepared statements for all database queries
2. Implement proper input validation and output escaping
3. Add CSRF protection to all forms
4. Implement proper authentication and session management
5. Hash passwords using secure algorithms (bcrypt)
6. Add proper access controls
7. Implement file upload restrictions
8. Remove debug information from production
9. Use HTTPS for all communications
10. Implement proper error handling

## Educational Use

This project is designed for:

- Security testing and penetration testing practice
- Understanding common web vulnerabilities
- Learning secure coding practices
- Academic research and thesis projects
- Security awareness training

## Disclaimer

**🚨 IMPORTANT SECURITY WARNING 🚨**

This application is **INTENTIONALLY VULNERABLE** and should **NEVER** be deployed in a production environment or on a publicly accessible server. It is created solely for educational purposes.

- Only run this application in isolated, controlled environments
- Do not use any of this code in production applications
- The vulnerabilities are intentional and for learning purposes
- The authors are not responsible for any misuse of this code

## License

This project is created for educational purposes. Use responsibly and only in authorized environments.

## Contact

If you have questions about this educational project or need clarification on any vulnerabilities, please contact through appropriate academic channels.

---

**Remember: With great power comes great responsibility. Use this knowledge to build more secure applications!**
