<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

// ambil data pengaturan bandara
$set_query = mysqli_query($conn, "SELECT * FROM settings LIMIT 1");
$setting = mysqli_fetch_assoc($set_query);
$nama_bandara = $setting['nama_bandara'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Penerbangan - <?= $nama_bandara ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; font-family: 'Segoe UI', sans-serif; }
        .table-container { background: white; border-radius: 15px; padding: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .navbar { background: #1e293b; border-bottom: 4px solid #3b82f6; }
        @media print { .no-print { display: none; } } /* sembunyikan tombol saat cetak */
    </style>
</head>
<body>

<nav class="navbar navbar-dark shadow-sm mb-4 no-print">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">✈️ KEMBALI KE DASHBOARD</a>
    </div>
</nav>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold m-0 text-dark">RIWAYAT OPERASIONAL APRON</h2>
            <p class="text-muted m-0"><?= strtoupper($nama_bandara) ?></p>
        </div>
        <button onclick="window.print()" class="btn btn-dark no-print">🖨️ Cetak Laporan</button>
    </div>

    <div class="table-container">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Gate</th>
                    <th>Maskapai</th>
                    <th>Kode Pesawat</th>
                    <th>Waktu Masuk</th>
                    <th>Waktu Keluar</th>
                    <th>Durasi Parkir</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // join dengan tabel gates untuk dapat nomor gatenya
                $sql = "SELECT g.nomor_gate, p.* FROM parkir_pesawat p 
                        JOIN gates g ON p.id_gate = g.id_gate 
                        WHERE p.waktu_keluar IS NOT NULL 
                        ORDER BY p.waktu_keluar DESC";
                $res = mysqli_query($conn, $sql);
                
                if (mysqli_num_rows($res) == 0) {
                    echo "<tr><td colspan='6' class='text-center py-4 text-muted'>belum ada riwayat penerbangan.</td></tr>";
                }

                while ($h = mysqli_fetch_assoc($res)) {
                    // hitung selisih waktu asli
                    $masuk = new DateTime($h['waktu_masuk']);
                    $keluar = new DateTime($h['waktu_keluar']);
                    $diff = $masuk->diff($keluar);
                    ?>
                    <tr>
                        <td class="fw-bold text-primary"><?= $h['nomor_gate'] ?></td>
                        <td><?= $h['maskapai'] ?></td>
                        <td><span class="badge bg-secondary"><?= $h['kode_penerbangan'] ?></span></td>
                        <td><small><?= date('d/m H:i', strtotime($h['waktu_masuk'])) ?></small></td>
                        <td><small><?= date('d/m H:i', strtotime($h['waktu_keluar'])) ?></small></td>
                        <td>
                            <?php 
                                if ($diff->h > 0) echo $diff->h . " jam ";
                                echo $diff->i . " menit";
                            ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    
    <div class="mt-4 text-center text-muted small no-print">
        <p>Aplikasi AMS - Sistem Manajemen Apron Digital &copy; 2026</p>
    </div>
</div>

</body>
</html>