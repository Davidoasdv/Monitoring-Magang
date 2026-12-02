<?php
require_once 'config.php';

if (!isLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

header('Content-Type: application/json');

try {
    if ($user_role === 'pembimbing') {
        // Dapatkan divisi pembimbing
        $stmt = $pdo->prepare("SELECT divisi FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $pembimbing = $stmt->fetch();
        
        if (!$pembimbing || !$pembimbing['divisi']) {
            echo json_encode(['error' => 'Divisi tidak ditemukan']);
            exit;
        }
        
        $divisi = $pembimbing['divisi'];
        
        // DATA REAL: Kehadiran per minggu (4 minggu terakhir)
        $weekly_data = [];
        $weekly_labels = [];
        
        for ($i = 3; $i >= 0; $i--) {
            $week_start = date('Y-m-d', strtotime('-' . ($i * 7) . ' days'));
            $week_end = date('Y-m-d', strtotime('-' . (($i * 7) - 6) . ' days'));
            $label = date('d M', strtotime($week_start)) . ' - ' . date('d M', strtotime($week_end));
            
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as total_hadir 
                FROM absensi a 
                JOIN users u ON a.user_id = u.id 
                WHERE u.divisi = ? 
                AND u.role = 'mahasiswa'
                AND a.tanggal BETWEEN ? AND ?
                AND a.status = 'hadir'
            ");
            $stmt->execute([$divisi, $week_start, $week_end]);
            $result = $stmt->fetch();
            
            $weekly_data[] = (int)$result['total_hadir'];
            $weekly_labels[] = $label;
        }
        
        // DATA REAL: Distribusi status kehadiran (30 hari terakhir)
        $stmt = $pdo->prepare("
            SELECT 
                a.status,
                COUNT(*) as total
            FROM absensi a 
            JOIN users u ON a.user_id = u.id 
            WHERE u.divisi = ? 
            AND u.role = 'mahasiswa'
            AND a.tanggal >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY a.status
        ");
        $stmt->execute([$divisi]);
        $attendance_by_status = $stmt->fetchAll();
        
        $status_counts = [
            'hadir' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alpha' => 0
        ];
        
        foreach ($attendance_by_status as $row) {
            $status_counts[$row['status']] = (int)$row['total'];
        }
        
        // DATA REAL: Top 5 mahasiswa dengan kehadiran tertinggi
        $stmt = $pdo->prepare("
            SELECT 
                u.nama,
                COUNT(a.id) as total_hadir
            FROM users u 
            LEFT JOIN absensi a ON u.id = a.user_id AND a.status = 'hadir'
            WHERE u.divisi = ? 
            AND u.role = 'mahasiswa'
            GROUP BY u.id, u.nama
            ORDER BY total_hadir DESC
            LIMIT 5
        ");
        $stmt->execute([$divisi]);
        $top_mahasiswa = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'weekly_attendance' => [
                'labels' => $weekly_labels,
                'data' => $weekly_data
            ],
            'status_distribution' => $status_counts,
            'top_mahasiswa' => $top_mahasiswa,
            'divisi' => $divisi
        ]);
        
    } elseif ($user_role === 'mahasiswa') {
        // DATA REAL: Kehadiran 30 hari terakhir untuk mahasiswa
        $daily_data = [];
        $daily_labels = [];
        
        for ($i = 29; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $label = date('d/m', strtotime("-$i days"));
            
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as total 
                FROM absensi 
                WHERE user_id = ? 
                AND tanggal = ?
                AND status = 'hadir'
            ");
            $stmt->execute([$user_id, $date]);
            $result = $stmt->fetch();
            
            $daily_data[] = (int)$result['total'];
            $daily_labels[] = $label;
        }
        
        // DATA REAL: Distribusi status kehadiran mahasiswa
        $stmt = $pdo->prepare("
            SELECT 
                status,
                COUNT(*) as total
            FROM absensi 
            WHERE user_id = ? 
            AND tanggal >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY status
        ");
        $stmt->execute([$user_id]);
        $attendance_data = $stmt->fetchAll();
        
        $status_counts = [
            'hadir' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alpha' => 0
        ];
        
        foreach ($attendance_data as $row) {
            $status_counts[$row['status']] = (int)$row['total'];
        }
        
        echo json_encode([
            'success' => true,
            'daily_attendance' => [
                'labels' => $daily_labels,
                'data' => $daily_data
            ],
            'status_distribution' => $status_counts
        ]);
        
    } else {
        echo json_encode(['error' => 'Role tidak didukung']);
    }
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>