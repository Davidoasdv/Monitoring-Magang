<?php
require_once '../backend/config.php';
if (!isLoggedIn()) {
    redirect('login.php');
}
?>

<nav class="navbar">
    <div class="navbar-container">
        <a href="dashboard.php" class="navbar-brand">Monitoring Magang - Disdik Kota Depok</a>
        
        <div class="navbar-nav">
            <?php if ($_SESSION['user_role'] == 'admin'): ?>
                <a href="admin_panel.php" class="nav-link">Admin Panel</a>
                <a href="divisi.php" class="nav-link">Divisi</a>
                <a href="rekap.php" class="nav-link">Rekap</a>
            <?php elseif ($_SESSION['user_role'] == 'pembimbing'): ?>
                <a href="verifikasi.php" class="nav-link">Verifikasi</a>
                <a href="feedback.php" class="nav-link">Feedback</a>
            <?php elseif ($_SESSION['user_role'] == 'mahasiswa'): ?>
                <a href="absensi.php" class="nav-link">Absensi</a>
                <a href="upload_laporan.php" class="nav-link">Laporan</a>
            <?php endif; ?>
            
            <div class="user-info">
                <span><?php echo htmlspecialchars($_SESSION['user_nama']); ?></span>
                <span class="user-role">
                    <?php echo ucfirst($_SESSION['user_role']); ?>
                </span>
            </div>
            
            <form method="POST" action="../backend/auth.php" style="display: inline;">
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="btn btn-sm btn-danger">Logout</button>
            </form>
        </div>
    </div>
</nav>