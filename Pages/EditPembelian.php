<?php

require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/PembelianFunction.php';
require_once __DIR__ . '/../Function/SupplierFunction.php';
require_once __DIR__ . '/../Function/BarangFunction.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// AMBIL DATA PEMBELIAN BESERTA METODE PEMBAYARAN
$queryPembelian = mysqli_prepare($conn, "
    SELECT
        p.*,
        pb.Metode_Pembayaran
    FROM pembelian p
    LEFT JOIN pembayaran pb
        ON p.ID_Pembelian = pb.ID_Pembelian
        AND pb.ID_Beban IS NULL
    WHERE p.ID_Pembelian = ?
");

mysqli_stmt_bind_param($queryPembelian, "i", $id);
mysqli_stmt_execute($queryPembelian);

$dataPembelian = mysqli_fetch_assoc(
    mysqli_stmt_get_result($queryPembelian)
);

if (!$dataPembelian) {
    echo "<p>Data pembelian tidak ditemukan.</p>";
    return;
}

// AMBIL DATA SUPPLIER, BARANG, DAN DETAIL
$supplier = getAllSupplier($conn);
$barang = getAllBarang($conn);
$detail = getDetailPembelian($conn, $id);

// SIMPAN DETAIL PEMBELIAN
$daftarDetail = [];

foreach ($detail as $d) {
    $daftarDetail[] = $d;
}

?>

<div class="tambah-pembelian-page">

    <div class="pembelian-heading">
        <div>
            <h2>Edit Pembelian</h2>
            <p>Ubah informasi transaksi pembelian barang CAMPORA.</p>
        </div>
    </div>

    <form method="POST"
          action="index.php?page=edit_pembelian&id=<?= $id; ?>">

        <div class="form-pembelian-section">

            <h3>Informasi Pembelian</h3>

            <div class="form-grid">

                <div class="form-group">
                    <label>Supplier</label>

                    <select name="ID_Supplier" required>
                        <option value="">Pilih Supplier</option>

                        <?php foreach ($supplier as $s): ?>

                            <option value="<?= $s['ID_Supplier']; ?>"
                                <?= $s['ID_Supplier'] == $dataPembelian['ID_Supplier'] ? 'selected' : ''; ?>>

                                <?= htmlspecialchars($s['Nama_Supplier']); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Nomor Faktur</label>

                    <input type="text"
                           name="Nomor_Faktur"
                           value="<?= htmlspecialchars($dataPembelian['Nomor_Faktur']); ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Tanggal Pembelian</label>

                    <input type="date"
                           name="Tanggal_Pembelian"
                           value="<?= htmlspecialchars($dataPembelian['Tanggal_Pembelian']); ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Metode Pembayaran</label>

                    <select name="Metode_Pembayaran" required>

                        <option value="">Pilih Metode Pembayaran</option>

                        <option value="Cash"
                            <?= ($dataPembelian['Metode_Pembayaran'] ?? '') == 'Cash' ? 'selected' : ''; ?>>
                            Cash
                        </option>

                        <option value="QRIS"
                            <?= ($dataPembelian['Metode_Pembayaran'] ?? '') == 'QRIS' ? 'selected' : ''; ?>>
                            QRIS
                        </option>

                    </select>
                </div>

            </div>

        </div>

        <div class="form-pembelian-section">

            <div class="daftar-barang-heading">

                <h3>Daftar Barang</h3>

                <button type="button"
                        onclick="tambahBarisEdit()"
                        class="btn-tambah-pembelian">
                    + Tambah Barang
                </button>

            </div>

            <div id="daftar-barang-edit">

                <?php foreach ($daftarDetail as $d): ?>

                    <div class="barang-row">

                        <div class="form-grid">

                            <div class="form-group">
                                <label>Barang</label>

                                <select name="ID_Barang[]" required>

                                    <option value="">Pilih Barang</option>

                                    <?php foreach ($barang as $b): ?>

                                        <option value="<?= $b['ID_Barang']; ?>"
                                            <?= $b['ID_Barang'] == $d['ID_Barang'] ? 'selected' : ''; ?>>

                                            <?= htmlspecialchars($b['Nama_Barang']); ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="form-group">
                                <label>Harga Beli</label>

                                <input type="number"
                                       name="Harga[]"
                                       min="1"
                                       value="<?= $d['Harga']; ?>"
                                       required>
                            </div>

                            <div class="form-group">
                                <label>Jumlah Pembelian</label>

                                <input type="number"
                                       name="Jumlah[]"
                                       min="1"
                                       value="<?= $d['Jumlah']; ?>"
                                       required>
                            </div>

                        </div>

                        <button type="button"
                                onclick="hapusBarisEdit(this)"
                                class="btn-hapus-barang">
                            Hapus Barang
                        </button>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

        <div class="tombol-pembelian">

            <button type="submit"
                    name="simpan_edit_pembelian"
                    class="btn-tambah-pembelian">
                Simpan Perubahan
            </button>

            <a href="index.php?page=pembelian"
               class="btn-hapus-barang">
                Kembali
            </a>

        </div>

    </form>

</div>

<script>

function tambahBarisEdit() {

    const daftar = document.getElementById('daftar-barang-edit');
    const barisPertama = daftar.querySelector('.barang-row');

    const barisBaru = barisPertama.cloneNode(true);

    barisBaru.querySelectorAll('input').forEach(input => {
        input.value = '';
    });

    barisBaru.querySelectorAll('select').forEach(select => {
        select.selectedIndex = 0;
    });

    daftar.appendChild(barisBaru);

}

function hapusBarisEdit(button) {

    const daftar = document.getElementById('daftar-barang-edit');
    const semuaBaris = daftar.querySelectorAll('.barang-row');

    if (semuaBaris.length > 1) {
        button.closest('.barang-row').remove();
    } else {
        alert('Minimal harus ada satu barang dalam pembelian.');
    }

}

</script>
