# 🚀 Panduan Lengkap Hosting Website PHP/MySQL dari Nol

## Daftar Isi

1. [Persiapan Sebelum Hosting](#1-persiapan-sebelum-hosting)
2. [Pilih Provider Hosting](#2-pilih-provider-hosting)
3. [Domain Name](#3-domain-name)
4. [Setup Hosting Account](#4-setup-hosting-account)
5. [Upload Files](#5-upload-files)
6. [Setup Database](#6-setup-database)
7. [Konfigurasi Website](#7-konfigurasi-website)
8. [Testing & Troubleshooting](#8-testing--troubleshooting)
9. [Maintenance & Backup](#9-maintenance--backup)

---

## 1. Persiapan Sebelum Hosting

### A. Checklist Files & Database

Sebelum upload, pastikan Anda memiliki:

#### Files yang Dibutuhkan:

```
vulnerable-shop/
├── index.php
├── config.php (akan dimodifikasi)
├── semua file PHP lainnya
├── assets/ (CSS, JS, images)
├── includes/ (header, footer, dll)
├── admin/ (panel admin)
├── uploads/ (folder kosong untuk upload user)
└── docs/ (dokumentasi)
```

#### Database:

- File SQL: `database/database_enhanced.sql`
- Catat nama database, username, password

### B. Backup Local

```bash
# Backup database lokal
mysqldump -u root -p vulnerable_shop > backup_database.sql

# Zip semua files
zip -r vulnerable-shop-backup.zip vulnerable-shop/
```

### C. Tools yang Dibutuhkan

- **FileZilla** (FTP client) - Download: https://filezilla-project.org/
- **PuTTY** (SSH client) - Download: https://www.putty.org/
- **Browser** untuk testing

---

## 2. Pilih Provider Hosting

### Rekomendasi Provider (Murah & Mudah)

#### 🌟 **Rekomendasi Utama: Niagahoster**

- **Harga**: Rp 20.000-50.000/bulan
- **Fitur**: PHP 8.x, MySQL, cPanel, Unlimited bandwidth
- **Website**: https://www.niagahoster.co.id/

#### Alternatif Lain:

- **Hostinger**: Rp 15.000/bulan (Internasional)
- **Rumahweb**: Rp 25.000/bulan (Indonesia)
- **Qwords**: Rp 30.000/bulan (Indonesia)

### Fitur yang Harus Ada:

- ✅ PHP 7.4+ (idealnya 8.x)
- ✅ MySQL/MariaDB
- ✅ cPanel/Plesk (control panel)
- ✅ FTP access
- ✅ SSL certificate (gratis)
- ✅ Email hosting

---

## 3. Domain Name

### Cara Beli Domain

#### Opsi 1: Beli Bersama Hosting (REKOMENDASI)

- Beli domain + hosting dalam 1 paket
- Setup otomatis
- Harga lebih murah

#### Opsi 2: Domain Terpisah

- **Provider**: Niagahoster, Rumahweb, atau Namecheap
- **Harga**: Rp 150.000-300.000/tahun
- **Domain murah**: .online, .site, .store

### Tips Domain:

- Pilih domain yang mudah diingat
- Gunakan .com jika memungkinkan
- Hindari angka dan karakter aneh
- Cek ketersediaan di whois.net

---

## 4. Setup Hosting Account

### Step-by-Step Setup

#### 1. Registrasi Account

1. Kunjungi website hosting (contoh: niagahoster.co.id)
2. Klik "Daftar" atau "Sign Up"
3. Pilih paket hosting (shared hosting cukup)
4. Masukkan data pribadi
5. Pilih domain (baru/beli)
6. Lakukan pembayaran

#### 2. Aktivasi Account

1. Tunggu email konfirmasi (5-30 menit)
2. Login ke control panel (cPanel)
3. Catat informasi login:
   - **URL cPanel**: biasanya `cpanel.domainanda.com`
   - **Username**: dari email
   - **Password**: yang Anda buat

#### 3. Setup Email (Opsional)

1. Di cPanel → Email Accounts
2. Buat email: info@domainanda.com
3. Gunakan untuk komunikasi profesional

---

## 5. Upload Files

### Menggunakan FTP (FileZilla)

#### 1. Install & Setup FileZilla

```bash
# Download dari: https://filezilla-project.org/
# Install dan buka aplikasi
```

#### 2. Koneksi ke Hosting

1. **Host**: ftp.domainanda.com
2. **Username**: dari email hosting
3. **Password**: password FTP (biasanya sama dengan cPanel)
4. **Port**: 21

#### 3. Upload Files

1. Connect ke server
2. Kiri: folder lokal `vulnerable-shop/`
3. Kanan: folder `public_html/` di server
4. Upload semua files kecuali:
   - ❌ `database/` folder (tidak perlu diupload)
   - ❌ `docs/` (opsional)
   - ❌ File-file development

#### 4. Set Permissions

Setelah upload, set permission folder:

- `uploads/`: 755 atau 777 (untuk upload gambar)
- File PHP: 644
- Folder: 755

---

## 6. Setup Database

### Step-by-Step Database Setup

#### 1. Buat Database di cPanel

1. Login ke cPanel
2. Cari "MySQL Databases"
3. **Create Database**:
   - Database name: `domainan1_vulnerable` (auto prefix)
4. **Create User**:
   - Username: `domainan1_user`
   - Password: buat yang kuat
5. **Add User to Database**:
   - Pilih user → pilih database
   - Centang ALL PRIVILEGES

#### 2. Import Database

1. Di cPanel → phpMyAdmin
2. Pilih database yang baru dibuat
3. Klik "Import"
4. Upload file: `database_enhanced.sql`
5. Klik "Go" - tunggu sampai selesai

#### 3. Update Konfigurasi PHP

Edit file `includes/config.php`:

```php
<?php
// Database Configuration - HOSTING VERSION
define('DB_HOST', 'localhost');  // Biasanya localhost
define('DB_NAME', 'domainan1_vulnerable');  // Nama database dari cPanel
define('DB_USER', 'domainan1_user');  // Username database
define('DB_PASS', 'password_kuat_anda');  // Password database

// ...existing code...
?>
```

---

## 7. Konfigurasi Website

### A. File .htaccess (Opsional tapi Rekomendasi)

Buat file `.htaccess` di root folder:

```apache
# Basic security headers
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection "1; mode=block"
</IfModule>

# URL rewriting for clean URLs (optional)
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)$ index.php?$1 [L,QSA]
</IfModule>

# PHP settings
php_value upload_max_filesize 10M
php_value post_max_size 10M
php_value memory_limit 256M
php_value max_execution_time 300

# Directory protection
<Files "config.php">
    Order Allow,Deny
    Deny from all
</Files>
```

### B. SSL Certificate (GRATIS)

1. Di cPanel → SSL/TLS
2. Klik "Let's Encrypt"
3. Pilih domain → Install SSL
4. Website otomatis HTTPS

### C. Email Configuration (Opsional)

Setup email di `includes/config.php` jika ada fitur email:

```php
// Email Configuration
define('SMTP_HOST', 'mail.domainanda.com');
define('SMTP_USER', 'noreply@domainanda.com');
define('SMTP_PASS', 'password_email');
define('SMTP_PORT', 587);
```

---

## 8. Testing & Troubleshooting

### A. Testing Checklist

#### 1. Basic Functionality

- ✅ Homepage load: `https://domainanda.com/`
- ✅ Database connection: coba login/register
- ✅ Admin panel: `https://domainanda.com/admin/`
- ✅ File upload: test upload gambar

#### 2. Mobile Responsiveness

- ✅ Test di Chrome DevTools (mobile view)
- ✅ Test di real device
- ✅ Hamburger menu berfungsi

#### 3. Security Testing (Educational)

- ✅ Test SQL injection di search form
- ✅ Test XSS di input fields
- ✅ Test file upload restrictions

### B. Common Issues & Solutions

#### ❌ **Error: Database Connection Failed**

```
Solusi:
1. Cek config.php - pastikan DB credentials benar
2. Cek database exists di cPanel
3. Cek user privileges
4. Test connection via phpMyAdmin
```

#### ❌ **Error: 500 Internal Server Error**

```
Solusi:
1. Cek file permissions (644 untuk files, 755 untuk folders)
2. Cek syntax PHP: php -l filename.php
3. Cek .htaccess syntax
4. Cek PHP version compatibility
```

#### ❌ **Error: Page Not Found (404)**

```
Solusi:
1. Pastikan index.php ada di public_html/
2. Cek .htaccess untuk URL rewriting
3. Pastikan semua file terupload dengan benar
```

#### ❌ **Error: Cannot Upload Files**

```
Solusi:
1. Set uploads/ permission ke 755 atau 777
2. Cek php.ini upload limits
3. Cek disk space di hosting
```

#### ❌ **Error: Admin Panel Not Accessible**

```
Solusi:
1. Cek user role di database: UPDATE users SET role='admin' WHERE username='your_username'
2. Cek admin folder permissions
3. Test login credentials
```

### C. Performance Testing

#### Speed Test:

- **GTmetrix**: https://gtmetrix.com/
- **Google PageSpeed**: https://developers.google.com/speed/pagespeed/insights/
- **Pingdom**: https://tools.pingdom.com/

#### Optimization Tips:

1. **Compress images** (TinyPNG, ImageOptim)
2. **Minify CSS/JS** (online tools)
3. **Enable caching** di .htaccess
4. **Use CDN** untuk assets (Cloudflare gratis)

---

## 9. Maintenance & Backup

### A. Regular Backup

#### Database Backup (Mingguan):

```bash
# Via phpMyAdmin:
1. Pilih database
2. Export → Custom → All tables
3. Format: SQL → Go
```

#### Files Backup (Mingguan):

```bash
# Via FTP:
1. Download seluruh public_html/
2. Simpan di local storage
```

### B. Security Maintenance

#### 1. Update Passwords

- Ganti password cPanel setiap 3 bulan
- Ganti password database setiap 6 bulan
- Gunakan password generator

#### 2. Monitor Logs

- Cek access logs di cPanel
- Monitor error logs
- Setup email notifications untuk errors

#### 3. Software Updates

- Update PHP version jika memungkinkan
- Update CMS/plugins jika ada
- Monitor security advisories

### C. Performance Monitoring

#### Tools Gratis:

- **Google Analytics**: Track visitors
- **Google Search Console**: SEO monitoring
- **UptimeRobot**: Website monitoring
- **Sucuri SiteCheck**: Security scanning

---

## 🎯 Quick Start Checklist

### Pre-Hosting:

- [ ] Backup lokal database & files
- [ ] Test website di localhost
- [ ] Catat semua konfigurasi

### Hosting Setup:

- [ ] Beli domain + hosting
- [ ] Setup cPanel account
- [ ] Upload files via FTP
- [ ] Create database & import SQL
- [ ] Update config.php

### Post-Deployment:

- [ ] Test semua functionality
- [ ] Setup SSL certificate
- [ ] Test mobile responsiveness
- [ ] Setup backup routine

---

## 💡 Tips & Best Practices

### 1. **Start Small**

- Mulai dengan shared hosting dulu
- Upgrade ke VPS jika traffic tinggi

### 2. **Security First**

- Selalu gunakan HTTPS
- Backup regularly
- Monitor untuk suspicious activity

### 3. **Performance**

- Optimize images sebelum upload
- Gunakan caching
- Monitor loading speed

### 4. **SEO Basics**

- Title dan meta description untuk setiap halaman
- Mobile-friendly design
- Fast loading speed

### 5. **Customer Support**

- Pilih hosting dengan support 24/7
- Simpan semua credentials di tempat aman
- Dokumentasi setiap perubahan

---

## 🚨 Emergency Contacts

### Jika Website Down:

1. **Cek Status Hosting**: Login ke control panel
2. **Restart Services**: Via cPanel jika memungkinkan
3. **Contact Support**: Email/telepon hosting provider
4. **Check Logs**: Error logs di cPanel

### Jika Database Corrupt:

1. **Restore dari Backup**: Upload backup terakhir
2. **Contact Hosting Support**: Mereka biasanya bisa help
3. **Check File Permissions**: Pastikan benar

---

## 📞 Support & Resources

### Learning Resources:

- **W3Schools**: https://www.w3schools.com/php/
- **PHP Manual**: https://www.php.net/manual/
- **MySQL Docs**: https://dev.mysql.com/doc/

### Hosting Support:

- **Niagahoster**: 021-5088-4747 | support@niagahoster.co.id
- **Hostinger**: https://www.hostinger.co.id/kontak
- **Rumahweb**: https://www.rumahweb.com/contact

### Tools:

- **FileZilla**: FTP client
- **HeidiSQL**: Database management
- **WinSCP**: Alternative FTP client

---

**Selamat! 🎉** Anda sekarang tahu cara hosting website dari nol. Ingat, hosting adalah proses berkelanjutan - selalu monitor, backup, dan maintain website Anda.

**Pertanyaan?** Tanyakan saja, saya siap membantu! 🚀
