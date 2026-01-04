<?php
session_start();

if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../func_auth/login.php");
    exit;
}

require_once '../koneksi.php';

// DAFTAR PRODUK BEST SELLER (DISINI DITAMBAHKAN)
$best_sellers = [
    "Soto Ayam",
    "Mie Goreng Jawa",
    "Ketoprak",
];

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

// AMBIL PESANAN AKTIF (PENDING/PROCESSING)
$sql_pesanan_aktif = "
    SELECT 
        p.id_pesanan,
        p.status,
        p.total_harga,
        p.waktu_pesan,
        COUNT(dp.id_produk) as jumlah_item
    FROM pesanan p
    LEFT JOIN detail_pesanan dp ON p.id_pesanan = dp.id_pesanan
    WHERE p.id_pengguna = ? 
    AND p.status IN ('pending', 'processing')
    GROUP BY p.id_pesanan, p.status, p.total_harga, p.waktu_pesan
    ORDER BY p.waktu_pesan DESC
    LIMIT 1
";

$stmt_pesanan_aktif = mysqli_prepare($conn, $sql_pesanan_aktif);
mysqli_stmt_bind_param($stmt_pesanan_aktif, "i", $id_pengguna);
mysqli_stmt_execute($stmt_pesanan_aktif);
$result_pesanan_aktif = mysqli_stmt_get_result($stmt_pesanan_aktif);
$pesanan_aktif = mysqli_fetch_assoc($result_pesanan_aktif);

// Ambil produk yang belum ada di keranjang pesanan aktif
if ($pesanan_aktif) {
    $id_pesanan_aktif = $pesanan_aktif['id_pesanan'];
    
    $sql_produk = "
        SELECT DISTINCT 
            p.id_produk,
            p.nama_produk,
            p.desc_produk,
            p.kategori,
            p.harga_satuan,
            p.produk_dibuat,
            p.file_gambar, -- TAMBAHKAN FIELD INI
            COALESCE(
                (SELECT dm.id_menu 
                 FROM detail_menu dm 
                 WHERE dm.id_produk = p.id_produk 
                 LIMIT 1), 
                0
            ) as id_menu
        FROM produk p
        WHERE p.id_produk NOT IN (
            SELECT dp.id_produk 
            FROM detail_pesanan dp 
            WHERE dp.id_pesanan = ?
        )
        ORDER BY p.kategori DESC, p.nama_produk ASC
    ";
    
    $stmt_produk = mysqli_prepare($conn, $sql_produk);
    mysqli_stmt_bind_param($stmt_produk, "i", $id_pesanan_aktif);
    mysqli_stmt_execute($stmt_produk);
    $result_produk = mysqli_stmt_get_result($stmt_produk);
} else {
    // Jika tidak ada pesanan aktif, tampilkan semua produk
    $sql_produk = "
        SELECT DISTINCT 
            p.id_produk,
            p.nama_produk,
            p.desc_produk,
            p.kategori,
            p.harga_satuan,
            p.produk_dibuat,
            p.file_gambar, -- TAMBAHKAN FIELD INI
            COALESCE(
                (SELECT dm.id_menu 
                 FROM detail_menu dm 
                 WHERE dm.id_produk = p.id_produk 
                 LIMIT 1), 
                0
            ) as id_menu
        FROM produk p
        ORDER BY p.kategori DESC, p.nama_produk ASC
    ";
    $result_produk = mysqli_query($conn, $sql_produk);
}

// ================== PROSES TAMBAH KE PESANAN ==================
if (isset($_POST['pesan'])) {
    // Pastikan id_menu ada sebelum diproses
    $id_menu = isset($_POST['id_menu']) ? intval($_POST['id_menu']) : 0;
    $id_produk = intval($_POST['id_produk']);
    $jumlah = intval($_POST['jumlah']);
    $catatan = $_POST['catatan'] ?? "";

    // Validasi - jika id_menu = 0, cari dari database
    if ($id_menu <= 0) {
        // Cari id_menu dari detail_menu
        $sql_cari_menu = "SELECT id_menu FROM detail_menu WHERE id_produk = ? LIMIT 1";
        $stmt_cari = mysqli_prepare($conn, $sql_cari_menu);
        mysqli_stmt_bind_param($stmt_cari, "i", $id_produk);
        mysqli_stmt_execute($stmt_cari);
        $result_cari = mysqli_stmt_get_result($stmt_cari);
        
        if ($row_menu = mysqli_fetch_assoc($result_cari)) {
            $id_menu = $row_menu['id_menu'];
        } else {
            // Jika tidak ditemukan, gunakan nilai default atau tampilkan error
            $pesan_error = "Produk ini belum terdaftar dalam menu!";
        }
    }

    if ($id_produk <= 0 || $jumlah <= 0) {
        $pesan_error = "Data pesanan tidak lengkap!";
    } else if (!isset($pesan_error)) {
        // Cek dan buat Pesanan Pending jika belum ada
        mysqli_begin_transaction($conn);

        try {
            // 1. Cari pesanan pending
            $sql = "SELECT id_pesanan FROM pesanan WHERE id_pengguna=? AND status='pending' LIMIT 1";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $id_pengguna);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($row = mysqli_fetch_assoc($result)) {
                $id_pesanan = $row['id_pesanan'];
            } else {
                // Buat pesanan baru secara OTOMATIS
                $sql = "INSERT INTO pesanan (id_pengguna, status, total_harga) VALUES (?, 'pending', 0)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "i", $id_pengguna);
                mysqli_stmt_execute($stmt);
                $id_pesanan = mysqli_insert_id($conn);
            }

            // 2. Insert detail pesanan
            $sql = "
                INSERT INTO detail_pesanan (id_pesanan, id_menu, id_produk, jumlah, catatan)
                VALUES (?, ?, ?, ?, ?)
            ";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "iiiis", $id_pesanan, $id_menu, $id_produk, $jumlah, $catatan);
            mysqli_stmt_execute($stmt);

            // 3. Update total harga
            $sql = "
                UPDATE pesanan
                SET total_harga = (
                    SELECT COALESCE(SUM(p.harga_satuan * dp.jumlah), 0)
                    FROM detail_pesanan dp
                    JOIN produk p ON dp.id_produk = p.id_produk
                    WHERE dp.id_pesanan = ?
                )
                WHERE id_pesanan = ?
            ";

            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ii", $id_pesanan, $id_pesanan);
            mysqli_stmt_execute($stmt);

            mysqli_commit($conn);
            $pesan_sukses = "Produk berhasil ditambahkan ke keranjang!";

            // Refresh halaman untuk update data pesanan aktif
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $pesan_error = "Gagal menambah pesanan: " . $e->getMessage();
        }
    }
}

// LOGIKA BUKA PESANAN BARU DIHAPUS

// ================== PROSES LUNASI/SELESAIKAN PESANAN ==================
if (isset($_POST['selesaikan_pesanan'])) {
    $id_pesanan = intval($_POST['id_pesanan']);
    $status_baru = $_POST['status_baru'];
    
    // Validasi status
    $allowed_status = ['diproses', 'selesai']; // Hanya boleh mengubah ke diproses atau selesai
    if (!in_array($status_baru, $allowed_status)) {
        $pesan_error = "Status tidak valid!";
    } else {
        mysqli_begin_transaction($conn);
        
        try {
            // Update status pesanan
            $sql = "UPDATE pesanan SET status = ? WHERE id_pesanan = ? AND id_pengguna = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sii", $status_baru, $id_pesanan, $id_pengguna);
            mysqli_stmt_execute($stmt);
            
            if (mysqli_stmt_affected_rows($stmt) > 0) {
                mysqli_commit($conn);
                $pesan_sukses = "Status pesanan berhasil diubah menjadi " . $status_baru . "!";
                
                // Refresh halaman
                header("Location: " . $_SERVER['PHP_SELF']);
                exit;
            } else {
                $pesan_error = "Gagal mengubah status pesanan!";
            }
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $pesan_error = "Gagal mengubah status: " . $e->getMessage();
        }
    }
}

// ================== PROSES BATALKAN PESANAN ==================
if (isset($_POST['batalkan_pesanan'])) {
    $id_pesanan = intval($_POST['id_pesanan']);
    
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

// // Pisahkan Produk menjadi Makanan dan Minuman
// $makanan = [];
// $minuman = [];

// Fungsi untuk mendapatkan gambar produk
function getGambarProduk($file_gambar, $nama_produk) {
    if (!empty($file_gambar)) {
        $imagePath = '../assets/images/produk/' . $file_gambar;
        if (file_exists($imagePath)) {
            return $imagePath;
        }
    }
    // Fallback ke placeholder
    return "https://via.placeholder.com/400x300?text=" . urlencode($nama_produk);
}

if ($result_produk && mysqli_num_rows($result_produk) > 0) {
    mysqli_data_seek($result_produk, 0); // Pastikan pointer di awal
    while ($p = mysqli_fetch_assoc($result_produk)) {
        // Tambahkan URL gambar ke array produk
        $p['gambar_url'] = getGambarProduk($p['file_gambar'], $p['nama_produk']);
        
        if (strtolower($p['kategori']) === 'makanan') {
            $makanan[] = $p;
        } else if (strtolower($p['kategori']) === 'minuman') {
            $minuman[] = $p;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>AkuNgemil - Halaman Pesan Order</title>

    <link rel="stylesheet" type="text/css" href="../assets/css/bootstrap.css" />
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css"
    />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* 1. TIPOGRAFI & WARNA DASAR */
        body {
            background-color: #f4f7f9;
            font-family: 'Poppins', sans-serif;
            color: #333;
        }
        
        /* [PERBAIKAN] PEMBATAS JUDUL SECTION - Full Width Elegance */
        .section-title {
            font-weight: 700;
            font-size: 1.8rem;
            color: #0f4c75; 
            border-bottom: none;
            padding-bottom: 8px;
            margin-bottom: 25px !important;
            position: relative;
        }

        /* Pembatas Elegan (Garis Panjang) */
        .section-title::after {
            content: '';
            display: block;
            width: 100%; 
            height: 2px;
            background: #dcdcdc; /* Garis abu-abu lembut full width */
            position: absolute;
            bottom: 0;
            left: 0;
            z-index: 1;
        }
        
        /* Penanda Fokus pada Judul */
        .section-title span.title-text {
            display: inline-block;
            padding-right: 15px; /* Memberi ruang agar garis tidak menempel pada teks */
            background-color: #f4f7f9; /* Menyamarkan garis di belakang teks */
            position: relative;
            z-index: 2;
        }

        /* 2. NAVBAR (Disesuaikan agar konsisten dengan mainpage) */
        .navbar {
            background: rgba(255, 255, 255, 0.75) !important; /* Semi-transparan */
            backdrop-filter: blur(10px); /* Efek blur yang sama */
            -webkit-backdrop-filter: blur(10px); 
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08); /* Shadow lebih halus */
            border-bottom: 1px solid rgba(0, 0, 0, 0.05); /* Garis pemisah halus */
        }
        
        .navbar .nav-link {
            font-weight: 500;
            color: #444 !important;
            transition: color 0.3s;
        }

        .navbar .nav-link.active {
            color: #0d6efd !important;
            border-bottom: 2px solid #0d6efd;
        }

        /* 4. PESANAN AKTIF (Highlight Card) */
        .pesanan-aktif-card {
            background: #ffffff;
            border-radius: 15px;
            border-left: 8px solid #0d6efd; 
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease;
        }
        .pesanan-aktif-card:hover {
            transform: translateY(-4px);
        }
        .pesanan-aktif-card .card-title {
            font-weight: 600;
            color: #0f4c75;
        }
        .pesanan-aktif-card h4.text-primary {
            font-weight: 700;
            font-size: 1.75rem;
        }
        
        /* 5. GRID PRODUK (Card Modern) */
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            overflow: hidden; 
            position: relative; /* Untuk badge best seller */
        }
        .card:hover {
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }
        
        /* Style untuk gambar produk */
        .product-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 12px 12px 0 0;
            transition: transform 0.3s ease;
        }
        .product-image:hover {
            transform: scale(1.03);
        }

        /* [NEW CSS] BEST SELLER BADGE STYLE */
        .best-seller-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: linear-gradient(45deg, #ff4e50, #f9d423); /* Merah-Kuning */
            color: white;
            font-weight: 700;
            font-size: 10px;
            padding: 5px 12px;
            border-radius: 20px;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 8px rgba(255, 78, 80, 0.4);
            z-index: 10;
        }
        
        /* Category Header (Full Width Label) */
        .category-header {
            padding: 8px 15px;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
            text-align: center;
        }

        .category-makanan {
            background: #dc3545; 
        }
        .category-minuman {
            background: #28a745; 
        }
        
        /* Teks Card */
        .card-body .product-name {
            font-weight: 700;
            font-size: 1.1rem; 
            color: #212529; 
            min-height: 50px; 
            line-height: 1.3;
            margin-bottom: 8px;
        }
        .card-body .product-desc {
            font-size: 0.9rem;
            color: #6c757d;
            flex-grow: 1;
            min-height: 40px;
        }
        .card-body .product-price {
            font-weight: 800;
            font-size: 1.25rem;
            color: #0f4c75; 
            margin-top: 10px;
            margin-bottom: 15px;
        }

        /* 6. STATUS */
        .status-pending { background-color: #ffc107; color: #333; font-weight: 600; }
        .status-processing { background-color: #17a2b8; color: white; font-weight: 600; }
        
        /* 8. MODAL */
        .modal-content {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }
        .modal-title {
            font-weight: 700;
            color: #0f4c75;
        }
        
        /* 9. Tombol */
        .btn-primary, .btn-warning, .btn-success {
            border-radius: 8px;
            font-weight: 600;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .btn-primary:hover, .btn-warning:hover, .btn-success:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        .btn-outline-danger {
            border-radius: 8px;
            font-weight: 500;
        }

        /* 10. TAB / FILTER STYLE */
        .nav-pills .nav-link {
            border-radius: 8px;
            font-weight: 600;
            color: #555;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }

        .nav-pills .nav-link.active {
            background: #0d6efd;
            color: white !important;
            box-shadow: 0 4px 10px rgba(13, 110, 253, 0.3);
        }
        
        /* [PERBAIKAN] PEMBATAS SUB-JUDUL (MAKANAN/MINUMAN) */
        .sub-section-title {
            font-weight: 700;
            font-size: 1.4rem;
            color: #555;
            padding-bottom: 5px;
            margin-bottom: 15px !important;
            position: relative;
        }

        .sub-section-title::after {
            content: '';
            display: block;
            width: 100%; 
            height: 1px; /* Garis tipis */
            background: #dcdcdc; 
            position: absolute;
            bottom: 0;
            left: 0;
        }
        
        /* [FOOTER STYLE DARI MAINPAGE - FINAL] */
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

        .footer-about h4,
        .footer-contact h4 {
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

        @media (max-width: 768px) {
          .footer-content {
            grid-template-columns: 1fr;
            text-align: center;
          }

          .footer-contact li {
            justify-content: center;
          }
          
          .product-image {
            height: 150px;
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
                  <a class="nav-link active" href="#"><i class="bi bi-receipt-cutoff"></i> Pesan Sekarang</a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" href="keranjang.php">
                    <i class="bi bi-cart"></i> Keranjang
                    <?php if ($pesanan_aktif && $pesanan_aktif['jumlah_item'] > 0): ?>
                    <span class="badge bg-danger rounded-pill">
                      <?= $pesanan_aktif['jumlah_item'] ?>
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

    <div class="container mt-5">
      <?php if (isset($pesan_sukses)): ?>
      <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
        <i class="bi bi-check-circle"></i> <?= $pesan_sukses ?>
        <button
          type="button"
          class="btn-close"
          data-bs-dismiss="alert"
        ></button>
      </div>
      <?php endif; ?>

      <?php if (isset($pesan_error)): ?>
      <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
        <i class="bi bi-exclamation-triangle"></i> <?= $pesan_error ?>
        <button
          type="button"
          class="btn-close"
          data-bs-dismiss="alert"
        ></button>
      </div>
      <?php endif; ?>

      <section id="pesanan-aktif" class="mb-5">
        <h2 class="section-title mb-4"><span class="title-text">Pesanan Aktif</span></h2>
        
        <?php if ($pesanan_aktif): 
            $status_class = 'status-' . $pesanan_aktif['status'];
            $status_text = ucfirst($pesanan_aktif['status']);
        ?>
        <div class="card shadow-sm pesanan-aktif-card mb-4">
          <div class="card-body">
            <div class="row align-items-center">
              <div class="col-md-6">
                <h5 class="card-title">
                  Pesanan #<?= str_pad($pesanan_aktif['id_pesanan'], 6, '0', STR_PAD_LEFT) ?>
                </h5>
                <p class="text-muted mb-1">
                  <i class="bi bi-clock"></i> 
                  <?= date('d/m/Y H:i', strtotime($pesanan_aktif['waktu_pesan'])) ?>
                </p>
                <p class="mb-1">
                  <span class="badge <?= $status_class ?>">
                    <?= $status_text ?>
                  </span>
                  • <?= $pesanan_aktif['jumlah_item'] ?> item
                </p>
                <h4 class="text-primary mt-2">
                  Rp <?= number_format($pesanan_aktif['total_harga'], 0, ',', '.') ?>
                </h4>
              </div>
              <div class="col-md-6 text-md-end">
                <div class="action-buttons d-grid gap-2 d-md-block">
                  <?php if ($pesanan_aktif['status'] == 'pending'): ?>
                  <form method="POST" action="" class="d-inline">
                    <input type="hidden" name="id_pesanan" value="<?= $pesanan_aktif['id_pesanan'] ?>">
                    <input type="hidden" name="status_baru" value="diproses">
                    <!-- <button type="submit" name="selesaikan_pesanan" class="btn btn-warning">
                      <i class="bi bi-arrow-right-circle"></i> Proses Pesanan
                    </button> -->
                  </form>
                  
                  <form method="POST" action="" class="d-inline">
                    <input type="hidden" name="id_pesanan" value="<?= $pesanan_aktif['id_pesanan'] ?>">
                    <button type="submit" name="batalkan_pesanan" class="btn btn-outline-danger">
                      <i class="bi bi-x-circle"></i> Batalkan
                    </button>
                  </form>
                  
                  <a href="keranjang.php" class="btn btn-primary">
                    <i class="bi bi-cart-check"></i> Lihat Keranjang
                  </a>
                  
                  <?php elseif ($pesanan_aktif['status'] == 'diproses'): ?>
                  <form method="POST" action="" class="d-inline">
                    <input type="hidden" name="id_pesanan" value="<?= $pesanan_aktif['id_pesanan'] ?>">
                    <input type="hidden" name="status_baru" value="selesai">
                    <button type="submit" name="selesaikan_pesanan" class="btn btn-success">
                      <i class="bi bi-check-circle"></i> Tandai Selesai
                    </button>
                  </form>
                  
                  <a href="keranjang.php" class="btn btn-outline-primary">
                    <i class="bi bi-eye"></i> Lihat Detail
                  </a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
        <?php else: ?>
        <div class="card shadow-sm">
          <div class="card-body text-center py-5">
            <i class="bi bi-cart-x display-4 text-muted mb-3"></i>
            <h5 class="card-title">Tidak ada pesanan aktif</h5>
            <p class="text-muted">Langsung pesan makanan favoritmu di bawah ini!</p>
            
            </div>
        </div>
        <?php endif; ?>
      </section>

      <section id="pesan" class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <div>
            <h2 class="section-title mb-0"><span class="title-text">Menu Tersedia</span></h2>
            <p class="text-muted mb-0">
              Pilih produk yang ingin Anda pesan:
            </p>
          </div>
          
          <?php if ($pesanan_aktif && $pesanan_aktif['status'] == 'pending'): ?>
          <span class="badge bg-success">
            <i class="bi bi-cart-check"></i> Pesanan Aktif: #<?= str_pad($pesanan_aktif['id_pesanan'], 6, '0', STR_PAD_LEFT) ?>
          </span>
          <?php endif; ?>
        </div>
        
        <ul class="nav nav-pills mb-4" id="pills-tab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="pills-makanan-tab" data-bs-toggle="pill" data-bs-target="#pills-makanan" type="button" role="tab">
                    <i class="bi bi-egg-fried"></i> Makanan (<?= count($makanan) ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pills-minuman-tab" data-bs-toggle="pill" data-bs-target="#pills-minuman" type="button" role="tab">
                    <i class="bi bi-cup-straw"></i> Minuman (<?= count($minuman) ?>)
                </button>
            </li>
        </ul>

        <div class="tab-content" id="pills-tabContent">
            
            <div class="tab-pane fade show active" id="pills-makanan" role="tabpanel">
                <?php if (!empty($makanan)): ?>
                <h3 class="mt-2 mb-4 sub-section-title">Menu Makanan</h3>
                <div class="row g-4 mb-5">
                  <?php foreach ($makanan as $p): ?>
                  <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm h-100">
                        <?php if (in_array($p['nama_produk'], $best_sellers)): ?>
                            <div class="best-seller-badge">BEST SELLER 🔥</div>
                        <?php endif; ?>
                        
                        <!-- <div class="category-header category-makanan">MAKANAN</div> -->
                        
                        <!-- Gambar Produk -->
                        <img src="<?= $p['gambar_url'] ?>" 
                             class="product-image" 
                             alt="<?= htmlspecialchars($p['nama_produk']) ?>"
                             onerror="this.src='https://via.placeholder.com/400x300?text=<?= urlencode($p['nama_produk']) ?>'">
                        
                      <div class="card-body d-flex flex-column">
                        
                        <h5 class="card-title product-name">
                          <?= htmlspecialchars($p['nama_produk']) ?>
                        </h5>
                        <p class="text-muted small product-desc">
                          <?= !empty($p['desc_produk']) ? substr($p['desc_produk'], 0, 50) . '...' : 'Produk makanan lezat dan berkualitas' ?>
                        </p>
                        <p class="fw-bold product-price">
                          Rp <?= number_format($p['harga_satuan'], 0, ',', '.') ?>
                        </p>
                        <button
                          class="btn btn-primary btn-sm pesan-btn mt-auto"
                          data-id="<?= $p['id_produk'] ?>"
                          data-menu="<?= $p['id_menu'] ?? 0 ?>"
                          data-nama="<?= htmlspecialchars($p['nama_produk']) ?>"
                          data-harga="<?= $p['harga_satuan'] ?>"
                          data-bs-toggle="modal"
                          data-bs-target="#pesanModal"
                        >
                          <i class="bi bi-cart-plus"></i> Pesan
                        </button>
                      </div>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i> Belum ada menu Makanan tersedia.
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="tab-pane fade" id="pills-minuman" role="tabpanel">
                <?php if (!empty($minuman)): ?>
                <h3 class="mt-2 mb-4 sub-section-title">Menu Minuman</h3>
                <div class="row g-4 mb-5">
                  <?php foreach ($minuman as $p): ?>
                  <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm h-100">
                        <?php if (in_array($p['nama_produk'], $best_sellers)): ?>
                            <div class="best-seller-badge">BEST SELLER 🔥</div>
                        <?php endif; ?>

                        <!-- <div class="category-header category-minuman">MINUMAN</div> -->
                        
                        <!-- Gambar Produk -->
                        <img src="<?= $p['gambar_url'] ?>" 
                             class="product-image" 
                             alt="<?= htmlspecialchars($p['nama_produk']) ?>"
                             onerror="this.src='https://via.placeholder.com/400x300?text=<?= urlencode($p['nama_produk']) ?>'">
                        
                      <div class="card-body d-flex flex-column">
                        
                        <h5 class="card-title product-name">
                          <?= htmlspecialchars($p['nama_produk']) ?>
                        </h5>
                        <p class="text-muted small product-desc">
                          <?= !empty($p['desc_produk']) ? substr($p['desc_produk'], 0, 50) . '...' : 'Minuman segar dan menyegarkan' ?>
                        </p>
                        <p class="fw-bold product-price">
                          Rp <?= number_format($p['harga_satuan'], 0, ',', '.') ?>
                        </p>
                        <button
                          class="btn btn-primary btn-sm pesan-btn mt-auto"
                          data-id="<?= $p['id_produk'] ?>"
                          data-menu="<?= $p['id_menu'] ?? 0 ?>"
                          data-nama="<?= htmlspecialchars($p['nama_produk']) ?>"
                          data-harga="<?= $p['harga_satuan'] ?>"
                          data-bs-toggle="modal"
                          data-bs-target="#pesanModal"
                        >
                          <i class="bi bi-cart-plus"></i> Pesan
                        </button>
                      </div>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i> Belum ada menu Minuman tersedia.
                    </div>
                <?php endif; ?>
            </div>
            
        </div>
        
        <?php if ($pesanan_aktif): ?>
        <div class="alert alert-info mt-4">
          <i class="bi bi-info-circle"></i> 
          Produk yang sudah ada di keranjang Anda tidak ditampilkan di sini. 
          Untuk mengupdate jumlah atau melihat produk yang sudah dipesan, 
          <a href="keranjang.php" class="alert-link">lihat keranjang Anda</a>.
        </div>
        <?php endif; ?>
      </section>

    </div>

    <div class="modal fade" id="pesanModal" tabindex="-1">
      <div class="modal-dialog modal-lg-custom">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalNamaProduk">Pesan Produk</h5>
            <button
              type="button"
              class="btn-close"
              data-bs-dismiss="modal"
            ></button>
          </div>
          <form method="POST" action="">
            <div class="modal-body">
              <input type="hidden" name="id_menu" id="modalIdMenu" />
              <input type="hidden" name="id_produk" id="modalIdProduk" />

              <div class="row">
                <div class="col-12">
                  <h4 id="modalNama"></h4>

                  <div class="mb-3">
                    <label class="form-label">Harga Satuan</label>
                    <div class="h5 text-primary" id="modalHarga">Rp 0</div>
                  </div>

                  <div class="mb-3">
                    <label for="jumlah" class="form-label">Jumlah</label>
                    <input
                      type="number"
                      class="form-control"
                      id="jumlah"
                      name="jumlah"
                      min="1"
                      value="1"
                      required
                    />
                  </div>

                  <div class="mb-3">
                    <label for="catatan" class="form-label"
                      >Catatan (Opsional)</label
                    >
                    <textarea
                      class="form-control"
                      id="catatan"
                      name="catatan"
                      rows="3"
                      placeholder="Contoh: Tidak pakai pedas, tambah keju, dll."
                    ></textarea>
                  </div>

                  <div class="mb-3">
                    <label class="form-label">Subtotal</label>
                    <div class="h4 text-success" id="subtotal">Rp 0</div>
                  </div>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button
                type="button"
                class="btn btn-secondary"
                data-bs-dismiss="modal"
              >
                Batal
              </button>
              <button type="submit" name="pesan" class="btn btn-primary">
                Tambah ke Pesanan
              </button>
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
        // Modal pesan
        const pesanButtons = document.querySelectorAll(".pesan-btn");
        
        pesanButtons.forEach((button) => {
          button.addEventListener("click", function () {
            
            const id = this.dataset.id;
            const menuId = this.dataset.menu;
            const nama = this.dataset.nama;
            const harga = parseInt(this.dataset.harga);

            document.getElementById("modalIdProduk").value = id;
            document.getElementById("modalIdMenu").value = menuId;
            document.getElementById("modalNamaProduk").textContent =
              "Pesan: " + nama;
            document.getElementById("modalNama").textContent = nama;
            document.getElementById("modalHarga").textContent =
              "Rp " + harga.toLocaleString("id-ID");

            // Reset form
            document.getElementById("jumlah").value = 1;
            document.getElementById("catatan").value = "";
            
            // Hitung subtotal awal
            hitungSubtotal(harga, 1);
          });
        });

        // Hitung subtotal saat jumlah berubah
        document
          .getElementById("jumlah")
          .addEventListener("input", function () {
            const harga = parseInt(
              document
                .getElementById("modalHarga")
                .textContent.replace(/[^0-9]/g, "")
            );
            // Pastikan jumlah minimal 1
            let jumlah = parseInt(this.value);
            if (jumlah <= 0 || isNaN(jumlah)) {
                jumlah = 1;
                this.value = 1; // Opsional: Set value kembali ke 1
            }
            hitungSubtotal(harga, jumlah);
          });

        function hitungSubtotal(harga, jumlah) {
          const subtotal = harga * jumlah;
          document.getElementById("subtotal").textContent =
            "Rp " + subtotal.toLocaleString("id-ID");
        }

        // Logout confirmation
        window.confirmLogout = function () {
          if (confirm("Apakah Anda yakin ingin logout?")) {
            window.location.href = "../func_auth/logout.php";
          }
        };
        
        // Konfirmasi sebelum membatalkan pesanan
        const batalkanForms = document.querySelectorAll('form[action=""][name="batalkan_pesanan"]');
        batalkanForms.forEach(form => {
          form.addEventListener('submit', function(e) {
            if (!confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')) {
              e.preventDefault();
            }
          });
        });
      });
    </script>
  </body>
</html>