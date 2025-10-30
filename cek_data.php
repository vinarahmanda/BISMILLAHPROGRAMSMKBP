<?php
include "koneksi.php";

$res = $koneksi->query("SELECT id_pembelian, id_supplier, tanggal, metode_bayar, total, dibayar, sisa_hutang 
                        FROM pembelian");

if (!$res) {
    die("SQL Error: " . $koneksi->error);
}

echo "<h3>Data di tabel pembelian:</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Supplier</th><th>Tanggal</th><th>Metode</th><th>Total</th><th>Dibayar</th><th>Sisa</th></tr>";

while ($row = $res->fetch_assoc()) {
    echo "<tr>
            <td>{$row['id_pembelian']}</td>
            <td>{$row['id_supplier']}</td>
            <td>{$row['tanggal']}</td>
            <td>{$row['metode_bayar']}</td>
            <td>{$row['total']}</td>
            <td>{$row['dibayar']}</td>
            <td>{$row['sisa_hutang']}</td>
          </tr>";
}
echo "</table>";
