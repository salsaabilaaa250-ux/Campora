<?php

// MENYIMPAN PENJUALAN BARU
function simpanPenjualan($conn, $data) {
    mysqli_begin_transaction($conn);

    try {
        // Mengambil ID pelanggan dari form POS
        $idPelanggan = 2;

        // Memastikan pelanggan tersedia
        $stmt = mysqli_prepare($conn, "
            SELECT ID_Pelanggan
            FROM pelanggan
            WHERE ID_Pelanggan = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPelanggan);
        mysqli_stmt_execute($stmt);

        $pelanggan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$pelanggan) {
            throw new Exception("Pelanggan tidak ditemukan.");
        }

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

        $stmt = mysqli_prepare($conn, "
            INSERT INTO penjualan
            (ID_Pelanggan, Tanggal_Penjualan, Status_Penjualan,
             Nomor_Faktur, Metode_Pembayaran)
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

        foreach ($data['ID_Barang'] as $i => $idBarang) {
            $idBarang = (int) $idBarang;
            $jumlah = (int) $data['Jumlah'][$i];

            if ($idBarang <= 0 || $jumlah <= 0) {
                throw new Exception("Data barang atau jumlah tidak valid.");
            }

            $stmt = mysqli_prepare($conn, "
                SELECT Harga_Jual, Stock
                FROM barang
                WHERE ID_Barang = ?
                FOR UPDATE
            ");

            mysqli_stmt_bind_param($stmt, "i", $idBarang);
            mysqli_stmt_execute($stmt);

            $barang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$barang) {
                throw new Exception("Barang tidak ditemukan.");
            }

            if ($barang['Stock'] < $jumlah) {
                throw new Exception("Stok barang tidak mencukupi.");
            }

            // Mengambil harga perolehan rata-rata dari pembelian selesai
            $stmt = mysqli_prepare($conn, "
                SELECT COALESCE(
                    SUM(dp.Harga * dp.Jumlah) /
                    NULLIF(SUM(dp.Jumlah), 0), 0
                ) AS Harga_RataRata
                FROM detail_pembelian dp
                JOIN pembelian p
                    ON dp.ID_Pembelian = p.ID_Pembelian
                WHERE dp.ID_Barang = ?
                AND p.Status_Pembelian = 'Selesai'
            ");

            mysqli_stmt_bind_param($stmt, "i", $idBarang);
            mysqli_stmt_execute($stmt);

            $dataHPP = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            $hargaPerolehan = (float) $dataHPP['Harga_RataRata'];

            if ($hargaPerolehan <= 0) {
                throw new Exception(
                    "Harga perolehan barang belum tersedia dalam riwayat pembelian."
                );
            }

            $harga = (float) $barang['Harga_Jual'];
            $subtotal = $harga * $jumlah;

            $totalPenjualan += $subtotal;
            $totalJumlah += $jumlah;
            $totalHPP += $hargaPerolehan * $jumlah;

            // Menyimpan detail penjualan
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

            // Mengurangi stok barang
            $stmt = mysqli_prepare($conn, "
                UPDATE barang
                SET Stock = Stock - ?
                WHERE ID_Barang = ?
            ");

            mysqli_stmt_bind_param($stmt, "ii", $jumlah, $idBarang);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        // Menyimpan penerimaan uang
        $stmt = mysqli_prepare($conn, "
            INSERT INTO penerimaan_uang
            (ID_Penjualan, Metode_Penerimaan, Jumlah_Penerimaan,
             Tanggal_Penerimaan, Jumlah)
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

        // Membuat jurnal otomatis
        buatJurnalPenjualan(
            $conn,
            $idPenerimaan,
            $tanggal,
            $totalPenjualan,
            $totalHPP,
            $metodePembayaran,
            $nomorFaktur
        );

        mysqli_commit($conn);

        return $idPenjualan;

    } catch (Throwable $e) {
        mysqli_rollback($conn);
        throw $e;
    }
}


// MEMBUAT JURNAL PENJUALAN OTOMATIS
function buatJurnalPenjualan(
    $conn,
    $idPenerimaan,
    $tanggal,
    $totalPenjualan,
    $totalHPP,
    $metodePembayaran,
    $nomorFaktur
) {

    $kodeKas = ($metodePembayaran == 'Cash') ? '101' : '102';

    $kodeAkun = [$kodeKas, '401', '501', '103'];
    $akun = [];

    $stmt = mysqli_prepare($conn, "
        SELECT ID_Akun, Kode_Akun
        FROM akun
        WHERE Kode_Akun IN ('101', '102', '401', '501', '103')
    ");

    if (!$stmt) {
        throw new Exception("Gagal menyiapkan akun: " . mysqli_error($conn));
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $akun[$row['Kode_Akun']] = (int) $row['ID_Akun'];
    }

    mysqli_stmt_close($stmt);

    foreach ($kodeAkun as $kode) {
        if (!isset($akun[$kode])) {
            throw new Exception("Akun dengan kode $kode tidak ditemukan.");
        }
    }

    $jurnal = [
        [$akun[$kodeKas], $totalPenjualan, 0, "Penerimaan penjualan POS - $metodePembayaran"],
        [$akun['401'], 0, $totalPenjualan, "Pendapatan penjualan POS"],
        [$akun['501'], $totalHPP, 0, "Pengakuan HPP penjualan"],
        [$akun['103'], 0, $totalHPP, "Pengurangan persediaan akibat penjualan"]
    ];

    foreach ($jurnal as $baris) {

        $stmt = mysqli_prepare($conn, "
            INSERT INTO jurnal_umum (
                ID_Akun,
                ID_Pembayaran,
                ID_Penerimaan,
                Tanggal_Jurnal,
                Debit,
                Kredit,
                Keterangan,
                Reff_Transaksi
            )
            VALUES (?, NULL, ?, ?, ?, ?, ?, ?)
        ");

        if (!$stmt) {
            throw new Exception(
                "Gagal menyiapkan jurnal: " . mysqli_error($conn)
            );
        }

        mysqli_stmt_bind_param(
            $stmt,
            "iisddss",
            $baris[0],
            $idPenerimaan,
            $tanggal,
            $baris[1],
            $baris[2],
            $baris[3],
            $nomorFaktur
        );

        if (!mysqli_stmt_execute($stmt)) {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);

            throw new Exception("Gagal menyimpan jurnal POS: " . $error);
        }

        mysqli_stmt_close($stmt);
    }
}


// MENGAMBIL SELURUH DATA PENJUALAN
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


// MENGAMBIL DETAIL PENJUALAN
function getDetailPenjualan($conn, $id) {
    $stmt = mysqli_prepare($conn, "
        SELECT
            p.ID_Penjualan,
            p.Tanggal_Penjualan,
            p.Nomor_Faktur,
            p.Metode_Pembayaran,
            pl.Nama_Pelanggan,
            b.ID_Barang,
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


// MENGAMBIL DATA PENJUALAN UNTUK EDIT
function getDataEditPenjualan($conn, $id) {
    $stmt = mysqli_prepare($conn, "
        SELECT
            p.*,
            pu.Metode_Penerimaan,
            pu.ID_Penerimaan
        FROM penjualan p
        LEFT JOIN penerimaan_uang pu
            ON p.ID_Penjualan = pu.ID_Penjualan
        WHERE p.ID_Penjualan = ?
        LIMIT 1
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return $data;
}


// MENGUBAH PENJUALAN
function ubahPenjualan($conn, $idPenjualan, $data) {
    mysqli_begin_transaction($conn);

    try {
        $idPenjualan = (int) $idPenjualan;
        $metode = $data['Metode_Pembayaran'] ?? '';

        if (!in_array($metode, ['Cash', 'QRIS'])) {
            throw new Exception("Metode pembayaran tidak valid.");
        }

        if (
            empty($data['ID_Barang']) ||
            empty($data['Jumlah']) ||
            count($data['ID_Barang']) !== count($data['Jumlah'])
        ) {
            throw new Exception("Data barang atau jumlah tidak valid.");
        }

        // Mengambil transaksi lama
        $stmt = mysqli_prepare($conn, "
            SELECT *
            FROM penjualan
            WHERE ID_Penjualan = ?
            FOR UPDATE
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPenjualan);
        mysqli_stmt_execute($stmt);

        $penjualan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$penjualan) {
            throw new Exception("Data penjualan tidak ditemukan.");
        }

        // Mengambil penerimaan lama
        $stmt = mysqli_prepare($conn, "
            SELECT *
            FROM penerimaan_uang
            WHERE ID_Penjualan = ?
            LIMIT 1
            FOR UPDATE
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPenjualan);
        mysqli_stmt_execute($stmt);

        $penerimaan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$penerimaan) {
            throw new Exception("Data penerimaan uang tidak ditemukan.");
        }

        $idPenerimaan = (int) $penerimaan['ID_Penerimaan'];

        // Mengembalikan stok transaksi lama
        $stmt = mysqli_prepare($conn, "
            SELECT ID_Barang, SUM(Jumlah) AS Jumlah
            FROM detail_penjualan
            WHERE ID_Penjualan = ?
            GROUP BY ID_Barang
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPenjualan);
        mysqli_stmt_execute($stmt);

        $resultLama = mysqli_stmt_get_result($stmt);

        while ($lama = mysqli_fetch_assoc($resultLama)) {
            $stmtStok = mysqli_prepare($conn, "
                UPDATE barang
                SET Stock = Stock + ?
                WHERE ID_Barang = ?
            ");

            mysqli_stmt_bind_param(
                $stmtStok,
                "ii",
                $lama['Jumlah'],
                $lama['ID_Barang']
            );

            mysqli_stmt_execute($stmtStok);
            mysqli_stmt_close($stmtStok);
        }

        mysqli_stmt_close($stmt);

        // Menghapus detail lama
        $stmt = mysqli_prepare($conn, "
            DELETE FROM detail_penjualan
            WHERE ID_Penjualan = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPenjualan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $totalPenjualan = 0;
        $totalJumlah = 0;
        $totalHPP = 0;

        // Menyimpan detail baru
        foreach ($data['ID_Barang'] as $i => $idBarang) {
            $idBarang = (int) $idBarang;
            $jumlah = (int) $data['Jumlah'][$i];

            if ($idBarang <= 0 || $jumlah <= 0) {
                throw new Exception("Barang atau jumlah tidak valid.");
            }

            $stmt = mysqli_prepare($conn, "
                SELECT Harga_Jual, Stock
                FROM barang
                WHERE ID_Barang = ?
                FOR UPDATE
            ");

            mysqli_stmt_bind_param($stmt, "i", $idBarang);
            mysqli_stmt_execute($stmt);

            $barang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$barang) {
                throw new Exception("Barang tidak ditemukan.");
            }

            if ($barang['Stock'] < $jumlah) {
                throw new Exception("Stok barang tidak mencukupi.");
            }

            // Mengambil harga perolehan rata-rata
            $stmt = mysqli_prepare($conn, "
                SELECT COALESCE(
                    SUM(dp.Harga * dp.Jumlah) /
                    NULLIF(SUM(dp.Jumlah), 0), 0
                ) AS Harga_RataRata
                FROM detail_pembelian dp
                JOIN pembelian p
                    ON dp.ID_Pembelian = p.ID_Pembelian
                WHERE dp.ID_Barang = ?
                AND p.Status_Pembelian = 'Selesai'
            ");

            mysqli_stmt_bind_param($stmt, "i", $idBarang);
            mysqli_stmt_execute($stmt);

            $hpp = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            $hargaPerolehan = (float) $hpp['Harga_RataRata'];

            if ($hargaPerolehan <= 0) {
                throw new Exception("Harga perolehan barang belum tersedia.");
            }

            $harga = (float) $barang['Harga_Jual'];
            $subtotal = $harga * $jumlah;

            $totalPenjualan += $subtotal;
            $totalJumlah += $jumlah;
            $totalHPP += $hargaPerolehan * $jumlah;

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

            // Mengurangi stok
            $stmt = mysqli_prepare($conn, "
                UPDATE barang
                SET Stock = Stock - ?
                WHERE ID_Barang = ?
            ");

            mysqli_stmt_bind_param($stmt, "ii", $jumlah, $idBarang);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        $tanggal = $penjualan['Tanggal_Penjualan'];

        // Memperbarui penerimaan uang
        $stmt = mysqli_prepare($conn, "
            UPDATE penerimaan_uang
            SET Metode_Penerimaan = ?,
                Jumlah_Penerimaan = ?,
                Jumlah = ?
            WHERE ID_Penerimaan = ?
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "sdii",
            $metode,
            $totalPenjualan,
            $totalJumlah,
            $idPenerimaan
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Memperbarui metode pembayaran
        $stmt = mysqli_prepare($conn, "
            UPDATE penjualan
            SET Metode_Pembayaran = ?
            WHERE ID_Penjualan = ?
        ");

        mysqli_stmt_bind_param($stmt, "si", $metode, $idPenjualan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Menghapus jurnal lama
        $stmt = mysqli_prepare($conn, "
            DELETE FROM jurnal_umum
            WHERE ID_Penerimaan = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPenerimaan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Membuat jurnal baru
        buatJurnalPenjualan(
            $conn,
            $idPenerimaan,
            $tanggal,
            $totalPenjualan,
            $totalHPP,
            $metode,
            $penjualan['Nomor_Faktur']
        );

        mysqli_commit($conn);

        return true;

    } catch (Throwable $e) {
        mysqli_rollback($conn);
        throw $e;
    }
}


// MENGHAPUS PENJUALAN
function hapusPenjualan($conn, $idPenjualan) {
    mysqli_begin_transaction($conn);

    try {
        $idPenjualan = (int) $idPenjualan;

        // Memeriksa transaksi
        $stmt = mysqli_prepare($conn, "
            SELECT ID_Penjualan
            FROM penjualan
            WHERE ID_Penjualan = ?
            FOR UPDATE
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPenjualan);
        mysqli_stmt_execute($stmt);

        $penjualan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$penjualan) {
            throw new Exception("Data penjualan tidak ditemukan.");
        }

        // Mengembalikan stok barang
        $stmt = mysqli_prepare($conn, "
            SELECT ID_Barang, SUM(Jumlah) AS Jumlah
            FROM detail_penjualan
            WHERE ID_Penjualan = ?
            GROUP BY ID_Barang
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPenjualan);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        while ($detail = mysqli_fetch_assoc($result)) {
            $stmtStok = mysqli_prepare($conn, "
                UPDATE barang
                SET Stock = Stock + ?
                WHERE ID_Barang = ?
            ");

            mysqli_stmt_bind_param(
                $stmtStok,
                "ii",
                $detail['Jumlah'],
                $detail['ID_Barang']
            );

            mysqli_stmt_execute($stmtStok);
            mysqli_stmt_close($stmtStok);
        }

        mysqli_stmt_close($stmt);

        // Mengambil ID penerimaan
        $stmt = mysqli_prepare($conn, "
            SELECT ID_Penerimaan
            FROM penerimaan_uang
            WHERE ID_Penjualan = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPenjualan);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $penerimaan = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($penerimaan) {
            $idPenerimaan = (int) $penerimaan['ID_Penerimaan'];

            // Menghapus jurnal transaksi
            $stmt = mysqli_prepare($conn, "
                DELETE FROM jurnal_umum
                WHERE ID_Penerimaan = ?
            ");

            mysqli_stmt_bind_param($stmt, "i", $idPenerimaan);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        // Menghapus penerimaan uang
        $stmt = mysqli_prepare($conn, "
            DELETE FROM penerimaan_uang
            WHERE ID_Penjualan = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPenjualan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Menghapus detail penjualan
        $stmt = mysqli_prepare($conn, "
            DELETE FROM detail_penjualan
            WHERE ID_Penjualan = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPenjualan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Menghapus transaksi penjualan
        $stmt = mysqli_prepare($conn, "
            DELETE FROM penjualan
            WHERE ID_Penjualan = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPenjualan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);

        return true;

    } catch (Throwable $e) {
        mysqli_rollback($conn);
        throw $e;
    }
}

?>
