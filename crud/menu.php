<?php
include '../koneksi.php';

// Set default action
$action = isset($_GET['action']) ? $_GET['action'] : 'read';
$id_menu = isset($_GET['id']) ? $_GET['id'] : '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        switch ($action) {
            case 'create':
                createMenu($conn);
                break;
            case 'update':
                updateMenu($conn);
                break;
            case 'delete':
                deleteMenu($conn);
                break;
            case 'add_product':
                addProductToMenu($conn);
                break;
            case 'remove_product':
                removeProductFromMenu($conn);
                break;
        }
    }
}

function uploadGambar($inputName = 'file_gambar', $folder = 'menu') {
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

    $dir = "../assets/images/$folder/";
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $newName = uniqid('menu_') . '.' . $ext;
    $target  = $dir . $newName;

    if (!move_uploaded_file($fileTmp, $target)) {
        $_SESSION['error'] = "Upload gambar gagal!";
        return false;
    }

    return $newName;
}

function createMenu($conn) {
    $nama_menu = mysqli_real_escape_string($conn, $_POST['nama_menu']);
    $lokasi = mysqli_real_escape_string($conn, $_POST['lokasi']);

    // duplicate check
    $check = mysqli_query($conn, "SELECT id_menu FROM menu WHERE nama_menu='$nama_menu'");
    if (mysqli_num_rows($check) > 0) {
        $_SESSION['error'] = "Menu dengan nama '$nama_menu' sudah ada!";
        header("Location: menu.php?action=create");
        exit;
    }

    // upload image
    $gambar = uploadGambar('file_gambar', 'menu');
    if ($gambar === false) {
        header("Location: menu.php?action=create");
        exit;
    }

    $query = mysqli_query($conn, "
        INSERT INTO menu 
        (nama_menu, lokasi, file_gambar)
        VALUES 
        ('$nama_menu','$lokasi','$gambar')
    ");

    if ($query) {
        $_SESSION['success'] = "Menu berhasil ditambahkan!";
        header("Location: menu.php");
    } else {
        // Hapus file yang sudah diupload jika gagal
        if ($gambar && file_exists("../assets/images/menu/" . $gambar)) {
            unlink("../assets/images/menu/" . $gambar);
        }
        $_SESSION['error'] = "Gagal menambahkan menu!";
        header("Location: menu.php?action=create");
    }
    exit;
}

function updateMenu($conn) {
    $id_menu = $_POST['id_menu'];
    $nama_menu = mysqli_real_escape_string($conn, $_POST['nama_menu']);
    $lokasi = mysqli_real_escape_string($conn, $_POST['lokasi']);

    $check = mysqli_query($conn, "
        SELECT id_menu FROM menu 
        WHERE nama_menu='$nama_menu' AND id_menu!='$id_menu'
    ");

    if (mysqli_num_rows($check) > 0) {
        $_SESSION['error'] = "Nama menu sudah digunakan!";
        header("Location: menu.php?action=update&id=$id_menu");
        exit;
    }

    // get old image
    $old = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT file_gambar FROM menu WHERE id_menu='$id_menu'")
    );
    $gambarLama = $old['file_gambar'];

    // upload new image (if any)
    $gambarBaru = uploadGambar('file_gambar', 'menu');
    if ($gambarBaru === false) {
        header("Location: menu.php?action=update&id=$id_menu");
        exit;
    }

    if ($gambarBaru) {
        if ($gambarLama && file_exists("../assets/images/menu/$gambarLama")) {
            unlink("../assets/images/menu/$gambarLama");
        }
        $gambarSQL = ", file_gambar='$gambarBaru'";
    } else {
        $gambarSQL = "";
    }

    $query = mysqli_query($conn, "
        UPDATE menu SET
            nama_menu='$nama_menu',
            lokasi='$lokasi'
            $gambarSQL
        WHERE id_menu='$id_menu'
    ");

    if ($query) {
        $_SESSION['success'] = "Menu berhasil diupdate!";
        header("Location: menu.php");
    } else {
        // Hapus gambar baru jika gagal update
        if ($gambarBaru && file_exists("../assets/images/menu/" . $gambarBaru)) {
            unlink("../assets/images/menu/" . $gambarBaru);
        }
        $_SESSION['error'] = "Gagal mengupdate menu!";
        header("Location: menu.php?action=update&id=$id_menu");
    }
    exit;
}

function deleteMenu($conn) {
    if (isset($_POST['id_menu'])) {
        $id_menu = $_POST['id_menu'];
        
        // Get menu name for message
        $query = mysqli_query($conn, "SELECT nama_menu FROM menu WHERE id_menu = '$id_menu'");
        $data = mysqli_fetch_assoc($query);
        $nama_menu = $data['nama_menu'] ?? '';

        // get image
        $img = mysqli_fetch_assoc(
            mysqli_query($conn, "SELECT file_gambar FROM menu WHERE id_menu='$id_menu'")
        );

        if (!empty($img['file_gambar']) && file_exists("../assets/images/menu/".$img['file_gambar'])) {
            unlink("../assets/images/menu/".$img['file_gambar']);
        }
        
        // Delete all products from this menu first
        mysqli_query($conn, "DELETE FROM detail_menu WHERE id_menu = '$id_menu'");
        
        // Delete menu
        $result = mysqli_query($conn, "DELETE FROM menu WHERE id_menu = '$id_menu'");
        
        if($result) {
            $_SESSION['success'] = "Menu '$nama_menu' berhasil dihapus!";
        } else {
            $_SESSION['error'] = "Gagal menghapus menu!";
        }
        header("Location: menu.php");
        exit;
    }
}

// Function to add product to menu
function addProductToMenu($conn) {
    if (isset($_POST['id_menu']) && isset($_POST['id_produk'])) {
        $id_menu = intval($_POST['id_menu']);
        $id_produk = intval($_POST['id_produk']);
        
        // PERBAIKAN: Check if product is already in ANY menu (not just this menu)
        $check = mysqli_query($conn, "
            SELECT dm.id_detail_menu, m.nama_menu 
            FROM detail_menu dm 
            JOIN menu m ON dm.id_menu = m.id_menu 
            WHERE dm.id_produk = '$id_produk'
        ");
        
        if (mysqli_num_rows($check) > 0) {
            $existing = mysqli_fetch_assoc($check);
            $_SESSION['error'] = "Produk ini sudah ada di menu '" . $existing['nama_menu'] . "'! Satu produk hanya bisa ada di satu menu.";
            header("Location: menu.php?action=add_product&id=$id_menu");
            exit;
        }
        
        // Add product to menu
        $query = mysqli_query($conn, "
            INSERT INTO detail_menu (id_menu, id_produk)
            VALUES ('$id_menu', '$id_produk')
        ");
        
        if ($query) {
            $_SESSION['success'] = "Produk berhasil ditambahkan ke menu!";
        } else {
            $_SESSION['error'] = "Gagal menambahkan produk ke menu!";
        }
        
        header("Location: menu.php?action=add_product&id=$id_menu");
        exit;
    }
}

// Function to remove product from menu
function removeProductFromMenu($conn) {
    if (isset($_POST['id_menu']) && isset($_POST['id_detail_menu'])) {
        $id_menu = intval($_POST['id_menu']);
        $id_detail_menu = intval($_POST['id_detail_menu']);
        
        // Remove product from menu
        $query = mysqli_query($conn, "
            DELETE FROM detail_menu 
            WHERE id_detail_menu = '$id_detail_menu' 
            AND id_menu = '$id_menu'
        ");
        
        if (mysqli_affected_rows($conn) > 0) {
            $_SESSION['success'] = "Produk berhasil dihapus dari menu!";
        } else {
            $_SESSION['error'] = "Gagal menghapus produk dari menu!";
        }
        
        header("Location: menu.php?action=add_product&id=$id_menu");
        exit;
    }
}

// Get menu data for update form
function getMenuData($conn, $id) {
    $query = mysqli_query($conn, "SELECT *, DATE_FORMAT(created_at, '%d %M %Y') as tanggal, DATE_FORMAT(created_at, '%H:%i') as jam FROM menu WHERE id_menu = '$id'");
    return mysqli_fetch_assoc($query);
}

// Get products for a specific menu
function getMenuProducts($conn, $id_menu) {
    $query = mysqli_query($conn, "
        SELECT p.*, dm.id_detail_menu 
        FROM produk p
        JOIN detail_menu dm ON p.id_produk = dm.id_produk
        WHERE dm.id_menu = '$id_menu'
        ORDER BY p.nama_produk ASC
    ");
    return mysqli_fetch_all($query, MYSQLI_ASSOC);
}

// PERBAIKAN: Get all products not in ANY menu (bukan hanya menu tertentu)
function getAvailableProducts($conn, $id_menu) {
    $query = mysqli_query($conn, "
        SELECT p.* 
        FROM produk p
        WHERE p.id_produk NOT IN (
            SELECT dm.id_produk 
            FROM detail_menu dm
        )
        ORDER BY p.nama_produk ASC
    ");
    return mysqli_fetch_all($query, MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Menu - AkuNgemil</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    
    <style>
        body {
            background-color: #f4f7f6;
            padding-top: 20px;
            padding-bottom: 20px;
        }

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

        .btn-navy {
            background-color: #001f3f;
            border-color: #001f3f;
            color: white;
        }
        .btn-navy:hover {
            background-color: #000c1a; 
            border-color: #000c1a;
            color: white;
        }
        
        .btn-add-product {
            background-color: #28a745;
            border-color: #28a745;
            color: white;
        }
        .btn-add-product:hover {
            background-color: #218838;
            border-color: #1e7e34;
            color: white;
        }
        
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
        
        .card-header {
            border-radius: 10px 10px 0 0 !important;
            font-weight: 600;
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.125);
        }
        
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
        
        /* Styling untuk gambar */
        .table img {
            transition: transform 0.3s ease;
            cursor: pointer;
        }
        .table img:hover {
            transform: scale(1.05);
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
        }
        
        .modal-body img {
            max-width: 100%;
            border-radius: 5px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .container {
            max-width: 1100px; 
        }
        
        /* Badge untuk lokasi */
        .badge-lokasi {
            padding: 0.4em 0.8em;
            border-radius: 20px;
            font-size: 0.85em;
        }
        .badge-header { background-color: #4DD0E1 !important; color: #343a40; }
        .badge-sidebar { background-color: #9CCC65 !important; color: #343a40; }
        .badge-footer { background-color: #FFAB91 !important; color: #343a40; }
        .badge-main { background-color: #FF7043 !important; color: white; }
        .badge-nav { background-color: #9575CD !important; color: white; }
        
        /* Style untuk produk card */
        .product-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        .product-card:hover {
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        /* Warning untuk produk yang sudah ada di menu lain */
        .product-warning {
            border-left: 4px solid #ffc107;
            background-color: #fff8e1;
        }
    </style>
</head>
<body class="color-teal">
    <div class="container py-3">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-custom-primary text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="mb-0 fs-4">
                        <i class="bi bi-menu-button-wide-fill me-2"></i> Manajemen Menu AkuNgemil
                    </h3>
                    <div>
                        <a href="navigasi.html" class="btn btn-outline-light btn-sm me-2 shadow-sm">
                            <i class="bi bi-house"></i> Beranda
                        </a>
                        <?php if($action == 'read'): ?>
                        <a href="menu.php?action=create" class="btn btn-navy btn-sm shadow-sm">
                            <i class="bi bi-plus-circle"></i> Tambah Menu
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
            $formTitle = 'Tambah Menu Baru';
            $buttonText = 'Simpan';
            $formAction = 'create';
            
            if($action == 'update' && $id_menu) {
                $formData = getMenuData($conn, $id_menu);
                if(!$formData) {
                    $_SESSION['error'] = "Menu tidak ditemukan!";
                    header("Location: menu.php");
                    exit;
                }
                $formTitle = 'Edit Menu: ' . htmlspecialchars($formData['nama_menu']);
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
                    <form method="POST" action="menu.php" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="<?php echo $formAction; ?>">
                        <?php if($action == 'update'): ?>
                            <input type="hidden" name="id_menu" value="<?php echo htmlspecialchars($formData['id_menu']); ?>">
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Nama Menu *</label>
                                <input type="text" class="form-control" name="nama_menu" 
                                        value="<?php echo htmlspecialchars($formData['nama_menu'] ?? ''); ?>" required 
                                        placeholder="Cth: Beranda, Produk, Laporan">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Lokasi Menu *</label>
                                <input type="text" class="form-control" name="lokasi" 
                                        value="<?php echo htmlspecialchars($formData['lokasi'] ?? ''); ?>" required 
                                        placeholder="Contoh: Banten, Jl. Maksuns, Blok PDK B9">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="formFile" class="form-label fw-bold">Ikon/Gambar Menu <?php echo ($action == 'create') ? '*' : ''; ?></label>
                            <input class="form-control" type="file" id="formFile" name="file_gambar" accept="image/*" <?php echo ($action == 'create') ? 'required' : ''; ?>>
                            <?php if($action == 'update' && !empty($formData['file_gambar'])): ?>
                                <div class="form-text">
                                    <i class="bi bi-info-circle"></i> Kosongkan jika tidak ingin mengubah gambar
                                </div>
                                <div class="mt-2">
                                    <img src="../assets/images/menu/<?php echo htmlspecialchars($formData['file_gambar']); ?>" 
                                         alt="Gambar saat ini" 
                                         style="max-width: 150px; max-height: 150px;"
                                         class="img-thumbnail">
                                    <div class="mt-1 small text-muted">
                                        <i class="bi bi-info-circle"></i> File: <?php echo htmlspecialchars($formData['file_gambar']); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="menu.php" class="btn btn-outline-secondary">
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
            
        <?php elseif($action == 'delete' && $id_menu): ?>
            <?php
            $menuData = getMenuData($conn, $id_menu);
            if($menuData):
            ?>
            <div class="modal fade show" tabindex="-1" style="display: block; background: rgba(0,0,0,0.5);" id="deleteModal" aria-modal="true" role="dialog">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content shadow-lg border-danger">
                        <div class="modal-header bg-danger text-white">
                            <h5 class="modal-title">
                                <i class="bi bi-trash-fill me-2"></i> Konfirmasi Hapus Menu
                            </h5>
                            <a href="menu.php" class="btn-close btn-close-white"></a>
                        </div>
                        <div class="modal-body">
                            <p>Apakah Anda yakin ingin menghapus menu ini?</p>
                            <div class="alert alert-light border border-danger p-3 mb-0">
                                <strong>Nama Menu: </strong> <?php echo htmlspecialchars($menuData['nama_menu']); ?><br>
                                <strong>Lokasi: </strong> 
                                <?php 
                                $badgeClass = 'bg-secondary';
                                switch($menuData['lokasi']) {
                                    case 'Header': $badgeClass = 'badge-header'; break;
                                    case 'Sidebar': $badgeClass = 'badge-sidebar'; break;
                                    case 'Footer': $badgeClass = 'badge-footer'; break;
                                    case 'Main': $badgeClass = 'badge-main'; break;
                                    case 'Nav': $badgeClass = 'badge-nav'; break;
                                }
                                ?>
                                <span class="badge badge-lokasi <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($menuData['lokasi']); ?></span><br>
                                <?php if(!empty($menuData['file_gambar'])): ?>
                                <strong>Gambar: </strong> 
                                <img src="../assets/images/menu/<?php echo htmlspecialchars($menuData['file_gambar']); ?>" 
                                     alt="<?php echo htmlspecialchars($menuData['nama_menu']); ?>"
                                     style="max-width: 80px; max-height: 80px;"
                                     class="img-thumbnail ms-2">
                                <?php endif; ?>
                                <br>
                                <strong>Dibuat: </strong> <?php echo $menuData['tanggal']; ?> <?php echo $menuData['jam']; ?>
                            </div>
                            <p class="text-danger mt-2"><small>Tindakan ini tidak dapat dibatalkan!</small></p>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <a href="menu.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Batal
                            </a>
                            <form method="POST" action="menu.php" style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id_menu" value="<?php echo htmlspecialchars($menuData['id_menu']); ?>">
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
                    Menu tidak ditemukan!
                </div>
                <a href="menu.php" class="btn btn-custom-primary shadow-sm">Kembali</a>
            <?php endif; ?>
            
        <?php elseif($action == 'add_product' && $id_menu): ?>
            <?php
            $menuData = getMenuData($conn, $id_menu);
            if(!$menuData) {
                $_SESSION['error'] = "Menu tidak ditemukan!";
                header("Location: menu.php");
                exit;
            }
            $menuProducts = getMenuProducts($conn, $id_menu);
            $availableProducts = getAvailableProducts($conn, $id_menu);
            ?>
            
            <div class="card shadow-lg">
                <div class="card-header bg-info text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">
                            <i class="bi bi-plus-circle me-2"></i> 
                            Tambah Produk ke Menu: <?php echo htmlspecialchars($menuData['nama_menu']); ?>
                        </h4>
                        <a href="menu.php" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-arrow-left"></i> Kembali ke Daftar Menu
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="alert alert-info mb-4">
                        <i class="bi bi-info-circle"></i> 
                        <strong>Peraturan:</strong> Satu produk hanya bisa dimasukkan ke dalam satu menu saja.
                        Jika produk sudah ada di menu lain, tidak bisa ditambahkan ke menu ini.
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="mb-3">
                                <i class="bi bi-list-check"></i> Produk dalam Menu
                                <span class="badge bg-primary"><?php echo count($menuProducts); ?></span>
                            </h5>
                            
                            <?php if(count($menuProducts) > 0): ?>
                                <div class="list-group mb-4">
                                    <?php foreach($menuProducts as $product): ?>
                                        <div class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?php echo htmlspecialchars($product['nama_produk']); ?></strong>
                                                <div class="small text-muted">
                                                    Rp <?php echo number_format($product['harga_satuan'], 0, ',', '.'); ?>
                                                    • <?php echo htmlspecialchars($product['kategori']); ?>
                                                </div>
                                            </div>
                                            <form method="POST" action="menu.php">
                                                <input type="hidden" name="action" value="remove_product">
                                                <input type="hidden" name="id_menu" value="<?php echo $id_menu; ?>">
                                                <input type="hidden" name="id_detail_menu" value="<?php echo $product['id_detail_menu']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus dari menu" onclick="return confirm('Hapus produk ini dari menu?')">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> Belum ada produk dalam menu ini.
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6">
                            <h5 class="mb-3">
                                <i class="bi bi-plus-circle"></i> Tambah Produk Baru
                                <span class="badge bg-success"><?php echo count($availableProducts); ?> tersedia</span>
                            </h5>
                            
                            <?php if(count($availableProducts) > 0): ?>
                                <div class="list-group">
                                    <?php foreach($availableProducts as $product): ?>
                                        <div class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?php echo htmlspecialchars($product['nama_produk']); ?></strong>
                                                <div class="small text-muted">
                                                    Rp <?php echo number_format($product['harga_satuan'], 0, ',', '.'); ?>
                                                    • <?php echo htmlspecialchars($product['kategori']); ?>
                                                </div>
                                            </div>
                                            <form method="POST" action="menu.php">
                                                <input type="hidden" name="action" value="add_product">
                                                <input type="hidden" name="id_menu" value="<?php echo $id_menu; ?>">
                                                <input type="hidden" name="id_produk" value="<?php echo $product['id_produk']; ?>">
                                                <button type="submit" class="btn btn-sm btn-add-product">
                                                    <i class="bi bi-plus-lg"></i> Tambah
                                                </button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-success">
                                    <i class="bi bi-check-circle"></i> Semua produk sudah ada dalam menu.
                                </div>
                            <?php endif; ?>
                            
                            <!-- Tampilkan produk yang sudah ada di menu lain -->
                            <?php
                            // Get products that are in other menus
                            $query = mysqli_query($conn, "
                                SELECT p.*, m.nama_menu as menu_lain
                                FROM produk p
                                JOIN detail_menu dm ON p.id_produk = dm.id_produk
                                JOIN menu m ON dm.id_menu = m.id_menu
                                WHERE dm.id_menu != '$id_menu'
                                ORDER BY m.nama_menu, p.nama_produk ASC
                            ");
                            $productsInOtherMenus = mysqli_fetch_all($query, MYSQLI_ASSOC);
                            
                            if(count($productsInOtherMenus) > 0): ?>
                            <div class="mt-4">
                                <h6 class="text-muted">
                                    <i class="bi bi-exclamation-triangle text-warning"></i> Produk dalam Menu Lain
                                </h6>
                                <div class="list-group">
                                    <?php foreach($productsInOtherMenus as $product): ?>
                                        <div class="list-group-item product-warning">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($product['nama_produk']); ?></strong>
                                                    <div class="small text-muted">
                                                        Rp <?php echo number_format($product['harga_satuan'], 0, ',', '.'); ?>
                                                        • <?php echo htmlspecialchars($product['kategori']); ?>
                                                    </div>
                                                </div>
                                                <div>
                                                    <span class="badge bg-warning text-dark">
                                                        <i class="bi bi-lock"></i> Di menu: <?php echo htmlspecialchars($product['menu_lain']); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <a href="menu.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Kembali ke Daftar Menu
                        </a>
                    </div>
                </div>
            </div>
            
        <?php else: ?>
            <div class="card shadow-lg">
                <div class="card-body">
                    <div class="row mb-4 align-items-center">
                        <div class="col-md-7">
                            <form method="GET" class="d-flex">
                                <input type="hidden" name="action" value="read">
                                <input type="text" class="form-control me-2" name="search" 
                                        placeholder="Cari nama menu atau lokasi..." 
                                        value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                                <button type="submit" class="btn btn-custom-primary shadow-sm">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if(isset($_GET['search']) && !empty($_GET['search'])): ?>
                                <a href="menu.php" class="btn btn-outline-secondary ms-2 shadow-sm" title="Reset Pencarian">
                                    <i class="bi bi-x"></i>
                                </a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover table-striped align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 5%;">#</th>
                                    <th style="width: 20%;">Nama Menu</th>
                                    <th style="width: 15%;">Lokasi</th>
                                    <th style="width: 20%;">Gambar</th>
                                    <th style="width: 10%;">Produk</th>
                                    <th style="width: 10%;">Dibuat</th>
                                    <th style="width: 20%;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Build query with filters
                                $search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
                                $lokasi = isset($_GET['lokasi']) ? mysqli_real_escape_string($conn, $_GET['lokasi']) : '';
                                
                                $where = [];
                                if(!empty($search)) {
                                    $where[] = "(nama_menu LIKE '%$search%' OR lokasi LIKE '%$search%')";
                                }
                                if(!empty($lokasi)) {
                                    $where[] = "lokasi = '$lokasi'";
                                }
                                
                                $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
                                
                                // Pagination
                                $limit = 7;
                                $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
                                $offset = ($page - 1) * $limit;
                                
                                // Get total rows
                                $totalQuery = mysqli_query($conn, "SELECT COUNT(*) as total FROM menu $whereClause");
                                $totalRow = mysqli_fetch_assoc($totalQuery);
                                $totalRows = $totalRow['total'];
                                $totalPages = ceil($totalRows / $limit);
                                
                                // Get menu items with product count
                                $query = mysqli_query($conn, "
                                    SELECT m.*, 
                                           DATE_FORMAT(m.created_at, '%d %M %Y') as tanggal, 
                                           DATE_FORMAT(m.created_at, '%H:%i') as jam,
                                           COUNT(dm.id_produk) as jumlah_produk
                                    FROM menu m
                                    LEFT JOIN detail_menu dm ON m.id_menu = dm.id_menu
                                    $whereClause 
                                    GROUP BY m.id_menu, m.nama_menu, m.lokasi, m.file_gambar, m.created_at
                                    ORDER BY m.id_menu DESC 
                                    LIMIT $offset, $limit
                                ");
                                
                                $no = $offset + 1;
                                
                                if(mysqli_num_rows($query) > 0):
                                    while($row = mysqli_fetch_assoc($query)):
                                        $imagePath = '../assets/images/menu/' . $row['file_gambar'];
                                        $placeholder = 'https://via.placeholder.com/150x150/cccccc/666666?text=No+Image';
                                        $imageSrc = (!empty($row['file_gambar']) && file_exists($imagePath)) ? $imagePath : $placeholder;
                                        
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td class="fw-bold text-custom-primary">
                                        <?php echo htmlspecialchars($row['nama_menu']); ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-lokasi bg-primary">
                                        <i class="bi bi-geo-alt-fill me-1"></i>
                                            <?php echo htmlspecialchars($row['lokasi']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if(!empty($row['file_gambar'])): ?>
                                            <button type="button" class="btn btn-link p-0 border-0" data-bs-toggle="modal" 
                                                    data-bs-target="#imageModal<?php echo $row['id_menu']; ?>">
                                                <img src="<?php echo $imageSrc; ?>" 
                                                     alt="<?php echo htmlspecialchars($row['nama_menu']); ?>"
                                                     class="img-thumbnail rounded shadow-sm"
                                                     style="width: 60px; height: 60px; object-fit: cover;"
                                                     onerror="this.src='<?php echo $placeholder; ?>'">
                                            </button>
                                            
                                            <!-- Modal -->
                                            <div class="modal fade" id="imageModal<?php echo $row['id_menu']; ?>" tabindex="-1">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title"><?php echo htmlspecialchars($row['nama_menu']); ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body text-center">
                                                            <img src="<?php echo $imageSrc; ?>" 
                                                                 alt="<?php echo htmlspecialchars($row['nama_menu']); ?>"
                                                                 class="img-fluid rounded"
                                                                 style="max-height: 70vh; object-fit: contain;"
                                                                 onerror="this.src='<?php echo $placeholder; ?>'">
                                                        </div>
                                                        <div class="modal-footer">
                                                            <small class="text-muted me-auto">
                                                                File: <?php echo htmlspecialchars($row['file_gambar']); ?>
                                                            </small>
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <img src="<?php echo $placeholder; ?>" 
                                                 alt="Tidak ada gambar"
                                                 class="img-thumbnail rounded"
                                                 style="width: 60px; height: 60px;">
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $row['jumlah_produk'] > 0 ? 'bg-success' : 'bg-warning'; ?>">
                                            <i class="bi bi-box"></i> <?php echo $row['jumlah_produk']; ?> produk
                                        </span>
                                    </td>
                                    <td>
                                        <small class="d-block">
                                            <i class="bi bi-calendar"></i> <?php echo $row['tanggal']; ?>
                                        </small>
                                        <small class="text-muted">
                                            <i class="bi bi-clock"></i> <?php echo $row['jam']; ?>
                                        </small>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <a href="menu.php?action=add_product&id=<?php echo $row['id_menu']; ?>" 
                                               class="btn btn-add-product btn-action" title="Tambah Produk">
                                                <i class="bi bi-plus-lg"></i> Produk
                                            </a>
                                            <a href="menu.php?action=update&id=<?php echo $row['id_menu']; ?>" 
                                               class="btn btn-warning btn-action" title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <a href="menu.php?action=delete&id=<?php echo $row['id_menu']; ?>" 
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
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="bi bi-menu-button" style="font-size: 3rem;"></i><br>
                                        Tidak ada data menu yang ditemukan.
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <p class="text-muted small mt-3">Total: <strong><?= $totalRows; ?></strong> Menu</p>

                    <?php if($totalPages > 1): ?>
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center pt-3">
                            <?php 
                            $base_url = "menu.php?action=read";
                            if (isset($_GET['search']) && !empty($_GET['search'])) {
                                $base_url .= "&search=" . urlencode($_GET['search']);
                            }
                            if (isset($_GET['lokasi']) && !empty($_GET['lokasi'])) {
                                $base_url .= "&lokasi=" . urlencode($_GET['lokasi']);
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
    
    // Confirmation for product removal
    document.addEventListener('DOMContentLoaded', function() {
        const removeForms = document.querySelectorAll('form[action*="remove_product"]');
        removeForms.forEach(form => {
            form.addEventListener('submit', function(e) {
                if (!confirm('Apakah Anda yakin ingin menghapus produk ini dari menu?')) {
                    e.preventDefault();
                }
            });
        });
    });
    </script>
</body>
</html>