<?php
session_start();
include '../koneksi.php';

// Set default action
$action = isset($_GET['action']) ? $_GET['action'] : 'dashboard';
$id_pesanan = isset($_GET['id_pesanan']) ? $_GET['id_pesanan'] : '';

// ================== PROSES VERIFIKASI PEMBAYARAN ==================
if (isset($_POST['verifikasi_submit'])) {
    $id_pesanan = $_POST['id_pesanan'];
    $id_pegawai = $_POST['id_pegawai'];
    $status_bayar = $_POST['status_bayar'];
    
    if(empty($id_pegawai) || $id_pegawai <= 0) {
        $_SESSION['error'] = "Pilih pegawai yang melakukan verifikasi!";
        header("Location: pencatatan_pesanan.php?action=detail&id_pesanan=$id_pesanan");
        exit;
    }
    
    mysqli_begin_transaction($conn);
    
    try {
        // 1. Update status transaksi
        $sql_update = "UPDATE transaksi SET status = ? WHERE id_pesanan = ?";
        $stmt_update = mysqli_prepare($conn, $sql_update);
        mysqli_stmt_bind_param($stmt_update, "si", $status_bayar, $id_pesanan);
        
        if (!mysqli_stmt_execute($stmt_update)) {
            throw new Exception("Gagal update transaksi: " . mysqli_stmt_error($stmt_update));
        }
        
        // 2. Catat verifikasi
        $aksi_database = ($status_bayar == 'berhasil') ? 'Terima' : 'Masalah';

        $sql_catat = "INSERT INTO pencatatan_pesanan (id_pesanan, id_pegawai, aksi, waktu_aksi) 
                    VALUES (?, ?, ?, NOW())";
        $stmt_catat = mysqli_prepare($conn, $sql_catat);
        mysqli_stmt_bind_param($stmt_catat, "iis", $id_pesanan, $id_pegawai, $aksi_database);

        if (!mysqli_stmt_execute($stmt_catat)) {
            throw new Exception("Gagal catat verifikasi: " . mysqli_stmt_error($stmt_catat));
        }
        
        // 3. Update status pesanan
        if ($status_bayar == 'berhasil') {
            $sql_pesanan = "UPDATE pesanan SET status = 'menunggu' WHERE id_pesanan = ?";
        } else if ($status_bayar == 'gagal') {
            $sql_pesanan = "UPDATE pesanan SET status = 'pending' WHERE id_pesanan = ?";
        }
        
        $stmt_pesanan = mysqli_prepare($conn, $sql_pesanan);
        mysqli_stmt_bind_param($stmt_pesanan, "i", $id_pesanan);
        
        if (!mysqli_stmt_execute($stmt_pesanan)) {
            throw new Exception("Gagal update status pesanan: " . mysqli_stmt_error($stmt_pesanan));
        }
        
        mysqli_commit($conn);
        
        $_SESSION['success'] = "Verifikasi pembayaran berhasil! Status: " . $status_bayar;
        header("Location: pencatatan_pesanan.php?action=detail&id_pesanan=$id_pesanan");
        exit;
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error'] = "Gagal verifikasi pembayaran: " . $e->getMessage();
        header("Location: pencatatan_pesanan.php?action=detail&id_pesanan=$id_pesanan");
        exit;
    }
}

// Handle POST actions untuk pencatatan pesanan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['aksi_pesanan'])) {
    $aksi = $_POST['aksi'];
    $id_pesanan = $_POST['id_pesanan'];
    $id_pegawai = $_POST['id_pegawai'];
    
    if(empty($id_pegawai) || $id_pegawai <= 0) {
        $_SESSION['error'] = "Harap pilih pegawai yang menangani!";
        header("Location: pencatatan_pesanan.php?action=detail&id_pesanan=$id_pesanan");
        exit;
    }
    
    // Tentukan status baru berdasarkan aksi
    $status_baru = '';
    switch($aksi) {
        case 'Terima':
            $status_baru = 'menunggu';
            break;
        case 'Proses':
            $status_baru = 'diproses';
            break;
        case 'Selesai':
            $status_baru = 'selesai';
            break;
        case 'Masalah':
            $status_baru = 'pending';
            break;
        default:
            $_SESSION['error'] = "Aksi tidak valid!";
            header("Location: pencatatan_pesanan.php?action=detail&id_pesanan=$id_pesanan");
            exit;
    }
    
    mysqli_begin_transaction($conn);
    
    try {
        // 1. Validasi pegawai
        $sql_cek_pegawai = "SELECT id_pegawai, nama FROM pegawai WHERE id_pegawai = ?";
        $stmt_cek = mysqli_prepare($conn, $sql_cek_pegawai);
        mysqli_stmt_bind_param($stmt_cek, "i", $id_pegawai);
        mysqli_stmt_execute($stmt_cek);
        $result_cek = mysqli_stmt_get_result($stmt_cek);
        
        if(mysqli_num_rows($result_cek) == 0) {
            throw new Exception("Pegawai tidak ditemukan!");
        }
        
        $pegawai_data = mysqli_fetch_assoc($result_cek);
        $nama_pegawai = $pegawai_data['nama'];
        
        // 2. Cek pembayaran untuk aksi 'Terima' dan 'Proses'
        $sql_cek_bayar = "SELECT status FROM transaksi WHERE id_pesanan = ?";
        $stmt_cek_bayar = mysqli_prepare($conn, $sql_cek_bayar);
        mysqli_stmt_bind_param($stmt_cek_bayar, "i", $id_pesanan);
        mysqli_stmt_execute($stmt_cek_bayar);
        $result_cek_bayar = mysqli_stmt_get_result($stmt_cek_bayar);
        $status_bayar_data = mysqli_fetch_assoc($result_cek_bayar);
        $status_bayar = $status_bayar_data ? $status_bayar_data['status'] : null;
        
        // 3. Validasi khusus untuk aksi 'Terima' dan 'Proses'
        if ($aksi == 'Terima' || $aksi == 'Proses') {
            if (!$status_bayar || $status_bayar != 'berhasil') {
                throw new Exception("Pembayaran belum diverifikasi! Verifikasi pembayaran terlebih dahulu.");
            }
        }
        
        // 4. Update status pesanan
        $sql_update_pesanan = "UPDATE pesanan SET status = ? WHERE id_pesanan = ?";
        $stmt_update = mysqli_prepare($conn, $sql_update_pesanan);
        mysqli_stmt_bind_param($stmt_update, "si", $status_baru, $id_pesanan);
        
        if (!mysqli_stmt_execute($stmt_update)) {
            throw new Exception("Gagal update status pesanan: " . mysqli_stmt_error($stmt_update));
        }
        
        // 5. Catat aksi ke pencatatan_pesanan
        $aksi_database = $aksi;
        if ($aksi == 'Proses') {
            $aksi_database = 'Terima'; // Fallback karena ENUM tidak support 'Proses'
        }

        $sql_catat = "INSERT INTO pencatatan_pesanan (id_pesanan, id_pegawai, aksi, waktu_aksi) 
                    VALUES (?, ?, ?, NOW())";
        $stmt_catat = mysqli_prepare($conn, $sql_catat);
        mysqli_stmt_bind_param($stmt_catat, "iis", $id_pesanan, $id_pegawai, $aksi_database);

        if (!mysqli_stmt_execute($stmt_catat)) {
            throw new Exception("Gagal mencatat aksi ke database: " . mysqli_stmt_error($stmt_catat));
        }
        
        mysqli_commit($conn);
        
        $_SESSION['success'] = "Pesanan #$id_pesanan berhasil di-$aksi oleh $nama_pegawai! Status diubah menjadi $status_baru";
        header("Location: pencatatan_pesanan.php?action=detail&id_pesanan=$id_pesanan");
        exit;
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error'] = "Gagal memproses pesanan: " . $e->getMessage();
        header("Location: pencatatan_pesanan.php?action=detail&id_pesanan=$id_pesanan");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencatatan Pesanan - AkuNgemil</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    
    <style>
        /* ... (CSS tetap sama seperti sebelumnya) ... */
    </style>
</head>
<body class="color-teal">
    <div class="container-fluid py-3">
        <div class="card mb-4 shadow-sm">
            <div class="card-header card-header-custom">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="mb-0 fs-4">
                        <i class="bi bi-clipboard-check"></i> Sistem Pencatatan Pesanan - AkuNgemil
                    </h3>
                    <div>
                        <a href="navigasi.html" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-house"></i> Beranda
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if($action == 'detail' && $id_pesanan): ?>
            <?php
            // Ambil data pesanan
            $sql_pesanan = "
                SELECT 
                    p.*, 
                    u.nama as nama_pelanggan,
                    t.metode,
                    t.status as status_bayar,
                    t.jumlah as jumlah_bayar,
                    t.waktu_transaksi
                FROM pesanan p
                LEFT JOIN pengguna u ON p.id_pengguna = u.id_pengguna
                LEFT JOIN transaksi t ON p.id_pesanan = t.id_pesanan
                WHERE p.id_pesanan = ?
            ";
            $stmt_pesanan = mysqli_prepare($conn, $sql_pesanan);
            mysqli_stmt_bind_param($stmt_pesanan, "i", $id_pesanan);
            mysqli_stmt_execute($stmt_pesanan);
            $result_pesanan = mysqli_stmt_get_result($stmt_pesanan);
            $pesanan = mysqli_fetch_assoc($result_pesanan);
            
            if(!$pesanan): ?>
                <div class="alert alert-danger">Pesanan tidak ditemukan!</div>
                <a href="pencatatan_pesanan.php" class="btn btn-custom-primary">Kembali ke Dashboard</a>
            <?php else: 
                // Ambil detail produk pesanan
                $sql_detail = "
                    SELECT dp.*, pr.nama_produk, pr.harga_satuan, pr.kategori
                    FROM detail_pesanan dp
                    JOIN produk pr ON dp.id_produk = pr.id_produk
                    WHERE dp.id_pesanan = ?
                ";
                $stmt_detail = mysqli_prepare($conn, $sql_detail);
                mysqli_stmt_bind_param($stmt_detail, "i", $id_pesanan);
                mysqli_stmt_execute($stmt_detail);
                $result_detail = mysqli_stmt_get_result($stmt_detail);
            ?>
            
            <div class="row">
                <div class="col-md-12">
                    <div class="card mb-4 shadow-sm">
                        <div class="card-header bg-custom-primary text-white">
                            <div class="d-flex justify-content-between align-items-center">
                                <h4 class="mb-0">
                                    <i class="bi bi-receipt"></i> Detail Pesanan #<?php echo str_pad($pesanan['id_pesanan'], 6, '0', STR_PAD_LEFT); ?>
                                </h4>
                                <span class="badge bg-light text-dark">
                                    <i class="bi bi-clock"></i> <?php echo date('d/m/Y H:i', strtotime($pesanan['waktu_pesan'])); ?>
                                </span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h6><i class="bi bi-person text-custom-primary"></i> Informasi Pelanggan</h6>
                                            <p class="mb-1"><strong>Nama:</strong> <?php echo htmlspecialchars($pesanan['nama_pelanggan']); ?></p>
                                            <p class="mb-0"><strong>ID Pelanggan:</strong> <?php echo $pesanan['id_pengguna']; ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h6><i class="bi bi-info-circle text-custom-primary"></i> Status Pesanan & Pembayaran</h6>
                                            <p class="mb-1">
                                                <strong>Status Pesanan:</strong> 
                                                <span class="badge status-badge status-<?php echo $pesanan['status']; ?>">
                                                    <?php echo ucfirst($pesanan['status']); ?>
                                                </span>
                                            </p>
                                            <p class="mb-1">
                                                <strong>Status Pembayaran:</strong> 
                                                <?php if($pesanan['status_bayar'] == 'berhasil'): ?>
                                                    <span class="badge payment-paid">
                                                        <i class="bi bi-check-circle"></i> LUNAS
                                                    </span>
                                                <?php elseif($pesanan['status_bayar'] == 'pending'): ?>
                                                    <span class="badge payment-pending">
                                                        <i class="bi bi-clock"></i> PENDING
                                                    </span>
                                                <?php elseif($pesanan['status_bayar'] == 'gagal'): ?>
                                                    <span class="badge payment-failed">
                                                        <i class="bi bi-x-circle"></i> GAGAL
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge payment-unpaid">
                                                        <i class="bi bi-question-circle"></i> BELUM BAYAR
                                                    </span>
                                                <?php endif; ?>
                                            </p>
                                            <p class="mb-0">
                                                <strong>Total:</strong> 
                                                <span class="h5 text-custom-primary">Rp <?php echo number_format($pesanan['total_harga'], 0, ',', '.'); ?></span>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- DETAIL PEMBAYARAN -->
                            <div class="card shadow-sm mt-4 <?php echo ($pesanan['status_bayar'] == 'berhasil') ? 'payment-summary-card' : (($pesanan['status_bayar'] == 'pending') ? 'payment-pending-card' : 'payment-unpaid-card'); ?>">
                                <div class="card-header <?php echo ($pesanan['status_bayar'] == 'berhasil') ? 'bg-success' : (($pesanan['status_bayar'] == 'pending') ? 'bg-warning' : 'bg-secondary'); ?> text-white">
                                    <h5 class="mb-0"><i class="bi bi-cash-coin"></i> Detail Pembayaran</h5>
                                </div>
                                <div class="card-body">
                                    <?php if($pesanan['status_bayar'] == 'berhasil'): ?>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="card bg-light">
                                                <div class="card-body text-center">
                                                    <h6><i class="bi bi-credit-card"></i> Metode</h6>
                                                    <p class="display-6">
                                                        <?php if($pesanan['metode'] == 'tunai'): ?>
                                                            <i class="bi bi-cash payment-tunai"></i>
                                                        <?php else: ?>
                                                            <i class="bi bi-qr-code payment-qris"></i>
                                                        <?php endif; ?>
                                                    </p>
                                                    <h5><?php echo strtoupper($pesanan['metode']); ?></h5>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="card bg-light">
                                                <div class="card-body text-center">
                                                    <h6><i class="bi bi-currency-exchange"></i> Jumlah</h6>
                                                    <p class="display-6">
                                                        <i class="bi bi-wallet2 text-info"></i>
                                                    </p>
                                                    <h4 class="text-success">Rp <?php echo number_format($pesanan['jumlah_bayar'], 0, ',', '.'); ?></h4>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="card bg-light">
                                                <div class="card-body text-center">
                                                    <h6><i class="bi bi-clock"></i> Waktu</h6>
                                                    <p class="display-6">
                                                        <i class="bi bi-calendar-check text-warning"></i>
                                                    </p>
                                                    <h6><?php echo date('d/m/Y', strtotime($pesanan['waktu_transaksi'])); ?></h6>
                                                    <small><?php echo date('H:i:s', strtotime($pesanan['waktu_transaksi'])); ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-4 text-center">
                                        <div class="alert alert-success">
                                            <i class="bi bi-check-circle"></i> 
                                            <strong>Pembayaran sudah diverifikasi dan LUNAS.</strong> Pesanan siap diproses.
                                        </div>
                                    </div>
                                    
                                    <?php elseif($pesanan['status_bayar'] == 'pending'): ?>
                                    <div class="alert alert-warning">
                                        <i class="bi bi-exclamation-triangle"></i> 
                                        <strong>Pembayaran sedang dalam proses.</strong> Status: PENDING
                                        <?php if($pesanan['metode']): ?>
                                        <p class="mb-0 mt-2">Metode: <strong><?php echo strtoupper($pesanan['metode']); ?></strong></p>
                                        <?php endif; ?>
                                        <?php if($pesanan['jumlah_bayar']): ?>
                                        <p class="mb-0">Jumlah: <strong>Rp <?php echo number_format($pesanan['jumlah_bayar'], 0, ',', '.'); ?></strong></p>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <form method="POST" action="" class="row g-3">
                                            <input type="hidden" name="verifikasi_submit" value="1">
                                            <input type="hidden" name="id_pesanan" value="<?php echo $pesanan['id_pesanan']; ?>">
                                            
                                            <div class="col-md-6">
                                                <label class="form-label">Pegawai Verifikasi *</label>
                                                <select class="form-select" name="id_pegawai" required>
                                                    <option value="">-- Pilih Nama Anda --</option>
                                                    <?php
                                                    $sql_pegawai = "SELECT id_pegawai, nama FROM pegawai ORDER BY nama";
                                                    $result_pegawai = mysqli_query($conn, $sql_pegawai);
                                                    while($pegawai = mysqli_fetch_assoc($result_pegawai)):
                                                    ?>
                                                    <option value="<?php echo $pegawai['id_pegawai']; ?>">
                                                        <?php echo htmlspecialchars($pegawai['nama']); ?>
                                                    </option>
                                                    <?php endwhile; ?>
                                                </select>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label class="form-label">Status Verifikasi *</label>
                                                <select class="form-select" name="status_bayar" required>
                                                    <option value="berhasil">✅ Pembayaran Berhasil</option>
                                                    <option value="gagal">❌ Pembayaran Gagal</option>
                                                </select>
                                            </div>
                                            
                                            <div class="col-12">
                                                <div class="d-flex justify-content-end gap-2">
                                                    <button type="submit" class="btn btn-custom-primary" name="verifikasi_submit">
                                                        <i class="bi bi-check-circle"></i> Verifikasi Pembayaran
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                    
                                    <?php else: ?>
                                    <div class="alert alert-secondary">
                                        <i class="bi bi-question-circle"></i> 
                                        <strong>BELUM ADA DATA PEMBAYARAN.</strong> Pelanggan belum melakukan pembayaran.
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- DAFTAR PRODUK -->
                            <h5 class="mt-4"><i class="bi bi-basket text-custom-primary"></i> Daftar Produk:</h5>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>No</th>
                                            <th>Produk</th>
                                            <th>Kategori</th>
                                            <th>Jumlah</th>
                                            <th>Harga</th>
                                            <th>Subtotal</th>
                                            <th>Catatan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $no = 1;
                                        while($detail = mysqli_fetch_assoc($result_detail)): 
                                        ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><?php echo htmlspecialchars($detail['nama_produk']); ?></td>
                                            <td>
                                                <span class="badge <?php echo $detail['kategori'] == 'Makanan' ? 'bg-info' : 'bg-success'; ?>">
                                                    <?php echo htmlspecialchars($detail['kategori']); ?>
                                                </span>
                                            </td>
                                            <td class="text-center"><?php echo $detail['jumlah']; ?></td>
                                            <td>Rp <?php echo number_format($detail['harga_satuan'], 0, ',', '.'); ?></td>
                                            <td class="text-custom-primary fw-bold">
                                                Rp <?php echo number_format($detail['harga_satuan'] * $detail['jumlah'], 0, ',', '.'); ?>
                                            </td>
                                            <td><?php echo !empty($detail['catatan']) ? htmlspecialchars($detail['catatan']) : '<span class="text-muted">-</span>'; ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- FORM TINDAKAN PESANAN -->
                            <?php
                            // LOGIKA TAMPIL FORM TINDAKAN:
                            $show_action_form = false;
                            $current_status = $pesanan['status'];
                            $payment_status = $pesanan['status_bayar'];
                            
                            if ($payment_status == 'berhasil') {
                                if ($current_status == 'menunggu' || $current_status == 'diproses') {
                                    $show_action_form = true;
                                }
                            } elseif ($current_status == 'pending') {
                                $show_action_form = true;
                            }
                            ?>
                            
                            <?php if($show_action_form): ?>
                            <div class="card mt-4 border-custom-primary shadow-sm">
                                <div class="card-header bg-custom-primary text-white">
                                    <h5 class="mb-0"><i class="bi bi-gear"></i> Tindakan Pesanan</h5>
                                </div>
                                <div class="card-body">
                                    <?php if($payment_status == 'berhasil'): ?>
                                    <div class="alert alert-success mb-3">
                                        <i class="bi bi-check-circle"></i> 
                                        <strong>SUDAH DIBAYAR</strong> - Pembayaran sudah diverifikasi. Pesanan siap diproses.
                                    </div>
                                    <?php endif; ?>
                                    
                                    <form method="POST" action="" id="formTindakan">
                                        <input type="hidden" name="aksi_pesanan" value="1">
                                        <input type="hidden" name="id_pesanan" value="<?php echo $pesanan['id_pesanan']; ?>">
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><i class="bi bi-person"></i> Pegawai yang Menangani *</label>
                                                <select class="form-select" name="id_pegawai" required id="selectPegawai">
                                                    <option value="">-- Pilih Nama Pegawai --</option>
                                                    <?php
                                                    $sql_pegawai = "SELECT id_pegawai, nama FROM pegawai ORDER BY nama";
                                                    $result_pegawai = mysqli_query($conn, $sql_pegawai);
                                                    while($pegawai = mysqli_fetch_assoc($result_pegawai)):
                                                    ?>
                                                    <option value="<?php echo $pegawai['id_pegawai']; ?>">
                                                        <?php echo htmlspecialchars($pegawai['nama']); ?>
                                                    </option>
                                                    <?php endwhile; ?>
                                                </select>
                                            </div>
                                            
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><i class="bi bi-lightning"></i> Pilih Aksi *</label>
                                                <select class="form-select" name="aksi" id="aksiSelect" required>
                                                    <option value="">-- Pilih Tindakan --</option>
                                                    <?php if($current_status == 'pending'): ?>
                                                        <?php if($payment_status == 'berhasil' || $payment_status == 'pending'): ?>
                                                            <option value="Terima">✅ Terima Pesanan</option>
                                                        <?php endif; ?>
                                                        <option value="Masalah">⚠️ Laporkan Masalah</option>
                                                    <?php endif; ?>
                                                    <?php if($current_status == 'menunggu'): ?>
                                                        <option value="Proses">⚙️ Proses Pesanan</option>
                                                    <?php endif; ?>
                                                    <?php if($current_status == 'diproses'): ?>
                                                        <option value="Selesai">🏁 Tandai Selesai</option>
                                                    <?php endif; ?>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <div class="mt-4">
                                            <div class="d-flex justify-content-between">
                                                <a href="pencatatan_pesanan.php" class="btn btn-outline-secondary">
                                                    <i class="bi bi-arrow-left"></i> Kembali
                                                </a>
                                                <button type="submit" class="btn btn-custom-primary" id="btnSubmit">
                                                    <i class="bi bi-check-circle"></i> Simpan Tindakan
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php endif; ?>
            
        <?php else: ?>
            <!-- DASHBOARD UTAMA -->
            <div class="row">
                <div class="col-md-12 mb-4">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white stat-card">
                                <div class="card-body text-center">
                                    <i class="bi bi-clock display-6 mb-2"></i>
                                    <h6 class="card-title">Pending</h6>
                                    <?php
                                    $sql_pending = "SELECT COUNT(*) as total FROM pesanan WHERE status = 'pending'";
                                    $result_pending = mysqli_query($conn, $sql_pending);
                                    $pending = mysqli_fetch_assoc($result_pending);
                                    ?>
                                    <h2 class="mb-0"><?php echo $pending['total']; ?></h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-info text-white stat-card">
                                <div class="card-body text-center">
                                    <i class="bi bi-hourglass-split display-6 mb-2"></i>
                                    <h6 class="card-title">Menunggu</h6>
                                    <?php
                                    $sql_menunggu = "SELECT COUNT(*) as total FROM pesanan WHERE status = 'menunggu'";
                                    $result_menunggu = mysqli_query($conn, $sql_menunggu);
                                    $menunggu = mysqli_fetch_assoc($result_menunggu);
                                    ?>
                                    <h2 class="mb-0"><?php echo $menunggu['total']; ?></h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white stat-card">
                                <div class="card-body text-center">
                                    <i class="bi bi-gear display-6 mb-2"></i>
                                    <h6 class="card-title">Diproses</h6>
                                    <?php
                                    $sql_diproses = "SELECT COUNT(*) as total FROM pesanan WHERE status = 'diproses'";
                                    $result_diproses = mysqli_query($conn, $sql_diproses);
                                    $diproses = mysqli_fetch_assoc($result_diproses);
                                    ?>
                                    <h2 class="mb-0"><?php echo $diproses['total']; ?></h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white stat-card">
                                <div class="card-body text-center">
                                    <i class="bi bi-check-circle display-6 mb-2"></i>
                                    <h6 class="card-title">Selesai</h6>
                                    <?php
                                    $sql_selesai = "SELECT COUNT(*) as total FROM pesanan WHERE status = 'selesai'";
                                    $result_selesai = mysqli_query($conn, $sql_selesai);
                                    $selesai = mysqli_fetch_assoc($result_selesai);
                                    ?>
                                    <h2 class="mb-0"><?php echo $selesai['total']; ?></h2>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- TABEL DAFTAR PESANAN -->
                <div class="col-md-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-custom-primary text-white">
                            <h4 class="mb-0"><i class="bi bi-list-ul"></i> Daftar Pesanan</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover table-striped">
                                    <thead class="bg-navy text-white">
                                        <tr>
                                            <th>ID Pesanan</th>
                                            <th>Pelanggan</th>
                                            <th>Waktu Pesan</th>
                                            <th>Total</th>
                                            <th>Status Pesanan</th>
                                            <th>Status Bayar</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $sql_pesanan_list = "
                                            SELECT 
                                                p.*, 
                                                u.nama as nama_pelanggan,
                                                t.status as status_bayar
                                            FROM pesanan p
                                            LEFT JOIN pengguna u ON p.id_pengguna = u.id_pengguna
                                            LEFT JOIN transaksi t ON p.id_pesanan = t.id_pesanan
                                            WHERE p.status != 'cancelled'
                                            ORDER BY p.waktu_pesan DESC
                                            LIMIT 50
                                        ";
                                        
                                        $result_pesanan_list = mysqli_query($conn, $sql_pesanan_list);
                                        
                                        if(mysqli_num_rows($result_pesanan_list) > 0):
                                            while($pesanan = mysqli_fetch_assoc($result_pesanan_list)):
                                        ?>
                                        <tr>
                                            <td>
                                                <strong>#<?php echo str_pad($pesanan['id_pesanan'], 6, '0', STR_PAD_LEFT); ?></strong>
                                            </td>
                                            <td><?php echo htmlspecialchars($pesanan['nama_pelanggan']); ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($pesanan['waktu_pesan'])); ?></td>
                                            <td class="fw-bold">Rp <?php echo number_format($pesanan['total_harga'], 0, ',', '.'); ?></td>
                                            <td>
                                                <span class="badge status-badge status-<?php echo $pesanan['status']; ?>">
                                                    <?php echo ucfirst($pesanan['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if($pesanan['status_bayar'] == 'berhasil'): ?>
                                                    <span class="badge payment-paid">
                                                        <i class="bi bi-check-circle"></i> Lunas
                                                    </span>
                                                <?php elseif($pesanan['status_bayar'] == 'pending'): ?>
                                                    <span class="badge payment-pending">
                                                        <i class="bi bi-clock"></i> Pending
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge payment-unpaid">
                                                        <i class="bi bi-question-circle"></i> Belum
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="pencatatan_pesanan.php?action=detail&id_pesanan=<?php echo $pesanan['id_pesanan']; ?>" 
                                                   class="btn btn-sm btn-custom-primary">
                                                    <i class="bi bi-eye"></i> Lihat & Kelola
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endwhile; else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-5">
                                                <i class="bi bi-clipboard-x display-1 text-muted mb-3"></i>
                                                <p class="text-muted fs-5">Tidak ada pesanan</p>
                                            </td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            var bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
    
    document.addEventListener('DOMContentLoaded', function() {
        var formTindakan = document.getElementById('formTindakan');
        if (formTindakan) {
            formTindakan.addEventListener('submit', function(e) {
                var pegawai = document.getElementById('selectPegawai');
                var aksi = document.getElementById('aksiSelect');
                var btnSubmit = document.getElementById('btnSubmit');
                
                if (pegawai.value === '' || aksi.value === '') {
                    e.preventDefault();
                    alert('Harap lengkapi semua field!');
                    return false;
                }
                
                if (!confirm('Apakah Anda yakin ingin menyimpan tindakan ini?')) {
                    e.preventDefault();
                    return false;
                }
                
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = '<i class="bi bi-hourglass-split"></i> Memproses...';
                return true;
            });
        }
    });
    </script>
</body>
</html>