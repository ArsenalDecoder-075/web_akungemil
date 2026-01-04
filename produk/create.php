<html>
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Produk | Create</title>

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" type="text/css" href="../assets/css/bootstrap.css" />

    <!-- Bootstrap Icons -->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css"
    />
  </head>

<h3> AkuNgemil </h3>

<form action="" method="post">
<table>
    <h4>Form Input Data Produk</h4>

    <tr>
        <td> Nama Produk </td>
        <td> <input type="text" name="nama_produk" required> </td>
    </tr>

    <tr>
        <td> Harga Satuan </td>
        <td> <input type="number" step="0.01" name="harga_satuan" required> </td>
    </tr>

    <tr>
        <td><a class="kembali" href="read.php">Kembali</a></td>
        <td><input type="submit" name="proses" value="Simpan"> </td>
    </tr>

</table>
</form>
</html>

<?php
if (isset($_POST['proses'])) {

    include '../koneksi.php';

    $nama_produk  = $_POST['nama_produk'];
    $harga_satuan = $_POST['harga_satuan'];

    mysqli_query($conn, 
        "INSERT INTO produk (nama_produk, harga_satuan) 
         VALUES ('$nama_produk', '$harga_satuan')"
    );

    header("Location: read.php");
}
?>
