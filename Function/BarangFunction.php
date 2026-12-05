<?php

// Mengambil seluruh data barang beserta kategorinya
function getAllBarang($conn) {

    $query = mysqli_query($conn, "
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

    return $query;
}


// Mengambil barang berdasarkan ID
function getBarangById($conn, $id) {

    $stmt = mysqli_prepare($conn, "
        SELECT *
        FROM barang
        WHERE ID_Barang = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return $data;
}


// Mengambil seluruh kategori barang
function getAllKategori($conn) {

    $query = mysqli_query($conn, "
        SELECT *
        FROM kategori_barang
        ORDER BY Nama_Kategori ASC
    ");

    return $query;
}

?>
