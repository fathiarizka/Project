<?php
session_start();
include 'koneksi.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$pesan = "";

// 1. Proses Tambah Penghuni + Akun Login Pribadi
if (isset($_POST['tambah_penghuni'])) {
    $nama      = mysqli_real_escape_string($conn, $_POST['nama']);
    $username  = mysqli_real_escape_string($conn, $_POST['username']);
    $password  = mysqli_real_escape_string($conn, $_POST['password']);
    $no_hp     = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $tgl_masuk = mysqli_real_escape_string($conn, $_POST['tgl_masuk']);
    $id_kamar  = (int) $_POST['id_kamar'];

    $cek_user = mysqli_query($conn, "SELECT id_penghuni FROM penghuni WHERE username = '$username'");
    if (mysqli_num_rows($cek_user) > 0) {
        $pesan = "<div style='background:#fee2e2; color:#dc2626; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-weight:600;'>Username '" . htmlspecialchars($username) . "' sudah dipakai penghuni lain!</div>";
    } elseif ($id_kamar <= 0) {
        $pesan = "<div style='background:#fee2e2; color:#dc2626; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-weight:600;'>Silakan pilih kamar kosong terlebih dahulu!</div>";
    } else {
        $insert = mysqli_query($conn, "INSERT INTO penghuni (nama, username, password, no_hp, tgl_masuk, id_kamar) VALUES ('$nama', '$username', '$password', '$no_hp', '$tgl_masuk', $id_kamar)");
        if ($insert) {
            mysqli_query($conn, "UPDATE kamar SET status = 'Terisi' WHERE id_kamar = $id_kamar");
            $pesan = "<div style='background:#dcfce7; color:#15803d; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-weight:600;'>Penghuni " . htmlspecialchars($nama) . " (username: " . htmlspecialchars($username) . ") berhasil ditambahkan!</div>";
        } else {
            $pesan = "<div style='background:#fee2e2; color:#dc2626; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-weight:600;'>Gagal menambahkan penghuni: " . htmlspecialchars(mysqli_error($conn)) . "</div>";
        }
    }
}

// 2. Proses Edit Data & Password Penghuni
if (isset($_POST['edit_penghuni'])) {
    $id_penghuni   = (int) $_POST['id_penghuni'];
    $nama          = mysqli_real_escape_string($conn, $_POST['nama']);
    $username      = mysqli_real_escape_string($conn, $_POST['username']);
    $password      = mysqli_real_escape_string($conn, $_POST['password']);
    $no_hp         = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $tgl_masuk     = mysqli_real_escape_string($conn, $_POST['tgl_masuk']);
    $id_kamar_lama = (int) $_POST['id_kamar_lama'];
    $id_kamar_baru = (int) $_POST['id_kamar_baru'];

    // Cek duplikasi username milik penghuni lain
    $cek_duplikat = mysqli_query($conn, "SELECT id_penghuni FROM penghuni WHERE username = '$username' AND id_penghuni != $id_penghuni");
    if (mysqli_num_rows($cek_duplikat) > 0) {
        $pesan = "<div style='background:#fee2e2; color:#dc2626; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-weight:600;'>Gagal update! Username '" . htmlspecialchars($username) . "' sudah digunakan penghuni lain.</div>";
    } elseif ($id_kamar_baru <= 0) {
        $pesan = "<div style='background:#fee2e2; color:#dc2626; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-weight:600;'>Gagal update! Pilihan kamar tidak valid.</div>";
    } else {
        // Jika pindah ke kamar baru, pastikan kamar baru memang Kosong atau kamar lama sendiri
        $boleh_pindah = true;
        if ($id_kamar_lama !== $id_kamar_baru) {
            $cek_kamar_baru = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status, nomor_kamar FROM kamar WHERE id_kamar = $id_kamar_baru"));
            if (!$cek_kamar_baru || $cek_kamar_baru['status'] !== 'Kosong') {
                $boleh_pindah = false;
                $no_kmr_err = $cek_kamar_baru ? htmlspecialchars($cek_kamar_baru['nomor_kamar']) : '';
                $pesan = "<div style='background:#fee2e2; color:#dc2626; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-weight:600;'>Gagal pindah! Kamar $no_kmr_err sedang tidak kosong.</div>";
            }
        }

        if ($boleh_pindah) {
            $update = mysqli_query($conn, "UPDATE penghuni SET nama = '$nama', username = '$username', password = '$password', no_hp = '$no_hp', tgl_masuk = '$tgl_masuk', id_kamar = $id_kamar_baru WHERE id_penghuni = $id_penghuni");
            if ($update) {
                if ($id_kamar_lama !== $id_kamar_baru) {
                    mysqli_query($conn, "UPDATE kamar SET status = 'Kosong' WHERE id_kamar = $id_kamar_lama");
                    mysqli_query($conn, "UPDATE kamar SET status = 'Terisi' WHERE id_kamar = $id_kamar_baru");
                }
                $pesan = "<div style='background:#dcfce7; color:#15803d; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-weight:600;'>Data & akun login " . htmlspecialchars($nama) . " berhasil diperbarui!</div>";
            } else {
                $pesan = "<div style='background:#fee2e2; color:#dc2626; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-weight:600;'>Gagal memperbarui data: " . htmlspecialchars(mysqli_error($conn)) . "</div>";
            }
        }
    }
}

// 3. Proses Hapus Penghuni
if (isset($_GET['hapus']) && isset($_GET['kamar'])) {
    $id_penghuni = (int) $_GET['hapus'];
    $id_kamar    = (int) $_GET['kamar'];
    mysqli_query($conn, "DELETE FROM penghuni WHERE id_penghuni = $id_penghuni");
    if ($id_kamar > 0) {
        mysqli_query($conn, "UPDATE kamar SET status = 'Kosong' WHERE id_kamar = $id_kamar");
    }
    header("Location: admin-penghuni.php");
    exit;
}

// Ambil data penghuni untuk tabel utama
$data_penghuni = mysqli_query($conn, "SELECT penghuni.*, kamar.nomor_kamar, kamar.harga_sewa FROM penghuni JOIN kamar ON penghuni.id_kamar = kamar.id_kamar ORDER BY kamar.nomor_kamar ASC");

// Ambil daftar kamar kosong untuk modal tambah
$kamar_kosong_tambah = mysqli_query($conn, "SELECT * FROM kamar WHERE status = 'Kosong' ORDER BY nomor_kamar ASC");

// Jika ada parameter ?edit=ID, ambil data penghuni yang sedang diedit & daftar kamar valid (Kosong atau kamar miliknya sendiri)
$edit_data = null;
$daftar_kamar_edit = null;
if (isset($_GET['edit'])) {
    $id_edit = (int) $_GET['edit'];
    $q_edit = mysqli_query($conn, "SELECT * FROM penghuni WHERE id_penghuni = $id_edit");
    if ($q_edit && mysqli_num_rows($q_edit) > 0) {
        $edit_data = mysqli_fetch_assoc($q_edit);
        $kamar_milik_sendiri = (int) $edit_data['id_kamar'];
        $daftar_kamar_edit = mysqli_query($conn, "SELECT * FROM kamar WHERE status = 'Kosong' OR id_kamar = $kamar_milik_sendiri ORDER BY nomor_kamar ASC");
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Penghuni - KOSKU</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .modal { display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(15,23,42,0.55); justify-content:center; align-items:center; }
        .modal-content { background:white; padding:28px; border-radius:16px; width:100%; max-width:460px; max-height:90vh; overflow-y:auto; }
        .btn-danger { text-decoration:none; font-size:12.5px; display:inline-block; }
    </style>
</head>
<body>
    <div class="wrapper">
        <aside class="sidebar">
            <h2>KOSKU</h2>
            <a href="admin-dashboard.php">Dashboard</a>
            <a href="admin-kamar.php">Data Kamar</a>
            <a href="admin-penghuni.php" class="active">Data Penghuni</a>
            <a href="admin-pembayaran.php">Pembayaran</a>
            <a href="admin-laporan.php">Laporan</a>
            <a href="logout.php">Logout</a>
        </aside>
        <main class="main-content">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <h1>Data Penghuni</h1>
                <button class="btn-primary" onclick="document.getElementById('modalTambah').style.display='flex'">+ Tambah Penghuni</button>
            </div>
            <?= $pesan; ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Penghuni</th>
                            <th>Username Login</th>
                            <th>Nomor Kamar</th>
                            <th>Tarif Sewa</th>
                            <th>No. HP</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($data_penghuni)): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><strong><?= htmlspecialchars($row['nama']); ?></strong></td>
                            <td><code style="background:#f1f5f9; padding:3px 8px; border-radius:6px;"><?= htmlspecialchars($row['username']); ?></code></td>
                            <td><?= htmlspecialchars($row['nomor_kamar']); ?></td>
                            <td>Rp <?= number_format($row['harga_sewa'], 0, ',', '.'); ?></td>
                            <td><?= htmlspecialchars($row['no_hp']); ?></td>
                            <td style="display:flex; gap:6px; align-items:center;">
                                <a href="admin-penghuni.php?edit=<?= $row['id_penghuni']; ?>" class="btn-primary" style="padding:6px 12px; font-size:12.5px; text-decoration:none;">
                                    Edit
                                </a>
                                <a href="admin-penghuni.php?hapus=<?= $row['id_penghuni']; ?>&kamar=<?= $row['id_kamar']; ?>" class="btn-danger" onclick="return confirm('Hapus penghuni <?= htmlspecialchars($row['nama'], ENT_QUOTES); ?>? Status kamar akan otomatis kembali Kosong.')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Modal Tambah Penghuni -->
    <div id="modalTambah" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom:18px; font-size:20px;">Tambah Penghuni Baru</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Nama Lengkap Penghuni</label>
                    <input type="text" name="nama" placeholder="Contoh: Budi Santoso" required>
                </div>
                <div style="display:flex; gap:10px;">
                    <div class="form-group" style="flex:1;">
                        <label>Username Login</label>
                        <input type="text" name="username" placeholder="Contoh: budi" required>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>Password Login</label>
                        <input type="text" name="password" value="12345" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Pilih Kamar (Hanya Kamar Kosong)</label>
                    <select name="id_kamar" required>
                        <option value="">-- Pilih Kamar Kosong --</option>
                        <?php while ($km = mysqli_fetch_assoc($kamar_kosong_tambah)): ?>
                            <option value="<?= $km['id_kamar']; ?>">
                                Kamar <?= htmlspecialchars($km['nomor_kamar']); ?> (Rp <?= number_format($km['harga_sewa'], 0, ',', '.'); ?>/bln)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nomor HP / WhatsApp</label>
                    <input type="text" name="no_hp" placeholder="Contoh: 0812-3456-7890" required>
                </div>
                <div class="form-group">
                    <label>Tanggal Masuk</label>
                    <input type="date" name="tgl_masuk" required>
                </div>
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="button" onclick="document.getElementById('modalTambah').style.display='none'" style="flex:1; padding:10px; border:1px solid #cbd5e1; background:#f8fafc; border-radius:10px; cursor:pointer; font-weight:600;">Batal</button>
                    <button type="submit" name="tambah_penghuni" class="btn-primary" style="flex:2;">Simpan Penghuni</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Penghuni -->
    <div id="modalEditPenghuni" class="modal" style="<?= $edit_data ? 'display:flex;' : 'display:none;'; ?>">
        <div class="modal-content">
            <h2 style="margin-bottom:18px; font-size:20px;">Edit Data & Akun Penghuni</h2>
            <?php if ($edit_data): ?>
            <form method="POST">
                <input type="hidden" name="id_penghuni" value="<?= (int) $edit_data['id_penghuni']; ?>">
                <input type="hidden" name="id_kamar_lama" value="<?= (int) $edit_data['id_kamar']; ?>">
                <div class="form-group">
                    <label>Nama Lengkap Penghuni</label>
                    <input type="text" name="nama" value="<?= htmlspecialchars($edit_data['nama']); ?>" required>
                </div>
                <div style="display:flex; gap:10px;">
                    <div class="form-group" style="flex:1;">
                        <label>Username Login</label>
                        <input type="text" name="username" value="<?= htmlspecialchars($edit_data['username']); ?>" required>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>Password Login</label>
                        <input type="text" name="password" value="<?= htmlspecialchars($edit_data['password']); ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Kamar Ditempati</label>
                    <select name="id_kamar_baru" required>
                        <?php if ($daftar_kamar_edit): ?>
                            <?php while ($km_edit = mysqli_fetch_assoc($daftar_kamar_edit)): ?>
                                <?php
                                    $is_current = ((int) $km_edit['id_kamar'] === (int) $edit_data['id_kamar']);
                                    $label_kamar = $is_current
                                        ? "Tetap di Kamar " . $km_edit['nomor_kamar'] . " (Rp " . number_format($km_edit['harga_sewa'], 0, ',', '.') . "/bln)"
                                        : "Pindah ke Kamar " . $km_edit['nomor_kamar'] . " (Rp " . number_format($km_edit['harga_sewa'], 0, ',', '.') . "/bln)";
                                ?>
                                <option value="<?= (int) $km_edit['id_kamar']; ?>" <?= $is_current ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($label_kamar); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nomor HP / WhatsApp</label>
                    <input type="text" name="no_hp" value="<?= htmlspecialchars($edit_data['no_hp']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Tanggal Masuk</label>
                    <input type="date" name="tgl_masuk" value="<?= htmlspecialchars($edit_data['tgl_masuk']); ?>" required>
                </div>
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <a href="admin-penghuni.php" style="flex:1; padding:10px; border:1px solid #cbd5e1; background:#f8fafc; border-radius:10px; cursor:pointer; font-weight:600; text-decoration:none; color:#1e293b; text-align:center;">Batal</a>
                    <button type="submit" name="edit_penghuni" class="btn-primary" style="flex:2;">Update Data</button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
```[cite: 1]

---

### Catatan Kecil Saat Kamu Mencobanya

* **Tombol Edit sekarang membuka `?edit=ID`:** Ini sengaja dibuat agar daftar kamar yang muncul saat edit langsung diambil akurat dari database (`Kosong` + kamar penghuni itu sendiri), tanpa risiko `select` lupa ke-reset kalau kamu klik Edit beberapa kali[cite: 1].
* **Klik Batal saat Edit:** Mengarahkan kembali ke `admin-penghuni.php` agar parameter `?edit=` bersih lagi.

Silakan coba dulu di XAMPP/Laragon-mu. Kalau ada bagian yang terasa kurang pas atau mau langsung lanjut ke **poin 3 & 4** (penghapusan penghuni yang punya riwayat bayar + keamanan login & query), tinggal bilang saja!