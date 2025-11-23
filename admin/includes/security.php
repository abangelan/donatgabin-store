<?php
// Admin Security Middleware
// File ini harus di-include di setiap halaman admin (kecuali login.php)

// Start session jika belum
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security Configuration
define('ADMIN_SESSION_TIMEOUT', 3600); // 1 hour in seconds
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutes in seconds

class AdminSecurity {
    
    public static function checkAuthentication() {
        // Check if user is logged in
        if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            self::redirectToLogin('not_logged_in');
            return false;
        }
        
        // Check session timeout
        if (isset($_SESSION['last_activity'])) {
            if (time() - $_SESSION['last_activity'] > ADMIN_SESSION_TIMEOUT) {
                self::destroySession();
                self::redirectToLogin('session_timeout');
                return false;
            }
        }
        
        // Check if session is valid
        if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_username'])) {
            self::destroySession();
            self::redirectToLogin('invalid_session');
            return false;
        }
        
        // Update last activity
        $_SESSION['last_activity'] = time();
        
        // Security headers
        self::setSecurityHeaders();
        
        return true;
    }
    
    public static function redirectToLogin($reason = '') {
        $url = 'login.php';
        if ($reason) {
            $url .= '?reason=' . urlencode($reason);
        }
        
        header('Location: ' . $url);
        exit;
    }
    
    public static function destroySession() {
        // Destroy all session data
        $_SESSION = array();
        
        // Delete session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
    
    public static function setSecurityHeaders() {
        // Prevent clickjacking
        header('X-Frame-Options: SAMEORIGIN');
        
        // Prevent MIME type sniffing
        header('X-Content-Type-Options: nosniff');
        
        // XSS Protection
        header('X-XSS-Protection: 1; mode=block');
        
        // Referrer Policy
        header('Referrer-Policy: strict-origin-when-cross-origin');
        
        // Cache control for admin pages
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
    }
    
    public static function checkBruteForce($username) {
        // Skip check jika tidak bisa baca file, anggap aman
        if (!is_readable(__DIR__)) {
            return true;
        }
        
        try {
            $ip = self::getRealIpAddr();
            $now = time();
            
            // Get attempts from file (simple file-based storage)
            $attemptsFile = __DIR__ . '/login_attempts.json';
            $attempts = [];
            
            if (file_exists($attemptsFile)) {
                $attempts = json_decode(@file_get_contents($attemptsFile), true) ?: [];
            }
            
            // Clean old attempts (older than lockout time)
            $attempts = array_filter($attempts, function($attempt) use ($now) {
                return ($now - $attempt['time']) < LOCKOUT_TIME;
            });
            
            // Count attempts for this IP
            $ipAttempts = array_filter($attempts, function($attempt) use ($ip) {
                return $attempt['ip'] === $ip;
            });
            
            if (count($ipAttempts) >= MAX_LOGIN_ATTEMPTS) {
                return false; // Too many attempts
            }
            
            return true;
        } catch (Exception $e) {
            // Jika error, anggap tidak ada brute force (allow login)
            return true;
        }
    }
    
    public static function recordFailedAttempt($username) {
        // Skip jika tidak bisa menulis file
        if (!is_writable(__DIR__)) {
            return;
        }
        
        try {
            $ip = self::getRealIpAddr();
            $now = time();
            
            $attemptsFile = __DIR__ . '/login_attempts.json';
            $attempts = [];
            
            if (file_exists($attemptsFile)) {
                $attempts = json_decode(@file_get_contents($attemptsFile), true) ?: [];
            }
            
            // Add new attempt
            $attempts[] = [
                'ip' => $ip,
                'username' => $username,
                'time' => $now,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ];
            
            // Clean old attempts
            $attempts = array_filter($attempts, function($attempt) use ($now) {
                return ($now - $attempt['time']) < LOCKOUT_TIME;
            });
            
            // Save to file with error suppression
            @file_put_contents($attemptsFile, json_encode($attempts));
        } catch (Exception $e) {
            // Silently fail - brute force protection is optional
        }
    }
    
    public static function clearFailedAttempts($username) {
        // Skip jika tidak bisa menulis file
        if (!is_writable(__DIR__)) {
            return;
        }
        
        try {
            $ip = self::getRealIpAddr();
            $attemptsFile = __DIR__ . '/login_attempts.json';
            
            if (file_exists($attemptsFile)) {
                $attempts = json_decode(@file_get_contents($attemptsFile), true) ?: [];
                
                // Remove attempts for this IP
                $attempts = array_filter($attempts, function($attempt) use ($ip) {
                    return $attempt['ip'] !== $ip;
                });
                
                @file_put_contents($attemptsFile, json_encode($attempts));
            }
        } catch (Exception $e) {
            // Silently fail - clearing is optional
        }
    }
    
    public static function getRealIpAddr() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        return $ip;
    }
    
    public static function logSecurityEvent($event, $details = []) {
        // Skip logging jika tidak bisa menulis file (hindari error)
        $logFile = __DIR__ . '/security.log';
        
        // Check if directory is writable, kalau tidak skip saja
        if (!is_writable(__DIR__)) {
            return; // Skip logging tanpa error
        }
        
        try {
            $timestamp = date('Y-m-d H:i:s');
            $ip = self::getRealIpAddr();
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            $username = $_SESSION['admin_username'] ?? 'Anonymous';
            
            $logEntry = [
                'timestamp' => $timestamp,
                'event' => $event,
                'ip' => $ip,
                'username' => $username,
                'user_agent' => $userAgent,
                'details' => $details
            ];
            
            $logLine = json_encode($logEntry) . "\n";
            
            // Attempt to write, but suppress errors
            @file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
        } catch (Exception $e) {
            // Silently fail - logging is optional
        }
    }
    
    public static function validateCSRFToken() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            $sessionToken = $_SESSION['csrf_token'] ?? '';
            
            if (!$token || !$sessionToken || $token !== $sessionToken) {
                self::logSecurityEvent('CSRF_TOKEN_MISMATCH', [
                    'provided_token' => $token,
                    'expected_token' => $sessionToken
                ]);
                
                http_response_code(403);
                die('CSRF token mismatch. Access denied.');
            }
        }
        
        // Generate new token for forms
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    public static function getCSRFToken() {
        return $_SESSION['csrf_token'] ?? '';
    }
}

// Auto-execute security check
if (!defined('SKIP_SECURITY_CHECK')) {
    if (!AdminSecurity::checkAuthentication()) {
        exit; // Stop execution if not authenticated
    }
    
    // Validate CSRF for POST requests
    AdminSecurity::validateCSRFToken();
    
    // Log access
    AdminSecurity::logSecurityEvent('PAGE_ACCESS', [
        'page' => basename($_SERVER['SCRIPT_NAME']),
        'query_string' => $_SERVER['QUERY_STRING'] ?? ''
    ]);
}
?>