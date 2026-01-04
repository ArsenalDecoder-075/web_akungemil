<?php
include 'koneksi.php';

// Set default action
$action = isset($_GET['action']) ? $_GET['action'] : 'read';
$id_produk = isset($_GET['id']) ? $_GET['id'] : '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        switch ($action) {
            case 'create':
                createProduk($conn);
                break;
            case 'update':
                updateProduk($conn);
                break;
            case 'delete':
                deleteProduk($conn);
                break;
        }
    }
}

function uploadGambar($inputName = 'file_gambar') {
    if (!isset($_FILES[$inputName]) || $_FILES[$inputName]['error'] !== 0) {
        return null;
    }

    $allowedExt = ['jpg','jpeg','png','gif','webp'];
    $fileTmp  = $_FILES[$inputName]['tmp_name'];
    $fileName = $_FILES[$inputName]['name'];
    $fileSize = $_FILES[$inputName]['size'];
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExt)) {
        $_SESSION['error'] = "Format gambar tidak valid!";
        return false;
    }

    if ($fileSize > 2 * 1024 * 1024) {
        $_SESSION['error'] = "Ukuran gambar maksimal 2MB!";
        return false;
    }

    $dir = 'assets/images/produk/';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $newName = uniqid('produk_') . '.' . $ext;
    $target  = $dir . $newName;

    if (!move_uploaded_file($fileTmp, $target)) {
        $_SESSION['error'] = "Upload gambar gagal!";
        return false;
    }

    return $newName;
}



function createProduk($conn) {
    $nama_produk  = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $desc_produk  = mysqli_real_escape_string($conn, $_POST['desc_produk']);
    $kategori     = mysqli_real_escape_string($conn, $_POST['kategori']);
    $harga_satuan = $_POST['harga_satuan'];

    // duplicate check
    $check = mysqli_query($conn, "SELECT id_produk FROM produk WHERE nama_produk='$nama_produk'");
    if (mysqli_num_rows($check) > 0) {
        $_SESSION['error'] = "Produk dengan nama '$nama_produk' sudah ada!";
        header("Location: testProdukUpload.php?action=create");
        exit;
    }

    // upload image
    $gambar = uploadGambar('file_gambar');
    if ($gambar === false) {
        header("Location: testProdukUpload.php?action=create");
        exit;
    }

    $query = mysqli_query($conn, "
        INSERT INTO produk 
        (nama_produk, desc_produk, kategori, harga_satuan, `file_gambar`)
        VALUES 
        ('$nama_produk','$desc_produk','$kategori','$harga_satuan','$gambar')
    ");

    if ($query) {
        $_SESSION['success'] = "Produk berhasil ditambahkan!";
        header("Location: testProdukUpload.php");
    } else {
        $_SESSION['error'] = "Gagal menambahkan produk!";
        header("Location: testProdukUpload.php?action=create");
    }
    exit;
}


function updateProduk($conn) {
    $id_produk     = $_POST['id_produk'];
    $nama_produk   = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $desc_produk   = mysqli_real_escape_string($conn, $_POST['desc_produk']);
    $kategori      = mysqli_real_escape_string($conn, $_POST['kategori']);
    $harga_satuan  = $_POST['harga_satuan'];

    $check = mysqli_query($conn, "
        SELECT id_produk FROM produk 
        WHERE nama_produk='$nama_produk' AND id_produk!='$id_produk'
    ");

    if (mysqli_num_rows($check) > 0) {
        $_SESSION['error'] = "Nama produk sudah digunakan!";
        header("Location: testProdukUpload.php?action=update&id=$id_produk");
        exit;
    }

    // get old image
    $old = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT `file_gambar` FROM produk WHERE id_produk='$id_produk'")
    );
    $gambarLama = $old['file_gambar'];

    // upload new image (if any)
    $gambarBaru = uploadGambar('file_gambar');
    if ($gambarBaru === false) {
        header("Location: testProdukUpload.php?action=update&id=$id_produk");
        exit;
    }

    if ($gambarBaru) {
        if ($gambarLama && file_exists("assets/images/produk/$gambarLama")) {
            unlink("assets/images/produk/$gambarLama");
        }
        $gambarSQL = ", `file_gambar`='$gambarBaru'";
    } else {
        $gambarSQL = "";
    }

    $query = mysqli_query($conn, "
        UPDATE produk SET
            nama_produk='$nama_produk',
            desc_produk='$desc_produk',
            kategori='$kategori',
            harga_satuan='$harga_satuan'
            $gambarSQL
        WHERE id_produk='$id_produk'
    ");

    if ($query) {
        $_SESSION['success'] = "Produk berhasil diupdate!";
        header("Location: testProdukUpload.php");
    } else {
        $_SESSION['error'] = "Gagal mengupdate produk!";
        header("Location: testProdukUpload.php?action=update&id=$id_produk");
    }
    exit;
}


// Function to delete product
function deleteProduk($conn) {
    if (isset($_POST['id_produk'])) {
        $id_produk = $_POST['id_produk'];
        
        // Get product name for message
        $query = mysqli_query($conn, "SELECT nama_produk FROM produk WHERE id_produk = '$id_produk'");
        $data = mysqli_fetch_assoc($query);
        $nama_produk = $data['nama_produk'] ?? '';

        // get image
        $img = mysqli_fetch_assoc(
            mysqli_query($conn, "SELECT `file_gambar` FROM produk WHERE id_produk='$id_produk'")
        );

        if (!empty($img['file_gambar']) && file_exists("assets/images/produk/".$img['file_gambar'])) {
            unlink("assets/images/produk/".$img['file_gambar']);
        }

        
        // Delete product
        $result = mysqli_query($conn, "DELETE FROM produk WHERE id_produk = '$id_produk'");
        
        if($result) {
            $_SESSION['success'] = "Produk '$nama_produk' berhasil dihapus!";
        } else {
            $_SESSION['error'] = "Gagal menghapus produk!";
        }
        header("Location: testProdukUpload.php");
        exit;
    }
}

// Get product data for update form
function getProdukData($conn, $id) {
    $query = mysqli_query($conn, "SELECT * FROM produk WHERE id_produk = '$id'");
    return mysqli_fetch_assoc($query);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Produk - AkuNgemil</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    
    <style>
        /* Mengatur background body yang lebih lembut */
        body {
            background-color: #f4f7f6; /* Warna abu-abu kebiruan muda */
            padding-top: 20px;
            padding-bottom: 20px;
        }

        /* Warna kustom Tema Utama: Hijau Tua/Teal */
        .color-teal {
            --bs-teal-custom: #1a7d77; 
        }
        .bg-custom-primary {
            background-color: var(--bs-teal-custom) !important;
        }
        .btn-custom-primary {
            background-color: var(--bs-teal-custom);
            border-color: var(--bs-teal-custom);
            color: white;
        }
        .btn-custom-primary:hover {
            background-color: #14615c; 
            border-color: #14615c;
            color: white;
        }
        .text-custom-primary {
            color: var(--bs-teal-custom) !important;
        }

        /* WARNA TOMBOL TAMBAH PRODUK: NAVY */
        .btn-navy {
            background-color: #001f3f; /* Kode warna Navy Blue */
            border-color: #001f3f;
            color: white;
        }
        .btn-navy:hover {
            background-color: #000c1a; 
            border-color: #000c1a;
            color: white;
        }
        
        /* Box Shadow dan Radius pada Card */
        .card {
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05); 
            margin-bottom: 25px;
            transition: all 0.3s ease;
        }
        .card:hover {
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
        }
        
        /* Styling Header Card */
        .card-header {
            border-radius: 10px 10px 0 0 !important;
            font-weight: 600;
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.125);
        }
        
        /* Styling Tabel */
        .table thead th {
            background-color: #e9ecef; 
            border-bottom: 2px solid #dee2e6;
            font-weight: 600;
            vertical-align: middle;
            color: #495057;
        }
        .table tbody tr:hover {
            background-color: #e6f7f7; 
        }
        
        /* Styling Badge Kategori */
        .badge-makanan { background-color: #FF7043 !important; color: white; } /* Oranye Pudar */
        .badge-minuman { background-color: #4DD0E1 !important; color: #343a40; } /* Biru Muda/Cyan */
        /* .badge-snack { background-color: #9CCC65 !important; color: #343a40; } Hijau Muda */
        /* .badge-cemilan { background-color: #FFAB91 !important; color: #343a40; } Peach */

        
        /* Mengatur padding pada container */
        .container {
            max-width: 1100px; 
        }
    </style>
</head>
<body class="color-teal">
    <div class="container py-3">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-custom-primary text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="mb-0 fs-4">
                        <i class="bi bi-basket-fill me-2"></i> Manajemen Produk AkuNgemil
                    </h3>
                    <div>
                        <a href="navigasi.html" class="btn btn-outline-light btn-sm me-2 shadow-sm">
                            <i class="bi bi-house"></i> Beranda
                        </a>
                        <?php if($action == 'read'): ?>
                        <a href="testProdukUpload.php?action=create" class="btn btn-navy btn-sm shadow-sm">
                            <i class="bi bi-plus-circle"></i> Tambah Produk
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-x-octagon me-2"></i>
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if($action == 'create' || $action == 'update'): ?>
            <?php 
            $formData = [];
            $formTitle = 'Tambah Produk Baru';
            $buttonText = 'Simpan';
            $formAction = 'create';
            
            if($action == 'update' && $id_produk) {
                $formData = getProdukData($conn, $id_produk);
                if(!$formData) {
                    $_SESSION['error'] = "Produk tidak ditemukan!";
                    header("Location: testProdukUpload.php");
                    exit;
                }
                $formTitle = 'Edit Produk: ' . htmlspecialchars($formData['nama_produk']);
                $buttonText = 'Update';
                $formAction = 'update';
            }
            ?>
            
            <div class="card shadow-lg">
                <div class="card-header <?php echo $action == 'create' ? 'bg-custom-primary' : 'bg-warning'; ?> text-white">
                    <h4 class="mb-0">
                        <i class="bi bi-<?php echo $action == 'create' ? 'plus-circle' : 'pencil'; ?> me-2"></i> 
                        <?php echo $formTitle; ?>
                    </h4>
                </div>
                <div class="card-body">
                    <!-- enctype="multipart/form-data" ini buat bisa upload gambar -->
                    <form method="POST" action="testProdukUpload.php" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="<?php echo $formAction; ?>">
                        <?php if($action == 'update'): ?>
                            <input type="hidden" name="id_produk" value="<?php echo htmlspecialchars($formData['id_produk']); ?>">
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Nama Produk *</label>
                                <input type="text" class="form-control" name="nama_produk" 
                                        value="<?php echo htmlspecialchars($formData['nama_produk'] ?? ''); ?>" required placeholder="Cth: Kentang Goreng Pedas">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Kategori *</label>
                                <select class="form-select" name="kategori" required>
                                    <option value="">Pilih Kategori</option>
                                    <option value="Makanan" <?php echo ($formData['kategori'] ?? '') == 'Makanan' ? 'selected' : ''; ?>>Makanan</option>
                                    <option value="Minuman" <?php echo ($formData['kategori'] ?? '') == 'Minuman' ? 'selected' : ''; ?>>Minuman</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Deskripsi Produk</label>
                            <textarea class="form-control" name="desc_produk" rows="3" placeholder="Deskripsi singkat produk"><?php echo htmlspecialchars($formData['desc_produk'] ?? ''); ?></textarea>
                        </div>

                        <!-- Bagian upload gambar -->
                        <div class="mb-3">
                            <!-- <label>Product Image</label>
                            <input type="file" name="image" accept="image/*" required> -->
                            <label for="formFile" class="form-label">Product Image</label>
                            <input class="form-control" type="file" id="formFile" name="file_gambar" accept="image/*" required>
                            <!-- <label class="form-label fw-bold">Deskripsi Produk</label>
                            <textarea class="form-control" name="desc_produk" rows="3" placeholder="Deskripsi singkat produk"><?php echo htmlspecialchars($formData['desc_produk'] ?? ''); ?></textarea> -->
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Harga Satuan *</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control" name="harga_satuan" 
                                            step="100" min="0" value="<?php echo htmlspecialchars($formData['harga_satuan'] ?? ''); ?>" required placeholder="Cth: 15000">
                                </div>
                            </div>
                            
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="testProdukUpload.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn <?php echo $action == 'create' ? 'btn-custom-primary' : 'btn-warning'; ?> shadow-sm">
                                <i class="bi bi-<?php echo $action == 'create' ? 'save' : 'check-circle'; ?>"></i> 
                                <?php echo $buttonText; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
        <?php elseif($action == 'delete' && $id_produk): ?>
            <?php
            $produkData = getProdukData($conn, $id_produk);
            if($produkData):
            ?>
            <div class="modal fade show" tabindex="-1" style="display: block; background: rgba(0,0,0,0.5);" id="deleteModal" aria-modal="true" role="dialog">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content shadow-lg border-danger">
                        <div class="modal-header bg-danger text-white">
                            <h5 class="modal-title">
                                <i class="bi bi-trash-fill me-2"></i> Konfirmasi Hapus Produk
                            </h5>
                            <a href="testProdukUpload.php" class="btn-close btn-close-white"></a>
                        </div>
                        <div class="modal-body">
                            <p>Apakah Anda yakin ingin menghapus produk ini?</p>
                            <div class="alert alert-light border border-danger p-3 mb-0">
                                <strong>Nama: </strong> <?php echo htmlspecialchars($produkData['nama_produk']); ?><br>
                                <strong>Kategori: </strong> 
                                <?php 
                                $badgeClass = 'bg-secondary';
                                switch($produkData['kategori']) {
                                    case 'Makanan': $badgeClass = 'badge-makanan'; break;
                                    case 'Minuman': $badgeClass = 'badge-minuman'; break;
                                    // case 'Snack': $badgeClass = 'badge-snack'; break;
                                    // case 'Cemilan': $badgeClass = 'badge-cemilan'; break;
                                }
                                ?>
                                <span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($produkData['kategori']); ?></span><br>
                                <strong>Harga: </strong> <span class="text-danger fw-bold">Rp <?php echo number_format($produkData['harga_satuan'], 0, ',', '.'); ?></span>
                            </div>
                            <p class="text-danger mt-2"><small>Tindakan ini tidak dapat dibatalkan!</small></p>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <a href="testProdukUpload.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Batal
                            </a>
                            <form method="POST" action="testProdukUpload.php" style="display:inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id_produk" value="<?php echo htmlspecialchars($produkData['id_produk']); ?>">
                                    <button type="submit" class="btn btn-danger shadow-sm">
                                        <i class="bi bi-trash"></i> Ya, Hapus
                                    </button>
                                </form>
                        </div>
                    </div>
                </div>
            </div>
            <?php else: ?>
                <div class="alert alert-danger shadow-sm">
                    Produk tidak ditemukan!
                </div>
                <a href="testProdukUpload.php" class="btn btn-custom-primary shadow-sm">Kembali</a>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="card shadow-lg">
                <div class="card-body">
                    <div class="row mb-4 align-items-center">
                        <div class="col-md-7">
                            <form method="GET" class="d-flex">
                                <input type="hidden" name="action" value="read">
                                <input type="text" class="form-control me-2" name="search" 
                                        placeholder="Cari nama atau deskripsi produk..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                                <button type="submit" class="btn btn-custom-primary shadow-sm">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if(isset($_GET['search']) && !empty($_GET['search'])): ?>
                                <a href="testProdukUpload.php<?php echo isset($_GET['category']) ? '?category='.$_GET['category'] : ''; ?>" class="btn btn-outline-secondary ms-2 shadow-sm" title="Reset Pencarian"><i class="bi bi-x"></i></a>
                                <?php endif; ?>
                            </form>
                        </div>
                        <div class="col-md-5 text-end">
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline-secondary dropdown-toggle" 
                                        data-bs-toggle="dropdown" title="Filter berdasarkan Kategori">
                                    <i class="bi bi-filter"></i> 
                                    Filter Kategori 
                                    <?php if(isset($_GET['category']) && !empty($_GET['category'])): ?>
                                        (<span class="fw-bold text-custom-primary"><?php echo htmlspecialchars($_GET['category']); ?></span>)
                                    <?php endif; ?>
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="testProdukUpload.php<?php echo isset($_GET['search']) ? '?search='.$_GET['search'] : ''; ?>">Semua Kategori</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="testProdukUpload.php?category=Makanan<?php echo isset($_GET['search']) ? '&search='.$_GET['search'] : ''; ?>">Makanan</a></li>
                                    <li><a class="dropdown-item" href="testProdukUpload.php?category=Minuman<?php echo isset($_GET['search']) ? '&search='.$_GET['search'] : ''; ?>">Minuman</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover table-striped align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 5%;">#</th>
                                    <th style="width: 35%;">Nama Produk</th>
                                    <th style="width: 10%;">Kategori</th>
                                    <th style="width: 10%;">Harga</th>
                                    <th style="width: 30%;">Gambar</th>
                                    <th style="width: 10%;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Build query with filters
                                $search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
                                $category = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';
                                
                                $where = [];
                                if(!empty($search)) {
                                    $where[] = "(nama_produk LIKE '%$search%' OR desc_produk LIKE '%$search%')";
                                }
                                if(!empty($category)) {
                                    $where[] = "kategori = '$category'";
                                }
                                
                                $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
                                
                                // Pagination
                                $limit = 7;
                                $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
                                $offset = ($page - 1) * $limit;
                                
                                // Get total rows
                                $totalQuery = mysqli_query($conn, "SELECT COUNT(*) as total FROM produk $whereClause");
                                $totalRow = mysqli_fetch_assoc($totalQuery);
                                $totalRows = $totalRow['total'];
                                $totalPages = ceil($totalRows / $limit);
                                
                                // Get products
                                $query = mysqli_query($conn, 
                                    "SELECT *, DATE_FORMAT(produk_dibuat, '%d %M %Y') as tanggal,
                                     DATE_FORMAT(produk_dibuat, '%H:%i') as jam
                                     FROM produk 
                                     $whereClause 
                                     ORDER BY id_produk DESC 
                                     LIMIT $offset, $limit"
                                );
                                
                                $no = $offset + 1;
                                
                                if(mysqli_num_rows($query) > 0):
                                    while($row = mysqli_fetch_assoc($query)):
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td class="fw-bold text-custom-primary">
                                        <?php echo htmlspecialchars($row['nama_produk']); ?>
                                        <?php if(!empty($row['desc_produk'])): ?>
                                        <br><small class="text-muted fst-italic"><?php echo substr(htmlspecialchars($row['desc_produk']), 0, 40); ?>...</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $badgeClass = 'bg-secondary';
                                        switch($row['kategori']) {
                                            case 'Makanan': $badgeClass = 'badge-makanan'; break;
                                            case 'Minuman': $badgeClass = 'badge-minuman'; break;
                                            // case 'Snack': $badgeClass = 'badge-snack'; break;
                                            // case 'Cemilan': $badgeClass = 'badge-cemilan'; break;
                                        }
                                        ?>
                                        <span class="badge <?php echo $badgeClass; ?> p-2">
                                            <?php echo htmlspecialchars($row['kategori'] ?: '-'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="fw-bold">Rp <?php echo number_format($row['harga_satuan'], 0, ',', '.'); ?></span>
                                    </td>

                                    <!-- KOLOM GAMBAR -->
                                    <td>
                                        <?php if(!empty($row['file_gambar'])): ?>
                                            <?php
                                            $imagePath = 'assets/images/produk/' . $row['file_gambar'];
                                            $placeholder = 'https://via.placeholder.com/150x100/cccccc/666666?text=No+Image';
                                            
                                            // Cek apakah file gambar ada
                                            if(file_exists($imagePath)) {
                                                $imageSrc = $imagePath;
                                            } else {
                                                $imageSrc = $placeholder;
                                            }
                                            ?>
                                            
                                            <!-- Modal trigger button -->
                                            <button type="button" class="btn btn-link p-0 border-0" data-bs-toggle="modal" 
                                                    data-bs-target="#imageModal<?php echo $row['id_produk']; ?>">
                                                <img src="<?php echo $imageSrc; ?>" 
                                                    alt="<?php echo htmlspecialchars($row['nama_produk']); ?>"
                                                    class="img-thumbnail rounded shadow-sm"
                                                    style="max-width: 150px; height: auto; max-height: 100px; object-fit: cover;"
                                                    onerror="this.src='<?php echo $placeholder; ?>'">
                                            </button>
                                            
                                            <!-- Modal -->
                                            <div class="modal fade" id="imageModal<?php echo $row['id_produk']; ?>" tabindex="-1">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title"><?php echo htmlspecialchars($row['nama_produk']); ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body text-center">
                                                            <img src="<?php echo $imageSrc; ?>" 
                                                                alt="<?php echo htmlspecialchars($row['nama_produk']); ?>"
                                                                class="img-fluid rounded"
                                                                style="max-height: 70vh; object-fit: contain;"
                                                                onerror="this.src='<?php echo $placeholder; ?>'">
                                                        </div>
                                                        <div class="modal-footer">
                                                            <small class="text-muted me-auto">
                                                                <i class="bi bi-calendar"></i> 
                                                                <?php echo $row['tanggal']; ?> | 
                                                                <i class="bi bi-clock"></i> <?php echo $row['jam']; ?> WIB
                                                            </small>
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="mt-1">
                                                <small class="text-muted">
                                                    <?php echo $row['tanggal']; ?><br>
                                                    <i class="bi bi-clock"></i> <?php echo $row['jam']; ?> WIB
                                                </small>
                                            </div>
                                            
                                        <?php else: ?>
                                            <!-- Jika tidak ada gambar -->
                                            <img src="https://via.placeholder.com/150x100/cccccc/666666?text=No+Image" 
                                                alt="Tidak ada gambar"
                                                class="img-thumbnail rounded"
                                                style="max-width: 150px; height: auto;">
                                            <div class="mt-1">
                                                <small class="text-muted">
                                                    <?php echo $row['tanggal']; ?><br>
                                                    <i class="bi bi-clock"></i> <?php echo $row['jam']; ?> WIB
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">

                                            <a href="testProdukUpload.php?action=update&id=<?php echo $row['id_produk']; ?>" 
                                               class="btn btn-warning btn-action" title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <a href="testProdukUpload.php?action=delete&id=<?php echo $row['id_produk']; ?>" 
                                               class="btn btn-danger btn-action" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php 
                                    endwhile;
                                else:
                                ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox" style="font-size: 3rem;"></i><br>
                                        Tidak ada data produk yang ditemukan.
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <p class="text-muted small mt-3">Total: **<?= $totalRows; ?>** Produk</p>

                    <?php if($totalPages > 1): ?>
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center pt-3">
                            <?php 
                            $base_url = "testProdukUpload.php?action=read";
                            if (isset($_GET['search']) && !empty($_GET['search'])) {
                                $base_url .= "&search=" . urlencode($_GET['search']);
                            }
                            if (isset($_GET['category']) && !empty($_GET['category'])) {
                                $base_url .= "&category=" . urlencode($_GET['category']);
                            }
                            ?>

                            <?php if($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo $base_url . "&page=" . ($page-1); ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <?php
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            
                            for($i = $startPage; $i <= $endPage; $i++):
                            ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="<?php echo $base_url . "&page=" . $i; ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            
                            <?php if($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo $base_url . "&page=" . ($page+1); ?>">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            var bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert.close();
        });
    }, 5000);
    </script>
</body>
</html>