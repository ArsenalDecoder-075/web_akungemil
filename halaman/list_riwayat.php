<?php
session_start();

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../func_auth/login.php");
    exit;
}

$id_pengguna = $_SESSION['id_pengguna'];
require_once '../koneksi.php';

// Ambil nama user
$query = mysqli_query($conn, "SELECT nama FROM pengguna WHERE id_pengguna = '$id_pengguna'");
$user = mysqli_fetch_assoc($query);
$nama_user = $user['nama'] ?? 'User';

// Ambil semua riwayat pesanan
$sql_riwayat = "
    SELECT p.*, COUNT(dp.id_detail) as jumlah_item
    FROM pesanan p
    LEFT JOIN detail_pesanan dp ON p.id_pesanan = dp.id_pesanan
    WHERE p.id_pengguna = ?
    GROUP BY p.id_pesanan
    ORDER BY p.waktu_pesan DESC
";

$stmt = mysqli_prepare($conn, $sql_riwayat);
mysqli_stmt_bind_param($stmt, "i", $id_pengguna);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan - AkuNgemil</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="mainpage.php">
                <img src="../assets/images/akungemil-logo.png" alt="Logo" height="40">
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="mainpage.php"><i class="bi bi-house-door"></i> Beranda</a>
                <a class="nav-link" href="pesanan.php"><i class="bi bi-receipt-cutoff"></i> Pesan</a>
                <a class="nav-link" href="keranjang.php"><i class="bi bi-cart"></i> Keranjang</a>
                <a class="nav-link active" href="list_riwayat.php"><i class="bi bi-clock-history"></i> Riwayat</a>
                <a class="nav-link text-danger" href="../func_auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <h1 class="mb-4"><i class="bi bi-clock-history"></i> Riwayat Pesanan</h1>
        
        <div class="alert alert-primary mb-4">
            <i class="bi bi-person-circle"></i> Halo, <strong><?= htmlspecialchars($nama_user) ?></strong>! Berikut adalah riwayat pesanan Anda.
        </div>
        
        <?php if (mysqli_num_rows($result) > 0): ?>
            <div class="row">
                <?php while ($pesanan = mysqli_fetch_assoc($result)): 
                    $status_badge = '';
                    switch($pesanan['status']) {
                        case 'pending': $status_badge = 'warning'; break;
                        case 'diproses': $status_badge = 'info'; break;
                        case 'selesai': $status_badge = 'success'; break;
                        default: $status_badge = 'danger'; break;
                    }
                ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h5 class="card-title mb-0">
                                    #<?= str_pad($pesanan['id_pesanan'], 6, '0', STR_PAD_LEFT) ?>
                                </h5>
                                <span class="badge bg-<?= $status_badge ?>">
                                    <?= ucfirst($pesanan['status']) ?>
                                </span>
                            </div>
                            
                            <p class="text-muted small mb-2">
                                <i class="bi bi-calendar"></i> 
                                <?= date('d M Y H:i', strtotime($pesanan['waktu_pesan'])) ?>
                            </p>
                            
                            <p class="mb-2">
                                <i class="bi bi-box"></i> 
                                <strong><?= $pesanan['jumlah_item'] ?></strong> item
                            </p>
                            
                            <h4 class="text-primary mb-3">
                                Rp <?= number_format($pesanan['total_harga'], 0, ',', '.') ?>
                            </h4>
                            
                            <div class="d-grid gap-2">
                                <a href="riwayat.php?id=<?= $pesanan['id_pesanan'] ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-eye"></i> Lihat Detail
                                </a>
                                
                                <?php if ($pesanan['status'] == 'pending'): ?>
                                <a href="keranjang.php" class="btn btn-warning btn-sm">
                                    <i class="bi bi-play-circle"></i> Lanjutkan
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center py-5">
                <i class="bi bi-clock-history display-4 d-block mb-3"></i>
                <h4>Belum ada riwayat pesanan</h4>
                <p class="mb-4">Mulai pesanan pertama Anda sekarang!</p>
                <a href="pesanan.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Buat Pesanan Baru
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>