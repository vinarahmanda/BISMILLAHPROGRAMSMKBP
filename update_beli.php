<?php
// update_beli.php
include "koneksi.php";

/*
  NOTE:
  - GET ?get_pembelian=1&id=...   -> mengembalikan JSON { success, data: {header..., details: [...] } }
  - POST (edit_pembelian)         -> menerima form multipart, mengembalikan JSON { success, message / error }
*/

// --------------------------
// 1) Ambil list supplier & seragam (untuk select di modal)
// --------------------------
$suppliers = $koneksi->query("SELECT id_supplier, nama_supplier, no_hp FROM supplier WHERE status='aktif' ORDER BY nama_supplier");
$seragams = $koneksi->query("SELECT id_seragam, nama_seragam FROM seragam WHERE status='aktif' ORDER BY nama_seragam");

// prepare arrays for embedding into JS
$js_suppliers = [];
if ($suppliers && $suppliers->num_rows) {
    while ($s = $suppliers->fetch_assoc()) $js_suppliers[] = $s;
}
$js_seragams = [];
if ($seragams && $seragams->num_rows) {
    while ($s = $seragams->fetch_assoc()) $js_seragams[] = $s;
}

// --------------------------
// 2) GET: ambil data pembelian & detail
// --------------------------
if (isset($_GET['get_pembelian']) && intval($_GET['id'])) {
    header('Content-Type: application/json; charset=utf-8');
    $id = intval($_GET['id']);

    $q = $koneksi->query("SELECT p.*, s.id_supplier, s.nama_supplier, s.no_hp 
                          FROM pembelian p
                          LEFT JOIN supplier s ON p.id_supplier = s.id_supplier
                          WHERE p.id_pembelian = $id LIMIT 1");
    if (!$q || $q->num_rows == 0) {
        echo json_encode(["success"=>false, "error"=>"Data pembelian tidak ditemukan"]);
        exit;
    }
    $hdr = $q->fetch_assoc();

    // details
    $q2 = $koneksi->query("SELECT d.id_detail, d.id_seragam, d.harga_beli, d.harga_jual, d.jumlah, d.subtotal, se.nama_seragam
                           FROM pembelian_detail d
                           LEFT JOIN seragam se ON d.id_seragam = se.id_seragam
                           WHERE d.id_pembelian = $id");
    $details = [];
    if ($q2 && $q2->num_rows) {
        while ($r = $q2->fetch_assoc()) $details[] = $r;
    }

    echo json_encode(["success"=>true, "data"=>["header"=>$hdr, "details"=>$details]]);
    exit;
}

// --------------------------
// 3) POST: update pembelian (header + detail)
// --------------------------
if (isset($_POST['edit_pembelian'])) {
    header('Content-Type: application/json; charset=utf-8');
    $uploadDir = __DIR__ . '/uploads/'; // pastikan ada & writable
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $id_pembelian = intval($_POST['edit_id_pembelian'] ?? 0);
    $id_supplier = intval($_POST['edit_supplier'] ?? 0);
    $tanggal = $koneksi->real_escape_string($_POST['edit_tanggal'] ?? date('Y-m-d'));
    $metode = $koneksi->real_escape_string($_POST['edit_metode'] ?? 'tunai');
    $dibayar = floatval($_POST['edit_dibayar'] ?? 0);

    // arrays detail from form
    $arr_id_detail = $_POST['id_detail'] ?? [];         // existing id_detail or empty for new rows
    $arr_id_seragam = $_POST['id_seragam'] ?? [];       // seragam id
    $arr_harga_beli = $_POST['harga_beli'] ?? [];
    $arr_harga_jual = $_POST['harga_jual'] ?? [];
    $arr_jumlah = $_POST['jumlah'] ?? [];
    $arr_subtotal = $_POST['subtotal'] ?? [];

    // deleted detail ids
    $deleted_ids = $_POST['deleted_ids'] ?? []; // array of id_detail to delete

    // get old nota
    $resOld = $koneksi->query("SELECT total, nota_file FROM pembelian WHERE id_pembelian = $id_pembelian LIMIT 1");
    if (!$resOld || $resOld->num_rows==0) {
        echo json_encode(["success"=>false, "error"=>"Data pembelian tidak ditemukan."]);
        exit;
    }
    $old = $resOld->fetch_assoc();
    $nota_old = $old['nota_file'];

    // compute new total from details (trust client but recalc server-side)
    $total = 0.0;
    for ($i=0; $i < count($arr_id_seragam); $i++) {
        $hb = floatval($arr_harga_beli[$i] ?? 0);
        $j  = floatval($arr_jumlah[$i] ?? 0);
        $sub = $hb * $j;
        $total += $sub;
    }
    $sisa_hutang = max(0, $total - $dibayar);
    $metode_auto = ($sisa_hutang == 0) ? 'tunai' : 'kredit';

    // start transaction
    $koneksi->begin_transaction();
    try {
        // handle nota upload (optional)
        $nota_final = $nota_old;
        if (isset($_FILES['edit_nota']) && $_FILES['edit_nota']['error'] !== UPLOAD_ERR_NO_FILE) {
            $f = $_FILES['edit_nota'];
            if ($f['error'] !== UPLOAD_ERR_OK) throw new Exception("Error upload nota");

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $f['tmp_name']);
            finfo_close($finfo);
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!in_array($mime, ['image/jpeg','image/jpg']) || !in_array($ext, ['jpg','jpeg'])) {
                throw new Exception("Format nota harus JPG / JPEG");
            }

            $newName = 'nota_'.time().'_'.bin2hex(random_bytes(6)).'.'.$ext;
            if (!move_uploaded_file($f['tmp_name'], $uploadDir.$newName)) {
                throw new Exception("Gagal menyimpan file nota");
            }
            $nota_final = $koneksi->real_escape_string($newName);

            // delete old file
            if (!empty($nota_old) && file_exists($uploadDir.$nota_old)) @unlink($uploadDir.$nota_old);
        }

        // update header
        $q_up = $koneksi->query("UPDATE pembelian SET 
            id_supplier = ".($id_supplier>0?$id_supplier:"NULL").",
            tanggal = '$tanggal',
            metode_bayar = '$metode_auto',
            dibayar = $dibayar,
            sisa_hutang = $sisa_hutang,
            total = $total,
            nota_file = " . ($nota_final ? "'$nota_final'": "NULL") . "
            WHERE id_pembelian = $id_pembelian
        ");
        if (!$q_up) throw new Exception($koneksi->error);

        // delete marked details
        if (!empty($deleted_ids) && is_array($deleted_ids)) {
            $del_list = array_map('intval', $deleted_ids);
            $del_sql = implode(',', $del_list);
            if (!empty($del_sql)) {
                $kd = $koneksi->query("DELETE FROM pembelian_detail WHERE id_detail IN ($del_sql) AND id_pembelian = $id_pembelian");
                if ($kd === false) throw new Exception($koneksi->error);
            }
        }

        // insert/update details
        for ($i=0; $i<count($arr_id_seragam); $i++) {
            $iddetail = intval($arr_id_detail[$i] ?? 0);
            $idser = intval($arr_id_seragam[$i] ?? 0);
            $harga_beli = floatval($arr_harga_beli[$i] ?? 0);
            $harga_jual = floatval($arr_harga_jual[$i] ?? 0);
            $jumlah = floatval($arr_jumlah[$i] ?? 0);
            $subtotal = floatval($arr_subtotal[$i] ?? ($harga_beli*$jumlah));

            if ($iddetail > 0) {
                // update
                $up = $koneksi->query("UPDATE pembelian_detail SET 
                    id_seragam = $idser,
                    harga_beli = $harga_beli,
                    harga_jual = $harga_jual,
                    jumlah = $jumlah,
                    subtotal = $subtotal
                    WHERE id_detail = $iddetail AND id_pembelian = $id_pembelian
                ");
                if ($up === false) throw new Exception($koneksi->error);
            } else {
                // insert
                $ins = $koneksi->query("INSERT INTO pembelian_detail
                    (id_pembelian, id_seragam, harga_beli, harga_jual, jumlah, subtotal)
                    VALUES ($id_pembelian, $idser, $harga_beli, $harga_jual, $jumlah, $subtotal)
                ");
                if ($ins === false) throw new Exception($koneksi->error);
            }
        }

        $koneksi->commit();
        echo json_encode(["success"=>true, "message"=>"Pembelian berhasil diperbarui"]);
    } catch (Exception $e) {
        $koneksi->rollback();
        echo json_encode(["success"=>false, "error"=>$e->getMessage()]);
    }
    exit;
}

// Jika bukan GET/POST aksi -> lanjut render modal HTML & JS (untuk include)
?>
<!-- ============================================================
     HTML Modal Edit (desain mirip form tambah sesuai screenshot)
     ============================================================ -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
/* sedikit styling agar mirip tampilan kamu */
.modal .section-title {
  background: linear-gradient(90deg,#6EC1FF, #39A8FF);
  color: #fff;
  padding: 10px 14px;
  border-radius: 6px;
  font-weight:600;
}
.input-inline .form-control { display:inline-block; vertical-align:middle; }
.table-detail .form-control { min-width:120px; }
.img-preview { max-width:140px; border-radius:6px; border:1px solid #e9ecef; }
.summary-box { border-radius:10px; padding:12px; background: linear-gradient(90deg,#E6F6FF,#F7FBFF); text-align:center; font-weight:700; }
</style>

<div class="modal fade" id="modalEditPembelian" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <form id="formEditPembelian" class="modal-content" enctype="multipart/form-data">
      <div class="modal-header">
        <h5 class="modal-title">Edit Pembelian</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <input type="hidden" id="edit_id_pembelian" name="edit_id_pembelian">

        <!-- Data Transaksi -->
        <div class="mb-3 section-title">Data Transaksi</div>
        <div class="row g-2 mb-3">
          <div class="col-md-4">
            <label class="form-label">Supplier</label>
            <select id="edit_supplier" name="edit_supplier" class="form-select">
              <option value="">-- Pilih Supplier --</option>
              <?php foreach($js_suppliers as $s): ?>
                <option value="<?= $s['id_supplier'] ?>"><?= htmlspecialchars($s['nama_supplier'] . ' - ' . $s['no_hp']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Tanggal</label>
            <input type="date" id="edit_tanggal" name="edit_tanggal" class="form-control">
          </div>
          <div class="col-md-3">
            <label class="form-label">Metode Bayar</label>
            <select id="edit_metode" name="edit_metode" class="form-select">
              <option value="tunai">Tunai</option>
              <option value="kredit">Kredit</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Dibayar</label>
            <input type="number" id="edit_dibayar" name="edit_dibayar" class="form-control" value="0" step="0.01">
          </div>

          <div class="col-12 mt-2">
            <label class="form-label">Foto Nota Pembelian (jpg/jpeg)</label>
            <input type="file" id="edit_nota" name="edit_nota" accept=".jpg,.jpeg" class="form-control">
            <div id="nota-lama-preview" class="mt-2"></div>
            <div class="form-text">Format file hanya JPG / JPEG. Ukuran maksimal tergantung konfigurasi server.</div>
          </div>
        </div>

        <!-- Barang Dibeli -->
        <div class="mb-3 section-title">Barang Dibeli</div>
        <div class="table-responsive">
          <table class="table table-sm table-detail align-middle">
            <thead>
              <tr>
                <th style="min-width:240px">Barang</th>
                <th style="min-width:120px">Harga Beli</th>
                <th style="min-width:120px">Harga Jual</th>
                <th style="min-width:120px">Jumlah</th>
                <th style="min-width:140px">Subtotal</th>
                <th style="width:60px"></th>
              </tr>
            </thead>
            <tbody id="detail-body">
              <!-- rows dinamically injected -->
            </tbody>
          </table>
        </div>

        <div class="mb-3">
          <button type="button" id="btnTambahBaris" class="btn btn-dark btn-sm">+ Tambah Barang</button>
        </div>

        <!-- Summary -->
        <div class="row g-2">
          <div class="col-md-4">
            <div class="summary-box">Total: <span id="sum-total">Rp 0</span></div>
          </div>
          <div class="col-md-4">
            <div class="summary-box">Dibayar: <span id="sum-dibayar">Rp 0</span></div>
          </div>
          <div class="col-md-4">
            <div class="summary-box">Sisa Hutang: <span id="sum-sisa">Rp 0</span></div>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <input type="hidden" id="deleted_ids" name="deleted_ids" value="">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Pembelian</button>
      </div>
    </form>
  </div>
</div>

<!-- Include Bootstrap JS (if belum ada di halaman) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// embed seragam list & suppliers to JS
const SERAGAM_OPTIONS = <?= json_encode($js_seragams, JSON_HEX_TAG) ?>;
const SUPPLIER_OPTIONS = <?= json_encode($js_suppliers, JSON_HEX_TAG) ?>;

function rupiahFormat(val) {
  return 'Rp ' + Number(val).toLocaleString('id-ID', {maximumFractionDigits:0});
}

// create select element html for seragam
function seragamSelectHtml(selectedId=0) {
  let html = '<select class="form-select form-select-sm id-seragam" name="id_seragam[]">';
  html += '<option value="">-- Pilih Barang --</option>';
  for (let s of SERAGAM_OPTIONS) {
    html += `<option value="${s.id_seragam}" ${s.id_seragam==selectedId ? 'selected' : ''}>${escapeHtml(s.nama_seragam)}</option>`;
  }
  html += '</select>';
  return html;
}

function escapeHtml(str) {
  return String(str).replace(/[&<>"']/g, function(m){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];});
}

// add a new detail row (data optional)
function addDetailRow(data = {}) {
  // default values
  const id_detail = data.id_detail || '';
  const id_seragam = data.id_seragam || '';
  const harga_beli = data.harga_beli || 0;
  const harga_jual = data.harga_jual || 0;
  const jumlah = data.jumlah || 0;
  const subtotal = data.subtotal || (harga_beli * jumlah);

  const tbody = document.getElementById('detail-body');
  const tr = document.createElement('tr');

  tr.innerHTML = `
    <td>
      ${seragamSelectHtml(id_seragam)}
      <input type="hidden" name="id_detail[]" class="id-detail" value="${id_detail}">
    </td>
    <td><input type="number" step="0.01" name="harga_beli[]" class="form-control form-control-sm harga-beli" value="${harga_beli}"></td>
    <td><input type="number" step="0.01" name="harga_jual[]" class="form-control form-control-sm harga-jual" value="${harga_jual}"></td>
    <td><input type="number" step="1" name="jumlah[]" class="form-control form-control-sm jumlah" value="${jumlah}"></td>
    <td><input type="text" name="subtotal[]" class="form-control form-control-sm subtotal" value="${subtotal}" readonly></td>
    <td><button type="button" class="btn btn-sm btn-danger btn-remove-row">X</button></td>
  `;

  tbody.appendChild(tr);
  bindRowEvents(tr);
  recalcTotals();
}

function bindRowEvents(tr) {
  tr.querySelectorAll('.harga-beli, .harga-jual, .jumlah').forEach(el => {
    el.addEventListener('input', function(){
      const row = this.closest('tr');
      recalcRow(row);
      recalcTotals();
    });
  });
  tr.querySelector('.btn-remove-row').addEventListener('click', function(){
    const row = this.closest('tr');
    const idDetailEl = row.querySelector('.id-detail');
    if (idDetailEl && idDetailEl.value) {
      // mark for deletion
      let del = document.getElementById('deleted_ids').value;
      let arr = del ? del.split(',').filter(Boolean) : [];
      arr.push(idDetailEl.value);
      document.getElementById('deleted_ids').value = arr.join(',');
    }
    row.remove();
    recalcTotals();
  });
  // seragam select optional change -> could auto-fill prices (not implemented)
}

function recalcRow(row) {
  const hb = parseFloat(row.querySelector('.harga-beli').value) || 0;
  const j = parseFloat(row.querySelector('.jumlah').value) || 0;
  const sub = hb * j;
  row.querySelector('.subtotal').value = sub.toFixed(2);
}

function recalcTotals() {
  let total = 0;
  document.querySelectorAll('.subtotal').forEach(el => {
    total += parseFloat(el.value || 0);
  });
  const dibayar = parseFloat(document.getElementById('edit_dibayar').value || 0);
  const sisa = Math.max(0, total - dibayar);

  document.getElementById('sum-total').textContent = rupiahFormat(total);
  document.getElementById('sum-dibayar').textContent = rupiahFormat(dibayar);
  document.getElementById('sum-sisa').textContent = rupiahFormat(sisa);
}

// show preview of current nota (file name or thumbnail)
function showNotaPreview(filename) {
  const box = document.getElementById('nota-lama-preview');
  if (!filename) {
    box.innerHTML = '<div class="text-muted small fst-italic">Tidak ada nota tersimpan</div>';
    return;
  }
  box.innerHTML = `<img src="uploads/${filename}" class="img-preview me-2"> <div class="small text-muted d-inline-block align-middle">${escapeHtml(filename)}</div>`;
}

// bukaEdit: dipanggil dari tombol Edit di tabel utama
// Contoh tombol: <button class="btn btn-sm btn-warning" onclick="bukaEdit(<?= $r['id_pembelian'] ?>)">✏️ Edit</button>
function bukaEdit(id) {
  fetch('update_beli.php?get_pembelian=1&id=' + id)
    .then(r => r.json())
    .then(res => {
      if (!res.success) return alert(res.error || 'Gagal memuat data');

      const d = res.data.header;
      const details = res.data.details || [];

      document.getElementById('edit_id_pembelian').value = d.id_pembelian;
      // supplier select
      const selSupplier = document.getElementById('edit_supplier');
      selSupplier.value = d.id_supplier || '';
      document.getElementById('edit_tanggal').value = d.tanggal || '';
      document.getElementById('edit_metode').value = d.metode_bayar || 'tunai';
      document.getElementById('edit_dibayar').value = d.dibayar || 0;
      document.getElementById('deleted_ids').value = '';

      // nota preview
      showNotaPreview(d.nota_file);

      // clear existing detail rows
      document.getElementById('detail-body').innerHTML = '';
      // add rows
      if (details.length) {
        details.forEach(row => {
          addDetailRow({
            id_detail: row.id_detail,
            id_seragam: row.id_seragam,
            harga_beli: row.harga_beli,
            harga_jual: row.harga_jual,
            jumlah: row.jumlah,
            subtotal: row.subtotal
          });
        });
      } else {
        // add an empty row if none
        addDetailRow();
      }

      recalcTotals();
      // show modal
      new bootstrap.Modal(document.getElementById('modalEditPembelian')).show();
    })
    .catch(err => alert('Gagal memuat data: ' + err));
}

// add initial event handlers
document.getElementById('btnTambahBaris').addEventListener('click', function(){
  addDetailRow();
});

// recalc totals when dibayar changed
document.getElementById('edit_dibayar').addEventListener('input', recalcTotals);

// preview nota baru when choose file (show thumbnail)
document.getElementById('edit_nota').addEventListener('change', function(e){
  const f = this.files[0];
  if (!f) return;
  if (!f.type.startsWith('image/')) return;
  const reader = new FileReader();
  reader.onload = function(ev) {
    document.getElementById('nota-lama-preview').innerHTML = `<img src="${ev.target.result}" class="img-preview"> <div class="small text-muted d-inline-block align-middle">Preview (belum disimpan)</div>`;
  };
  reader.readAsDataURL(f);
});

// submit form via AJAX (multipart)
document.getElementById('formEditPembelian').addEventListener('submit', function(e){
  e.preventDefault();
  const form = e.target;
  const fd = new FormData(form);
  // append flag
  fd.append('edit_pembelian', '1');

  // deleted ids handled via hidden field as CSV
  // send AJAX
  fetch('update_beli.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
      if (res.success) {
        alert(res.message || 'Berhasil disimpan');
        location.reload();
      } else {
        alert(res.error || 'Gagal menyimpan');
      }
    })
    .catch(err => alert('Error: ' + err));
});
</script>
