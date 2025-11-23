# Donat Gabin Smart Store

Aplikasi web toko online untuk donat kentang dan kue gabin dengan fitur checkout WhatsApp dan AI assistant untuk admin.

## 🚀 Fitur Utama

### Frontend (Customer)
- ✅ **Katalog Produk Mobile-Friendly** - Grid layout responsive dengan foto produk
- ✅ **Keranjang Belanja** - Local storage, tidak perlu login
- ✅ **Checkout WhatsApp** - Otomatis convert pesanan ke pesan WA
- ✅ **Filter Kategori** - Filter produk berdasarkan kategori
- ✅ **Status Stok** - Tampilan Ready/Pre-Order/Habis

### Backend (Admin)
- ✅ **Dashboard Admin** - Statistik dan overview toko
- ✅ **Kelola Produk** - CRUD produk dengan upload foto
- ✅ **AI Generator** - Generate deskripsi produk otomatis (Gemini AI)
- ✅ **Pengaturan Toko** - Nomor WA, nama toko, alamat
- ✅ **Sistem Login** - Keamanan admin panel

## 🛠️ Tech Stack

- **Backend**: PHP Native (kompatibel XAMPP)
- **Database**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3 (Tailwind), Vanilla JavaScript
- **AI**: Google Gemini API (gratis)
- **Icons**: Font Awesome 6

## 📦 Instalasi

### 1. Persiapan Database
```sql
-- Jalankan file setup_database.sql di phpMyAdmin atau MySQL CLI
mysql -u root -p < setup_database.sql
```

### 2. Konfigurasi
```php
// config/database.php - Sudah disesuaikan untuk XAMPP default
$host = 'localhost';
$dbname = 'donat_gabin_store';
$username = 'root';
$password = '';
```

### 3. Struktur Folder
```
/donat-gabin-store/
├── index.php              # Halaman utama toko
├── config/database.php     # Konfigurasi database
├── admin/                  # Panel admin
│   ├── index.php          # Dashboard
│   ├── login.php          # Login admin
│   ├── products.php       # Kelola produk
│   ├── settings.php       # Pengaturan toko
│   ├── ai_generator.php   # AI generator
│   └── js/products.js     # JavaScript admin
├── api/get_settings.php    # API untuk frontend
├── assets/js/app.js       # JavaScript frontend
├── uploads/               # Folder upload foto
└── setup_database.sql     # Schema database
```

### 4. Login Admin Default
- **Username**: `admin`
- **Password**: `password`

## ⚙️ Konfigurasi

### WhatsApp
1. Masuk ke Admin → Pengaturan
2. Isi nomor WhatsApp format: `81234567890` (tanpa +62)
3. Test dengan tombol "Test WhatsApp"

### AI Generator (Opsional)
1. Dapatkan API key gratis di [Google AI Studio](https://makersuite.google.com/app/apikey)
2. Masukkan di Admin → Pengaturan → Google Gemini API Key
3. Jika kosong, sistem akan menggunakan template otomatis

## 📱 User Flow

### Customer Journey
1. **Buka Website** → Lihat katalog produk
2. **Pilih Produk** → Klik tombol "+" untuk add to cart
3. **Lihat Keranjang** → Klik icon keranjang
4. **Checkout** → Klik "Pesan via WhatsApp"
5. **WhatsApp Terbuka** → Dengan pesan pesanan otomatis

### Admin Journey
1. **Login** → `/admin/login.php`
2. **Dashboard** → Lihat statistik dan overview
3. **Tambah Produk** → Upload foto, isi data, AI generate deskripsi
4. **Update Stok** → Toggle tersedia/habis
5. **Pengaturan** → Update nomor WA dan info toko

## 🎨 Design System

### Color Palette
- **Primary**: `#8B4513` (Donat Brown)
- **Secondary**: `#FF8C00` (Donat Orange)  
- **Accent**: `#F5E6D3` (Donat Cream)
- **Success**: `#10B981` (Green)

### Typography
- **Headings**: Tailwind default (system fonts)
- **Body**: Tailwind default
- **Icons**: Font Awesome 6

## 🔧 Customization

### Menambah Produk Template AI
Edit `admin/ai_generator.php` bagian `generateTemplateDescription()`:

```php
if (strpos($lowerName, 'keyword_baru') !== false) {
    $templates[] = "Template deskripsi untuk produk dengan keyword baru...";
}
```

### Mengubah Warna Tema
Edit konfigurasi Tailwind di setiap file HTML:

```javascript
tailwind.config = {
    theme: {
        extend: {
            colors: {
                'donat-brown': '#YOUR_COLOR',
                'donat-orange': '#YOUR_COLOR'
            }
        }
    }
}
```

## 🚨 Troubleshooting

### Database Connection Error
- Pastikan XAMPP MySQL sudah running
- Cek kredensial di `config/database.php`
- Pastikan database `donat_gabin_store` sudah dibuat

### Upload Foto Error
- Pastikan folder `uploads/` memiliki permission write (755)
- Cek setting PHP `upload_max_filesize` dan `post_max_size`

### WhatsApp Tidak Terbuka
- Pastikan format nomor benar (tanpa +62 atau 0 di depan)
- Test di device yang ada WhatsApp

### AI Generator Error
- Jika ada API key: cek koneksi internet dan validitas key
- Jika kosong: sistem otomatis pakai template (normal)

## 📄 Database Schema

### Tables
- `users` - Admin accounts
- `categories` - Product categories  
- `products` - Product catalog
- `orders` - Order history (optional)
- `order_items` - Order details
- `settings` - App configuration

### Key Features
- Foreign key constraints
- Auto timestamps
- Optimized for AI recommendations
- Prepared for analytics

## 🔒 Security

- ✅ Password hashing (PHP password_hash)
- ✅ SQL injection protection (PDO prepared statements)  
- ✅ File upload validation
- ✅ Session management
- ✅ Admin-only access control

## 🚀 Production Deployment

### Shared Hosting
1. Upload semua file via FTP
2. Import `setup_database.sql` via cPanel phpMyAdmin
3. Update `config/database.php` sesuai hosting
4. Set folder permissions: `uploads/` → 755

### VPS/Dedicated
```bash
# Nginx/Apache document root
/var/www/html/donat-gabin-store/

# Set permissions
chmod 755 uploads/
chmod 644 *.php
```

## 📞 Support

Aplikasi ini dibuat untuk memudahkan UMKM dalam berjualan online dengan fitur modern namun tetap sederhana. Jika ada pertanyaan atau butuh customization, silakan kontak developer.

---

**Made with ❤️ for Indonesian UMKM**# donatgabin-store
