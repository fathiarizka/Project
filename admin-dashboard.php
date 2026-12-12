<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Statistik Kamar & Penghuni
$total_kamar    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM kamar"))['total'] ?? 0;
$kamar_terisi   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM kamar WHERE status = 'Terisi'"))['total'] ?? 0;
$kamar_kosong   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM kamar WHERE status = 'Kosong'"))['total'] ?? 0;
$total_penghuni = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM penghuni"))['total'] ?? 0;

$persen_terisi = ($total_kamar > 0) ? round(($kamar_terisi / $total_kamar) * 100) : 0;
$persen_kosong = 100 - $persen_terisi;

// Deteksi otomatis nama kolom di tabel pembayaran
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
$col_id_byr  = in_array('id_pembayaran', $kolom_bayar) ? 'id_pembayaran' : (in_array('id', $kolom_bayar) ? 'id' : $kolom_bayar[0] ?? 'id_penghuni');

// Hitung total pemasukan Lunas & tagihan menunggu verifikasi
$total_pemasukan = 0;
$menunggu_verif  = 0;
if ($col_nominal !== '') {
    $q_sum = mysqli_query($conn, "SELECT SUM($col_nominal) AS total FROM pembayaran WHERE status = 'Lunas'");
    if ($q_sum) {
        $total_pemasukan = mysqli_fetch_assoc($q_sum)['total'] ?? 0;
    }
}
$q_wait = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pembayaran WHERE status != 'Lunas'");
if ($q_wait) {
    $menunggu_verif = mysqli_fetch_assoc($q_wait)['total'] ?? 0;
}

// Daftar Kamar & Penghuni
$daftar_kamar = mysqli_query($conn, "
    SELECT k.*, p.nama AS nama_penghuni, p.no_hp 
    FROM kamar k 
    LEFT JOIN penghuni p ON k.id_kamar = p.id_kamar 
    ORDER BY k.nomor_kamar ASC
");

// 5 Transaksi Pembayaran Terbaru
$riwayat_bayar = mysqli_query($conn, "
    SELECT pb.*, p.nama AS nama_penghuni, k.nomor_kamar 
    FROM pembayaran pb
    LEFT JOIN penghuni p ON pb.id_penghuni = p.id_penghuni
    LEFT JOIN kamar k ON p.id_kamar = k.id_kamar
    ORDER BY pb.$col_id_byr DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - KOSKU</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Welcome Banner */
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
            position: relative;
            overflow: hidden;
        }

        .welcome-info {
            position: relative;
            z-index: 2;
            max-width: 560px;
        }

        .date-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.18);
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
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
            width: 210px;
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
        .icon-red   { background: #fee2e2; color: #dc2626; }

        /* Grid Keuangan & Okupansi */
        .finance-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 20px;
            margin-bottom: 24px;
        }

        .progress-track {
            width: 100%;
            height: 9px;
            background: #e7e5e4;
            border-radius: 999px;
            overflow: hidden;
            margin: 12px 0 8px;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #15803d, #22c55e);
            border-radius: 999px;
        }

        /* Split Content Bawah */
        .dashboard-split {
            display: grid;
            grid-template-columns: 1.35fr 0.65fr;
            gap: 22px;
            align-items: start;
        }

        .panel-box {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 22px;
            box-shadow: var(--shadow-sm);
        }

        .panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-color);
        }

        .panel-head h3 {
            font-size: 16.5px;
            font-weight: 800;
            color: var(--secondary);
        }

        .panel-link {
            font-size: 13px;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
        }

        .panel-link:hover {
            text-decoration: underline;
        }

        /* Avatar Inisial Penghuni */
        .resident-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .avatar-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--primary-light);
            color: var(--primary);
            font-size: 12.5px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* Feed Pembayaran Terbaru */
        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .activity-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 14px;
            background: #faf8f5;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            gap: 10px;
        }

        .activity-item strong {
            display: block;
            font-size: 13.5px;
            color: var(--secondary);
        }

        .activity-item small {
            font-size: 12px;
            color: var(--text-muted);
        }

        /* Shortcut Grid */
        .shortcut-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 16px;
        }

        .shortcut-btn {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 12px 14px;
            background: #faf8f5;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            text-decoration: none;
            color: var(--secondary);
            font-size: 13px;
            font-weight: 700;
            transition: all 0.2s;
        }

        .shortcut-btn:hover {
            border-color: var(--primary);
            background: #fffbeb;
            color: var(--primary);
        }

        .shortcut-btn span {
            font-size: 11.5px;
            font-weight: 500;
            color: var(--text-muted);
        }

        @media (max-width: 960px) {
            .finance-grid,
            .dashboard-split {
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
        <!-- SIDEBAR DENGAN IKON -->
        <div class="sidebar">
            <h2>KOSKU</h2>
            <a href="admin-dashboard.php" class="active">
                <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                Dashboard
            </a>
            <a href="admin-kamar.php">
                <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/></svg>
                Data Kamar
            </a>
            <a href="admin-penghuni.php">
                <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Data Penghuni
            </a>
            <a href="admin-pembayaran.php">
                <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                Pembayaran
            </a>
            <a href="admin-laporan.php">
                <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                Laporan
            </a>
            <a href="logout.php">
                <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Logout
            </a>
        </div>

        <div class="main-content">
            <!-- BANNER SAMBUTAN -->
            <div class="welcome-banner">
                <div class="welcome-info">
                    <div class="date-chip">📅 <?= date('l, d F Y'); ?></div>
                    <h1>Halo, <?= htmlspecialchars($_SESSION['username']); ?>!</h1>
                    <p>Saat ini <strong><?= $kamar_terisi; ?> dari <?= $total_kamar; ?> unit kamar</strong> sudah terisi dan terdapat <strong><?= $menunggu_verif; ?> tagihan</strong> yang perlu dipantau.</p>
                    <div class="banner-btns">
                        <a href="admin-pembayaran.php" class="btn-banner-amber">Kelola Pembayaran</a>
                        <a href="index.php" target="_blank" class="btn-banner-glass">Lihat Halaman Depan ↗</a>
                    </div>
                </div>
                <div class="welcome-thumb">
                    <img src="img/depan.png" alt="KOSKU">
                </div>
            </div>

            <!-- 4 KARTU KPI -->
            <div class="cards" style="margin-top: 0;">
                <div class="card">
                    <div class="kpi-top">
                        <h3>Total Kamar</h3>
                        <div class="kpi-icon icon-amber">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                        </div>
                    </div>
                    <div class="harga"><?= $total_kamar; ?> Unit</div>
                    <small>Kapasitas seluruh bangunan</small>
                </div>

                <div class="card">
                    <div class="kpi-top">
                        <h3>Kamar Terisi</h3>
                        <div class="kpi-icon icon-green">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                    </div>
                    <div class="harga" style="color:#15803d;"><?= $kamar_terisi; ?> Unit</div>
                    <small>Sedang aktif disewa</small>
                </div>

                <div class="card">
                    <div class="kpi-top">
                        <h3>Kamar Kosong</h3>
                        <div class="kpi-icon icon-amber">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        </div>
                    </div>
                    <div class="harga" style="color:var(--primary);"><?= $kamar_kosong; ?> Unit</div>
                    <small>Siap dipromosikan & dihuni</small>
                </div>

                <div class="card">
                    <div class="kpi-top">
                        <h3>Total Penghuni</h3>
                        <div class="kpi-icon icon-stone">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                        </div>
                    </div>
                    <div class="harga"><?= $total_penghuni; ?> Orang</div>
                    <small>Terdaftar di sistem</small>
                </div>
            </div>

            <!-- KEUANGAN & OKUPANSI -->
            <div class="finance-grid">
                <div class="card" style="margin:0;">
                    <div class="kpi-top">
                        <h3>Total Pemasukan Tercatat (Lunas)</h3>
                        <div class="kpi-icon icon-green">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        </div>
                    </div>
                    <div class="harga" style="color:#15803d; font-size:32px;">Rp <?= number_format($total_pemasukan, 0, ',', '.'); ?></div>
                    <small>Akumulasi seluruh transaksi sewa yang telah diverifikasi Lunas</small>
                </div>

                <div class="card" style="margin:0;">
                    <div class="kpi-top">
                        <h3>Tingkat Hunian (Okupansi)</h3>
                        <span style="font-size:13px; font-weight:800; color:#15803d;"><?= $persen_terisi; ?>%</span>
                    </div>
                    <div class="harga"><?= $kamar_terisi; ?> / <?= $total_kamar; ?> Kamar</div>
                    <div class="progress-track">
                        <div class="progress-fill" style="width: <?= $persen_terisi; ?>%;"></div>
                    </div>
                    <small><?= $persen_terisi; ?>% Terisi • <?= $persen_kosong; ?>% Tersedia</small>
                </div>
            </div>

            <!-- SPLIT GRID: STATUS KAMAR & AKTIVITAS TERBARU -->
            <div class="dashboard-split">
                <!-- Kiri: Tabel Kamar & Penghuni -->
                <div class="panel-box">
                    <div class="panel-head">
                        <h3>Status Unit Kamar & Penghuni</h3>
                        <a href="admin-kamar.php" class="panel-link">Kelola Kamar →</a>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Kamar</th>
                                <th>Penghuni</th>
                                <th>Tarif / Bulan</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($daftar_kamar && mysqli_num_rows($daftar_kamar) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($daftar_kamar)): ?>
                                    <tr>
                                        <td><strong>Kamar <?= htmlspecialchars($row['nomor_kamar']); ?></strong></td>
                                        <td>
                                            <?php if (!empty($row['nama_penghuni'])): ?>
                                                <div class="resident-cell">
                                                    <div class="avatar-circle"><?= strtoupper(substr($row['nama_penghuni'], 0, 1)); ?></div>
                                                    <div>
                                                        <div style="font-weight:700; font-size:13.5px;"><?= htmlspecialchars($row['nama_penghuni']); ?></div>
                                                        <small style="color:var(--text-muted); font-size:12px;"><?= htmlspecialchars($row['no_hp'] ?? '-'); ?></small>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <span style="color:var(--text-muted); font-size:13px; font-style:italic;">Belum ditempati</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>Rp <?= number_format($row['harga_sewa'], 0, ',', '.'); ?></td>
                                        <td>
                                            <?php if ($row['status'] === 'Terisi'): ?>
                                                <span class="badge-lunas">Terisi</span>
                                            <?php else: ?>
                                                <span class="badge-menunggu">Kosong</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" style="text-align:center; color:var(--text-muted);">Belum ada data kamar.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Kanan: Aktivitas Pembayaran & Aksi Cepat -->
                <div class="panel-box">
                    <div class="panel-head">
                        <h3>Pembayaran Terbaru</h3>
                        <a href="admin-pembayaran.php" class="panel-link">Semua →</a>
                    </div>

                    <div class="activity-list">
                        <?php if ($riwayat_bayar && mysqli_num_rows($riwayat_bayar) > 0): ?>
                            <?php while ($byr = mysqli_fetch_assoc($riwayat_bayar)): ?>
                                <?php
                                    $nom = ($col_nominal !== '' && isset($byr[$col_nominal])) ? $byr[$col_nominal] : 0;
                                    $ket = ($col_bulan !== '' && !empty($byr[$col_bulan])) ? $byr[$col_bulan] : (($col_tanggal !== '' && !empty($byr[$col_tanggal])) ? $byr[$col_tanggal] : 'Tagihan Sewa');
                                    $st  = $byr['status'] ?? 'Belum Lunas';
                                ?>
                                <div class="activity-item">
                                    <div>
                                        <strong><?= htmlspecialchars($byr['nama_penghuni'] ?? 'Penghuni'); ?> (<?= htmlspecialchars($byr['nomor_kamar'] ?? '-'); ?>)</strong>
                                        <small><?= htmlspecialchars($ket); ?> • Rp <?= number_format($nom, 0, ',', '.'); ?></small>
                                    </div>
                                    <?php if ($st === 'Lunas'): ?>
                                        <span class="badge-lunas">Lunas</span>
                                    <?php elseif (stripos($st, 'Menunggu') !== false): ?>
                                        <span class="badge-menunggu">Verifikasi</span>
                                    <?php else: ?>
                                        <span class="badge-belum"><?= htmlspecialchars($st); ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p style="font-size:13px; color:var(--text-muted); text-align:center; padding:12px 0;">Belum ada catatan pembayaran.</p>
                        <?php endif; ?>
                    </div>

                    <div class="shortcut-grid">
                        <a href="admin-penghuni.php" class="shortcut-btn">
                            + Tambah Penghuni
                            <span>Input penghuni baru</span>
                        </a>
                        <a href="admin-laporan.php" class="shortcut-btn">
                            Cetak Laporan
                            <span>Rekap pemasukan kos</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>