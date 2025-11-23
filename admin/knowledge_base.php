<?php
// Include security middleware
require_once 'includes/security.php';
require_once '../config/database.php';

$db = new Database();
$pdo = $db->connect();

$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $id = $_POST['id'] ?? null;
        $category = $_POST['category'];
        $question = $_POST['question'];
        $answer = $_POST['answer'];
        $keywords = $_POST['keywords'];
        $priority = (int)$_POST['priority'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        try {
            if ($action === 'add') {
                $stmt = $pdo->prepare("
                    INSERT INTO knowledge_base (category, question, answer, keywords, priority, is_active) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$category, $question, $answer, $keywords, $priority, $is_active]);
                $message = 'Knowledge Base berhasil ditambahkan!';
            } else {
                $stmt = $pdo->prepare("
                    UPDATE knowledge_base 
                    SET category = ?, question = ?, answer = ?, keywords = ?, priority = ?, is_active = ?
                    WHERE id = ?
                ");
                $stmt->execute([$category, $question, $answer, $keywords, $priority, $is_active, $id]);
                $message = 'Knowledge Base berhasil diupdate!';
            }
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
    
    if ($action === 'delete') {
        $id = $_POST['id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM knowledge_base WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Knowledge Base berhasil dihapus!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get filter parameters
$searchQuery = $_GET['search'] ?? '';
$categoryFilter = $_GET['category'] ?? 'all';

// Build query with search and filters
$whereClause = "WHERE 1=1";
$params = [];

if (!empty($searchQuery)) {
    $whereClause .= " AND (question LIKE ? OR answer LIKE ? OR keywords LIKE ?)";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
}

if ($categoryFilter !== 'all') {
    $whereClause .= " AND category = ?";
    $params[] = $categoryFilter;
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Get total count for pagination
$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM knowledge_base $whereClause");
$totalStmt->execute($params);
$totalKB = $totalStmt->fetchColumn();
$totalPages = ceil($totalKB / $limit);

// Get knowledge base entries with pagination
$kbStmt = $pdo->prepare("
    SELECT * FROM knowledge_base 
    $whereClause
    ORDER BY priority DESC, category, question
    LIMIT $limit OFFSET $offset
");
$kbStmt->execute($params);
$knowledgeBase = $kbStmt->fetchAll();

// Get categories for filter
$categories = $pdo->query("SELECT DISTINCT category FROM knowledge_base ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Knowledge Base Inem - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'donat-brown': '#8B4513',
                        'donat-cream': '#F5E6D3',
                        'donat-orange': '#FF8C00'
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-100">
    
    <!-- Sidebar -->
    <div class="flex h-screen">
        <div class="w-64 bg-donat-brown text-white">
            <div class="p-4">
                <h1 class="text-xl font-bold flex items-center">
                    <i class="fas fa-cookie-bite mr-2"></i>
                    Admin Panel
                </h1>
            </div>
            
            <nav class="mt-8">
                <a href="index.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-dashboard mr-2"></i> Dashboard
                </a>
                <a href="products.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-cookie mr-2"></i> Kelola Produk
                </a>
                <a href="categories.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-tags mr-2"></i> Kategori
                </a>
                <a href="orders.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-shopping-bag mr-2"></i> Pesanan
                </a>
                <a href="pages.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-file-alt mr-2"></i> Kelola Halaman
                </a>
                <a href="knowledge_base.php" class="block px-4 py-2 bg-donat-orange">
                    <i class="fas fa-brain mr-2"></i> Knowledge Base Inem
                </a>
                <a href="settings.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-cog mr-2"></i> Pengaturan
                </a>
                <hr class="my-4 border-orange-600">
                <a href="profile.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-user-circle mr-2"></i> Profil Saya
                </a>
                <a href="../index.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-external-link-alt mr-2"></i> Lihat Toko
                </a>
                <a href="logout.php" class="block px-4 py-2 hover:bg-red-600">
                    <i class="fas fa-sign-out-alt mr-2"></i> Logout
                </a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <!-- Header -->
            <header class="bg-white shadow p-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-2xl font-bold text-gray-800">
                        <i class="fas fa-brain mr-2 text-purple-600"></i>
                        Knowledge Base Inem
                    </h2>
                    <button id="addKBBtn" class="bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded-lg">
                        <i class="fas fa-plus mr-2"></i> Tambah Pengetahuan
                    </button>
                </div>
            </header>
            
            <!-- Content -->
            <main class="p-6">
                <!-- Message -->
                <?php if ($message): ?>
                <div class="mb-6 p-4 rounded-lg <?php echo $messageType === 'success' ? 'bg-green-100 border border-green-400 text-green-700' : 'bg-red-100 border border-red-400 text-red-700'; ?>">
                    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?> mr-2"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
                <?php endif; ?>
                
                <!-- Info Card -->
                <div class="bg-gradient-to-r from-purple-50 to-pink-50 border border-purple-200 rounded-lg p-6 mb-6">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <i class="fas fa-lightbulb text-purple-600 text-2xl"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-purple-800 mb-2">
                                Tingkatkan Kecerdasan Inem!
                            </h3>
                            <p class="text-purple-700 text-sm">
                                Tambahkan pengetahuan baru untuk Inem agar bisa menjawab pertanyaan customer dengan lebih pintar. 
                                Semakin banyak knowledge base, semakin pintar Inem melayani customer! 🧠✨
                            </p>
                            <div class="mt-3 grid grid-cols-2 md:grid-cols-4 gap-4 text-xs">
                                <div class="bg-white rounded-lg p-2 border border-purple-200">
                                    <i class="fas fa-store text-purple-600"></i>
                                    <span class="ml-1 text-purple-800">Info Toko</span>
                                </div>
                                <div class="bg-white rounded-lg p-2 border border-purple-200">
                                    <i class="fas fa-cookie text-purple-600"></i>
                                    <span class="ml-1 text-purple-800">Info Produk</span>
                                </div>
                                <div class="bg-white rounded-lg p-2 border border-purple-200">
                                    <i class="fas fa-question text-purple-600"></i>
                                    <span class="ml-1 text-purple-800">FAQ</span>
                                </div>
                                <div class="bg-white rounded-lg p-2 border border-purple-200">
                                    <i class="fas fa-heart text-purple-600"></i>
                                    <span class="ml-1 text-purple-800">Tips & Saran</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Search and Filters -->
                <div class="bg-white rounded-lg shadow p-6 mb-6">
                    <form method="GET" class="flex flex-wrap gap-4 items-end">
                        <div class="flex-1 min-w-64">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Pencarian</label>
                            <div class="relative">
                                <input type="text" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>" 
                                       placeholder="Cari pertanyaan, jawaban, atau keywords..."
                                       class="w-full border border-gray-300 rounded-lg pl-10 pr-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-search text-gray-400"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Kategori</label>
                            <select name="category" class="border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500">
                                <option value="all" <?php echo $categoryFilter === 'all' ? 'selected' : ''; ?>>Semua Kategori</option>
                                <?php foreach($categories as $category): ?>
                                <option value="<?php echo htmlspecialchars($category); ?>" <?php echo $categoryFilter === $category ? 'selected' : ''; ?>>
                                    <?php echo ucfirst(str_replace('_', ' ', $category)); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="flex space-x-2">
                            <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg">
                                <i class="fas fa-filter mr-2"></i> Filter
                            </button>
                            <a href="knowledge_base.php" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg">
                                <i class="fas fa-times mr-2"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Knowledge Base Table -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="p-6 border-b">
                        <h3 class="text-xl font-bold text-gray-800">Daftar Pengetahuan Inem</h3>
                        <p class="text-sm text-gray-600 mt-1">Total: <?php echo $totalKB; ?> pengetahuan</p>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kategori</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pertanyaan</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jawaban</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Keywords</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Priority</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($knowledgeBase)): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                        <i class="fas fa-brain text-4xl mb-4 text-gray-300"></i>
                                        <p class="text-lg">Belum ada knowledge base</p>
                                        <p class="text-sm">Mulai tambah pengetahuan untuk Inem!</p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach($knowledgeBase as $kb): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4">
                                            <span class="inline-flex px-2 text-xs font-semibold rounded-full bg-purple-100 text-purple-800">
                                                <?php echo ucfirst(str_replace('_', ' ', $kb['category'])); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-medium text-gray-900 max-w-xs">
                                                <?php echo htmlspecialchars(substr($kb['question'], 0, 60)); ?>
                                                <?php if (strlen($kb['question']) > 60): ?>...<?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm text-gray-700 max-w-xs">
                                                <?php echo htmlspecialchars(substr($kb['answer'], 0, 80)); ?>
                                                <?php if (strlen($kb['answer']) > 80): ?>...<?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-xs text-gray-600">
                                                <?php 
                                                $keywords = array_slice(explode(',', $kb['keywords']), 0, 3);
                                                foreach($keywords as $keyword): ?>
                                                    <span class="inline-block bg-gray-100 rounded px-2 py-1 mr-1 mb-1"><?php echo trim($keyword); ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="text-sm font-medium <?php echo $kb['priority'] >= 3 ? 'text-red-600' : ($kb['priority'] == 2 ? 'text-yellow-600' : 'text-green-600'); ?>">
                                                <?php echo $kb['priority']; ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex px-2 text-xs font-semibold rounded-full <?php echo $kb['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                <?php echo $kb['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm font-medium">
                                            <button class="edit-kb text-indigo-600 hover:text-indigo-900 mr-3" 
                                                    data-kb='<?php echo json_encode($kb); ?>'>
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <form method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus knowledge base ini?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $kb['id']; ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo AdminSecurity::getCSRFToken(); ?>">
                                                <button type="submit" class="text-red-600 hover:text-red-900">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="bg-gray-50 px-6 py-3 border-t">
                        <div class="flex items-center justify-between">
                            <div class="text-sm text-gray-500">
                                Menampilkan <?php echo ($page - 1) * $limit + 1; ?> sampai <?php echo min($page * $limit, $totalKB); ?> dari <?php echo $totalKB; ?> knowledge base
                            </div>
                            <div class="flex space-x-1">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($searchQuery); ?>&category=<?php echo $categoryFilter; ?>"
                                       class="px-3 py-1 text-sm bg-white text-gray-700 hover:bg-gray-100 border rounded">
                                        « Previous
                                    </a>
                                <?php endif; ?>
                                
                                <?php for($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($searchQuery); ?>&category=<?php echo $categoryFilter; ?>"
                                       class="px-3 py-1 text-sm <?php echo $i === $page ? 'bg-purple-500 text-white' : 'bg-white text-gray-700 hover:bg-gray-100'; ?> border rounded">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($searchQuery); ?>&category=<?php echo $categoryFilter; ?>"
                                       class="px-3 py-1 text-sm bg-white text-gray-700 hover:bg-gray-100 border rounded">
                                        Next »
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Knowledge Base Modal -->
    <div id="kbModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg max-w-2xl w-full max-h-screen overflow-y-auto">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h3 id="modalTitle" class="text-xl font-bold text-gray-800">
                            <i class="fas fa-brain mr-2 text-purple-600"></i>
                            Tambah Pengetahuan Inem
                        </h3>
                        <button id="closeModal" class="text-gray-500 hover:text-gray-700">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                    
                    <form id="kbForm" method="POST">
                        <input type="hidden" id="action" name="action" value="add">
                        <input type="hidden" id="kbId" name="id" value="">
                        <input type="hidden" name="csrf_token" value="<?php echo AdminSecurity::getCSRFToken(); ?>">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Left Column -->
                            <div>
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Kategori</label>
                                    <select id="kbCategory" name="category" required
                                            class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500">
                                        <option value="">Pilih Kategori</option>
                                        <option value="toko_info">Info Toko</option>
                                        <option value="produk_info">Info Produk</option>
                                        <option value="pesanan">Pesanan & Order</option>
                                        <option value="pembayaran">Pembayaran</option>
                                        <option value="delivery">Pengiriman</option>
                                        <option value="promo">Promo & Diskon</option>
                                        <option value="alergi">Alergi & Kesehatan</option>
                                        <option value="faq">FAQ Umum</option>
                                    </select>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Priority Level</label>
                                    <select id="kbPriority" name="priority" required
                                            class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500">
                                        <option value="1">1 - Low (Informasi umum)</option>
                                        <option value="2" selected>2 - Medium (Informasi penting)</option>
                                        <option value="3">3 - High (Informasi kritis)</option>
                                    </select>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="flex items-center">
                                        <input type="checkbox" id="kbActive" name="is_active" class="mr-2" checked>
                                        <span class="text-sm font-medium text-gray-700">Aktifkan Knowledge Base</span>
                                    </label>
                                </div>
                            </div>
                            
                            <!-- Right Column -->
                            <div>
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Pertanyaan</label>
                                    <textarea id="kbQuestion" name="question" rows="3" required
                                              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500"
                                              placeholder="Contoh: Jam buka toko berapa?"></textarea>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Keywords (pisahkan dengan koma)</label>
                                    <input type="text" id="kbKeywords" name="keywords" required
                                           class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500"
                                           placeholder="jam buka, waktu operasional, buka tutup">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Jawaban Inem</label>
                            <textarea id="kbAnswer" name="answer" rows="4" required
                                      class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-purple-500 focus:border-purple-500"
                                      placeholder="Toko kami buka setiap hari dari jam 07:00 - 21:00 WIB kakak! 😊"></textarea>
                            <p class="text-xs text-gray-500 mt-1">Tips: Gunakan gaya bahasa yang ramah dan emoji untuk membuat Inem lebih personal!</p>
                        </div>
                        
                        <div class="flex justify-end space-x-4">
                            <button type="button" id="cancelBtn" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                                Batal
                            </button>
                            <button type="submit" class="px-6 py-2 bg-purple-500 hover:bg-purple-600 text-white rounded-lg">
                                <i class="fas fa-save mr-2"></i> Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="js/knowledge_base.js"></script>
</body>
</html>