
<?php

require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/PembelianFunction.php';
require_once __DIR__ . '/../Function/SupplierFunction.php';
require_once __DIR__ . '/../Function/BarangFunction.php';

$pesan = '';

$supplier = getAllSupplier($conn);
$kategori = getAllKategori($conn);
$barang = getAllBarang($conn);

// Menyimpan transaksi pembelian
if (isset($_POST['simpan_pembelian'])) {

    try {

        simpanPembelian($conn, $_POST, $_FILES);

        header("Location: index.php?page=pembelian");
        exit;

    } catch (Throwable $e) {

        $pesan = $e->getMessage();

    }

}

?>

<div class="tambah-pembelian-page">

    <div class="pembelian-heading">
        <div>
            <h2>Tambah Pembelian</h2>
            <p>Masukkan transaksi pembelian barang dari supplier CAMPORA.</p>
        </div>
    </div>

    <?php if ($pesan != ''): ?>

        <div style="padding:15px; margin-bottom:20px; background:#f8d7da; color:#842029; border-radius:8px;">
            <?= htmlspecialchars($pesan); ?>
        </div>

    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <!-- INFORMASI PEMBELIAN -->
        <div class="form-pembelian-section">

            <h3>Informasi Pembelian</h3>

            <div class="form-grid">

                <div class="form-group">
                    <label>Supplier</label>

                    <select name="ID_Supplier" required>
                        <option value="">Pilih Supplier</option>

                        <?php while ($s = mysqli_fetch_assoc($supplier)): ?>

                            <option value="<?= $s['ID_Supplier']; ?>">
                                <?= htmlspecialchars($s['Nama_Supplier']); ?>
                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Nomor Faktur</label>

                    <input
                        type="text"
                        name="Nomor_Faktur"
                        placeholder="Contoh: INV-001"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Tanggal Pembelian</label>

                    <input
                        type="date"
                        name="Tanggal_Pembelian"
                        value="<?= date('Y-m-d'); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Metode Pembayaran</label>

                    <select name="Metode_Pembayaran" required>
                        <option value="">Pilih Metode Pembayaran</option>
                        <option value="Cash">Cash</option>
                        <option value="QRIS">QRIS</option>
                    </select>
                </div>

            </div>

        </div>

        <!-- DAFTAR BARANG -->
        <div class="form-pembelian-section">

            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">

                <h3>Daftar Barang</h3>

                <button type="button" onclick="tambahBaris()" class="btn-tambah-pembelian">
                    + Tambah Barang
                </button>

            </div>

            <div id="daftar-barang">

                <div class="barang-row">

                    <div class="form-grid">

                        <div class="form-group">
                            <label>Jenis Barang</label>

                            <select name="jenis[]" onchange="ubahJenis(this)" required>
                                <option value="baru">Barang Baru</option>
                                <option value="lama">Barang Lama</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Barang Terdaftar</label>

                            <select name="ID_Barang[]" disabled>
                                <option value="">Pilih Barang</option>

                                <?php while ($b = mysqli_fetch_assoc($barang)): ?>

                                    <option value="<?= $b['ID_Barang']; ?>">
                                        <?= htmlspecialchars($b['Nama_Barang']); ?>
                                        (Stok: <?= $b['Stock']; ?>)
                                    </option>

                                <?php endwhile; ?>

                            </select>
                        </div>

                        <div class="form-group">
                            <label>Kategori Barang Baru</label>

                            <select name="ID_Kategori[]" required>
                                <option value="">Pilih Kategori</option>

                                <?php while ($k = mysqli_fetch_assoc($kategori)): ?>

                                    <option value="<?= $k['ID_Kategori']; ?>">
                                        <?= htmlspecialchars($k['Nama_Kategori']); ?>
                                    </option>

                                <?php endwhile; ?>

                            </select>
                        </div>

                        <div class="form-group">
                            <label>Kode Barang Baru</label>

                            <input
                                type="text"
                                name="Kode_Barang[]"
                                placeholder="Contoh: TND-001"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>Nama Barang Baru</label>

                            <input
                                type="text"
                                name="Nama_Barang[]"
                                placeholder="Nama produk"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>Harga Jual</label>

                            <input
                                type="number"
                                name="Harga_Jual[]"
                                min="1"
                                placeholder="Harga jual produk"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>Gambar Barang Baru</label>

                            <input
                                type="file"
                                name="Gambar[]"
                                accept=".jpg,.jpeg,.png,.webp"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>Harga Beli</label>

                            <input
                                type="number"
                                name="Harga[]"
                                min="1"
                                placeholder="Harga beli dari supplier"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>Jumlah Pembelian</label>

                            <input
                                type="number"
                                name="Jumlah[]"
                                min="1"
                                value="1"
                                required
                            >
                        </div>

                    </div>

                    <button
                        type="button"
                        onclick="hapusBaris(this)"
                        class="btn-hapus-barang"
                        style="margin-top:15px;"
                    >
                        Hapus Barang
                    </button>

                </div>

            </div>

        </div>

        <!-- TOMBOL -->
        <div style="display:flex; gap:12px; margin-top:25px; flex-wrap:wrap;">

            <button type="submit" name="simpan_pembelian" class="btn-tambah-pembelian">
                Simpan Pembelian
            </button>

            <a href="index.php?page=pembelian" class="btn-hapus-barang">
                Kembali
            </a>

        </div>

    </form>

</div>

<style>

.tambah-pembelian-page {
    padding: 25px;
}

.form-pembelian-section {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    margin-top: 22px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

.form-pembelian-section h3 {
    color: #183D2B;
    margin-bottom: 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group label {
    font-weight: 600;
    color: #252824;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #d5d5d5;
    border-radius: 7px;
    font-size: 14px;
}

.barang-row {
    border: 1px solid #deded5;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 18px;
}

.btn-tambah-pembelian,
.btn-hapus-barang {
    display: inline-block;
    padding: 11px 18px;
    border: none;
    border-radius: 7px;
    text-decoration: none;
    cursor: pointer;
    font-weight: 600;
}

.btn-tambah-pembelian {
    background: #183D2B;
    color: white;
}

.btn-hapus-barang {
    background: #8b3b30;
    color: white;
}

@media (max-width: 700px) {

    .form-grid {
        grid-template-columns: 1fr;
    }

    .tambah-pembelian-page {
        padding: 12px;
    }

}

</style>

<script>

function ubahJenis(select) {

    const row = select.closest('.barang-row');
    const jenis = select.value;

    const barangLama = row.querySelector('[name="ID_Barang[]"]');
    const kategori = row.querySelector('[name="ID_Kategori[]"]');
    const kode = row.querySelector('[name="Kode_Barang[]"]');
    const nama = row.querySelector('[name="Nama_Barang[]"]');
    const jual = row.querySelector('[name="Harga_Jual[]"]');
    const gambar = row.querySelector('[name="Gambar[]"]');

    if (jenis === 'lama') {

        barangLama.disabled = false;
        barangLama.required = true;

        kategori.disabled = true;
        kategori.required = false;
        kategori.value = '';

        kode.disabled = true;
        kode.required = false;
        kode.value = '';

        nama.disabled = true;
        nama.required = false;
        nama.value = '';

        jual.disabled = true;
        jual.required = false;
        jual.value = '';

        gambar.disabled = true;
        gambar.required = false;
        gambar.value = '';

    } else {

        barangLama.disabled = true;
        barangLama.required = false;
        barangLama.value = '';

        kategori.disabled = false;
        kategori.required = true;

        kode.disabled = false;
        kode.required = true;

        nama.disabled = false;
        nama.required = true;

        jual.disabled = false;
        jual.required = true;

        gambar.disabled = false;
        gambar.required = true;

    }

}

function tambahBaris() {

    const daftar = document.getElementById('daftar-barang');
    const barisPertama = daftar.querySelector('.barang-row');

    const barisBaru = barisPertama.cloneNode(true);

    barisBaru.querySelectorAll('input').forEach(input => {

        input.value = '';

        if (input.name === 'Jumlah[]') {
            input.value = 1;
        }

    });

    barisBaru.querySelectorAll('select').forEach(select => {
        select.selectedIndex = 0;
    });

    daftar.appendChild(barisBaru);

    ubahJenis(barisBaru.querySelector('[name="jenis[]"]'));

}

function hapusBaris(button) {

    const daftar = document.getElementById('daftar-barang');
    const semuaBaris = daftar.querySelectorAll('.barang-row');

    if (semuaBaris.length > 1) {

        button.closest('.barang-row').remove();

    } else {

        alert('Minimal harus ada satu barang dalam pembelian.');

    }

}

// Mengatur jenis barang pertama
document.querySelectorAll('[name="jenis[]"]').forEach(select => {
    ubahJenis(select);
});

</script>
