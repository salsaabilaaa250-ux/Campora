<?php

// READ: Menampilkan daftar akun beban
function getAllAkunBeban($conn) {

    $query = mysqli_query($conn, "
        SELECT ID_Akun, Kode_Akun, Nama_Akun
        FROM akun
        WHERE Kode_Akun >= '502'
          AND Kode_Akun < '600'
          AND Jenis_Laporan = 'Laba Rugi'
          AND Saldo_Normal = 'Debit'
        ORDER BY Kode_Akun ASC
    ");

    return $query;
}


// CREATE: Menambahkan akun beban baru
function tambahAkunBeban($conn, $namaAkun) {

    $namaAkun = trim($namaAkun);

    if ($namaAkun == '') {
        throw new Exception("Nama akun beban harus diisi.");
    }

    $query = mysqli_query($conn, "
        SELECT MAX(CAST(Kode_Akun AS UNSIGNED)) AS kode_terbesar
        FROM akun
        WHERE Kode_Akun >= '502'
          AND Kode_Akun < '600'
    ");

    $data = mysqli_fetch_assoc($query);
    $kodeBaru = ($data['kode_terbesar'] ?? 501) + 1;

    if ($kodeBaru > 599) {
        throw new Exception("Kode akun beban sudah penuh.");
    }

    // Mengecek apakah akun sudah tersedia
    $cek = mysqli_prepare($conn, "
        SELECT ID_Akun
        FROM akun
        WHERE Nama_Akun = ?
    ");

    mysqli_stmt_bind_param($cek, "s", $namaAkun);
    mysqli_stmt_execute($cek);

    $hasil = mysqli_stmt_get_result($cek);

    if (mysqli_num_rows($hasil) > 0) {
        throw new Exception("Nama akun tersebut sudah tersedia.");
    }

    $kodeBaru = (string) $kodeBaru;

    // Menambahkan akun
    $query = mysqli_prepare($conn, "
        INSERT INTO akun
        (Kode_Akun, Nama_Akun, Jenis_Laporan, Saldo_Normal)
        VALUES (?, ?, 'Laba Rugi', 'Debit')
    ");

    mysqli_stmt_bind_param($query, "ss", $kodeBaru, $namaAkun);

    if (!mysqli_stmt_execute($query)) {
        throw new Exception("Gagal menambahkan akun beban.");
    }

    return mysqli_insert_id($conn);
}


// CREATE: Menyimpan transaksi beban
function simpanBeban($conn, $data) {

    mysqli_begin_transaction($conn);

    try {

        $idAkunBeban = (int) $data['ID_Akun'];
        $tanggal = $data['Tanggal_Pembayaran'];
        $jumlah = (float) $data['Jumlah_Pembayaran'];
        $metode = $data['Metode_Pembayaran'];
        $keterangan = trim($data['Keterangan']);

        if ($jumlah <= 0) {
            throw new Exception("Nominal beban harus lebih dari nol.");
        }

        if (!in_array($metode, ['Cash', 'QRIS'])) {
            throw new Exception("Metode pembayaran tidak valid.");
        }

        if ($keterangan == '') {
            throw new Exception("Keterangan beban harus diisi.");
        }

        // Mengambil akun beban
        $queryAkun = mysqli_prepare($conn, "
            SELECT Kode_Akun, Nama_Akun
            FROM akun
            WHERE ID_Akun = ?
              AND Kode_Akun >= '502'
              AND Kode_Akun < '600'
              AND Jenis_Laporan = 'Laba Rugi'
              AND Saldo_Normal = 'Debit'
        ");

        mysqli_stmt_bind_param($queryAkun, "i", $idAkunBeban);
        mysqli_stmt_execute($queryAkun);

        $hasilAkun = mysqli_stmt_get_result($queryAkun);
        $akunBeban = mysqli_fetch_assoc($hasilAkun);

        if (!$akunBeban) {
            throw new Exception("Akun beban tidak ditemukan.");
        }

        // Menyimpan data beban
        $namaBeban = $akunBeban['Nama_Akun'];

        $queryBeban = mysqli_prepare($conn, "
            INSERT INTO beban (Nama_Beban, Keterangan)
            VALUES (?, ?)
        ");

        mysqli_stmt_bind_param(
            $queryBeban,
            "ss",
            $namaBeban,
            $keterangan
        );

        mysqli_stmt_execute($queryBeban);
        $idBeban = mysqli_insert_id($conn);

        // Menyimpan pembayaran
        $status = 'Lunas';

        $queryPembayaran = mysqli_prepare($conn, "
            INSERT INTO pembayaran (
                ID_Pembelian,
                ID_Beban,
                Tanggal_Pembayaran,
                Jumlah_Pembayaran,
                Metode_Pembayaran,
                Status_Pembayaran
            )
            VALUES (NULL, ?, ?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $queryPembayaran,
            "isdss",
            $idBeban,
            $tanggal,
            $jumlah,
            $metode,
            $status
        );

        mysqli_stmt_execute($queryPembayaran);
        $idPembayaran = mysqli_insert_id($conn);

        // Menentukan akun kas atau bank
        $kodeKas = ($metode == 'Cash') ? '101' : '102';

        $queryKas = mysqli_prepare($conn, "
            SELECT ID_Akun
            FROM akun
            WHERE Kode_Akun = ?
        ");

        mysqli_stmt_bind_param($queryKas, "s", $kodeKas);
        mysqli_stmt_execute($queryKas);

        $hasilKas = mysqli_stmt_get_result($queryKas);
        $akunKas = mysqli_fetch_assoc($hasilKas);

        if (!$akunKas) {
            throw new Exception("Akun kas atau bank tidak ditemukan.");
        }

        $idAkunKas = $akunKas['ID_Akun'];

        // Nomor referensi transaksi
        $reff = 'BB-' . date('YmdHis');

        // Menyimpan jurnal debit
        $queryJurnal = mysqli_prepare($conn, "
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
            VALUES (?, ?, NULL, ?, ?, 0, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $queryJurnal,
            "iisdss",
            $idAkunBeban,
            $idPembayaran,
            $tanggal,
            $jumlah,
            $keterangan,
            $reff
        );

        mysqli_stmt_execute($queryJurnal);

        // Jurnal kredit: kas atau bank
        $queryJurnalKas = mysqli_prepare($conn, "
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
            VALUES (?, ?, NULL, ?, 0, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $queryJurnalKas,
            "iisdss",
            $idAkunKas,
            $idPembayaran,
            $tanggal,
            $jumlah,
            $keterangan,
            $reff
        );

        mysqli_stmt_execute($queryJurnalKas);

        mysqli_commit($conn);

        return true;

    } catch (Throwable $e) {

        mysqli_rollback($conn);
        throw $e;
    }
}


// READ: Menampilkan daftar beban
function getAllBeban($conn) {

    $query = mysqli_query($conn, "
        SELECT
            b.ID_Beban,
            b.Nama_Beban,
            b.Keterangan,
            p.Tanggal_Pembayaran,
            p.Jumlah_Pembayaran,
            p.Metode_Pembayaran,
            a.Kode_Akun,
            a.Nama_Akun
        FROM beban b
        INNER JOIN pembayaran p
            ON b.ID_Beban = p.ID_Beban
        INNER JOIN jurnal_umum j
            ON p.ID_Pembayaran = j.ID_Pembayaran
        INNER JOIN akun a
            ON j.ID_Akun = a.ID_Akun
        WHERE j.Debit > 0
        ORDER BY p.Tanggal_Pembayaran DESC,
                 p.ID_Pembayaran DESC
    ");

    return $query;
}


// UPDATE: Mengubah transaksi beban
function ubahBeban($conn, $idBeban, $data) {

    mysqli_begin_transaction($conn);

    try {

        $idAkun = (int) $data['ID_Akun'];
        $tanggal = $data['Tanggal_Pembayaran'];
        $jumlah = (float) $data['Jumlah_Pembayaran'];
        $metode = $data['Metode_Pembayaran'];
        $keterangan = trim($data['Keterangan']);

        if ($jumlah <= 0 || $keterangan == '') {
            throw new Exception("Data beban tidak valid.");
        }

        if (!in_array($metode, ['Cash', 'QRIS'])) {
            throw new Exception("Metode pembayaran tidak valid.");
        }

        // Mengambil nama akun beban dan ID pembayaran melalui JOIN bukan limit lagi teh hehe
        $stmt = mysqli_prepare($conn, "
            SELECT
                a.Nama_Akun,
                p.ID_Pembayaran
            FROM beban b
            INNER JOIN pembayaran p
                ON b.ID_Beban = p.ID_Beban
            INNER JOIN akun a
                ON a.ID_Akun = ?
            WHERE b.ID_Beban = ?
              AND a.Kode_Akun >= '502'
              AND a.Kode_Akun < '600'
              AND a.Jenis_Laporan = 'Laba Rugi'
              AND a.Saldo_Normal = 'Debit'
        ");

        mysqli_stmt_bind_param($stmt, "ii", $idAkun, $idBeban);
        mysqli_stmt_execute($stmt);

        $hasil = mysqli_stmt_get_result($stmt);
        $akun = mysqli_fetch_assoc($hasil);

        mysqli_stmt_close($stmt);

        if (!$akun) {
            throw new Exception(
                "Akun beban atau transaksi pembayaran tidak ditemukan."
            );
        }

        $idPembayaran = (int) $akun['ID_Pembayaran'];
        $namaBeban = $akun['Nama_Akun'];

        // Menentukan akun kas atau bank
        $kodeKas = ($metode == 'Cash') ? '101' : '102';

        $stmt = mysqli_prepare($conn, "
            SELECT ID_Akun
            FROM akun
            WHERE Kode_Akun = ?
        ");

        mysqli_stmt_bind_param($stmt, "s", $kodeKas);
        mysqli_stmt_execute($stmt);

        $kas = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        mysqli_stmt_close($stmt);

        if (!$kas) {
            throw new Exception("Akun kas atau bank tidak ditemukan.");
        }

        $idAkunKas = (int) $kas['ID_Akun'];

        // Update tabel beban
        $stmt = mysqli_prepare($conn, "
            UPDATE beban
            SET Nama_Beban = ?, Keterangan = ?
            WHERE ID_Beban = ?
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "ssi",
            $namaBeban,
            $keterangan,
            $idBeban
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Update tabel pembayaran
        $stmt = mysqli_prepare($conn, "
            UPDATE pembayaran
            SET Tanggal_Pembayaran = ?,
                Jumlah_Pembayaran = ?,
                Metode_Pembayaran = ?
            WHERE ID_Pembayaran = ?
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "sdsi",
            $tanggal,
            $jumlah,
            $metode,
            $idPembayaran
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Update jurnal debit (akun beban)
        $stmt = mysqli_prepare($conn, "
            UPDATE jurnal_umum
            SET ID_Akun = ?,
                Tanggal_Jurnal = ?,
                Debit = ?,
                Keterangan = ?
            WHERE ID_Pembayaran = ?
              AND Debit > 0
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "isdsi",
            $idAkun,
            $tanggal,
            $jumlah,
            $keterangan,
            $idPembayaran
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Update jurnal kredit (kas atau bank)
        $stmt = mysqli_prepare($conn, "
            UPDATE jurnal_umum
            SET ID_Akun = ?,
                Tanggal_Jurnal = ?,
                Kredit = ?,
                Keterangan = ?
            WHERE ID_Pembayaran = ?
              AND Kredit > 0
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "isdsi",
            $idAkunKas,
            $tanggal,
            $jumlah,
            $keterangan,
            $idPembayaran
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);

        return true;

    } catch (Throwable $e) {

        mysqli_rollback($conn);
        throw $e;
    }
}


// DELETE: Menghapus transaksi beban
function hapusBeban($conn, $idBeban) {

    mysqli_begin_transaction($conn);

    try {

        // Mengambil ID pembayaran
        $stmt = mysqli_prepare($conn, "
            SELECT ID_Pembayaran
            FROM pembayaran
            WHERE ID_Beban = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idBeban);
        mysqli_stmt_execute($stmt);

        $pembayaran = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$pembayaran) {
            throw new Exception("Transaksi beban tidak ditemukan.");
        }

        $idPembayaran = (int) $pembayaran['ID_Pembayaran'];

        // Menghapus jurnal transaksi
        $stmt = mysqli_prepare($conn, "
            DELETE FROM jurnal_umum
            WHERE ID_Pembayaran = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPembayaran);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Menghapus pembayaran
        $stmt = mysqli_prepare($conn, "
            DELETE FROM pembayaran
            WHERE ID_Pembayaran = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPembayaran);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Menghapus data beban
        $stmt = mysqli_prepare($conn, "
            DELETE FROM beban
            WHERE ID_Beban = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idBeban);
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