<?php

require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/TransaksiLainnyaFunction.php';

// PROSES TAMBAH TRANSAKSI
if (isset($_POST['simpan'])) {

    $pesan = simpanTransaksiLainnya($conn, $_POST);

    $_SESSION['pesan'] = $pesan;
    $_SESSION['jenis_pesan'] =
        $pesan == 'Transaksi berhasil disimpan.' ? 'berhasil' : 'gagal';

}

// PROSES EDIT TRANSAKSI
if (isset($_POST['update'])) {

    $pesan = updateTransaksiLainnya($conn, $_POST);

    $_SESSION['pesan'] = $pesan;
    $_SESSION['jenis_pesan'] =
        $pesan == 'Transaksi berhasil diperbarui.' ? 'berhasil' : 'gagal';

}

// PROSES HAPUS TRANSAKSI
if (isset($_POST['hapus'])) {

    $pesan = hapusTransaksiLainnya($conn, $_POST['reff']);

    $_SESSION['pesan'] = $pesan;
    $_SESSION['jenis_pesan'] =
        $pesan == 'Transaksi berhasil dihapus.' ? 'berhasil' : 'gagal';

}

// MENGAMBIL DATA UNTUK EDIT
$dataEdit = null;

if (
    isset($_GET['aksi']) &&
    $_GET['aksi'] == 'edit' &&
    isset($_GET['reff'])
) {

    $dataEdit = getDetailTransaksiLainnya($conn, $_GET['reff']);

}

// MENENTUKAN JENIS TRANSAKSI SAAT EDIT
$jenisEdit = '';
$keteranganEdit = '';

if ($dataEdit) {

    $keteranganEdit = $dataEdit['Keterangan'];

    if (strpos($keteranganEdit, 'Pembelian Peralatan - ') === 0) {
        $jenisEdit = 'peralatan';
        $keteranganEdit = substr($keteranganEdit, strlen('Pembelian Peralatan - '));

    } elseif (strpos($keteranganEdit, 'Setoran Modal - ') === 0) {
        $jenisEdit = 'modal';
        $keteranganEdit = substr($keteranganEdit, strlen('Setoran Modal - '));

    } elseif (strpos($keteranganEdit, 'Pengambilan Prive - ') === 0) {
        $jenisEdit = 'prive';
        $keteranganEdit = substr($keteranganEdit, strlen('Pengambilan Prive - '));

    } elseif (strpos($keteranganEdit, 'Pendapatan Lain-lain - ') === 0) {
        $jenisEdit = 'pendapatan';
        $keteranganEdit = substr($keteranganEdit, strlen('Pendapatan Lain-lain - '));
    }

}

// MENGAMBIL DAFTAR TRANSAKSI
$queryTransaksi = getAllTransaksiLainnya($conn);

if (!$queryTransaksi) {
    die('Gagal mengambil transaksi: ' . mysqli_error($conn));
}

?>

<div class="beban-page">

    <div class="beban-topbar">
        <div class="beban-heading">
            <h2>Transaksi Lainnya</h2>
            <p>Pencatatan transaksi keuangan lainnya CAMPORA.</p>
        </div>
    </div>

    <!-- FORM TAMBAH DAN EDIT -->
    <div class="beban-card">

        <div class="beban-card-header">
            <h3>
                <?= $dataEdit ? 'Edit Transaksi' : 'Tambah Transaksi' ?>
            </h3>
        </div>

        <form method="POST" action="index.php?page=transaksi_lainnya" class="beban-form">

            <?php if ($dataEdit): ?>
                <input
                    type="hidden"
                    name="reff"
                    value="<?= htmlspecialchars($dataEdit['Reff_Transaksi']) ?>"
                >
            <?php endif; ?>

            <div class="form-group">
                <label>Jenis Transaksi</label>

                <select name="jenis_transaksi" required>
                    <option value="">Pilih Transaksi</option>

                    <option value="peralatan" <?= $jenisEdit == 'peralatan' ? 'selected' : '' ?>>
                        Pembelian Peralatan
                    </option>

                    <option value="modal" <?= $jenisEdit == 'modal' ? 'selected' : '' ?>>
                        Setoran Modal
                    </option>

                    <option value="prive" <?= $jenisEdit == 'prive' ? 'selected' : '' ?>>
                        Pengambilan Prive
                    </option>

                    <option value="pendapatan" <?= $jenisEdit == 'pendapatan' ? 'selected' : '' ?>>
                        Pendapatan Lain-lain
                    </option>
                </select>
            </div>

            <div class="form-group">
                <label>Tanggal Transaksi</label>

                <input
                    type="date"
                    name="tanggal"
                    value="<?= $dataEdit ? htmlspecialchars($dataEdit['Tanggal']) : date('Y-m-d') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Nominal</label>

                <input
                    type="number"
                    name="nominal"
                    min="1"
                    placeholder="Masukkan nominal"
                    value="<?= $dataEdit ? (float) $dataEdit['Nominal'] : '' ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Metode Pembayaran</label>

                <select name="metode" required>
                    <option value="">Pilih Metode</option>

                    <option
                        value="kas"
                        <?= $dataEdit && $dataEdit['Kode_Akun_Uang'] == '101' ? 'selected' : '' ?>
                    >
                        Kas
                    </option>

                    <option
                        value="bank"
                        <?= $dataEdit && $dataEdit['Kode_Akun_Uang'] == '102' ? 'selected' : '' ?>
                    >
                        Bank/QRIS
                    </option>
                </select>
            </div>

            <div class="form-group">
                <label>Keterangan</label>

                <input
                    type="text"
                    name="keterangan"
                    placeholder="Masukkan keterangan"
                    value="<?= htmlspecialchars($keteranganEdit) ?>"
                    required
                >
            </div>

            <button
                type="submit"
                name="<?= $dataEdit ? 'update' : 'simpan' ?>"
                class="beban-add-button"
            >
                <?= $dataEdit ? 'Update Transaksi' : 'Simpan Transaksi' ?>
            </button>

            <?php if ($dataEdit): ?>
                <a href="index.php?page=transaksi_lainnya">
                    Batal Edit
                </a>
            <?php endif; ?>

        </form>

    </div>

    <!-- DAFTAR TRANSAKSI -->
    <div class="beban-card" style="margin-top: 25px;">

        <div class="beban-card-header">
            <h3>Daftar Transaksi Lainnya</h3>
        </div>

        <div style="width: 100%; overflow-x: auto;">

            <table class="transaksi-lainnya-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Tanggal</th>
                        <th>Referensi</th>
                        <th>Keterangan</th>
                        <th>Metode</th>
                        <th>Nominal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php
                    $no = 1;

                    if (mysqli_num_rows($queryTransaksi) > 0):
                        while ($transaksi = mysqli_fetch_assoc($queryTransaksi)):
                    ?>

                        <tr>

                            <td><?= $no++ ?></td>

                            <td>
                                <?= date('d/m/Y', strtotime($transaksi['Tanggal'])) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($transaksi['Reff_Transaksi']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($transaksi['Keterangan']) ?>
                            </td>

                            <td>
                                <?= $transaksi['Kode_Akun_Uang'] == '101'
                                    ? 'Kas'
                                    : 'Bank/QRIS' ?>
                            </td>

                            <td>
                                Rp <?= number_format($transaksi['Nominal'], 0, ',', '.') ?>
                            </td>

                            <td>

                                <a
                                    href="index.php?page=transaksi_lainnya&aksi=edit&reff=<?= urlencode($transaksi['Reff_Transaksi']) ?>"
                                    class="btn-edit"
                                >
                                    Edit
                                </a>

                                <form
                                    method="POST"
                                    action="index.php?page=transaksi_lainnya"
                                    style="display: inline;"
                                    onsubmit="return confirm('Yakin ingin menghapus transaksi ini beserta jurnalnya?')"
                                >

                                    <input
                                        type="hidden"
                                        name="reff"
                                        value="<?= htmlspecialchars($transaksi['Reff_Transaksi']) ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="hapus"
                                        class="btn-hapus"
                                    >
                                        Hapus
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php
                        endwhile;
                    else:
                    ?>

                        <tr>
                            <td colspan="7" style="text-align: center;">
                                Belum ada transaksi lainnya.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>
