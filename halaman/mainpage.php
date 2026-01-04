<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../func_auth/login.php");
    exit;
}

require_once '../koneksi.php';

$id_pengguna = $_SESSION['id_pengguna'];
$nama_user = $_SESSION['nama'];

// Ambil produk dengan harga termahal dari database
$sql_produk = "SELECT * FROM produk ORDER BY harga_satuan DESC, nama_produk ASC";
$result_produk = mysqli_query($conn, $sql_produk);
$produk = [];
if ($result_produk) {
    $produk = mysqli_fetch_all($result_produk, MYSQLI_ASSOC);
}

/* ===============================
    🔴 DAFTAR BEST SELLER
   =============================== */
$best_sellers = [
    "Soto Ayam",
    "Mie Goreng Jawa",
    "Ketoprak",
];

/* ===============================
    LOGIKA PENGURUTAN (SORTING)
    Memastikan Best Seller di baris pertama
   =============================== */
usort($produk, function($a, $b) use ($best_sellers) {
    $a_is_best = in_array($a['nama_produk'], $best_sellers) ? 1 : 0;
    $b_is_best = in_array($b['nama_produk'], $best_sellers) ? 1 : 0;
    
    // Jika status best seller berbeda, yang '1' (true) naik ke atas
    if ($a_is_best !== $b_is_best) {
        return $b_is_best - $a_is_best;
    }
    // Jika sama-sama best seller atau sama-sama biasa, urutkan berdasarkan harga (desc) lalu nama
    if ($b['harga_satuan'] != $a['harga_satuan']) {
        return $b['harga_satuan'] - $a['harga_satuan'];
    }
    return strcmp($a['nama_produk'], $b['nama_produk']);
});

// Kategorikan produk yang sudah tersortir
$makanan = [];
$minuman = [];

foreach ($produk as $item) {
    if (strtolower($item['kategori']) === 'makanan') {
        $makanan[] = $item;
    } else if (strtolower($item['kategori']) === 'minuman') {
        $minuman[] = $item;
    }
}

// Fungsi untuk mendapatkan gambar produk dari folder assets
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
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AkuNgemil - Website Orderan Kantin</title>

    <link rel="stylesheet" href="../assets/css/bootstrap.css">
    <link rel="stylesheet" href="../assets/css/custom.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">

    <style>
        body { background: #f4f6f9; font-family: 'Poppins', sans-serif; }
        .navbar { background: rgba(255,255,255,0.75) !important; backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px); border-bottom: 1px solid rgba(255,255,255,0.3); }
        .navbar .nav-link { font-weight: 600; color: #333; }
        .navbar .nav-link.active { color: #0d6efd; }
        .filter-bar { background: white; padding: 18px 22px; border-radius: 18px; box-shadow: 0 12px 35px rgba(0,0,0,0.08); margin-top: 25px; margin-bottom: 30px; }
        .nav-pills .nav-link { border-radius: 12px; font-weight: 600; color: #555; transition: all 0.3s ease; }
        .nav-pills .nav-link.active { background: linear-gradient(135deg, #2563eb, #3b82f6); box-shadow: 0 8px 15px rgba(37, 99, 235, 0.4); }
        .search-input { border-radius: 14px; padding-left: 42px; }
        .search-icon { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #999; }
        
        /* Welcome section dengan gradient yang lebih menarik */
        .welcome-section { 
            background: linear-gradient(135deg, #1e293b, #0f172a, #334155); 
            background-size: 300% 300%; 
            animation: gradient-shift 15s ease infinite; 
            color: white; 
            padding: 70px 0; 
            border-radius: 35px; 
            margin-bottom: 40px; 
            position: relative;
            overflow: hidden;
        }
        .welcome-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.03" d="M0,128L48,122.7C96,117,192,107,288,106.7C384,107,480,117,576,138.7C672,160,768,192,864,181.3C960,171,1056,117,1152,112C1248,107,1344,149,1392,170.7L1440,192L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
            background-size: cover;
            background-position: center;
        }
        @keyframes gradient-shift { 
            0% { background-position: 0% 50%; } 
            50% { background-position: 100% 50%; } 
            100% { background-position: 0% 50%; } 
        }
        .welcome-section h1 { 
            font-size: 40px; 
            font-weight: 800;
            position: relative;
            z-index: 1;
        }
        .welcome-section .lead {
            position: relative;
            z-index: 1;
        }
        
        /* Info harga termahal */
        .price-highlight {
            background: linear-gradient(45deg, #f59e0b, #fbbf24);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 14px;
            margin-top: 10px;
            display: inline-block;
        }
        
        .product-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); 
            gap: 28px; 
        }
        .product-card { 
            background: linear-gradient(180deg, #ffffff, #f9fafb); 
            border-radius: 22px; 
            padding: 22px; 
            box-shadow: 0 12px 30px rgba(0,0,0,0.08); 
            transition: 0.35s ease; 
            border: 1px solid #eef0f4; 
            position: relative; 
            display: flex; 
            flex-direction: column; 
            height: 100%; 
        }
        .product-card:hover { 
            transform: translateY(-8px); 
            box-shadow: 0 20px 45px rgba(0,0,0,0.12); 
        }
        .best-seller-badge { 
            position: absolute; 
            top: 0; 
            right: 0; 
            background: linear-gradient(45deg, #ff4e50, #f9d423); 
            color: white; 
            font-weight: 700; 
            font-size: 11px; 
            padding: 6px 15px; 
            border-radius: 0 22px 0 12px; 
            letter-spacing: 0.5px; 
            box-shadow: 0 4px 10px rgba(255, 78, 80, 0.5); 
            z-index: 10; 
        }
        .product-name { 
            font-weight: 800; 
            font-size: 17px; 
            min-height: 44px; 
            margin-bottom: 6px; 
        }
        .product-price { 
            margin-top: auto; 
            font-size: 19px; 
            font-weight: 800; 
            color: #1d4ed8; 
        }
        .view-details-btn { 
            width: 100%; 
            background: linear-gradient(135deg, #2563eb, #3b82f6); 
            border: none; 
            color: white; 
            padding: 11px; 
            border-radius: 14px; 
            transition: all 0.2s ease; 
        }
        .view-details-btn:hover {
            background: linear-gradient(135deg, #1d4ed8, #2563eb);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.4);
        }
        .product-image { 
            width: 100%; 
            height: 160px; 
            object-fit: cover; 
            border-radius: 16px; 
            margin-bottom: 14px; 
            transition: transform 0.3s ease;
        }
        .product-image:hover {
            transform: scale(1.03);
        }
        .site-footer { 
            background: linear-gradient(135deg, #0f172a, #1e293b); 
            color: #e5e7eb; 
            margin-top: 80px; 
            padding: 60px 0 20px; 
        }
        .footer-bottom { 
            text-align: center; 
            padding-top: 40px; 
            border-top: 1px solid rgba(255,255,255,0.1); 
            font-size: 14px; 
        }
        
        /* Styling untuk kategori */
        .category-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            z-index: 1;
        }
        
        /* Styling untuk harga tertinggi */
        .highest-price-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: linear-gradient(45deg, #dc2626, #ef4444);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            z-index: 1;
        }
    </style>
</head>

<body>

<nav class="navbar navbar-expand-lg sticky-top shadow-sm">
    <div class="container">
        <img src="../assets/images/akungemil-logo.png" style="max-height:45px;">
        <ul class="navbar-nav ms-auto align-items-center">
            <li class="nav-item"><a class="nav-link active" href="#"><i class="bi bi-house"></i> Beranda</a></li>
            <li class="nav-item"><a class="nav-link" href="pesanan.php">Pesan</a></li>
            <li class="nav-item"><a class="nav-link" href="keranjang.php">Keranjang</a></li>
            <li class="nav-item"><a class="nav-link" href="riwayat.php">Riwayat</a></li>
        </ul>
        <button class="btn btn-outline-danger ms-3" onclick="confirmLogout()">Logout</button>
    </div>
</nav>

<div class="container">
    <div class="filter-bar">
        <div class="row align-items-center">
            <div class="col-md-6">
                <ul class="nav nav-pills">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-makanan">
                            <i class="bi bi-burger"></i> Makanan
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-minuman">
                            <i class="bi bi-cup-straw"></i> Minuman
                        </button>
                    </li>
                </ul>
            </div>
            <div class="col-md-6 position-relative">
                <i class="bi bi-search search-icon"></i>
                <input type="text" id="searchInput" class="form-control search-input" placeholder="Cari produk...">
            </div>
        </div>
    </div>

    <section class="welcome-section text-center">
        <h1>Halo <?= htmlspecialchars($nama_user) ?> 👋</h1>
        <p class="lead">Pesan makanan favoritmu tanpa antri, cepat & praktis</p>
        <div class="mt-3">
            <span class="price-highlight">
                <i class="bi bi-trophy-fill me-2"></i>Produk dengan harga termahal ditampilkan teratas!
            </span>
        </div>
    </section>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-makanan">
            <div class="product-grid">
                <?php 
                if (count($makanan) > 0):
                    $highestPrice = max(array_column($makanan, 'harga_satuan'));
                    foreach ($makanan as $item): 
                        $isHighestPrice = ($item['harga_satuan'] == $highestPrice);
                        $imageSrc = getGambarProduk($item['file_gambar'], $item['nama_produk']);
                ?>
                    <div class="product-card">
                        <?php if (in_array($item['nama_produk'], $best_sellers)): ?>
                            <div class="best-seller-badge">BEST SELLER 🔥</div>
                        <?php endif; ?>
                        
                        <div class="category-badge">
                            <i class="bi bi-burger"></i> <?= htmlspecialchars($item['kategori']) ?>
                        </div>
                        
                        <?php if ($isHighestPrice): ?>
                            <div class="highest-price-badge">
                                <i class="bi bi-crown"></i> TERMAHAL
                            </div>
                        <?php endif; ?>
                        
                        <img src="<?= $imageSrc ?>" 
                             class="product-image" 
                             alt="<?= htmlspecialchars($item['nama_produk']) ?>"
                             onerror="this.src='https://via.placeholder.com/400x300?text=<?= urlencode($item['nama_produk']) ?>'">
                        
                        <h5 class="product-name"><?= htmlspecialchars($item['nama_produk']) ?></h5>
                        
                        <?php if (!empty($item['desc_produk'])): ?>
                            <p class="text-muted small mb-2"><?= htmlspecialchars(substr($item['desc_produk'], 0, 60)) ?>...</p>
                        <?php else: ?>
                            <p class="text-muted small mb-2">Makanan lezat favorit</p>
                        <?php endif; ?>
                        
                        <div class="product-price">
                            Rp <?= number_format($item['harga_satuan'],0,',','.') ?>
                            <?php if ($isHighestPrice): ?>
                                <span class="badge bg-danger ms-2">Termahal</span>
                            <?php endif; ?>
                        </div>
                        
                        <button class="view-details-btn mt-3" 
                                onclick='showProductDetails(<?= json_encode($item) ?>)'>
                            <i class="bi bi-eye me-1"></i> Lihat Detail
                        </button>
                    </div>
                <?php 
                    endforeach;
                else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="bi bi-burger" style="font-size: 4rem; color: #ccc;"></i>
                        <h4 class="mt-3 text-muted">Belum ada produk makanan</h4>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-minuman">
            <div class="product-grid">
                <?php 
                if (count($minuman) > 0):
                    $highestPrice = max(array_column($minuman, 'harga_satuan'));
                    foreach ($minuman as $item): 
                        $isHighestPrice = ($item['harga_satuan'] == $highestPrice);
                        $imageSrc = getGambarProduk($item['file_gambar'], $item['nama_produk']);
                ?>
                    <div class="product-card">
                        <?php if (in_array($item['nama_produk'], $best_sellers)): ?>
                            <div class="best-seller-badge">BEST SELLER 🔥</div>
                        <?php endif; ?>
                        
                        <div class="category-badge">
                            <i class="bi bi-cup-straw"></i> <?= htmlspecialchars($item['kategori']) ?>
                        </div>
                        
                        <?php if ($isHighestPrice): ?>
                            <div class="highest-price-badge">
                                <i class="bi bi-crown"></i> TERMAHAL
                            </div>
                        <?php endif; ?>
                        
                        <img src="<?= $imageSrc ?>" 
                             class="product-image" 
                             alt="<?= htmlspecialchars($item['nama_produk']) ?>"
                             onerror="this.src='https://via.placeholder.com/400x300?text=<?= urlencode($item['nama_produk']) ?>'">
                        
                        <h5 class="product-name"><?= htmlspecialchars($item['nama_produk']) ?></h5>
                        
                        <?php if (!empty($item['desc_produk'])): ?>
                            <p class="text-muted small mb-2"><?= htmlspecialchars(substr($item['desc_produk'], 0, 60)) ?>...</p>
                        <?php else: ?>
                            <p class="text-muted small mb-2">Minuman segar pilihan</p>
                        <?php endif; ?>
                        
                        <div class="product-price">
                            Rp <?= number_format($item['harga_satuan'],0,',','.') ?>
                            <?php if ($isHighestPrice): ?>
                                <span class="badge bg-danger ms-2">Termahal</span>
                            <?php endif; ?>
                        </div>
                        
                        <button class="view-details-btn mt-3" 
                                onclick='showProductDetails(<?= json_encode($item) ?>)'>
                            <i class="bi bi-eye me-1"></i> Lihat Detail
                        </button>
                    </div>
                <?php 
                    endforeach;
                else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="bi bi-cup-straw" style="font-size: 4rem; color: #ccc;"></i>
                        <h4 class="mt-3 text-muted">Belum ada produk minuman</h4>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="modal fade" id="productDetailModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Produk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="productDetailContent"></div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <a href="pesanan.php" class="btn btn-primary">
                        <i class="bi bi-cart-plus me-1"></i> Pesan Produk
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="site-footer">
    <div class="container">
        <div class="row">
            <div class="col-md-6 mb-4">
                <h4>AkuNgemil</h4>
                <p>Platform pemesanan makanan kantin tercepat dan termudah.</p>
            </div>
            <div class="col-md-6 mb-4">
                <h4>Kontak Kami</h4>
                <ul class="list-unstyled">
                    <li><i class="bi bi-geo-alt"></i> Jl. Makan Enak No. 123, Jakarta</li>
                    <li><i class="bi bi-envelope"></i> info@akungemil.com</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">© 2023 AkuNgemil. Hak Cipta Dilindungi.</div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showProductDetails(item) {
    const formattedPrice = new Intl.NumberFormat('id-ID', { 
        style: 'currency', 
        currency: 'IDR', 
        minimumFractionDigits: 0 
    }).format(item.harga_satuan);
    
    // Ambil gambar dari file_gambar atau placeholder
    const imageUrl = item.file_gambar ? 
        `../assets/images/produk/${item.file_gambar}` : 
        `https://via.placeholder.com/600x400?text=${encodeURIComponent(item.nama_produk)}`;
    
    // Cek apakah produk ini memiliki harga tertinggi dalam kategorinya
    const category = item.kategori.toLowerCase();
    const allItems = category === 'makanan' ? 
        <?= json_encode($makanan) ?> : 
        <?= json_encode($minuman) ?>;
    const highestPriceInCategory = Math.max(...allItems.map(p => p.harga_satuan));
    const isHighestPrice = item.harga_satuan === highestPriceInCategory;
    
    document.getElementById('productDetailContent').innerHTML = `
        <div class="row">
            <div class="col-md-6">
                <img src="${imageUrl}" 
                     class="img-fluid rounded mb-3" 
                     style="max-height: 300px; object-fit: cover; width: 100%;"
                     alt="${item.nama_produk}"
                     onerror="this.src='https://via.placeholder.com/600x400?text=${encodeURIComponent(item.nama_produk)}'">
            </div>
            <div class="col-md-6">
                <h4>${item.nama_produk}</h4>
                <span class="badge ${item.kategori === 'Makanan' ? 'bg-warning' : 'bg-info'}">
                    <i class="bi ${item.kategori === 'Makanan' ? 'bi-burger' : 'bi-cup-straw'} me-1"></i>
                    ${item.kategori}
                </span>
                ${isHighestPrice ? '<span class="badge bg-danger ms-2"><i class="bi bi-crown me-1"></i>Produk Termahal</span>' : ''}
                ${<?= json_encode($best_sellers) ?>.includes(item.nama_produk) ? '<span class="badge bg-danger ms-2"><i class="bi bi-fire me-1"></i>BEST SELLER</span>' : ''}
                
                <h5 class="mt-3">${formattedPrice}</h5>
                
                ${item.desc_produk ? `
                    <div class="mt-3">
                        <h6>Deskripsi:</h6>
                        <p class="text-muted">${item.desc_produk}</p>
                    </div>
                ` : ''}
                
                <div class="mt-4">
                    <h6>Informasi Produk:</h6>
                    <ul class="list-unstyled">
                        <li><i class="bi bi-check-circle text-success me-2"></i>Produk berkualitas tinggi</li>
                        <li><i class="bi bi-check-circle text-success me-2"></i>Siap dipesan kapan saja</li>
                        <li><i class="bi bi-check-circle text-success me-2"></i>Harga sudah termasuk pajak</li>
                    </ul>
                </div>
            </div>
        </div>
    `;
    new bootstrap.Modal(document.getElementById('productDetailModal')).show();
}

document.getElementById('searchInput').addEventListener('keyup', function(){
    const key = this.value.toLowerCase();
    document.querySelectorAll('.product-card').forEach(card=>{
        const productName = card.querySelector('.product-name').textContent.toLowerCase();
        const productDesc = card.querySelector('.text-muted')?.textContent.toLowerCase() || '';
        card.style.display = (productName.includes(key) || productDesc.includes(key)) ? 'flex' : 'none';
    });
});

function confirmLogout() {
    if (confirm("Yakin logout?")) { 
        window.location.href = "../func_auth/logout.php"; 
    }
}
</script>
</body>
</html>