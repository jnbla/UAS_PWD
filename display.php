<?php include 'koneksi.php'; ?>
<!DOCTYPE html>
<html>
<head>
    <title>FIDS - Flight Information Display System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #000; color: #ffc107; font-family: 'Courier New', Courier, monospace; }
        .fids-table { border-bottom: 2px solid #333; }
        .header-board { background: #222; padding: 20px; border-bottom: 5px solid #ffc107; }
        @keyframes blink { 0% { opacity: 1; } 50% { opacity: 0; } 100% { opacity: 1; } }
        .status-blink { animation: blink 1s infinite; color: #fff; }
    </style>
    <meta http-equiv="refresh" content="10"> </head>
<body>
    <div class="header-board d-flex justify-content-between align-items-center">
        <h1>DEPARTURES / KEBERANGKATAN</h1>
        <h2 id="clock"></h2>
    </div>
    <div class="container-fluid mt-4">
        <table class="table table-dark table-striped fids-table">
            <thead>
                <tr class="text-secondary">
                    <th>FLIGHT</th>
                    <th>AIRLINE</th>
                    <th>GATE</th>
                    <th>TIME IN</th>
                    <th>STATUS</th>
                </tr>
            </thead>
            <tbody style="font-size: 24px;">
                <?php
                $res = mysqli_query($conn, "SELECT g.nomor_gate, g.status_gate, p.* FROM gates g 
                       LEFT JOIN parkir_pesawat p ON g.id_gate = p.id_gate AND p.waktu_keluar IS NULL 
                       WHERE g.status_gate != 'Tersedia'");
                while($row = mysqli_fetch_assoc($res)) {
                    $status = $row['status_gate'];
                    $text_status = ($status == 'Terisi') ? 'BOARDING' : strtoupper($status);
                    $class_status = ($status == 'Terisi') ? 'status-blink' : '';
                    ?>
                    <tr>
                        <td><?= $row['kode_penerbangan'] ?? '---' ?></td>
                        <td><?= strtoupper($row['maskapai'] ?? 'MAINTENANCE') ?></td>
                        <td><?= $row['nomor_gate'] ?></td>
                        <td><?= isset($row['waktu_masuk']) ? date('H:i', strtotime($row['waktu_masuk'])) : '--:--' ?></td>
                        <td class="<?= $class_status ?>"><?= $text_status ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</body>
</html>