<?php
require_once __DIR__ . '/config.php';

session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || $user['role'] !== 'admin') {
        header('Location: /index.php');
        exit;
    }
}

function login($username, $password) {
    // Try HRMS database first (akun table with SHA2-224)
    try {
        $hrmsPdo = new PDO("mysql:host=localhost;dbname=hrms_umb;charset=utf8mb4", 'root', '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        
        $stmt = $hrmsPdo->prepare("SELECT * FROM akun WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Verify using SHA2-224 (MySQL SHA2 function equivalent)
            $hashed = hash('sha224', $password);
            if ($hashed === $user['password']) {
                $_SESSION['user_id'] = $user['id_akun'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama'] = $user['id_akun']; // Using id_akun as name fallback
                $_SESSION['role'] = 'admin'; // Default to admin for HRMS users
                return true;
            }
        }
    } catch (PDOException $e) {
        // HRMS database not available, fall back to local database
    }
    
    // Fallback to local database (users table with bcrypt)
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['role'] = $user['role'];
        return true;
    }
    return false;
}

function logout() {
    session_destroy();
    header('Location: /index.php');
    exit;
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}