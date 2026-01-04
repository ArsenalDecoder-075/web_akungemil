<?php
session_start();

// Cek login
if (!isset($_SESSION['id_pengguna'])) {
    echo "<script>alert('Silakan login terlebih dahulu'); window.location.href='../func_auth/login.php';</script>";
    exit;
}

$id_pengguna = $_SESSION['id_pengguna'];

// Koneksi database
require_once '../koneksi.php';

// Ambil nama user
$query = mysqli_query($conn, "SELECT nama FROM pengguna WHERE id_pengguna = '$id_pengguna'");
$user = mysqli_fetch_assoc($query);
$nama_user = $user['nama'] ?? 'User';

// PERBAIKAN: Tambahkan ini untuk mendapatkan id_pesanan dari URL
$id_pesanan = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_pesanan <= 0) {
    // Jika tidak ada ID, redirect ke halaman riwayat utama
    header("Location: list_riwayat.php"); 
    exit;
}

// Ambil detail pesanan
$sql_pesanan = "
    SELECT p.*, u.nama as nama_pelanggan
    FROM pesanan p
    JOIN pengguna u ON p.id_pengguna = u.id_pengguna
    WHERE p.id_pesanan = ? AND p.id_pengguna = ?
";
$stmt_pesanan = mysqli_prepare($conn, $sql_pesanan);

// PERBAIKAN: Periksa apakah prepare berhasil
if (!$stmt_pesanan) {
    die("Error preparing statement: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt_pesanan, "ii", $id_pesanan, $id_pengguna);
mysqli_stmt_execute($stmt_pesanan);
$result_pesanan = mysqli_stmt_get_result($stmt_pesanan);
$pesanan = mysqli_fetch_assoc($result_pesanan);

if (!$pesanan) {
    // PERBAIKAN: Redirect ke halaman list riwayat
    header("Location: list_riwayat.php");
    exit;
}

// PERBAIKAN: Query items yang benar sesuai struktur database
// Lokasi ada di tabel menu, bukan di tabel produk
$sql_items = "
    SELECT dp.*, pr.nama_produk, pr.harga_satuan, pr.kategori,
           COALESCE(m.lokasi, 'Tidak tersedia') as lokasi_menu
    FROM detail_pesanan dp
    JOIN produk pr ON dp.id_produk = pr.id_produk
    JOIN menu m ON dp.id_menu = m.id_menu
    WHERE dp.id_pesanan = ?
    ORDER BY dp.id_detail
";
$stmt_items = mysqli_prepare($conn, $sql_items);

if (!$stmt_items) {
    die("Error preparing statement: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt_items, "i", $id_pesanan);
mysqli_stmt_execute($stmt_items);
$result_items = mysqli_stmt_get_result($stmt_items);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?= str_pad($id_pesanan, 6, '0', STR_PAD_LEFT) ?></title>
    <link rel="stylesheet" href="../assets/css/bootstrap.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* 1. TYPOGRAPHY & BASE */
        body {
            background-color: #f4f7f9; 
            font-family: 'Poppins', sans-serif;
            color: #343a40;
        }
        
        /* 2. NAVBAR */
        .navbar {
            background: rgba(255, 255, 255, 0.90) !important;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }
        .navbar-nav .nav-link.active {
            color: #0d6efd !important;
            border-bottom: 2px solid #0d6efd;
            font-weight: 600;
        }

        /* 3. HEADER & TITLE SECTION (Disederhanakan) */
        .page-title-section {
            padding-bottom: 10px;
            margin-bottom: 30px; 
            border-bottom: 3px solid #e9ecef; /* Garis bawah yang rapi */
        }
        .page-title-section h1 {
            font-weight: 800;
            color: #0f4c75;
            font-size: 2rem;
        }
        
        /* 4. CARD STYLING */
        .card {
            border-radius: 12px;
            border: none;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08); 
            transition: transform 0.3s ease;
        }
        .card-title {
            font-weight: 700;
            color: #0f4c75;
            border-left: 4px solid #0d6efd;
            padding-left: 10px;
            margin-bottom: 15px;
        }
        
        /* Detail Pesanan Layout */
        .detail-info-table th {
            color: #6c757d;
            font-weight: 500;
        }
        .summary-total {
            background-color: #f0f8ff; 
            border-top: 2px solid #0d6efd;
        }
        .summary-total .fs-5 {
            font-weight: 800 !important;
            font-size: 1.5rem !important;
        }

        /* 5. STATUS & CATEGORY BADGES */
        .badge {
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .bg-warning { background-color: #ffc107 !important; color: #343a40 !important; } 
        .bg-info { background-color: #17a2b8 !important; color: white !important; }    
        .bg-success { background-color: #28a745 !important; color: white !important; }   
        .badge.bg-primary { background-color: #0d6efd !important; } 
        .badge-lokasi {
            background-color: #6f42c1 !important;
            color: white !important;
            font-size: 0.85rem;
        }
        .badge-lokasi-small {
            background-color: #6610f2 !important;
            color: white !important;
            font-size: 0.75rem;
            padding: 3px 8px;
        }

        /* 6. TABLE STYLING (Item List) */
        .table-responsive {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            overflow: hidden;
        }
        .table thead th {
            background-color: #e9ecef;
            color: #343a40;
            font-weight: 600;
            vertical-align: middle;
        }
        .table-secondary {
            border-top: 2px solid #0d6efd !important;
        }
        .table td {
            vertical-align: middle;
        }

        /* 7. ACTION BUTTONS (Ditingkatkan) */
        .btn-lg {
            font-weight: 700; /* Lebih tebal */
            padding: 12px 25px; /* Lebih besar */
            border-radius: 10px; /* Lebih membulat */
            transition: all 0.2s;
        }
        .btn-lg:hover {
            transform: translateY(-3px); /* Hover lebih terasa */
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.2);
        }
        /* Custom styling untuk tombol Kembali ke Riwayat */
        .btn-custom-secondary {
            background-color: #adb5bd; /* Warna abu-abu yang lebih cerah */
            border-color: #adb5bd;
            color: white !important;
        }
        .btn-custom-secondary:hover {
            background-color: #6c757d;
            border-color: #6c757d;
        }

        /* 8. FOOTER */
        footer {
            background-color: #1e293b;
            color: #e9ecef;
            padding: 25px 0;
            font-size: 0.9rem;
            border-top: 4px solid #0f4c75; 
        }
        
        /* 9. Lokasi styling */
        .lokasi-text {
            font-size: 0.85rem;
            color: #495057;
            line-height: 1.3;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand" href="mainpage.php">
                <img src="../assets/images/akungemil-logo.png" alt="Logo" height="40">
            </a>
            <div class="navbar-nav ms-auto align-items-center">
                <a class="nav-link" href="mainpage.php"><i class="bi bi-house-door"></i> Beranda</a>
                <a class="nav-link" href="pesanan.php"><i class="bi bi-receipt-cutoff"></i> Pesan</a>
                <a class="nav-link" href="keranjang.php"><i class="bi bi-cart"></i> Keranjang</a>
                <a class="nav-link active" href="list_riwayat.php"><i class="bi bi-clock-history"></i> Riwayat</a>
                <a class="nav-link text-danger ms-3" href="../func_auth/logout.php">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        
        <div class="page-title-section">
            <h1><i class="bi bi-receipt"></i> Detail Pesanan #<?= str_pad($id_pesanan, 6, '0', STR_PAD_LEFT) ?></h1>
        </div>
        
        <div class="alert alert-primary mb-4">
            <i class="bi bi-person-circle"></i> Anda login sebagai: <strong><?= htmlspecialchars($nama_user) ?></strong>
        </div>
        
        <div class="card shadow-lg mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 border-end">
                        <h5 class="card-title text-dark mb-3">Informasi Pesanan</h5>
                        <table class="table table-borderless table-sm detail-info-table mb-0">
                            <tr>
                                <th width="40%">ID Pesanan</th>
                                <td>#<?= str_pad($pesanan['id_pesanan'], 6, '0', STR_PAD_LEFT) ?></td>
                            </tr>
                            <tr>
                                <th>Pelanggan</th>
                                <td><?= htmlspecialchars($pesanan['nama_pelanggan']) ?></td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td>
                                    <?php
                                    $status_badge = '';
                                    $status_text = $pesanan['status'] ?: 'pending';
                                    switch($status_text) {
                                        case 'pending': 
                                        case 'menunggu': 
                                            $status_badge = 'warning'; 
                                            break;
                                        case 'diproses': 
                                            $status_badge = 'info'; 
                                            break;
                                        case 'selesai': 
                                            $status_badge = 'success'; 
                                            break;
                                        case 'cancelled': 
                                            $status_badge = 'danger'; 
                                            break;
                                        default: 
                                            $status_badge = 'secondary'; 
                                            break;
                                    }
                                    ?>
                                    <span class="badge bg-<?= $status_badge ?>">
                                        <?= ucfirst($status_text) ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>Waktu Pesan</th>
                                <td><?= date('d M Y H:i', strtotime($pesanan['waktu_pesan'])) ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h5 class="card-title text-dark mb-3">Ringkasan Pembayaran</h5>
                        <table class="table table-borderless table-sm detail-info-table mb-0">
                            <tr>
                                <th width="60%">Total Item</th>
                                <td class="text-end"><?= mysqli_num_rows($result_items) ?></td>
                            </tr>
                            <tr class="summary-total">
                                <th class="text-primary">Total Keseluruhan</th>
                                <td class="text-end text-primary">
                                    <span class="fs-5">Rp <?= number_format($pesanan['total_harga'], 0, ',', '.') ?></span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card shadow-lg">
            <div class="card-body">
                <h5 class="card-title text-dark mb-4"><i class="bi bi-list-ol"></i> Daftar Item</h5>
                
                <?php if (mysqli_num_rows($result_items) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th width="5%">#</th>
                                <th width="20%">Produk</th>
                                <th width="20%">Lokasi Menu</th>
                                <th width="10%">Kategori</th>
                                <th width="12%">Harga Satuan</th>
                                <th width="8%">Jumlah</th>
                                <th width="12%">Subtotal</th>
                                <th width="13%">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($result_items, 0); 
                            $no = 1;
                            $total_keseluruhan = 0;
                            while ($item = mysqli_fetch_assoc($result_items)): 
                                $subtotal = $item['harga_satuan'] * $item['jumlah'];
                                $total_keseluruhan += $subtotal;
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="fw-medium"><?= htmlspecialchars($item['nama_produk']) ?></td>
                                <td>
                                    <div class="lokasi-text">
                                        <i class="bi bi-geo-alt-fill text-primary me-1"></i>
                                        <?= htmlspecialchars($item['lokasi_menu']) ?>
                                    </div>
                                    <div>
                                        <span class="badge badge-lokasi-small mt-1">
                                            <i class="bi bi-shop"></i> Lokasi Menu
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-<?= strtolower($item['kategori']) == 'makanan' ? 'primary' : 'success' ?>">
                                        <?= $item['kategori'] ?>
                                    </span>
                                </td>
                                <td>Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?></td>
                                <td><?= $item['jumlah'] ?></td>
                                <td class="fw-bold">Rp <?= number_format($subtotal, 0, ',', '.') ?></td>
                                <td><small class="text-muted"><?= htmlspecialchars($item['catatan'] ?: '-') ?></small></td>
                            </tr>
                            <?php endwhile; ?>
                            <tr class="table-secondary">
                                <td colspan="6" class="text-end fw-bold">Total Akhir:</td>
                                <td colspan="2" class="text-end text-primary">
                                    <span class="fs-5">Rp <?= number_format($pesanan['total_harga'], 0, ',', '.') ?></span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Tidak ada item dalam pesanan ini.
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="mt-4 text-center">
            
            <?php if ($pesanan['status'] == 'pending' || $pesanan['status'] == 'menunggu'): ?>
            <a href="keranjang.php" class="btn btn-warning btn-lg text-dark me-3">
                <i class="bi bi-play-circle"></i> Lanjutkan Pesanan
            </a>
            <?php endif; ?>
            
            <?php if ($pesanan['status'] == 'selesai'): ?>
            <button class="btn btn-success btn-lg me-3" disabled>
                <i class="bi bi-check-circle"></i> Pesanan Selesai
            </button>
            <?php endif; ?>

            <a href="list_riwayat.php" class="btn btn-custom-secondary btn-lg">
                <i class="bi bi-arrow-left"></i> Kembali ke Riwayat
            </a>
        </div>
    </div>

    <footer class="bg-dark text-white mt-5">
        <div class="container text-center">
            <p class="mb-0">© 2024 AkuNgemil. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>