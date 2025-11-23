// require_once 'config/database.php';

// $db = new Database();
// $pdo = $db->connect();

try {
    $host = '127.0.0.1';
    $dbname = 'donat_gabin_store';
    $username = 'root';
    $password = '';

    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    // Create pages table
    $sql = "CREATE TABLE IF NOT EXISTS pages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(50) NOT NULL UNIQUE,
        title VARCHAR(255) NOT NULL,
        content TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "Table 'pages' created successfully.<br>";

    // Seed data
    $pages = [
        'about' => [
            'title' => 'Tentang Kami',
            'content' => '
            <div class="space-y-6 text-gray-600 leading-relaxed">
                <div class="aspect-video rounded-2xl overflow-hidden shadow-lg mb-8">
                    <img src="https://images.unsplash.com/photo-1516919549054-e08258825f80?q=80&w=1000&auto=format&fit=crop" alt="Dapur Donat Gabin" class="w-full h-full object-cover">
                </div>
                <p class="text-lg">
                    Selamat datang di <span class="font-bold text-brand-primary">Donat Gabin Smart</span>!
                </p>
                <p>
                    Kami adalah usaha kuliner rumahan yang berdedikasi untuk menghadirkan kelezatan donat kentang klasik dan kue gabin premium ke meja Anda. Berawal dari resep keluarga yang diwariskan turun-temurun, kami memadukan cita rasa tradisional dengan sentuhan modern.
                </p>
                <h3 class="text-xl font-bold text-gray-800 mt-6">Komitmen Kami</h3>
                <ul class="list-disc pl-5 space-y-2">
                    <li><strong>Bahan Premium:</strong> Kami hanya menggunakan bahan-bahan berkualitas tinggi, tanpa pengawet buatan.</li>
                    <li><strong>Fresh Made:</strong> Setiap pesanan dibuat segar setiap hari (made by order) untuk menjamin kualitas terbaik.</li>
                    <li><strong>Higienis:</strong> Proses produksi dilakukan dengan standar kebersihan yang ketat.</li>
                </ul>
                <p>
                    Terima kasih telah mempercayakan camilan spesial Anda kepada kami. Kepuasan Anda adalah kebahagiaan kami!
                </p>
            </div>'
        ],
        'order' => [
            'title' => 'Cara Pemesanan',
            'content' => '
            <div class="space-y-8">
                <div class="flex flex-col md:flex-row gap-6 items-start">
                    <div class="w-12 h-12 bg-brand-primary text-white rounded-full flex items-center justify-center flex-shrink-0 text-xl font-bold">1</div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-800 mb-2">Pilih Menu Favorit</h3>
                        <p class="text-gray-600">Jelajahi katalog kami di halaman utama. Klik tombol <span class="inline-block px-2 py-1 bg-brand-primary text-white text-xs rounded">+</span> untuk menambahkan produk ke keranjang belanja Anda.</p>
                    </div>
                </div>

                <div class="flex flex-col md:flex-row gap-6 items-start">
                    <div class="w-12 h-12 bg-brand-primary text-white rounded-full flex items-center justify-center flex-shrink-0 text-xl font-bold">2</div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-800 mb-2">Cek Keranjang</h3>
                        <p class="text-gray-600">Klik ikon keranjang di pojok kanan atas. Periksa kembali pesanan Anda, Anda bisa menambah atau mengurangi jumlah item sesuai keinginan.</p>
                    </div>
                </div>

                <div class="flex flex-col md:flex-row gap-6 items-start">
                    <div class="w-12 h-12 bg-brand-primary text-white rounded-full flex items-center justify-center flex-shrink-0 text-xl font-bold">3</div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-800 mb-2">Checkout via WhatsApp</h3>
                        <p class="text-gray-600">Klik tombol "Checkout WhatsApp". Anda akan diarahkan ke aplikasi WhatsApp dengan format pesan yang sudah terisi otomatis. Kirim pesan tersebut ke admin kami.</p>
                    </div>
                </div>

                <div class="flex flex-col md:flex-row gap-6 items-start">
                    <div class="w-12 h-12 bg-brand-primary text-white rounded-full flex items-center justify-center flex-shrink-0 text-xl font-bold">4</div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-800 mb-2">Pembayaran & Konfirmasi</h3>
                        <p class="text-gray-600">Admin kami akan mengonfirmasi total harga termasuk ongkos kirim (jika ada). Lakukan pembayaran sesuai instruksi admin, dan pesanan Anda akan segera diproses!</p>
                    </div>
                </div>
            </div>'
        ],
        'shipping' => [
            'title' => 'Info Pengiriman',
            'content' => '
            <div class="space-y-6 text-gray-600">
                <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6">
                    <p class="font-medium text-blue-700">Kami melayani pengiriman setiap hari mulai pukul 09.00 - 17.00 WIB.</p>
                </div>

                <h3 class="text-xl font-bold text-gray-800">Area Pengiriman</h3>
                <p>Saat ini kami melayani pengiriman untuk area:</p>
                <ul class="list-disc pl-5 space-y-1">
                    <li>Kota Malang</li>
                    <li>Kabupaten Malang (Area tertentu)</li>
                    <li>Batu</li>
                </ul>

                <h3 class="text-xl font-bold text-gray-800 mt-6">Metode Pengiriman</h3>
                <div class="grid md:grid-cols-2 gap-4 mt-4">
                    <div class="border rounded-xl p-4 hover:shadow-md transition-shadow">
                        <h4 class="font-bold text-brand-primary mb-2"><i class="fas fa-motorcycle mr-2"></i>Instant Courier</h4>
                        <p class="text-sm">Pengiriman menggunakan GoSend / GrabExpress. Tarif menyesuaikan aplikasi.</p>
                    </div>
                    <div class="border rounded-xl p-4 hover:shadow-md transition-shadow">
                        <h4 class="font-bold text-brand-primary mb-2"><i class="fas fa-box mr-2"></i>Kurir Toko</h4>
                        <p class="text-sm">Khusus area terdekat (radius 3km) bisa menggunakan kurir toko kami dengan tarif flat Rp 10.000.</p>
                    </div>
                </div>

                <h3 class="text-xl font-bold text-gray-800 mt-6">Kebijakan Pengiriman</h3>
                <ul class="list-disc pl-5 space-y-2">
                    <li>Pesanan akan dikirim setelah pembayaran terkonfirmasi lunas.</li>
                    <li>Untuk produk <strong>Pre-Order</strong>, pengiriman dilakukan sesuai jadwal yang disepakati.</li>
                    <li>Kerusakan produk akibat kelalaian kurir pihak ketiga (ojol) di luar tanggung jawab kami, namun kami selalu memastikan packing aman (double safety).</li>
                </ul>
            </div>'
        ],
        'faq' => [
            'title' => 'FAQ (Tanya Jawab)',
            'content' => '
            <div class="space-y-4">
                <div class="border border-gray-200 rounded-xl overflow-hidden">
                    <button class="w-full px-6 py-4 text-left bg-gray-50 hover:bg-gray-100 font-bold text-gray-800 flex justify-between items-center focus:outline-none" onclick="this.nextElementSibling.classList.toggle(\'hidden\')">
                        <span>Apakah produk Donat Gabin halal?</span>
                        <i class="fas fa-chevron-down text-sm text-gray-500"></i>
                    </button>
                    <div class="hidden px-6 py-4 bg-white text-gray-600 border-t border-gray-200">
                        Insya Allah 100% Halal. Kami hanya menggunakan bahan-bahan yang bersertifikat halal dan tidak menggunakan bahan yang meragukan.
                    </div>
                </div>

                <div class="border border-gray-200 rounded-xl overflow-hidden">
                    <button class="w-full px-6 py-4 text-left bg-gray-50 hover:bg-gray-100 font-bold text-gray-800 flex justify-between items-center focus:outline-none" onclick="this.nextElementSibling.classList.toggle(\'hidden\')">
                        <span>Berapa lama donat kentang bisa bertahan?</span>
                        <i class="fas fa-chevron-down text-sm text-gray-500"></i>
                    </button>
                    <div class="hidden px-6 py-4 bg-white text-gray-600 border-t border-gray-200">
                        Donat kentang kami paling nikmat disantap di hari yang sama. Namun bisa bertahan hingga 2 hari di suhu ruang dalam wadah tertutup, atau 3-4 hari di dalam kulkas (hangatkan sebentar sebelum dimakan).
                    </div>
                </div>

                <div class="border border-gray-200 rounded-xl overflow-hidden">
                    <button class="w-full px-6 py-4 text-left bg-gray-50 hover:bg-gray-100 font-bold text-gray-800 flex justify-between items-center focus:outline-none" onclick="this.nextElementSibling.classList.toggle(\'hidden\')">
                        <span>Apakah bisa request topping khusus?</span>
                        <i class="fas fa-chevron-down text-sm text-gray-500"></i>
                    </button>
                    <div class="hidden px-6 py-4 bg-white text-gray-600 border-t border-gray-200">
                        Tentu bisa! Silakan hubungi admin kami via WhatsApp untuk konsultasi topping custom untuk acara spesial seperti ulang tahun atau hantaran.
                    </div>
                </div>

                <div class="border border-gray-200 rounded-xl overflow-hidden">
                    <button class="w-full px-6 py-4 text-left bg-gray-50 hover:bg-gray-100 font-bold text-gray-800 flex justify-between items-center focus:outline-none" onclick="this.nextElementSibling.classList.toggle(\'hidden\')">
                        <span>Apakah ada minimal order?</span>
                        <i class="fas fa-chevron-down text-sm text-gray-500"></i>
                    </button>
                    <div class="hidden px-6 py-4 bg-white text-gray-600 border-t border-gray-200">
                        Tidak ada minimal order untuk pembelian menu reguler. Anda bisa beli satuan!
                    </div>
                </div>

                <div class="border border-gray-200 rounded-xl overflow-hidden">
                    <button class="w-full px-6 py-4 text-left bg-gray-50 hover:bg-gray-100 font-bold text-gray-800 flex justify-between items-center focus:outline-none" onclick="this.nextElementSibling.classList.toggle(\'hidden\')">
                        <span>Bagaimana cara jadi reseller?</span>
                        <i class="fas fa-chevron-down text-sm text-gray-500"></i>
                    </button>
                    <div class="hidden px-6 py-4 bg-white text-gray-600 border-t border-gray-200">
                        Kami membuka peluang kemitraan! Silakan chat admin WhatsApp kami dan ketik "INFO RESELLER" untuk detail paket kemitraan.
                    </div>
                </div>
            </div>'
        ]
    ];

    $stmt = $pdo->prepare("INSERT INTO pages (slug, title, content) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE title = ?, content = ?");
    
    foreach ($pages as $slug => $data) {
        $stmt->execute([$slug, $data['title'], $data['content'], $data['title'], $data['content']]);
        echo "Page '$slug' seeded/updated.<br>";
    }

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
