<?php
/**
 * SISTEM UPDATE DATA PENDUDUK RT 03
 * Fitur: Auto-Age, Tambah Anggota/ART, Pecah KK
 */

// 1. Konfigurasi Database
$host = 'gateway01.ap-southeast-1.prod.aws.tidbcloud.com';
$db   = 'db_penduduk';
$user = '4P4bgaq5fMCu3d3.root';
$pass = 'ADn7u4UQpf4dOGk3';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Koneksi Gagal: " . $e->getMessage());
}

// Daftar Pekerjaan dari Form Kelurahan
$list_pekerjaan = [
    "Akuntan", "Apoteker", "Belum Bekerja", "Biarawati", "Bidan Swasta", 
    "Buruh Harian Lepas", "Dosen Swasta", "Guru Swasta", "Ibu Rumah Tangga", 
    "Juru Masak", "Karyawan Honorer", "Karyawan Perusahaan Swasta", 
    "Konsultan Manajemen dan Teknis", "Kontraktor", "Nelayan", "Notaris", 
    "Pedagang Keliling", "Pelajar", "Pelaut", "Pembantu Rumah Tangga", 
    "Pemuka Agama", "Perangkat Desa", "Petani", "Peternak", "Pilot", 
    "PNS", "Polisi", "Seniman/Artist", "TNI", "Tukang Batu", "Tukang Cukur", 
    "Tukang Jahit", "Tukang Kayu", "Tukang Las", "Tukang Listrik", 
    "Tukang Rias", "Wartawan", "Wiraswasta"
];

// Fungsi Hitung Umur
function hitungUmur($tanggal_lahir) {
    if (!$tanggal_lahir) return null;
    $birthDate = new DateTime($tanggal_lahir);
    $today = new DateTime("today");
    return $birthDate->diff($today)->y;
}

// 2. Logika Pencarian & Tampilan
$hasil_pencarian = null;
$error = null;
$nik_login = $_POST['nik'] ?? $_GET['nik_ref'] ?? null;

if ($nik_login) {
    $stmt = $pdo->prepare("SELECT alamat_blok FROM penduduk WHERE nik = ?");
    $stmt->execute([$nik_login]);
    $orang = $stmt->fetch();

    if ($orang) {
        $blok = $orang['alamat_blok'];
        // Tampilkan semua (termasuk yang pecah KK tapi beri tanda)
        $stmt_keluarga = $pdo->prepare("SELECT * FROM penduduk WHERE alamat_blok = ? ORDER BY is_art ASC, is_keluar_kk ASC, is_meninggal ASC, nik ASC");
        $stmt_keluarga->execute([$blok]);
        $hasil_pencarian = $stmt_keluarga->fetchAll();
    } else {
        $error = "NIK tidak ditemukan dalam data RT 03.";
    }
}

// 3. Logika Tambah Anggota/ART Baru
if (isset($_POST['tambah_baru'])) {
    $sql = "INSERT INTO penduduk (nik, nama, alamat_blok, is_art) VALUES (?, ?, ?, ?)";
    $stmt_add = $pdo->prepare($sql);
    $stmt_add->execute([
        $_POST['new_nik'],
        $_POST['new_nama'],
        $_POST['blok_asli'],
        isset($_POST['is_art']) ? 1 : 0
    ]);
    header("Location: " . $_SERVER['PHP_SELF'] . "?status=added&nik_ref=" . $_POST['nik_asli']);
    exit;
}

// 4. Logika Update Massal (Simpan Semua)
if (isset($_POST['update_semua'])) {
    foreach ($_POST['pdata'] as $nik => $fields) {
        // Hitung umur otomatis dari tanggal lahir sebelum simpan
        $umur_otomatis = hitungUmur($fields['tanggal_lahir']);

        $sql = "UPDATE penduduk SET 
                tanggal_lahir = ?,
                umur = ?, 
                jenis_kelamin = ?, 
                jenis_pekerjaan = ?, 
                no_kk = ?, 
                bantuan_pkh = ?, 
                bantuan_bpnt = ?, 
                bantuan_pbi = ?,
                is_meninggal = ?,
                is_keluar_kk = ?,
                is_art = ?
                WHERE nik = ?";
        
        $stmt_update = $pdo->prepare($sql);
        $stmt_update->execute([
            $fields['tanggal_lahir'] ?: null,
            $umur_otomatis,
            $fields['jenis_kelamin'],
            $fields['pekerjaan'],
            $fields['no_kk'],
            isset($fields['pkh']) ? 1 : 0,
            isset($fields['bpnt']) ? 1 : 0,
            isset($fields['pbi']) ? 1 : 0,
            isset($fields['is_meninggal']) ? 1 : 0,
            isset($fields['is_keluar_kk']) ? 1 : 0,
            isset($fields['is_art']) ? 1 : 0,
            $nik
        ]);
    }
    header("Location: " . $_SERVER['PHP_SELF'] . "?status=success&nik_ref=" . $_POST['nik_asli']);
    exit;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Data Penduduk RT 03</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-5">

    <div class="max-w-4xl mx-auto bg-white p-8 rounded-lg shadow">
        <h1 class="text-2xl font-bold mb-6 border-b pb-2 text-gray-800 flex justify-between items-center">
            Sistem Data Warga RT 03
            <span class="text-sm font-normal text-gray-500">Tahun 2026</span>
        </h1>

        <!-- Notifikasi -->
        <?php if (isset($_GET['status'])): ?>
            <div class="bg-green-100 text-green-700 p-3 rounded mb-6 border border-green-200 flex items-center shadow-sm">
                <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                <?php echo $_GET['status'] == 'success' ? 'Perubahan data berhasil disimpan!' : 'Anggota baru berhasil ditambahkan!'; ?>
            </div>
        <?php endif; ?>

        <!-- Form Login NIK -->
        <form method="POST" class="mb-8 flex gap-2">
            <input type="text" name="nik" placeholder="Masukkan NIK Salah Satu Anggota Keluarga" value="<?php echo htmlspecialchars($nik_login); ?>" required 
                   class="flex-1 p-2 border rounded shadow-sm focus:ring-2 focus:ring-blue-500 outline-none">
            <button type="submit" name="cari_nik" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 transition font-semibold">
                Cek Data
            </button>
        </form>

        <?php if ($error): ?>
            <div class="bg-red-100 text-red-700 p-3 rounded mb-4 border border-red-200"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($hasil_pencarian): ?>
            <div class="mb-4 flex justify-between items-center bg-gray-50 p-3 rounded border">
                <div>
                    <p class="text-gray-600 text-sm">Blok / Alamat:</p>
                    <strong class="text-lg text-blue-800"><?php echo $hasil_pencarian[0]['alamat_blok']; ?></strong>
                </div>
                <div class="text-right">
                    <p class="text-gray-600 text-sm">Total Terdaftar:</p>
                    <span class="text-lg font-bold"><?php echo count($hasil_pencarian); ?> Orang</span>
                </div>
            </div>

            <!-- Bagian Tambah Anggota Baru -->
            <details class="mb-6 bg-blue-50 border border-blue-200 rounded-lg overflow-hidden">
                <summary class="p-3 font-bold text-blue-800 cursor-pointer hover:bg-blue-100 flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                    Tambah Anggota Keluarga / ART Baru
                </summary>
                <form method="POST" class="p-4 grid grid-cols-1 md:grid-cols-3 gap-3">
                    <input type="hidden" name="nik_asli" value="<?php echo htmlspecialchars($nik_login); ?>">
                    <input type="hidden" name="blok_asli" value="<?php echo $hasil_pencarian[0]['alamat_blok']; ?>">
                    <input type="text" name="new_nama" placeholder="Nama Lengkap" required class="p-2 border rounded">
                    <input type="text" name="new_nik" placeholder="NIK (16 Digit)" required class="p-2 border rounded">
                    <div class="flex gap-2">
                        <label class="flex-1 flex items-center justify-center gap-2 bg-white border rounded text-xs cursor-pointer">
                            <input type="checkbox" name="is_art" class="w-4 h-4"> Status ART?
                        </label>
                        <button type="submit" name="tambah_baru" class="bg-blue-600 text-white px-4 py-2 rounded font-bold hover:bg-blue-700">Simpan</button>
                    </div>
                </form>
            </details>

            <form method="POST">
                <input type="hidden" name="nik_asli" value="<?php echo htmlspecialchars($nik_login); ?>">
                
                <div class="space-y-6">
                    <?php foreach ($hasil_pencarian as $p): ?>
                    <div class="border p-5 rounded-lg shadow-sm relative overflow-hidden transition-all 
                        <?php 
                            if ($p['is_meninggal']) echo 'bg-red-50 border-red-200 opacity-60';
                            elseif ($p['is_keluar_kk']) echo 'bg-yellow-50 border-yellow-200 opacity-75';
                            elseif ($p['is_art']) echo 'bg-blue-50 border-blue-200';
                            else echo 'bg-white border-gray-200'; 
                        ?>">
                        
                        <div class="absolute top-0 left-0 w-1.5 h-full 
                            <?php 
                                if ($p['is_meninggal']) echo 'bg-red-600';
                                elseif ($p['is_keluar_kk']) echo 'bg-yellow-500';
                                elseif ($p['is_art']) echo 'bg-cyan-500';
                                else echo 'bg-blue-500'; 
                            ?>"></div>
                        
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h3 class="font-bold text-lg flex items-center gap-2">
                                    <?php echo $p['nama']; ?>
                                    <?php if($p['is_meninggal']): ?>
                                        <span class="text-[9px] bg-red-600 text-white px-1.5 py-0.5 rounded uppercase font-black">ALM</span>
                                    <?php elseif($p['is_keluar_kk']): ?>
                                        <span class="text-[9px] bg-yellow-600 text-white px-1.5 py-0.5 rounded uppercase font-black">Pecah KK</span>
                                    <?php elseif($p['is_art']): ?>
                                        <span class="text-[9px] bg-cyan-600 text-white px-1.5 py-0.5 rounded uppercase font-black">ART</span>
                                    <?php endif; ?>
                                </h3>
                                <p class="text-xs text-gray-500 font-semibold uppercase">NIK: <?php echo $p['nik']; ?></p>
                            </div>
                            
                            <div class="flex flex-col gap-1 items-end">
                                <!-- Status Checkboxes -->
                                <div class="flex gap-2">
                                    <label class="flex items-center gap-1 cursor-pointer bg-white px-1.5 py-0.5 border rounded text-[10px] hover:bg-gray-100">
                                        <input type="checkbox" name="pdata[<?php echo $p['nik']; ?>][is_art]" <?php echo $p['is_art'] ? 'checked' : ''; ?> class="w-3 h-3"> ART
                                    </label>
                                    <label class="flex items-center gap-1 cursor-pointer bg-white px-1.5 py-0.5 border rounded text-[10px] hover:bg-yellow-100">
                                        <input type="checkbox" name="pdata[<?php echo $p['nik']; ?>][is_keluar_kk]" <?php echo $p['is_keluar_kk'] ? 'checked' : ''; ?> class="w-3 h-3 accent-yellow-600"> Pecah KK
                                    </label>
                                    <label class="flex items-center gap-1 cursor-pointer bg-white px-1.5 py-0.5 border rounded text-[10px] hover:bg-red-100">
                                        <input type="checkbox" name="pdata[<?php echo $p['nik']; ?>][is_meninggal]" <?php echo $p['is_meninggal'] ? 'checked' : ''; ?> class="w-3 h-3 accent-red-600"> Meninggal
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <!-- Tanggal Lahir & Auto Age -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1 text-blue-700">Tanggal Lahir</label>
                                <input type="date" name="pdata[<?php echo $p['nik']; ?>][tanggal_lahir]" value="<?php echo $p['tanggal_lahir']; ?>" 
                                       class="w-full p-2 border rounded bg-white text-sm focus:border-blue-400 outline-none"
                                       <?php echo ($p['is_meninggal'] || $p['is_keluar_kk']) ? 'disabled' : ''; ?>>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Umur (Otomatis)</label>
                                <div class="p-2 border rounded bg-gray-100 text-sm font-bold text-gray-700">
                                    <?php 
                                        $umur = hitungUmur($p['tanggal_lahir']);
                                        echo $umur !== null ? $umur . " Tahun" : "-"; 
                                    ?>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Jenis Kelamin</label>
                                <select name="pdata[<?php echo $p['nik']; ?>][jenis_kelamin]" class="w-full p-2 border rounded bg-white text-sm focus:border-blue-400 outline-none"
                                        <?php echo ($p['is_meninggal'] || $p['is_keluar_kk']) ? 'disabled' : ''; ?>>
                                    <option value="">-- Pilih --</option>
                                    <option value="L" <?php echo $p['jenis_kelamin'] == 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                                    <option value="P" <?php echo $p['jenis_kelamin'] == 'P' ? 'selected' : ''; ?>>Perempuan</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Pekerjaan</label>
                                <select name="pdata[<?php echo $p['nik']; ?>][pekerjaan]" class="w-full p-2 border rounded bg-white text-sm focus:border-blue-400 outline-none"
                                        <?php echo ($p['is_meninggal'] || $p['is_keluar_kk']) ? 'disabled' : ''; ?>>
                                    <option value="">-- Pilih Pekerjaan --</option>
                                    <?php foreach($list_pekerjaan as $job): ?>
                                        <option value="<?php echo $job; ?>" <?php echo ($p['jenis_pekerjaan'] == $job) ? 'selected' : ''; ?>><?php echo $job; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">No. Kartu Keluarga (KK)</label>
                                <input type="text" name="pdata[<?php echo $p['nik']; ?>][no_kk]" value="<?php echo $p['no_kk']; ?>" 
                                       placeholder="16 digit nomor KK" class="w-full p-2 border rounded bg-white text-sm focus:border-blue-400 outline-none"
                                       <?php echo ($p['is_meninggal'] || $p['is_keluar_kk']) ? 'disabled' : ''; ?>>
                            </div>

                            <div class="md:col-span-1">
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Jenis Bantuan</label>
                                <div class="flex gap-2 border p-1.5 rounded bg-white text-[10px]">
                                    <label class="flex items-center gap-1 cursor-pointer"><input type="checkbox" name="pdata[<?php echo $p['nik']; ?>][pkh]" <?php echo $p['bantuan_pkh'] ? 'checked' : ''; ?> <?php echo ($p['is_meninggal'] || $p['is_keluar_kk']) ? 'disabled' : ''; ?>> PKH</label>
                                    <label class="flex items-center gap-1 cursor-pointer"><input type="checkbox" name="pdata[<?php echo $p['nik']; ?>][bpnt]" <?php echo $p['bantuan_bpnt'] ? 'checked' : ''; ?> <?php echo ($p['is_meninggal'] || $p['is_keluar_kk']) ? 'disabled' : ''; ?>> BPNT</label>
                                    <label class="flex items-center gap-1 cursor-pointer"><input type="checkbox" name="pdata[<?php echo $p['nik']; ?>][pbi]" <?php echo $p['bantuan_pbi'] ? 'checked' : ''; ?> <?php echo ($p['is_meninggal'] || $p['is_keluar_kk']) ? 'disabled' : ''; ?>> PBI</label>
                                </div>
                                <p class="text-left text-gray-500 text-[10px] mt-2 italic">PKH (Program Keluarga Harapan), BPNT (Bantuan Pangan Non-Tunai) dan PBI (Penerima Bantuan Iuran).</p>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-8 sticky bottom-5">
                    <button type="submit" name="update_semua" class="w-full bg-blue-700 text-white py-4 rounded-lg shadow-2xl hover:bg-blue-800 transition font-bold text-lg flex justify-center items-center gap-2 border-4 border-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                        Simpan Semua Perubahan Data
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>

</body>
</html>