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
    <title>Register - KKP Disdik</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <h2>Register KKP Disdik</h2>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="../backend/auth.php">
                <input type="hidden" name="action" value="register">
                
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" required 
                           placeholder="Masukkan nama lengkap">
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" required 
                           placeholder="Masukkan email aktif">
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <div class="password-container">
                        <input type="password" name="password" class="form-control" id="passwordField" required 
                               placeholder="Buat password minimal 6 karakter">
                        <button type="button" class="password-toggle" id="togglePassword">
                            <span id="toggleIcon">👁️</span>
                        </button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Konfirmasi Password</label>
                    <div class="password-container">
                        <input type="password" name="confirm_password" class="form-control" id="confirmPasswordField" required 
                               placeholder="Ketik ulang password">
                        <button type="button" class="password-toggle" id="toggleConfirmPassword">
                            <span id="toggleConfirmIcon">👁️</span>
                        </button>
                    </div>
                    <small id="passwordMatch" style="display: none; color: #dc3545; margin-top: 5px;">
                        ❌ Password tidak cocok
                    </small>
                </div>
                
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" class="form-control" required onchange="toggleFields()">
                        <option value="">Pilih Role</option>
                        <option value="mahasiswa">Mahasiswa</option>
                        <option value="pembimbing">Pembimbing</option>
                    </select>
                </div>
                
                <div class="form-group" id="nimField" style="display: none;">
                    <label>NIM</label>
                    <input type="text" name="nim" class="form-control" 
                           placeholder="Masukkan NIM">
                </div>
                
                <div class="form-group" id="jurusanField" style="display: none;">
                    <label>Jurusan</label>
                    <input type="text" name="jurusan" class="form-control" 
                           placeholder="Masukkan jurusan">
                </div>
                
                <button type="submit" class="btn btn-primary" id="submitBtn">Register</button>
            </form>
            
            <p style="text-align: center; margin-top: 20px;">
                Sudah punya akun? <a href="login.php">Login di sini</a>
            </p>
        </div>
    </div>

    <script>
        function toggleFields() {
            const role = document.querySelector('select[name="role"]').value;
            const nimField = document.getElementById('nimField');
            const jurusanField = document.getElementById('jurusanField');
            
            if (role === 'mahasiswa') {
                nimField.style.display = 'block';
                jurusanField.style.display = 'block';
                // Set required for mahasiswa fields
                document.querySelector('input[name="nim"]').required = true;
                document.querySelector('input[name="jurusan"]').required = true;
            } else {
                nimField.style.display = 'none';
                jurusanField.style.display = 'none';
                // Remove required for non-mahasiswa
                document.querySelector('input[name="nim"]').required = false;
                document.querySelector('input[name="jurusan"]').required = false;
            }
        }

        // Show/Hide Password Functionality
        const togglePassword = document.getElementById('togglePassword');
        const passwordField = document.getElementById('passwordField');
        const toggleIcon = document.getElementById('toggleIcon');

        const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        const confirmPasswordField = document.getElementById('confirmPasswordField');
        const toggleConfirmIcon = document.getElementById('toggleConfirmIcon');

        // Toggle main password
        togglePassword.addEventListener('click', function() {
            const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordField.setAttribute('type', type);
            toggleIcon.textContent = type === 'password' ? '👁️' : '🔒';
        });

        // Toggle confirm password
        toggleConfirmPassword.addEventListener('click', function() {
            const type = confirmPasswordField.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPasswordField.setAttribute('type', type);
            toggleConfirmIcon.textContent = type === 'password' ? '👁️' : '🔒';
        });

        // Password confirmation check
        function checkPasswordMatch() {
            const password = passwordField.value;
            const confirmPassword = confirmPasswordField.value;
            const passwordMatch = document.getElementById('passwordMatch');
            const submitBtn = document.getElementById('submitBtn');

            if (confirmPassword === '') {
                passwordMatch.style.display = 'none';
                submitBtn.disabled = false;
                return;
            }

            if (password === confirmPassword) {
                passwordMatch.style.display = 'none';
                submitBtn.disabled = false;
            } else {
                passwordMatch.style.display = 'block';
                submitBtn.disabled = true;
            }
        }

        // Add event listeners for password matching
        passwordField.addEventListener('input', checkPasswordMatch);
        confirmPasswordField.addEventListener('input', checkPasswordMatch);

        // Hide passwords when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.password-container')) {
                passwordField.setAttribute('type', 'password');
                confirmPasswordField.setAttribute('type', 'password');
                toggleIcon.textContent = '👁️';
                toggleConfirmIcon.textContent = '👁️';
            }
        });

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = passwordField.value;
            const confirmPassword = confirmPasswordField.value;
            const role = document.querySelector('select[name="role"]').value;

            // Check password match
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Password dan konfirmasi password tidak cocok!');
                return false;
            }

            // Check password length
            if (password.length < 6) {
                e.preventDefault();
                alert('Password minimal 6 karakter!');
                return false;
            }

            // Check mahasiswa fields
            if (role === 'mahasiswa') {
                const nim = document.querySelector('input[name="nim"]').value;
                const jurusan = document.querySelector('input[name="jurusan"]').value;
                
                if (!nim || !jurusan) {
                    e.preventDefault();
                    alert('NIM dan Jurusan wajib diisi untuk mahasiswa!');
                    return false;
                }
            }
        });
    </script>
</body>
</html>