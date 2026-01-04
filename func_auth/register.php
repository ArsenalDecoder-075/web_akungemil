<?php
session_start();
include "../koneksi.php";

if (isset($_POST['register'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']); // Security fix
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Cek apakah nama sudah ada
    $stmt = $conn->prepare("SELECT id_pengguna FROM pengguna WHERE nama = ?");
    $stmt->bind_param("s", $nama);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows > 0) {
        $alert = "Nama sudah digunakan!";
    } else {
        // Insert menggunakan prepared statement
        $stmt = $conn->prepare("INSERT INTO pengguna (nama, password) VALUES (?, ?)");
        $stmt->bind_param("ss", $nama, $password);
        
        if ($stmt->execute()) {
            // Ambil data yang baru saja diinsert
            $_SESSION['id_pengguna'] = $stmt->insert_id; // ID yang baru dibuat
            $_SESSION['nama'] = $nama;
            
            header("Location: ../halaman/mainpage.php");
            exit;
        } else {
            $alert = "Registrasi gagal: " . $conn->error;
        }
    }
    $stmt->close();
}
?>

<html>
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>AkuNgemil - Register</title>

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" type="text/css" href="../assets/css/bootstrap.css" />

    <!-- Bootstrap Icons -->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css"
    />
</head>
<body style="background-color: #99D2B2;">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <img src="../assets/images/akungemil-logo.png" class="img-fluid pb-2">
                <div class="card shadow">
                    <div class="card-body">

                        <h3 class="text-center mb-4">Registrasi</h3>

                        <?php if (!empty($alert)): ?>
                            <div class="alert alert-info"><?= $alert ?></div>
                        <?php endif; ?>

                        <form action="" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Nama</label>
                                <input type="text" name="nama" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>

                            <button class="btn btn-primary w-100" name="register">Daftar</button>

                            <p class="mt-3 text-center">
                                Sudah punya akun? <a href="login.php">Login</a>
                            </p>
                            <p class="mt-3 text-center">
                                Kamu pegawai? <a href="../crud/navigasi.html">Pergi ke sini</a>
                            </p>
                        </form>

                    </div>
                </div>

            </div>
        </div>
    </div>
</body>
  

</html>
