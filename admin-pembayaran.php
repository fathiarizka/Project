<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$pesan = "";

$daftar_bulan = [
    'Januari 2026', 'Februari 2026', 'Maret 2026', 'April 2026',
    'Mei 2026', 'Juni 2026', 'Juli 2026', 'Agustus 2026',
    'September 2026', 'Oktober 2026', 'November 2026', 'Desember 2026',
    'Januari 2027', 'Februari 2027', 'Maret 2027', 'April 2027',
    'Mei 2027', 'Juni 2027'
];

// 1. Verifikasi / Update Nominal Pembayaran (untuk pengajuan penghuni atau pelunasan)
if (isset($_POST['verifikasi_bayar'])) {
    $id_bayar      = (int) $_POST['id_bayar'];
    $tagihan_angka = (int) $_POST['tagihan_angka'];
    $jumlah_bayar  = (int) $_POST['jumlah_bayar'];
    $status        = ($jumlah_bayar >= $tagihan_angka) ? 'Lunas' : 'Belum Lunas';

    mysqli_query($conn, "UPDATE pembayaran SET jumlah_bayar = $jumlah_bayar, status = '$status' WHERE id_bayar = $id_bayar");
    $pesan = "<div style='background:#dcfce7; color:#15803d; padding:12px 16px; border-radius:10px; margin-bottom:15px; font-weight:600;'>Pembayaran berhasil diverifikasi dengan status: <strong>$status</strong>!</div>";
}

// 2. Hapus Transaksi Pembayaran (bila salah input / ditolak)
if (isset($_GET['hapus'])) {
    $id_bayar = (int) $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM pembayaran WHERE id_bayar = $id_bayar");
    header("Location: admin-pembayaran.php");
    exit;
}

// 3. Proses Simpan Pembayaran Baru oleh Admin
if (isset($_POST['simpan_bayar'])) {
    $id_penghuni   = (int) $_POST['id_penghuni'];
    $bulan_tagihan = mysqli_real_escape_string($conn, $_POST['bulan_tagihan']);
    $tagihan_angka = (int) $_POST['tagihan_angka'];
    $jumlah_bayar  = (int) $_POST['jumlah_bayar'];
    $tgl_bayar     = mysqli_real_escape_string($conn, $_POST['tgl_bayar']);
    $metode        = mysqli_real_escape_string($conn, $_POST['metode']);
    $catatan       = mysqli_real_escape_string($conn, $_POST['catatan']);

    $status = ($jumlah_bayar >= $tagihan_angka) ? 'Lunas' : 'Belum Lunas';

    $cek = mysqli_query($conn, "SELECT * FROM pembayaran WHERE id_penghuni = $id_penghuni AND bulan_tagihan = '$bulan_tagihan'");
    if (mysqli_num_rows($cek) > 0) {
        $pesan = "<div style='background:#fee2e2; color:#dc2626; padding:12px 16px; border-radius:10px; margin-bottom:15px; font-weight:600;'>Gagal! Pembayaran penghuni ini untuk bulan $bulan_tagihan sudah tercatat sebelumnya.</div>";
    } else {
        mysqli_query($conn, "INSERT INTO pembayaran (id_penghuni, bulan_tagihan, jumlah_bayar, tgl_bayar, metode, catatan, status) VALUES ($id_penghuni, '$bulan_tagihan', $jumlah_bayar, '$tgl_bayar', '$metode', '$catatan', '$status')");
        $pesan = "<div style='background:#dcfce7; color:#15803d; padding:12px 16px; border-radius:10px; margin-bottom:15px; font-weight:600;'>Pembayaran berhasil disimpan dengan status: <strong>$status</strong>!</div>";
    }
}

$list_penghuni = mysqli_query($conn, "SELECT penghuni.id_penghuni, penghuni.nama, kamar.nomor_kamar, kamar.harga_sewa FROM penghuni JOIN kamar ON penghuni.id_kamar = kamar.id_kamar ORDER BY penghuni.nama ASC");
$data_bayar    = mysqli_query($conn, "SELECT pembayaran.*, penghuni.nama, kamar.nomor_kamar, kamar.harga_sewa FROM pembayaran JOIN penghuni ON pembayaran.id_penghuni = penghuni.id_penghuni JOIN kamar ON penghuni.id_kamar = kamar.id_kamar ORDER BY FIELD(pembayaran.status, 'Menunggu Verifikasi', 'Belum Lunas', 'Lunas'), pembayaran.id_bayar DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Pembayaran - KOSKU</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .modal { display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(15,23,42,0.55); justify-content:center; align-items:center; }
        .modal-content { background:white; padding:25px; border-radius:16px; width:100%; max-width:480px; max-height:90vh; overflow-y:auto; }
        .input-otomatis { background-color:#eef2f5; color:#2c3e50; font-weight:bold; }
        .badge-tunggu { background:#e0e7ff; color:#3730a3; padding:5px 12px; border-radius:999px; font-size:12px; font-weight:700; display:inline-block; }
        .status-preview { padding:10px; border-radius:8px; text-align:center; font-weight:bold; margin-top:10px; }
        .btn-danger { text-decoration:none; font-size:12px; display:inline-block; }
    </style>
</head>
<body>
    <div class="wrapper">
        <aside class="sidebar">
            <h2>KOSKU</h2>
            <a href="admin-dashboard.php">Dashboard</a>
            <a href="admin-kamar.php">Data Kamar</a>
            <a href="admin-penghuni.php">Data Penghuni</a>
            <a href="admin-pembayaran.php" class="active">Pembayaran</a>
            <a href="admin-laporan.php">Laporan</a>
            <a href="logout.php">Logout</a>
        </aside>
        <main class="main-content">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <h1>Data Pembayaran</h1>
                <button class="btn-primary" onclick="document.getElementById('modalBayar').style.display='flex'">+ Catat Pembayaran</button>
            </div>
            <?= $pesan; ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Kamar</th>
                            <th>Bulan</th>
                            <th>Tagihan</th>
                            <th>Dibayar</th>
                            <th>Metode & Catatan</th>
                            <th>Tgl Bayar</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($data_bayar)): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><strong><?= htmlspecialchars($row['nama']); ?></strong></td>
                            <td><?= htmlspecialchars($row['nomor_kamar']); ?></td>
                            <td><?= htmlspecialchars($row['bulan_tagihan']); ?></td>
                            <td>Rp <?= number_format($row['harga_sewa'], 0, ',', '.'); ?></td>
                            <td>Rp <?= number_format($row['jumlah_bayar'], 0, ',', '.'); ?></td>
                            <td>
                                <?= htmlspecialchars($row['metode']); ?>
                                <?php if (!empty($row['catatan'])): ?>
                                    <br><small style="color:#64748b;"><?= htmlspecialchars($row['catatan']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($row['tgl_bayar']); ?></td>
                            <td>
                                <?php if ($row['status'] === 'Lunas'): ?>
                                    <span class="badge-lunas">Lunas</span>
                                <?php elseif ($row['status'] === 'Menunggu Verifikasi'): ?>
                                    <span class="badge-tunggu">Menunggu Verifikasi</span>
                                <?php else: ?>
                                    <span class="badge-belum">Belum Lunas</span>
                                <?php endif; ?>
                            </td>
                            <td style="display:flex; gap:6px; align-items:center;">
                                <?php if ($row['status'] !== 'Lunas'): ?>
                                    <button class="btn-primary" style="padding:5px 10px; font-size:12px;"
                                        onclick="bukaVerifikasi(<?= $row['id_bayar']; ?>, '<?= htmlspecialchars($row['nama'], ENT_QUOTES); ?>', '<?= htmlspecialchars($row['bulan_tagihan'], ENT_QUOTES); ?>', <?= $row['harga_sewa']; ?>, <?= $row['jumlah_bayar']; ?>)">
                                        <?= $row['status'] === 'Menunggu Verifikasi' ? 'Verifikasi' : 'Lunasi'; ?>
                                    </button>
                                <?php endif; ?>
                                <a href="admin-pembayaran.php?hapus=<?= $row['id_bayar']; ?>" class="btn-danger" onclick="return confirm('Hapus catatan pembayaran ini?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Modal Verifikasi / Pelunasan Pembayaran -->
    <div id="modalVerifikasi" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom:8px; font-size:20px;">Verifikasi / Update Pembayaran</h2>
            <p id="infoVerifikasi" style="color:#64748b; font-size:13.5px; margin-bottom:16px;"></p>
            <form method="POST">
                <input type="hidden" name="id_bayar" id="ver_id_bayar">
                <input type="hidden" name="tagihan_angka" id="ver_tagihan_angka">
                <div class="form-group">
                    <label>Tarif Tagihan Kamar</label>
                    <input type="text" id="ver_tagihan_tampil" class="input-otomatis" readonly>
                </div>
                <div class="form-group">
                    <label>Total Nominal Diterima (Rp)</label>
                    <input type="number" name="jumlah_bayar" id="ver_jumlah_bayar" required>
                </div>
                <div style="display:flex; gap:10px; margin-top:16px;">
                    <button type="button" onclick="document.getElementById('modalVerifikasi').style.display='none'" style="flex:1; padding:10px; border:1px solid #cbd5e1; background:#f8fafc; border-radius:10px; cursor:pointer; font-weight:600;">Batal</button>
                    <button type="submit" name="verifikasi_bayar" class="btn-primary" style="flex:2;">Konfirmasi & Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Form Pembayaran Semiotomatis Admin -->
    <div id="modalBayar" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom:15px;">Formulir Pembayaran Kos</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Nama Penghuni (Pilih)</label>
                    <select name="id_penghuni" id="pilihPenghuni" onchange="isiDataOtomatis()" required>
                        <option value="">-- Pilih Penghuni --</option>
                        <?php while ($p = mysqli_fetch_assoc($list_penghuni)): ?>
                            <option value="<?= $p['id_penghuni']; ?>" data-kamar="<?= htmlspecialchars($p['nomor_kamar']); ?>" data-tagihan="<?= $p['harga_sewa']; ?>">
                                <?= htmlspecialchars($p['nama']); ?> (Kamar <?= htmlspecialchars($p['nomor_kamar']); ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div style="display:flex; gap:10px;">
                    <div class="form-group" style="flex:1;">
                        <label>Nomor Kamar (Otomatis)</label>
                        <input type="text" id="noKamar" class="input-otomatis" readonly placeholder="-">
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>Tagihan Bulanan (Otomatis)</label>
                        <input type="text" id="tagihanTampil" class="input-otomatis" readonly placeholder="Rp 0">
                        <input type="hidden" name="tagihan_angka" id="tagihanAngka" value="0">
                    </div>
                </div>
                <div class="form-group">
                    <label>Bulan Tagihan</label>
                    <select name="bulan_tagihan" required>
                        <?php foreach ($daftar_bulan as $bln): ?>
                            <option value="<?= htmlspecialchars($bln); ?>" <?= $bln === 'Desember 2026' ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($bln); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jumlah Pembayaran (Input Admin)</label>
                    <input type="number" name="jumlah_bayar" id="jumlahBayar" oninput="cekStatusOtomatis()" placeholder="Masukkan nominal bayar" required>
                </div>
                <div style="display:flex; gap:10px;">
                    <div class="form-group" style="flex:1;">
                        <label>Tanggal Pembayaran</label>
                        <input type="date" name="tgl_bayar" value="<?= date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>Metode Pembayaran</label>
                        <select name="metode" required>
                            <option value="Transfer Bank">Transfer Bank</option>
                            <option value="Tunai">Tunai</option>
                            <option value="E-Wallet / QRIS">E-Wallet / QRIS</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Catatan (Opsional)</label>
                    <input type="text" name="catatan" placeholder="Contoh: Lunas via transfer">
                </div>
                <div id="boxStatus" class="status-preview" style="background:#f1f2f6; color:#555;">
                    Status Pembayaran: Menunggu Input...
                </div>
                <div style="display:flex; gap:10px; margin-top:15px;">
                    <button type="button" onclick="document.getElementById('modalBayar').style.display='none'" style="flex:1; padding:10px; border:1px solid #cbd5e1; background:#f8fafc; border-radius:10px; cursor:pointer; font-weight:600;">Batal</button>
                    <button type="submit" name="simpan_bayar" class="btn-primary" style="flex:2;">Simpan Pembayaran</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function bukaVerifikasi(id, nama, bulan, tagihan, dibayar) {
            document.getElementById('ver_id_bayar').value = id;
            document.getElementById('ver_tagihan_angka').value = tagihan;
            document.getElementById('ver_tagihan_tampil').value = 'Rp ' + tagihan.toLocaleString('id-ID');
            document.getElementById('ver_jumlah_bayar').value = dibayar > 0 ? dibayar : tagihan;
            document.getElementById('infoVerifikasi').innerText = 'Penghuni: ' + nama + ' — Periode: ' + bulan;
            document.getElementById('modalVerifikasi').style.display = 'flex';
        }
        function isiDataOtomatis() {
            const select = document.getElementById('pilihPenghuni');
            const opsi = select.options[select.selectedIndex];
            const kamar = opsi.getAttribute('data-kamar') || '-';
            const tagihan = parseInt(opsi.getAttribute('data-tagihan')) || 0;
            document.getElementById('noKamar').value = kamar;
            document.getElementById('tagihanAngka').value = tagihan;
            document.getElementById('tagihanTampil').value = tagihan > 0 ? 'Rp ' + tagihan.toLocaleString('id-ID') : 'Rp 0';
            cekStatusOtomatis();
        }
        function cekStatusOtomatis() {
            const tagihan = parseInt(document.getElementById('tagihanAngka').value) || 0;
            const bayar = parseInt(document.getElementById('jumlahBayar').value) || 0;
            const box = document.getElementById('boxStatus');
            if (tagihan === 0 || bayar === 0) {
                box.style.background = '#f1f2f6'; box.style.color = '#555';
                box.innerText = 'Status Pembayaran: Menunggu Input...';
            } else if (bayar >= tagihan) {
                box.style.background = '#dcfce7'; box.style.color = '#15803d';
                box.innerText = 'Status Pembayaran: LUNAS';
            } else {
                const kurang = tagihan - bayar;
                box.style.background = '#fef3c7'; box.style.color = '#b45309';
                box.innerText = 'Status Pembayaran: BELUM LUNAS (Kurang Rp ' + kurang.toLocaleString('id-ID') + ')';
            }
        }
    </script>
</body>
</html>