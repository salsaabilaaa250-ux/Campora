<?php

require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/PembelianFunction.php';
require_once __DIR__ . '/../Function/SupplierFunction.php';
require_once __DIR__ . '/../Function/BarangFunction.php';

$supplier = getAllSupplier($conn);
$kategori = getAllKategori($conn);
$barang = getAllBarang($conn);

?>

<div class="tambah-pembelian-page">

    <div class="pembelian-heading">
        <div>
            <h2>Tambah Pembelian</h2>
            <p>Masukkan transaksi pembelian barang dari supplier CAMPORA.</p>
        </div>
    </div>

    <form method="POST" enctype="multipart/form-data">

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
                    <input type="text" name="Nomor_Faktur" placeholder="Contoh: INV-001" required>
                </div>

                <div class="form-group">
                    <label>Tanggal Pembelian</label>
                    <input type="date" name="Tanggal_Pembelian" value="<?= date('Y-m-d'); ?>" required>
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

        <div class="form-pembelian-section">

            <div class="daftar-barang-heading">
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
                            <input type="text" name="Kode_Barang[]" placeholder="Contoh: TND-001" required>
                        </div>

                        <div class="form-group">
                            <label>Nama Barang Baru</label>
                            <input type="text" name="Nama_Barang[]" placeholder="Nama produk" required>
                        </div>

                        <div class="form-group">
                            <label>Harga Jual</label>
                            <input type="number" name="Harga_Jual[]" min="1" placeholder="Harga jual produk" required>
                        </div>

                        <div class="form-group">
                            <label>Gambar Barang Baru</label>
                            <input type="file" name="Gambar[]" accept=".jpg,.jpeg,.png,.webp" required>
                        </div>

                        <div class="form-group">
                            <label>Harga Beli</label>
                            <input type="number" name="Harga[]" min="1" placeholder="Harga beli dari supplier" required>
                        </div>

                        <div class="form-group">
                            <label>Jumlah Pembelian</label>
                            <input type="number" name="Jumlah[]" min="1" value="1" required>
                        </div>

                    </div>

                    <button type="button" onclick="hapusBaris(this)" class="btn-hapus-barang">
                        Hapus Barang
                    </button>

                </div>

            </div>

        </div>

        <div class="tombol-pembelian">

            <button type="submit" name="simpan_pembelian" class="btn-tambah-pembelian">
                Simpan Pembelian
            </button>

            <a href="index.php?page=pembelian" class="btn-hapus-barang">
                Kembali
            </a>

        </div>

    </form>

</div>

<script>

//interaksi halaman tambah pembelian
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

document.querySelectorAll('[name="jenis[]"]').forEach(select => {
    ubahJenis(select);
});

</script>
