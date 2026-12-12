<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'penghuni') {
    header("Location: login.php");
    exit;
}

$id_penghuni = $_SESSION['id_penghuni'] ?? $_SESSION['id'];

// Ambil data penghuni beserta detail kamarnya
$q_profil = mysqli_query($conn, "
    SELECT p.*, k.nomor_kamar, k.harga_sewa, k.fasilitas 
    FROM penghuni p 
    LEFT JOIN kamar k ON p.id_kamar = k.id_kamar 
    WHERE p.id_penghuni = '$id_penghuni' 
    LIMIT 1
");
$profil = ($q_profil && mysqli_num_rows($q_profil) > 0) ? mysqli_fetch_assoc($q_profil) : [];

$nama_penghuni = $profil['nama'] ?? ($_SESSION['nama'] ?? 'Penghuni');
$nomor_kamar   = $profil['nomor_kamar'] ?? '-';
$fasilitas     = $profil['fasilitas'] ?? '-';
$harga_sewa    = $profil['harga_sewa'] ?? 0;
$no_hp         = $profil['no_hp'] ?? '-';
$tgl_masuk     = $profil['tgl_masuk'] ?? '-';

// Deteksi otomatis nama kolom di tabel pembayaran agar aman dari perbedaan skema
$kolom_bayar = [];
$res_col = mysqli_query($conn, "SHOW COLUMNS FROM pembayaran");
if ($res_col) {
    while ($c = mysqli_fetch_assoc($res_col)) {
        $kolom_bayar[] = $c['Field'];
    }
}

$col_nominal = in_array('jumlah_bayar', $kolom_bayar) ? 'jumlah_bayar' : (in_array('nominal', $kolom_bayar) ? 'nominal' : (in_array('jumlah', $kolom_bayar) ? 'jumlah' : ''));
$col_tanggal = in_array('tgl_bayar', $kolom_bayar) ? 'tgl_bayar' : (in_array('tanggal_bayar', $kolom_bayar) ? 'tanggal_bayar' : (in_array('tanggal', $kolom_bayar) ? 'tanggal' : ''));
$col_bulan   = in_array('bulan', $kolom_bayar) ? 'bulan' : (in_array('periode', $kolom_bayar) ? 'periode' : '');
$col_metode  = in_array('metode', $kolom_bayar) ? 'metode' : (in_array('metode_bayar', $kolom_bayar) ? 'metode_bayar' : '');
$col_id_byr  = in_array('id_pembayaran', $kolom_bayar) ? 'id_pembayaran' : (in_array('id', $kolom_bayar) ? 'id' : ($kolom_bayar[0] ?? 'id_penghuni'));

// Hitung jumlah tagihan lunas & tagihan tertunda milik penghuni ini
$jumlah_lunas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM pembayaran WHERE id_penghuni = '$id_penghuni' AND status = 'Lunas'"))['total'] ?? 0;
$jumlah_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM pembayaran WHERE id_penghuni = '$id_penghuni' AND status != 'Lunas'"))['total'] ?? 0;

// Ambil 5 riwayat pembayaran terakhir penghuni ini
$riwayat = mysqli_query($conn, "
    SELECT * FROM pembayaran 
    WHERE id_penghuni = '$id_penghuni' 
    ORDER BY $col_id_byr DESC 
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Penghuni - KOSKU</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Welcome Banner Penghuni */
        .welcome-banner {
            background: linear-gradient(135deg, #292524 0%, #44403c 55%, #92400e 100%);
            border-radius: 20px;
            padding: 26px 30px;
            color: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
            margin-bottom: 24px;
            box-shadow: 0 10px 25px rgba(28, 25, 23, 0.12);
        }

        .welcome-info {
            max-width: 560px;
        }

        .room-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 5px 13px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 700;
            color: #fde68a;
            margin-bottom: 10px;
        }

        .welcome-banner h1 {
            color: #ffffff !important;
            font-size: 26px;
            margin-bottom: 6px;
        }

        .welcome-banner p {
            color: #e7e5e4;
            font-size: 14px;
            margin-bottom: 18px;
        }

        .banner-btns {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-banner-amber {
            background: #d97706;
            color: #ffffff;
            padding: 9px 18px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-banner-amber:hover {
            background: #b45309;
            transform: translateY(-1px);
        }

        .btn-banner-glass {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.22);
            padding: 9px 18px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-banner-glass:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .welcome-thumb {
            width: 205px;
            height: 132px;
            border-radius: 14px;
            overflow: hidden;
            border: 2px solid rgba(255, 255, 255, 0.2);
            flex-shrink: 0;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
        }

        .welcome-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 65%;
            display: block;
        }

        /* KPI Card dengan Ikon */
        .kpi-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .kpi-top h3 {
            margin-bottom: 0 !important;
        }

        .kpi-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .icon-amber { background: #fef3c7; color: #b45309; }
        .icon-green { background: #dcfce7; color: #15803d; }
        .icon-stone { background: #f5f5f4; color: #44403c; }

        /* Grid Info Kamar & Rekening */
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 22px;
        }

        .info-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 22px 24px;
            box-shadow: var(--shadow-sm);
        }

        .info-card-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }

        .info-card-head h3 {
            font-size: 15.5px;
            font-weight: 800;
            color: var(--secondary);
        }

        .detail-list {
            list-style: none;
        }

        .detail-list li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            font-size: 13.5px;
            border-bottom: 1px dashed #ede8df;
        }

        .detail-list li:last-child {
            border-bottom: none;
        }

        .detail-list .lbl {
            color: var(--text-muted);
            font-weight: 600;
        }

        .detail-list .val {
            color: var(--text-main);
            font-weight: 700;
            text-align: right;
        }

        .bank-box {
            background: #faf8f5;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 12px 15px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .bank-box strong {
            font-size: 13.5px;
            color: var(--secondary);
        }

        .bank-box span {
            font-family: monospace;
            font-size: 14.5px;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: 0.5px;
        }

        .table-header-flex {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-color);
        }

        .table-header-flex h3 {
            margin-bottom: 0 !important;
            padding-bottom: 0 !important;
            border-bottom: none !important;
        }

        @media (max-width: 860px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            .welcome-thumb {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- SIDEBAR PENGHUNI DENGAN IKON -->
        <div class="sidebar">
            <h2>KOSKU</h2>
            <a href="penghuni-dashboard.php" class="active">
                <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                Dashboard
            </a>
            <a href="penghuni-tagihan.php">
                <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                Tagihan Saya
            </a>
            <a href="penghuni-riwayat.php">
                <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                Riwayat Pembayaran
            </a>
            <a href="logout.php">
                <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Logout
            </a>
        </div>

        <div class="main-content">
            <!-- BANNER SAMBUTAN PENGHUNI -->
            <div class="welcome-banner">
                <div class="welcome-info">
                    <div class="room-chip">🏠 Unit Kamar <?= htmlspecialchars($nomor_kamar); ?> • Penghuni Aktif</div>
                    <h1>Halo, <?= htmlspecialchars($nama_penghuni); ?>!</h1>
                    <p>Selamat datang di portal penghuni KOSKU. Cek rincian fasilitas kamar, nomor rekening pembayaran, dan status sewa bulananmu di sini.</p>
                    <div class="banner-btns">
                        <a href="penghuni-tagihan.php" class="btn-banner-amber">Konfirmasi Pembayaran</a>
                        <a href="penghuni-riwayat.php" class="btn-banner-glass">Lihat Riwayat Lengkap →</a>
                    </div>
                </div>
                <div class="welcome-thumb">
                    <img src="img/kamar1.png" alt="Kamar <?= htmlspecialchars($nomor_kamar); ?>">
                </div>
            </div>

            <!-- 3 KARTU RINGKASAN -->
            <div class="cards" style="margin-top: 0;">
                <div class="card">
                    <div class="kpi-top">
                        <h3>Unit Kamar</h3>
                        <div class="kpi-icon icon-amber">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                        </div>
                    </div>
                    <div class="harga">Kamar <?= htmlspecialchars($nomor_kamar); ?></div>
                    <small>Fasilitas: <?= htmlspecialchars($fasilitas); ?></small>
                </div>

                <div class="card">
                    <div class="kpi-top">
                        <h3>Tarif Sewa Bulanan</h3>
                        <div class="kpi-icon icon-green">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        </div>
                    </div>
                    <div class="harga" style="color:#15803d;">Rp <?= number_format($harga_sewa, 0, ',', '.'); ?></div>
                    <small>Jatuh tempo setiap awal bulan</small>
                </div>

                <div class="card">
                    <div class="kpi-top">
                        <h3>Status Pembayaran</h3>
                        <div class="kpi-icon icon-stone">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                    </div>
                    <div class="harga"><?= $jumlah_lunas; ?> Bulan Lunas</div>
                    <small>
                        <?= ($jumlah_pending > 0) ? $jumlah_pending . ' tagihan belum lunas / menunggu verifikasi' : 'Tidak ada tunggakan tagihan'; ?>
                    </small>
                </div>
            </div>

            <!-- KARTU INFORMASI KAMAR & INFO REKENING -->
            <div class="info-grid">
                <div class="info-card">
                    <div class="info-card-head">
                        <h3>Informasi Kamar & Penghuni</h3>
                        <span class="badge-lunas">Aktif</span>
                    </div>
                    <ul class="detail-list">
                        <li>
                            <span class="lbl">Nama Lengkap</span>
                            <span class="val"><?= htmlspecialchars($nama_penghuni); ?></span>
                        </li>
                        <li>
                            <span class="lbl">Nomor Kamar</span>
                            <span class="val">Kamar <?= htmlspecialchars($nomor_kamar); ?></span>
                        </li>
                        <li>
                            <span class="lbl">Fasilitas Kamar</span>
                            <span class="val"><?= htmlspecialchars($fasilitas); ?></span>
                        </li>
                        <li>
                            <span class="lbl">Tanggal Masuk</span>
                            <span class="val"><?= htmlspecialchars($tgl_masuk); ?></span>
                        </li>
                        <li>
                            <span class="lbl">No. HP Terdaftar</span>
                            <span class="val"><?= htmlspecialchars($no_hp); ?></span>
                        </li>
                    </ul>
                </div>

                <div class="info-card">
                    <div class="info-card-head">
                        <h3>Info Rekening Pembayaran</h3>
                        <span style="font-size:12px; font-weight:700; color:var(--primary);">A.n. Pengelola KOSKU</span>
                    </div>
                    <div class="bank-box">
                        <strong>Bank BCA</strong>
                        <span>123-456-7890</span>
                    </div>
                    <div class="bank-box">
                        <strong>Bank BRI</strong>
                        <span>0987-6543-2100</span>
                    </div>
                    <p style="font-size:13px; color:var(--text-muted); margin-top:12px; line-height:1.5;">
                        Setelah melakukan transfer sewa bulanan, silakan unggah konfirmasi pembayaran pada menu <a href="penghuni-tagihan.php" style="color:var(--primary); font-weight:700; text-decoration:none;">Tagihan Saya →</a>
                    </p>
                </div>
            </div>

            <!-- TABEL RINGKASAN PEMBAYARAN TERAKHIR -->
            <div class="table-container" style="margin-top: 0;">
                <div class="table-header-flex">
                    <h3>Ringkasan Pembayaran Terakhir</h3>
                    <a href="penghuni-riwayat.php" style="font-size:13px; font-weight:700; color:var(--primary); text-decoration:none;">Semua Riwayat →</a>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Bulan</th>
                            <th>Nominal Dibayar</th>
                            <th>Metode</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($riwayat && mysqli_num_rows($riwayat) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($riwayat)): ?>
                                <?php
                                    $bulan_txt   = ($col_bulan !== '' && !empty($row[$col_bulan])) ? $row[$col_bulan] : '-';
                                    $nominal_val = ($col_nominal !== '' && isset($row[$col_nominal])) ? $row[$col_nominal] : 0;
                                    $metode_txt  = ($col_metode !== '' && !empty($row[$col_metode])) ? $row[$col_metode] : 'Transfer Bank';
                                    $tanggal_txt = ($col_tanggal !== '' && !empty($row[$col_tanggal])) ? $row[$col_tanggal] : '-';
                                    $status_txt  = $row['status'] ?? 'Belum Lunas';
                                ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($bulan_txt); ?></strong></td>
                                    <td>Rp <?= number_format($nominal_val, 0, ',', '.'); ?></td>
                                    <td><?= htmlspecialchars($metode_txt); ?></td>
                                    <td><?= htmlspecialchars($tanggal_txt); ?></td>
                                    <td>
                                        <?php if ($status_txt === 'Lunas'): ?>
                                            <span class="badge-lunas">Lunas</span>
                                        <?php elseif (stripos($status_txt, 'Menunggu') !== false): ?>
                                            <span class="badge-menunggu">Menunggu Verifikasi</span>
                                        <?php else: ?>
                                            <span class="badge-belum"><?= htmlspecialchars($status_txt); ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align:center; color:var(--text-muted); padding:24px;">Belum ada riwayat pembayaran tercatat.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>