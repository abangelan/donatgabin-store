<?php
// Skip security check untuk halaman login
define('SKIP_SECURITY_CHECK', true);

session_start();

// Include security functions
require_once 'includes/security.php';

// Redirect if already logged in
if (isset($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$lockoutMessage = '';

// Check for reason parameter
$reason = $_GET['reason'] ?? '';
$successMessage = '';

switch ($reason) {
    case 'session_timeout':
        $error = 'Sesi Anda telah berakhir. Silakan login kembali.';
        break;
    case 'not_logged_in':
        $error = 'Anda harus login untuk mengakses halaman admin.';
        break;
    case 'invalid_session':
        $error = 'Sesi tidak valid. Silakan login kembali.';
        break;
    case 'logged_out':
        $successMessage = 'Anda telah berhasil logout. Silakan login untuk melanjutkan.';
        break;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once '../config/database.php';
    
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi';
        AdminSecurity::logSecurityEvent('LOGIN_EMPTY_CREDENTIALS', ['username' => $username]);
    } else {
        // Check brute force protection
        if (!AdminSecurity::checkBruteForce($username)) {
            $lockoutMessage = 'Terlalu banyak percobaan login. Silakan coba lagi dalam 15 menit.';
            AdminSecurity::logSecurityEvent('LOGIN_BRUTE_FORCE_BLOCKED', ['username' => $username]);
        } else {
            try {
                $db = new Database();
                $pdo = $db->connect();
                
                $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'admin'");
                $stmt->execute([$username]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password'])) {
                    // Successful login
                    AdminSecurity::clearFailedAttempts($username);
                    
                    // Regenerate session ID untuk keamanan
                    session_regenerate_id(true);
                    
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id'] = $user['id'];
                    $_SESSION['admin_username'] = $user['username'];
                    $_SESSION['last_activity'] = time();
                    $_SESSION['login_time'] = time();
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    
                    AdminSecurity::logSecurityEvent('LOGIN_SUCCESS', ['username' => $username]);
                    
                    header('Location: index.php');
                    exit;
                } else {
                    // Failed login
                    AdminSecurity::recordFailedAttempt($username);
                    AdminSecurity::logSecurityEvent('LOGIN_FAILED', ['username' => $username]);
                    $error = 'Username atau password salah';
                }
            } catch (Exception $e) {
                AdminSecurity::logSecurityEvent('LOGIN_ERROR', [
                    'username' => $username, 
                    'error' => $e->getMessage()
                ]);
                $error = 'Terjadi kesalahan sistem';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Donat Gabin Smart</title>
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
<body class="bg-gradient-to-br from-donat-cream to-white min-h-screen flex items-center justify-center">
    
    <div class="bg-white rounded-lg shadow-lg p-8 w-full max-w-md">
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="mx-auto w-16 h-16 bg-donat-orange rounded-full flex items-center justify-center mb-4">
                <i class="fas fa-cookie-bite text-white text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-donat-brown">Admin Login</h1>
            <p class="text-gray-600">Donat Gabin Smart Store</p>
        </div>
        
        <!-- Messages -->
        <?php if ($successMessage): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
            <i class="fas fa-check-circle mr-2"></i>
            <?php echo htmlspecialchars($successMessage); ?>
        </div>
        <?php elseif ($lockoutMessage): ?>
        <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-6">
            <i class="fas fa-shield-alt mr-2"></i>
            <?php echo htmlspecialchars($lockoutMessage); ?>
        </div>
        <?php elseif ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>
        
        <!-- Login Form -->
        <form method="POST" action="">
            <div class="mb-6">
                <label for="username" class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-user text-gray-400"></i>
                    </div>
                    <input type="text" id="username" name="username" required
                           class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-donat-orange focus:border-donat-orange"
                           placeholder="Masukkan username"
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="mb-6">
                <label for="password" class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-lock text-gray-400"></i>
                    </div>
                    <input type="password" id="password" name="password" required
                           class="block w-full pl-10 pr-10 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-donat-orange focus:border-donat-orange"
                           placeholder="Masukkan password">
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                        <button type="button" id="togglePassword" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <button type="submit" 
                    class="w-full bg-donat-orange hover:bg-orange-600 text-white font-bold py-2 px-4 rounded-md transition-all duration-200 transform hover:scale-105">
                <i class="fas fa-sign-in-alt mr-2"></i>
                Masuk
            </button>
        </form>
        
        <!-- Footer -->
        <div class="mt-8 text-center">
            <a href="../index.php" class="text-donat-brown hover:text-donat-orange transition-colors">
                <i class="fas fa-arrow-left mr-1"></i>
                Kembali ke Toko
            </a>
        </div>
        
        <!-- Demo Credentials Info -->
        <div class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
            <p class="text-sm text-blue-800 text-center">
                <i class="fas fa-info-circle mr-1"></i>
                <strong>Demo:</strong> Username: admin, Password: password
            </p>
        </div>
    </div>

    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });

        // Auto-focus on username field
        document.getElementById('username').focus();
    </script>
</body>
</html>