<?php
session_start();

// Cek login
if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../func_auth/login.php");
    exit;
}

require_once '../koneksi.php';

// AMBIL DATA USER DARI DATABASE
$id_pengguna = $_SESSION['id_pengguna'];
$sql_user = "SELECT nama FROM pengguna WHERE id_pengguna = ?";
$stmt_user = mysqli_prepare($conn, $sql_user);
mysqli_stmt_bind_param($stmt_user, "i", $id_pengguna);
mysqli_stmt_execute($stmt_user);
$result_user = mysqli_stmt_get_result($stmt_user);

if ($user_row = mysqli_fetch_assoc($result_user)) {
    $_SESSION['nama'] = $user_row['nama'];
    $nama_user = $user_row['nama'];
} else {
    // Jika data user tidak ditemukan, logout
    header("Location: ../func_auth/logout.php");
    exit;
}

// AMBIL PESANAN PENDING (termasuk yang kosong)
$sql_pesanan_aktif = "
    SELECT 
        p.id_pesanan,
        p.status,
        p.total_harga,
        p.waktu_pesan
    FROM pesanan p
    WHERE p.id_pengguna = ? 
    AND p.status = 'pending'
    ORDER BY p.waktu_pesan DESC
    LIMIT 1
";

$stmt_pesanan_aktif = mysqli_prepare($conn, $sql_pesanan_aktif);
mysqli_stmt_bind_param($stmt_pesanan_aktif, "i", $id_pengguna);
mysqli_stmt_execute($stmt_pesanan_aktif);
$result_pesanan_aktif = mysqli_stmt_get_result($stmt_pesanan_aktif);
$pesanan_aktif = mysqli_fetch_assoc($result_pesanan_aktif);

// AMBIL DETAIL KERANJANG
$items_keranjang = [];
$total_keranjang = 0;
$transaksi = null; // Inisialisasi transaksi

if ($pesanan_aktif) {
    $id_pesanan = $pesanan_aktif['id_pesanan'];
    
    // AMBIL STATUS PEMBAYARAN
    $sql_transaksi = "SELECT * FROM transaksi WHERE id_pesanan = ? AND status IN ('berhasil', 'pending')";
    $stmt_transaksi = mysqli_prepare($conn, $sql_transaksi);
    mysqli_stmt_bind_param($stmt_transaksi, "i", $id_pesanan);
    mysqli_stmt_execute($stmt_transaksi);
    $result_transaksi = mysqli_stmt_get_result($stmt_transaksi);
    $transaksi = mysqli_fetch_assoc($result_transaksi);
    
    $sql_keranjang = "
        SELECT 
            dp.id_detail,
            dp.id_pesanan,
            dp.id_produk,
            dp.jumlah,
            dp.catatan,
            p.nama_produk,
            p.harga_satuan,
            p.kategori,
            m.nama_menu,
            (p.harga_satuan * dp.jumlah) as subtotal
        FROM detail_pesanan dp
        JOIN produk p ON dp.id_produk = p.id_produk
        LEFT JOIN menu m ON dp.id_menu = m.id_menu
        WHERE dp.id_pesanan = ?
        ORDER BY dp.id_pesanan DESC
    ";
    
    $stmt_keranjang = mysqli_prepare($conn, $sql_keranjang);
    mysqli_stmt_bind_param($stmt_keranjang, "i", $id_pesanan);
    mysqli_stmt_execute($stmt_keranjang);
    $result_keranjang = mysqli_stmt_get_result($stmt_keranjang);
    
    while ($item = mysqli_fetch_assoc($result_keranjang)) {
        $items_keranjang[] = $item;
        $total_keranjang += $item['subtotal'];
    }
}

// ================== PROSES UPDATE JUMLAH ==================
if (isset($_POST['update_jumlah'])) {
    $id_pesanan = intval($_POST['id_pesanan']);
    $id_produk = intval($_POST['id_produk']);
    $jumlah_baru = intval($_POST['jumlah']);
    
    if ($jumlah_baru <= 0) {
        $pesan_error = "Jumlah harus lebih dari 0!";
    } else {
        mysqli_begin_transaction($conn);
        
        try {
            // Update jumlah item
            $sql = "UPDATE detail_pesanan SET jumlah = ? WHERE id_pesanan = ? AND id_produk = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "iii", $jumlah_baru, $id_pesanan, $id_produk);
            mysqli_stmt_execute($stmt);
            
            // Update total harga pesanan
            if ($pesanan_aktif) {
                $sql_total = "
                    UPDATE pesanan
                    SET total_harga = (
                        SELECT COALESCE(SUM(p.harga_satuan * dp.jumlah), 0)
                        FROM detail_pesanan dp
                        JOIN produk p ON dp.id_produk = p.id_produk
                        WHERE dp.id_pesanan = ?
                    )
                    WHERE id_pesanan = ?
                ";
                
                $stmt_total = mysqli_prepare($conn, $sql_total);
                mysqli_stmt_bind_param($stmt_total, "ii", $pesanan_aktif['id_pesanan'], $pesanan_aktif['id_pesanan']);
                mysqli_stmt_execute($stmt_total);
            }
            
            mysqli_commit($conn);
            $pesan_sukses = "Jumlah berhasil diperbarui!";
            
            // Refresh halaman
            header("Location: keranjang.php");
            exit;
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $pesan_error = "Gagal mengupdate jumlah: " . $e->getMessage();
        }
    }
}

// ================== PROSES HAPUS ITEM ==================
if (isset($_POST['hapus_item'])) {
    $id_pesanan = intval($_POST['id_pesanan']);
    $id_produk = intval($_POST['id_produk']);
    
    mysqli_begin_transaction($conn);
    
    try {
        // Hapus item dari keranjang
        $sql = "DELETE FROM detail_pesanan WHERE id_pesanan = ? AND id_produk = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $id_pesanan, $id_produk);
        mysqli_stmt_execute($stmt);
        
        // Update total harga pesanan
        if ($pesanan_aktif) {
            $sql_total = "
                UPDATE pesanan
                SET total_harga = (
                    SELECT COALESCE(SUM(p.harga_satuan * dp.jumlah), 0)
                    FROM detail_pesanan dp
                    JOIN produk p ON dp.id_produk = p.id_produk
                    WHERE dp.id_pesanan = ?
                )
                WHERE id_pesanan = ?
            ";
            
            $stmt_total = mysqli_prepare($conn, $sql_total);
            mysqli_stmt_bind_param($stmt_total, "ii", $pesanan_aktif['id_pesanan'], $pesanan_aktif['id_pesanan']);
            mysqli_stmt_execute($stmt_total);
        }
        
        mysqli_commit($conn);
        $pesan_sukses = "Item berhasil dihapus dari keranjang!";
        
        // Refresh halaman
        header("Location: keranjang.php");
        exit;
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $pesan_error = "Gagal menghapus item: " . $e->getMessage();
    }
}

// ================== PROSES UPDATE CATATAN ==================
if (isset($_POST['update_catatan'])) {
    $id_pesanan = intval($_POST['id_pesanan']);
    $id_produk = intval($_POST['id_produk']);
    $catatan_baru = trim($_POST['catatan']);
    
    mysqli_begin_transaction($conn);
    
    try {
        // Update catatan item
        $sql = "UPDATE detail_pesanan SET catatan = ? WHERE id_pesanan = ? AND id_produk = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sii", $catatan_baru, $id_pesanan, $id_produk);
        mysqli_stmt_execute($stmt);
        
        mysqli_commit($conn);
        $pesan_sukses = "Catatan berhasil diperbarui!";
        
        // Refresh halaman
        header("Location: keranjang.php");
        exit;
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $pesan_error = "Gagal mengupdate catatan: " . $e->getMessage();
    }
}

// ================== PROSES PEMBAYARAN ==================
if (isset($_POST['proses_pembayaran'])) {
    $id_pesanan = intval($_POST['id_pesanan']);
    $metode = $_POST['metode_pembayaran'];
    $jumlah = ($metode == 'qris') ? $total_keranjang : floatval($_POST['jumlah_bayar']);
    
    // Validasi jumlah bayar minimal total
    if ($jumlah < $total_keranjang && $metode == 'tunai') {
        $pesan_error = "Jumlah pembayaran kurang dari total!";
    } else {
        // Cek apakah sudah ada transaksi berhasil
        $sql_cek = "SELECT * FROM transaksi WHERE id_pesanan = ? AND status = 'berhasil'";
        $stmt_cek = mysqli_prepare($conn, $sql_cek);
        mysqli_stmt_bind_param($stmt_cek, "i", $id_pesanan);
        mysqli_stmt_execute($stmt_cek);
        $result_cek = mysqli_stmt_get_result($stmt_cek);
        
        if (mysqli_num_rows($result_cek) > 0) {
            $pesan_error = "Pesanan ini sudah dibayar!";
        } else {
            mysqli_begin_transaction($conn);
            
            try {
                // Buat transaksi baru
                $sql_transaksi = "INSERT INTO transaksi (id_pesanan, metode, jumlah, status) VALUES (?, ?, ?, 'pending')";
                $stmt_transaksi = mysqli_prepare($conn, $sql_transaksi);
                mysqli_stmt_bind_param($stmt_transaksi, "isd", $id_pesanan, $metode, $jumlah);
                mysqli_stmt_execute($stmt_transaksi);
                $id_transaksi = mysqli_insert_id($conn);
                
                // Jika metode QRIS, simpan data QR (simulasi)
                if ($metode == 'qris') {
                    $qr_data = "TRX-" . str_pad($id_transaksi, 6, '0', STR_PAD_LEFT) . "-" . $id_pesanan;
                    // Dalam implementasi nyata, generate QR code dengan library
                }
                
                mysqli_commit($conn);
                $pesan_sukses = "Pembayaran berhasil diproses! Silakan lanjutkan pembayaran.";
                
                // Redirect untuk QRIS atau refresh
                if ($metode == 'qris') {
                    header("Location: keranjang.php?action=qris&id_transaksi=$id_transaksi&id_pesanan=$id_pesanan");
                } else {
                    header("Location: keranjang.php");
                }
                exit;
                
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $pesan_error = "Gagal memproses pembayaran: " . $e->getMessage();
            }
        }
    }
}

// ================== PROSES KONFIRMASI PESANAN ==================
if (isset($_POST['konfirmasi_pesanan'])) {
    if (!$pesanan_aktif) {
        $pesan_error = "Tidak ada pesanan untuk dikonfirmasi!";
    } elseif (empty($items_keranjang)) {
        $pesan_error = "Keranjang kosong! Tambahkan item terlebih dahulu.";
    } else {
        // CEK APAKAH SUDAH BAYAR
        if (!isset($transaksi) || $transaksi['status'] != 'berhasil') {
            $pesan_error = "Pesanan belum dibayar! Silakan lakukan pembayaran terlebih dahulu.";
        } else {
            mysqli_begin_transaction($conn);
            
            try {
                // Update status pesanan jadi 'menunggu' (bukan 'diproses' langsung)
                $sql = "UPDATE pesanan SET status = 'menunggu' WHERE id_pesanan = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "i", $pesanan_aktif['id_pesanan']);
                mysqli_stmt_execute($stmt);
                
                mysqli_commit($conn);
                $pesan_sukses = "Pesanan berhasil dikonfirmasi! Status sekarang: Menunggu Diproses";
                
                // Refresh
                header("Location: keranjang.php");
                exit;
                
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $pesan_error = "Gagal mengkonfirmasi pesanan: " . $e->getMessage();
            }
        }
    }
}

// ================== PROSES BATALKAN PESANAN ==================
if (isset($_POST['batalkan_pesanan'])) {
    $id_pesanan = intval($_POST['id_pesanan']);
    
    // Validasi apakah pesanan milik user ini
    $sql_cek = "SELECT id_pesanan FROM pesanan WHERE id_pesanan = ? AND id_pengguna = ?";
    $stmt_cek = mysqli_prepare($conn, $sql_cek);
    mysqli_stmt_bind_param($stmt_cek, "ii", $id_pesanan, $id_pengguna);
    mysqli_stmt_execute($stmt_cek);
    $result_cek = mysqli_stmt_get_result($stmt_cek);
    
    if (mysqli_num_rows($result_cek) == 0) {
        $pesan_error = "Pesanan tidak ditemukan atau tidak memiliki akses!";
    } else {
        mysqli_begin_transaction($conn);
        
        try {
            // Update status menjadi cancelled
            $sql = "UPDATE pesanan SET status = 'cancelled' WHERE id_pesanan = ? AND id_pengguna = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ii", $id_pesanan, $id_pengguna);
            mysqli_stmt_execute($stmt);
            
            if (mysqli_stmt_affected_rows($stmt) > 0) {
                mysqli_commit($conn);
                $pesan_sukses = "Pesanan berhasil dibatalkan!";
                
                // Refresh halaman
                header("Location: " . $_SERVER['PHP_SELF']);
                exit;
            } else {
                $pesan_error = "Gagal membatalkan pesanan!";
            }
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $pesan_error = "Gagal membatalkan pesanan: " . $e->getMessage();
        }
    }
}

// ================== HANDLE QRIS ACTION ==================
if (isset($_GET['action']) && $_GET['action'] == 'qris' && isset($_GET['id_transaksi'])) {
    $id_transaksi = intval($_GET['id_transaksi']);
    $id_pesanan = intval($_GET['id_pesanan']);
    
    if (isset($_POST['konfirmasi_qris'])) {
        mysqli_begin_transaction($conn);
        
        try {
            // Update status transaksi menjadi berhasil
            $sql = "UPDATE transaksi SET status = 'berhasil' WHERE id_transaksi = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $id_transaksi);
            mysqli_stmt_execute($stmt);
            
            mysqli_commit($conn);
            $pesan_sukses = "Pembayaran QRIS berhasil dikonfirmasi!";
            header("Location: keranjang.php");
            exit;
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $pesan_error = "Gagal mengkonfirmasi pembayaran QRIS: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>AkuNgemil - Keranjang Belanja</title>

    <link rel="stylesheet" type="text/css" href="../assets/css/bootstrap.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">


    <style>
        /* 1. TYPOGRAPHY & BASE */
        body {
            background-color: #f8f9fa; /* Light background */
            font-family: 'Poppins', sans-serif;
            color: #343a40;
        }

        /* 2. NAVBAR (Blur Effect - consistent with mainpage) */
        .navbar {
            background: rgba(255, 255, 255, 0.75) !important; 
            backdrop-filter: blur(10px); 
            -webkit-backdrop-filter: blur(10px); 
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            padding: 15px 0;
        }
        
        /* 3. HEADER SECTION */
        .welcome-section {
            background: linear-gradient(135deg, #0d6efd, #3498db); 
            color: white;
            padding: 60px 0; /* Memberi ruang lebih di atas dan bawah */
            margin-bottom: 40px; 
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .welcome-section h1 {
            font-weight: 800;
            font-size: 2.2rem;
        }

        /* 4. MAIN CONTAINER & SECTIONS */
        .container {
            max-width: 1200px; /* Lebar yang lebih lega */
        }
        .keranjang-section {
            margin-top: 20px;
        }
        
        /* 5. PESANAN AKTIF INFO (Pertegas Border) */
        .card {
            border-radius: 12px;
            border: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        .card:hover {
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        .card-header {
            border-top-left-radius: 12px;
            border-top-right-radius: 12px;
        }
        
        /* Status Info Card */
        .card-title {
            font-weight: 600;
        }

        /* 6. TABLE ITEMS (Detail dan Spacing) */
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #e0e0e0;
        }
        .table thead th {
            background-color: #f1f1f1;
            color: #343a40;
            font-weight: 600;
        }
        .table tbody td {
            vertical-align: middle;
            padding: 15px 10px; /* Spacing lebih baik */
        }
        .table tbody tr:last-child td {
            border-bottom: none;
        }
        
        /* Input Jumlah */
        .jumlah-input {
            width: 70px;
            text-align: center;
            border-radius: 6px !important;
            border: 1px solid #ccc;
        }
        .kategori-badge {
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: 500;
            margin-top: 5px;
        }
        .catatan-item {
            font-size: 0.85rem;
            color: #0d6efd;
            margin-top: 5px;
            font-style: italic;
        }

        /* 7. PAYMENT & SUMMARY */
        .summary-card {
            position: sticky;
            top: 100px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            border: 1px solid #0d6efd; /* Border biru untuk menonjolkan */
        }
        .summary-card h5 {
            font-weight: 700;
            color: #0d6efd;
        }
        .summary-card .card-header {
            background-color: #f0f8ff;
            border-bottom: 1px solid #0d6efd;
        }
        
        /* Payment Options */
        .payment-method-option {
            border: 1px solid #ced4da;
            border-radius: 8px;
            padding: 12px; /* Lebih lega */
            margin-bottom: 15px; 
            cursor: pointer;
            transition: all 0.2s;
        }
        .payment-method-option:hover {
            border-color: #0d6efd;
        }
        .payment-method-option.active {
            border-color: #0d6efd;
            background-color: #e7f1ff;
            box-shadow: 0 2px 5px rgba(13, 110, 253, 0.1);
        }
        
        /* 8. FOOTER (Consistent with mainpage) */
        .site-footer {
            background: linear-gradient(135deg, #0f172a, #1e293b);
            color: #e5e7eb;
            margin-top: 80px;
            width: 100%;
            padding-top: 40px; 
            border-top: 4px solid #0f4c75; 
        }

        .footer-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            padding: 0 0 40px 0; 
        }
        .footer-about h4, .footer-contact h4 {
            font-weight: 800;
            margin-bottom: 14px;
            color: #ffffff;
        }
        .footer-about p {
            line-height: 1.7;
            color: #cbd5e1;
        }
        .footer-contact ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .footer-contact li {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
            color: #cbd5e1;
        }
        .footer-contact i {
            font-size: 18px;
            color: #93c5fd; 
        }
        .footer-bottom {
            text-align: center;
            padding: 18px 0;
            border-top: 1px solid rgba(255,255,255,0.15);
            font-size: 14px;
            color: #94a3b8;
        }
        @media (max-width: 992px) {
            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }
            .footer-contact li {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light shadow-sm sticky-top">
      <div class="container">
        <div class="row w-100">
          <div class="col-md-3">
            <img
              src="../assets/images/akungemil-logo.png"
              alt="AkuNgemil Logo"
              class="img-fluid"
              style="max-height: 50px;"
            />
          </div>
          <div class="col-md-9">
            <button
              class="navbar-toggler"
              type="button"
              data-bs-toggle="collapse"
              data-bs-target="#navbarNav"
            >
              <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
              <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item">
                  <a class="nav-link" href="mainpage.php"><i class="bi bi-house-door"></i> Beranda</a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" href="pesanan.php"><i class="bi bi-receipt-cutoff"></i> Pesan Sekarang</a>
                </li>
                <li class="nav-item">
                  <a class="nav-link active" href="#">
                    <i class="bi bi-cart"></i> Keranjang
                    <?php if ($pesanan_aktif && count($items_keranjang) > 0): ?>
                    <span class="badge bg-danger rounded-pill">
                      <?= count($items_keranjang) ?>
                    </span>
                    <?php endif; ?>
                  </a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" href="riwayat.php"><i class="bi bi-clock-history"></i> Riwayat</a>
                </li>
              </ul>
              <button
                type="button"
                class="btn btn-danger ms-3"
                onclick="confirmLogout()"
              >
                Log Out
              </button>
            </div>
          </div>
        </div>
      </div>
    </nav>

    <section class="welcome-section">
      <div class="container">
        <h1>
          <i class="bi bi-cart3"></i> Keranjang Belanja
        </h1>
        <p class="lead">Kelola pesanan Anda di sini</p>
      </div>
    </section>

    <div class="container keranjang-section">
      <?php if (isset($pesan_sukses)): ?>
      <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
        <i class="bi bi-check-circle"></i> <?= $pesan_sukses ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
      <?php endif; ?>

      <?php if (isset($pesan_error)): ?>
      <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
        <i class="bi bi-exclamation-triangle"></i> <?= $pesan_error ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
      <?php endif; ?>

      <?php if (isset($_GET['action']) && $_GET['action'] == 'qris' && isset($_GET['id_transaksi'])): ?>
      <div class="row justify-content-center">
        <div class="col-md-8">
          <div class="card shadow-lg mb-5">
            <div class="card-header bg-success text-white">
              <h4 class="mb-0"><i class="bi bi-qr-code"></i> Pembayaran QRIS</h4>
            </div>
            <div class="card-body text-center">
              <div class="qris-container">
                <div class="qris-code">
                  , 6, '0', STR_PAD_LEFT) ?>]
                  <i class="bi bi-qr-code-scan display-1 text-success mb-3"></i>
                  <h5>SCAN QR CODE</h5>
                  <p class="text-muted">Gunakan aplikasi e-wallet untuk scan</p>
                  <div class="border p-2 mb-3">
                    <small>Kode Transaksi:</small>
                    <h6>TRX-<?= str_pad($_GET['id_transaksi'], 6, '0', STR_PAD_LEFT) ?></h6>
                  </div>
                </div>
                
                <div class="mb-4">
                  <h4 class="text-primary">Rp <?= number_format($total_keranjang, 0, ',', '.') ?></h4>
                  <p class="text-muted">Total yang harus dibayar</p>
                </div>
                
                <form method="POST" action="">
                  <input type="hidden" name="id_transaksi" value="<?= $_GET['id_transaksi'] ?>">
                  <div class="d-grid gap-2">
                    <button type="submit" name="konfirmasi_qris" class="btn btn-success btn-lg">
                      <i class="bi bi-check-circle"></i> Saya Sudah Bayar
                    </button>
                    <a href="keranjang.php" class="btn btn-outline-secondary">
                      <i class="bi bi-arrow-left"></i> Kembali ke Keranjang
                    </a>
                  </div>
                </form>
                
                <div class="mt-4">
                  <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i>
                    <small>Setelah melakukan pembayaran via QRIS, klik tombol "Saya Sudah Bayar"</small>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php else: ?>
      
      <div class="row">
        <div class="col-lg-8">
          <?php if ($pesanan_aktif): ?>
          <div class="card shadow-sm mb-4 border-primary border-3">
            <div class="card-body">
              <div class="row align-items-center">
                <div class="col-md-8">
                  <h5 class="card-title mb-1 text-primary">
                    <i class="bi bi-file-text"></i> Pesanan #<?= str_pad($pesanan_aktif['id_pesanan'], 6, '0', STR_PAD_LEFT) ?>
                  </h5>
                  <p class="text-muted mb-1 small">
                    <i class="bi bi-clock"></i> 
                    Dibuat: <?= date('d/m/Y H:i', strtotime($pesanan_aktif['waktu_pesan'])) ?>
                  </p>
                  <p class="mb-0">
                    <span class="badge bg-warning">Pending</span>
                    • <?= count($items_keranjang) ?> item
                    <?php if (isset($transaksi)): ?>
                    • <span class="badge payment-status-badge status-<?= $transaksi['status'] ?>">
                        Bayar: <?= ucfirst($transaksi['status']) ?>
                      </span>
                    <?php endif; ?>
                  </p>
                </div>
                <div class="col-md-4 text-end">
                  <h4 class="text-success fw-bold">
                    Rp <?= number_format($pesanan_aktif['total_harga'], 0, ',', '.') ?>
                  </h4>
                </div>
              </div>
            </div>
          </div>
          <?php endif; ?>

          <?php if ($pesanan_aktif && !empty($items_keranjang)): ?>
          <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
              <h5 class="mb-0 text-dark fw-bold">
                <i class="bi bi-basket"></i> Item dalam Keranjang
                <span class="badge bg-primary rounded-pill ms-2">
                  <?= count($items_keranjang) ?>
                </span>
              </h5>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                  <thead class="table-light">
                    <tr>
                      <th width="40%">Produk</th>
                      <th width="15%" class="text-end">Harga</th>
                      <th width="15%" class="text-center">Jumlah</th>
                      <th width="20%" class="text-end">Subtotal</th>
                      <th width="10%">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($items_keranjang as $item): 
                      $badge_color = $item['kategori'] == 'Makanan' ? 'bg-danger' : 'bg-success';
                    ?>
                    <tr>
                      <td>
                        <div class="d-flex flex-column">
                          <strong><?= htmlspecialchars($item['nama_produk']) ?></strong>
                          <span class="badge <?= $badge_color ?> kategori-badge align-self-start">
                            <?= htmlspecialchars($item['kategori']) ?>
                          </span>
                          <?php if (!empty($item['catatan'])): ?>
                          <div class="catatan-item">
                            <i class="bi bi-chat-left-text"></i> 
                            <?= htmlspecialchars($item['catatan']) ?>
                          </div>
                          <?php endif; ?>
                        </div>
                      </td>
                      <td class="text-end text-nowrap small">
                        Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?>
                      </td>
                      <td>
                        <form method="POST" action="" class="d-inline">
                          <input type="hidden" name="id_pesanan" value="<?= $item['id_pesanan'] ?>">
                          <input type="hidden" name="id_produk" value="<?= $item['id_produk'] ?>">
                          <div class="input-group input-group-sm justify-content-center">
                            <input 
                              type="number" 
                              name="jumlah" 
                              class="form-control jumlah-input" 
                              min="1" 
                              value="<?= $item['jumlah'] ?>"
                              onchange="this.form.submit()"
                            >
                          </div>
                          <button type="submit" name="update_jumlah" class="btn btn-outline-primary btn-sm visually-hidden">
                            <i class="bi bi-check"></i>
                          </button>
                        </form>
                      </td>
                      <td class="text-end">
                        <strong class="text-success">
                          Rp <?= number_format($item['subtotal'], 0, ',', '.') ?>
                        </strong>
                      </td>
                      <td class="text-center">
                        <div class="btn-group btn-group-sm" role="group">
                          <button 
                            type="button" 
                            class="btn btn-outline-info"
                            data-bs-toggle="modal" 
                            data-bs-target="#editCatatanModal"
                            data-id="<?= $item['id_pesanan'] ?>"
                            data-produk="<?= $item['id_produk'] ?>"
                            data-catatan="<?= htmlspecialchars($item['catatan']) ?>"
                            data-nama="<?= htmlspecialchars($item['nama_produk']) ?>"
                          >
                            <i class="bi bi-pencil"></i>
                          </button>
                          
                          <form method="POST" action="" class="d-inline">
                            <input type="hidden" name="id_pesanan" value="<?= $item['id_pesanan'] ?>">
                            <input type="hidden" name="id_produk" value="<?= $item['id_produk'] ?>">
                            <button 
                              type="submit" 
                              name="hapus_item" 
                              class="btn btn-outline-danger"
                              onclick="return confirm('Hapus item ini dari keranjang?')"
                            >
                              <i class="bi bi-trash"></i>
                            </button>
                          </form>
                        </div>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          
          <div class="text-center mb-5">
            <a href="pesanan.php" class="btn btn-outline-primary">
              <i class="bi bi-plus-circle"></i> Tambah Produk Lain
            </a>
          </div>
          
          <?php elseif ($pesanan_aktif && empty($items_keranjang)): ?>
          <div class="card shadow-sm">
            <div class="card-body text-center py-5 empty-cart">
              <i class="bi bi-cart-x display-4 text-muted mb-3"></i>
              <h4 class="card-title">Keranjang Anda kosong</h4>
              <p class="text-muted mb-4">
                Tambahkan produk ke keranjang untuk memulai pemesanan
              </p>
              <a href="pesanan.php" class="btn btn-primary btn-lg">
                <i class="bi bi-arrow-left"></i> Kembali ke Menu
              </a>
            </div>
          </div>
          <?php else: ?>
          <div class="card shadow-sm">
            <div class="card-body text-center py-5 empty-cart">
              <i class="bi bi-cart display-4 text-muted mb-3"></i>
              <h4 class="card-title">Tidak ada pesanan aktif</h4>
              <p class="text-muted mb-4">
                Anda belum memiliki pesanan yang sedang berjalan
              </p>
              <a href="pesanan.php" class="btn btn-primary btn-lg">
                <i class="bi bi-plus-circle"></i> Buat Pesanan Baru
              </a>
            </div>
          </div>
          <?php endif; ?>
        </div>
        
        <div class="col-lg-4">
          <?php if ($pesanan_aktif && !empty($items_keranjang)): ?>
          <div class="card shadow-lg summary-card">
            <div class="card-header bg-primary text-white">
              <h5 class="mb-0">
                <i class="bi bi-receipt"></i> Ringkasan Pesanan
              </h5>
            </div>
            <div class="card-body">
              <div class="d-flex justify-content-between mb-2">
                <span>Total Item:</span>
                <strong><?= count($items_keranjang) ?> item</strong>
              </div>
              <div class="d-flex justify-content-between mb-2">
                <span>Subtotal:</span>
                <strong>Rp <?= number_format($total_keranjang, 0, ',', '.') ?></strong>
              </div>
              
              <hr>
              
              <div class="d-flex justify-content-between mb-3">
                <h5>Total Bayar:</h5>
                <h4 class="text-success fw-bold">
                  Rp <?= number_format($total_keranjang, 0, ',', '.') ?>
                </h4>
              </div>
              
              <div class="card mt-4 border-primary">
                <div class="card-header bg-primary text-white">
                  <h6 class="mb-0"><i class="bi bi-credit-card"></i> Pembayaran</h6>
                </div>
                <div class="card-body">
                  <?php if (isset($transaksi) && $transaksi['status'] == 'berhasil'): ?>
                  <div class="alert alert-success">
                    <h6><i class="bi bi-check-circle"></i> SUDAH DIBAYAR</h6>
                    <p class="mb-1">Metode: <strong><?= ucfirst($transaksi['metode']) ?></strong></p>
                    <p class="mb-1">Jumlah: <strong>Rp <?= number_format($transaksi['jumlah'], 0, ',', '.') ?></strong></p>
                    <p class="mb-0">Waktu: <?= date('d/m/Y H:i', strtotime($transaksi['waktu_transaksi'])) ?></p>
                  </div>
                  <?php else: ?>
                  <form method="POST" action="" id="formPembayaran">
                    <input type="hidden" name="id_pesanan" value="<?= $pesanan_aktif['id_pesanan'] ?>">
                    
                    <div class="mb-3">
                      <label class="form-label small fw-bold">Metode Pembayaran *</label>
                      <div class="payment-method-option mb-2 <?= !isset($transaksi) || $transaksi['metode'] == 'tunai' ? 'active' : '' ?>" 
                           onclick="selectPaymentMethod('tunai')">
                        <div class="form-check">
                          <input class="form-check-input" type="radio" name="metode_pembayaran" 
                                 id="tunai" value="tunai" <?= !isset($transaksi) || $transaksi['metode'] == 'tunai' ? 'checked' : '' ?>>
                          <label class="form-check-label" for="tunai">
                            <i class="bi bi-cash text-success"></i> Tunai
                          </label>
                        </div>
                      </div>
                      
                      <div class="payment-method-option <?= isset($transaksi) && $transaksi['metode'] == 'qris' ? 'active' : '' ?>" onclick="selectPaymentMethod('qris')">
                        <div class="form-check">
                          <input class="form-check-input" type="radio" name="metode_pembayaran" 
                                 id="qris" value="qris" <?= isset($transaksi) && $transaksi['metode'] == 'qris' ? 'checked' : '' ?>>
                          <label class="form-check-label" for="qris">
                            <i class="bi bi-qr-code text-primary"></i> QRIS
                          </label>
                        </div>
                      </div>
                    </div>
                    
                    <div id="tunaiFields" class="<?= isset($transaksi) && $transaksi['metode'] == 'qris' ? 'd-none' : '' ?>">
                      <div class="mb-3">
                        <label class="form-label small fw-bold">Jumlah Uang Diberikan *</label>
                        <div class="input-group">
                          <span class="input-group-text">Rp</span>
                          <input type="number" class="form-control" name="jumlah_bayar" 
                                 id="jumlahBayar" min="<?= $total_keranjang ?>" 
                                 value="<?= $total_keranjang ?>" required>
                        </div>
                        <small class="text-muted">Minimal: Rp <?= number_format($total_keranjang, 0, ',', '.') ?></small>
                      </div>
                      
                      <div class="mb-3" id="kembalianInfo" style="display: none;">
                        <div class="alert alert-info py-2">
                          <strong>Kembalian:</strong> 
                          <span id="kembalianAmount" class="fw-bold">Rp 0</span>
                        </div>
                      </div>
                    </div>
                    
                    <div id="qrisFields" class="d-none">
                      <div class="alert alert-info py-2">
                        <i class="bi bi-info-circle"></i>
                        Anda akan diarahkan ke halaman QRIS untuk melakukan pembayaran
                      </div>
                    </div>
                    
                    <div class="d-grid">
                      <button type="submit" name="proses_pembayaran" class="btn btn-success">
                        <i class="bi bi-credit-card"></i> Proses Pembayaran
                      </button>
                    </div>
                  </form>
                  <?php endif; ?>
                </div>
              </div>
              
              <?php if (isset($transaksi) && $transaksi['status'] == 'berhasil'): ?>
              <div class="mt-3">
                <form method="POST" action="">
                  <button 
                    type="submit" 
                    name="konfirmasi_pesanan" 
                    class="btn btn-success w-100"
                    onclick="return confirm('Konfirmasi pesanan ini? Pesanan akan diproses oleh restoran.')"
                  >
                    <i class="bi bi-check-circle"></i> Konfirmasi & Kirim Pesanan
                  </button>
                </form>
              </div>
              <?php endif; ?>
              
              <div class="mt-2">
                <form method="POST" action="">
                  <input type="hidden" name="id_pesanan" value="<?= $pesanan_aktif['id_pesanan'] ?>">
                  <button 
                    type="submit" 
                    name="batalkan_pesanan" 
                    class="btn btn-outline-danger w-100"
                    onclick="return confirm('Batalkan seluruh pesanan? Semua item dalam keranjang akan dihapus.')"
                  >
                    <i class="bi bi-x-circle"></i> Batalkan Pesanan
                  </button>
                </form>
              </div>
              
              <div class="mt-3">
                <small class="text-muted">
                  <i class="bi bi-info-circle"></i> 
                  <?php if (isset($transaksi) && $transaksi['status'] == 'berhasil'): ?>
                  Pembayaran sudah diverifikasi. Klik "Konfirmasi & Kirim Pesanan" untuk mengirim ke restoran.
                  <?php else: ?>
                  Lakukan pembayaran terlebih dahulu sebelum mengkonfirmasi pesanan.
                  <?php endif; ?>
                </small>
              </div>
            </div>
          </div>
          <?php elseif ($pesanan_aktif): ?>
          <div class="card shadow-sm">
            <div class="card-body text-center">
              <i class="bi bi-cart-x text-muted display-6 mb-3"></i>
              <p class="text-muted">Keranjang Anda masih kosong</p>
              <a href="pesanan.php" class="btn btn-primary w-100">
                <i class="bi bi-arrow-left"></i> Pilih Produk
              </a>
            </div>
          </div>
          <?php else: ?>
          <div class="card shadow-sm">
            <div class="card-body text-center">
              <i class="bi bi-bag-plus text-muted display-6 mb-3"></i>
              <p class="text-muted">Belum ada pesanan aktif</p>
              <a href="pesanan.php" class="btn btn-primary w-100">
                <i class="bi bi-plus-circle"></i> Buat Pesanan Baru
              </a>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <div class="modal fade" id="editCatatanModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Edit Catatan</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <form method="POST" action="">
            <div class="modal-body">
              <input type="hidden" name="id_pesanan" id="editIdPesanan">
              <input type="hidden" name="id_produk" id="editIdProduk">
              
              <div class="mb-3">
                <label class="form-label">Produk</label>
                <input type="text" class="form-control" id="editNamaProduk" readonly>
              </div>
              
              <div class="mb-3">
                <label for="editCatatan" class="form-label">Catatan</label>
                <textarea 
                  class="form-control" 
                  id="editCatatan" 
                  name="catatan" 
                  rows="3" 
                  placeholder="Contoh: Tidak pakai pedas, tambah keju, dll."
                ></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" name="update_catatan" class="btn btn-primary">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <footer class="site-footer">
      <div class="container footer-content">

        <div class="footer-about">
          <h4>AkuNgemil</h4>
          <p>
            Platform pemesanan makanan dari kantin terdekat.
            Pesan makanan favoritmu dengan cepat, praktis,
            dan harga terjangkau.
          </p>
        </div>

        <div class="footer-contact">
          <h4>Kontak Kami</h4>
          <ul>
            <li><i class="bi bi-geo-alt"></i> Jl. Makan Enak No. 123, Jakarta</li>
            <li><i class="bi bi-telephone"></i> (021) 1234-5678</li>
            <li><i class="bi bi-envelope"></i> info@akungemil.com</li>
          </ul>
        </div>

      </div>

      <div class="footer-bottom">
        © 2023 AkuNgemil. Hak Cipta Dilindungi.
      </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

    <script>
      document.addEventListener("DOMContentLoaded", function () {
        // Logout confirmation
        window.confirmLogout = function () {
          if (confirm("Apakah Anda yakin ingin logout?")) {
            window.location.href = "../func_auth/logout.php";
          }
        };
        
        // Modal Edit Catatan
        const editCatatanModal = document.getElementById('editCatatanModal');
        if (editCatatanModal) {
          editCatatanModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const idPesanan = button.getAttribute('data-id');
            const idProduk = button.getAttribute('data-produk');
            const catatan = button.getAttribute('data-catatan');
            const namaProduk = button.getAttribute('data-nama');
            
            document.getElementById('editIdPesanan').value = idPesanan;
            document.getElementById('editIdProduk').value = idProduk;
            document.getElementById('editNamaProduk').value = namaProduk;
            document.getElementById('editCatatan').value = catatan;
          });
        }
        
        // Auto-submit untuk update jumlah
        const jumlahInputs = document.querySelectorAll('.jumlah-input');
        jumlahInputs.forEach(input => {
          input.addEventListener('change', function() {
            this.closest('form').submit();
          });
        });
        
        // Hitung kembalian
        const jumlahBayarInput = document.getElementById('jumlahBayar');
        if (jumlahBayarInput) {
          const totalBayar = <?= $total_keranjang ?>;
          
          jumlahBayarInput.addEventListener('input', function() {
            const jumlahBayar = parseFloat(this.value) || 0;
            const kembalianInfo = document.getElementById('kembalianInfo');
            const kembalianAmount = document.getElementById('kembalianAmount');
            
            if (jumlahBayar > totalBayar) {
              const kembalian = jumlahBayar - totalBayar;
              kembalianAmount.textContent = 'Rp ' + kembalian.toLocaleString('id-ID');
              kembalianInfo.style.display = 'block';
            } else {
              kembalianInfo.style.display = 'none';
            }
          });
        }
        
        // Fungsi pilih metode pembayaran
        function selectPaymentMethod(method) {
          const tunaiOption = document.querySelector('.payment-method-option:first-child');
          const qrisOption = document.querySelector('.payment-method-option:last-child');
          const tunaiFields = document.getElementById('tunaiFields');
          const qrisFields = document.getElementById('qrisFields');
          
          // Reset semua
          tunaiOption.classList.remove('active');
          qrisOption.classList.remove('active');
          tunaiFields.classList.add('d-none');
          qrisFields.classList.add('d-none');
          
          // Aktifkan yang dipilih
          if (method === 'tunai') {
            tunaiOption.classList.add('active');
            tunaiFields.classList.remove('d-none');
            document.getElementById('tunai').checked = true;
          } else {
            qrisOption.classList.add('active');
            qrisFields.classList.remove('d-none');
            document.getElementById('qris').checked = true;
          }
        }
        
        // Atur radio button awal dan field yang terlihat
        const initialMethod = document.querySelector('input[name="metode_pembayaran"]:checked');
        if (initialMethod) {
            selectPaymentMethod(initialMethod.value);
        } else {
            // Default ke tunai jika tidak ada yang dipilih (atau tidak ada transaksi)
             selectPaymentMethod('tunai');
        }

        // Validasi form pembayaran
        const formPembayaran = document.getElementById('formPembayaran');
        if (formPembayaran) {
          formPembayaran.addEventListener('submit', function(e) {
            const metode = document.querySelector('input[name="metode_pembayaran"]:checked');
            const jumlahBayar = document.getElementById('jumlahBayar');
            
            if (!metode) {
              e.preventDefault();
              alert('Pilih metode pembayaran terlebih dahulu!');
              return false;
            }
            
            if (metode.value === 'tunai') {
              const totalBayar = <?= $total_keranjang ?>;
              const jumlah = parseFloat(jumlahBayar.value) || 0;
              
              if (jumlah < totalBayar) {
                e.preventDefault();
                alert('Jumlah pembayaran kurang dari total!');
                jumlahBayar.focus();
                return false;
              }
            }
            
            if (!confirm('Proses pembayaran ini?')) {
              e.preventDefault();
              return false;
            }
            
            return true;
          });
        }
      });
    </script>
  </body>
</html>