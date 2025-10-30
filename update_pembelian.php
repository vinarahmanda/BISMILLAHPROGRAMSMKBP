<?php
include "koneksi.php";
if (session_status() == PHP_SESSION_NONE) session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_pembelian'])) {
    $id_pembelian = intval($_POST['edit_id_pembelian'] ?? 0);
    $tanggal      = $koneksi->real_escape_string($_POST['edit_tanggal'] ?? date('Y-m-d'));
    $dibayar      = floatval($_POST['edit_dibayar'] ?? 0);
    $id_supplier  = intval($_POST['edit_supplier'] ?? 0);

    $koneksi->begin_transaction();
    try {
        // === Proses upload nota baru (jika ada) ===
        $nota_file = $_POST['edit_nota_file_old'] ?? '';
        
        if (isset($_FILES['edit_nota']) && $_FILES['edit_nota']['error'] != UPLOAD_ERR_NO_FILE) {
            $f = $_FILES['edit_nota'];
            if ($f['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("Error upload file nota");
            }

            $targetDir = __DIR__ . "/uploads/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }

            $allowed = ['image/jpeg', 'image/jpg'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $f['tmp_name']);
            finfo_close($finfo);
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));

            if (!in_array($mime, $allowed) || !in_array($ext, ['jpg', 'jpeg'])) {
                throw new Exception("Format nota harus JPG/JPEG");
            }

            $fileName = 'nota_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            $targetPath = $targetDir . $fileName;

            if (move_uploaded_file($f['tmp_name'], $targetPath)) {
                // Hapus file lama jika ada
                if (!empty($nota_file) && file_exists($targetDir . $nota_file)) {
                    @unlink($targetDir . $nota_file);
                }
                $nota_file = $fileName;
            } else {
                throw new Exception("Gagal menyimpan file nota");
            }
        }

        // === Hitung total dari detail barang ===
        $total = 0;
        if (!empty($_POST['barang']) && is_array($_POST['barang'])) {
            foreach ($_POST['barang'] as $i => $id_seragam) {
                $harga_beli = floatval($_POST['harga_beli'][$i] ?? 0);
                $jumlah = intval($_POST['jumlah'][$i] ?? 0);
                $total += $harga_beli * $jumlah;
            }
        }

        // Validasi dibayar
        if ($dibayar > $total) {
            throw new Exception("Nominal dibayar tidak boleh lebih besar dari total");
        }

        // Tentukan metode bayar dan sisa hutang
        if ($dibayar == $total) {
            $sisa = 0;
            $metode = 'tunai';
        } else {
            $sisa = $total - $dibayar;
            $metode = 'kredit';
        }

        // === Update tabel pembelian ===
        $nota_sql = $nota_file ? "'" . $koneksi->real_escape_string($nota_file) . "'" : "NULL";
        $sql = "UPDATE pembelian 
                SET id_supplier = $id_supplier, 
                    tanggal = '$tanggal', 
                    metode_bayar = '$metode', 
                    total = $total, 
                    dibayar = $dibayar, 
                    sisa_hutang = $sisa,
                    nota_file = $nota_sql
                WHERE id_pembelian = $id_pembelian";
        
        if (!$koneksi->query($sql)) {
            throw new Exception("Gagal update pembelian: " . $koneksi->error);
        }

        // === Hapus detail lama ===
        if (!$koneksi->query("DELETE FROM pembelian_detail WHERE id_pembelian = $id_pembelian")) {
            throw new Exception("Gagal hapus detail lama: " . $koneksi->error);
        }

        // === Insert ulang detail barang ===
        if (!empty($_POST['barang']) && is_array($_POST['barang'])) {
            $sqlDetail = "INSERT INTO pembelian_detail 
                          (id_pembelian, id_seragam, harga_beli, harga_jual, jumlah, subtotal) 
                          VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $koneksi->prepare($sqlDetail);
            
            if (!$stmt) {
                throw new Exception("Gagal prepare statement: " . $koneksi->error);
            }

            foreach ($_POST['barang'] as $i => $id_seragam) {
                $id_seragam = intval($id_seragam);
                $harga_beli = floatval($_POST['harga_beli'][$i] ?? 0);
                $harga_jual = floatval($_POST['harga_jual'][$i] ?? 0);
                $jumlah = intval($_POST['jumlah'][$i] ?? 0);
                $subtotal = $harga_beli * $jumlah;

                $stmt->bind_param("iiddid", $id_pembelian, $id_seragam, $harga_beli, $harga_jual, $jumlah, $subtotal);
                
                if (!$stmt->execute()) {
                    throw new Exception("Gagal insert detail: " . $stmt->error);
                }
            }
            $stmt->close();
        }

        $koneksi->commit();
        echo "<script>alert('✅ Pembelian berhasil diperbarui!'); window.location='index.php?page=pembelian';</script>";
        exit;

    } catch (Exception $e) {
        $koneksi->rollback();
        echo "<script>alert('❌ Gagal memperbarui: " . addslashes($e->getMessage()) . "'); window.location='index.php?page=pembelian';</script>";
        exit;
    }
} else {
    echo "<script>alert('⚠️ Akses tidak valid!'); window.location='index.php?page=pembelian';</script>";
    exit;
}
?>