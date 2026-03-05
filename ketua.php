<?php
/**
 * DASHBOARD KHUSUS KETUA RT 03
 * File: ketua.php (Dashboard Admin & Monitoring)
 */

session_start();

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

// 2. Login Logic
if (isset($_POST['login_rt'])) {
    if ($_POST['username'] === 'rt03' && $_POST['password'] === 'adminrt03') {
        $_SESSION['is_rt'] = true;
    } else {
        $error_login = "Login gagal!";
    }
}

if (isset($_GET['logout'])) { session_destroy(); header("Location: ketua.php"); exit; }

if (!isset($_SESSION['is_rt'])):
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Login RT</title><script src="https://cdn.tailwindcss.com"></script></head>
<body class="bg-slate-900 flex items-center justify-center h-screen">
    <div class="bg-white p-8 rounded-2xl shadow-2xl w-96 text-center">
        <h2 class="text-2xl font-black mb-6">LOGIN KETUA RT 03</h2>
        <form method="POST" class="space-y-4 text-left">
            <input type="text" name="username" placeholder="Username" class="w-full p-3 border rounded-xl" required>
            <input type="password" name="password" placeholder="Password" class="w-full p-3 border rounded-xl" required>
            <button type="submit" name="login_rt" class="w-full bg-blue-600 text-white py-3 rounded-xl font-black">MASUK</button>
        </form>
    </div>
</body>
</html>
<?php exit; endif;

// 3. Stats
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM penduduk")->fetchColumn(),
    'pria' => $pdo->query("SELECT COUNT(*) FROM penduduk WHERE jenis_kelamin = 'L'")->fetchColumn(),
    'wanita' => $pdo->query("SELECT COUNT(*) FROM penduduk WHERE jenis_kelamin = 'P'")->fetchColumn(),
    'balita' => $pdo->query("SELECT COUNT(*) FROM penduduk WHERE umur <= 5 AND is_meninggal = 0")->fetchColumn(),
    'meninggal' => $pdo->query("SELECT COUNT(*) FROM penduduk WHERE is_meninggal = 1")->fetchColumn(),
    'bantuan' => $pdo->query("SELECT COUNT(*) FROM penduduk WHERE (bantuan_pkh=1 OR bantuan_bpnt=1 OR bantuan_pbi=1) AND is_meninggal=0")->fetchColumn(),
];

// 4. Data Warga (Natural Sort by Rumah)
$search = $_GET['q'] ?? '';
$query = "SELECT * FROM penduduk WHERE nama LIKE ? OR nik LIKE ? OR alamat_blok LIKE ? 
          ORDER BY LENGTH(alamat_blok) ASC, alamat_blok ASC, nama ASC";
$stmt = $pdo->prepare($query);
$stmt->execute(["%$search%", "%$search%", "%$search%"]);
$warga = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><title>Dashboard RT 03</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
</head>
<body class="bg-gray-100 min-h-screen">
    <nav class="bg-slate-800 text-white p-4 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto flex justify-between">
            <h1 class="font-black italic">RT 03 MOJOLANGU</h1>
            <a href="?logout=1" class="text-red-400 font-bold">LOGOUT</a>
        </div>
    </nav>
    <div class="max-w-7xl mx-auto p-6">
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
            <div class="bg-white p-4 rounded-xl shadow border-l-4 border-blue-500"><p class="text-[10px] font-bold text-gray-400">TOTAL WARGA</p><h2 class="text-2xl font-black text-blue-600"><?php echo $stats['total']; ?></h2></div>
            <div class="bg-white p-4 rounded-xl shadow border-l-4 border-pink-500"><p class="text-[10px] font-bold text-gray-400">L / P</p><h2 class="text-xl font-black"><?php echo $stats['pria']; ?> / <?php echo $stats['wanita']; ?></h2></div>
            <div class="bg-white p-4 rounded-xl shadow border-l-4 border-orange-400"><p class="text-[10px] font-bold text-gray-400">BALITA</p><h2 class="text-2xl font-black text-orange-600"><?php echo $stats['balita']; ?></h2></div>
            <div class="bg-white p-4 rounded-xl shadow border-l-4 border-red-500"><p class="text-[10px] font-bold text-gray-400">WAFAT</p><h2 class="text-2xl font-black text-red-600"><?php echo $stats['meninggal']; ?></h2></div>
            <div class="bg-white p-4 rounded-xl shadow border-l-4 border-green-500"><p class="text-[10px] font-bold text-gray-400">PENERIMA BANTUAN</p><h2 class="text-2xl font-black text-green-600"><?php echo $stats['bantuan']; ?></h2></div>
        </div>

        <div class="bg-white rounded-2xl shadow overflow-hidden border">
            <div class="p-4 bg-gray-50 border-b flex flex-col md:flex-row justify-between items-center gap-4">
                <div class="flex items-center gap-4">
                    <h2 class="font-black text-slate-700">MONITORING WARGA</h2>
                    <button onclick="exportToExcel()" class="bg-green-600 text-white px-3 py-1 rounded text-xs font-black">EXPORT EXCEL</button>
                </div>
                <form method="GET" class="flex gap-2">
                    <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cari..." class="p-2 border rounded-xl text-sm outline-none focus:ring-2 focus:ring-blue-400">
                    <button type="submit" class="bg-slate-800 text-white px-4 py-2 rounded-xl text-sm font-black italic uppercase">Filter</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table id="wargaTable" class="w-full text-left">
                    <thead><tr class="bg-gray-100 text-[10px] uppercase font-black text-gray-500 tracking-widest"><th class="p-4">Rumah</th><th class="p-4">Nama</th><th class="p-4">NIK</th><th class="p-4 text-center">Umur</th><th class="p-4">Status</th><th class="p-4 text-center no-export">Aksi</th></tr></thead>
                    <tbody class="text-sm">
                        <?php foreach($warga as $w): ?>
                        <tr class="border-b hover:bg-blue-50 <?php echo $w['is_meninggal'] ? 'bg-red-50' : ''; ?>">
                            <td class="p-4 font-black text-blue-700"><?php echo $w['alamat_blok']; ?></td>
                            <td class="p-4 font-bold <?php echo $w['is_meninggal'] ? 'line-through text-red-400' : ''; ?>"><?php echo $w['nama']; ?> <?php if($w['umur'] <= 5 && $w['umur'] !== null && !$w['is_meninggal']) echo '<span class="text-[8px] bg-orange-100 p-0.5 rounded text-orange-600">BALITA</span>'; ?></td>
                            <td class="p-4 font-mono text-gray-400 text-xs"><?php echo $w['nik']; ?></td>
                            <td class="p-4 text-center"><?php echo $w['umur'] ?: '-'; ?></td>
                            <td class="p-4 text-[9px] font-black uppercase">
                                <?php if($w['is_meninggal']) echo '<span class="text-red-600 mr-1">WAFAT</span>'; ?>
                                <?php if($w['is_art']) echo '<span class="text-cyan-600 mr-1">ART</span>'; ?>
                                <?php if($w['is_keluar_kk']) echo '<span class="text-amber-600 mr-1">PECAH KK</span>'; ?>
                                <?php if($w['bantuan_pkh'] || $w['bantuan_bpnt'] || $w['bantuan_pbi']) echo '<span class="text-green-600">BANTUAN</span>'; ?>
                            </td>
                            <td class="p-4 text-center no-export"><a href="index.php?nik_ref=<?php echo $w['nik']; ?>" class="bg-blue-100 text-blue-700 px-3 py-1 rounded-lg font-black text-[10px]">DETAIL</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script>
    function exportToExcel() {
        const table = document.getElementById("wargaTable");
        const cloneTable = table.cloneNode(true);
        cloneTable.querySelectorAll('.no-export').forEach(el => el.remove());
        const wb = XLSX.utils.table_to_book(cloneTable, { sheet: "Rekap Warga" });
        XLSX.writeFile(wb, `Data_Warga_RT03_${new Date().toISOString().split('T')[0]}.xlsx`);
    }
    </script>
</body>
</html>