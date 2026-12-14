<?php

require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/BebanFunction.php';

$akunBeban = getAllAkunBeban($conn);
$riwayatBeban = getAllBeban($conn);

$status = $_GET['status'] ?? '';
$pesan = $_GET['pesan'] ?? '';

if ($status == 'sukses') {
    $pesan = 'Transaksi beban berhasil disimpan!';
    $jenisPesan = 'sukses';
} elseif ($status == 'akun_sukses') {
    $pesan = 'Akun beban baru berhasil ditambahkan!';
    $jenisPesan = 'sukses';
} elseif ($status == 'edit_sukses') {
    $pesan = 'Transaksi beban berhasil diperbarui!';
    $jenisPesan = 'sukses';
} elseif ($status == 'hapus_sukses') {
    $pesan = 'Transaksi beban berhasil dihapus!';
    $jenisPesan = 'sukses';
} elseif ($status == 'gagal') {
    $jenisPesan = 'error';
} else {
    $jenisPesan = '';
}
?>

<div class="beban-container">

    <div class="beban-header">
        <div>
            <span class="beban-label">FINANCIAL MANAGEMENT</span>
            <h2>Pengeluaran / Beban</h2>
            <p>Kelola dan catat seluruh pengeluaran operasional CAMPORA.</p>
        </div>

        <button type="button" class="btn-tambah-akun" onclick="bukaModalAkun()">
            + Tambah Akun Beban
        </button>
    </div>

    <?php if ($pesan != '') { ?>
        <div class="pesan-beban <?= $jenisPesan ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php } ?>

    <section class="beban-card">

        <div class="beban-card-header">
            <h3>Input Transaksi Beban</h3>
            <p>Masukkan informasi pengeluaran toko.</p>
        </div>

        <form action="Pages/ProsesBeban.php" method="POST">

            <div class="beban-form-grid">

                <div class="beban-form-group">
                    <label>Tanggal Pengeluaran</label>
                    <input type="date" name="Tanggal_Pembayaran"
                           value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="beban-form-group">
                    <label>Akun Beban</label>
                    <select name="ID_Akun" required>
                        <option value="">Pilih Akun Beban</option>

                        <?php while ($akun = mysqli_fetch_assoc($akunBeban)) { ?>
                            <option value="<?= $akun['ID_Akun'] ?>">
                                <?= htmlspecialchars($akun['Kode_Akun']) ?> -
                                <?= htmlspecialchars($akun['Nama_Akun']) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="beban-form-group">
                    <label>Nominal Pengeluaran</label>
                    <input type="number" name="Jumlah_Pembayaran"
                           min="1" step="0.01"
                           placeholder="Masukkan nominal" required>
                </div>

                <div class="beban-form-group">
                    <label>Metode Pembayaran</label>
                    <select name="Metode_Pembayaran" required>
                        <option value="">Pilih Metode</option>
                        <option value="Cash">Cash</option>
                        <option value="QRIS">QRIS</option>
                    </select>
                </div>

                <div class="beban-form-group full-width">
                    <label>Keterangan</label>
                    <textarea name="Keterangan" rows="3"
                              placeholder="Contoh: Pembayaran tagihan listrik bulan Desember"
                              required></textarea>
                </div>

            </div>

            <div class="beban-form-actions">
                <button type="reset" class="btn-reset-beban">Reset</button>
                <button type="submit" class="btn-simpan-beban">
                    Simpan Pengeluaran
                </button>
            </div>

        </form>
    </section>

    <section class="beban-card" style="margin-top: 25px;">

        <div class="beban-card-header">
            <h3>Riwayat Transaksi Beban</h3>
            <p>Daftar pengeluaran operasional CAMPORA.</p>
        </div>

        <div style="overflow-x: auto;">

            <table class="tabel-beban" style="width: 100%; border-collapse: collapse;">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Tanggal</th>
                        <th>Akun Beban</th>
                        <th>Keterangan</th>
                        <th>Metode</th>
                        <th>Nominal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($riwayatBeban) > 0) { ?>

                        <?php $no = 1; ?>

                        <?php while ($data = mysqli_fetch_assoc($riwayatBeban)) { ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= date('d-m-Y', strtotime($data['Tanggal_Pembayaran'])) ?>
                                </td>

                                <td>
                                    <strong><?= htmlspecialchars($data['Kode_Akun']) ?></strong>
                                    <br>
                                    <?= htmlspecialchars($data['Nama_Akun']) ?>
                                </td>

                                <td><?= htmlspecialchars($data['Keterangan']) ?></td>

                                <td><?= htmlspecialchars($data['Metode_Pembayaran']) ?></td>

                                <td>
                                    Rp <?= number_format($data['Jumlah_Pembayaran'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <a href="index.php?page=edit_beban&id=<?= $data['ID_Beban'] ?>"
                                       class="btn-edit-beban">
                                        Edit
                                    </a>

                                    <a href="Pages/HapusBeban.php?id=<?= $data['ID_Beban'] ?>"
                                       class="btn-hapus-beban"
                                       onclick="return confirm('Yakin ingin menghapus transaksi beban ini?')">
                                        Hapus
                                    </a>
                                </td>
                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="7" style="text-align: center; padding: 25px;">
                                Belum ada transaksi beban.
                            </td>
                        </tr>

                    <?php } ?>

                </tbody>
            </table>
        </div>
    </section>

    <div class="modal-beban" id="modalAkunBeban">

        <div class="modal-beban-content">

            <div class="modal-beban-header">
                <h3>Tambah Akun Beban</h3>
                <button type="button" onclick="tutupModalAkun()">&times;</button>
            </div>

            <form action="Pages/ProsesAkunBeban.php" method="POST">

                <div class="beban-form-group">
                    <label>Nama Akun Beban</label>
                    <input type="text" name="Nama_Akun"
                           placeholder="Contoh: Beban Transportasi"
                           maxlength="100" required>
                </div>

                <p class="info-kode-beban">
                    Kode akun akan dibuat otomatis oleh sistem.
                </p>

                <div class="beban-form-actions">
                    <button type="button" class="btn-reset-beban"
                            onclick="tutupModalAkun()">Batal</button>

                    <button type="submit" class="btn-simpan-beban">
                        Simpan Akun
                    </button>
                </div>

            </form>
        </div>
    </div>

</div>

<script>
function bukaModalAkun() {
    document.getElementById('modalAkunBeban').style.display = 'flex';
}

function tutupModalAkun() {
    document.getElementById('modalAkunBeban').style.display = 'none';
}

window.onclick = function(event) {
    const modal = document.getElementById('modalAkunBeban');

    if (event.target === modal) {
        modal.style.display = 'none';
    }
}
</script>