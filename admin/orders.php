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
    
    if ($action === 'add_order') {
        $customer_name = $_POST['customer_name'];
        $customer_phone = $_POST['customer_phone'];
        $customer_address = $_POST['customer_address'] ?? '';
        $delivery_type = $_POST['delivery_type'];
        $total_amount = $_POST['total_amount'];
        $status = $_POST['status'] ?? 'pending';
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO orders (customer_name, customer_phone, customer_address, total_amount, status, delivery_type) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$customer_name, $customer_phone, $customer_address, $total_amount, $status, $delivery_type]);
            
            $message = 'Pesanan berhasil ditambahkan!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
    
    if ($action === 'update_status') {
        $id = $_POST['id'];
        $status = $_POST['status'];
        
        try {
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
            
            $message = 'Status pesanan berhasil diupdate!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
    
    if ($action === 'delete') {
        $id = $_POST['id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
            $stmt->execute([$id]);
            
            $message = 'Pesanan berhasil dihapus!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get filter parameters
$statusFilter = $_GET['status'] ?? 'all';
$dateFilter = $_GET['date'] ?? '';

// Build query
$whereClause = "WHERE 1=1";
$params = [];

if ($statusFilter !== 'all') {
    $whereClause .= " AND status = ?";
    $params[] = $statusFilter;
}

if ($dateFilter) {
    $whereClause .= " AND DATE(order_date) = ?";
    $params[] = $dateFilter;
}

// Get orders with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$orders = $pdo->prepare("
    SELECT * FROM orders 
    $whereClause 
    ORDER BY order_date DESC 
    LIMIT $limit OFFSET $offset
");
$orders->execute($params);
$orders = $orders->fetchAll();

// Get total count for pagination
$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM orders $whereClause");
$totalStmt->execute($params);
$totalOrders = $totalStmt->fetchColumn();
$totalPages = ceil($totalOrders / $limit);

// Get statistics
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'pending' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
    'completed' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'completed'")->fetchColumn(),
    'total_revenue' => $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'completed'")->fetchColumn()
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pesanan - Admin Dashboard</title>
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
                <a href="orders.php" class="block px-4 py-2 bg-donat-orange">
                    <i class="fas fa-shopping-bag mr-2"></i> Pesanan
                </a>
                <a href="pages.php" class="block px-4 py-2 hover:bg-orange-600">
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
                    <h2 class="text-2xl font-bold text-gray-800">Kelola Pesanan</h2>
                    <button id="addOrderBtn" class="bg-donat-orange hover:bg-orange-600 text-white px-4 py-2 rounded-lg">
                        <i class="fas fa-plus mr-2"></i> Tambah Pesanan Manual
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
                
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                                <i class="fas fa-shopping-bag text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-sm font-medium text-gray-500">Total Pesanan</h3>
                                <p class="text-2xl font-bold text-gray-900"><?php echo $stats['total']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                                <i class="fas fa-clock text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-sm font-medium text-gray-500">Pending</h3>
                                <p class="text-2xl font-bold text-gray-900"><?php echo $stats['pending']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-green-100 text-green-600">
                                <i class="fas fa-check-circle text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-sm font-medium text-gray-500">Selesai</h3>
                                <p class="text-2xl font-bold text-gray-900"><?php echo $stats['completed']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                                <i class="fas fa-money-bill-wave text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-sm font-medium text-gray-500">Total Pendapatan</h3>
                                <p class="text-lg font-bold text-gray-900">Rp <?php echo number_format($stats['total_revenue'], 0, ',', '.'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="bg-white rounded-lg shadow p-6 mb-6">
                    <form method="GET" class="flex flex-wrap gap-4 items-end">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Filter Status</label>
                            <select name="status" class="border border-gray-300 rounded-lg px-3 py-2">
                                <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                                <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="paid" <?php echo $statusFilter === 'paid' ? 'selected' : ''; ?>>Dibayar</option>
                                <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>Selesai</option>
                                <option value="cancelled" <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>Dibatalkan</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Filter Tanggal</label>
                            <input type="date" name="date" value="<?php echo htmlspecialchars($dateFilter); ?>" 
                                   class="border border-gray-300 rounded-lg px-3 py-2">
                        </div>
                        
                        <div>
                            <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg">
                                <i class="fas fa-filter mr-2"></i> Filter
                            </button>
                            <a href="orders.php" class="ml-2 bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg">
                                <i class="fas fa-times mr-2"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Orders Table -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="p-6 border-b">
                        <h3 class="text-xl font-bold text-gray-800">Daftar Pesanan</h3>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($orders)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                        <i class="fas fa-inbox text-4xl mb-4"></i>
                                        <p class="text-lg">Belum ada pesanan</p>
                                        <p class="text-sm">Pesanan akan muncul di sini setelah ada customer yang order</p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach($orders as $order): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 text-sm font-medium text-gray-900">#<?php echo $order['id']; ?></td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($order['customer_name']); ?></div>
                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars($order['customer_phone']); ?></div>
                                            <?php if ($order['customer_address']): ?>
                                                <div class="text-xs text-gray-400"><?php echo htmlspecialchars($order['customer_address']); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm font-bold text-donat-orange">
                                            Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex px-2 text-xs font-semibold rounded-full 
                                                <?php 
                                                switch($order['status']) {
                                                    case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                                    case 'paid': echo 'bg-blue-100 text-blue-800'; break;
                                                    case 'completed': echo 'bg-green-100 text-green-800'; break;
                                                    case 'cancelled': echo 'bg-red-100 text-red-800'; break;
                                                    default: echo 'bg-gray-100 text-gray-800';
                                                }
                                                ?>">
                                                <?php 
                                                switch($order['status']) {
                                                    case 'pending': echo '⏳ Pending'; break;
                                                    case 'paid': echo '💰 Dibayar'; break;
                                                    case 'completed': echo '✅ Selesai'; break;
                                                    case 'cancelled': echo '❌ Dibatalkan'; break;
                                                    default: echo $order['status'];
                                                }
                                                ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500">
                                            <?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm font-medium">
                                            <select class="update-status border border-gray-300 rounded px-2 py-1 text-xs"
                                                    data-order-id="<?php echo $order['id']; ?>">
                                                <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="paid" <?php echo $order['status'] === 'paid' ? 'selected' : ''; ?>>Dibayar</option>
                                                <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Selesai</option>
                                                <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Dibatalkan</option>
                                            </select>
                                            
                                            <form method="POST" class="inline ml-2" onsubmit="return confirm('Yakin ingin menghapus pesanan ini?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $order['id']; ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo AdminSecurity::getCSRFToken(); ?>">
                                                <button type="submit" class="text-red-600 hover:text-red-900">
                                                    <i class="fas fa-trash text-xs"></i>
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
                    <div class="bg-gray-50 px-6 py-3">
                        <div class="flex items-center justify-between">
                            <div class="text-sm text-gray-500">
                                Showing <?php echo ($page - 1) * $limit + 1; ?> to <?php echo min($page * $limit, $totalOrders); ?> of <?php echo $totalOrders; ?> results
                            </div>
                            <div class="flex space-x-1">
                                <?php for($i = 1; $i <= $totalPages; $i++): ?>
                                    <a href="?page=<?php echo $i; ?>&status=<?php echo $statusFilter; ?>&date=<?php echo $dateFilter; ?>"
                                       class="px-3 py-1 text-sm <?php echo $i === $page ? 'bg-donat-orange text-white' : 'bg-white text-gray-700 hover:bg-gray-100'; ?> border rounded">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script>
        // Update order status
        document.querySelectorAll('.update-status').forEach(select => {
            select.addEventListener('change', function() {
                const orderId = this.dataset.orderId;
                const status = this.value;
                
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="id" value="${orderId}">
                    <input type="hidden" name="status" value="${status}">
                    <input type="hidden" name="csrf_token" value="<?php echo AdminSecurity::getCSRFToken(); ?>">
                `;
                document.body.appendChild(form);
                form.submit();
            });
        });
        
        // Add order button (placeholder)
        document.getElementById('addOrderBtn').addEventListener('click', function() {
            alert('Fitur tambah pesanan manual akan dikembangkan lebih lanjut. Saat ini pesanan otomatis masuk dari WhatsApp checkout.');
        });
    </script>
</body>
</html>