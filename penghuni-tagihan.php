<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'penghuni') {
    header("Location: login.php");
    exit;
}

$id_penghuni = (int) $_SESSION['id_penghuni'];
$pesan = "";

// Proses Konfirmasi Pembayaran oleh Penghuni
if (isset($_POST['ajukan_bayar'])) {
    $bulan_tagihan = mysqli_real_escape_string($conn, $_POST['bulan_tagihan']);
    $jumlah_bayar  = (int) $_POST['jumlah_bayar'];
    $tgl_bayar     = mysqli_real_escape_string($conn, $_POST['tgl_bayar']);
    $metode        = mysqli_real_escape_string($conn, $_POST['metode']);
    $catatan       = mysqli_real_escape_string($conn, $_POST['catatan']);

    if ($jumlah_bayar <= 0) {
        $pesan = "<div style='background:#fee2e2; color:#dc2626; padding:12px 16px; border-radius:10px; margin-bottom:16px; font-weight:600;'>Nominal pembayaran harus lebih dari Rp 0.</div>";
    } else {
        $cek = mysqli_query($conn, "SELECT * FROM pembayaran WHERE id_penghuni = $id_penghuni AND bulan_tagihan = '$bulan_tagihan'");
        if (mysqli_num_rows($cek) > 0) {
            $data_lama = mysqli_fetch_assoc($cek);
            if ($data_lama['status'] === 'Lunas') {
                $pesan = "<div style='background:#dcfce7; color:#15803d; padding:12px 16px; border-radius:10px; margin-bottom:16px; font-weight:600;'>Tagihan bulan $bulan_tagihan sudah berstatus Lunas.</div>";
            } else {
                $id_bayar_lama = (int) $data_lama['id_bayar'];
                mysqli_query($conn, "UPDATE pembayaran SET jumlah_bayar = $jumlah_bayar, tgl_bayar = '$tgl_bayar', metode = '$metode', catatan = '$catatan', status = 'Menunggu Verifikasi' WHERE id_bayar = $id_bayar_lama");
                $pesan = "<div style='background:#fef3c7; color:#b45309; padding:12px 16px; border-radius:10px; margin-bottom:16px; font-weight:600;'>Konfirmasi pembayaran untuk bulan $bulan_tagihan berhasil dikirim dan menunggu verifikasi admin!</div>";
            }
        } else {
            mysqli_query($conn, "INSERT INTO pembayaran (id_penghuni, bulan_tagihan, jumlah_bayar, tgl_bayar, metode, catatan, status) VALUES ($id_penghuni, '$bulan_tagihan', $jumlah_bayar, '$tgl_bayar', '$metode', '$catatan', 'Menunggu Verifikasi')");
            $pesan = "<div style='background:#fef3c7; color:#b45309; padding:12px 16px; border-radius:10px; margin-bottom:16px; font-weight:600;'>Konfirmasi pembayaran untuk bulan $bulan_tagihan berhasil dikirim dan menunggu verifikasi admin!</div>";
        }
    }
}

$profil = mysqli_fetch_assoc(mysqli_query($conn, "SELECT penghuni.*, kamar.nomor_kamar, kamar.harga_sewa FROM penghuni JOIN kamar ON penghuni.id_kamar = kamar.id_kamar WHERE penghuni.id_penghuni = $id_penghuni"));

// Ambil semua catatan pembayaran penghuni ini dan petakan per bulan_tagihan
$map_bayar = [];
$q_bayar = mysqli_query($conn, "SELECT * FROM pembayaran WHERE id_penghuni = $id_penghuni");
while ($b = mysqli_fetch_assoc($q_bayar)) {
    $map_bayar[$b['bulan_tagihan']] = $b;
}

// Bangun daftar bulan tagihan secara otomatis sejak bulan masuk sampai bulan sekarang
$nama_bulan_id = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$mulai = new DateTime(date('Y-m-01', strtotime($profil['tgl_masuk'])));
$akhir = new DateTime(date('Y-m-01'));
$daftar_tagihan_bulan = [];

while ($mulai <= $akhir) {
    $bln_teks = $nama_bulan_id[(int)$mulai->format('n')] . ' ' . $mulai->format('Y');
    $daftar_tagihan_bulan[] = $bln_teks;
    $mulai->modify('+1 month');
}

// Tambahkan juga bulan dari tabel pembayaran bila ada pembayaran di muka (mis. 2027)
foreach ($map_bayar as $bln_db => $val) {
    if (!in_array($bln_db, $daftar_tagihan_bulan)) {
        $daftar_tagihan_bulan[] = $bln_db;
    }
}
$daftar_tagihan_bulan = array_reverse($daftar_tagihan_bulan);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tagihan Saya - KOSKU</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .modal { display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(15,23,42,0.55); justify-content:center; align-items:center; }
        .modal-content { background:white; padding:28px; border-radius:16px; width:100%; max-width:450px; }
        .badge-tunggu { background:#e0e7ff; color:#3730a3; padding:5px 12px; border-radius:999px; font-size:12px; font-weight:700; display:inline-block; }
        .badge-merah { background:#fee2e2; color:#dc2626; padding:5px 12px; border-radius:999px; font-size:12px; font-weight:700; display:inline-block; }
    </style>
</head>
<body>
    <div class="wrapper">
        <aside class="sidebar">
            <h2>KOSKU</h2>
            <a href="penghuni-dashboard.php">Dashboard</a>
            <a href="penghuni-tagihan.php" class="active">Tagihan Saya</a>
            <a href="penghuni-riwayat.php">Riwayat Pembayaran</a>
            <a href="logout.php">Logout</a>
        </aside>
        <main class="main-content">
            <h1>Tagihan Saya</h1>
            <p style="color:#64748b; margin-top:5px;">Kamar <strong><?= htmlspecialchars($profil['nomor_kamar']); ?></strong> &mdash; Tarif Bulanan: <strong>Rp <?= number_format($profil['harga_sewa'], 0, ',', '.'); ?></strong></p>

            <div style="margin-top:16px;">
                <?= $pesan; ?>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Bulan Tagihan</th>
                            <th>Total Tagihan</th>
                            <th>Sudah Dibayar</th>
                            <th>Sisa Kekurangan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        foreach ($daftar_tagihan_bulan as $bln):
                            $data = isset($map_bayar[$bln]) ? $map_bayar[$bln] : null;
                            $dibayar = $data ? (int)$data['jumlah_bayar'] : 0;
                            $status  = $data ? $data['status'] : 'Belum Dibayar';
                            $kurang  = ($status === 'Lunas') ? 0 : max(0, $profil['harga_sewa'] - $dibayar);
                        ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><strong><?= htmlspecialchars($bln); ?></strong></td>
                            <td>Rp <?= number_format($profil['harga_sewa'], 0, ',', '.'); ?></td>
                            <td>Rp <?= number_format($dibayar, 0, ',', '.'); ?></td>
                            <td>Rp <?= number_format($kurang, 0, ',', '.'); ?></td>
                            <td>
                                <?php if ($status === 'Lunas'): ?>
                                    <span class="badge-lunas">Lunas</span>
                                <?php elseif ($status === 'Menunggu Verifikasi'): ?>
                                    <span class="badge-tunggu">Menunggu Verifikasi</span>
                                <?php elseif ($status === 'Belum Lunas'): ?>
                                    <span class="badge-belum">Belum Lunas</span>
                                <?php else: ?>
                                    <span class="badge-merah">Belum Dibayar</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($status === 'Lunas'): ?>
                                    <span style="color:#15803d; font-size:13px; font-weight:600;">&#10003; Selesai</span>
                                <?php elseif ($status === 'Menunggu Verifikasi'): ?>
                                    <span style="color:#4338ca; font-size:13px; font-weight:600;">Sedang Dicek Admin</span>
                                <?php else: ?>
                                    <button class="btn-primary" style="padding:6px 12px; font-size:12.5px;"
                                        onclick="bukaModalBayar('<?= htmlspecialchars($bln, ENT_QUOTES); ?>', <?= $profil['harga_sewa']; ?>)">
                                        Konfirmasi Bayar
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Modal Konfirmasi Pembayaran Penghuni -->
    <div id="modalKonfirmasi" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom:6px; font-size:20px;">Konfirmasi Pembayaran</h2>
            <p style="color:#64748b; font-size:13.5px; margin-bottom:18px;">Kirim detail pembayaran agar segera diverifikasi oleh pengelola kos.</p>
            <form method="POST">
                <div class="form-group">
                    <label>Bulan Tagihan</label>
                    <input type="text" name="bulan_tagihan" id="inputBulanTagihan" readonly style="background:#f1f5f9; font-weight:700;">
                </div>
                <div class="form-group">
                    <label>Nominal yang Dibayarkan (Rp)</label>
                    <input type="number" name="jumlah_bayar" id="inputJumlahBayar" required>
                </div>
                <div style="display:flex; gap:10px;">
                    <div class="form-group" style="flex:1;">
                        <label>Tanggal Transfer / Bayar</label>
                        <input type="date" name="tgl_bayar" value="<?= date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>Metode</label>
                        <select name="metode" required>
                            <option value="Transfer Bank">Transfer Bank</option>
                            <option value="E-Wallet / QRIS">E-Wallet / QRIS</option>
                            <option value="Tunai">Tunai</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Catatan / Keterangan Transfer (Opsional)</label>
                    <input type="text" name="catatan" placeholder="Contoh: Transfer BCA a.n. Rina">
                </div>
                <div style="display:flex; gap:10px; margin-top:18px;">
                    <button type="button" onclick="document.getElementById('modalKonfirmasi').style.display='none'" style="flex:1; padding:10px; border:1px solid #cbd5e1; background:#f8fafc; border-radius:10px; cursor:pointer; font-weight:600;">Batal</button>
                    <button type="submit" name="ajukan_bayar" class="btn-primary" style="flex:2;">Kirim Konfirmasi</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function bukaModalBayar(bulan, nominal) {
            document.getElementById('inputBulanTagihan').value = bulan;
            document.getElementById('inputJumlahBayar').value = nominal;
            document.getElementById('modalKonfirmasi').style.display = 'flex';
        }
    </script>
</body>
</html>