
<?php

function simpanPenjualan($conn, $data) {
    mysqli_begin_transaction($conn);

    try {
        $idPelanggan = 1;
        $tanggal = date('Y-m-d');
        $status = 'Selesai';
        $nomorFaktur = 'PJ-' . date('YmdHis');

        $metodePembayaran = $data['Metode_Pembayaran'] ?? '';

        if (!in_array($metodePembayaran, ['Cash', 'QRIS'])) {
            throw new Exception("Metode pembayaran tidak valid.");
        }

        if (
            empty($data['ID_Barang']) ||
            empty($data['Jumlah']) ||
            count($data['ID_Barang']) !== count($data['Jumlah'])
        ) {
            throw new Exception("Keranjang masih kosong atau tidak valid.");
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

        $totalPenjualan = 0;
        $totalJumlah = 0;
        $totalHPP = 0;

        // Simpan detail dan kurangi stok
        foreach ($data['ID_Barang'] as $i => $idBarang) {
            $idBarang = (int) $idBarang;
            $jumlah = (int) $data['Jumlah'][$i];

            if ($idBarang <= 0 || $jumlah <= 0) {
                throw new Exception("Data barang atau jumlah tidak valid.");
            }

            // Ambil harga jual dan stok barang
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

            // Menghitung rata-rata harga perolehan barang
            $stmt = mysqli_prepare($conn, "
                SELECT
                    COALESCE(
                        SUM(dp.Harga * dp.Jumlah) /
                        NULLIF(SUM(dp.Jumlah), 0),
                        0
                    ) AS Harga_RataRata
                FROM detail_pembelian dp
                JOIN pembelian p
                    ON dp.ID_Pembelian = p.ID_Pembelian
                WHERE dp.ID_Barang = ?
                AND p.Status_Pembelian = 'Diterima'
            ");

            mysqli_stmt_bind_param($stmt, "i", $idBarang);
            mysqli_stmt_execute($stmt);

            $resultHPP = mysqli_stmt_get_result($stmt);
            $dataHPP = mysqli_fetch_assoc($resultHPP);
            mysqli_stmt_close($stmt);

            $hargaPerolehan = (float) $dataHPP['Harga_RataRata'];

            if ($hargaPerolehan <= 0) {
                throw new Exception(
                    "Harga perolehan barang belum tersedia dalam riwayat pembelian."
                );
            }

            $harga = (float) $barang['Harga_Jual'];
            $subtotal = $harga * $jumlah;

            $totalHPP += $hargaPerolehan * $jumlah;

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

            $totalPenjualan += $subtotal;
            $totalJumlah += $jumlah;
        }

        // Simpan penerimaan uang
        $stmt = mysqli_prepare($conn, "
            INSERT INTO penerimaan_uang
            (
                ID_Penjualan,
                Metode_Penerimaan,
                Jumlah_Penerimaan,
                Tanggal_Penerimaan,
                Jumlah
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "isdsi",
            $idPenjualan,
            $metodePembayaran,
            $totalPenjualan,
            $tanggal,
            $totalJumlah
        );

        mysqli_stmt_execute($stmt);
        $idPenerimaan = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        // Tentukan akun berdasarkan metode pembayaran
        $kodeAkunDebit = ($metodePembayaran === 'Cash') ? '101' : '102';

        // Ambil ID akun Kas atau Bank/QRIS
        $stmt = mysqli_prepare($conn, "
            SELECT ID_Akun
            FROM akun
            WHERE Kode_Akun = ?
        ");

        mysqli_stmt_bind_param($stmt, "s", $kodeAkunDebit);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $akunDebit = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        // Ambil ID akun Penjualan
        $kodeAkunKredit = '401';

        $stmt = mysqli_prepare($conn, "
            SELECT ID_Akun
            FROM akun
            WHERE Kode_Akun = ?
        ");

        mysqli_stmt_bind_param($stmt, "s", $kodeAkunKredit);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $akunKredit = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$akunDebit || !$akunKredit) {
            throw new Exception("Akun untuk jurnal penjualan belum tersedia.");
        }

        $idAkunDebit = (int) $akunDebit['ID_Akun'];
        $idAkunKredit = (int) $akunKredit['ID_Akun'];

        $keterangan = "Penjualan melalui POS - " . $metodePembayaran;

        // Jurnal debit: Kas atau Bank/QRIS
        $stmt = mysqli_prepare($conn, "
            INSERT INTO jurnal_umum
            (
                ID_Akun,
                ID_Pembayaran,
                ID_Penerimaan,
                Tanggal_Jurnal,
                Debit,
                Kredit,
                Keterangan,
                Reff_Transaksi
            )
            VALUES (?, NULL, ?, ?, ?, 0, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "iisdss",
            $idAkunDebit,
            $idPenerimaan,
            $tanggal,
            $totalPenjualan,
            $keterangan,
            $nomorFaktur
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Jurnal kredit: Penjualan
        $stmt = mysqli_prepare($conn, "
            INSERT INTO jurnal_umum
            (
                ID_Akun,
                ID_Pembayaran,
                ID_Penerimaan,
                Tanggal_Jurnal,
                Debit,
                Kredit,
                Keterangan,
                Reff_Transaksi
            )
            VALUES (?, NULL, ?, ?, 0, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "iisdss",
            $idAkunKredit,
            $idPenerimaan,
            $tanggal,
            $totalPenjualan,
            $keterangan,
            $nomorFaktur
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Ambil akun HPP dan Persediaan
        $stmt = mysqli_prepare($conn, "
            SELECT ID_Akun, Kode_Akun
            FROM akun
            WHERE Kode_Akun IN ('501', '103')
        ");

        mysqli_stmt_execute($stmt);
        $resultAkunHPP = mysqli_stmt_get_result($stmt);

        $idAkunHPP = 0;
        $idAkunPersediaan = 0;

        while ($akun = mysqli_fetch_assoc($resultAkunHPP)) {
            if ($akun['Kode_Akun'] == '501') {
                $idAkunHPP = (int) $akun['ID_Akun'];
            }

            if ($akun['Kode_Akun'] == '103') {
                $idAkunPersediaan = (int) $akun['ID_Akun'];
            }
        }

        mysqli_stmt_close($stmt);

        if (!$idAkunHPP || !$idAkunPersediaan) {
            throw new Exception("Akun HPP atau Persediaan belum tersedia.");
        }

        $keteranganHPP = "Pengakuan HPP penjualan";

        // Jurnal debit: Harga Pokok Penjualan
        $stmt = mysqli_prepare($conn, "
            INSERT INTO jurnal_umum
            (
                ID_Akun,
                ID_Pembayaran,
                ID_Penerimaan,
                Tanggal_Jurnal,
                Debit,
                Kredit,
                Keterangan,
                Reff_Transaksi
            )
            VALUES (?, NULL, ?, ?, ?, 0, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "iisdss",
            $idAkunHPP,
            $idPenerimaan,
            $tanggal,
            $totalHPP,
            $keteranganHPP,
            $nomorFaktur
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Jurnal kredit: Persediaan Barang Dagang
        $stmt = mysqli_prepare($conn, "
            INSERT INTO jurnal_umum
            (
                ID_Akun,
                ID_Pembayaran,
                ID_Penerimaan,
                Tanggal_Jurnal,
                Debit,
                Kredit,
                Keterangan,
                Reff_Transaksi
            )
            VALUES (?, NULL, ?, ?, 0, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "iisdss",
            $idAkunPersediaan,
            $idPenerimaan,
            $tanggal,
            $totalHPP,
            $keteranganHPP,
            $nomorFaktur
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);

        return $idPenjualan;

    } catch (Throwable $e) {
        mysqli_rollback($conn);
        throw $e;
    }
}


// Mengambil seluruh data penjualan
function getAllPenjualan($conn) {
    $query = mysqli_query($conn, "
        SELECT
            p.ID_Penjualan,
            p.Tanggal_Penjualan,
            p.Nomor_Faktur,
            p.Metode_Pembayaran,
            pl.Nama_Pelanggan,
            COALESCE(SUM(dp.Subtotal), 0) AS Total_Penjualan
        FROM penjualan p
        LEFT JOIN pelanggan pl
            ON p.ID_Pelanggan = pl.ID_Pelanggan
        LEFT JOIN detail_penjualan dp
            ON p.ID_Penjualan = dp.ID_Penjualan
        GROUP BY
            p.ID_Penjualan,
            p.Tanggal_Penjualan,
            p.Nomor_Faktur,
            p.Metode_Pembayaran,
            pl.Nama_Pelanggan
        ORDER BY p.ID_Penjualan DESC
    ");

    if (!$query) {
        throw new Exception(
            "Gagal mengambil data penjualan: " . mysqli_error($conn)
        );
    }

    return $query;
}


// Mengambil detail penjualan berdasarkan ID
function getDetailPenjualan($conn, $id) {
    $stmt = mysqli_prepare($conn, "
        SELECT
            p.ID_Penjualan,
            p.Tanggal_Penjualan,
            p.Nomor_Faktur,
            p.Metode_Pembayaran,
            pl.Nama_Pelanggan,
            b.Kode_Barang,
            b.Nama_Barang,
            dp.Harga_Jual,
            dp.Jumlah,
            dp.Subtotal
        FROM penjualan p
        JOIN pelanggan pl
            ON p.ID_Pelanggan = pl.ID_Pelanggan
        JOIN detail_penjualan dp
            ON p.ID_Penjualan = dp.ID_Penjualan
        JOIN barang b
            ON dp.ID_Barang = b.ID_Barang
        WHERE p.ID_Penjualan = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);

    return $result;
}

?>
