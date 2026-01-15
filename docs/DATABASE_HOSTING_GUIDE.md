# 🗄️ Panduan Hosting Database MySQL

## Apakah Database Perlu Hosting Terpisah?

### ❌ **TIDAK!** Database sudah termasuk dalam hosting biasa

**Penjelasan:**

- Shared hosting sudah include MySQL/MariaDB database
- Tidak perlu bayar hosting database terpisah
- Database otomatis tersedia di paket hosting Anda

---

## 📋 Checklist Hosting Database

### ✅ **Yang Sudah Termasuk:**

- MySQL/MariaDB server
- phpMyAdmin untuk management
- Unlimited databases (tergantung paket)
- Automated backups
- 24/7 support

### ✅ **Yang Perlu Anda Lakukan:**

- Create database di cPanel
- Create database user
- Import data dari file SQL
- Update konfigurasi PHP

---

## 🚀 Langkah-Langkah Hosting Database

### **Langkah 1: Login ke cPanel**

1. Buka browser → `https://cpanel.domainanda.com`
2. Masukkan username & password dari email hosting
3. Dashboard cPanel akan muncul

### **Langkah 2: Buat Database**

1. **Cari "MySQL Databases"** di cPanel
2. **Create New Database:**
   ```
   Database Name: domainan1_vulnerable_shop
   (prefix otomatis ditambahkan hosting)
   ```
3. **Create Database User:**
   ```
   Username: domainan1_user
   Password: [buat password kuat - min 12 karakter]
   ```
4. **Add User to Database:**
   - Pilih user yang baru dibuat
   - Pilih database yang baru dibuat
   - ✅ Centang **ALL PRIVILEGES**
   - Klik "Make Changes"

### **Langkah 3: Import Data Database**

1. **Buka phpMyAdmin:**

   - Di cPanel → klik "phpMyAdmin"
   - Atau cari "phpMyAdmin" di cPanel

2. **Pilih Database:**

   - Klik nama database yang baru dibuat
   - Pastikan database kosong (belum ada tabel)

3. **Import File SQL:**

   - Klik tab **"Import"**
   - Klik **"Choose File"**
   - Pilih file: `database_enhanced.sql`
   - Klik **"Go"** di bawah

4. **Tunggu Proses Import:**
   - Bisa makan waktu 1-5 menit tergantung ukuran
   - Jangan refresh halaman
   - Tunggu sampai muncul pesan sukses

### **Langkah 4: Verifikasi Database**

1. **Cek Tabel Database:**

   - Di phpMyAdmin → klik database name
   - Anda harus melihat tabel-tabel seperti:
     - `users`
     - `products`
     - `orders`
     - `admin_logs`
     - dll

2. **Test Query Sederhana:**
   ```sql
   SELECT COUNT(*) FROM users;
   SELECT COUNT(*) FROM products;
   ```

### **Langkah 5: Update Konfigurasi PHP**

**Edit file `includes/config.php`:**

```php
<?php
// Database Configuration - HOSTING VERSION
define('DB_HOST', 'localhost');
define('DB_NAME', 'domainan1_vulnerable_shop');  // Nama database dari cPanel
define('DB_USER', 'domainan1_user');             // Username database
define('DB_PASS', 'password_kuat_anda123!');     // Password yang Anda buat

// ...existing code...
?>
```

---

## 🔧 Troubleshooting Database

### **Error: Connection Failed**

**Cek langkah ini:**

1. **Database Name Benar?**

   ```php
   // ❌ Salah
   define('DB_NAME', 'vulnerable_shop');

   // ✅ Benar
   define('DB_NAME', 'domainan1_vulnerable_shop');
   ```

2. **Username & Password Benar?**

   - Copy paste dari cPanel
   - Pastikan tidak ada spasi di awal/akhir

3. **User Punya Privileges?**
   - Di cPanel → MySQL Databases
   - Cek "Current Users" untuk database tersebut

### **Error: Import Gagal**

**Solusi:**

1. **File SQL Corrupt?**

   - Cek ukuran file: `database_enhanced.sql`
   - Buka dengan text editor, pastikan tidak corrupt

2. **Memory Limit?**

   - Di cPanel → "Select PHP Version"
   - Increase memory limit ke 256MB

3. **Import via Command Line:**
   ```bash
   mysql -h localhost -u username -p database_name < database_enhanced.sql
   ```

### **Error: Table Already Exists**

**Solusi:**

1. **Drop Database Lama:**

   ```sql
   DROP DATABASE domainan1_vulnerable_shop;
   CREATE DATABASE domainan1_vulnerable_shop;
   ```

2. **Atau Rename Tabel:**
   ```sql
   RENAME TABLE users TO users_old;
   ```

---

## 📊 Management Database

### **Backup Database:**

#### **Via phpMyAdmin:**

1. Pilih database
2. Klik "Export"
3. Format: SQL
4. Klik "Go" → download file .sql

#### **Via Command Line:**

```bash
mysqldump -h localhost -u username -p database_name > backup.sql
```

### **Restore Database:**

#### **Via phpMyAdmin:**

1. Pilih database
2. Klik "Import"
3. Upload file backup .sql
4. Klik "Go"

### **Monitor Database:**

#### **Cek Usage:**

- Di cPanel → "MySQL Databases"
- Lihat disk usage per database

#### **Cek Performance:**

- Di cPanel → "phpMyAdmin"
- Klik "Status" → lihat query statistics

---

## 💡 Tips Database Hosting

### **1. Security Best Practices:**

- ✅ Gunakan password kuat untuk database user
- ✅ Jangan gunakan root user untuk aplikasi
- ✅ Regularly backup database
- ✅ Monitor untuk suspicious queries

### **2. Performance Optimization:**

- ✅ Gunakan indexes pada kolom yang sering dicari
- ✅ Optimalkan queries (hindari SELECT \*)
- ✅ Monitor slow queries
- ✅ Cleanup old data regularly

### **3. Backup Strategy:**

- 📅 **Daily**: Automated backup (jika hosting support)
- 📅 **Weekly**: Manual backup via phpMyAdmin
- 📅 **Monthly**: Full backup + offsite storage

### **4. Emergency Recovery:**

- Simpan backup di 3 tempat:
  - 🖥️ Local computer
  - ☁️ Google Drive/Dropbox
  - 📧 Email attachment

---

## 🎯 Quick Database Setup

### **Script Otomatis (Opsional):**

Buat file `setup_database.php` di root (hapus setelah selesai):

```php
<?php
// SETUP DATABASE - HAPUS FILE INI SETELAH SELESAI!

// Database credentials dari cPanel
$host = 'localhost';
$dbname = 'domainan1_vulnerable_shop';
$username = 'domainan1_user';
$password = 'password_kuat_anda';

try {
    // Connect ke database
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Buat database jika belum ada
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    // Pilih database
    $pdo->exec("USE `$dbname`");

    // Import schema dari file
    $sql = file_get_contents('database/database_enhanced.sql');
    $pdo->exec($sql);

    echo "✅ Database setup berhasil!<br>";
    echo "📊 Tabel yang dibuat:<br>";

    // List tabel
    $stmt = $pdo->query("SHOW TABLES");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        echo "- " . $row[0] . "<br>";
    }

} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
```

**Cara pakai:**

1. Upload file di atas
2. Akses: `https://domainanda.com/setup_database.php`
3. Hapus file setelah berhasil

---

## 📞 Support Database

### **Jika Masih Error:**

1. **Contact Hosting Support:**

   - Niagahoster: support@niagahoster.co.id
   - Sertakan error message lengkap

2. **Cek Logs:**

   - Di cPanel → "Error Log"
   - Di cPanel → "Metrics" → "Errors"

3. **Test Connection:**
   ```php
   // Buat file test_db.php
   <?php
   $conn = mysqli_connect('localhost', 'user', 'pass', 'db');
   if (!$conn) {
       die("Connection failed: " . mysqli_connect_error());
   }
   echo "Connected successfully";
   ?>
   ```

---

## ✅ Checklist Database Hosting

- [ ] ✅ Database dibuat di cPanel
- [ ] ✅ Database user dibuat dengan password kuat
- [ ] ✅ User ditambahkan ke database dengan full privileges
- [ ] ✅ File SQL berhasil diimport via phpMyAdmin
- [ ] ✅ Semua tabel terbuat (users, products, orders, dll)
- [ ] ✅ config.php diupdate dengan credentials hosting
- [ ] ✅ Test connection berhasil
- [ ] ✅ Website bisa login/register (test database connection)
- [ ] ✅ Backup database dibuat

---

**🎉 Database hosting selesai!**

Sekarang website Anda sudah fully hosted dengan database yang berfungsi. Langkah selanjutnya adalah testing semua functionality dan setup SSL certificate.

**Ada masalah dengan database?** Saya siap bantu troubleshoot! 🚀
