# 🛡️ Admin Panel - ShopEasy

## 📖 Apa itu Admin Panel?

**Admin Panel** adalah dashboard administratif yang memungkinkan administrator website untuk mengelola seluruh aspek toko online. Ini adalah "control center" untuk menjalankan bisnis e-commerce.

---

## 🎯 Fungsi Utama Admin Panel

### 1. 📊 **Dashboard & Analytics**

- **Real-time Statistics**: Jumlah user, produk, pesanan, revenue
- **Sales Charts**: Grafik penjualan harian/bulanan/tahunan
- **Performance Metrics**: Conversion rate, bounce rate, average order value
- **Quick Overview**: Summary bisnis dalam satu pandangan

### 2. 📦 **Product Management**

- **Add/Edit Products**: Tambah produk baru, edit informasi produk
- **Stock Management**: Atur stok, notifikasi low stock
- **Price Control**: Update harga, discount, promotional pricing
- **Image Management**: Upload/manage product photos
- **Category Assignment**: Organize products by categories
- **Product Status**: Aktifkan/nonaktifkan produk

### 3. 👥 **User Management**

- **Customer Database**: Lihat semua registered customers
- **User Profiles**: Edit customer information
- **Account Status**: Ban/unban user accounts
- **Registration Analytics**: Track new user registrations
- **Customer Support**: Handle customer inquiries

### 4. 🛒 **Order Management**

- **Order Processing**: View and process incoming orders
- **Status Updates**: Update order status (pending → shipped → delivered)
- **Payment Tracking**: Monitor payment status
- **Shipping Management**: Print shipping labels, track packages
- **Refund Processing**: Handle returns and refunds
- **Order History**: Complete order audit trail

### 5. 🏷️ **Category Management**

- **Create Categories**: Organize products by categories
- **Category Hierarchy**: Parent/child category relationships
- **Featured Categories**: Highlight popular categories
- **Category SEO**: Meta titles, descriptions for SEO

### 6. 💰 **Financial Management**

- **Revenue Tracking**: Daily/monthly/yearly revenue reports
- **Payment Gateway**: Configure payment methods
- **Tax Settings**: Set tax rates by location
- **Financial Reports**: Profit/loss statements
- **Invoice Generation**: Create invoices for orders

### 7. 🔧 **System Settings**

- **Site Configuration**: Site name, logo, contact info
- **Email Settings**: SMTP configuration for notifications
- **Shipping Settings**: Shipping zones, rates, methods
- **Security Settings**: Password policies, 2FA
- **Backup Management**: Database backups

### 8. 🛡️ **Security & Monitoring**

- **Login Attempts**: Monitor failed login attempts
- **Admin Activity Logs**: Track admin actions
- **Security Alerts**: Suspicious activity notifications
- **User Activity**: Monitor customer behavior
- **System Logs**: Error logs, debug information

---

## 🚀 Cara Menggunakan Admin Panel

### **Login Admin:**

1. Buka: `http://localhost:7000/simple_admin.php`
2. Username: `admin`
3. Password: `admin123`
4. Click "Login to Admin Panel"

### **Navigasi Admin Panel:**

- **Dashboard**: Overview statistik dan quick actions
- **Products**: Kelola produk dan stok
- **Users**: Kelola customer accounts
- **Orders**: Proses dan track orders
- **Reports**: Lihat laporan penjualan
- **Settings**: Konfigurasi sistem

---

## 📈 Keuntungan Admin Panel

### **Untuk Administrator:**

- ⚡ **Efficiency**: Kelola semua aspek dalam satu tempat
- 📊 **Data-Driven**: Buat keputusan berdasarkan data real
- 🔄 **Automation**: Otomatisasi proses manual
- 🛡️ **Control**: Full control atas website

### **Untuk Business:**

- 💼 **Professional**: Tampilan profesional untuk management
- 📈 **Growth**: Tools untuk scale business
- 🎯 **Insights**: Understanding customer behavior
- 💰 **Profitability**: Monitor dan optimize revenue

---

## 🔗 Admin Panel Links

| Feature          | URL                 | Description              |
| ---------------- | ------------------- | ------------------------ |
| **Simple Admin** | `/simple_admin.php` | Lightweight admin panel  |
| **Full Admin**   | `/admin/index.php`  | Complete admin dashboard |
| **System Test**  | `/admin_test.php`   | System diagnostics       |
| **Main Site**    | `/index.php`        | Customer-facing website  |

---

## 🛡️ Security Features

### **Vulnerable Features** (untuk testing TA):

- SQL Injection points
- XSS vulnerabilities
- CSRF weaknesses
- Session hijacking possibilities
- Information disclosure

### **Authentication:**

- Session-based login
- Role-based access control
- Admin-only areas
- Logout functionality

---

## 💡 Tips Penggunaan

1. **Regular Monitoring**: Check dashboard daily
2. **Stock Management**: Monitor low stock alerts
3. **Order Processing**: Process orders quickly
4. **Customer Service**: Respond to customer issues
5. **Data Backup**: Regular backup important data
6. **Security Updates**: Keep system updated

---

## 🔧 Technical Details

- **Framework**: Pure PHP (no framework dependencies)
- **Database**: MySQL with fallback data
- **Authentication**: Session-based
- **Security**: Intentionally vulnerable for educational purposes
- **Compatibility**: Works with PHP 7.4+ and MySQL 5.7+

---

**📝 Note**: This admin panel is designed for educational purposes with intentional security vulnerabilities for penetration testing and security research.
