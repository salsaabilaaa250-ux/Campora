<?php

//fungsi nya CRUD
// READ (Melihat daftar pembelian)
function getAllPembelian($conn) {

    $query = mysqli_query($conn, "
        SELECT
            p.ID_Pembelian,
            p.Nomor_Faktur,
            p.Tanggal_Pembelian,
            p.Status_Pembelian,
            s.Nama_Supplier,
            COALESCE(SUM(dp.Subtotal), 0) AS Total_Pembelian
        FROM pembelian p
        JOIN supplier s ON p.ID_Supplier = s.ID_Supplier
        LEFT JOIN detail_pembelian dp
            ON p.ID_Pembelian = dp.ID_Pembelian
        GROUP BY
            p.ID_Pembelian,
            p.Nomor_Faktur,
            p.Tanggal_Pembelian,
            p.Status_Pembelian,
            s.Nama_Supplier
        ORDER BY p.Tanggal_Pembelian DESC
    ");

    return $query;
}

// READ jugaa (inituh nampilin data yang dari si detail pembelian)
function getDetailPembelian($conn, $id) {

    $stmt = mysqli_prepare($conn, "
        SELECT
            p.ID_Pembelian,
            p.Nomor_Faktur,
            p.Tanggal_Pembelian,
            p.ID_Supplier,
            s.Nama_Supplier,
            dp.ID_Barang,
            b.Nama_Barang,
            dp.Jumlah,
            dp.Harga,
            dp.Subtotal,
            pb.Metode_Pembayaran
        FROM pembelian p
        JOIN supplier s ON p.ID_Supplier = s.ID_Supplier
        JOIN detail_pembelian dp
            ON p.ID_Pembelian = dp.ID_Pembelian
        JOIN barang b ON dp.ID_Barang = b.ID_Barang
        LEFT JOIN pembayaran pb
            ON p.ID_Pembelian = pb.ID_Pembelian
            AND pb.ID_Beban IS NULL
        WHERE p.ID_Pembelian = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_all($result, MYSQLI_ASSOC);

    mysqli_stmt_close($stmt);

    return $data;
}

//CREATEE (menyimpan hasil pembelian)
function simpanPembelian($conn, $data, $files) {
    mysqli_begin_transaction($conn);
    try {
        $idSupplier = (int) ($data['ID_Supplier'] ?? 0);
        $nomorFaktur = trim($data['Nomor_Faktur'] ?? '');
        $tanggal = $data['Tanggal_Pembelian'] ?? '';
        $metodePembayaran = $data['Metode_Pembayaran'] ?? '';

        if ($idSupplier <= 0 || $nomorFaktur == '' || $tanggal == '') {
            throw new Exception("Informasi pembelian belum lengkap.");
        }

        if (!in_array($metodePembayaran, ['Cash', 'QRIS'])) {
            throw new Exception("Metode pembayaran tidak valid.");
        }

        if (
            !isset($data['jenis'], $data['Jumlah'], $data['Harga']) ||
            !is_array($data['jenis']) ||
            count($data['jenis']) == 0
        ) {
            throw new Exception("Minimal harus ada satu barang.");
        }

        // NAH INITUH PROSES NYIMPEN INFORMASI KE SI DATABASE NYAAA
        $status = 'Selesai';
        $stmt = mysqli_prepare($conn, "
            INSERT INTO pembelian
            (ID_Supplier, Nomor_Faktur, Tanggal_Pembelian, Status_Pembelian)
            VALUES (?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "isss",
            $idSupplier,
            $nomorFaktur,
            $tanggal,
            $status
        );

        mysqli_stmt_execute($stmt);
        $idPembelian = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        // PROSES PEMBELIAN SI BARANG
        $totalPembelian = 0;

        foreach ($data['jenis'] as $i => $jenis) {

            $jumlah = (int) ($data['Jumlah'][$i] ?? 0);
            $harga = (float) ($data['Harga'][$i] ?? 0);

            if ($jumlah <= 0 || $harga <= 0) {
                throw new Exception("Jumlah dan harga barang harus lebih dari nol.");
            }

            // BARANG BARU
            if ($jenis == 'baru') {
                $idKategori = (int) ($data['ID_Kategori'][$i] ?? 0);
                $kodeBarang = trim($data['Kode_Barang'][$i] ?? '');
                $namaBarang = trim($data['Nama_Barang'][$i] ?? '');
                $hargaJual = (float) ($data['Harga_Jual'][$i] ?? 0);

                if (
                    $idKategori <= 0 ||
                    $kodeBarang == '' ||
                    $namaBarang == '' ||
                    $hargaJual <= 0
                ) {
                    throw new Exception("Data barang baru belum lengkap.");
                }

                // CEK KODE BARANG
                $stmt = mysqli_prepare($conn, "
                    SELECT ID_Barang
                    FROM barang
                    WHERE Kode_Barang = ?
                    LIMIT 1
                ");

                mysqli_stmt_bind_param($stmt, "s", $kodeBarang);
                mysqli_stmt_execute($stmt);

                $cekBarang = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($stmt)
                );

                mysqli_stmt_close($stmt);

                if ($cekBarang) {
                    throw new Exception("Kode barang sudah digunakan.");
                }

                // CEK GAMBAR
                if (
                    !isset($files['Gambar']['name'][$i]) ||
                    $files['Gambar']['error'][$i] != UPLOAD_ERR_OK
                ) {
                    throw new Exception("Gambar barang baru wajib diunggah.");
                }

                $namaFile = $files['Gambar']['name'][$i];
                $tmpFile = $files['Gambar']['tmp_name'][$i];
                $ukuranFile = $files['Gambar']['size'][$i];

                $ekstensi = strtolower(
                    pathinfo($namaFile, PATHINFO_EXTENSION)
                );

                $ekstensiValid = ['jpg', 'jpeg', 'png', 'webp'];

                if (!in_array($ekstensi, $ekstensiValid)) {
                    throw new Exception("Format gambar harus JPG, JPEG, PNG, atau WEBP.");
                }

                if ($ukuranFile > 2 * 1024 * 1024) {
                    throw new Exception("Ukuran gambar maksimal 2 MB.");
                }

                // FOLDER PENYIMPANAN GAMBAR
                $folderUpload = __DIR__ . '/../Assets/uploads/barang/';
                if (!is_dir($folderUpload)) {
                    if (!mkdir($folderUpload, 0777, true)) {
                        throw new Exception("Folder gambar tidak dapat dibuat.");
                    }
                }

                $namaGambar = uniqid('barang_') . '.' . $ekstensi;
                $lokasiGambar = $folderUpload . $namaGambar;

                if (!move_uploaded_file($tmpFile, $lokasiGambar)) {
                    throw new Exception("Gagal mengunggah gambar barang.");
                }

                $pathGambar = 'Assets/uploads/barang/' . $namaGambar;

                // NAHHH INI MENYIMPANN SI BARANG KE DATABASE TABEL BARANG
                $stmt = mysqli_prepare($conn, "
                    INSERT INTO barang
                    (
                        ID_Kategori,
                        Kode_Barang,
                        Nama_Barang,
                        Harga_Jual,
                        Stock,
                        Gambar
                    )
                    VALUES (?, ?, ?, ?, 0, ?)
                ");

                mysqli_stmt_bind_param(
                    $stmt,
                    "issds",
                    $idKategori,
                    $kodeBarang,
                    $namaBarang,
                    $hargaJual,
                    $pathGambar
                );

                mysqli_stmt_execute($stmt);

                $idBarang = mysqli_insert_id($conn);

                mysqli_stmt_close($stmt);

            }

            // BARANG LAMA
            elseif ($jenis == 'lama') {
                $idBarang = (int) ($data['ID_Barang'][$i] ?? 0);

                if ($idBarang <= 0) {
                    throw new Exception("Silakan pilih barang yang sudah terdaftar.");
                }

                $stmt = mysqli_prepare($conn, "
                    SELECT ID_Barang
                    FROM barang
                    WHERE ID_Barang = ?
                ");

                mysqli_stmt_bind_param($stmt, "i", $idBarang);
                mysqli_stmt_execute($stmt);

                $barangAda = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($stmt)
                );

                mysqli_stmt_close($stmt);

                if (!$barangAda) {
                    throw new Exception("Barang tidak ditemukan.");
                }

            } else {

                throw new Exception("Jenis barang tidak valid.");
            }

            // SIMPAN DETAIL PEMBELIAN
            $subtotal = $jumlah * $harga;
            $totalPembelian += $subtotal;

            $stmt = mysqli_prepare($conn, "
                INSERT INTO detail_pembelian
                (ID_Pembelian, ID_Barang, Subtotal, Harga, Jumlah)
                VALUES (?, ?, ?, ?, ?)
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "iiddi",
                $idPembelian,
                $idBarang,
                $subtotal,
                $harga,
                $jumlah
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            // TAMBAH STOK BARANG ke database barang
            $stmt = mysqli_prepare($conn, "
                UPDATE barang
                SET Stock = Stock + ?
                WHERE ID_Barang = ?
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "ii",
                $jumlah,
                $idBarang
            );

            mysqli_stmt_execute($stmt);

            if (mysqli_stmt_affected_rows($stmt) == 0) {
                mysqli_stmt_close($stmt);
                throw new Exception("Gagal memperbarui stok barang.");
            }

            mysqli_stmt_close($stmt);
        }

        // SIMPAN PEMBAYARAN ke database pembayaran juga
        $statusPembayaran = 'Lunas';

        $stmt = mysqli_prepare($conn, "
            INSERT INTO pembayaran
            (
                ID_Pembelian,
                ID_Beban,
                Tanggal_Pembayaran,
                Jumlah_Pembayaran,
                Metode_Pembayaran,
                Status_Pembayaran
            )
            VALUES (?, NULL, ?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "isdss",
            $idPembelian,
            $tanggal,
            $totalPembelian,
            $metodePembayaran,
            $statusPembayaran
        );

        mysqli_stmt_execute($stmt);

        $idPembayaran = mysqli_insert_id($conn);

        mysqli_stmt_close($stmt);

        // INI BUAT JURNAL
        buatJurnalPembelian(
            $conn,
            $idPembayaran,
            $tanggal,
            $totalPembelian,
            $metodePembayaran
        );

        mysqli_commit($conn);

        return true;

    } catch (Throwable $e) {

        mysqli_rollback($conn);

        throw $e;
    }
}

// MEMBUAT JURNAL PEMBELIAN
function buatJurnalPembelian(
    $conn,
    $idPembayaran,
    $tanggal,
    $totalPembelian,
    $metodePembayaran
) {

    // MENGAMBIL AKUN PERSEDIAAN, tapi cari dulu di tabel akun 
    $stmt = mysqli_prepare($conn, "
        SELECT ID_Akun
        FROM akun
        WHERE Nama_Akun = 'Persediaan Barang Dagang'
        LIMIT 1
    ");

    mysqli_stmt_execute($stmt);

    $akunPersediaan = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    if (!$akunPersediaan) {
        throw new Exception("Akun Persediaan tidak ditemukan.");
    }

    $idAkunPersediaan = (int) $akunPersediaan['ID_Akun'];

    // MENENTUKAN AKUN KAS ATAU BANK
    if ($metodePembayaran == 'Cash') {
        $namaAkun = 'Kas';
    } else {
        $namaAkun = 'Bank/QRIS';
    }

    $stmt = mysqli_prepare($conn, "
        SELECT ID_Akun
        FROM akun
        WHERE Nama_Akun = ?
        LIMIT 1
    ");

    mysqli_stmt_bind_param($stmt, "s", $namaAkun);
    mysqli_stmt_execute($stmt);

    $akunPembayaran = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    if (!$akunPembayaran) {
        throw new Exception("Akun pembayaran tidak ditemukan.");
    }

    $idAkunPembayaran = (int) $akunPembayaran['ID_Akun'];

    // REFERENSI TRANSAKSI
    $nomorJurnal = 'JP-' . date('YmdHis');
    $keterangan = 'Pembelian barang';

    // JURNAL DEBIT PERSEDIAAN
    $stmt = mysqli_prepare($conn, "
        INSERT INTO jurnal_umum
        (
            ID_Pembayaran,
            ID_Akun,
            Tanggal_Jurnal,
            Debit,
            Kredit,
            Keterangan,
            Reff_Transaksi
        )
        VALUES (?, ?, ?, ?, 0, ?, ?)
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "iisdss",
        $idPembayaran,
        $idAkunPersediaan,
        $tanggal,
        $totalPembelian,
        $keterangan,
        $nomorJurnal
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // JURNAL KREDIT KAS / BANK
    $stmt = mysqli_prepare($conn, "
        INSERT INTO jurnal_umum
        (
            ID_Pembayaran,
            ID_Akun,
            Tanggal_Jurnal,
            Debit,
            Kredit,
            Keterangan,
            Reff_Transaksi
        )
        VALUES (?, ?, ?, 0, ?, ?, ?)
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "iisdss",
        $idPembayaran,
        $idAkunPembayaran,
        $tanggal,
        $totalPembelian,
        $keterangan,
        $nomorJurnal
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// MEMERIKSA KETERSEDIAAN STOK PEMBELIAN
function periksaStokPembelian($conn, $idPembelian) {
    $stmt = mysqli_prepare($conn, "
        SELECT ID_Barang, SUM(Jumlah) AS Total_Jumlah
        FROM detail_pembelian
        WHERE ID_Pembelian = ?
        GROUP BY ID_Barang
    ");

    mysqli_stmt_bind_param($stmt, "i", $idPembelian);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $daftarBarang = [];

    while ($row = mysqli_fetch_assoc($result)) {

        $idBarang = (int) $row['ID_Barang'];
        $jumlah = (int) $row['Total_Jumlah'];

        $stmtStok = mysqli_prepare($conn, "
            SELECT Stock
            FROM barang
            WHERE ID_Barang = ?
            FOR UPDATE
        ");

        mysqli_stmt_bind_param($stmtStok, "i", $idBarang);
        mysqli_stmt_execute($stmtStok);

        $barang = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmtStok)
        );

        mysqli_stmt_close($stmtStok);

        if (!$barang || (int) $barang['Stock'] < $jumlah) {

            mysqli_stmt_close($stmt);

            throw new Exception(
                "Pembelian tidak dapat dihapus karena stok akhir akan menjadi minus."
            );
        }

        $daftarBarang[] = [
            'ID_Barang' => $idBarang,
            'Jumlah' => $jumlah
        ];
    }

    mysqli_stmt_close($stmt);

    return $daftarBarang;
}

//EDIT/UPDATE
function ubahPembelian($conn, $idPembelian, $data) {

    mysqli_begin_transaction($conn);

    try {

        $idPembelian = (int) $idPembelian;
        $idSupplier = (int) $data['ID_Supplier'];
        $nomorFaktur = trim($data['Nomor_Faktur']);
        $tanggal = $data['Tanggal_Pembelian'];
        $metodePembayaran = $data['Metode_Pembayaran'];

        if (
            $idPembelian <= 0 ||
            $idSupplier <= 0 ||
            $nomorFaktur == '' ||
            $tanggal == ''
        ) {
            throw new Exception("Informasi pembelian belum lengkap.");
        }

        if (!in_array($metodePembayaran, ['Cash', 'QRIS'])) {
            throw new Exception("Metode pembayaran tidak valid.");
        }

        // CEK TRANSAKSI yang mau di edit ada didatabase ga
        $stmt = mysqli_prepare($conn, "
            SELECT ID_Pembelian
            FROM pembelian
            WHERE ID_Pembelian = ?
            FOR UPDATE
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPembelian);
        mysqli_stmt_execute($stmt);

        $pembelian = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmt)
        );

        mysqli_stmt_close($stmt);

        if (!$pembelian) {
            throw new Exception("Transaksi pembelian tidak ditemukan.");
        }

        // AMBIL DETAIL BARANG LAMA
        $stmt = mysqli_prepare($conn, "
            SELECT ID_Barang, SUM(Jumlah) AS Jumlah
            FROM detail_pembelian
            WHERE ID_Pembelian = ?
            GROUP BY ID_Barang
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPembelian);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $barangLama = [];

        while ($row = mysqli_fetch_assoc($result)) {
            $barangLama[(int) $row['ID_Barang']] = (int) $row['Jumlah'];
        }

        mysqli_stmt_close($stmt);

        // AMBIL PEMBAYARAN LAMA

        $stmt = mysqli_prepare($conn, "
            SELECT ID_Pembayaran
            FROM pembayaran
            WHERE ID_Pembelian = ?
            AND ID_Beban IS NULL
            FOR UPDATE
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPembelian);
        mysqli_stmt_execute($stmt);

        $pembayaranLama = mysqli_fetch_all(
            mysqli_stmt_get_result($stmt),
            MYSQLI_ASSOC
        );

        mysqli_stmt_close($stmt);

        if (count($pembayaranLama) != 1) {
            throw new Exception("Data pembayaran pembelian tidak sesuai.");
        }

        $idPembayaranLama = (int) $pembayaranLama[0]['ID_Pembayaran'];

        // AMBIL DETAIL BARANG BARU

        $barangBaru = [];

        if (
            isset($data['ID_Barang'], $data['Jumlah'], $data['Harga']) &&
            is_array($data['ID_Barang']) &&
            count($data['ID_Barang']) > 0
        ) {

            foreach ($data['ID_Barang'] as $i => $idBarang) {

                $idBarang = (int) $idBarang;
                $jumlah = (int) $data['Jumlah'][$i];
                $harga = (float) $data['Harga'][$i];

                if ($idBarang <= 0 || $jumlah <= 0 || $harga <= 0) {
                    throw new Exception("Data barang, jumlah, atau harga tidak valid.");
                }

                if (!isset($barangBaru[$idBarang])) {
                    $barangBaru[$idBarang] = [
                        'Jumlah' => 0,
                        'Harga' => $harga
                    ];
                }

                $barangBaru[$idBarang]['Jumlah'] += $jumlah;
                $barangBaru[$idBarang]['Harga'] = $harga;
            }

        } else {

            throw new Exception("Minimal harus ada satu barang.");
        }

        // CEK PERUBAHAN STOK

        $stokBerubah = false;

        $semuaIDBarang = array_unique(
            array_merge(
                array_keys($barangLama),
                array_keys($barangBaru)
            )
        );

        foreach ($semuaIDBarang as $idBarang) {

            $jumlahLama = $barangLama[$idBarang] ?? 0;
            $jumlahBaru = $barangBaru[$idBarang]['Jumlah'] ?? 0;

            if ($jumlahLama != $jumlahBaru) {
                $stokBerubah = true;
                break;
            }
        }

        // PERIKSA STOK JIKA ADA PENGURANGAN

        if ($stokBerubah) {

            foreach ($semuaIDBarang as $idBarang) {

                $jumlahLama = $barangLama[$idBarang] ?? 0;
                $jumlahBaru = $barangBaru[$idBarang]['Jumlah'] ?? 0;

                $selisih = $jumlahBaru - $jumlahLama;

                if ($selisih < 0) {

                    $pengurangan = abs($selisih);

                    $stmt = mysqli_prepare($conn, "
                        SELECT Stock
                        FROM barang
                        WHERE ID_Barang = ?
                        FOR UPDATE
                    ");

                    mysqli_stmt_bind_param($stmt, "i", $idBarang);
                    mysqli_stmt_execute($stmt);

                    $stokBarang = mysqli_fetch_assoc(
                        mysqli_stmt_get_result($stmt)
                    );

                    mysqli_stmt_close($stmt);

                    if (
                        !$stokBarang ||
                        (int) $stokBarang['Stock'] < $pengurangan
                    ) {
                        throw new Exception(
                            "Jumlah barang tidak dapat dikurangi karena stok akhir akan menjadi minus."
                        );
                    }
                }
            }

            // SESUAIKAN STOK

            foreach ($semuaIDBarang as $idBarang) {

                $jumlahLama = $barangLama[$idBarang] ?? 0;
                $jumlahBaru = $barangBaru[$idBarang]['Jumlah'] ?? 0;

                $selisih = $jumlahBaru - $jumlahLama;

                if ($selisih != 0) {

                    $stmt = mysqli_prepare($conn, "
                        UPDATE barang
                        SET Stock = Stock + ?
                        WHERE ID_Barang = ?
                    ");

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ii",
                        $selisih,
                        $idBarang
                    );

                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
        }

        // HAPUS DETAIL LAMA

        $stmt = mysqli_prepare($conn, "
            DELETE FROM detail_pembelian
            WHERE ID_Pembelian = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPembelian);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // SIMPAN DETAIL BARU

        $totalPembelian = 0;

        foreach ($data['ID_Barang'] as $i => $idBarang) {

            $idBarang = (int) $idBarang;
            $jumlah = (int) $data['Jumlah'][$i];
            $harga = (float) $data['Harga'][$i];

            $subtotal = $jumlah * $harga;
            $totalPembelian += $subtotal;

            $stmt = mysqli_prepare($conn, "
                INSERT INTO detail_pembelian
                (ID_Pembelian, ID_Barang, Subtotal, Harga, Jumlah)
                VALUES (?, ?, ?, ?, ?)
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "iiddi",
                $idPembelian,
                $idBarang,
                $subtotal,
                $harga,
                $jumlah
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        // UPDATE INFORMASI PEMBELIAN

        $stmt = mysqli_prepare($conn, "
            UPDATE pembelian
            SET
                ID_Supplier = ?,
                Nomor_Faktur = ?,
                Tanggal_Pembelian = ?
            WHERE ID_Pembelian = ?
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "issi",
            $idSupplier,
            $nomorFaktur,
            $tanggal,
            $idPembelian
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // UPDATE PEMBAYARAN

        $stmt = mysqli_prepare($conn, "
            UPDATE pembayaran
            SET
                Tanggal_Pembayaran = ?,
                Jumlah_Pembayaran = ?,
                Metode_Pembayaran = ?
            WHERE ID_Pembayaran = ?
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "sdsi",
            $tanggal,
            $totalPembelian,
            $metodePembayaran,
            $idPembayaranLama
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // HAPUS JURNAL LAMA

        $stmt = mysqli_prepare($conn, "
            DELETE FROM jurnal_umum
            WHERE ID_Pembayaran = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPembayaranLama);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // BUAT ULANG JURNAL

        buatJurnalPembelian(
            $conn,
            $idPembayaranLama,
            $tanggal,
            $totalPembelian,
            $metodePembayaran
        );

        mysqli_commit($conn);

        return true;

    } catch (Throwable $e) {

        mysqli_rollback($conn);

        throw $e;
    }
}

// MENGHAPUS TRANSAKSI PEMBELIAN
function hapusPembelian($conn, $idPembelian) {

    mysqli_begin_transaction($conn);

    try {

        $idPembelian = (int) $idPembelian;

        // CEK PEMBELIAN

        $stmt = mysqli_prepare($conn, "
            SELECT ID_Pembelian
            FROM pembelian
            WHERE ID_Pembelian = ?
            FOR UPDATE
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPembelian);
        mysqli_stmt_execute($stmt);

        $pembelian = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmt)
        );

        mysqli_stmt_close($stmt);

        if (!$pembelian) {
            throw new Exception("Data pembelian tidak ditemukan.");
        }

        // AMBIL JUMLAH BARANG

        $stmt = mysqli_prepare($conn, "
            SELECT ID_Barang, SUM(Jumlah) AS Total_Jumlah
            FROM detail_pembelian
            WHERE ID_Pembelian = ?
            GROUP BY ID_Barang
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPembelian);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $daftarBarang = mysqli_fetch_all($result, MYSQLI_ASSOC);

        mysqli_stmt_close($stmt);

        // KURANGI STOK

        foreach ($daftarBarang as $detail) {

            $idBarang = (int) $detail['ID_Barang'];
            $jumlahBeli = (int) $detail['Total_Jumlah'];

            $stmtStok = mysqli_prepare($conn, "
                SELECT Stock
                FROM barang
                WHERE ID_Barang = ?
                FOR UPDATE
            ");

            mysqli_stmt_bind_param($stmtStok, "i", $idBarang);
            mysqli_stmt_execute($stmtStok);

            $barang = mysqli_fetch_assoc(
                mysqli_stmt_get_result($stmtStok)
            );

            mysqli_stmt_close($stmtStok);

            if (!$barang) {
                continue;
            }

            $stokSekarang = max(0, (int) $barang['Stock']);
            $jumlahKurangi = min($stokSekarang, $jumlahBeli);

            if ($jumlahKurangi > 0) {

                $updateStok = mysqli_prepare($conn, "
                    UPDATE barang
                    SET Stock = Stock - ?
                    WHERE ID_Barang = ?
                ");

                mysqli_stmt_bind_param(
                    $updateStok,
                    "ii",
                    $jumlahKurangi,
                    $idBarang
                );

                mysqli_stmt_execute($updateStok);
                mysqli_stmt_close($updateStok);
            }
        }

        // HAPUS JURNAL PEMBELIAN

        $stmt = mysqli_prepare($conn, "
            DELETE ju
            FROM jurnal_umum ju
            INNER JOIN pembayaran pb
                ON ju.ID_Pembayaran = pb.ID_Pembayaran
            WHERE pb.ID_Pembelian = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPembelian);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // HAPUS PEMBAYARAN

        $stmt = mysqli_prepare($conn, "
            DELETE FROM pembayaran
            WHERE ID_Pembelian = ?
            AND ID_Beban IS NULL
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPembelian);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // HAPUS DETAIL PEMBELIAN

        $stmt = mysqli_prepare($conn, "
            DELETE FROM detail_pembelian
            WHERE ID_Pembelian = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPembelian);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // HAPUS DATA PEMBELIAN

        $stmt = mysqli_prepare($conn, "
            DELETE FROM pembelian
            WHERE ID_Pembelian = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $idPembelian);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);

        return true;

    } catch (Throwable $e) {

        mysqli_rollback($conn);

        throw new Exception(
            "Gagal menghapus pembelian: " . $e->getMessage()
        );
    }
}

?>
