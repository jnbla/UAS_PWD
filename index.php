<?php
session_start();
// proteksi halaman login
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
// pastikan session role tersedia
if (!isset($_SESSION['role'])) {
    $_SESSION['role'] = '';
}
include 'koneksi.php';

// ambil data pengaturan bandara
$set_query = mysqli_query($conn, "SELECT * FROM settings LIMIT 1");
$setting = mysqli_fetch_assoc($set_query);
$nama_bandara = $setting['nama_bandara'];

// logika untuk update nama bandara
if (isset($_POST['update_setting'])) {
    $baru = mysqli_real_escape_string($conn, $_POST['nama_bandara_baru']);
    mysqli_query($conn, "UPDATE settings SET nama_bandara = '$baru' WHERE id_setting = 1");
    header("Location: index.php");
    exit;
}

// logika check-in pesawat
if (isset($_POST['checkin'])) {
    $id_gate = $_POST['id_gate'];
    $tipe_input = $_POST['tipe_pesawat_input'];
    $maskapai = mysqli_real_escape_string($conn, $_POST['maskapai']);
    $kode = mysqli_real_escape_string($conn, $_POST['kode_penerbangan']);
    
    // ambil durasi rencana (cek jika manual)
    $durasi = $_POST['durasi_rencana'];
    if ($durasi == 'manual') {
        $durasi = $_POST['durasi_manual'];
    }

    // validasi tipe pesawat vs tipe gate
    $g_query = mysqli_query($conn, "SELECT tipe_pesawat FROM gates WHERE id_gate = '$id_gate'");
    $g = mysqli_fetch_assoc($g_query);
    
    $size = ['Small' => 1, 'Medium' => 2, 'Large' => 3];
    if ($size[$tipe_input] > $size[$g['tipe_pesawat']]) {
        echo "<script>alert('error: pesawat terlalu besar untuk gate ini!'); window.location='index.php';</script>";
        exit;
    } else {
        mysqli_query($conn, "INSERT INTO parkir_pesawat (id_gate, maskapai, kode_penerbangan, tipe_pesawat_input, durasi_rencana) 
                            VALUES ('$id_gate', '$maskapai', '$kode', '$tipe_input', '$durasi')");
        mysqli_query($conn, "UPDATE gates SET status_gate = 'Terisi' WHERE id_gate = '$id_gate'");
        header("Location: index.php");
        exit;
    }
}

// logika check-out (masuk status cleaning)
if (isset($_GET['checkout'])) {
    $id_p = $_GET['checkout'];
    $id_g = $_GET['gate'];
    mysqli_query($conn, "UPDATE parkir_pesawat SET waktu_keluar = NOW() WHERE id_parkir = '$id_p'");
    mysqli_query($conn, "UPDATE gates SET status_gate = 'Cleaning' WHERE id_gate = '$id_g'");
    header("Location: index.php");
    exit;
}

// logika selesai cleaning
if (isset($_GET['selesai_cleaning'])) {
    $id_g = $_GET['selesai_cleaning'];
    mysqli_query($conn, "UPDATE gates SET status_gate = 'Tersedia' WHERE id_gate = '$id_g'");
    header("Location: index.php");
    exit;
}

// logika maintenance
if (isset($_GET['toggle_maint'])) {
    $id = $_GET['toggle_maint'];
    $st = $_GET['status'];
    $new_st = ($st == 'Maintenance') ? 'Tersedia' : 'Maintenance';
    mysqli_query($conn, "UPDATE gates SET status_gate = '$new_st' WHERE id_gate = '$id'");
    header("Location: index.php");
    exit;
}

// logika tambah gate
if (isset($_POST['tambah_gate'])) {
    $nomor = mysqli_real_escape_string($conn, $_POST['nomor_gate']);
    $tipe = $_POST['tipe_pesawat'];
    mysqli_query($conn, "INSERT INTO gates (nomor_gate, tipe_pesawat, status_gate) VALUES ('$nomor', '$tipe', 'Tersedia')");
    header("Location: index.php");
    exit;
}

// logika hapus gate
if (isset($_GET['hapus_gate'])) {
    $id = $_GET['hapus_gate'];
    mysqli_query($conn, "DELETE FROM gates WHERE id_gate = '$id'");
    header("Location: index.php");
    exit;
}

// filter & search
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';
$sql = "SELECT g.*, p.id_parkir, p.maskapai, p.kode_penerbangan, p.waktu_masuk, p.durasi_rencana 
        FROM gates g 
        LEFT JOIN parkir_pesawat p ON g.id_gate = p.id_gate AND p.waktu_keluar IS NULL 
        WHERE g.nomor_gate LIKE '%$search%'";
if ($filter != '') { $sql .= " AND g.status_gate = '$filter'"; }
$sql .= " ORDER BY g.nomor_gate ASC";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>AMS - <?= $nama_bandara ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
<audio id="alertSound" src="https://www.soundjay.com/buttons/beep-08b.mp3" preload="auto"></audio>

<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="#">
            <span style="font-size: 1.5rem;"></span> <?= strtoupper($nama_bandara) ?>
        </a>
        <div class="ms-auto d-flex align-items-center">
            <div id="clock" class="me-4 d-none d-md-block text-muted small fw-bold"></div>
            <div class="dropdown">
                <button class="btn btn-light btn-sm dropdown-toggle shadow-sm" data-bs-toggle="dropdown">
                    hi, <?= $_SESSION['user'] ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                    <?php if ($_SESSION['role'] == 'admin'): ?>
                    <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#modalSetting">settings</a></li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php">logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="container">
    <?php
    $st_total = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM gates"));
    $st_terisi = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM gates WHERE status_gate='Terisi'"));
    $st_ready = $st_total - $st_terisi;
    ?>
    <div class="row mb-4 g-3">
        <div class="col-md-4">
            <div class="card p-4 text-center">
                <small class="text-muted fw-bold">TOTAL GATES</small>
                <h2 class="fw-bold m-0" style="color: var(--primary);"><?= $st_total ?></h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4 text-center">
                <small class="text-muted fw-bold">AVAILABLE</small>
                <h2 class="fw-bold m-0 text-success"><?= $st_ready ?></h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4 text-center">
                <small class="text-muted fw-bold">OCCUPIED</small>
                <h2 class="fw-bold m-0 text-danger"><?= $st_terisi ?></h2>
            </div>
        </div>
    </div>

    <div class="card p-3 mb-4 border-0">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="cari gate..." value="<?= $search ?>">
            </div>
            <div class="col-md-3">
                <select name="filter" class="form-select">
                    <option value="">semua status</option>
                    <option value="Tersedia" <?= $filter=='Tersedia'?'selected':'' ?>>tersedia</option>
                    <option value="Terisi" <?= $filter=='Terisi'?'selected':'' ?>>terisi</option>
                    <option value="Cleaning" <?= $filter=='Cleaning'?'selected':'' ?>>cleaning</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100 shadow-sm">filter</button>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <?php if ($_SESSION['role'] == 'admin'): ?>
                <button type="button" class="btn btn-success w-100 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahGate">+</button>
                <?php endif; ?>
                <a href="history.php" class="btn btn-outline-dark w-100 shadow-sm">history</a>
            </div>
        </form>
    </div>

    <div class="row row-cols-1 row-cols-md-4 g-4">
        <?php
        $res = mysqli_query($conn, $sql);
        while ($row = mysqli_fetch_assoc($res)) {
            $st = $row['status_gate'];
            $c_class = 'status-available';
            if($st == 'Terisi') $c_class = 'status-occupied';
            if($st == 'Cleaning') $c_class = 'status-cleaning';
            if($st == 'Maintenance') $c_class = 'status-maintenance';
        ?>
        <div class="col">
            <div class="card h-100 gate-card <?= $c_class ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-light text-dark shadow-sm" style="border-radius: 8px;"><?= $row['tipe_pesawat'] ?></span>
                        <div class="dropdown">
                            <button class="btn btn-sm p-0" data-bs-toggle="dropdown">⋮</button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                <li><a class="dropdown-item" href="index.php?toggle_maint=<?= $row['id_gate'] ?>&status=<?= $st ?>">maintenance</a></li>
                                <?php if ($_SESSION['role'] == 'admin'): ?>
                                <li><a class="dropdown-item text-danger" href="index.php?hapus_gate=<?= $row['id_gate'] ?>" onclick="return confirm('hapus gate?')">hapus</a></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                    
                    <h2 class="gate-number text-center"><?= $row['nomor_gate'] ?></h2>

                    <?php if ($st == 'Terisi'): 
                        $in = strtotime($row['waktu_masuk']);
                        $out = $in + ($row['durasi_rencana'] * 60);
                    ?>
                        <div class="bg-white p-3 rounded-4 border mb-3 shadow-sm">
                            <div class="fw-bold small text-truncate"><?= $row['maskapai'] ?></div>
                            <div class="progress my-2" style="height: 8px;">
                                <div id="pb-<?= $row['id_gate'] ?>" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar"></div>
                            </div>
                            <div class="countdown small fw-bold text-primary" 
                                 id="timer-<?= $row['id_gate'] ?>"
                                 data-start="<?= date('Y-m-d H:i:s', $in) ?>"
                                 data-expire="<?= date('Y-m-d H:i:s', $out) ?>">
                                 hitung...
                            </div>
                        </div>
                        <a href="index.php?checkout=<?= $row['id_parkir'] ?>&gate=<?= $row['id_gate'] ?>" class="btn btn-danger btn-sm w-100 fw-bold shadow-sm">CHECK-OUT</a>
                    
                    <?php elseif ($st == 'Cleaning'): ?>
                        <div class="text-center py-3">
                            <div class="spinner-border spinner-border-sm text-warning mb-2"></div>
                            <div class="small fw-bold text-warning">CLEANING</div>
                            <a href="index.php?selesai_cleaning=<?= $row['id_gate'] ?>" class="btn btn-warning btn-sm w-100 mt-2 text-white shadow-sm">READY</a>
                        </div>
                    <?php elseif ($st == 'Maintenance'): ?>
                        <div class="text-center py-4 opacity-50"><div class="h4">⛔</div><div class="small fw-bold">CLOSED</div></div>
                    <?php else: ?>
                        <button class="btn btn-primary btn-sm w-100 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalCheckin<?= $row['id_gate'] ?>">ASSIGN</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalCheckin<?= $row['id_gate'] ?>" tabindex="-1">
            <div class="modal-dialog">
                <form action="" method="POST" class="modal-content border-0">
                    <div class="modal-header border-0"><h5 class="modal-title fw-bold">GATE <?= $row['nomor_gate'] ?></h5></div>
                    <div class="modal-body">
                        <input type="hidden" name="id_gate" value="<?= $row['id_gate'] ?>">
                        <input type="text" name="maskapai" class="form-control mb-3" placeholder="nama maskapai" required>
                        <input type="text" name="kode_penerbangan" class="form-control mb-3" placeholder="kode pesawat" required>
                        <div class="row g-2">
                            <div class="col-6">
                                <select name="tipe_pesawat_input" class="form-select">
                                    <option value="Small">small</option>
                                    <option value="Medium" selected>medium</option>
                                    <option value="Large">large</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <select name="durasi_rencana" class="form-select" onchange="toggleManual(this, '<?= $row['id_gate'] ?>')">
                                    <option value="30">30 menit</option>
                                    <option value="60">1 jam</option>
                                    <option value="120">2 jam</option>
                                    <option value="manual">Manual</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-3 d-none" id="manual-<?= $row['id_gate'] ?>">
                            <input type="number" name="durasi_manual" class="form-control" placeholder="menit">
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="checkin" class="btn btn-primary w-100">SIMPAN</button>
                    </div>
                </form>
            </div>
        </div>
        <?php } ?>
    </div>
</div>

<div class="modal fade" id="modalTambahGate" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form action="" method="POST" class="modal-content border-0">
            <div class="modal-body p-4 text-center">
                <h6 class="fw-bold mb-3">TAMBAH GATE</h6>
                <input type="text" name="nomor_gate" class="form-control mb-2" placeholder="nomor" required>
                <select name="tipe_pesawat" class="form-select mb-3">
                    <option value="Small">small</option><option value="Medium" selected>medium</option><option value="Large">large</option>
                </select>
                <button type="submit" name="tambah_gate" class="btn btn-success w-100">SIMPAN</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalSetting" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form action="" method="POST" class="modal-content border-0">
            <div class="modal-body p-4">
                <h6 class="fw-bold mb-3">AIRPORT NAME</h6>
                <input type="text" name="nama_bandara_baru" class="form-control mb-3" value="<?= $nama_bandara ?>">
                <button type="submit" name="update_setting" class="btn btn-primary w-100">UPDATE</button>   
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function updateClock() {
    const now = new Date();
    const options = { weekday: 'short', day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit', second: '2-digit' };
    document.getElementById('clock').innerHTML = now.toLocaleDateString('id-ID', options);
}
setInterval(updateClock, 1000);

let hasAlerted = {};
function updateCountdown() {
    document.querySelectorAll('.countdown').forEach(el => {
        const start = new Date(el.getAttribute('data-start')).getTime();
        const expire = new Date(el.getAttribute('data-expire')).getTime();
        const now = new Date().getTime();
        const gateId = el.id.split('-')[1];
        const pb = document.getElementById('pb-' + gateId);
        const remain = expire - now;

        if (remain < 0) {
            el.innerHTML = "WAKTU HABIS (OVERSTAY)";
            el.classList.replace('text-primary', 'text-danger');
            if (pb) { pb.style.width = "100%"; pb.classList.replace('bg-primary', 'bg-danger'); }
            el.closest('.gate-card').classList.add('overstay-danger');
            // mainkan suara jika belum pernah berbunyi untuk gate ini
            if (!hasAlerted[gateId]) {
                document.getElementById('alertSound').play();
                hasAlerted[gateId] = true;
                // tampilkan alert browser sederhana
                console.warn("Gate " + gateId + " Overstay!");
            }
        } else {
            const pct = ((now - start) / (expire - start)) * 100;
            if (pb) { pb.style.width = pct + "%"; if (pct > 80) pb.classList.replace('bg-primary', 'bg-warning'); }
            const h = Math.floor(remain / 3600000);
            const m = Math.floor((remain % 3600000) / 60000);
            const s = Math.floor((remain % 60000) / 1000);
            el.innerHTML = `sisa: ${h}j ${m}m ${s}s`;
        }
    });
}
setInterval(updateCountdown, 1000);

function toggleManual(sel, id) {
    const div = document.getElementById('manual-' + id);
    if(sel.value === 'manual') div.classList.remove('d-none');
    else div.classList.add('d-none');
}

updateClock();
updateCountdown();
</script>
</body>
</html>