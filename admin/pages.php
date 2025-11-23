<?php
require_once '../config/database.php';
require_once 'includes/security.php';

// AdminSecurity::requireLogin(); // Removed: handled by security.php auto-check

$db = new Database();
$pdo = $db->connect();

$message = '';
$messageType = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // AdminSecurity::validateCSRFToken(...); // Removed: handled by security.php auto-check
        
        $id = $_POST['id'];
        $title = $_POST['title'];
        $content = $_POST['content'];
        
        $stmt = $pdo->prepare("UPDATE pages SET title = ?, content = ? WHERE id = ?");
        $stmt->execute([$title, $content, $id]);
        
        $message = 'Halaman berhasil diperbarui!';
        $messageType = 'success';
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get all pages
$stmt = $pdo->query("SELECT * FROM pages ORDER BY id ASC");
$pages = $stmt->fetchAll();

// Get specific page for editing if requested
$editPage = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM pages WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editPage = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Halaman - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- TinyMCE -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.2/tinymce.min.js" referrerpolicy="origin"></script>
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
        
        tinymce.init({
            selector: '#content-editor',
            plugins: 'anchor autolink charmap codesample emoticons image link lists media searchreplace table visualblocks wordcount',
            toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | link image media table | align lineheight | numlist bullist indent outdent | emoticons charmap | removeformat',
            height: 500
        });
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
                <a href="pages.php" class="block px-4 py-2 bg-donat-orange">
                    <i class="fas fa-file-alt mr-2"></i> Kelola Halaman
                </a>
                <a href="knowledge_base.php" class="block px-4 py-2 hover:bg-orange-600">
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
                    <h2 class="text-2xl font-bold text-gray-800">Kelola Halaman Informasi</h2>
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

                <?php if ($editPage): ?>
                    <!-- Edit Form -->
                    <div class="bg-white rounded-lg shadow mb-6">
                        <div class="p-6 border-b flex justify-between items-center">
                            <h3 class="text-xl font-bold text-gray-800">Edit Halaman: <?php echo htmlspecialchars($editPage['title']); ?></h3>
                            <a href="pages.php" class="text-gray-500 hover:text-gray-700">
                                <i class="fas fa-times"></i> Batal
                            </a>
                        </div>
                        <form method="POST" class="p-6">
                            <input type="hidden" name="csrf_token" value="<?php echo AdminSecurity::getCSRFToken(); ?>">
                            <input type="hidden" name="id" value="<?php echo $editPage['id']; ?>">
                            
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Judul Halaman</label>
                                <input type="text" name="title" required
                                       value="<?php echo htmlspecialchars($editPage['title']); ?>"
                                       class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-donat-orange focus:border-donat-orange">
                            </div>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Konten</label>
                                <textarea id="content-editor" name="content"><?php echo htmlspecialchars($editPage['content']); ?></textarea>
                            </div>
                            
                            <div class="flex justify-end">
                                <button type="submit" class="bg-donat-orange hover:bg-orange-600 text-white font-bold py-2 px-6 rounded-lg transition-all">
                                    <i class="fas fa-save mr-2"></i>
                                    Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- Pages List -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <?php foreach ($pages as $page): ?>
                        <div class="bg-white rounded-lg shadow hover:shadow-md transition-shadow p-6">
                            <div class="flex justify-between items-start mb-4">
                                <div>
                                    <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($page['title']); ?></h3>
                                    <p class="text-sm text-gray-500">Slug: <?php echo htmlspecialchars($page['slug']); ?></p>
                                </div>
                                <a href="?edit=<?php echo $page['id']; ?>" class="bg-blue-100 text-blue-600 hover:bg-blue-200 px-3 py-1 rounded-lg text-sm font-medium transition-colors">
                                    <i class="fas fa-edit mr-1"></i> Edit
                                </a>
                            </div>
                            <div class="text-gray-600 text-sm line-clamp-3 mb-4">
                                <?php echo strip_tags($page['content']); ?>
                            </div>
                            <div class="text-xs text-gray-400">
                                Terakhir update: <?php echo date('d M Y H:i', strtotime($page['updated_at'])); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
</body>
</html>
