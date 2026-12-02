<?php
require_once '../backend/config.php';
if (!isLoggedIn() || $_SESSION['user_role'] != 'pembimbing') {
    redirect('login.php');
}

require_once '_navbar.php';

$user_id = $_SESSION['user_id'];

// Dapatkan divisi pembimbing
$stmt_divisi = $pdo->prepare("SELECT divisi FROM users WHERE id = ?");
$stmt_divisi->execute([$user_id]);
$pembimbing = $stmt_divisi->fetch();
$divisi = $pembimbing['divisi'];

// Handle feedback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'give_feedback') {
        $laporan_id = $_POST['laporan_id'];
        $feedback = trim($_POST['feedback']);
        $status = $_POST['status'];
        
        try {
            // PERBAIKAN: Query tanpa updated_at
            $stmt = $pdo->prepare("UPDATE laporan SET feedback = ?, status = ? WHERE id = ?");
            $stmt->execute([$feedback, $status, $laporan_id]);
            
            $_SESSION['success'] = "Feedback berhasil diberikan!";
            
            // Redirect untuk menghindari resubmit form
            redirect('feedback.php');
            
        } catch (Exception $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
    }
}

// Get laporan dari mahasiswa bimbingan
try {
    $stmt = $pdo->prepare("
        SELECT l.*, u.nama as mahasiswa_nama, u.nim, u.jurusan 
        FROM laporan l 
        JOIN users u ON l.user_id = u.id 
        WHERE u.divisi = ? 
        ORDER BY l.created_at DESC
    ");
    $stmt->execute([$divisi]);
    $laporan_list = $stmt->fetchAll();
} catch (Exception $e) {
    $laporan_list = [];
    $_SESSION['error'] = "Error mengambil data laporan: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Laporan - KKP Disdik</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard">
        <h1 style="margin-bottom: 30px; color: white;">Feedback Laporan Mahasiswa</h1>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h3 style="margin: 0; color: white;">Daftar Laporan Mahasiswa Bimbingan - Divisi <?php echo $divisi; ?></h3>
            </div>
            <div class="card-body">
                <?php if (!empty($laporan_list)): ?>
                    <div style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Mahasiswa</th>
                                    <th>NIM</th>
                                    <th>Judul Laporan</th>
                                    <th>Status</th>
                                    <th>Tanggal Upload</th>
                                    <th>Feedback</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($laporan_list as $laporan): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($laporan['mahasiswa_nama']); ?></td>
                                    <td><?php echo htmlspecialchars($laporan['nim']); ?></td>
                                    <td><?php echo htmlspecialchars($laporan['judul_laporan']); ?></td>
                                    <td>
                                        <span class="status-badge 
                                            <?php 
                                            switch($laporan['status']) {
                                                case 'diterima': echo 'status-active'; break;
                                                case 'revisi': echo 'status-pending'; break;
                                                case 'dikirim': echo 'status-pending'; break;
                                                default: echo 'status-inactive';
                                            }
                                            ?>">
                                            <?php echo ucfirst($laporan['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($laporan['created_at'])); ?></td>
                                    <td>
                                        <?php if ($laporan['feedback']): ?>
                                            <span title="<?php echo htmlspecialchars($laporan['feedback']); ?>">
                                                <?php echo strlen($laporan['feedback']) > 50 ? substr($laporan['feedback'], 0, 50) . '...' : $laporan['feedback']; ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #666;">Belum ada feedback</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="table-actions">
                                            <!-- Download Laporan -->
                                            <a href="../assets/uploads/<?php echo $laporan['file_path']; ?>" 
                                               target="_blank" class="btn btn-info btn-sm" 
                                               onclick="return checkFileExists('../assets/uploads/<?php echo $laporan['file_path']; ?>')">
                                                Download
                                            </a>
                                            
                                            <!-- Modal Feedback -->
                                            <button type="button" class="btn btn-warning btn-sm" 
                                                    onclick="openFeedbackModal(
                                                        <?php echo $laporan['id']; ?>, 
                                                        '<?php echo $laporan['status']; ?>', 
                                                        `<?php echo htmlspecialchars($laporan['feedback'] ?? '', ENT_QUOTES); ?>`
                                                    )">
                                                Beri Feedback
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; color: #666;">Belum ada laporan dari mahasiswa bimbingan</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal Feedback -->
    <div id="feedbackModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div style="background: white; padding: 30px; border-radius: 15px; width: 90%; max-width: 500px;">
            <h3 style="margin-bottom: 20px;">Beri Feedback Laporan</h3>
            <form method="POST" id="feedbackForm">
                <input type="hidden" name="action" value="give_feedback">
                <input type="hidden" name="laporan_id" id="modalLaporanId">
                
                <div class="form-group">
                    <label>Status Laporan</label>
                    <select name="status" class="form-control" id="modalStatus" required>
                        <option value="diterima">Diterima</option>
                        <option value="revisi">Perlu Revisi</option>
                        <option value="draft">Kembalikan ke Draft</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Feedback / Komentar</label>
                    <textarea name="feedback" class="form-control" rows="5" id="modalFeedback" 
                              placeholder="Berikan feedback konstruktif untuk mahasiswa..." required></textarea>
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeFeedbackModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Feedback</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openFeedbackModal(laporanId, status, currentFeedback) {
            document.getElementById('modalLaporanId').value = laporanId;
            document.getElementById('modalStatus').value = status;
            document.getElementById('modalFeedback').value = currentFeedback;
            document.getElementById('feedbackModal').style.display = 'flex';
        }
        
        function closeFeedbackModal() {
            document.getElementById('feedbackModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        document.getElementById('feedbackModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeFeedbackModal();
            }
        });
        
        // Check if file exists before downloading
        function checkFileExists(fileUrl) {
            // Simple check - in real application you might want to use AJAX
            return true;
        }
        
        // Handle form submission
        document.getElementById('feedbackForm').addEventListener('submit', function(e) {
            const feedback = document.getElementById('modalFeedback').value.trim();
            if (!feedback) {
                e.preventDefault();
                alert('Feedback tidak boleh kosong!');
                return false;
            }
            return true;
        });
    </script>
</body>
</html>