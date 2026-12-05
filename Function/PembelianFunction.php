
<?php

// ==========================================
// 1. MENGAMBIL SELURUH DATA PEMBELIAN
// ==========================================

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
        JOIN supplier s
            ON p.ID_Supplier = s.ID_Supplier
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


// ==========================================
// 2. MENGAMBIL DETAIL PEMBELIAN
// ==========================================

function getDetailPembelian($conn, $id) {

    $stmt = mysqli_prepare($conn, "
        SELECT
            dp.*,
            b.Kode_Barang,
            b.Nama_Barang
        FROM detail_pembelian dp
        JOIN barang b
            ON dp.ID_Barang = b.ID_Barang
        WHERE dp.ID_Pembelian = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $data = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }

    mysqli_stmt_close($stmt);

    return $data;
}


// ==========================================
// 3. MENYIMPAN TRANSAKSI PEMBELIAN
// ==========================================

function simpanPembelian($conn, $data, $files) {

    mysqli_begin_transaction($conn);

    $gambarBaru = [];

    try {

        $idSupplier = (int) $data['ID_Supplier'];
        $nomorFaktur = trim($data['Nomor_Faktur']);
        $tanggal = $data['Tanggal_Pembelian'];

        if ($idSupplier <= 0 || $nomorFaktur == '' || $tanggal == '') {
            throw new Exception("Informasi pembelian belum lengkap.");
        }

        if (
            !isset($data['jenis']) ||
            !is_array($data['jenis']) ||
            count($data['jenis']) == 0
        ) {
            throw new Exception("Tambahkan minimal satu barang.");
        }


        // Menyimpan transaksi pembelian
        $stmt = mysqli_prepare($conn, "
            INSERT INTO pembelian
            (ID_Supplier, Nomor_Faktur, Tanggal_Pembelian, Status_Pembelian)
            VALUES (?, ?, ?, 'Diterima')
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "iss",
            $idSupplier,
            $nomorFaktur,
            $tanggal
        );

        mysqli_stmt_execute($stmt);

        $idPembelian = mysqli_insert_id($conn);

        mysqli_stmt_close($stmt);


        // Memproses setiap barang
        foreach ($data['jenis'] as $i => $jenis) {

            $jumlah = (int) $data['Jumlah'][$i];
            $harga = (float) $data['Harga'][$i];

            if ($jumlah <= 0 || $harga <= 0) {
                throw new Exception("Jumlah dan harga beli harus lebih dari 0.");
            }


            // BARANG LAMA
            if ($jenis == 'lama') {

                $idBarang = (int) $data['ID_Barang'][$i];

                if ($idBarang <= 0) {
                    throw new Exception("Pilih barang yang akan dibeli.");
                }

                // Memastikan barang terdaftar
                $stmt = mysqli_prepare($conn, "
                    SELECT ID_Barang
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


            // BARANG BARU
            } elseif ($jenis == 'baru') {

                $idKategori = (int) $data['ID_Kategori'][$i];
                $kodeBarang = trim($data['Kode_Barang'][$i]);
                $namaBarang = trim($data['Nama_Barang'][$i]);
                $hargaJual = (float) $data['Harga_Jual'][$i];

                if (
                    $idKategori <= 0 ||
                    $kodeBarang == '' ||
                    $namaBarang == '' ||
                    $hargaJual <= 0
                ) {
                    throw new Exception("Data barang baru belum lengkap.");
                }


                // Memeriksa kode barang agar tidak duplikat
                $stmt = mysqli_prepare($conn, "
                    SELECT ID_Barang
                    FROM barang
                    WHERE Kode_Barang = ?
                ");

                mysqli_stmt_bind_param($stmt, "s", $kodeBarang);
                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);
                $cekKode = mysqli_fetch_assoc($result);

                mysqli_stmt_close($stmt);

                if ($cekKode) {
                    throw new Exception("Kode barang sudah digunakan.");
                }


                // Memproses gambar barang
                if (
                    !isset($files['Gambar']['error'][$i]) ||
                    $files['Gambar']['error'][$i] != UPLOAD_ERR_OK
                ) {
                    throw new Exception("Gambar barang baru wajib diunggah.");
                }

                $tmpName = $files['Gambar']['tmp_name'][$i];
                $namaFile = $files['Gambar']['name'][$i];
                $ukuran = $files['Gambar']['size'][$i];

                $ekstensi = strtolower(
                    pathinfo($namaFile, PATHINFO_EXTENSION)
                );

                $ekstensiDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];

                if (!in_array($ekstensi, $ekstensiDiizinkan)) {
                    throw new Exception("Format gambar harus JPG, JPEG, PNG, atau WEBP.");
                }

                if ($ukuran > 2 * 1024 * 1024) {
                    throw new Exception("Ukuran gambar maksimal 2 MB.");
                }

                if (getimagesize($tmpName) === false) {
                    throw new Exception("File yang diunggah bukan gambar yang valid.");
                }


                // Menentukan folder penyimpanan gambar
                $folderGambar = __DIR__ . '/../Assets/Images/produk/';

                if (!is_dir($folderGambar)) {

                    if (!mkdir($folderGambar, 0775, true)) {
                        throw new Exception("Folder penyimpanan gambar gagal dibuat.");
                    }

                }


                // Menyimpan file gambar
                $namaSimpan = uniqid('produk_', true) . '.' . $ekstensi;

                $lokasiGambar = $folderGambar . $namaSimpan;

                if (!move_uploaded_file($tmpName, $lokasiGambar)) {
                    throw new Exception("Gambar gagal diunggah.");
                }

                $gambarBaru[] = $lokasiGambar;

                $pathGambar = 'Assets/Images/produk/' . $namaSimpan;


                // Menambahkan barang baru ke database
                $stmt = mysqli_prepare($conn, "
                    INSERT INTO barang
                    (ID_Kategori, Kode_Barang, Nama_Barang, Harga_Jual, Stock, Gambar)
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


            } else {

                throw new Exception("Jenis barang tidak valid.");

            }


            // Menghitung subtotal pembelian
            $subtotal = $harga * $jumlah;


            // Menyimpan detail pembelian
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


            // Menambahkan stok barang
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

            mysqli_stmt_close($stmt);

        }


        // Menyelesaikan transaksi
        mysqli_commit($conn);

        return $idPembelian;


    } catch (Throwable $e) {

        // Membatalkan transaksi jika terjadi kesalahan
        mysqli_rollback($conn);


        // Menghapus gambar jika transaksi gagal
        foreach ($gambarBaru as $gambar) {

            if (file_exists($gambar)) {
                unlink($gambar);
            }

        }

        throw $e;

    }

}

