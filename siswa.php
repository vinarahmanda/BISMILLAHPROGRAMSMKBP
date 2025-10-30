<?php
include "koneksi.php";

// --- Pagination ---
$limit = 5;
$halaman = isset($_GET['halaman']) ? max(1, (int)$_GET['halaman']) : 1;
$offset = ($halaman - 1) * $limit;

$totalQuery = $koneksi->query("SELECT COUNT(*) as total FROM siswa");
$totalData = $totalQuery->fetch_assoc()['total'];
$totalPages = ceil($totalData / $limit);

$q = $koneksi->query("SELECT * FROM siswa ORDER BY nama_siswa ASC LIMIT $limit OFFSET $offset");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Data Siswa</title>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<style>
/* ========== GAYA DIPERSINGKAT ========== */
body{font-family:'Segoe UI',sans-serif;background:linear-gradient(120deg,#dff6ff,#ffffff,#cdefff,#e6f7ff);min-height:100vh;padding:20px;}
h2{text-align:center;font-size:2.2rem;font-weight:700;background:linear-gradient(90deg,#007bff,#00c6ff);-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:20px;}
table{width:100%;border-collapse:collapse;background:#fff;border-radius:12px;box-shadow:0 6px 20px rgba(0,0,0,0.15);}
th,td{padding:12px 16px;border-bottom:1px solid #eee;text-align:left;}
thead{background:linear-gradient(90deg,#2980b9,#3498db);color:#fff;}
.btn-view,.btn-edit{padding:6px 12px;border:none;border-radius:8px;cursor:pointer;color:#fff;}
.btn-view{background:#27ae60;} .btn-view:hover{background:#219150;}
.btn-edit{background:#e67e22;} .btn-edit:hover{background:#cf711a;}
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);padding:20px;z-index:9999;}
.modal-content{background:#fff;max-width:600px;margin:60px auto;padding:30px;border-radius:18px;position:relative;}
.close{position:absolute;right:20px;top:15px;font-size:24px;cursor:pointer;}
.form-group{margin-bottom:14px;}
label{display:block;margin-bottom:6px;font-weight:600;}
input{width:100%;padding:8px;border:1px solid #ccc;border-radius:6px;}
.btn-save{background:#2980b9;color:#fff;padding:10px 18px;border:none;border-radius:8px;cursor:pointer;font-weight:700;}
.btn-save:hover{background:#1c5980;}
.search-box{text-align:center;margin-bottom:20px;}
.search-box input{padding:10px;width:250px;border-radius:8px;border:1px solid #ccc;}
.btn-reset{background:#e74c3c;padding:10px 16px;border:none;color:#fff;border-radius:8px;cursor:pointer;margin-left:10px;}
.btn-reset:hover{background:#c0392b;}
#dataTransaksi ul{list-style:none;padding-left:0;}
#dataTransaksi li{padding:8px 0;border-bottom:1px solid #ddd;}

/* ========== PAGINATION STYLE ========== */
.pagination-wrapper{text-align:center;margin-top:30px;padding:20px;}
.pagination{display:inline-flex;list-style:none;padding:0;margin:0;gap:8px;align-items:center;}
.pagination .page-item{display:inline-block;}
.pagination .page-link{
  display:inline-block;
  padding:10px 15px;
  text-decoration:none;
  border-radius:8px;
  font-weight:600;
  transition:all 0.3s ease;
  background:#fff;
  color:#2980b9;
  border:2px solid #2980b9;
  cursor:pointer;
}
.pagination .page-link:hover{
  background:#2980b9;
  color:#fff;
  transform:translateY(-2px);
  box-shadow:0 4px 12px rgba(41,128,185,0.3);
}
.pagination .page-item.active .page-link{
  background:linear-gradient(135deg,#2980b9,#3498db);
  color:#fff;
  border:2px solid #2980b9;
  box-shadow:0 4px 12px rgba(41,128,185,0.4);
  cursor:default;
}
.pagination .page-item.disabled .page-link{
  background:#ecf0f1;
  color:#95a5a6;
  border:2px solid #bdc3c7;
  cursor:not-allowed;
  pointer-events:none;
}
.page-info{
  text-align:center;
  margin-top:15px;
  color:#7f8c8d;
  font-size:0.95rem;
  font-weight:500;
}
</style>
</head>
<body>

<h2>📚 Data Siswa</h2>

<div class="search-box">
  <input type="text" id="searchInput" placeholder="Cari nama siswa...">
  <button class="btn-reset" onclick="resetFilter()">Reset</button>
</div>

<table id="siswaTable">
  <thead>
    <tr>
      <th>NIS</th><th>Nama</th><th>Kelas</th><th>No Telp</th><th>Transaksi</th><th>Aksi</th>
    </tr>
  </thead>
  <tbody>
<?php if ($q->num_rows > 0): ?>
  <?php while($row = $q->fetch_assoc()): ?>
    <tr>
      <td><?= htmlspecialchars($row['nis']) ?></td>
      <td class="nama"><?= htmlspecialchars($row['nama_siswa']) ?></td>
      <td><?= htmlspecialchars($row['kelas']) ?></td>
      <td><?= htmlspecialchars($row['no_telp']) ?></td>
      <td><button class="btn-view" onclick="showTransaksi('<?= $row['id_siswa'] ?>','<?= htmlspecialchars($row['nama_siswa']) ?>')">Lihat Transaksi</button></td>
      <td><button class="btn-edit" onclick="editSiswa('<?= $row['id_siswa'] ?>')">Edit</button></td>
    </tr>
  <?php endwhile; ?>
<?php else: ?>
  <tr><td colspan="6" style="text-align:center;padding:20px;">Tidak ada data siswa</td></tr>
<?php endif; ?>
  </tbody>
</table>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div class="pagination-wrapper">
  <nav>
    <ul class="pagination">
      <!-- Tombol Previous -->
      <li class="page-item <?= ($halaman <= 1) ? 'disabled' : '' ?>">
        <a class="page-link" href="<?= ($halaman > 1) ? 'index.php?page=siswa&halaman=' . ($halaman - 1) : '#' ?>">← Prev</a>
      </li>
      
      <?php
      $range = 2; // Jumlah halaman di kiri & kanan halaman aktif
      
      // Halaman pertama
      if ($halaman > $range + 1) {
        echo '<li class="page-item"><a class="page-link" href="index.php?page=siswa&halaman=1">1</a></li>';
        if ($halaman > $range + 2) {
          echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
      }
      
      // Halaman di sekitar halaman aktif
      for ($i = max(1, $halaman - $range); $i <= min($totalPages, $halaman + $range); $i++) {
        if ($i == $halaman) {
          echo '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
        } else {
          echo '<li class="page-item"><a class="page-link" href="index.php?page=siswa&halaman=' . $i . '">' . $i . '</a></li>';
        }
      }
      
      // Halaman terakhir
      if ($halaman < $totalPages - $range) {
        if ($halaman < $totalPages - $range - 1) {
          echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        echo '<li class="page-item"><a class="page-link" href="index.php?page=siswa&halaman=' . $totalPages . '">' . $totalPages . '</a></li>';
      }
      ?>
      
      <!-- Tombol Next -->
      <li class="page-item <?= ($halaman >= $totalPages) ? 'disabled' : '' ?>">
        <a class="page-link" href="<?= ($halaman < $totalPages) ? 'index.php?page=siswa&halaman=' . ($halaman + 1) : '#' ?>">Next →</a>
      </li>
    </ul>
  </nav>
  
  <div class="page-info">
    Halaman <?= $halaman ?> dari <?= $totalPages ?> | Total Data: <?= $totalData ?>
  </div>
</div>
<?php endif; ?>

<!-- Modal Transaksi -->
<div id="modalTransaksi" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeModal('modalTransaksi')">&times;</span>
    <h3 id="judulTransaksi">📜 Data Transaksi</h3>
    <div id="dataTransaksi" style="max-height:400px;overflow-y:auto;padding-top:10px;"></div>
  </div>
</div>

<!-- Modal Edit -->
<div id="modalEdit" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeModal('modalEdit')">&times;</span>
    <h3>✏️ Edit Data Siswa</h3>
    <form id="formEdit">
      <input type="hidden" name="id_siswa" id="edit_id">
      <div class="form-group"><label>Nama Siswa</label><input type="text" name="nama_siswa" id="edit_nama" required></div>
      <div class="form-group"><label>Kelas</label><input type="text" name="kelas" id="edit_kelas" required></div>
      <div class="form-group"><label>No Telp</label><input type="text" name="no_telp" id="edit_telp" required></div>
      <button type="submit" class="btn-save">💾 Simpan Perubahan</button>
    </form>
  </div>
</div>

<script>
// 🔍 Filter nama realtime
$("#searchInput").on("keyup", function(){
  let val = $(this).val().toLowerCase().trim();
  $("#siswaTable tbody tr").filter(function(){
    $(this).toggle($(this).find(".nama").text().toLowerCase().indexOf(val) > -1);
  });
});

window.resetFilter = function(){
  $("#searchInput").val("");
  $("#siswaTable tbody tr").show();
}

// 📜 Lihat transaksi
window.showTransaksi = function(id, nama){
  $("#judulTransaksi").text("📜 Data Transaksi - " + nama.toUpperCase());
  $.post("ajax_siswa.php", {getTransaksi:1, id_siswa:id}, function(data){
    $("#dataTransaksi").html(data);
    $("#modalTransaksi").fadeIn(200);
  });
}

// ✏️ Ambil data untuk diedit
window.editSiswa = function(id){
  $.post("ajax_siswa.php", {getSiswa:1, id_siswa:id}, function(data){
    let s = JSON.parse(data);
    $("#edit_id").val(s.id_siswa);
    $("#edit_nama").val(s.nama_siswa);
    $("#edit_kelas").val(s.kelas);
    $("#edit_telp").val(s.no_telp);
    $("#modalEdit").fadeIn(200);
  });
}

// 💾 Update data
$("#formEdit").submit(function(e){
  e.preventDefault();
  $.post("ajax_siswa.php", $(this).serialize() + "&updateSiswa=1", function(res){
    if(res.trim() === "sukses"){
      alert("✅ Data berhasil diperbarui!");
      location.reload();
    } else {
      alert("❌ Gagal memperbarui data.\n" + res);
    }
  });
});

window.closeModal = function(id){ $("#"+id).fadeOut(200); }
</script>
</body>
</html>