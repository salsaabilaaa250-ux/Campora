<?php
require_once 'Koneksi.php';
require_once 'Function/TransaksiLainnyaFunction.php';

if (isset($_POST['simpan'])) {

    $pesan = simpanTransaksiLainnya($conn, $_POST);

    if ($pesan == 'Transaksi berhasil disimpan.') {
        $_SESSION['pesan'] = $pesan;
        $_SESSION['jenis_pesan'] = 'berhasil';
    } else {
        $_SESSION['pesan'] = $pesan;
        $_SESSION['jenis_pesan'] = 'gagal';
    }
}
?>

<div class="beban-page">

    <div class="beban-topbar">
        <div class="beban-heading">
            <h2>Transaksi Lainnya</h2>
            <p>Pencatatan transaksi keuangan lainnya CAMPORA.</p>
        </div>
    </div>

    <div class="beban-card">

        <div class="beban-card-header">
            <h3>Tambah Transaksi</h3>
        </div>

        <form method="POST" action="" class="beban-form">

            <div class="form-group">
                <label>Jenis Transaksi</label>
                <select name="jenis_transaksi" required>
                    <option value="">Pilih Transaksi</option>
                    <option value="peralatan">Pembelian Peralatan</option>
                    <option value="modal">Setoran Modal</option>
                    <option value="prive">Pengambilan Prive</option>
                    <option value="pendapatan">Pendapatan Lain-lain</option>
                </select>
            </div>

            <div class="form-group">
                <label>Tanggal Transaksi</label>
                <input type="date" name="tanggal" required>
            </div>

            <div class="form-group">
                <label>Nominal</label>
                <input type="number" name="nominal" min="1" placeholder="Masukkan nominal" required>
            </div>

            <div class="form-group">
                <label>Metode Pembayaran</label>
                <select name="metode" required>
                    <option value="">Pilih Metode</option>
                    <option value="kas">Kas</option>
                    <option value="bank">Bank/QRIS</option>
                </select>
            </div>

            <div class="form-group">
                <label>Keterangan</label>
                <input type="text" name="keterangan" placeholder="Masukkan keterangan" required>
            </div>

            <button type="submit" name="simpan" class="beban-add-button">
                Simpan Transaksi
            </button>

        </form>

    </div>

</div>
