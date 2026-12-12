<?php
session_start();
include 'koneksi.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$pesan = "";

// 1. Tambah Kamar Baru
if (isset($_POST['tambah_kamar'])) {
    $nomor_kamar = mysqli_real_escape_string($conn, $_POST['nomor_kamar']);
    $harga_sewa  = (int) $_POST['harga_sewa'];
    $fasilitas   = mysqli_real_escape_string($conn, $_POST['fasilitas']);

    $cek = mysqli_query($conn, "SELECT * FROM kamar WHERE nomor_kamar = '$nomor_kamar'");
    if (mysqli_num_rows($cek) > 0) {
        $pesan = "<div style='background:#fee2e2; color:#dc2626; padding:12px 16px; border-radius:10px; margin-bottom:15px; font-weight:600;'>Nomor kamar $nomor_kamar sudah terdaftar!</div>";
    } else {
        mysqli_query($conn, "INSERT INTO kamar (nomor_kamar, harga_sewa, fasilitas, status) VALUES ('$nomor_kamar', $harga_sewa, '$fasilitas', 'Kosong')");
        $pesan = "<div style='background:#dcfce7; color:#15803d; padding:12px 16px; border-radius:10px; margin-bottom:15px; font-weight:600;'>Kamar $nomor_kamar berhasil ditambahkan!</div>";
    }
}

// 2. Edit Kamar
if (isset($_POST['edit_kamar'])) {
    $id_kamar   = (int) $_POST['id_kamar'];
    $harga_sewa = (int) $_POST['harga_sewa'];
    $fasilitas  = mysqli_real_escape_string($conn, $_POST['fasilitas']);

    mysqli_query($conn, "UPDATE kamar SET harga_sewa = $harga_sewa, fasilitas = '$fasilitas' WHERE id_kamar = $id_kamar");
    $pesan = "<div style='background:#dcfce7; color:#15803d; padding:12px 16px; border-radius:10px; margin-bottom:15px; font-weight:600;'>Data kamar berhasil diperbarui!</div>";
}

// 3. Hapus Kamar (Cegah hapus jika kamar masih Terisi)
if (isset($_GET['hapus'])) {
    $id_kamar = (int) $_GET['hapus'];
    $cek_status = mysqli_fetch_assoc(mysqli_query($conn, "SELECT nomor_kamar, status FROM kamar WHERE id_kamar = $id_kamar"));
    if ($cek_status && $cek_status['status'] === 'Terisi') {
        $pesan = "<div style='background:#fee2e2; color:#dc2626; padding:12px 16px; border-radius:10px; margin-bottom:15px; font-weight:600;'>Kamar " . htmlspecialchars($cek_status['nomor_kamar']) . " sedang Terisi! Pindahkan atau hapus penghuninya terlebih dahulu sebelum menghapus kamar.</div>";
    } else {
        mysqli_query($conn, "DELETE FROM kamar WHERE id_kamar = $id_kamar");
        header("Location: admin-kamar.php");
        exit;
    }
}

$data_kamar = mysqli_query($conn, "SELECT * FROM kamar ORDER BY nomor_kamar ASC");

$daftar_fasilitas = [
    "AC, Kamar Mandi Dalam",
    "AC",
    "Kipas Angin, Kamar Mandi Dalam",
    "Kipas Angin"
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Kamar - KOSKU</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .modal { display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(15,23,42,0.55); justify-content:center; align-items:center; }
        .modal-content { background:white; padding:25px; border-radius:16px; width:100%; max-width:420px; }
        .btn-danger { text-decoration:none; font-size:12px; display:inline-block; }
    </style>
</head>
<body>
    <div class="wrapper">
        <aside class="sidebar">
            <h2>KOSKU</h2>
            <a href="admin-dashboard.php">
                <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                Dashboard
            </a>
            <a href="admin-kamar.php" class="active">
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
        </aside>
        <main class="main-content">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <h1>Data Kamar</h1>
                <button class="btn-primary" onclick="document.getElementById('modalTambah').style.display='flex'">+ Tambah Kamar</button>
            </div>
            <?= $pesan; ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nomor Kamar</th>
                            <th>Harga Sewa</th>
                            <th>Fasilitas</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($data_kamar)): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><strong><?= htmlspecialchars($row['nomor_kamar']); ?></strong></td>
                            <td>Rp <?= number_format($row['harga_sewa'], 0, ',', '.'); ?></td>
                            <td><?= htmlspecialchars($row['fasilitas']); ?></td>
                            <td>
                                <?php if ($row['status'] === 'Terisi'): ?>
                                    <span class="badge-lunas">Terisi</span>
                                <?php else: ?>
                                    <span class="badge-belum">Kosong</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn-primary" style="padding:6px 12px; font-size:12px;" 
                                    onclick="bukaEdit(<?= $row['id_kamar']; ?>, '<?= htmlspecialchars($row['nomor_kamar'], ENT_QUOTES); ?>', <?= $row['harga_sewa']; ?>, '<?= htmlspecialchars($row['fasilitas'], ENT_QUOTES); ?>')">
                                    Edit
                                </button>
                                <a href="admin-kamar.php?hapus=<?= $row['id_kamar']; ?>" class="btn-danger" onclick="return confirm('Yakin ingin menghapus kamar <?= htmlspecialchars($row['nomor_kamar'], ENT_QUOTES); ?>?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Modal Tambah Kamar -->
    <div id="modalTambah" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom:15px;">Tambah Kamar Baru</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Nomor Kamar</label>
                    <input type="text" name="nomor_kamar" placeholder="Contoh: A04" required>
                </div>
                <div class="form-group">
                    <label>Harga Sewa (Rp / bulan)</label>
                    <input type="number" name="harga_sewa" placeholder="Contoh: 600000" required>
                </div>
                <div class="form-group">
                    <label>Fasilitas Utama <small style="font-weight:400; color:var(--text-muted);">(Sudah termasuk Kasur, Lemari & WiFi)</small></label>
                    <select name="fasilitas" required>
                        <option value="" disabled selected>-- Pilih Tipe Fasilitas --</option>
                        <?php foreach ($daftar_fasilitas as $fas): ?>
                            <option value="<?= htmlspecialchars($fas); ?>"><?= htmlspecialchars($fas); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display:flex; gap:10px; margin-top:15px;">
                    <button type="button" onclick="document.getElementById('modalTambah').style.display='none'" style="flex:1; padding:10px; border:1px solid #cbd5e1; background:#f8fafc; border-radius:10px; cursor:pointer; font-weight:600;">Batal</button>
                    <button type="submit" name="tambah_kamar" class="btn-primary" style="flex:2;">Simpan Kamar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Kamar -->
    <div id="modalEdit" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom:15px;">Edit Kamar <span id="judulEditKamar"></span></h2>
            <form method="POST">
                <input type="hidden" name="id_kamar" id="edit_id_kamar">
                <div class="form-group">
                    <label>Harga Sewa (Rp / bulan)</label>
                    <input type="number" name="harga_sewa" id="edit_harga" required>
                </div>
                <div class="form-group">
                    <label>Fasilitas Utama <small style="font-weight:400; color:var(--text-muted);">(Sudah termasuk Kasur, Lemari & WiFi)</small></label>
                    <select name="fasilitas" id="edit_fasilitas" required>
                        <?php foreach ($daftar_fasilitas as $fas): ?>
                            <option value="<?= htmlspecialchars($fas); ?>"><?= htmlspecialchars($fas); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display:flex; gap:10px; margin-top:15px;">
                    <button type="button" onclick="document.getElementById('modalEdit').style.display='none'" style="flex:1; padding:10px; border:1px solid #cbd5e1; background:#f8fafc; border-radius:10px; cursor:pointer; font-weight:600;">Batal</button>
                    <button type="submit" name="edit_kamar" class="btn-primary" style="flex:2;">Update Kamar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function bukaEdit(id, nomor, harga, fasilitas) {
            document.getElementById('edit_id_kamar').value = id;
            document.getElementById('judulEditKamar').innerText = nomor;
            document.getElementById('edit_harga').value = harga;

            const selectFas = document.getElementById('edit_fasilitas');
            let ada = false;
            for (let i = 0; i < selectFas.options.length; i++) {
                if (selectFas.options[i].value === fasilitas) {
                    ada = true;
                    break;
                }
            }
            if (!ada && fasilitas !== '') {
                const opt = document.createElement('option');
                opt.value = fasilitas;
                opt.text = fasilitas;
                selectFas.add(opt);
            }
            selectFas.value = fasilitas;

            document.getElementById('modalEdit').style.display = 'flex';
        }
    </script>
</body>
</html>