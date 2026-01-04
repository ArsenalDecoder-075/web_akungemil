<?php
include '../koneksi.php';

// Ambil data produk berdasarkan id dari URL
$query = mysqli_query($conn, "SELECT * FROM produk WHERE id_produk = '$_GET[id_produk]'");
$data = mysqli_fetch_array($query);
?>

<html>
<head>
    <link rel="stylesheet" type="text/css" href="../style.css">
</head>

<form action="" method="post">
<table>
    <h4>Form Perubahan Data Produk</h4>

    <tr>
        <td>ID Produk</td>
        <td>
            <input type="text" name="id_produk" value="<?php echo $data['id_produk']; ?>" readonly>
        </td>
    </tr>

    <tr>
        <td>Nama Produk</td>
        <td>
            <input type="text" name="nama_produk" value="<?php echo $data['nama_produk']; ?>" required>
        </td>
    </tr>

    <tr>
        <td>Harga Satuan</td>
        <td>
            <input type="number" step="0.01" name="harga_satuan" value="<?php echo $data['harga_satuan']; ?>" required>
        </td>
    </tr>

    <tr>
        <td>
            <a class="kembali" href="read.php">Kembali</a>
        </td>
        <td>
            <input type="submit" name="proses" value="Update">
        </td>
    </tr>

</table>
</form>
</html>

<?php
// Jika tombol Update ditekan
if (isset($_POST['proses'])) {

    include '../koneksi.php';

    $id_produk    = $_POST['id_produk'];
    $nama_produk  = $_POST['nama_produk'];
    $harga_satuan = $_POST['harga_satuan'];

    // Query update
    mysqli_query($conn, 
        "UPDATE produk 
         SET nama_produk='$nama_produk', harga_satuan='$harga_satuan'
         WHERE id_produk='$id_produk'"
    );

    // Redirect ke halaman read
    header("Location: read.php");
    exit();
}
?>
