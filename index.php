<?php
include 'koneksi.php';

$kamar_kosong  = mysqli_query($conn, "SELECT * FROM kamar WHERE status = 'Kosong' ORDER BY nomor_kamar ASC");
$jumlah_kosong = mysqli_num_rows($kamar_kosong);
$total_kamar   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM kamar"))['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KOSKU - Sistem Informasi Pengelolaan Kos</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        html {
            scroll-behavior: smooth;
        }

        /* ================= HERO SECTION ================= */
        .hero-section {
            max-width: 1200px;
            margin: 0 auto;
            padding: 52px 6% 64px;
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            gap: 40px;
            align-items: center;
        }

        .avail-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--primary-light);
            color: var(--primary);
            border: 1px solid #bfdbfe;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .avail-badge .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--accent);
        }

        .hero-brand {
            font-size: clamp(46px, 6vw, 68px);
            font-weight: 800;
            line-height: 1;
            letter-spacing: -2px;
            color: var(--secondary);
            margin-bottom: 10px;
        }

        .hero-brand span {
            color: var(--primary);
        }

        .hero-subtitle {
            font-size: clamp(20px, 2.6vw, 26px);
            font-weight: 700;
            color: var(--text-main);
            line-height: 1.3;
            margin-bottom: 14px;
        }

        .hero-desc {
            color: var(--text-muted);
            font-size: 15px;
            max-width: 500px;
            margin-bottom: 22px;
        }

        .spec-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 28px;
        }

        .spec-pill {
            background: #ffffff;
            border: 1px solid var(--border-color);
            color: var(--text-main);
            padding: 6px 13px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 600;
        }

        .hero-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn-secondary-outline {
            background: #ffffff;
            color: var(--secondary);
            border: 1.5px solid var(--border-color);
            padding: 10px 20px;
            border-radius: var(--radius-md);
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .btn-secondary-outline:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        /* ================= KOLASE FOTO LOKAL ================= */
        .hero-collage {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            grid-template-rows: 205px 205px;
            gap: 14px;
        }

        .collage-box {
            position: relative;
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-md);
            background: #e2e8f0;
        }

        .collage-box.main-photo {
            grid-row: span 2;
        }

        .collage-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.3s ease;
        }

        .collage-box:hover img {
            transform: scale(1.03);
        }

        .photo-label {
            position: absolute;
            bottom: 10px;
            left: 10px;
            background: rgba(15, 23, 42, 0.78);
            color: #ffffff;
            font-size: 11.5px;
            font-weight: 600;
            padding: 4px 11px;
            border-radius: 999px;
        }

        /* ================= KARTU KAMAR TERSEDIA ================= */
        .section-head {
            margin-bottom: 24px;
        }

        .section-head p {
            color: var(--text-muted);
            font-size: 14.5px;
            margin-top: -16px;
        }

        .room-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 370px));
            gap: 24px;
        }

        .room-item {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .room-item:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }

        .room-img-wrap {
            position: relative;
            height: 260px;
            width: 100%;
            background: #e2e8f0;
            overflow: hidden;
        }

        .room-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 65%;
            display: block;
        }

        .room-status-tag {
            position: absolute;
            top: 12px;
            right: 12px;
            background: #dcfce7;
            color: #15803d;
            font-size: 12px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 999px;
            box-shadow: var(--shadow-sm);
        }

        .room-content {
            padding: 22px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex: 1;
        }

        .room-title {
            font-size: 18px;
            font-weight: 800;
            color: var(--secondary);
            margin-bottom: 4px;
        }

        .room-cost {
            font-size: 26px;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: -0.5px;
            margin-bottom: 14px;
        }

        .room-cost small {
            font-size: 13.5px;
            font-weight: 600;
            color: var(--text-muted);
        }

        .room-specs {
            border-top: 1px solid var(--border-color);
            padding-top: 12px;
            margin-bottom: 18px;
            font-size: 13.5px;
            color: var(--text-muted);
        }

        .room-specs p {
            margin-bottom: 6px;
        }

        .btn-wa-outline {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 10px 16px;
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
            border-radius: var(--radius-md);
            text-decoration: none;
            font-weight: 700;
            font-size: 13.5px;
            transition: all 0.2s ease;
        }

        .btn-wa-outline:hover {
            background: #10b981;
            color: #ffffff;
            border-color: #10b981;
        }

        /* ================= GALERI & FASILITAS ================= */
        .facility-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            align-items: stretch;
        }

        .facility-photos {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .facility-photo-card {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid var(--border-color);
            min-height: 240px;
            box-shadow: var(--shadow-sm);
        }

        .facility-photo-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .facility-list-box {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 26px;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 16px;
        }

        .facility-row {
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .facility-dot {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: var(--primary-light);
            color: var(--primary);
            font-weight: 800;
            font-size: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .facility-row h4 {
            font-size: 15px;
            font-weight: 700;
            color: var(--secondary);
            margin-bottom: 2px;
        }

        .facility-row p {
            font-size: 13.5px;
            color: var(--text-muted);
        }

        /* ================= FOOTER KONTAK ================= */
        .footer-kos {
            background: var(--secondary);
            color: #ffffff;
            padding: 44px 6% 32px;
            margin-top: 40px;
        }

        .footer-inner {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 24px;
            padding-bottom: 28px;
            border-bottom: 1px solid #1e293b;
        }

        .footer-inner h3 {
            font-size: 18px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .footer-inner small {
            color: #94a3b8;
            display: block;
            font-size: 12.5px;
            margin-bottom: 4px;
        }

        .footer-inner p {
            color: #e2e8f0;
            font-size: 14px;
        }

        @media (max-width: 840px) {
            .hero-section,
            .facility-layout {
                grid-template-columns: 1fr;
            }
            .room-grid {
                grid-template-columns: 1fr;
            }
            .hero-collage {
                grid-template-rows: 170px 170px;
            }
            .nav-links a:not(.btn-primary) {
                display: none;
            }
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="logo">KOSKU</div>
        <div class="nav-links">
            <a href="#kamar">Kamar Tersedia</a>
            <a href="#fasilitas">Fasilitas</a>
            <a href="#kontak">Lokasi & Kontak</a>
            <a href="login.php" class="btn-primary">Login Admin / Penghuni</a>
        </div>
    </nav>

    <!-- HERO SECTION -->
    <section class="hero-section">
        <div>
            <div class="avail-badge">
                <span class="dot"></span>
                Tersedia <?= $jumlah_kosong; ?> dari <?= $total_kamar; ?> Kamar Kosong
            </div>
            <h1 class="hero-brand">KOSKU<span>.</span></h1>
            <h2 class="hero-subtitle">Hunian Kos Nyaman, Bersih & Terkelola Rapi</h2>
            <p class="hero-desc">
                Cek ketersediaan kamar secara langsung, lihat rincian fasilitas, dan kelola pembayaran sewa bulanan melalui portal penghuni.
            </p>
            <div class="spec-pills">
                <span class="spec-pill">Kasur & Lemari</span>
                <span class="spec-pill">AC</span>
                <span class="spec-pill">WiFi 24 Jam</span>
                <span class="spec-pill">Dapur Bersama</span>
                <span class="spec-pill">Parkir Motor</span>
            </div>
            <div class="hero-buttons">
                <a href="#kamar" class="btn-primary">Lihat Kamar Tersedia</a>
                <a href="login.php" class="btn-secondary-outline">Masuk Akun Penghuni / Admin</a>
            </div>
        </div>

        <!-- KOLASE 3 FOTO LOKAL -->
        <div class="hero-collage">
            <div class="collage-box main-photo">
                <img src="img/depan.png" alt="Tampak Depan & Parkiran KOSKU">
                <span class="photo-label">Tampak Depan & Area Parkir</span>
            </div>
            <div class="collage-box">
                <img src="img/kamar1.png" alt="Interior Kamar KOSKU" style="object-position: center 65%;">
                <span class="photo-label">Interior Kamar</span>
            </div>
            <div class="collage-box">
                <img src="img/km1.png" alt="Kamar Mandi KOSKU">
                <span class="photo-label">Kamar Mandi</span>
            </div>
        </div>
    </section>

    <!-- KAMAR TERSEDIA -->
    <section id="kamar" class="section" style="padding-top: 20px;">
        <div class="section-head">
            <h2>Kamar Tersedia</h2>
            <p>Daftar unit kamar yang siap ditempati saat ini beserta tarif sewa per bulan.</p>
        </div>

        <?php
            $foto_kamar = ['img/kamar1.png', 'img/kamar2.png'];
            $idx = 0;
        ?>

        <div class="room-grid">
            <?php if ($jumlah_kosong > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($kamar_kosong)): ?>
                    <?php
                        $gambar = $foto_kamar[$idx % count($foto_kamar)];
                        $idx++;
                        $pesan_wa = urlencode("Halo Pengelola KOSKU, saya ingin bertanya mengenai Kamar " . $row['nomor_kamar'] . " (Rp " . number_format($row['harga_sewa'], 0, ',', '.') . "/bulan). Apakah masih tersedia?");
                    ?>
                    <div class="room-item">
                        <div class="room-img-wrap">
                            <img src="<?= $gambar; ?>" alt="Kamar <?= htmlspecialchars($row['nomor_kamar']); ?>">
                            <span class="room-status-tag">Tersedia</span>
                        </div>
                        <div class="room-content">
                            <div>
                                <div class="room-title">Kamar <?= htmlspecialchars($row['nomor_kamar']); ?></div>
                                <div class="room-cost">
                                    Rp <?= number_format($row['harga_sewa'], 0, ',', '.'); ?> <small>/ bulan</small>
                                </div>
                                <div class="room-specs">
                                    <p><strong style="color:var(--text-main);">Fasilitas:</strong> <?= htmlspecialchars($row['fasilitas']); ?></p>
                                    <p><strong style="color:var(--text-main);">Termasuk:</strong> WiFi, Air Bersih & Akses Dapur</p>
                                </div>
                            </div>
                            <a href="https://wa.me/6281234567890?text=<?= $pesan_wa; ?>" target="_blank" class="btn-wa-outline">
                                Tanya / Pesan via WhatsApp
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card" style="grid-column: 1 / -1; text-align:center; padding:40px 20px;">
                    <h3 style="color:var(--secondary); text-transform:none; font-size:18px; margin-bottom:6px;">Semua Kamar Sedang Terisi</h3>
                    <p>Saat ini belum ada kamar kosong. Silakan hubungi pengelola untuk informasi ketersediaan berikutnya.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- FASILITAS BERSAMA -->
    <section id="fasilitas" class="section" style="padding-top: 20px;">
        <div class="section-head">
            <h2>Fasilitas Kos</h2>
            <p>Fasilitas penunjang yang dapat digunakan bersama oleh seluruh penghuni.</p>
        </div>

        <div class="facility-layout">
            <div class="facility-photos">
                <div class="facility-photo-card">
                    <img src="img/dapur.png" alt="Dapur Bersama KOSKU">
                    <span class="photo-label">Dapur Bersama</span>
                </div>
                <div class="facility-photo-card">
                    <img src="img/km2.png" alt="Kamar Mandi Bersama">
                    <span class="photo-label">Kamar Mandi Bersih</span>
                </div>
            </div>

            <div class="facility-list-box">
                <div class="facility-row">
                    <div class="facility-dot">1</div>
                    <div>
                        <h4>Dapur Bersama & Kompor</h4>
                        <p>Dilengkapi kompor dua tungku dan wastafel cuci piring yang bersih untuk kebutuhan memasak penghuni.</p>
                    </div>
                </div>
                <div class="facility-row">
                    <div class="facility-dot">2</div>
                    <div>
                        <h4>Area Parkir Berkanopi</h4>
                        <p>Halaman parkir luas dan tertutup atap kanopi sehingga kendaraan aman dari panas maupun hujan.</p>
                    </div>
                </div>
                <div class="facility-row">
                    <div class="facility-dot">3</div>
                    <div>
                        <h4>WiFi & Air Lancar 24 Jam</h4>
                        <p>Akses internet stabil untuk kebutuhan kuliah dan pasokan air bersih yang selalu tersedia.</p>
                    </div>
                </div>
                <div class="facility-row">
                    <div class="facility-dot">4</div>
                    <div>
                        <h4>Akses Keluar Masuk 24 Jam</h4>
                        <p>Lingkungan aman dan kondusif dengan jam akses fleksibel bagi penghuni kos.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER KONTAK -->
    <footer id="kontak" class="footer-kos">
        <div class="footer-inner">
            <div>
                <h3>KOSKU</h3>
                <p>Sistem Informasi Pengelolaan & Layanan Penghuni Kos.</p>
            </div>
            <div>
                <small>Alamat Lokasi</small>
                <p>Jl. Pendidikan No. 10</p>
            </div>
            <div>
                <small>Kontak Pengelola (WhatsApp)</small>
                <p>0812-3456-7890 (08.00 – 20.00 WIB)</p>
            </div>
        </div>
        <p style="text-align:center; color:#64748b; font-size:12.5px; margin-top:24px;">
            © <?= date('Y'); ?> KOSKU — Sistem Informasi Pengelolaan Kos
        </p>
    </footer>

</body>
</html>