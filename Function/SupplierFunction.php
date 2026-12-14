<?php

//functionnya hanya read
// ini buat nampilin sidaftar suplier nya
function getAllSupplier($conn) {

    $query = mysqli_query($conn, "
        SELECT *
        FROM supplier
        ORDER BY Nama_Supplier ASC
    ");

    return $query;
}


// Mengambil data supplier berdasarkan ID
function getSupplierById($conn, $id) {

    $id = (int) $id;

    $query = mysqli_query($conn, "
        SELECT *
        FROM supplier
        WHERE ID_Supplier = $id
    ");

    return mysqli_fetch_assoc($query);
}

?>
