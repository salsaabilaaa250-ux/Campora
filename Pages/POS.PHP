
<?php
require_once __DIR__ . '/../Koneksi.php';

// Mengambil data barang beserta kategori dari database
$queryBarang = mysqli_query($conn, "
    SELECT
        b.ID_Barang,
        b.ID_Kategori,
        b.Kode_Barang,
        b.Nama_Barang,
        b.Harga_Jual,
        b.Stock,
        b.Gambar,
        k.Nama_Kategori
    FROM barang b
    LEFT JOIN kategori_barang k
        ON b.ID_Kategori = k.ID_Kategori
    ORDER BY b.Nama_Barang ASC
");

// Mengambil semua kategori
$queryKategori = mysqli_query($conn, "
    SELECT *
    FROM kategori_barang
    ORDER BY Nama_Kategori ASC
");

// Menyiapkan data barang untuk JavaScript
$daftarBarang = [];

while ($barang = mysqli_fetch_assoc($queryBarang)) {
    $daftarBarang[] = [
        'id' => (int) $barang['ID_Barang'],
        'kode' => $barang['Kode_Barang'],
        'nama' => $barang['Nama_Barang'],
        'harga' => (float) $barang['Harga_Jual'],
        'stok' => (int) $barang['Stock'],
        'gambar' => $barang['Gambar'],
        'kategori' => $barang['Nama_Kategori'] ?? ''
    ];
}
?>

<div class="pos-page">

    <div class="pos-header">
        <h2>POS Kasir</h2>
        <span>Transaksi Penjualan</span>
    </div>

    <div class="pos-topbar">
        <input type="text" placeholder="Cari customer...">

        <select>
            <option>Pembeli Umum</option>
        </select>

        <input type="date" value="<?= date('Y-m-d') ?>">
    </div>

    <div class="pos-layout">

        <!-- KATALOG BARANG -->
        <div class="pos-catalog">

            <div class="pos-tools">

                <select id="filterKategori">
                    <option value="">Semua Kategori</option>

                    <?php while ($kategori = mysqli_fetch_assoc($queryKategori)) : ?>
                        <option value="<?= htmlspecialchars($kategori['Nama_Kategori']) ?>">
                            <?= htmlspecialchars($kategori['Nama_Kategori']) ?>
                        </option>
                    <?php endwhile; ?>

                </select>

                <input
                    type="text"
                    id="cariBarang"
                    placeholder="Cari nama barang..."
                >

            </div>

            <div class="pos-product-grid" id="daftarProduk">

                <?php if (count($daftarBarang) > 0) : ?>

                    <?php foreach ($daftarBarang as $barang) : ?>

                        <div
                            class="pos-product"
                            data-id="<?= $barang['id'] ?>"
                            data-nama="<?= htmlspecialchars($barang['nama']) ?>"
                            data-kategori="<?= htmlspecialchars($barang['kategori']) ?>"
                            onclick="tambahBarang(<?= $barang['id'] ?>)"
                            role="button"
                        >

                            <div class="pos-product-image">

                                <?php if (!empty($barang['gambar'])) : ?>

                                    <img
                                        src="<?= htmlspecialchars($barang['gambar']) ?>"
                                        alt="<?= htmlspecialchars($barang['nama']) ?>"
                                        onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                                    >

                                    <span style="display:none;">🏕️</span>

                                <?php else : ?>

                                    <span>🏕️</span>

                                <?php endif; ?>

                            </div>

                            <h4><?= htmlspecialchars($barang['nama']) ?></h4>

                            <small>
                                SKU: <?= htmlspecialchars($barang['kode']) ?>
                            </small>

                            <strong>
                                Rp <?= number_format($barang['harga'], 0, ',', '.') ?>
                            </strong>

                            <span>
                                Stok <?= $barang['stok'] ?>
                            </span>

                            <?php if ($barang['stok'] <= 0) : ?>
                                <small style="color:red;">Stok Habis</small>
                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                <?php else : ?>

                    <p>Belum ada barang di persediaan.</p>

                <?php endif; ?>

            </div>

        </div>

        <!-- KERANJANG -->
        <div class="pos-cart">

            <div class="pos-cart-header">
                <h3>Keranjang</h3>
                <span id="jumlahBarang">0 Barang</span>
            </div>

            <div class="pos-cart-items" id="cartItems">

                <div class="pos-cart-empty">
                    <div>🛒</div>
                    <p>Belum ada barang</p>
                    <small>Pilih barang dari katalog</small>
                </div>

            </div>

            <!-- RINGKASAN -->
            <div class="pos-summary">

                <div class="pos-summary-row">
                    <span>Kuantitas</span>
                    <span id="totalKuantitas">0</span>
                </div>

                <div class="pos-summary-row">
                    <span>Subtotal</span>
                    <span id="subtotal">Rp 0</span>
                </div>

                <div class="pos-summary-row">
                    <span>Pajak</span>
                    <span>Rp 0</span>
                </div>

                <div class="pos-summary-total">
                    <span>Total</span>
                    <strong id="totalHarga">Rp 0</strong>
                </div>

                <button class="pos-checkout-button" type="button">
                    Proses Pembayaran
                </button>

            </div>

        </div>

    </div>

</div>

<script>
// Data barang diambil langsung dari database
const daftarBarang = <?= json_encode(
    $daftarBarang,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

let keranjang = [];

function formatRupiah(angka) {
    return "Rp " + angka.toLocaleString("id-ID");
}

// Menambahkan barang ke keranjang
function tambahBarang(id) {

    const barang = daftarBarang.find(item => item.id === id);
    const itemKeranjang = keranjang.find(item => item.id === id);

    if (!barang) return;

    if (barang.stok <= 0) {
        alert("Stok barang habis!");
        return;
    }

    if (itemKeranjang) {

        if (itemKeranjang.jumlah >= barang.stok) {
            alert("Jumlah barang melebihi stok!");
            return;
        }

        itemKeranjang.jumlah++;

    } else {

        keranjang.push({
            ...barang,
            jumlah: 1
        });

    }

    tampilkanKeranjang();
}

// Mengubah jumlah barang
function ubahJumlah(id, perubahan) {

    const barang = daftarBarang.find(item => item.id === id);
    const item = keranjang.find(item => item.id === id);

    if (!item || !barang) return;

    const jumlahBaru = item.jumlah + perubahan;

    if (jumlahBaru > barang.stok) {
        alert("Jumlah barang melebihi stok!");
        return;
    }

    if (jumlahBaru <= 0) {
        hapusBarang(id);
        return;
    }

    item.jumlah = jumlahBaru;

    tampilkanKeranjang();
}

// Menghapus barang dari keranjang
function hapusBarang(id) {

    keranjang = keranjang.filter(item => item.id !== id);

    tampilkanKeranjang();
}

// Mengamankan teks saat ditampilkan ke HTML
function escapeHTML(teks) {

    return String(teks).replace(/[&<>"']/g, function (karakter) {
        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[karakter];
    });

}

// Menampilkan isi keranjang
function tampilkanKeranjang() {

    const cartItems = document.getElementById("cartItems");

    cartItems.innerHTML = "";

    if (keranjang.length === 0) {

        cartItems.innerHTML = `
            <div class="pos-cart-empty">
                <div>🛒</div>
                <p>Belum ada barang</p>
                <small>Pilih barang dari katalog</small>
            </div>
        `;

    }

    keranjang.forEach(item => {

        cartItems.innerHTML += `
            <div class="pos-cart-item">

                <div class="pos-cart-item-info">
                    <strong>${escapeHTML(item.nama)}</strong>
                    <small>${formatRupiah(item.harga)}</small>
                </div>

                <div class="pos-cart-item-control">
                    <button onclick="ubahJumlah(${item.id}, -1)">−</button>
                    <span>${item.jumlah}</span>
                    <button onclick="ubahJumlah(${item.id}, 1)">+</button>
                </div>

                <div class="pos-cart-item-subtotal">
                    ${formatRupiah(item.harga * item.jumlah)}
                </div>

                <button
                    class="pos-remove-button"
                    onclick="hapusBarang(${item.id})"
                >×</button>

            </div>
        `;

    });

    const kuantitas = keranjang.reduce(
        (total, item) => total + item.jumlah, 0
    );

    const harga = keranjang.reduce(
        (total, item) => total + (item.harga * item.jumlah), 0
    );

    document.getElementById("jumlahBarang").textContent =
        kuantitas + " Barang";

    document.getElementById("totalKuantitas").textContent =
        kuantitas;

    document.getElementById("subtotal").textContent =
        formatRupiah(harga);

    document.getElementById("totalHarga").textContent =
        formatRupiah(harga);

}

// Pencarian barang
document.getElementById("cariBarang").addEventListener("input", filterBarang);

// Filter kategori
document.getElementById("filterKategori").addEventListener("change", filterBarang);

function filterBarang() {

    const kataKunci = document
        .getElementById("cariBarang")
        .value.toLowerCase();

    const kategori = document
        .getElementById("filterKategori")
        .value.toLowerCase();

    const produk = document.querySelectorAll(".pos-product");

    produk.forEach(item => {

        const nama = item.dataset.nama.toLowerCase();
        const namaKategori = item.dataset.kategori.toLowerCase();

        const cocokNama = nama.includes(kataKunci);
        const cocokKategori = kategori === "" || namaKategori === kategori;

        item.style.display = cocokNama && cocokKategori ? "" : "none";

    });

}
</script>
