<?php
/**
 * DOSEN Panel
 * Semua halaman untuk role Dosen
 */

require_once __DIR__ . "/layout.php";

$action = $_GET['action'] ?? 'home';
$user = current_user();

// Cek role
if (!$user || $user['role'] !== 'dosen') {
    header("Location: index.php"); exit;
}

require_login();

// ============================================================
// DASHBOARD
// ============================================================
if ($action === 'home') {
    $km = $pdo->prepare("SELECT * FROM kelas_mk WHERE id_dosen = ? LIMIT 1");
    $km->execute([$user['id']]); $kelas = $km->fetch();
    $pendingIzin = get_pending_izin_count($pdo, $user['id']);
    $classStats = $kelas ? get_class_stats($pdo, $kelas['id_kelas_mk']) : null;
    
    ob_start(); ?>
    <div class="flex flex-col gap-8">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div class="flex flex-col gap-2">
                <h1 class="text-3xl font-black text-white">Selamat Datang, <?php echo h($user['name']); ?></h1>
                <p class="text-text-secondary">Kelola jadwal kuliah dan pantau absensi mahasiswa hari ini.</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-sm font-medium text-text-secondary bg-surface-dark px-4 py-2 rounded-full border border-border-dark">
                    <span class="inline-block size-2 rounded-full bg-green-500 mr-2"></span>
                    Semester Ganjil <?php echo date('Y'); ?>
                </span>
            </div>
        </div>

        <!-- Stats Grid -->
        <?php if($classStats): ?>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="flex flex-col gap-1 rounded-xl p-6 bg-surface-dark border border-border-dark hover:border-primary/50 transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-text-secondary text-sm font-medium uppercase tracking-wider">Total Pertemuan</p>
                    <div class="p-2 bg-blue-900/30 rounded-lg text-primary">
                        <span class="material-symbols-outlined text-xl">calendar_month</span>
                    </div>
                </div>
                <p class="text-3xl font-bold text-white"><?php echo $classStats['total_pertemuan']; ?> Sesi</p>
                <p class="text-xs text-text-secondary mt-1">Semester ini</p>
            </div>
            <div class="flex flex-col gap-1 rounded-xl p-6 bg-surface-dark border border-border-dark hover:border-primary/50 transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-text-secondary text-sm font-medium uppercase tracking-wider">Total Mahasiswa</p>
                    <div class="p-2 bg-green-900/30 rounded-lg text-green-400">
                        <span class="material-symbols-outlined text-xl">groups</span>
                    </div>
                </div>
                <p class="text-3xl font-bold text-white"><?php echo $classStats['total_mhs']; ?> Orang</p>
                <p class="text-xs text-text-secondary mt-1">Terdaftar</p>
            </div>
            <div class="flex flex-col gap-1 rounded-xl p-6 bg-surface-dark border border-border-dark hover:border-primary/50 transition-colors">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-text-secondary text-sm font-medium uppercase tracking-wider">Rata-rata Kehadiran</p>
                    <div class="p-2 bg-purple-900/30 rounded-lg text-purple-400">
                        <span class="material-symbols-outlined text-xl">trending_up</span>
                    </div>
                </div>
                <p class="text-3xl font-bold text-white"><?php echo (int)$classStats['hadir'] + (int)$classStats['terlambat']; ?> Hadir</p>
                <p class="text-xs text-text-secondary mt-1"><?php echo (int)$classStats['alpha']; ?> Alpha</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <a href="dosen.php?action=open_session" class="flex items-center gap-4 rounded-xl border border-border-dark bg-surface-dark p-5 hover:border-primary/50 transition-all group">
                <div class="bg-primary/20 p-3 rounded-lg text-primary group-hover:bg-primary group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-2xl">add_circle</span>
                </div>
                <div>
                    <h4 class="text-white font-bold">Buka Sesi</h4>
                    <p class="text-text-secondary text-xs">Mulai sesi pertemuan baru</p>
                </div>
            </a>
            <a href="dosen.php?action=list_pertemuan" class="flex items-center gap-4 rounded-xl border border-border-dark bg-surface-dark p-5 hover:border-primary/50 transition-all group">
                <div class="bg-purple-500/20 p-3 rounded-lg text-purple-400 group-hover:bg-purple-500 group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-2xl">calendar_month</span>
                </div>
                <div>
                    <h4 class="text-white font-bold">Daftar Pertemuan</h4>
                    <p class="text-text-secondary text-xs">Lihat semua pertemuan</p>
                </div>
            </a>
            <a href="dosen.php?action=dosen_enroll" class="flex items-center gap-4 rounded-xl border border-border-dark bg-surface-dark p-5 hover:border-primary/50 transition-all group">
                <div class="bg-green-500/20 p-3 rounded-lg text-green-400 group-hover:bg-green-500 group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-2xl">person_add</span>
                </div>
                <div>
                    <h4 class="text-white font-bold">Enroll Mahasiswa</h4>
                    <p class="text-text-secondary text-xs">Tambah mahasiswa ke kelas</p>
                </div>
            </a>
            <a href="dosen.php?action=kelola_izin" class="flex items-center gap-4 rounded-xl border border-border-dark bg-surface-dark p-5 hover:border-primary/50 transition-all group">
                <div class="bg-amber-500/20 p-3 rounded-lg text-amber-400 group-hover:bg-amber-500 group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-2xl">assignment</span>
                </div>
                <div>
                    <h4 class="text-white font-bold">Kelola Izin <?php if($pendingIzin): ?><span class="bg-amber-500 text-white text-xs px-2 py-0.5 rounded-full ml-1"><?php echo $pendingIzin; ?></span><?php endif; ?></h4>
                    <p class="text-text-secondary text-xs">Approve/reject izin</p>
                </div>
            </a>
            <a href="dosen.php?action=rekap_kehadiran" class="flex items-center gap-4 rounded-xl border border-border-dark bg-surface-dark p-5 hover:border-primary/50 transition-all group">
                <div class="bg-blue-500/20 p-3 rounded-lg text-blue-400 group-hover:bg-blue-500 group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-2xl">bar_chart</span>
                </div>
                <div>
                    <h4 class="text-white font-bold">Rekap & Export</h4>
                    <p class="text-text-secondary text-xs">Rekap dan export PDF</p>
                </div>
            </a>
        </div>
    </div>
    <?php layout("Dashboard", ob_get_clean(), false, 'home', 'dosen.php'); exit;
}

// ============================================================
// BUKA SESI PERTEMUAN
// ============================================================
if ($action === 'open_session') {
    $stmt = $pdo->prepare("SELECT * FROM kelas_mk WHERE id_dosen = ? LIMIT 1");
    $stmt->execute([$user['id']]); $km = $stmt->fetch();
    if(!$km){ layout("Buka Sesi","<div class='rounded-xl border border-border-dark bg-surface-dark p-12 text-center'><span class='material-symbols-outlined text-6xl text-text-secondary mb-4'>school</span><p class='text-text-secondary'>Anda belum memiliki kelas-MK terdaftar.</p></div>", false, 'open_session', 'dosen.php'); exit; }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $pertemuan_ke = (int)($_POST['pertemuan_ke'] ?? 1);
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $mulai = $_POST['mulai'] ?? date('Y-m-d H:i:s');
        $selesai = $_POST['selesai'] ?? date('Y-m-d H:i:s', time()+3600);
        $kode = random_code(6);
        $secret = bin2hex(random_bytes(8));
        $interval = (int)($_POST['rot_interval'] ?? 30);
        $toleransi = (int)($_POST['toleransi_menit'] ?? 15);
        $lat = !empty($_POST['lok_lat']) ? (float)$_POST['lok_lat'] : null;
        $lng = !empty($_POST['lok_lng']) ? (float)$_POST['lok_lng'] : null;
        $radius = (int)($_POST['radius_meter'] ?? 100);

        try {
            $ins = $pdo->prepare("INSERT INTO pertemuan(id_kelas_mk, pertemuan_ke, tanggal, kode_sesi, mulai, selesai, status_sesi, rotate_secret, rotate_interval_sec, toleransi_menit, lokasi_lat, lokasi_lng, radius_meter) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $ins->execute([$km['id_kelas_mk'], $pertemuan_ke, $tanggal, $kode, $mulai, $selesai, 'dibuka', $secret, $interval, $toleransi, $lat, $lng, $radius]);
            $newId = $pdo->lastInsertId();
            header("Location: dosen.php?action=show_qr&id=$newId"); exit;
        } catch(Exception $e) {
            $error = "Gagal membuat sesi: " . $e->getMessage();
        }
    }

    $lastPert = $pdo->prepare("SELECT MAX(pertemuan_ke) FROM pertemuan WHERE id_kelas_mk=?");
    $lastPert->execute([$km['id_kelas_mk']]); $nextPert = ((int)$lastPert->fetchColumn()) + 1;

    ob_start(); ?>
    <div class="flex flex-col gap-6 max-w-4xl mx-auto">
        <div class="flex items-center gap-3">
            <a href="dosen.php" class="text-text-secondary hover:text-white transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <h1 class="text-2xl font-bold text-white">Buka Sesi Pertemuan Baru</h1>
        </div>

        <?php if(isset($error)): ?>
        <div class="bg-red-900/30 border border-red-900 text-red-300 px-4 py-3 rounded-lg text-sm flex items-center gap-2">
            <span class="material-symbols-outlined text-sm">error</span>
            <?php echo h($error); ?>
        </div>
        <?php endif; ?>

        <form method="post" class="flex flex-col gap-6">
            <div class="rounded-xl border border-border-dark bg-surface-dark p-6">
                <h3 class="text-white font-bold mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">event</span>
                    Informasi Pertemuan
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-text-secondary mb-2">Pertemuan Ke</label>
                        <input type="number" name="pertemuan_ke" value="<?php echo $nextPert; ?>" min="1" required
                            class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-text-secondary mb-2">Tanggal</label>
                        <input type="date" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required
                            class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary">
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-border-dark bg-surface-dark p-6">
                <h3 class="text-white font-bold mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">schedule</span>
                    Waktu Sesi
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-text-secondary mb-2">Mulai</label>
                        <input type="datetime-local" name="mulai" value="<?php echo date('Y-m-d\TH:i'); ?>" required
                            class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-text-secondary mb-2">Selesai</label>
                        <input type="datetime-local" name="selesai" value="<?php echo date('Y-m-d\TH:i', time()+5400); ?>" required
                            class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary">
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-border-dark bg-surface-dark p-6">
                <h3 class="text-white font-bold mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">qr_code</span>
                    Pengaturan QR & Toleransi
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-text-secondary mb-2">Rotasi QR (detik)</label>
                        <input type="number" name="rot_interval" value="30" min="10" max="300"
                            class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-text-secondary mb-2">Toleransi Terlambat (menit)</label>
                        <input type="number" name="toleransi_menit" value="15" min="0" max="60"
                            class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary">
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-border-dark bg-surface-dark p-6">
                <h3 class="text-white font-bold mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">location_on</span>
                    Validasi Lokasi (Opsional)
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-text-secondary mb-2">Latitude</label>
                        <input type="text" name="lok_lat" id="lok_lat" placeholder="Opsional"
                            class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-text-secondary mb-2">Longitude</label>
                        <input type="text" name="lok_lng" id="lok_lng" placeholder="Opsional"
                            class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-text-secondary mb-2">Radius (meter)</label>
                        <input type="number" name="radius_meter" value="100" min="10"
                            class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary">
                    </div>
                </div>
                <button type="button" onclick="getMyLocation()" class="mt-4 flex items-center gap-2 px-4 py-2 rounded-lg border border-border-dark text-text-secondary hover:text-white hover:border-primary transition-colors">
                    <span class="material-symbols-outlined text-sm">my_location</span>
                    Gunakan Lokasi Saya
                </button>
            </div>

            <button type="submit" class="w-full bg-primary hover:bg-primary-hover text-white font-bold py-4 rounded-xl transition-colors flex items-center justify-center gap-2 shadow-lg shadow-primary/20">
                <span class="material-symbols-outlined">play_arrow</span>
                Buka Sesi Sekarang
            </button>
        </form>
    </div>

    <script>
    function getMyLocation(){
        if(navigator.geolocation){
            navigator.geolocation.getCurrentPosition(function(pos){
                document.getElementById('lok_lat').value = pos.coords.latitude.toFixed(8);
                document.getElementById('lok_lng').value = pos.coords.longitude.toFixed(8);
            }, function(err){ alert('Gagal mendapatkan lokasi: ' + err.message); });
        } else { alert('Geolocation tidak didukung browser ini.'); }
    }
    </script>
    <?php layout("Buka Sesi", ob_get_clean(), false, 'open_session', 'dosen.php'); exit;
}

// ============================================================
// DAFTAR PERTEMUAN
// ============================================================
if ($action === 'list_pertemuan') {
    $stmt = $pdo->prepare("SELECT * FROM kelas_mk WHERE id_dosen = ? LIMIT 1");
    $stmt->execute([$user['id']]); $km = $stmt->fetch();
    if(!$km){ layout("Daftar Pertemuan","<div class='rounded-xl border border-border-dark bg-surface-dark p-12 text-center'><span class='material-symbols-outlined text-6xl text-text-secondary mb-4'>event_busy</span><p class='text-text-secondary'>Anda belum memiliki kelas-MK.</p></div>", false, 'list_pertemuan', 'dosen.php'); exit; }

    $stmt = $pdo->prepare("SELECT * FROM pertemuan WHERE id_kelas_mk = ? ORDER BY pertemuan_ke DESC");
    $stmt->execute([$km['id_kelas_mk']]); $rows = $stmt->fetchAll();

    ob_start(); ?>
    <div class="flex flex-col gap-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="dosen.php" class="text-text-secondary hover:text-white transition-colors">
                    <span class="material-symbols-outlined">arrow_back</span>
                </a>
                <h1 class="text-2xl font-bold text-white">Daftar Pertemuan</h1>
            </div>
            <a class="flex items-center gap-2 px-4 py-2 bg-primary hover:bg-primary-hover text-white rounded-lg font-bold transition-colors" href="dosen.php?action=open_session">
                <span class="material-symbols-outlined text-sm">add</span>
                Buka Sesi Baru
            </a>
        </div>
        
        <?php if(empty($rows)): ?>
        <div class="rounded-xl border border-border-dark bg-surface-dark p-12 text-center">
            <span class="material-symbols-outlined text-6xl text-text-secondary mb-4">event_busy</span>
            <p class="text-text-secondary">Belum ada pertemuan.</p>
        </div>
        <?php else: ?>
        <div class="rounded-xl border border-border-dark bg-surface-dark overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-background-dark/50 text-white uppercase font-medium text-xs">
                        <tr>
                            <th class="px-6 py-4">Ke</th>
                            <th class="px-6 py-4">Tanggal</th>
                            <th class="px-6 py-4">Kode</th>
                            <th class="px-6 py-4">Waktu</th>
                            <th class="px-6 py-4">Toleransi</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-dark">
                        <?php foreach($rows as $r): 
                            $statusClass = $r['status_sesi'] === 'dibuka' ? 'bg-green-900/50 text-green-300 border-green-900' : 'bg-red-900/50 text-red-300 border-red-900';
                        ?>
                        <tr class="hover:bg-background-dark/30 transition-colors">
                            <td class="px-6 py-4 font-bold text-white"><?php echo h($r['pertemuan_ke']); ?></td>
                            <td class="px-6 py-4 text-text-secondary"><?php echo format_date_id($r['tanggal']); ?></td>
                            <td class="px-6 py-4">
                                <code class="bg-primary/20 text-primary px-2 py-1 rounded text-xs font-mono"><?php echo h($r['kode_sesi']); ?></code>
                            </td>
                            <td class="px-6 py-4 text-text-secondary"><?php echo date('H:i', strtotime($r['mulai'])); ?> - <?php echo date('H:i', strtotime($r['selesai'])); ?></td>
                            <td class="px-6 py-4 text-text-secondary"><?php echo h($r['toleransi_menit']); ?> mnt</td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $statusClass; ?> border">
                                    <?php echo ucfirst($r['status_sesi']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <a class="p-2 rounded-lg hover:bg-surface-dark text-text-secondary hover:text-white transition-colors" href="dosen.php?action=lihat_absen&id=<?php echo $r['id_pertemuan']; ?>" title="Lihat Kehadiran">
                                        <span class="material-symbols-outlined text-sm">list_alt</span>
                                    </a>
                                    <?php if($r['status_sesi']==='dibuka'): ?>
                                    <a class="p-2 rounded-lg hover:bg-primary/20 text-primary transition-colors" href="dosen.php?action=show_qr&id=<?php echo $r['id_pertemuan']; ?>" title="Tampilkan QR">
                                        <span class="material-symbols-outlined text-sm">qr_code</span>
                                    </a>
                                    <a class="p-2 rounded-lg hover:bg-red-900/20 text-red-400 transition-colors" href="dosen.php?action=tutup_sesi&id=<?php echo $r['id_pertemuan']; ?>" title="Tutup Sesi">
                                        <span class="material-symbols-outlined text-sm">lock</span>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php layout("Daftar Pertemuan", ob_get_clean(), false, 'list_pertemuan', 'dosen.php'); exit;
}

// ============================================================
// SHOW QR
// ============================================================
if ($action === 'show_qr') {
    $id = (int)($_GET['id'] ?? 0);
    $p = $pdo->prepare("SELECT * FROM pertemuan WHERE id_pertemuan=?");
    $p->execute([$id]); $per = $p->fetch();
    if(!$per){ layout("QR","<div class='card'>Pertemuan tidak ditemukan.</div>", false, 'show_qr', 'dosen.php'); exit; }

    $bucket = time_bucket($per['rotate_interval_sec']);
    $tok = hmac_token($per['rotate_secret'] ?? '', $per['kode_sesi'], $bucket);
    $qrLink = 'mahasiswa.php?action=absen_qr&kode='.urlencode($per['kode_sesi']).'&t='.$bucket.'&tok='.$tok;
    $absUrl = build_abs_url($qrLink);
    $interval = (int)max(5, $per['rotate_interval_sec']);

    ob_start(); ?>
    <div class="flex flex-col gap-6 max-w-2xl mx-auto">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="dosen.php?action=list_pertemuan" class="text-text-secondary hover:text-white transition-colors">
                    <span class="material-symbols-outlined">arrow_back</span>
                </a>
                <h1 class="text-2xl font-bold text-white">QR Absen</h1>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-900/50 text-green-300 border border-green-900">
                <span class="inline-block size-2 rounded-full bg-green-400 mr-2 animate-pulse"></span>
                Sesi Aktif
            </span>
        </div>

        <div class="rounded-xl border border-border-dark bg-surface-dark p-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="bg-primary/20 p-3 rounded-lg">
                        <span class="material-symbols-outlined text-primary text-2xl">event</span>
                    </div>
                    <div>
                        <p class="text-text-secondary text-sm">Pertemuan ke-<?php echo h($per['pertemuan_ke']); ?></p>
                        <p class="text-white font-bold">Kode: <code class="bg-primary/20 text-primary px-2 py-1 rounded text-sm font-mono"><?php echo h($per['kode_sesi']); ?></code></p>
                    </div>
                </div>
                <div class="text-right">
                    <p class="text-text-secondary text-sm">Rotasi QR</p>
                    <p class="text-white font-bold"><?php echo $interval; ?> detik</p>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-border-dark bg-surface-dark p-8 text-center">
            <div class="relative inline-block">
                <div id="countdown" class="absolute -top-3 -right-3 bg-primary text-white text-sm font-bold px-3 py-1 rounded-full shadow-lg shadow-primary/30 z-10">--s</div>
                <div id="qrbig" class="w-80 h-80 mx-auto bg-white rounded-xl p-4 shadow-2xl"></div>
            </div>
            <p class="text-text-secondary text-xs mt-4 break-all" id="qrurl"><?php echo h($absUrl); ?></p>
        </div>

        <div class="flex gap-4">
            <a href="dosen.php?action=list_pertemuan" class="flex-1 flex items-center justify-center gap-2 px-4 py-3 rounded-xl border border-border-dark bg-surface-dark text-white font-bold hover:bg-background-dark transition-colors">
                <span class="material-symbols-outlined text-sm">arrow_back</span>
                Kembali
            </a>
            <a href="dosen.php?action=tutup_sesi&id=<?php echo $per['id_pertemuan']; ?>" class="flex-1 flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold transition-colors">
                <span class="material-symbols-outlined text-sm">lock</span>
                Tutup Sesi
            </a>
        </div>
    </div>

    <script>
    const interval = <?php echo $interval; ?>;
    let remain = interval;

    function renderQR(url){
        const el = document.getElementById('qrbig');
        el.innerHTML = '';
        if(window.QRCode){
            new QRCode(el, { text: url, width: 280, height: 280, correctLevel: QRCode.CorrectLevel.M });
        } else {
            const img = document.createElement('img');
            img.src = 'https://chart.googleapis.com/chart?cht=qr&chs=280x280&chl='+encodeURIComponent(url);
            el.appendChild(img);
        }
        document.getElementById('qrurl').textContent = url;
    }

    async function refreshQR(){
        try{
            const r = await fetch('dosen.php?action=qr_payload&id=<?php echo $per['id_pertemuan']; ?>', {cache:'no-store'});
            const d = await r.json();
            if(d && d.absUrl){ renderQR(d.absUrl); remain = interval; }
        }catch(e){}
    }

    function tick(){
        remain = (remain<=1) ? interval : (remain-1);
        document.getElementById('countdown').textContent = remain + 's';
    }

    renderQR(<?php echo json_encode($absUrl); ?>);
    setInterval(refreshQR, interval*1000);
    setInterval(tick, 1000);
    </script>
    <?php layout("QR Absen", ob_get_clean(), false, 'show_qr', 'dosen.php'); exit;
}

// ============================================================
// QR PAYLOAD JSON
// ============================================================
if ($action === 'qr_payload') {
    header('Content-Type: application/json');
    $id = (int)($_GET['id'] ?? 0);
    $p = $pdo->prepare("SELECT * FROM pertemuan WHERE id_pertemuan=?");
    $p->execute([$id]); $per = $p->fetch();
    if(!$per){ echo json_encode(['error'=>'not_found']); exit; }

    $bucket = time_bucket($per['rotate_interval_sec']);
    $tok = hmac_token($per['rotate_secret'] ?? '', $per['kode_sesi'], $bucket);
    $qrLink = 'mahasiswa.php?action=absen_qr&kode='.urlencode($per['kode_sesi']).'&t='.$bucket.'&tok='.$tok;
    echo json_encode(['absUrl'=>build_abs_url($qrLink)]); exit;
}

// ============================================================
// TUTUP SESI
// ============================================================
if ($action === 'tutup_sesi') {
    $id = (int)($_GET['id'] ?? 0);
    $pdo->prepare("UPDATE pertemuan SET status_sesi='ditutup' WHERE id_pertemuan=?")->execute([$id]);
    
    $per = $pdo->prepare("SELECT * FROM pertemuan WHERE id_pertemuan=?")->fetch();
    if($per){
        $enrolled = $pdo->prepare("SELECT id_mhs FROM kelas_mk_mahasiswa WHERE id_kelas_mk=?");
        $enrolled->execute([$per['id_kelas_mk']]);
        while($m = $enrolled->fetch()){
            try {
                $pdo->prepare("INSERT IGNORE INTO absensi(id_pertemuan,id_mhs,waktu_absen,status,catatan) VALUES(?,?,NOW(),'Alpha','Auto-Alpha: tidak hadir')")->execute([$id, $m['id_mhs']]);
            } catch(Exception $e){}
        }
    }
    
    header("Location: dosen.php?action=list_pertemuan"); exit;
}

// ============================================================
// LIHAT ABSEN
// ============================================================
if ($action === 'lihat_absen') {
    $id = (int)($_GET['id'] ?? 0);
    $p = $pdo->prepare("SELECT * FROM pertemuan WHERE id_pertemuan=?"); $p->execute([$id]); $per = $p->fetch();
    if(!$per){ layout("Daftar Hadir","<div class='card'>Pertemuan tidak ditemukan.</div>", false, 'lihat_absen', 'dosen.php'); exit; }
    
    if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['update_status'])){
        foreach($_POST['status'] as $id_absen=>$status){
            $catatan = $_POST['catatan'][$id_absen] ?? null;
            $pdo->prepare("UPDATE absensi SET status=?, catatan=? WHERE id_absen=?")->execute([$status,$catatan,$id_absen]);
        }
        $success = "Data berhasil diperbarui!";
    }
    
    $stmt = $pdo->prepare("SELECT a.*, u.name, u.nim FROM absensi a JOIN users u ON u.id=a.id_mhs WHERE a.id_pertemuan=? ORDER BY u.name");
    $stmt->execute([$id]); $rows = $stmt->fetchAll();
    
    ob_start(); ?>
    <div class="flex flex-col gap-6">
        <div class="flex items-center gap-3">
            <a href="dosen.php?action=list_pertemuan" class="text-text-secondary hover:text-white transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-white">Daftar Hadir - Pertemuan <?php echo h($per['pertemuan_ke']); ?></h1>
                <p class="text-text-secondary text-sm"><?php echo format_date_id($per['tanggal']); ?></p>
            </div>
        </div>
        
        <?php if(isset($success)): ?>
        <div class="bg-green-900/30 border border-green-900 text-green-300 px-4 py-3 rounded-lg text-sm flex items-center gap-2">
            <span class="material-symbols-outlined text-sm">check_circle</span>
            <?php echo $success; ?>
        </div>
        <?php endif; ?>
        
        <?php if(empty($rows)): ?>
        <div class="rounded-xl border border-border-dark bg-surface-dark p-12 text-center">
            <span class="material-symbols-outlined text-6xl text-text-secondary mb-4">how_to_reg</span>
            <p class="text-text-secondary">Belum ada data absensi.</p>
        </div>
        <?php else: ?>
        <form method="post" class="flex flex-col gap-4">
            <div class="rounded-xl border border-border-dark bg-surface-dark overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-background-dark/50 text-white uppercase font-medium text-xs">
                            <tr>
                                <th class="px-6 py-4">NIM</th>
                                <th class="px-6 py-4">Nama</th>
                                <th class="px-6 py-4">Waktu</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-dark">
                            <?php foreach($rows as $r): ?>
                            <tr class="hover:bg-background-dark/30 transition-colors">
                                <td class="px-6 py-4 font-mono text-text-secondary"><?php echo h($r['nim']); ?></td>
                                <td class="px-6 py-4 text-white font-medium"><?php echo h($r['name']); ?></td>
                                <td class="px-6 py-4 text-text-secondary"><?php echo $r['waktu_absen'] ? date('H:i:s', strtotime($r['waktu_absen'])) : '-'; ?></td>
                                <td class="px-6 py-4">
                                    <select name="status[<?php echo $r['id_absen']; ?>]" class="bg-background-dark border border-border-dark rounded-lg px-3 py-2 text-white text-sm">
                                        <?php foreach(['Hadir','Terlambat','Izin','Sakit','Alpha'] as $s): ?>
                                        <option value="<?php echo $s; ?>" <?php echo $s===$r['status']?'selected':''; ?>><?php echo $s; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="px-6 py-4">
                                    <input name="catatan[<?php echo $r['id_absen']; ?>]" value="<?php echo h($r['catatan']); ?>" class="bg-background-dark border border-border-dark rounded-lg px-3 py-2 text-white text-sm w-full">
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <button class="w-full md:w-auto self-end bg-primary hover:bg-primary-hover text-white font-bold py-3 px-6 rounded-xl" name="update_status" value="1">
                <span class="material-symbols-outlined text-sm">save</span> Simpan
            </button>
        </form>
        <?php endif; ?>
    </div>
    <?php layout("Daftar Hadir", ob_get_clean(), false, 'lihat_absen', 'dosen.php'); exit;
}

// ============================================================
// KELOLA IZIN
// ============================================================
if ($action === 'kelola_izin') {
    $km = $pdo->prepare("SELECT * FROM kelas_mk WHERE id_dosen=? LIMIT 1");
    $km->execute([$user['id']]); $kelas = $km->fetch();
    
    if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action_izin'])){
        $id_izin = (int)$_POST['id_izin'];
        $action_type = $_POST['action_izin'];
        $catatan = $_POST['catatan_dosen'] ?? '';
        
        if($action_type === 'approve'){
            $pdo->prepare("UPDATE izin_requests SET status='approved', catatan_dosen=? WHERE id_izin=?")->execute([$catatan, $id_izin]);
        } else {
            $pdo->prepare("UPDATE izin_requests SET status='rejected', catatan_dosen=? WHERE id_izin=?")->execute([$catatan, $id_izin]);
        }
        $success = "Pengajuan izin berhasil diproses!";
    }
    
    $requests = $pdo->prepare("SELECT ir.*, u.name, u.nim FROM izin_requests ir JOIN users u ON u.id=ir.id_mhs WHERE ir.id_kelas_mk=? ORDER BY ir.status='pending' DESC, ir.created_at DESC");
    $requests->execute([$kelas['id_kelas_mk'] ?? 0]); $rows = $requests->fetchAll();
    
    ob_start(); ?>
    <div class="flex flex-col gap-6">
        <div class="flex items-center gap-3">
            <a href="dosen.php" class="text-text-secondary hover:text-white transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <h1 class="text-2xl font-bold text-white">Kelola Pengajuan Izin</h1>
        </div>
        
        <?php if(isset($success)): ?>
        <div class="bg-green-900/30 border border-green-900 text-green-300 px-4 py-3 rounded-lg text-sm flex items-center gap-2">
            <span class="material-symbols-outlined text-sm">check_circle</span>
            <?php echo $success; ?>
        </div>
        <?php endif; ?>
        
        <?php if(empty($rows)): ?>
        <div class="rounded-xl border border-border-dark bg-surface-dark p-12 text-center">
            <span class="material-symbols-outlined text-6xl text-text-secondary mb-4">assignment</span>
            <p class="text-text-secondary">Belum ada pengajuan izin.</p>
        </div>
        <?php else: ?>
        <div class="rounded-xl border border-border-dark bg-surface-dark overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-background-dark/50 text-white uppercase font-medium text-xs">
                        <tr>
                            <th class="px-6 py-4">Mahasiswa</th>
                            <th class="px-6 py-4">Jenis</th>
                            <th class="px-6 py-4">Tanggal</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-dark">
                        <?php foreach($rows as $r): 
                            $statusClass = $r['status'] === 'pending' ? 'bg-yellow-900/50 text-yellow-300' : 
                                ($r['status'] === 'approved' ? 'bg-green-900/50 text-green-300' : 'bg-red-900/50 text-red-300');
                        ?>
                        <tr class="hover:bg-background-dark/30 transition-colors">
                            <td class="px-6 py-4">
                                <p class="text-white font-medium"><?php echo h($r['name']); ?></p>
                                <p class="text-text-secondary text-xs"><?php echo h($r['nim']); ?></p>
                            </td>
                            <td class="px-6 py-4 text-text-secondary"><?php echo h($r['jenis']); ?></td>
                            <td class="px-6 py-4 text-text-secondary"><?php echo format_date_id($r['tanggal_mulai']); ?></td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $statusClass; ?> border">
                                    <?php echo ucfirst($r['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <?php if($r['status']==='pending'): ?>
                                <form method="post" class="flex items-center gap-2 justify-end">
                                    <input type="hidden" name="id_izin" value="<?php echo $r['id_izin']; ?>">
                                    <button name="action_izin" value="approve" class="p-2 rounded-lg bg-green-600 hover:bg-green-700 text-white">
                                        <span class="material-symbols-outlined text-sm">check</span>
                                    </button>
                                    <button name="action_izin" value="reject" class="p-2 rounded-lg bg-red-600 hover:bg-red-700 text-white">
                                        <span class="material-symbols-outlined text-sm">close</span>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php layout("Kelola Izin", ob_get_clean(), false, 'kelola_izin', 'dosen.php'); exit;
}

// ============================================================
// REKAP KEHADIRAN
// ============================================================
if ($action === 'rekap_kehadiran') {
    $km = $pdo->prepare("SELECT km.*, k.nama_kelas, m.kode_mk, m.nama_mk FROM kelas_mk km JOIN kelas k ON k.id_kelas=km.id_kelas JOIN mata_kuliah m ON m.id_mk=km.id_mk WHERE km.id_dosen=? LIMIT 1");
    $km->execute([$user['id']]); $kelas = $km->fetch();
    if(!$kelas){ layout("Rekap","<div class='card'>Tidak ada kelas.</div>", false, 'rekap_kehadiran', 'dosen.php'); exit; }
    
    $students = $pdo->prepare("SELECT u.id, u.nim, u.name FROM kelas_mk_mahasiswa kmm JOIN users u ON u.id=kmm.id_mhs WHERE kmm.id_kelas_mk=? ORDER BY u.name");
    $students->execute([$kelas['id_kelas_mk']]); $studs = $students->fetchAll();
    
    $pertemuan = $pdo->prepare("SELECT COUNT(*) FROM pertemuan WHERE id_kelas_mk=?");
    $pertemuan->execute([$kelas['id_kelas_mk']]); $totalPert = (int)$pertemuan->fetchColumn();
    
    ob_start(); ?>
    <div class="flex flex-col gap-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="dosen.php" class="text-text-secondary hover:text-white transition-colors">
                    <span class="material-symbols-outlined">arrow_back</span>
                </a>
                <div>
                    <h1 class="text-2xl font-bold text-white">Rekap Kehadiran</h1>
                    <p class="text-text-secondary text-sm"><?php echo h($kelas['nama_kelas'].' - '.$kelas['nama_mk']); ?> • <?php echo $totalPert; ?> Pertemuan</p>
                </div>
            </div>
            <button onclick="exportPDF()" class="flex items-center gap-2 px-4 py-2 bg-primary hover:bg-primary-hover text-white rounded-lg font-bold transition-colors">
                <span class="material-symbols-outlined text-sm">picture_as_pdf</span>
                Export PDF
            </button>
        </div>
        
        <?php if(empty($studs)): ?>
        <div class="rounded-xl border border-border-dark bg-surface-dark p-12 text-center">
            <span class="material-symbols-outlined text-6xl text-text-secondary mb-4">person_off</span>
            <p class="text-text-secondary">Belum ada mahasiswa.</p>
        </div>
        <?php else: ?>
        <div class="rounded-xl border border-border-dark bg-surface-dark overflow-hidden">
            <div class="overflow-x-auto">
                <table id="rekap-table" class="w-full text-left text-sm">
                    <thead class="bg-background-dark/50 text-white uppercase font-medium text-xs">
                        <tr>
                            <th class="px-6 py-4">NIM</th>
                            <th class="px-6 py-4">Nama</th>
                            <th class="px-6 py-4 text-center">Hadir</th>
                            <th class="px-6 py-4 text-center">Alpha</th>
                            <th class="px-6 py-4 text-center">%</th>
                            <th class="px-6 py-4">Progress</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-dark">
                        <?php foreach($studs as $s): 
                            $stats = get_student_stats($pdo, $s['id'], $kelas['id_kelas_mk']);
                            $pct = $stats['persentase'];
                            $barColor = $pct >= 80 ? 'bg-green-500' : ($pct >= 60 ? 'bg-amber-500' : 'bg-red-500');
                        ?>
                        <tr class="hover:bg-background-dark/30 transition-colors">
                            <td class="px-6 py-4 font-mono text-text-secondary"><?php echo h($s['nim']); ?></td>
                            <td class="px-6 py-4 text-white font-medium"><?php echo h($s['name']); ?></td>
                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex items-center justify-center size-8 rounded-full bg-green-900/50 text-green-300 text-xs font-bold"><?php echo $stats['hadir']; ?></span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex items-center justify-center size-8 rounded-full bg-red-900/50 text-red-300 text-xs font-bold"><?php echo $stats['alpha']; ?></span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="text-white font-bold"><?php echo $pct; ?>%</span>
                            </td>
                            <td class="px-6 py-4 min-w-[120px]">
                                <div class="w-full bg-background-dark rounded-full h-2">
                                    <div class="<?php echo $barColor; ?> h-2 rounded-full" style="width:<?php echo $pct; ?>%"></div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
    function exportPDF(){
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();
        doc.setFontSize(16);
        doc.text('Rekap Kehadiran', 14, 20);
        doc.autoTable({ html: '#rekap-table', startY: 30, headStyles: { fillColor: [19, 91, 236] } });
        doc.save('rekap-kehadiran.pdf');
    }
    </script>
    <?php layout("Rekap Kehadiran", ob_get_clean(), false, 'rekap_kehadiran', 'dosen.php'); exit;
}

// ============================================================
// ENROLL MAHASISWA
// ============================================================
if ($action === 'dosen_enroll') {
    $km = $pdo->prepare("SELECT * FROM kelas_mk WHERE id_dosen=? LIMIT 1");
    $km->execute([$user['id']]); $kelas = $km->fetch();
    if(!$kelas){ layout("Enroll","<div class='card'>Anda belum memiliki kelas-MK.</div>", false, 'dosen_enroll', 'dosen.php'); exit; }

    if($_SERVER['REQUEST_METHOD']==='POST'){
        $id_mhs=(int)($_POST['id_mhs']??0);
        if($id_mhs){
            try{ 
                $pdo->prepare("INSERT INTO kelas_mk_mahasiswa(id_kelas_mk,id_mhs) VALUES(?,?)")->execute([$kelas['id_kelas_mk'],$id_mhs]); 
                $success="Mahasiswa berhasil di-enroll!"; 
            } catch(Exception $e){ $err="Mahasiswa sudah terdaftar."; }
        }
    }

    $mhs = $pdo->query("SELECT id,nim,name FROM users WHERE role='mahasiswa' ORDER BY name")->fetchAll();
    $enrolled = $pdo->prepare("SELECT u.id,u.nim,u.name FROM kelas_mk_mahasiswa kmm JOIN users u ON u.id=kmm.id_mhs WHERE kmm.id_kelas_mk=? ORDER BY u.name");
    $enrolled->execute([$kelas['id_kelas_mk']]); $en = $enrolled->fetchAll();

    ob_start(); ?>
    <div class="flex flex-col gap-6 max-w-2xl mx-auto">
        <div class="flex items-center gap-3">
            <a href="dosen.php" class="text-text-secondary hover:text-white transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <h1 class="text-2xl font-bold text-white">Enroll Mahasiswa</h1>
        </div>
        
        <?php if(isset($success)): ?>
        <div class="bg-green-900/30 border border-green-900 text-green-300 px-4 py-3 rounded-lg text-sm"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if(isset($err)): ?>
        <div class="bg-red-900/30 border border-red-900 text-red-300 px-4 py-3 rounded-lg text-sm"><?php echo $err; ?></div>
        <?php endif; ?>
        
        <form method="post" class="flex gap-4">
            <select name="id_mhs" class="flex-1 bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white">
                <?php foreach($mhs as $m): ?>
                <option value="<?php echo $m['id']; ?>"><?php echo h(($m['nim']?:'-')." - ".$m['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <button class="bg-primary hover:bg-primary-hover text-white px-6 py-3 rounded-lg font-bold">Tambah</button>
        </form>
        
        <div class="rounded-xl border border-border-dark bg-surface-dark p-6">
            <h3 class="text-white font-bold mb-4">Mahasiswa Terdaftar (<?php echo count($en); ?>)</h3>
            <?php if(empty($en)): ?>
            <p class="text-text-secondary">Belum ada mahasiswa.</p>
            <?php else: ?>
            <div class="space-y-2">
                <?php foreach($en as $e): ?>
                <div class="flex items-center gap-3 p-3 bg-background-dark rounded-lg">
                    <div class="size-8 rounded-full bg-primary/20 flex items-center justify-center">
                        <span class="material-symbols-outlined text-primary text-sm">person</span>
                    </div>
                    <div>
                        <p class="text-white font-medium"><?php echo h($e['name']); ?></p>
                        <p class="text-text-secondary text-xs"><?php echo h($e['nim']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php layout("Enroll Mahasiswa", ob_get_clean(), false, 'dosen_enroll', 'dosen.php'); exit;
}

// 404
ob_start(); ?>
<div class="rounded-xl border border-border-dark bg-surface-dark p-12 text-center">
    <span class="material-symbols-outlined text-6xl text-text-secondary mb-4">error</span>
    <h2 class="text-xl font-bold text-white mb-2">Halaman Tidak Ditemukan</h2>
    <p class="text-text-secondary mb-4">Action "<?php echo h($action); ?>" tidak dikenali.</p>
    <a href="dosen.php" class="inline-block bg-primary hover:bg-primary-hover text-white px-6 py-3 rounded-lg font-bold">Kembali ke Dashboard</a>
</div>
<?php layout("404 - Not Found", ob_get_clean(), false, '', 'dosen.php');
