<?php
include "koneksi.php";
file_put_contents("debug_get.log", print_r($_GET, true));

header('Content-Type: application/json');

// 🛠️ Debugging sementara (bisa hapus setelah normal)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 🆔 Ambil ID dari GET
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    echo json_encode(["error" => "ID tidak valid"]);
    exit;
}

// 📦 Ambil data pembelian utama
$qPembelian = $koneksi->query("SELECT * FROM pembelian WHERE id_pembelian = $id");
if (!$qPembelian || $qPembelian->num_rows == 0) {
    echo json_encode(["error" => "Data pembelian tidak ditemukan"]);
    exit;
}
$pembelian = $qPembelian->fetch_assoc();

// 📦 Ambil detail barangnya
$qDetail = $koneksi->query("
    SELECT d.*, s.nama_seragam 
    FROM pembelian_detail d 
    JOIN seragam s ON d.id_seragam = s.id_seragam
    WHERE d.id_pembelian = $id
");
$detail = [];
if ($qDetail) {
    while ($row = $qDetail->fetch_assoc()) {
        $detail[] = [
            "id_seragam"   => intval($row['id_seragam']),
            "nama_seragam" => $row['nama_seragam'],
            "harga_beli"   => floatval($row['harga_beli']),
            "harga_jual"   => floatval($row['harga_jual']),
            "jumlah"       => intval($row['jumlah']),
            "subtotal"     => floatval($row['subtotal'])
        ];
    }
}

// 📦 Ambil semua seragam untuk dropdown
$qSeragam = $koneksi->query("SELECT id_seragam, nama_seragam FROM seragam WHERE status='aktif'");
$seragam_list = [];
if ($qSeragam) {
    while ($s = $qSeragam->fetch_assoc()) {
        $seragam_list[] = [
            "id_seragam"   => intval($s['id_seragam']),
            "nama_seragam" => $s['nama_seragam']
        ];
    }
}

// 🧮 Pastikan semua nilai numeric dikonversi supaya JS tidak bingung
$response = [
    "id_pembelian" => intval($pembelian['id_pembelian']),
    "id_supplier"  => intval($pembelian['id_supplier']),
    "tanggal"      => $pembelian['tanggal'],
    "total"        => floatval($pembelian['total']),
    "dibayar"      => floatval($pembelian['dibayar']),
    "sisa_hutang"  => floatval($pembelian['sisa_hutang']),
    "metode_bayar" => $pembelian['metode_bayar'],
    "nota_file"    => $pembelian['nota_file'] ?? '',
    "detail"       => $detail,
    "seragam_list" => $seragam_list
];

// 📤 Kirim data JSON
echo json_encode($response, JSON_PRETTY_PRINT);
?>
