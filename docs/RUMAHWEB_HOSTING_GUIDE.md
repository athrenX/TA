# 🏠 Panduan Hosting di Rumahweb via cPanel

## 📋 Yang Perlu Diupload

### ✅ **Folder yang HARUS diupload:**

```
vulnerable-shop/
├── index.php
├── includes/ (config.php, header.php, footer.php)
├── assets/ (css/, js/, images/)
├── admin/ (semua file admin)
├── uploads/ (folder kosong untuk user uploads)
├── database/ (hanya untuk reference, tidak diupload)
├── docs/ (opsional, untuk dokumentasi)
└── semua file PHP lainnya
```

### ❌ **Folder yang TIDAK perlu diupload:**

- ❌ `venv/` - Virtual environment Python (development only)
- ❌ `.vscode/` - VS Code settings (development only)
- ❌ `.git/` - Git repository (jika ada)
- ❌ `node_modules/` - Dependencies Node.js (jika ada)
- ❌ File-file development lainnya

---

## 🚀 Langkah Hosting di Rumahweb

### **Langkah 1: Beli Hosting di Rumahweb**

1. **Kunjungi**: https://www.rumahweb.com/
2. **Pilih Hosting** → **Shared Hosting**
3. **Pilih Paket**:
   - **Personal**: Rp 25.000/bulan (cukup untuk website kecil)
   - **Professional**: Rp 50.000/bulan (untuk traffic sedang)
4. **Pilih Domain**:
   - Jika sudah punya domain → masukkan domain existing
   - Jika belum punya → beli domain baru
5. **Lengkapi Data** → **Bayar**

### **Langkah 2: Aktivasi Account**

1. **Tunggu Email** konfirmasi (5-30 menit)
2. **Login ke Member Area**:
   - URL: https://member.rumahweb.com/
   - Username: email Anda
   - Password: dari email

### **Langkah 3: Akses cPanel**

1. **Di Member Area** → **Layanan** → **Kelola Hosting**
2. **Klik "Login cPanel"**
3. **Login dengan**:
   - Username: dari email aktivasi
   - Password: dari email aktivasi
   - URL cPanel: `https://cpanel.domainanda.com`

---

## 📁 Persiapan Files Sebelum Upload

### **1. Clean Up Project Folder**

**Hapus folder yang tidak perlu:**

```bash
# Di folder project lokal Anda
cd /path/to/project

# Hapus folder development
rm -rf venv/
rm -rf .vscode/
rm -rf .git/
rm -rf node_modules/
rm -rf __pycache__/
```

### **2. Siapkan Folder Upload**

**Yang perlu diupload HANYA:**

```
vulnerable-shop/  ← Upload SELURUH folder ini
```

**BUKAN:**

```
project-folder/
├── vulnerable-shop/  ← ❌ Jangan upload parent folder
├── venv/            ← ❌ Development only
├── .vscode/         ← ❌ Development only
└── README.md        ← ❌ Optional
```

### **3. Backup Database**

**Sebelum upload, backup database lokal:**

```bash
# Backup database MySQL lokal
mysqldump -u root -p vulnerable_shop > database_backup.sql
```

---

## 📤 Upload Files via cPanel

### **Metode 1: File Manager cPanel (REKOMENDASI)**

1. **Login cPanel**
2. **Cari "File Manager"** → **Klik**
3. **Pilih "public_html"** → **Go**
4. **Upload Files**:
   - Klik **"Upload"** di toolbar
   - Pilih semua files dari folder `vulnerable-shop/`
   - Tunggu upload selesai
5. **Extract** jika perlu (zip files)

### **Metode 2: FTP Client (FileZilla)**

1. **Download FileZilla**: https://filezilla-project.org/
2. **Info FTP dari cPanel**:
   - **Host**: ftp.domainanda.com
   - **Username**: dari email aktivasi
   - **Password**: dari email aktivasi
   - **Port**: 21
3. **Connect & Upload**:
   - Kiri: folder lokal `vulnerable-shop/`
   - Kanan: folder `public_html/` di server
   - Upload semua files

---

## 🗄️ Setup Database di Rumahweb

### **1. Buat Database**

1. **Di cPanel** → **MySQL Databases**
2. **Create New Database**:
   ```
   Database Name: rumahweb_vulnerable (prefix otomatis)
   ```
3. **Create Database User**:
   ```
   Username: rumahweb_user
   Password: [buat password kuat min 12 karakter]
   ```
4. **Add User to Database**:
   - Pilih user → pilih database
   - ✅ **ALL PRIVILEGES**
   - **Make Changes**

### **2. Import Database**

1. **Di cPanel** → **phpMyAdmin**
2. **Pilih Database** yang baru dibuat
3. **Klik "Import"**
4. **Upload file**: `database_enhanced.sql`
5. **Klik "Go"** → tunggu sampai selesai

### **3. Update Konfigurasi**

**Edit `includes/config.php`:**

```php
<?php
// Database Configuration - RUMAHWEB HOSTING
define('DB_HOST', 'localhost');
define('DB_NAME', 'rumahweb_vulnerable');    // Nama dari cPanel
define('DB_USER', 'rumahweb_user');          // Username dari cPanel
define('DB_PASS', 'password_kuat_anda123!'); // Password yang dibuat

// ...existing code...
?>
```

---

## 🔧 Konfigurasi Website

### **1. Set Permissions**

**Di cPanel File Manager:**

1. **Klik kanan** folder `uploads/`
2. **Change Permissions** → **755** atau **777**
3. **Lakukan juga** untuk folder yang perlu write access

### **2. Setup SSL Certificate (GRATIS)**

1. **Di cPanel** → **SSL/TLS**
2. **Klik "Let's Encrypt"**
3. **Pilih domain** → **Install SSL**
4. **Website otomatis HTTPS**

### **3. PHP Version Check**

1. **Di cPanel** → **Select PHP Version**
2. **Pastikan PHP 7.4+** (idealnya 8.x)
3. **Enable extensions**: mysqli, pdo, gd

---

## 🧪 Testing Website

### **1. Basic Testing**

- ✅ **Homepage**: `https://domainanda.com/`
- ✅ **Login/Register**: Test database connection
- ✅ **Admin Panel**: `https://domainanda.com/admin/`
- ✅ **File Upload**: Test upload functionality

### **2. Mobile Testing**

- ✅ **Hamburger Menu**: Test di mobile view
- ✅ **Responsive Design**: Test berbagai ukuran layar

### **3. Security Testing (Educational)**

- ✅ **SQL Injection**: Test di search forms
- ✅ **XSS**: Test di input fields
- ✅ **File Upload**: Test restrictions

---

## 🚨 Troubleshooting Rumahweb

### **Error: 500 Internal Server Error**

**Solusi:**

1. **Cek File Permissions**: 644 untuk files, 755 untuk folders
2. **Cek PHP Version**: Pastikan 7.4+
3. **Cek .htaccess**: Syntax error?
4. **Cek Error Logs**: Di cPanel → Error Log

### **Error: Database Connection Failed**

**Solusi:**

1. **Cek config.php**: Credentials benar?
2. **Cek Database Exists**: Di MySQL Databases
3. **Cek User Privileges**: ALL PRIVILEGES?
4. **Test Connection**: Via phpMyAdmin

### **Error: File Upload Failed**

**Solusi:**

1. **Cek uploads/ Permissions**: 755 atau 777
2. **Cek Disk Space**: Di cPanel → Disk Usage
3. **Cek PHP Limits**: Upload size limit

---

## 💰 Harga Hosting Rumahweb

### **Paket Shared Hosting:**

| Paket            | Harga/Bulan | Storage | Bandwidth | Rekomendasi       |
| ---------------- | ----------- | ------- | --------- | ----------------- |
| **Personal**     | Rp 25.000   | 5GB     | Unlimited | ✅ Website kecil  |
| **Professional** | Rp 50.000   | 10GB    | Unlimited | ✅ Traffic sedang |
| **Business**     | Rp 100.000  | 25GB    | Unlimited | ✅ Traffic tinggi |

### **Domain (.com):**

- **Tahun Pertama**: Rp 150.000
- **Renew**: Rp 250.000/tahun

### **Total Estimasi:**

- **Startup**: Rp 175.000 (domain + hosting bulan pertama)
- **Bulanan**: Rp 25.000-50.000
- **Tahunan**: Rp 400.000-700.000

---

## 📞 Support Rumahweb

### **Jika Butuh Bantuan:**

#### **Contact Support:**

- **WhatsApp**: https://wa.me/622150881234
- **Email**: support@rumahweb.com
- **Live Chat**: Di website rumahweb.com
- **Ticket**: Di member area

#### **Response Time:**

- **WhatsApp**: Instant - 24/7
- **Email**: 1-4 jam
- **Live Chat**: Instant (jam kerja)

### **Lokasi Data Center:**

- **Jakarta, Indonesia** (latency rendah)
- **CDN**: Cloudflare included

---

## 🎯 Checklist Hosting Rumahweb

### **Pre-Hosting:**

- [x] ✅ Beli paket hosting di Rumahweb
- [x] ✅ Setup account & cPanel access
- [ ] ❌ Clean up project (hapus venv/, .vscode/)
- [ ] ❌ Backup database lokal

### **Upload & Setup:**

- [ ] ❌ Upload folder vulnerable-shop/ ke public_html/
- [ ] ❌ Create database di cPanel
- [ ] ❌ Import database_enhanced.sql
- [ ] ❌ Update includes/config.php
- [ ] ❌ Set permissions folder uploads/

### **Post-Setup:**

- [ ] ❌ Install SSL certificate
- [ ] ❌ Test semua functionality
- [ ] ❌ Setup backup routine
- [ ] ❌ Monitor website performance

---

## 💡 Tips Sukses Hosting di Rumahweb

### **1. Pilih Paket yang Tepat**

- **Personal**: Untuk testing/development
- **Professional**: Untuk website production
- **Upgrade anytime**: Jika traffic naik

### **2. Backup Regular**

- **Files**: Via cPanel File Manager
- **Database**: Via phpMyAdmin export
- **Simpan di lokal**: Google Drive/Dropbox

### **3. Monitor Performance**

- **Uptime**: Gunakan uptime monitoring
- **Speed**: Test dengan GTmetrix
- **Security**: Regular security scan

### **4. Customer Support**

- **Bahasa Indonesia**: Full support
- **Teknis**: Programmer tersedia
- **24/7**: Emergency support

---

## 🎉 Kesimpulan

**Untuk pertanyaan Anda:**

### **Folder yang perlu diupload:**

- ✅ **HANYA** folder `vulnerable-shop/`
- ❌ **JANGAN** upload `venv/` dan `.vscode/`

### **Langkah Hosting di Rumahweb:**

1. ✅ **Beli hosting** di rumahweb.com
2. ✅ **Setup cPanel** access
3. ✅ **Upload files** via File Manager/FTP
4. ✅ **Setup database** di cPanel
5. ✅ **Update config.php**
6. ✅ **Test website**

### **Keuntungan Rumahweb:**

- 🇮🇩 **Support Indonesia** (bahasa Indonesia)
- 🏢 **Data center Jakarta** (cepat)
- 💪 **Managed hosting** (support teknis)
- 🔒 **Security included**

---

**Panduan lengkap hosting di Rumahweb** sudah siap!

**Siap mulai hosting?** Atau ada pertanyaan spesifik tentang Rumahweb? 🤔

Website Anda akan live dalam 30-60 menit setelah setup selesai! 🚀
