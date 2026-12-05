<?php
require_once __DIR__ . '/../Koneksi.php';

// Mengambil data barang beserta kategori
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

                <button
                    class="pos-checkout-button"
                    type="button"
                    onclick="bukaPembayaran()"
                >
                    Proses Pembayaran
                </button>

            </div>

        </div>

    </div>

</div>

<!-- MODAL PEMBAYARAN -->
<div id="modalPembayaran" class="payment-modal">

    <div class="payment-box">

        <div class="payment-header">
            <h3>Pembayaran</h3>

            <button type="button" onclick="tutupPembayaran()">
                ×
            </button>
        </div>

        <div class="payment-total">
            <span>Total Tagihan</span>
            <h2 id="totalPembayaran">Rp 0</h2>
        </div>

        <label for="metodePembayaran">Metode Pembayaran</label>

        <select
            id="metodePembayaran"
            onchange="ubahMetodePembayaran()"
        >
            <option value="Cash">Cash / Tunai</option>
            <option value="QRIS">QRIS</option>
        </select>

        <!-- PEMBAYARAN CASH -->
        <div id="formCash">

            <label for="uangDiterima">Uang Diterima</label>

            <input
                type="number"
                id="uangDiterima"
                min="0"
                placeholder="Masukkan nominal uang"
                oninput="hitungKembalian()"
            >

            <div class="payment-change">
                <span>Kembalian</span>
                <strong id="jumlahKembalian">Rp 0</strong>
            </div>

        </div>

        <!-- PEMBAYARAN QRIS -->
        <div id="formQRIS" style="display:none;">

            <div class="qris-simulation">

                <img
                    src="Assets/Images/QRCampora.jpeg"
                    alt="QRIS CAMPORA"
                    class="qris-image"
                >

                <h3>QRIS SIMULASI</h3>

                <p>
                    
                </p>

                <strong id="totalQRIS">Rp 0</strong>


            </div>

        </div>

        <button
            type="button"
            id="tombolKonfirmasi"
            class="payment-confirm-button"
            onclick="konfirmasiPembayaran()"
        >
            Konfirmasi Pembayaran
        </button>

    </div>

</div>

<style>
.payment-modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.6);
    z-index: 9999;
    justify-content: center;
    align-items: center;
    padding: 15px;
}

.payment-box {
    background: #fff;
    color: #252824;
    width: 100%;
    max-width: 430px;
    padding: 25px;
    border-radius: 14px;
    max-height: 90vh;
    overflow-y: auto;
}

.payment-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.payment-header button {
    border: none;
    background: none;
    font-size: 28px;
    cursor: pointer;
}

.payment-total {
    background: #E9E4D8;
    padding: 18px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.payment-total span,
.payment-change span {
    color: #555;
    font-size: 14px;
}

.payment-total h2 {
    margin-top: 8px;
    color: #183D2B;
}

.payment-box label {
    display: block;
    margin: 15px 0 8px;
    font-weight: bold;
}

.payment-box input,
.payment-box select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 7px;
    font-size: 14px;
}

.payment-change {
    display: flex;
    justify-content: space-between;
    margin-top: 15px;
    padding: 12px;
    background: #E9E4D8;
    border-radius: 8px;
}

.payment-change strong {
    color: #183D2B;
}

.qris-simulation {
    text-align: center;
    padding: 25px 15px;
    margin-top: 15px;
    background: #E9E4D8;
    border-radius: 10px;
}

.qris-icon {
    font-size: 85px;
    line-height: 1.2;
    color: #183D2B;
}

.qris-simulation h3 {
    margin: 10px 0;
    color: #183D2B;
}

.qris-simulation p {
    font-size: 13px;
    margin: 10px 0;
}

.qris-simulation strong {
    display: block;
    font-size: 22px;
    margin: 15px 0;
}

.qris-simulation small {
    color: #666;
}

.payment-confirm-button {
    width: 100%;
    padding: 13px;
    margin-top: 22px;
    background: #183D2B;
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: bold;
    cursor: pointer;
}

.payment-confirm-button:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
</style>

<script>
// Data barang diambil dari database
const daftarBarang = <?= json_encode(
    $daftarBarang,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

let keranjang = [];

function formatRupiah(angka) {
    return "Rp " + angka.toLocaleString("id-ID");
}

// Menghitung total belanja
function ambilTotal() {
    return keranjang.reduce(
        (total, item) => total + (item.harga * item.jumlah), 0
    );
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

    const harga = ambilTotal();

    document.getElementById("jumlahBarang").textContent =
        kuantitas + " Barang";

    document.getElementById("totalKuantitas").textContent =
        kuantitas;

    document.getElementById("subtotal").textContent =
        formatRupiah(harga);

    document.getElementById("totalHarga").textContent =
        formatRupiah(harga);

}

// Membuka jendela pembayaran
function bukaPembayaran() {

    if (keranjang.length === 0) {
        alert("Keranjang masih kosong!");
        return;
    }

    document.getElementById("modalPembayaran").style.display = "flex";

    document.getElementById("totalPembayaran").textContent =
        formatRupiah(ambilTotal());

    document.getElementById("totalQRIS").textContent =
        formatRupiah(ambilTotal());

    document.getElementById("uangDiterima").value = "";

    document.getElementById("jumlahKembalian").textContent =
        formatRupiah(0);

    document.getElementById("metodePembayaran").value = "Cash";

    ubahMetodePembayaran();
}

// Menutup jendela pembayaran
function tutupPembayaran() {
    document.getElementById("modalPembayaran").style.display = "none";
}

// Mengubah tampilan berdasarkan metode pembayaran
function ubahMetodePembayaran() {

    const metode = document.getElementById("metodePembayaran").value;

    document.getElementById("formCash").style.display =
        metode === "Cash" ? "block" : "none";

    document.getElementById("formQRIS").style.display =
        metode === "QRIS" ? "block" : "none";
}

// Menghitung uang kembalian
function hitungKembalian() {

    const total = ambilTotal();

    const uang = Number(
        document.getElementById("uangDiterima").value
    ) || 0;

    const kembalian = Math.max(0, uang - total);

    document.getElementById("jumlahKembalian").textContent =
        formatRupiah(kembalian);
}

// Konfirmasi pembayaran dan simpan transaksi
async function konfirmasiPembayaran() {

    if (keranjang.length === 0) {
        alert("Keranjang masih kosong!");
        return;
    }

    const metode = document.getElementById("metodePembayaran").value;
    const total = ambilTotal();

    let uangDiterima = 0;

    if (metode === "Cash") {

        uangDiterima = Number(
            document.getElementById("uangDiterima").value
        ) || 0;

        if (uangDiterima < total) {
            alert("Uang yang diterima belum mencukupi!");
            return;
        }

    } else if (metode === "QRIS") {

        if (!confirm("Konfirmasi pembayaran QRIS simulasi?")) {
            return;
        }

    }

    const tombol = document.getElementById("tombolKonfirmasi");

    tombol.disabled = true;
    tombol.textContent = "Memproses...";

    try {

        const response = await fetch("Pages/ProsesPenjualan.php", {
            method: "POST",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify({
                ID_Barang: keranjang.map(item => item.id),
                Jumlah: keranjang.map(item => item.jumlah),
                Metode_Pembayaran: metode
            })
        });

        const hasil = await response.json();

        if (!response.ok || hasil.status !== "success") {
            throw new Error(hasil.pesan || "Transaksi gagal disimpan.");
        }

        const kembalian = uangDiterima - total;

        tutupPembayaran();

        alert(
            "Pembayaran berhasil!\n\n" +
            "Nomor transaksi: " + hasil.id_penjualan + "\n" +
            "Metode pembayaran: " + metode +
            (metode === "Cash"
                ? "\nKembalian: " + formatRupiah(kembalian)
                : "\nPembayaran QRIS simulasi berhasil.")
        );

        keranjang = [];

        tampilkanKeranjang();

        // Muat ulang halaman agar stok terbaru ditampilkan
        window.location.reload();

    } catch (error) {

        alert("Terjadi kesalahan: " + error.message);

    } finally {

        tombol.disabled = false;
        tombol.textContent = "Konfirmasi Pembayaran";

    }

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
