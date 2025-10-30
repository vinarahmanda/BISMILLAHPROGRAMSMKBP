<?php
include "koneksi.php";

// Ambil transaksi
// Ambil transaksi
if (isset($_POST['getTransaksi']) && isset($_POST['id_siswa'])) {
    $id_siswa = mysqli_real_escape_string($koneksi, $_POST['id_siswa']);
    $sql = "SELECT t.id_transaksi, t.kode_transaksi, t.tanggal, 
                   sg.nama_seragam, 
                   d.harga, d.jumlah, d.subtotal, 
                   t.dibayar, t.kurang, t.metode, t.status
            FROM tran t
            JOIN tran_detail d ON t.id_transaksi = d.id_transaksi
            JOIN seragam sg ON d.id_seragam = sg.id_seragam
            WHERE t.id_siswa = '$id_siswa'
            ORDER BY t.tanggal DESC, t.id_transaksi DESC, d.id_detail ASC";
    $q = mysqli_query($koneksi, $sql);

    if (mysqli_num_rows($q) > 0) {

        // 🧠 Kumpulkan dulu transaksi ke dalam array terstruktur
        $transaksi = [];
        while ($row = mysqli_fetch_assoc($q)) {
            $id = $row['id_transaksi'];
            if (!isset($transaksi[$id])) {
                $transaksi[$id] = [
                    'kode_transaksi' => $row['kode_transaksi'],
                    'tanggal'        => $row['tanggal'],
                    'dibayar'        => $row['dibayar'],
                    'kurang'         => $row['kurang'],
                    'metode'         => $row['metode'],
                    'status'         => $row['status'],
                    'detail'         => []
                ];
            }
            $transaksi[$id]['detail'][] = [
                'nama_seragam' => $row['nama_seragam'],
                'harga'        => $row['harga'],
                'jumlah'       => $row['jumlah'],
                'subtotal'     => $row['subtotal']
            ];
        }

        // 🖨️ Tampilkan tabel
        echo "<table border='1' width='100%' style='border-collapse:collapse;'>
                <tr style='background:#3498db;color:#fff;'>
                  <th>Kode</th><th>Tanggal</th><th>Seragam</th>
                  <th>Harga</th><th>Jumlah</th><th>Subtotal</th>
                  <th>Dibayar</th><th>Kurang</th>
                  <th>Metode</th><th>Status</th>
                </tr>";

        foreach ($transaksi as $id => $t) {
            $rowspan = count($t['detail']); // jumlah detail barang
            $firstRow = true;

            foreach ($t['detail'] as $d) {
                echo "<tr>";

                if ($firstRow) {
                    echo "<td rowspan='{$rowspan}'>{$t['kode_transaksi']}</td>";
                    echo "<td rowspan='{$rowspan}'>{$t['tanggal']}</td>";
                }

                echo "<td>{$d['nama_seragam']}</td>";
                echo "<td>Rp " . number_format($d['harga'], 0, ",", ".") . "</td>";
                echo "<td>{$d['jumlah']}</td>";
                echo "<td>Rp " . number_format($d['subtotal'], 0, ",", ".") . "</td>";

                if ($firstRow) {
                    echo "<td rowspan='{$rowspan}'>Rp " . number_format($t['dibayar'], 0, ",", ".") . "</td>";
                    echo "<td rowspan='{$rowspan}'>Rp " . number_format($t['kurang'], 0, ",", ".") . "</td>";
                    echo "<td rowspan='{$rowspan}'>{$t['metode']}</td>";
                    echo "<td rowspan='{$rowspan}'>{$t['status']}</td>";
                    $firstRow = false;
                }

                echo "</tr>";
            }
        }

        echo "</table>";
    } else {
        echo "<p style='color:red;'>Belum ada transaksi untuk siswa ini.</p>";
    }
    exit;
}


// Ambil data siswa
if (isset($_POST['getSiswa']) && isset($_POST['id_siswa'])) {
    $id = mysqli_real_escape_string($koneksi, $_POST['id_siswa']);
    $q = mysqli_query($koneksi, "SELECT * FROM siswa WHERE id_siswa='$id'");
    echo json_encode(mysqli_fetch_assoc($q));
    exit;
}

// Update siswa
if (isset($_POST['updateSiswa'])) {
    $id    = mysqli_real_escape_string($koneksi, $_POST['id_siswa']);
    $nama  = mysqli_real_escape_string($koneksi, $_POST['nama_siswa']);
    $kelas = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $telp  = mysqli_real_escape_string($koneksi, $_POST['no_telp']);

    // 🛠️ Ambil NIS lama supaya tidak hilang saat update
    $cekNIS = mysqli_query($koneksi, "SELECT nis FROM siswa WHERE id_siswa='$id'");
    $rowNIS = mysqli_fetch_assoc($cekNIS);
    $nis    = $rowNIS['nis'];

    // 🔁 Update data siswa + pertahankan NIS
    $sql = "UPDATE siswa 
            SET nis='$nis', nama_siswa='$nama', kelas='$kelas', no_telp='$telp'
            WHERE id_siswa='$id'";

    if (mysqli_query($koneksi, $sql)) {
        echo "sukses";
    } else {
        echo "gagal";
    }
    exit;
}

?>
