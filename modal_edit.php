<?php
include "koneksi.php";
if (session_status() == PHP_SESSION_NONE) session_start();

/* ---------------------------
   🛠️ HANDLE: Update Pembelian
--------------------------- */
if (isset($_POST['edit_pembelian'])) {
    $id       = intval($_POST['edit_id_pembelian'] ?? 0);
    $tanggal  = $koneksi->real_escape_string($_POST['edit_tanggal'] ?? date('Y-m-d'));
    $dibayar  = floatval($_POST['edit_dibayar'] ?? 0);
    $supplier = intval($_POST['edit_supplier'] ?? 0);

    $koneksi->begin_transaction();
    try {
        // 🔁 Upload nota jika baru
        $nota_filename_db = $_POST['edit_nota_file_old'] ?? null;
        if (isset($_FILES['edit_nota']) && $_FILES['edit_nota']['error'] != UPLOAD_ERR_NO_FILE) {
            $f = $_FILES['edit_nota'];
            if ($f['error'] !== UPLOAD_ERR_OK) throw new Exception("Error upload file nota");

            $allowed = ['image/jpeg', 'image/jpg'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $f['tmp_name']);
            finfo_close($finfo);
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));

            if (!in_array($mime, $allowed) || !in_array($ext, ['jpg', 'jpeg'])) {
                throw new Exception("Format nota harus JPG/JPEG");
            }

            $newName = 'nota_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $newName)) {
                throw new Exception("Gagal menyimpan file nota");
            }
            $nota_filename_db = $koneksi->real_escape_string($newName);

            if (!empty($_POST['edit_nota_file_old']) && file_exists(__DIR__ . '/uploads/' . $_POST['edit_nota_file_old'])) {
                @unlink(__DIR__ . '/uploads/' . $_POST['edit_nota_file_old']);
            }
        }

        // 🧹 Hapus detail lama
        $koneksi->query("DELETE FROM pembelian_detail WHERE id_pembelian = $id");

        $total = 0;
        foreach ($_POST['barang'] as $i => $id_seragam) {
            $id_seragam = intval($id_seragam);
            $harga_beli = floatval($_POST['harga_beli'][$i]);
            $harga_jual = floatval($_POST['harga_jual'][$i]);
            $jumlah     = intval($_POST['jumlah'][$i]);
            $subtotal   = $harga_beli * $jumlah;
            $total     += $subtotal;

            $koneksi->query("INSERT INTO pembelian_detail (id_pembelian, id_seragam, harga_beli, harga_jual, jumlah, subtotal) 
                             VALUES ($id, $id_seragam, $harga_beli, $harga_jual, $jumlah, $subtotal)");
        }

        if ($dibayar > $total) {
            throw new Exception("Nominal dibayar tidak boleh lebih besar dari total");
        } elseif ($dibayar == $total) {
            $sisa = 0;
            $metode = 'tunai';
        } else {
            $sisa = $total - $dibayar;
            $metode = 'kredit';
        }

        // 💾 Update pembelian utama
        $sql = "UPDATE pembelian 
                SET id_supplier='$supplier', tanggal='$tanggal', metode_bayar='$metode', total='$total', dibayar='$dibayar', 
                    sisa_hutang='$sisa', nota_file=" . ($nota_filename_db ? "'$nota_filename_db'" : "NULL") . " 
                WHERE id_pembelian = $id";
        if (!$koneksi->query($sql)) throw new Exception($koneksi->error);

        $koneksi->commit();
        echo "<script>alert('✅ Pembelian berhasil diperbarui!'); window.location='index.php?page=pembelian';</script>";
        exit;
    } catch (Exception $e) {
        $koneksi->rollback();
        echo "<script>alert('❌ Gagal memperbarui: " . addslashes($e->getMessage()) . "'); window.location='index.php?page=pembelian';</script>";
        exit;
    }
}
?>

<!-- ✏️ MODAL: Edit Pembelian -->
<div class="modal fade" id="modalEdit" tabindex="-1" aria-labelledby="modalEditLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl">
    <form class="modal-content" enctype="multipart/form-data" method="POST">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">✏️ Edit Pembelian</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <input type="hidden" name="edit_id_pembelian" id="edit_id_pembelian">
        <input type="hidden" name="edit_nota_file_old" id="edit_nota_file_old" value="">
        <input type="hidden" name="edit_pembelian" value="1">

        <div class="row mb-3">
          <div class="col-md-4">
            <label class="form-label">Supplier</label>
            <select name="edit_supplier" id="edit_supplier" class="form-select" required>
              <option value="">-- Pilih Supplier --</option>
              <?php
              $sup = $koneksi->query("SELECT id_supplier, nama_supplier FROM supplier");
              while ($s = $sup->fetch_assoc()) {
                  echo "<option value='{$s['id_supplier']}'>{$s['nama_supplier']}</option>";
              }
              ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Tanggal</label>
            <input type="date" name="edit_tanggal" id="edit_tanggal" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Dibayar</label>
            <input type="number" name="edit_dibayar" id="edit_dibayar" class="form-control" min="0" step="1000">
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Ubah Nota (jpg/jpeg)</label>
          <input type="file" name="edit_nota" id="edit_nota" accept=".jpg,.jpeg,image/jpeg" class="form-control">
          <div id="edit-nota-preview" class="mt-2 text-center text-muted small fst-italic"></div>
        </div>

        <h5 class="fw-bold mt-4 mb-3">📦 Barang Dibeli</h5>
        <div class="table-responsive">
          <table class="table table-bordered align-middle text-center" id="barang-table">
            <thead class="table-light">
              <tr>
                <th>Nama Seragam</th>
                <th>Harga Beli</th>
                <th>Harga Jual</th>
                <th>Jumlah</th>
                <th>Subtotal</th>
              </tr>
            </thead>
            <tbody id="barang-wrapper"></tbody>
          </table>
        </div>

        <div class="row mt-4">
          <div class="col-md-4">
            <label class="form-label">Total</label>
            <input type="text" class="form-control" id="total_display" readonly>
          </div>
          <div class="col-md-4">
            <label class="form-label">Sisa Hutang</label>
            <input type="text" class="form-control" id="sisa_display" readonly>
          </div>
          <div class="col-md-4">
            <label class="form-label">Metode Bayar</label>
            <input type="text" class="form-control" id="metode_bayar" readonly>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-success px-4">💾 Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
// 🔥 Hapus event listener lama saat modal ditutup
$('#modalEdit').on('hidden.bs.modal', function() {
  $('#barang-wrapper').off();
  $('#edit_dibayar').off();
});

$(document).on('click', '.btn-edit', function() {
  const id = $(this).data('id');
  if (!id || id <= 0) {
    alert("❌ ID pembelian tidak ditemukan!");
    return;
  }
  $('#edit_id_pembelian').val(id);

  $.ajax({
    url: 'get_pembelian_barang.php',
    type: 'GET',
    data: { id: id },
    dataType: 'json',
    success: function(data) {
      if (data.error) {
        alert("⚠️ " + data.error);
        return;
      }

      // 🗓️ Set nilai dasar
      $('#edit_tanggal').val(data.tanggal);
      $('#edit_supplier').val(data.id_supplier);
      $('#edit_dibayar').val(parseFloat(data.dibayar || 0));

      // 🧾 Nota preview
      const notaFile = data.nota_file || '';
      if (notaFile.trim() !== '') {
        $('#edit-nota-preview').html(`<img src="./uploads/${notaFile}" class="img-thumbnail" style="max-width:160px;">`);
        $('#edit_nota_file_old').val(notaFile);
      } else {
        $('#edit-nota-preview').html('<div class="text-muted mt-2">Tidak ada nota</div>');
        $('#edit_nota_file_old').val('');
      }

      // 📦 Barang detail
      const wrap = $('#barang-wrapper');
      wrap.empty();

      if (data.detail && data.detail.length > 0) {
        data.detail.forEach(d => {
          let options = `<option value="">-- Pilih Seragam --</option>`;
          data.seragam_list.forEach(s => {
            const selected = s.id_seragam == d.id_seragam ? 'selected' : '';
            options += `<option value="${s.id_seragam}" ${selected}>${s.nama_seragam}</option>`;
          });

          const hargaBeli = parseFloat(d.harga_beli) || 0;
          const hargaJual = parseFloat(d.harga_jual) || 0;
          const jumlah = parseInt(d.jumlah) || 0;
          const subtotal = hargaBeli * jumlah;

          wrap.append(`
            <tr>
              <td>
                <select name="barang[]" class="form-select barang-select" required>
                  ${options}
                </select>
              </td>
              <td><input type="number" name="harga_beli[]" value="${hargaBeli}" class="form-control harga-beli" step="0.01" required></td>
              <td><input type="number" name="harga_jual[]" value="${hargaJual}" class="form-control harga-jual" step="0.01" required></td>
              <td><input type="number" name="jumlah[]" value="${jumlah}" class="form-control jumlah" min="1" required></td>
              <td class="subtotal" data-value="${subtotal}">Rp ${formatRupiah(subtotal)}</td>
            </tr>
          `);
        });
      } else {
        wrap.append(`<tr><td colspan="5" class="text-center text-muted">Tidak ada data barang</td></tr>`);
      }

      // ✅ Hitung total SETELAH semua data dimuat
      setTimeout(function() {
        hitungTotal();
      }, 100);
    },
    error: function(xhr) {
      alert('Terjadi kesalahan saat mengambil data pembelian.\n\n' + xhr.responseText);
    }
  });
});

// 🌀 Reset input saat nama barang diubah
$(document).on('change', '#barang-wrapper .barang-select', function() {
  const row = $(this).closest('tr');
  row.find('.harga-beli').val(0);
  row.find('.harga-jual').val(0);
  row.find('.jumlah').val(1);
  updateSubtotal(row);
});

// 🔁 Update subtotal saat input berubah
$(document).on('input', '#barang-wrapper .harga-beli, #barang-wrapper .jumlah', function() {
  const row = $(this).closest('tr');
  updateSubtotal(row);
});

// 💰 Update saat dibayar berubah
$(document).on('input', '#edit_dibayar', function() {
  hitungTotal();
});

// 📊 Fungsi update subtotal per baris
function updateSubtotal(row) {
  const harga = parseFloat(row.find('.harga-beli').val()) || 0;
  const jumlah = parseInt(row.find('.jumlah').val()) || 0;
  const subtotal = harga * jumlah;
  
  row.find('.subtotal').attr('data-value', subtotal).text('Rp ' + formatRupiah(subtotal));
  hitungTotal();
}

// 💰 Hitung Total Keseluruhan
function hitungTotal() {
  let total = 0;
  
  // Ambil dari data-value untuk akurasi
  $('#barang-wrapper .subtotal').each(function() {
    const value = parseFloat($(this).attr('data-value')) || 0;
    total += value;
  });

  $('#total_display').val('Rp ' + formatRupiah(total));

  const dibayar = parseFloat($('#edit_dibayar').val()) || 0;
  const sisa = Math.max(0, total - dibayar);
  
  $('#sisa_display').val('Rp ' + formatRupiah(sisa));
  $('#metode_bayar').val(sisa === 0 ? 'Tunai' : 'Kredit');
}

// 🎨 Format Rupiah
function formatRupiah(angka) {
  return angka.toLocaleString('id-ID', { 
    minimumFractionDigits: 0,
    maximumFractionDigits: 2 
  });
}
</script>