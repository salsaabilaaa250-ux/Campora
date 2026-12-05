
<?php

function simpanPenjualan($conn, $data) {
    mysqli_begin_transaction($conn);

    try {
        $idPelanggan = 1; // Pembeli Umum
        $tanggal = date('Y-m-d');
        $status = 'Selesai';
        $nomorFaktur = 'PJ-' . date('YmdHis');

        // Mengambil metode pembayaran
        $metodePembayaran = $data['Metode_Pembayaran'] ?? '';

        if (!in_array($metodePembayaran, ['Cash', 'QRIS'])) {
            throw new Exception("Metode pembayaran tidak valid.");
        }

        if (
            empty($data['ID_Barang']) ||
            empty($data['Jumlah'])
        ) {
            throw new Exception("Keranjang masih kosong.");
        }

        // Simpan transaksi penjualan
        $stmt = mysqli_prepare($conn, "
            INSERT INTO penjualan
            (
                ID_Pelanggan,
                Tanggal_Penjualan,
                Status_Penjualan,
                Nomor_Faktur,
                Metode_Pembayaran
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "issss",
            $idPelanggan,
            $tanggal,
            $status,
            $nomorFaktur,
            $metodePembayaran
        );

        mysqli_stmt_execute($stmt);
        $idPenjualan = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        // Simpan detail dan kurangi stok
        foreach ($data['ID_Barang'] as $i => $idBarang) {
            $idBarang = (int) $idBarang;
            $jumlah = (int) $data['Jumlah'][$i];

            if ($idBarang <= 0 || $jumlah <= 0) {
                throw new Exception("Data barang atau jumlah tidak valid.");
            }

            // Ambil harga dan stok barang
            $stmt = mysqli_prepare($conn, "
                SELECT Harga_Jual, Stock
                FROM barang
                WHERE ID_Barang = ?
                FOR UPDATE
            ");

            mysqli_stmt_bind_param($stmt, "i", $idBarang);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $barang = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if (!$barang) {
                throw new Exception("Barang tidak ditemukan.");
            }

            if ($barang['Stock'] < $jumlah) {
                throw new Exception("Stok barang tidak mencukupi.");
            }

            $harga = (float) $barang['Harga_Jual'];
            $subtotal = $harga * $jumlah;

            // Simpan detail penjualan
            $stmt = mysqli_prepare($conn, "
                INSERT INTO detail_penjualan
                (ID_Penjualan, ID_Barang, Harga_Jual, Jumlah, Subtotal)
                VALUES (?, ?, ?, ?, ?)
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "iidid",
                $idPenjualan,
                $idBarang,
                $harga,
                $jumlah,
                $subtotal
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            // Kurangi stok barang
            $stmt = mysqli_prepare($conn, "
                UPDATE barang
                SET Stock = Stock - ?
                WHERE ID_Barang = ?
            ");

            mysqli_stmt_bind_param($stmt, "ii", $jumlah, $idBarang);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        mysqli_commit($conn);

        return $idPenjualan;

    } catch (Throwable $e) {
        mysqli_rollback($conn);
        throw $e;
    }
}

?>
