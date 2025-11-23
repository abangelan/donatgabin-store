-- Setup Database untuk Donat Gabin Smart Store
CREATE DATABASE IF NOT EXISTS donat_gabin_store;
USE donat_gabin_store;

-- 1. Tabel Users (Untuk Login Admin)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'customer') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Tabel Kategori
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(50) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Tabel Produk (Inti Aplikasi)
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    image_url VARCHAR(255),
    is_available TINYINT(1) DEFAULT 1,
    is_preorder TINYINT(1) DEFAULT 0,
    ai_tags VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- 4. Tabel Orders (Untuk tracking penjualan)
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100),
    customer_phone VARCHAR(20),
    customer_address TEXT,
    total_amount DECIMAL(10, 2),
    status ENUM('pending', 'paid', 'completed', 'cancelled') DEFAULT 'pending',
    delivery_type ENUM('pickup', 'delivery') DEFAULT 'pickup',
    order_date DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 5. Tabel Order Items
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    quantity INT NOT NULL,
    price_at_time DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- 6. Tabel Settings (Untuk nomor WA dll)
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) NOT NULL UNIQUE,
    setting_value TEXT,
    description VARCHAR(255)
);

-- INSERT DATA AWAL
INSERT INTO categories (name, slug, description) VALUES 
('Donat Kentang', 'donat-kentang', 'Donat kentang lezat dengan berbagai varian rasa'),
('Kue Gabin', 'kue-gabin', 'Kue gabin tradisional dengan cita rasa modern'),
('Paket Hemat', 'paket-hemat', 'Paket kombinasi donat dan gabin dengan harga spesial');

INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
-- Password default: password

INSERT INTO settings (setting_key, setting_value, description) VALUES 
('whatsapp_number', '6281234567890', 'Nomor WhatsApp untuk penerimaan pesanan'),
('store_name', 'Donat Gabin Smart', 'Nama toko'),
('store_address', 'Jl. Contoh No. 123, Kota', 'Alamat toko'),
('gemini_api_key', '', 'API Key untuk Google Gemini AI'),
('chatbot_avatar', 'chatbot-avatar.jpg', 'Foto avatar untuk chatbot Inem'),
('chatbot_name', 'Inem', 'Nama chatbot pelayan toko');

-- INSERT PRODUK CONTOH
INSERT INTO products (category_id, name, description, price, image_url, ai_tags) VALUES 
(1, 'Donat Coklat Kentang', 'Donat kentang lembut dengan topping coklat yang lezat', 8000, 'donat-coklat.jpg', 'coklat,manis,kentang,anak-anak'),
(1, 'Donat Keju Kentang', 'Donat kentang dengan taburan keju yang melimpah', 9000, 'donat-keju.jpg', 'keju,gurih,kentang,favorit'),
(1, 'Donat Strawberry', 'Donat kentang dengan glaze strawberry segar', 8500, 'donat-strawberry.jpg', 'strawberry,segar,manis,warna-pink'),
(2, 'Gabin Fla Vanilla', 'Kue gabin lembut dengan isian fla vanilla yang creamy', 12000, 'gabin-vanilla.jpg', 'vanilla,creamy,lembut,premium'),
(2, 'Gabin Coklat Keju', 'Gabin dengan perpaduan coklat dan keju yang sempurna', 13000, 'gabin-coklat-keju.jpg', 'coklat,keju,premium,favorit'),
(3, 'Paket Keluarga', '6 Donat + 2 Gabin - Hemat untuk keluarga', 45000, 'paket-keluarga.jpg', 'hemat,keluarga,lengkap,ekonomis');

-- 7. Tabel Knowledge Base (Untuk Chatbot AI Inem)
CREATE TABLE knowledge_base (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(50) NOT NULL,
    question TEXT NOT NULL,
    answer TEXT NOT NULL,
    keywords TEXT NOT NULL,
    priority INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 8. Tabel Chatbot Analytics (Untuk tracking performa chatbot)
CREATE TABLE chatbot_analytics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(100),
    intent_detected VARCHAR(50),
    question_asked TEXT,
    answer_given TEXT,
    response_time_ms INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 9. Tabel Conversation Memory (Untuk menyimpan preferensi customer)
CREATE TABLE conversation_memory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(100) UNIQUE,
    customer_info TEXT,
    conversation_history TEXT,
    preferences TEXT,
    last_interaction TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- INSERT KNOWLEDGE BASE DATA
INSERT INTO knowledge_base (category, question, answer, keywords, priority, is_active) VALUES 
('Produk', 'Apa itu Gabin?', '🧁 Gabin itu kue tradisional Indonesia yang super lembut kakak! Bentuknya seperti cupcake tapi isiannya ada fla vanilla atau coklat yang creamy banget. Teksturnya empuk, manis pas di lidah, dan nggak bikin eneg. Beda sama donat yang pakai kentang, gabin ini pakai adonan khusus dengan teknik traditional. Must try banget! ✨', 'gabin,kue gabin,apa itu gabin,gabin apa,explain gabin', 10, 1),
('Produk', 'Bahan-bahan apa yang digunakan?', '🍩 Donat kami menggunakan bahan-bahan premium kakak: kentang segar (bukan instan!), tepung terigu berkualitas tinggi, telur kampung, ragi aktif, gula pasir, dan minyak sayur. Semua bahan halal, higienis, dan fresh made daily! No pengawet artificial ya 👨‍🍳✨', 'bahan,ingredients,terbuat dari,komposisi,recipe', 9, 1),
('Keamanan', 'Aman untuk alergi tidak?', '⚠️ Untuk keamanan kakak, produk kami mengandung: Telur, Susu, dan Gluten. Kalau ada alergi khusus seperti kacang, seafood, dll, mohon inform sebelum pesan ya! Kami bisa carikan alternatif atau modify resep yang aman untuk kakak 🙏', 'alergi,allergen,aman,halal,allergy', 8, 1),
('Operasional', 'Jam buka toko?', '🕐 Toko kami buka setiap hari: Senin-Jumat: 07:00-21:00 WIB, Weekend: 07:00-22:00 WIB. Kalau weekend biasanya lebih ramai, jadi mungkin perlu antri dikit ya kakak! Atau bisa pre-order untuk avoid antrian 😊', 'jam buka,jam operasional,buka jam berapa,tutup jam berapa,open hours', 7, 1),
('Pemesanan', 'Bagaimana cara memesan?', '📱 Cara pesan super mudah kakak! Pilih produk di website → klik ''+'' → masuk keranjang → checkout via WhatsApp. Otomatis ke nomor kami dengan format pesanan yang rapi! Atau mau Inem bantu pilihkan menu? 😊', 'cara pesan,cara order,gimana pesan,how to order,beli gimana', 9, 1),
('Harga', 'Berapa harga produknya?', '💰 Harga produk kami sangat terjangkau kakak! Donat mulai dari Rp 8.000, Gabin mulai dari Rp 12.000. Ada juga paket hemat yang lebih ekonomis! Mau lihat menu lengkap dengan harga? 😊', 'harga,price,berapa,murah,mahal', 8, 1),
('Rekomendasi', 'Produk apa yang paling enak?', '⭐ Rekomendasi Inem hari ini: Donat Coklat Kentang (best seller!), Gabin Fla Vanilla (premium choice), atau Paket Hemat (value for money). Semuanya fresh made dan enak banget! Mau yang mana kakak? 😋', 'rekomendasi,recommend,enak,best seller,favorit,populer,laris', 10, 1),
('Lokasi', 'Dimana lokasi tokonya?', '📍 Alamat toko kami: [ALAMAT_TOKO]. Bisa datang langsung atau pesan via WhatsApp untuk delivery ya kakak! 😊', 'alamat,lokasi,dimana,address,tempat', 7, 1);