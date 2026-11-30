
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

        <input type="date">
    </div>

    <div class="pos-layout">

        <!-- KATALOG BARANG -->
        <div class="pos-catalog">

            <div class="pos-tools">
                <select>
                    <option>Semua Kategori</option>
                    <option>Tenda</option>
                    <option>Tas</option>
                    <option>Peralatan Camping</option>
                </select>

                <input type="text" placeholder="Cari nama barang...">
            </div>

            <div class="pos-product-grid">

                <div class="pos-product" onclick="tambahBarang(1)" role="button">
                    <div class="pos-product-image">🏕️</div>
                    <h4>Tenda Camping</h4>
                    <small>SKU: TND-001</small>
                    <strong>Rp 850.000</strong>
                    <span>Stok 15</span>
                </div>

                <div class="pos-product" onclick="tambahBarang(2)" role="button">
                    <div class="pos-product-image">🎒</div>
                    <h4>Tas Carrier</h4>
                    <small>SKU: TSC-001</small>
                    <strong>Rp 450.000</strong>
                    <span>Stok 20</span>
                </div>

                <div class="pos-product" onclick="tambahBarang(3)" role="button">
                    <div class="pos-product-image">🛏️</div>
                    <h4>Sleeping Bag</h4>
                    <small>SKU: SBG-001</small>
                    <strong>Rp 250.000</strong>
                    <span>Stok 30</span>
                </div>

                <div class="pos-product" onclick="tambahBarang(4)" role="button">
                    <div class="pos-product-image">🥾</div>
                    <h4>Sepatu Hiking</h4>
                    <small>SKU: SPH-001</small>
                    <strong>Rp 750.000</strong>
                    <span>Stok 12</span>
                </div>

                <div class="pos-product" onclick="tambahBarang(5)" role="button">
                    <div class="pos-product-image">🔦</div>
                    <h4>Headlamp</h4>
                    <small>SKU: HLP-001</small>
                    <strong>Rp 150.000</strong>
                    <span>Stok 25</span>
                </div>

                <div class="pos-product" onclick="tambahBarang(6)" role="button">
                    <div class="pos-product-image">🍳</div>
                    <h4>Kompor Portable</h4>
                    <small>SKU: KMP-001</small>
                    <strong>Rp 350.000</strong>
                    <span>Stok 10</span>
                </div>

                <div class="pos-product" onclick="tambahBarang(7)" role="button">
                    <div class="pos-product-image">🪑</div>
                    <h4>Kursi Camping</h4>
                    <small>SKU: KRC-001</small>
                    <strong>Rp 200.000</strong>
                    <span>Stok 18</span>
                </div>

                <div class="pos-product" onclick="tambahBarang(8)" role="button">
                    <div class="pos-product-image">🧴</div>
                    <h4>Botol Minum</h4>
                    <small>SKU: BTM-001</small>
                    <strong>Rp 100.000</strong>
                    <span>Stok 40</span>
                </div>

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
const daftarBarang = [
    {id: 1, nama: "Tenda Camping", harga: 850000, stok: 15},
    {id: 2, nama: "Tas Carrier", harga: 450000, stok: 20},
    {id: 3, nama: "Sleeping Bag", harga: 250000, stok: 30},
    {id: 4, nama: "Sepatu Hiking", harga: 750000, stok: 12},
    {id: 5, nama: "Headlamp", harga: 150000, stok: 25},
    {id: 6, nama: "Kompor Portable", harga: 350000, stok: 10},
    {id: 7, nama: "Kursi Camping", harga: 200000, stok: 18},
    {id: 8, nama: "Botol Minum", harga: 100000, stok: 40}
];

let keranjang = [];

function formatRupiah(angka) {
    return "Rp " + angka.toLocaleString("id-ID");
}

function tambahBarang(id) {
    const barang = daftarBarang.find(item => item.id === id);
    const itemKeranjang = keranjang.find(item => item.id === id);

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

function ubahJumlah(id, perubahan) {
    const barang = daftarBarang.find(item => item.id === id);
    const item = keranjang.find(item => item.id === id);

    if (!item) return;

    item.jumlah += perubahan;

    if (item.jumlah > barang.stok) {
        item.jumlah = barang.stok;
        alert("Jumlah barang melebihi stok!");
    }

    if (item.jumlah <= 0) {
        keranjang = keranjang.filter(item => item.id !== id);
    }

    tampilkanKeranjang();
}

function hapusBarang(id) {
    keranjang = keranjang.filter(item => item.id !== id);
    tampilkanKeranjang();
}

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
                    <strong>${item.nama}</strong>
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

                <button class="pos-remove-button"
                    onclick="hapusBarang(${item.id})">×</button>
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

    document.getElementById("totalKuantitas").textContent = kuantitas;

    document.getElementById("subtotal").textContent =
        formatRupiah(harga);

    document.getElementById("totalHarga").textContent =
        formatRupiah(harga);
}
</script>
