<?php
require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/PenjualanFunction.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$penjualan = getDataEditPenjualan($conn, $id);

if (!$penjualan) {
    echo "<p>Data penjualan tidak ditemukan.</p>";
    return;
}

$detail = getDetailPenjualan($conn, $id);

$barangQuery = mysqli_query($conn, "
    SELECT ID_Barang, Kode_Barang, Nama_Barang, Harga_Jual, Stock
    FROM barang
    ORDER BY Nama_Barang ASC
");

$daftarBarang = [];
while ($barang = mysqli_fetch_assoc($barangQuery)) {
    $daftarBarang[] = $barang;
}

$detailBarang = [];
while ($row = mysqli_fetch_assoc($detail)) {
    $detailBarang[] = $row;
}
?>

<div class="penjualan-page">
    <h2>Edit Penjualan</h2>

    <div class="penjualan-card">
        <h3>Informasi Transaksi</h3>

        <p><strong>No. Faktur:</strong>
            <?= htmlspecialchars($penjualan['Nomor_Faktur']) ?>
        </p>

        <p><strong>Tanggal:</strong>
            <?= date('d/m/Y', strtotime($penjualan['Tanggal_Penjualan'])) ?>
        </p>

        <form action="index.php?page=edit_penjualan&id=<?= $id ?>" method="POST">

            <div class="form-group">
                <label>Metode Pembayaran</label>

                <select name="Metode_Pembayaran" required>
                    <option value="Cash"
                        <?= $penjualan['Metode_Pembayaran'] == 'Cash' ? 'selected' : '' ?>>
                        Cash
                    </option>

                    <option value="QRIS"
                        <?= $penjualan['Metode_Pembayaran'] == 'QRIS' ? 'selected' : '' ?>>
                        QRIS
                    </option>
                </select>
            </div>

            <h3>Detail Barang</h3>

            <div id="daftar-detail-penjualan">

                <?php foreach ($detailBarang as $item): ?>

                    <div class="item-penjualan-edit">

                        <div class="form-group">
                            <label>Barang</label>

                            <select name="ID_Barang[]" required>
                                <?php foreach ($daftarBarang as $barang): ?>
                                    <option
                                        value="<?= $barang['ID_Barang'] ?>"
                                        <?= $barang['ID_Barang'] == $item['ID_Barang'] ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($barang['Nama_Barang']) ?>
                                        (Stok: <?= $barang['Stock'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Jumlah</label>

                            <input
                                type="number"
                                name="Jumlah[]"
                                min="1"
                                value="<?= (int) $item['Jumlah'] ?>"
                                required
                            >
                        </div>

                        <button type="button" onclick="this.parentElement.remove()">
                            Hapus Barang
                        </button>

                    </div>

                <?php endforeach; ?>

            </div>

            <button type="button" onclick="tambahBarangEdit()">
                + Tambah Barang
            </button>

            <br><br>

            <button type="submit" name="simpan_edit_penjualan">
                Simpan Perubahan
            </button>

            <a href="index.php?page=penjualan">
                Batal
            </a>

        </form>
    </div>
</div>

<script>
const daftarBarangEdit = <?= json_encode($daftarBarang) ?>;

function tambahBarangEdit() {
    const container = document.getElementById('daftar-detail-penjualan');

    let pilihan = '<option value="">Pilih Barang</option>';

    daftarBarangEdit.forEach(function(barang) {
        pilihan += `
            <option value="${barang.ID_Barang}">
                ${barang.Nama_Barang} (Stok: ${barang.Stock})
            </option>
        `;
    });

    const item = document.createElement('div');
    item.className = 'item-penjualan-edit';

    item.innerHTML = `
        <div class="form-group">
            <label>Barang</label>
            <select name="ID_Barang[]" required>
                ${pilihan}
            </select>
        </div>

        <div class="form-group">
            <label>Jumlah</label>
            <input type="number" name="Jumlah[]" min="1" value="1" required>
        </div>

        <button type="button" onclick="this.parentElement.remove()">
            Hapus Barang
        </button>
    `;

    container.appendChild(item);
}
</script>
