<?php
include "koneksi.php";

// Pastikan siswa sudah login
if (!isset($_SESSION['id_siswa']) || $_SESSION['role'] != 'Siswa') {
    echo "<script>alert('Silakan login sebagai siswa'); window.location='login.php';</script>";
    exit;
}

$id_siswa = (int) $_SESSION['id_siswa'];

// Ambil data siswa
$q_siswa = $koneksi->query("SELECT * FROM siswa WHERE id_siswa = $id_siswa LIMIT 1");
$siswa = $q_siswa->fetch_assoc();

// Ambil transaksi siswa
$q_tran = $koneksi->query("
    SELECT t.*, COALESCE(SUM(td.subtotal),0) AS total_subtotal
    FROM tran t
    LEFT JOIN tran_detail td ON t.id_transaksi = td.id_transaksi
    WHERE t.id_siswa = $id_siswa
    GROUP BY t.id_transaksi
    ORDER BY t.tanggal DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Detail Transaksi Siswa</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
<style>
/* Background gradasi animasi */
body {
  margin: 0;
  font-family: 'Poppins', sans-serif;
  background: linear-gradient(120deg, #e3f2fd, #ffffff, #bbdefb, #e1f5fe);
  background-size: 400% 400%;
  animation: gradientFlow 15s ease infinite;
  min-height: 100vh;
  color: #1565c0;
  padding: 10px;
}

@keyframes gradientFlow {
  0% { background-position: 0% 50%; }
  50% { background-position: 100% 50%; }
  100% { background-position: 0% 50%; }
}

/* Container */
.container {
  margin: 0 auto;           /* ✅ Tengah */
  max-width: 600px;         /* ✅ Batasi lebar biar tidak keluar layar */
  width: 100%;
  padding: 0 15px;
  box-sizing: border-box;
}

/* Card lucu glass effect */
.card {
  border-radius: 25px;
  box-shadow: 0 10px 25px rgba(0,0,0,0.1);
  background: rgba(255, 255, 255, 0.85);
  backdrop-filter: blur(15px);
  border: 2px solid rgba(255,255,255,0.4);
  transition: transform 0.3s ease;
  margin-bottom: 20px;
}

/* Judul */
h2 {
  font-weight: 700;
  color: #1976d2;
  text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
  font-size: 1.5rem;
  margin-bottom: 1rem;
}

.student-info {
  background: rgba(33, 150, 243, 0.1);
  border-radius: 15px;
  padding: 15px;
  margin-bottom: 20px;
  border-left: 4px solid #2196f3;
}

.student-info p {
  margin: 0;
  font-weight: 500;
}

/* Desktop table styling */
@media (min-width: 769px) {
  .desktop-table {
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
  }
  
  .desktop-table thead {
    background: linear-gradient(135deg, #2196f3, #1976d2);
    color: white;
    font-size: 0.9rem;
    font-weight: 600;
  }
  
  .desktop-table thead th {
    border: none;
    padding: 15px 8px;
    text-align: center;
    vertical-align: middle;
  }
  
  .desktop-table tbody tr {
    transition: all 0.3s ease;
    background: rgba(255, 255, 255, 0.9);
  }
  
  .desktop-table tbody tr:hover {
    background: rgba(144, 202, 249, 0.2);
    transform: translateY(-2px);
  }
  
  .desktop-table tbody td {
    padding: 12px 8px;
    vertical-align: middle;
    border-color: rgba(0,0,0,0.1);
    font-size: 0.9rem;
  }
}

/* Mobile card layout */
@media (max-width: 768px) {
  .container {
  margin: 0 auto;           /* ✅ Tengah */
  max-width: 600px;         /* ✅ Batasi lebar biar tidak keluar layar */
  width: 100%;
  padding: 0 15px;
  box-sizing: border-box;
}
  
  h2 {
    font-size: 1.3rem;
    text-align: center;
  }
  
  .desktop-table {
    display: none;
  }
  
  .mobile-cards {
    display: block;
  }
  
  .transaction-card {
    margin: 20px auto;       /* ✅ Tengah */
    max-width: 100%;         /* ✅ Jangan lebih dari layar */
    width: 100%;
 }
  
  
  .transaction-card:hover {
    transform: translateY(-3px);
  }
  
  .transaction-header {
    background: linear-gradient(135deg, #2196f3, #1976d2);
    color: white;
    padding: 15px;
    border-radius: 15px;
    margin-bottom: 15px;
    text-align: center;
  }
  
  .transaction-header h5 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 600;
  }
  
  .transaction-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-bottom: 15px;
  }
  
  .info-item {
    display: flex;
    flex-direction: column;
    padding: 10px;
    background: rgba(33, 150, 243, 0.05);
    border-radius: 10px;
    border-left: 3px solid #2196f3;
  }
  
  .info-label {
    font-size: 0.8rem;
    color: #666;
    margin-bottom: 2px;
    font-weight: 500;
  }
  
  .info-value {
    font-size: 0.9rem;
    font-weight: 600;
    color: #1976d2;
  }
  
  .status-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    flex-wrap: wrap;
    gap: 10px;
  }
  
  .action-buttons {
    display: flex;
    gap: 10px;
    justify-content: center;
    flex-wrap: wrap;
  }
}

/* Badge styling */
.badge-status {
  font-size: 0.85em;
  padding: 8px 15px;
  border-radius: 20px;
  font-weight: 600;
}

.badge.bg-primary {
  background: linear-gradient(135deg, #42a5f5, #1e88e5) !important;
}

.badge.bg-warning {
  background: linear-gradient(135deg, #ffca28, #ffa000) !important;
  color: white !important;
}

.badge.bg-success {
  background: linear-gradient(135deg, #66bb6a, #388e3c) !important;
}

/* Button styling */
.btn {
  border-radius: 15px;
  transition: all 0.3s ease;
  font-weight: 600;
  font-size: 0.85rem;
  padding: 8px 15px;
}

.btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.btn-secondary {
  background: linear-gradient(135deg, #78909c, #546e7a);
  border: none;
}

.btn-info {
  background: linear-gradient(135deg, #29b6f6, #0288d1);
  border: none;
}

/* Detail tables styling */
.detail-table {
  margin-top: 15px;
  border-radius: 12px;
  overflow: hidden;
  background: rgba(255, 255, 255, 0.95);
  box-shadow: 0 3px 8px rgba(0,0,0,0.08);
  font-size: 0.85rem;
}

.detail-table thead {
  background: linear-gradient(135deg, #64b5f6, #42a5f5);
  color: #fff;
  font-size: 0.8rem;
  font-weight: 600;
}

.detail-table thead th {
  border: none;
  padding: 10px 8px;
}

.detail-table tbody tr:hover {
  background: rgba(100, 181, 246, 0.1);
}

.detail-table tbody td {
  padding: 8px;
  border-color: rgba(0,0,0,0.05);
}

/* Mobile detail tables */
@media (max-width: 768px) {
  .detail-table thead {
    display: none;
  }
  
  .detail-table, 
  .detail-table tbody, 
  .detail-table tr, 
  .detail-table td {
    display: block;
    width: 100%;
  }
  
  .detail-table tr {
    margin-bottom: 10px;
    background: rgba(248, 249, 250, 0.8);
    border-radius: 10px;
    padding: 12px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
  }
  
  .detail-table td {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 6px 0;
    border: none !important;
    font-size: 0.85rem;
  }
  
  .detail-table td::before {
    content: attr(data-label);
    font-weight: 600;
    color: #1976d2;
    flex: 1;
    text-align: left;
    margin-right: 10px;
  }
  
  .detail-table td span,
  .detail-table td .badge {
    flex: 1;
    text-align: right;
  }
}

/* Empty state */
.empty-state {
  text-align: center;
  padding: 40px;
  color: #666;
}

.empty-state i {
  font-size: 3rem;
  color: #bbb;
  margin-bottom: 15px;
}

/* Responsive utilities */
.mobile-only {
  display: none;
}

@media (max-width: 768px) {
  .mobile-only {
    display: block;
  }
  
  .desktop-only {
    display: none;
  }
}

@media (max-width: 768px) {
  .mobile-cards {
    display: flex;
    flex-direction: column;
    align-items: center;     /* ✅ Tengah */
    justify-content: center;
    width: 100%;
    padding: 0 10px;
    box-sizing: border-box;
  }
}
</style>
</head>
<body>
<div class="container">
    <div class="card p-4">
        <h2 class="text-center">Detail Transaksi Siswa</h2>
        
        <div class="student-info">
            <p><strong>Nama:</strong> <?= htmlspecialchars($siswa['nama_siswa']) ?></p>
            <p><strong>NIS:</strong> <?= htmlspecialchars($siswa['nis']) ?> | <strong>Kelas:</strong> <?= htmlspecialchars($siswa['kelas']) ?></p>
        </div>

        <!-- Desktop Table View -->
        <div class="desktop-only">
            <div class="table-responsive">
                <table class="table table-bordered desktop-table">
                    <thead>
                        <tr>
                            <th>Kode Transaksi</th>
                            <th>Tanggal</th>
                            <th>Total Harga</th>
                            <th>Dibayar</th>
                            <th>Kurang</th>
                            <th>Metode</th>
                            <th>Status</th>
                            <th>Detail Seragam</th>
                            <th>Detail Angsuran</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($q_tran->num_rows > 0): ?>
                        <?php while($t = $q_tran->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($t['kode_transaksi']) ?></td>
                                <td><?= date('d/m/Y', strtotime($t['tanggal'])) ?></td>
                                <td>Rp <?= number_format($t['total_subtotal'],0,',','.') ?></td>
                                <td>Rp <?= number_format($t['dibayar'],0,',','.') ?></td>
                                <td>Rp <?= number_format($t['kurang'],0,',','.') ?></td>
                                <td><span class="badge bg-success"><?= htmlspecialchars($t['metode']) ?></span></td>
                                <td>
                                    <?php if($t['status'] == 'Lunas'): ?>
                                        <span class="badge bg-primary badge-status">Lunas</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning badge-status">Belum Lunas</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#seragam<?= $t['id_transaksi'] ?>">Lihat</button>
                                </td>
                                <td>
                                    <?php if($t['metode'] == 'Kredit'): ?>
                                        <button class="btn btn-info btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#angsuran<?= $t['id_transaksi'] ?>">Lihat</button>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <!-- Detail Seragam Collapse -->
                            <tr>
                                <td colspan="9" class="p-0">
                                    <div class="collapse" id="seragam<?= $t['id_transaksi'] ?>">
                                        <div class="p-3">
                                            <h6 class="text-primary mb-3">Detail Seragam - <?= htmlspecialchars($t['kode_transaksi']) ?></h6>
                                            <table class="table table-sm detail-table">
                                                <thead>
                                                    <tr>
                                                        <th>Nama Seragam</th>
                                                        <th>Jumlah</th>
                                                        <th>Harga</th>
                                                        <th>Subtotal</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $q_seragam = $koneksi->query("
                                                        SELECT td.*, s.nama_seragam 
                                                        FROM tran_detail td
                                                        JOIN seragam s ON td.id_seragam = s.id_seragam
                                                        WHERE td.id_transaksi = ".$t['id_transaksi']."
                                                    ");
                                                    if ($q_seragam->num_rows > 0) {
                                                        while($srg = $q_seragam->fetch_assoc()) {
                                                            echo "<tr>
                                                                <td data-label='Nama Seragam'>".htmlspecialchars($srg['nama_seragam'])."</td>
                                                                <td data-label='Jumlah'>".(int)$srg['jumlah']."</td>
                                                                <td data-label='Harga'>Rp ".number_format($srg['harga'],0,',','.')."</td>
                                                                <td data-label='Subtotal'>Rp ".number_format($srg['subtotal'],0,',','.')."</td>
                                                            </tr>";
                                                        }
                                                    } else {
                                                        echo "<tr><td colspan='4' class='text-center'>Tidak ada detail seragam</td></tr>";
                                                    }
                                                    ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <!-- Detail Angsuran Collapse -->
                            <?php if($t['metode'] == 'Kredit'): ?>
                            <tr>
                                <td colspan="9" class="p-0">
                                    <div class="collapse" id="angsuran<?= $t['id_transaksi'] ?>">
                                        <div class="p-3">
                                            <h6 class="text-info mb-3">Detail Angsuran - <?= htmlspecialchars($t['kode_transaksi']) ?></h6>
                                            <table class="table table-sm detail-table">
                                                <thead>
                                                    <tr>
                                                        <th>Tanggal Bayar</th>
                                                        <th>Jumlah Bayar</th>
                                                        <th>Sisa</th>
                                                        <th>Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $q_bayar = $koneksi->query("SELECT * FROM pembayaran WHERE id_transaksi = ".$t['id_transaksi']." ORDER BY tanggal ASC");
                                                    if ($q_bayar->num_rows > 0) {
                                                        while($b = $q_bayar->fetch_assoc()) {
                                                            echo "<tr>
                                                                <td data-label='Tanggal Bayar'>".date('d/m/Y', strtotime($b['tanggal']))."</td>
                                                                <td data-label='Jumlah Bayar'>Rp ".number_format($b['jumlah_bayar'],0,',','.')."</td>
                                                                <td data-label='Sisa'>Rp ".number_format($b['sisa'],0,',','.')."</td>
                                                                <td data-label='Status'><span class='badge bg-success'>".htmlspecialchars($b['status'])."</span></td>
                                                            </tr>";
                                                        }
                                                    } else {
                                                        echo "<tr><td colspan='4' class='text-center'>Belum ada pembayaran</td></tr>";
                                                    }
                                                    ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="9" class="empty-state">
                            <div>📋</div>
                            <p>Belum ada transaksi</p>
                        </td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Card View -->
        <div class="mobile-cards mobile-only">
            <?php 
            // Reset query for mobile view
            $q_tran_mobile = $koneksi->query("
                SELECT t.*, COALESCE(SUM(td.subtotal),0) AS total_subtotal
                FROM tran t
                LEFT JOIN tran_detail td ON t.id_transaksi = td.id_transaksi
                WHERE t.id_siswa = $id_siswa
                GROUP BY t.id_transaksi
                ORDER BY t.tanggal DESC
            ");
            
            if ($q_tran_mobile->num_rows > 0): 
                while($t = $q_tran_mobile->fetch_assoc()): 
            ?>
                <div class="transaction-card">
                    <div class="transaction-header">
                        <h5><?= htmlspecialchars($t['kode_transaksi']) ?></h5>
                        <small><?= date('d F Y', strtotime($t['tanggal'])) ?></small>
                    </div>
                    
                    <div class="transaction-info">
                        <div class="info-item">
                            <div class="info-label">Total Harga</div>
                            <div class="info-value">Rp <?= number_format($t['total_subtotal'],0,',','.') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Dibayar</div>
                            <div class="info-value">Rp <?= number_format($t['dibayar'],0,',','.') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Kurang</div>
                            <div class="info-value">Rp <?= number_format($t['kurang'],0,',','.') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Metode</div>
                            <div class="info-value"><span class="badge bg-success"><?= htmlspecialchars($t['metode']) ?></span></div>
                        </div>
                    </div>
                    
                    <div class="status-section">
                        <div>
                            <?php if($t['status'] == 'Lunas'): ?>
                                <span class="badge bg-primary badge-status">Lunas</span>
                            <?php else: ?>
                                <span class="badge bg-warning badge-status">Belum Lunas</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <button class="btn btn-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#seragam_mobile<?= $t['id_transaksi'] ?>">
                            Detail Seragam
                        </button>
                        <?php if($t['metode'] == 'Kredit'): ?>
                            <button class="btn btn-info btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#angsuran_mobile<?= $t['id_transaksi'] ?>">
                                Detail Angsuran
                            </button>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Detail Seragam Collapse Mobile -->
                    <div class="collapse mt-3" id="seragam_mobile<?= $t['id_transaksi'] ?>">
                        <h6 class="text-primary mb-3">Detail Seragam</h6>
                        <table class="table table-sm detail-table">
                            <thead>
                                <tr>
                                    <th>Nama Seragam</th>
                                    <th>Jumlah</th>
                                    <th>Harga</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q_seragam_mobile = $koneksi->query("
                                    SELECT td.*, s.nama_seragam 
                                    FROM tran_detail td
                                    JOIN seragam s ON td.id_seragam = s.id_seragam
                                    WHERE td.id_transaksi = ".$t['id_transaksi']."
                                ");
                                if ($q_seragam_mobile->num_rows > 0) {
                                    while($srg = $q_seragam_mobile->fetch_assoc()) {
                                        echo "<tr>
                                            <td data-label='Nama Seragam'>".htmlspecialchars($srg['nama_seragam'])."</td>
                                            <td data-label='Jumlah'>".(int)$srg['jumlah']."</td>
                                            <td data-label='Harga'>Rp ".number_format($srg['harga'],0,',','.')."</td>
                                            <td data-label='Subtotal'>Rp ".number_format($srg['subtotal'],0,',','.')."</td>
                                        </tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4' class='text-center'>Tidak ada detail seragam</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Detail Angsuran Collapse Mobile -->
                    <?php if($t['metode'] == 'Kredit'): ?>
                    <div class="collapse mt-3" id="angsuran_mobile<?= $t['id_transaksi'] ?>">
                        <h6 class="text-info mb-3">Detail Angsuran</h6>
                        <table class="table table-sm detail-table">
                            <thead>
                                <tr>
                                    <th>Tanggal Bayar</th>
                                    <th>Jumlah Bayar</th>
                                    <th>Sisa</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q_bayar_mobile = $koneksi->query("SELECT * FROM pembayaran WHERE id_transaksi = ".$t['id_transaksi']." ORDER BY tanggal ASC");
                                if ($q_bayar_mobile->num_rows > 0) {
                                    while($b = $q_bayar_mobile->fetch_assoc()) {
                                        echo "<tr>
                                            <td data-label='Tanggal Bayar'>".date('d/m/Y', strtotime($b['tanggal']))."</td>
                                            <td data-label='Jumlah Bayar'>Rp ".number_format($b['jumlah_bayar'],0,',','.')."</td>
                                            <td data-label='Sisa'>Rp ".number_format($b['sisa'],0,',','.')."</td>
                                            <td data-label='Status'><span class='badge bg-success'>".htmlspecialchars($b['status'])."</span></td>
                                        </tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4' class='text-center'>Belum ada pembayaran</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            <?php 
                endwhile; 
            else: 
            ?>
                <div class="empty-state">
                    <div>📋</div>
                    <h5>Belum Ada Transaksi</h5>
                    <p>Transaksi Anda akan muncul di sini</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>