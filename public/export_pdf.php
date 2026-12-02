<?php
require_once '../backend/config.php';
require_once '../fpdf/fpdf.php';

if (!isLoggedIn() || $_SESSION['user_role'] != 'admin') {
    redirect('login.php');
}

// Get filter parameters
$divisi_filter = $_GET['divisi'] ?? '';
$tahun_filter = $_GET['tahun'] ?? date('Y');
$bulan_filter = $_GET['bulan'] ?? '';

// Build query based on filters
try {
    // Get rekap data
    $stmt = $pdo->prepare("
        SELECT 
            u.divisi,
            u.nama as mahasiswa_nama,
            u.nim,
            u.jurusan,
            u.status_magang,
            COUNT(a.id) as total_absensi,
            SUM(CASE WHEN a.status = 'hadir' THEN 1 ELSE 0 END) as total_hadir,
            SUM(CASE WHEN a.status = 'izin' THEN 1 ELSE 0 END) as total_izin,
            SUM(CASE WHEN a.status = 'sakit' THEN 1 ELSE 0 END) as total_sakit,
            SUM(CASE WHEN a.status = 'alpha' THEN 1 ELSE 0 END) as total_alpha,
            (SELECT COUNT(*) FROM laporan l WHERE l.user_id = u.id) as total_laporan,
            (SELECT COUNT(*) FROM laporan l WHERE l.user_id = u.id AND l.status = 'diterima') as laporan_diterima
        FROM users u
        LEFT JOIN absensi a ON u.id = a.user_id
        WHERE u.role = 'mahasiswa'
        " . ($divisi_filter ? " AND u.divisi = ?" : "") . "
        GROUP BY u.id, u.divisi, u.nama, u.nim, u.jurusan, u.status_magang
        ORDER BY u.divisi, u.nama
    ");
    
    $stmt_params = $divisi_filter ? [$divisi_filter] : [];
    $stmt->execute($stmt_params);
    $rekap_data = $stmt->fetchAll();

    // Get statistics
    $total_mahasiswa = count($rekap_data);
    $total_hadir_all = array_sum(array_column($rekap_data, 'total_hadir'));
    $total_izin_all = array_sum(array_column($rekap_data, 'total_izin'));
    $total_sakit_all = array_sum(array_column($rekap_data, 'total_sakit'));
    $total_alpha_all = array_sum(array_column($rekap_data, 'total_alpha'));
    $total_laporan_all = array_sum(array_column($rekap_data, 'total_laporan'));
    $total_laporan_diterima = array_sum(array_column($rekap_data, 'laporan_diterima'));

    // Create PDF
    class PDF extends FPDF {
        private $judul;
        private $filter_info;
        
        function setJudul($judul, $filter_info) {
            $this->judul = $judul;
            $this->filter_info = $filter_info;
        }
        
        function Header() {
            // Logo
            if (file_exists('../assets/img/disdik.png')) {
                $this->Image('../assets/img/disdik.png', 10, 8, 25);
            }
            
            // Judul
            $this->SetFont('Arial', 'B', 16);
            $this->Cell(0, 10, $this->judul, 0, 1, 'C');
            
            // Filter info
            $this->SetFont('Arial', 'I', 10);
            $this->Cell(0, 6, $this->filter_info, 0, 1, 'C');
            
            // Line break
            $this->Ln(5);
            
            // Tanggal generate
            $this->SetFont('Arial', '', 9);
            $this->Cell(0, 6, 'Dibuat pada: ' . date('d/m/Y H:i'), 0, 1, 'R');
            
            // Line
            $this->Line(10, $this->GetY(), 200, $this->GetY());
            $this->Ln(8);
        }
        
        function Footer() {
            $this->SetY(-15);
            $this->SetFont('Arial', 'I', 8);
            $this->Cell(0, 10, 'Halaman ' . $this->PageNo(), 0, 0, 'C');
        }
        
        function JudulTabel() {
            // Colors, line width and bold font
            $this->SetFillColor(255, 107, 53);
            $this->SetTextColor(255);
            $this->SetDrawColor(128, 0, 0);
            $this->SetLineWidth(.3);
            $this->SetFont('Arial', 'B', 9);
            
            // Header
            $w = [25, 40, 20, 25, 15, 15, 15, 15, 20, 20];
            $header = ['Divisi', 'Nama Mahasiswa', 'NIM', 'Jurusan', 'Hadir', 'Izin', 'Sakit', 'Alpha', 'Laporan', 'Persentase'];
            
            for($i=0; $i<count($header); $i++)
                $this->Cell($w[$i], 7, $header[$i], 1, 0, 'C', true);
            $this->Ln();
            
            // Color and font restoration
            $this->SetFillColor(224, 235, 255);
            $this->SetTextColor(0);
            $this->SetFont('Arial', '', 8);
        }
        
        function IsiTabel($data) {
            // Data
            $fill = false;
            $w = [25, 40, 20, 25, 15, 15, 15, 15, 20, 20];
            
            foreach($data as $row) {
                // Check if we need a new page
                if($this->GetY() > 250) {
                    $this->AddPage();
                    $this->JudulTabel();
                }
                
                $this->Cell($w[0], 6, $row[0], 'LR', 0, 'L', $fill);
                $this->Cell($w[1], 6, $this->trimText($row[1], 20), 'LR', 0, 'L', $fill);
                $this->Cell($w[2], 6, $row[2], 'LR', 0, 'C', $fill);
                $this->Cell($w[3], 6, $this->trimText($row[3], 15), 'LR', 0, 'L', $fill);
                $this->Cell($w[4], 6, $row[4], 'LR', 0, 'C', $fill);
                $this->Cell($w[5], 6, $row[5], 'LR', 0, 'C', $fill);
                $this->Cell($w[6], 6, $row[6], 'LR', 0, 'C', $fill);
                $this->Cell($w[7], 6, $row[7], 'LR', 0, 'C', $fill);
                $this->Cell($w[8], 6, $row[8], 'LR', 0, 'C', $fill);
                $this->Cell($w[9], 6, $row[9], 'LR', 0, 'C', $fill);
                $this->Ln();
                $fill = !$fill;
            }
            
            // Closing line
            $this->Cell(array_sum($w), 0, '', 'T');
        }
        
        function trimText($text, $length) {
            if (strlen($text) > $length) {
                return substr($text, 0, $length-3) . '...';
            }
            return $text;
        }
        
        function StatsBox($stats) {
            $this->SetFont('Arial', 'B', 11);
            $this->Cell(0, 8, 'STATISTIK REKAPITULASI', 0, 1, 'C');
            $this->Ln(2);
            
            $this->SetFont('Arial', '', 10);
            $w = 47.5; // 4 kolom
            $this->Cell($w, 6, 'Total Mahasiswa: ' . $stats['total_mahasiswa'], 1, 0, 'C');
            $this->Cell($w, 6, 'Total Hadir: ' . $stats['total_hadir'], 1, 0, 'C');
            $this->Cell($w, 6, 'Total Izin: ' . $stats['total_izin'], 1, 0, 'C');
            $this->Cell($w, 6, 'Total Sakit: ' . $stats['total_sakit'], 1, 1, 'C');
            
            $this->Cell($w, 6, 'Total Alpha: ' . $stats['total_alpha'], 1, 0, 'C');
            $this->Cell($w, 6, 'Total Laporan: ' . $stats['total_laporan'], 1, 0, 'C');
            $this->Cell($w, 6, 'Laporan Diterima: ' . $stats['laporan_diterima'], 1, 0, 'C');
            
            $persentase_hadir = $stats['total_hadir'] > 0 ? 
                round(($stats['total_hadir'] / ($stats['total_hadir'] + $stats['total_izin'] + $stats['total_sakit'] + $stats['total_alpha'])) * 100, 1) : 0;
            $this->Cell($w, 6, 'Persentase Hadir: ' . $persentase_hadir . '%', 1, 1, 'C');
            
            $this->Ln(8);
        }
    }

    // Prepare data for PDF
    $stats = [
        'total_mahasiswa' => $total_mahasiswa,
        'total_hadir' => $total_hadir_all,
        'total_izin' => $total_izin_all,
        'total_sakit' => $total_sakit_all,
        'total_alpha' => $total_alpha_all,
        'total_laporan' => $total_laporan_all,
        'laporan_diterima' => $total_laporan_diterima
    ];

    $table_data = [];
    foreach ($rekap_data as $row) {
        $total_absensi = $row['total_hadir'] + $row['total_izin'] + $row['total_sakit'] + $row['total_alpha'];
        $persentase = $total_absensi > 0 ? round(($row['total_hadir'] / $total_absensi) * 100, 1) : 0;
        
        $table_data[] = [
            $row['divisi'] ?? '-',
            $row['mahasiswa_nama'] ?? '-',
            $row['nim'] ?? '-',
            $row['jurusan'] ?? '-',
            $row['total_hadir'] ?? 0,
            $row['total_izin'] ?? 0,
            $row['total_sakit'] ?? 0,
            $row['total_alpha'] ?? 0,
            $row['total_laporan'] . '/' . $row['laporan_diterima'],
            $persentase . '%'
        ];
    }

    // Create PDF instance
    $pdf = new PDF('L');
    $pdf->setJudul(
        'LAPORAN REKAPITULASI MAGANG KKP DISDIK',
        'Filter: ' . ($divisi_filter ? 'Divisi ' . $divisi_filter . ' | ' : 'Semua Divisi | ') . 
        'Tahun ' . $tahun_filter . ($bulan_filter ? ' | Bulan ' . $bulan_filter : '')
    );
    $pdf->AddPage();
    
    // Add statistics box
    $pdf->StatsBox($stats);
    
    // Add table
    $pdf->JudulTabel();
    $pdf->IsiTabel($table_data);
    
    // Output PDF
    $filename = 'rekap_magang_' . date('Y-m-d') . '.pdf';
    $pdf->Output('I', $filename);
    
} catch (Exception $e) {
    // Jika error, redirect back dengan pesan error
    $_SESSION['error'] = "Error export PDF: " . $e->getMessage();
    redirect('rekap.php');
}