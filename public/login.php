<?php
require_once '../backend/config.php';
if (isLoggedIn()) {
    redirect('dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - KKP Disdik</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <h2>Monitoring Magang Disdik Kota Depok</h2>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="../backend/auth.php">
                <input type="hidden" name="action" value="login">
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" required 
                           placeholder="Masukkan email Anda">
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <div class="password-container">
                        <input type="password" name="password" class="form-control" id="passwordField" required 
                               placeholder="Masukkan password Anda">
                        <button type="button" class="password-toggle" id="togglePassword">
                            <span id="toggleIcon">👁️</span>
                        </button>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
            
            <p style="text-align: center; margin-top: 20px;">
                Belum punya akun? <a href="register.php">Daftar di sini</a>
            </p>                      
        </div>
    </div>

    <script>
        // Show/Hide Password Functionality
        const togglePassword = document.getElementById('togglePassword');
        const passwordField = document.getElementById('passwordField');
        const toggleIcon = document.getElementById('toggleIcon');

        togglePassword.addEventListener('click', function() {
            // Toggle the type attribute
            const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordField.setAttribute('type', type);
            
            // Toggle the icon
            toggleIcon.textContent = type === 'password' ? '👁️' : '🔒';
        });

        // Optional: Hide password when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.password-container')) {
                passwordField.setAttribute('type', 'password');
                toggleIcon.textContent = '👁️';
            }
        });
    </script>
</body>
</html>