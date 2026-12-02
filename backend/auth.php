<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // =============================================
    // LOGIN - PLAIN TEXT PASSWORD
    // =============================================
    if ($_POST['action'] === 'login') {
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        
        // Validasi input
        if (empty($email) || empty($password)) {
            $_SESSION['error'] = "Email dan password harus diisi!";
            redirect('../public/login.php');
        }
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        // Debug: Untuk testing
        error_log("Login attempt - Email: $email, Password: $password");
        if ($user) {
            error_log("User found - DB Password: '" . $user['password'] . "'");
        }
        
        // Check user exists and password match (PLAIN TEXT COMPARISON)
        if ($user && $password === $user['password']) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_nama'] = $user['nama'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_divisi'] = $user['divisi'];
            
            // Log activity
            logActivity($pdo, $user['id'], "Login ke sistem");
            
            // Redirect based on role
            switch($user['role']) {
                case 'admin':
                    redirect('../public/dashboard.php');
                    break;
                case 'pembimbing':
                    redirect('../public/dashboard.php');
                    break;
                case 'mahasiswa':
                    redirect('../public/dashboard.php');
                    break;
                default:
                    $_SESSION['error'] = "Role tidak valid!";
                    redirect('../public/login.php');
            }
        } else {
            $_SESSION['error'] = "Email atau password salah!";
            redirect('../public/login.php');
        }
    }
    
    // =============================================
    // REGISTER - PLAIN TEXT PASSWORD
    // =============================================
    if ($_POST['action'] === 'register') {
        $nama = trim($_POST['nama']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']); // Password disimpan plain text
        $role = $_POST['role'];
        $nim = isset($_POST['nim']) ? trim($_POST['nim']) : null;
        $jurusan = isset($_POST['jurusan']) ? trim($_POST['jurusan']) : null;
        
        // Validasi input
        if (empty($nama) || empty($email) || empty($password) || empty($role)) {
            $_SESSION['error'] = "Semua field wajib diisi!";
            redirect('../public/register.php');
        }
        
        // Validasi email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = "Format email tidak valid!";
            redirect('../public/register.php');
        }
        
        // Validasi role
        if (!in_array($role, ['mahasiswa', 'pembimbing'])) {
            $_SESSION['error'] = "Role tidak valid!";
            redirect('../public/register.php');
        }
        
        // Validasi NIM dan jurusan untuk mahasiswa
        if ($role === 'mahasiswa') {
            if (empty($nim) || empty($jurusan)) {
                $_SESSION['error'] = "NIM dan jurusan wajib diisi untuk mahasiswa!";
                redirect('../public/register.php');
            }
        }
        
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = "Email sudah terdaftar!";
            redirect('../public/register.php');
        }
        
        try {
            // Insert user - password disimpan sebagai plain text
            $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, role, nim, jurusan, status_magang) VALUES (?, ?, ?, ?, ?, ?, 'aktif')");
            $stmt->execute([$nama, $email, $password, $role, $nim, $jurusan]);
            
            $user_id = $pdo->lastInsertId();
            
            // Log activity
            logActivity($pdo, $user_id, "Registrasi akun baru");
            
            $_SESSION['success'] = "Registrasi berhasil! Silakan login.";
            redirect('../public/login.php');
            
        } catch(PDOException $e) {
            $_SESSION['error'] = "Terjadi kesalahan sistem: " . $e->getMessage();
            redirect('../public/register.php');
        }
    }
    
    // =============================================
    // LOGOUT
    // =============================================
    if ($_POST['action'] === 'logout') {
        if (isLoggedIn()) {
            // Log activity sebelum logout
            logActivity($pdo, $_SESSION['user_id'], "Logout dari sistem");
        }
        
        // Hapus semua session
        session_unset();
        session_destroy();
        
        // Redirect ke login
        redirect('../public/login.php');
    }
}

// Handle invalid actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    $_SESSION['error'] = "Aksi tidak valid!";
    redirect('../public/login.php');
}
?>