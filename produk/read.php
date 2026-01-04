<html>
<head>
    <link rel="stylesheet" type="text/css" href="../style.css">
</head>

<h3> DATA PRODUK </h3>

<form>

<h4>Table Produk</h4>
<a class="kembali" href="create.php">Tambah Produk</a>
<a class="kembali" href="../index.html">Kembali</a>

<table border="1" align="center" width="100%">
    <tr bgcolor="green"> 
        <th>ID Produk</th>
        <th>Nama Produk</th>
        <th>Harga Satuan</th>
        <th>Aksi</th>
    </tr>

    <?php
        include '../koneksi.php';

        // Pagination
        $limit = 10;
        $page = isset($_GET['page']) ? $_GET['page'] : 1;
        $start = ($page - 1) * $limit;

        $query = mysqli_query($conn, "SELECT * FROM produk LIMIT $start, $limit");

        while ($data = mysqli_fetch_array($query)) {
    ?>

    <tr>
        <td align="center"><?= $data['id_produk']; ?></td>
        <td><?= $data['nama_produk']; ?></td>
        <td><?= $data['harga_satuan']; ?></td>
        <td align="center">
            <a class="edit" href="update.php?id_produk=<?= $data['id_produk']; ?>">Edit</a> |
            <a class="hapus" href="delete.php?id_produk=<?= $data['id_produk']; ?>"
               onclick="return confirm('Yakin hapus produk ini?')">Hapus</a>
        </td>
    </tr>

    <?php } ?>
</table>

<!-- PAGINATION -->
<div class="pagination">
    <?php
        $query_total = mysqli_query($conn, "SELECT COUNT(*) AS total FROM produk");
        $data_total = mysqli_fetch_assoc($query_total);
        $total_pages = ceil($data_total['total'] / $limit);

        if ($page > 1) {
            echo '<a href="?page=' . ($page - 1) . '">Back</a>';
        }

        for ($i = 1; $i <= $total_pages; $i++) {
            if ($i == $page) {
                echo '<a href="?page=' . $i . '" class="current">' . $i . '</a>';
            } else {
                echo '<a href="?page=' . $i . '">' . $i . '</a>';
            }
        }

        if ($page < $total_pages) {
            echo '<a href="?page=' . ($page + 1) . '">Next</a>';
        }
    ?>
</div>

</form>
</html>
