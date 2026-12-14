<?php

//Fungsi nya read
// Mengambil semua data barang beserta kategorinya
function getAllBarang($conn) {

    $query = mysqli_query($conn, "
        SELECT
            barang.*,
            kategori_barang.Nama_Kategori
        FROM barang
        LEFT JOIN kategori_barang
            ON barang.ID_Kategori = kategori_barang.ID_Kategori
        ORDER BY barang.Nama_Barang ASC
    ");

    return $query;
}


// ini di persediaan fungsi kaya search berdasar kategori
function getBarangById($conn, $id) {

    $query = mysqli_query($conn, "
        SELECT *
        FROM barang
        WHERE ID_Barang = '$id'
    ");

    return mysqli_fetch_assoc($query);
}


// ini di persediaan fungsi kaya search berdasar kategori
function getAllKategori($conn) {

    $query = mysqli_query($conn, "
        SELECT *
        FROM kategori_barang
        ORDER BY Nama_Kategori ASC
    ");

    return $query;
}

?>
