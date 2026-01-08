<?php
/**
 * MAHASISWA Panel
 * Semua halaman untuk role Mahasiswa
 */

require_once __DIR__ . "/layout.php";

$action = $_GET['action'] ?? 'home';
$user = current_user();

// Cek role
if (!$user || $user['role'] !== 'mahasiswa') {
    header("Location: index.php"); exit;
}

require_login();

// ============================================================
// DASHBOARD
// ============================================================
if ($action === 'home') {
    $stats = get_student_stats($pdo, $user['id']);
    $pending_izin = $pdo->prepare("SELECT COUNT(*) c FROM izin_requests WHERE id_mhs=? AND status='pending'");
    $pending_izin->execute([$user['id']]); $pendingCount = (int)$pending_izin->fetch()['c'];
    
    ob_start(); ?>
    <div class="flex flex-col gap-8">
        <div class="flex flex-col gap-2">
            <h1 class="text-3xl font-black text-white">Halo, <?php echo h($user['name']); ?> 👋</h1>
            <p class="text-text-secondary">Selamat datang di Sistem Kehadiran. Silakan pilih menu di bawah.</p>
        </div>
        
        <!-- Stats Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="flex flex-col gap-1 p-5 rounded-xl bg-surface-dark border border-border-dark">
                <div class="flex items-center justify-between">
                    <p class="text-text-secondary text-sm font-medium">Kehadiran</p>
                    <span class="material-symbols-outlined text-emerald-500 bg-emerald-500/10 p-1.5 rounded-lg">check_circle</span>
                </div>
                <div class="flex items-end gap-2 mt-2">
                    <p class="text-3xl font-bold text-white"><?php echo $stats['persentase']; ?>%</p>
                </div>
                <div class="w-full bg-slate-700 h-1.5 rounded-full mt-3 overflow-hidden">
                    <div class="bg-emerald-500 h-full rounded-full" style="width: <?php echo $stats['persentase']; ?>%"></div>
                </div>
            </div>
            <div class="flex flex-col gap-1 p-5 rounded-xl bg-surface-dark border border-border-dark">
                <div class="flex items-center justify-between">
                    <p class="text-text-secondary text-sm font-medium">Hadir</p>
                    <span class="material-symbols-outlined text-green-500 bg-green-500/10 p-1.5 rounded-lg">done_all</span>
                </div>
                <p class="text-3xl font-bold text-white mt-2"><?php echo $stats['hadir']; ?> Sesi</p>
            </div>
            <div class="flex flex-col gap-1 p-5 rounded-xl bg-surface-dark border border-border-dark">
                <div class="flex items-center justify-between">
                    <p class="text-text-secondary text-sm font-medium">Terlambat</p>
                    <span class="material-symbols-outlined text-amber-500 bg-amber-500/10 p-1.5 rounded-lg">schedule</span>
                </div>
                <p class="text-3xl font-bold text-white mt-2"><?php echo $stats['terlambat']; ?> Sesi</p>
            </div>
            <div class="flex flex-col gap-1 p-5 rounded-xl bg-surface-dark border border-border-dark">
                <div class="flex items-center justify-between">
                    <p class="text-text-secondary text-sm font-medium">Alpha</p>
                    <span class="material-symbols-outlined text-red-500 bg-red-500/10 p-1.5 rounded-lg">cancel</span>
                </div>
                <p class="text-3xl font-bold text-white mt-2"><?php echo $stats['alpha']; ?> Sesi</p>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <a href="mahasiswa.php?action=scan_qr" class="flex items-center gap-4 rounded-xl border border-border-dark bg-surface-dark p-5 hover:border-primary/50 transition-all group">
                <div class="bg-primary/20 p-3 rounded-lg text-primary group-hover:bg-primary group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-2xl">qr_code_scanner</span>
                </div>
                <div>
                    <h4 class="text-white font-bold">Scan QR</h4>
                    <p class="text-text-secondary text-xs">Absen dengan scan QR</p>
                </div>
            </a>
            <a href="mahasiswa.php?action=absen_via_link" class="flex items-center gap-4 rounded-xl border border-border-dark bg-surface-dark p-5 hover:border-primary/50 transition-all group">
                <div class="bg-purple-500/20 p-3 rounded-lg text-purple-400 group-hover:bg-purple-500 group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-2xl">link</span>
                </div>
                <div>
                    <h4 class="text-white font-bold">Absen via Link</h4>
                    <p class="text-text-secondary text-xs">Input kode absen manual</p>
                </div>
            </a>
            <a href="mahasiswa.php?action=riwayat_saya" class="flex items-center gap-4 rounded-xl border border-border-dark bg-surface-dark p-5 hover:border-primary/50 transition-all group">
                <div class="bg-blue-500/20 p-3 rounded-lg text-blue-400 group-hover:bg-blue-500 group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-2xl">history</span>
                </div>
                <div>
                    <h4 class="text-white font-bold">Riwayat</h4>
                    <p class="text-text-secondary text-xs">Lihat riwayat kehadiran</p>
                </div>
            </a>
            <a href="mahasiswa.php?action=ajukan_izin" class="flex items-center gap-4 rounded-xl border border-border-dark bg-surface-dark p-5 hover:border-primary/50 transition-all group">
                <div class="bg-amber-500/20 p-3 rounded-lg text-amber-400 group-hover:bg-amber-500 group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-2xl">edit_note</span>
                </div>
                <div>
                    <h4 class="text-white font-bold">Ajukan Izin</h4>
                    <p class="text-text-secondary text-xs">Pengajuan izin/sakit</p>
                </div>
            </a>
            <a href="mahasiswa.php?action=status_izin" class="flex items-center gap-4 rounded-xl border border-border-dark bg-surface-dark p-5 hover:border-primary/50 transition-all group">
                <div class="bg-green-500/20 p-3 rounded-lg text-green-400 group-hover:bg-green-500 group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-2xl">assignment</span>
                </div>
                <div>
                    <h4 class="text-white font-bold">Status Izin <?php if($pendingCount): ?><span class="bg-amber-500 text-white text-xs px-2 py-0.5 rounded-full ml-1"><?php echo $pendingCount; ?></span><?php endif; ?></h4>
                    <p class="text-text-secondary text-xs">Cek status pengajuan</p>
                </div>
            </a>
        </div>
    </div>
    <?php layout("Dashboard", ob_get_clean(), false, 'home', 'mahasiswa.php'); exit;
}

// ============================================================
// SCAN QR - PREMIUM UI
// ============================================================
if ($action === 'scan_qr') {
    // Get enrolled class info
    $classInfo = $pdo->prepare("
        SELECT km.*, k.nama_kelas, m.nama_mk, m.kode_mk, u.name as dosen_name
        FROM kelas_mk_mahasiswa kmm 
        JOIN kelas_mk km ON km.id_kelas_mk=kmm.id_kelas_mk
        JOIN kelas k ON k.id_kelas=km.id_kelas
        JOIN mata_kuliah m ON m.id_mk=km.id_mk
        JOIN users u ON u.id=km.id_dosen
        WHERE kmm.id_mhs=? LIMIT 1
    ");
    $classInfo->execute([$user['id']]); 
    $kelas = $classInfo->fetch();
    
    // Get active session
    $activeSession = null;
    $remainingTime = 0;
    if ($kelas) {
        $session = $pdo->prepare("SELECT * FROM pertemuan WHERE id_kelas_mk=? AND status_sesi='dibuka' ORDER BY mulai DESC LIMIT 1");
        $session->execute([$kelas['id_kelas_mk']]);
        $activeSession = $session->fetch();
        if ($activeSession) {
            $selesai = new DateTime($activeSession['selesai']);
            $now = new DateTime();
            $remainingTime = max(0, $selesai->getTimestamp() - $now->getTimestamp());
        }
    }
    
    // Get recent attendance
    $recentHistory = $pdo->prepare("
        SELECT a.status, p.tanggal, m.nama_mk, p.mulai
        FROM absensi a 
        JOIN pertemuan p ON p.id_pertemuan=a.id_pertemuan 
        JOIN kelas_mk km ON km.id_kelas_mk=p.id_kelas_mk 
        JOIN mata_kuliah m ON m.id_mk=km.id_mk 
        WHERE a.id_mhs=? ORDER BY p.tanggal DESC, p.mulai DESC LIMIT 3
    ");
    $recentHistory->execute([$user['id']]);
    $history = $recentHistory->fetchAll();
    
    $hours = floor($remainingTime / 3600);
    $minutes = floor(($remainingTime % 3600) / 60);
    $seconds = $remainingTime % 60;
    ?>
<!DOCTYPE html>
<html class="dark" lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Konfirmasi Kehadiran - Sistem Absensi</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script src="https://unpkg.com/html5-qrcode"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#135bec",
                        "background-light": "#f6f6f8",
                        "background-dark": "#101622",
                        "surface-dark": "#192233",
                        "border-dark": "#232f48",
                        "text-secondary": "#92a4c9"
                    },
                    fontFamily: { "display": ["Inter", "sans-serif"] }
                }
            }
        }
    </script>
    <style>
        @keyframes scan { 0% { top: 0%; opacity: 0; } 10% { opacity: 1; } 90% { opacity: 1; } 100% { top: 100%; opacity: 0; } }
        .material-symbols-outlined { font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    </style>
</head>
<body class="bg-background-dark font-display min-h-screen flex flex-col overflow-x-hidden selection:bg-primary selection:text-white">
    <!-- Header -->
    <header class="flex items-center justify-between whitespace-nowrap border-b border-solid border-border-dark bg-background-dark px-6 py-4 lg:px-10 sticky top-0 z-50">
        <div class="flex items-center gap-4 text-white">
            <a href="mahasiswa.php" class="size-8 text-primary flex items-center justify-center hover:text-white transition-colors">
                <span class="material-symbols-outlined text-2xl">arrow_back</span>
            </a>
            <div class="size-8 text-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-3xl">school</span>
            </div>
            <h2 class="text-white text-lg font-bold leading-tight tracking-[-0.015em]">Sistem Absensi</h2>
        </div>
        <div class="flex flex-1 justify-end gap-6 items-center">
            <div class="hidden md:flex items-center gap-3">
                <div class="flex flex-col items-end">
                    <span class="text-white text-sm font-bold"><?php echo h($user['name']); ?></span>
                    <span class="text-text-secondary text-xs">Mahasiswa - NIM <?php echo h($user['nim'] ?? '-'); ?></span>
                </div>
                <div class="bg-primary/20 rounded-full size-10 flex items-center justify-center ring-2 ring-border-dark">
                    <span class="material-symbols-outlined text-primary">person</span>
                </div>
            </div>
            <a href="auth.php?action=logout" class="flex cursor-pointer items-center justify-center overflow-hidden rounded-lg h-10 bg-surface-dark hover:bg-[#2a364d] transition-colors text-white gap-2 text-sm font-bold min-w-0 px-3 border border-border-dark">
                <span class="material-symbols-outlined text-[20px]">logout</span>
            </a>
        </div>
    </header>

    <!-- Main Content -->
    <div class="flex-1 flex justify-center py-8 px-4 lg:px-8">
        <div class="flex flex-col max-w-[1200px] w-full gap-8">
            <!-- Page Title Area -->
            <div class="flex flex-wrap justify-between items-end gap-4 pb-4 border-b border-border-dark/50">
                <div class="flex flex-col gap-2">
                    <h1 class="text-white text-3xl lg:text-4xl font-black leading-tight tracking-[-0.033em]">Konfirmasi Kehadiran</h1>
                    <p class="text-text-secondary text-base font-normal">Sesi perkuliahan sedang berlangsung. Segera lakukan presensi.</p>
                </div>
                <div id="geo-badge" class="flex items-center gap-2 rounded-lg bg-amber-500/10 border border-amber-500/20 px-3 py-1.5">
                    <span class="material-symbols-outlined text-amber-500 text-[18px] animate-pulse">location_searching</span>
                    <span class="text-amber-500 text-sm font-bold">Mencari Lokasi...</span>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Left Column: Info & Timer -->
                <div class="lg:col-span-5 flex flex-col gap-6">
                    <!-- Timer Card -->
                    <div class="bg-surface-dark rounded-xl p-6 border border-border-dark shadow-sm">
                        <div class="flex justify-between items-center mb-4">
                            <span class="text-text-secondary text-sm font-medium uppercase tracking-wider">Sisa Waktu Presensi</span>
                            <span class="material-symbols-outlined text-primary">timer</span>
                        </div>
                        <div class="flex gap-3">
                            <div class="flex flex-1 flex-col gap-2">
                                <div class="flex h-16 items-center justify-center rounded-lg bg-background-dark border border-border-dark">
                                    <p id="timer-hours" class="text-white text-3xl font-bold tracking-tight"><?php echo str_pad($hours, 2, '0', STR_PAD_LEFT); ?></p>
                                </div>
                                <p class="text-text-secondary text-xs text-center font-medium">Jam</p>
                            </div>
                            <div class="flex flex-1 flex-col gap-2">
                                <div class="flex h-16 items-center justify-center rounded-lg bg-background-dark border border-border-dark">
                                    <p id="timer-minutes" class="text-white text-3xl font-bold tracking-tight"><?php echo str_pad($minutes, 2, '0', STR_PAD_LEFT); ?></p>
                                </div>
                                <p class="text-text-secondary text-xs text-center font-medium">Menit</p>
                            </div>
                            <div class="flex flex-1 flex-col gap-2">
                                <div class="flex h-16 items-center justify-center rounded-lg bg-background-dark border border-border-dark">
                                    <p id="timer-seconds" class="text-primary text-3xl font-bold tracking-tight"><?php echo str_pad($seconds, 2, '0', STR_PAD_LEFT); ?></p>
                                </div>
                                <p class="text-text-secondary text-xs text-center font-medium">Detik</p>
                            </div>
                        </div>
                    </div>

                    <!-- Class Info Card -->
                    <?php if($kelas): ?>
                    <div class="bg-surface-dark rounded-xl overflow-hidden border border-border-dark shadow-sm group">
                        <div class="h-32 w-full bg-gradient-to-br from-primary/30 to-blue-900/50 relative">
                            <div class="absolute inset-0 bg-gradient-to-t from-surface-dark to-transparent"></div>
                            <div class="absolute bottom-4 left-4">
                                <?php if($activeSession): ?>
                                <span class="bg-primary/90 text-white text-xs font-bold px-2 py-1 rounded shadow-lg backdrop-blur-sm">Sedang Berlangsung</span>
                                <?php else: ?>
                                <span class="bg-red-500/90 text-white text-xs font-bold px-2 py-1 rounded shadow-lg backdrop-blur-sm">Tidak Ada Sesi Aktif</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="p-5 flex flex-col gap-4">
                            <div>
                                <h3 class="text-white text-xl font-bold leading-tight mb-1"><?php echo h($kelas['nama_mk']); ?></h3>
                                <p class="text-text-secondary text-sm">Kode Kelas: <span class="text-white font-mono bg-border-dark px-1 rounded"><?php echo h($kelas['kode_mk']); ?>-<?php echo h($kelas['nama_kelas']); ?></span></p>
                            </div>
                            <div class="flex items-start gap-3 pt-4 border-t border-border-dark">
                                <div class="bg-primary/20 rounded-full size-10 flex items-center justify-center border border-border-dark">
                                    <span class="material-symbols-outlined text-primary text-sm">person</span>
                                </div>
                                <div class="flex flex-col">
                                    <p class="text-white text-sm font-bold"><?php echo h($kelas['dosen_name']); ?></p>
                                    <p class="text-text-secondary text-xs">Dosen Pengampu</p>
                                </div>
                            </div>
                            <div class="flex flex-col gap-2 mt-2">
                                <div class="flex items-center gap-2 text-text-secondary text-sm">
                                    <span class="material-symbols-outlined text-[18px]">calendar_today</span>
                                    <span><?php echo date('l, d F Y'); ?></span>
                                </div>
                                <?php if($activeSession): ?>
                                <div class="flex items-center gap-2 text-text-secondary text-sm">
                                    <span class="material-symbols-outlined text-[18px]">schedule</span>
                                    <span><?php echo date('H:i', strtotime($activeSession['mulai'])); ?> - <?php echo date('H:i', strtotime($activeSession['selesai'])); ?> WIB</span>
                                </div>
                                <div class="flex items-center gap-2 text-text-secondary text-sm">
                                    <span class="material-symbols-outlined text-[18px]">meeting_room</span>
                                    <span>Pertemuan ke-<?php echo h($activeSession['pertemuan_ke']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="bg-surface-dark rounded-xl p-8 border border-border-dark text-center">
                        <span class="material-symbols-outlined text-5xl text-text-secondary mb-4">school</span>
                        <p class="text-text-secondary">Anda belum terdaftar di kelas manapun.</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Right Column: Action Area -->
                <div class="lg:col-span-7">
                    <div class="bg-surface-dark rounded-xl border border-border-dark shadow-xl overflow-hidden flex flex-col h-full">
                        <!-- Custom Tabs -->
                        <div class="flex border-b border-border-dark">
                            <button id="tab-scan" onclick="switchTab('scan')" class="flex-1 py-4 text-center text-sm font-bold text-white border-b-2 border-primary bg-[#1e2a3f] transition-all flex items-center justify-center gap-2">
                                <span class="material-symbols-outlined text-[20px]">qr_code_scanner</span>
                                Scan QR Code
                            </button>
                            <button id="tab-manual" onclick="switchTab('manual')" class="flex-1 py-4 text-center text-sm font-medium text-text-secondary hover:text-white hover:bg-[#1e2a3f] transition-all flex items-center justify-center gap-2">
                                <span class="material-symbols-outlined text-[20px]">keyboard</span>
                                Input Manual
                            </button>
                        </div>

                        <!-- Scan Tab Content -->
                        <div id="content-scan" class="p-6 md:p-8 flex flex-col items-center justify-center grow gap-6 min-h-[400px]">
                            <div class="relative w-full max-w-sm aspect-square bg-black rounded-2xl overflow-hidden border-2 border-border-dark shadow-2xl group">
                                <!-- QR Reader -->
                                <div id="qr-reader" class="absolute inset-0"></div>
                                <!-- Scanner Overlay UI -->
                                <div class="absolute inset-0 flex flex-col items-center justify-center p-8 pointer-events-none">
                                    <div class="relative w-full h-full border-2 border-white/30 rounded-lg">
                                        <div class="absolute top-0 left-0 w-8 h-8 border-t-4 border-l-4 border-primary rounded-tl-lg"></div>
                                        <div class="absolute top-0 right-0 w-8 h-8 border-t-4 border-r-4 border-primary rounded-tr-lg"></div>
                                        <div class="absolute bottom-0 left-0 w-8 h-8 border-b-4 border-l-4 border-primary rounded-bl-lg"></div>
                                        <div class="absolute bottom-0 right-0 w-8 h-8 border-b-4 border-r-4 border-primary rounded-br-lg"></div>
                                        <div class="absolute top-0 left-0 w-full h-1 bg-primary/80 shadow-[0_0_15px_rgba(19,91,236,0.8)] animate-[scan_2s_ease-in-out_infinite]"></div>
                                    </div>
                                </div>
                                <!-- Status Pill -->
                                <div id="scan-status" class="absolute bottom-4 left-1/2 -translate-x-1/2 bg-black/60 backdrop-blur-md px-4 py-2 rounded-full border border-white/10">
                                    <p class="text-white text-xs font-medium flex items-center gap-2">
                                        <span class="block size-2 rounded-full bg-red-500 animate-pulse"></span>
                                        Mencari QR Code...
                                    </p>
                                </div>
                            </div>
                            <div class="flex flex-col items-center gap-2 text-center max-w-xs">
                                <p class="text-white font-bold">Arahkan kamera ke QR Code</p>
                                <p class="text-text-secondary text-sm">Pastikan QR Code dosen terlihat jelas di dalam kotak area pindai.</p>
                            </div>
                            <div class="w-full border-t border-border-dark my-2"></div>
                            <!-- Manual Input Fallback -->
                            <form id="quick-code-form" class="w-full flex gap-3 items-center" onsubmit="submitCode(event)">
                                <div class="relative grow">
                                    <input id="quick-code-input" class="w-full bg-background-dark border border-border-dark text-white text-sm rounded-lg focus:ring-primary focus:border-primary block p-3 pl-10 placeholder-gray-500" placeholder="Atau masukkan kode di sini..." type="text"/>
                                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                        <span class="material-symbols-outlined text-gray-500 text-[20px]">vpn_key</span>
                                    </div>
                                </div>
                                <button type="submit" class="bg-primary hover:bg-blue-600 text-white font-medium rounded-lg text-sm px-5 py-3 transition-colors flex items-center gap-2">
                                    Absen
                                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                                </button>
                            </form>
                        </div>

                        <!-- Manual Tab Content -->
                        <div id="content-manual" class="p-6 md:p-8 flex flex-col items-center justify-center grow gap-6 min-h-[400px] hidden">
                            <div class="w-full max-w-sm">
                                <div class="bg-primary/10 rounded-full size-20 flex items-center justify-center mx-auto mb-6">
                                    <span class="material-symbols-outlined text-primary text-4xl">keyboard</span>
                                </div>
                                <p class="text-white font-bold text-center text-lg mb-2">Masukkan Kode Sesi</p>
                                <p class="text-text-secondary text-sm text-center mb-6">Masukkan 6 digit kode yang diberikan oleh dosen.</p>
                                <form id="manual-code-form" class="flex flex-col gap-4" onsubmit="submitCode(event)">
                                    <input id="manual-code-input" type="text" maxlength="10" placeholder="XXXXXX" 
                                        class="w-full bg-background-dark border border-border-dark text-white text-3xl font-mono text-center rounded-xl p-4 tracking-[0.5em] placeholder:tracking-normal placeholder:text-lg focus:ring-primary focus:border-primary uppercase">
                                    <button type="submit" class="w-full bg-primary hover:bg-blue-600 text-white font-bold rounded-xl py-4 transition-colors flex items-center justify-center gap-2">
                                        <span class="material-symbols-outlined">how_to_reg</span>
                                        Konfirmasi Kehadiran
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent History -->
            <?php if(!empty($history)): ?>
            <div class="border-t border-border-dark pt-8">
                <h3 class="text-white text-lg font-bold mb-4">Riwayat Kehadiran Terakhir</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <?php foreach($history as $h): 
                        $isHadir = in_array($h['status'], ['Hadir', 'Terlambat']);
                        $iconBg = $isHadir ? 'bg-green-500/10 text-green-500' : 'bg-red-500/10 text-red-500';
                        $icon = $isHadir ? 'check' : 'close';
                    ?>
                    <div class="flex items-center gap-4 bg-surface-dark p-4 rounded-lg border border-border-dark hover:border-primary/50 transition-colors cursor-default">
                        <div class="size-10 rounded-full <?php echo $iconBg; ?> flex items-center justify-center">
                            <span class="material-symbols-outlined text-[20px]"><?php echo $icon; ?></span>
                        </div>
                        <div>
                            <p class="text-white text-sm font-bold"><?php echo h($h['nama_mk']); ?><?php if($h['status'] === 'Alpha') echo ' (Alpha)'; ?></p>
                            <p class="text-text-secondary text-xs"><?php echo format_date_id($h['tanggal']); ?> • <?php echo date('H:i', strtotime($h['mulai'])); ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    let userLat = null, userLng = null;
    let remainingTime = <?php echo $remainingTime; ?>;

    // Timer countdown
    function updateTimer() {
        if (remainingTime <= 0) return;
        remainingTime--;
        const h = Math.floor(remainingTime / 3600);
        const m = Math.floor((remainingTime % 3600) / 60);
        const s = remainingTime % 60;
        document.getElementById('timer-hours').textContent = String(h).padStart(2, '0');
        document.getElementById('timer-minutes').textContent = String(m).padStart(2, '0');
        document.getElementById('timer-seconds').textContent = String(s).padStart(2, '0');
    }
    setInterval(updateTimer, 1000);

    // Geolocation
    if(navigator.geolocation){
        navigator.geolocation.getCurrentPosition(function(pos){
            userLat = pos.coords.latitude;
            userLng = pos.coords.longitude;
            document.getElementById('geo-badge').innerHTML = '<span class="material-symbols-outlined text-green-500 text-[18px]">check_circle</span><span class="text-green-500 text-sm font-bold">Lokasi Terverifikasi</span>';
            document.getElementById('geo-badge').className = 'flex items-center gap-2 rounded-lg bg-green-500/10 border border-green-500/20 px-3 py-1.5';
        }, function(err){
            document.getElementById('geo-badge').innerHTML = '<span class="material-symbols-outlined text-red-500 text-[18px]">location_off</span><span class="text-red-500 text-sm font-bold">Lokasi Gagal</span>';
            document.getElementById('geo-badge').className = 'flex items-center gap-2 rounded-lg bg-red-500/10 border border-red-500/20 px-3 py-1.5';
        });
    }

    // Tab switching
    function switchTab(tab) {
        const scanBtn = document.getElementById('tab-scan');
        const manualBtn = document.getElementById('tab-manual');
        const scanContent = document.getElementById('content-scan');
        const manualContent = document.getElementById('content-manual');
        
        if (tab === 'scan') {
            scanBtn.className = 'flex-1 py-4 text-center text-sm font-bold text-white border-b-2 border-primary bg-[#1e2a3f] transition-all flex items-center justify-center gap-2';
            manualBtn.className = 'flex-1 py-4 text-center text-sm font-medium text-text-secondary hover:text-white hover:bg-[#1e2a3f] transition-all flex items-center justify-center gap-2';
            scanContent.classList.remove('hidden');
            manualContent.classList.add('hidden');
        } else {
            manualBtn.className = 'flex-1 py-4 text-center text-sm font-bold text-white border-b-2 border-primary bg-[#1e2a3f] transition-all flex items-center justify-center gap-2';
            scanBtn.className = 'flex-1 py-4 text-center text-sm font-medium text-text-secondary hover:text-white hover:bg-[#1e2a3f] transition-all flex items-center justify-center gap-2';
            manualContent.classList.remove('hidden');
            scanContent.classList.add('hidden');
        }
    }

    // Code submission
    function submitCode(e) {
        e.preventDefault();
        const code = document.getElementById('quick-code-input').value || document.getElementById('manual-code-input').value;
        if (code) {
            let url = 'mahasiswa.php?action=absen_via_code&kode=' + encodeURIComponent(code.toUpperCase());
            if (userLat && userLng) url += '&lat=' + userLat + '&lng=' + userLng;
            window.location.href = url;
        }
    }

    // QR Scanner
    const html5QrCode = new Html5Qrcode("qr-reader");
    html5QrCode.start(
        { facingMode: "environment" },
        { fps: 10, qrbox: { width: 200, height: 200 } },
        (decodedText) => {
            html5QrCode.stop();
            document.getElementById('scan-status').innerHTML = '<p class="text-white text-xs font-medium flex items-center gap-2"><span class="block size-2 rounded-full bg-green-500"></span>QR Terdeteksi! Memproses...</p>';
            let url = decodedText;
            if(userLat && userLng) url += (url.includes('?') ? '&' : '?') + 'lat=' + userLat + '&lng=' + userLng;
            window.location.href = url;
        },
        (errorMessage) => {}
    ).catch((err) => {
        document.getElementById('scan-status').innerHTML = '<p class="text-red-400 text-xs font-medium">Kamera tidak tersedia</p>';
    });
    </script>
</body>
</html>
<?php exit;
}


// ============================================================
// ABSEN VIA CODE (from Manual Input)
// ============================================================
if ($action === 'absen_via_code') {
    $kode = $_GET['kode'] ?? '';
    $lat = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
    $lng = isset($_GET['lng']) ? (float)$_GET['lng'] : null;

    $p = $pdo->prepare("SELECT * FROM pertemuan WHERE kode_sesi=? AND status_sesi='dibuka'");
    $p->execute([$kode]); $per = $p->fetch();

    $error = null;
    $success = null;

    if(!$per){
        $error = "Kode sesi tidak valid atau sudah ditutup.";
    } else {
        $now = new DateTime();
        $mulai = new DateTime($per['mulai']);
        $toleransi = (int)$per['toleransi_menit'];
        
        $status = 'Hadir';
        $diff = ($now->getTimestamp() - $mulai->getTimestamp()) / 60;
        if($diff > $toleransi) $status = 'Terlambat';
        
        try {
            $ins = $pdo->prepare("INSERT INTO absensi(id_pertemuan,id_mhs,waktu_absen,status,lat,lng) VALUES(?,?,NOW(),?,?,?)");
            $ins->execute([$per['id_pertemuan'], $user['id'], $status, $lat, $lng]);
            $success = "Absen berhasil! Status: $status";
        } catch(Exception $e) {
            $error = "Anda sudah absen untuk sesi ini.";
        }
    }

    ob_start(); ?>
    <div class="flex flex-col gap-6 max-w-md mx-auto text-center">
        <?php if($error): ?>
        <div class="rounded-xl border border-red-900 bg-red-900/30 p-8">
            <span class="material-symbols-outlined text-6xl text-red-400 mb-4">error</span>
            <h2 class="text-xl font-bold text-white mb-2">Gagal</h2>
            <p class="text-red-300"><?php echo h($error); ?></p>
        </div>
        <?php else: ?>
        <div class="rounded-xl border border-green-900 bg-green-900/30 p-8">
            <span class="material-symbols-outlined text-6xl text-green-400 mb-4">check_circle</span>
            <h2 class="text-xl font-bold text-white mb-2">Berhasil!</h2>
            <p class="text-green-300"><?php echo h($success); ?></p>
        </div>
        <?php endif; ?>
        <a href="mahasiswa.php" class="bg-primary hover:bg-primary-hover text-white font-bold py-3 px-6 rounded-xl">Kembali ke Dashboard</a>
    </div>
    <?php layout("Hasil Absen", ob_get_clean(), false, 'absen_via_code', 'mahasiswa.php'); exit;
}

// ============================================================
// ABSEN VIA QR (Process)
// ============================================================
if ($action === 'absen_qr') {
    $kode = $_GET['kode'] ?? '';
    $t = (int)($_GET['t'] ?? 0);
    $tok = $_GET['tok'] ?? '';
    $lat = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
    $lng = isset($_GET['lng']) ? (float)$_GET['lng'] : null;

    $p = $pdo->prepare("SELECT * FROM pertemuan WHERE kode_sesi=? AND status_sesi='dibuka'");
    $p->execute([$kode]); $per = $p->fetch();

    $error = null;
    $success = null;

    if(!$per){
        $error = "Sesi tidak ditemukan atau sudah ditutup.";
    } else {
        $bucket = time_bucket($per['rotate_interval_sec']);
        $expectedTok = hmac_token($per['rotate_secret'] ?? '', $per['kode_sesi'], $bucket);
        
        if(abs($bucket - $t) > 2 || $tok !== $expectedTok){
            $error = "QR Code sudah kedaluwarsa. Silakan scan ulang.";
        } else {
            $now = new DateTime();
            $mulai = new DateTime($per['mulai']);
            $toleransi = (int)$per['toleransi_menit'];
            
            $status = 'Hadir';
            $diff = ($now->getTimestamp() - $mulai->getTimestamp()) / 60;
            if($diff > $toleransi) $status = 'Terlambat';
            
            try {
                $ins = $pdo->prepare("INSERT INTO absensi(id_pertemuan,id_mhs,waktu_absen,status,lat,lng) VALUES(?,?,NOW(),?,?,?)");
                $ins->execute([$per['id_pertemuan'], $user['id'], $status, $lat, $lng]);
                $success = "Absen berhasil! Status: $status";
            } catch(Exception $e) {
                $error = "Anda sudah absen untuk sesi ini.";
            }
        }
    }

    ob_start(); ?>
    <div class="flex flex-col gap-6 max-w-md mx-auto text-center">
        <?php if($error): ?>
        <div class="rounded-xl border border-red-900 bg-red-900/30 p-8">
            <span class="material-symbols-outlined text-6xl text-red-400 mb-4">error</span>
            <h2 class="text-xl font-bold text-white mb-2">Gagal</h2>
            <p class="text-red-300"><?php echo h($error); ?></p>
        </div>
        <?php else: ?>
        <div class="rounded-xl border border-green-900 bg-green-900/30 p-8">
            <span class="material-symbols-outlined text-6xl text-green-400 mb-4">check_circle</span>
            <h2 class="text-xl font-bold text-white mb-2">Berhasil!</h2>
            <p class="text-green-300"><?php echo h($success); ?></p>
        </div>
        <?php endif; ?>
        <a href="mahasiswa.php" class="bg-primary hover:bg-primary-hover text-white font-bold py-3 px-6 rounded-xl">Kembali ke Dashboard</a>
    </div>
    <?php layout("Hasil Absen", ob_get_clean(), false, 'absen_qr', 'mahasiswa.php'); exit;
}

// ============================================================
// ABSEN VIA LINK
// ============================================================
if ($action === 'absen_via_link') {
    if($_SERVER['REQUEST_METHOD']==='POST'){
        $kode = $_POST['kode'] ?? '';
        $p = $pdo->prepare("SELECT * FROM pertemuan WHERE kode_sesi=? AND status_sesi='dibuka'");
        $p->execute([$kode]); $per = $p->fetch();
        
        if(!$per){
            $error = "Kode sesi tidak valid atau sudah ditutup.";
        } else {
            $now = new DateTime();
            $mulai = new DateTime($per['mulai']);
            $toleransi = (int)$per['toleransi_menit'];
            
            $status = 'Hadir';
            $diff = ($now->getTimestamp() - $mulai->getTimestamp()) / 60;
            if($diff > $toleransi) $status = 'Terlambat';
            
            try {
                $ins = $pdo->prepare("INSERT INTO absensi(id_pertemuan,id_mhs,waktu_absen,status) VALUES(?,?,NOW(),?)");
                $ins->execute([$per['id_pertemuan'], $user['id'], $status]);
                $success = "Absen berhasil! Status: $status";
            } catch(Exception $e) {
                $error = "Anda sudah absen untuk sesi ini.";
            }
        }
    }

    ob_start(); ?>
    <div class="flex flex-col gap-6 max-w-md mx-auto">
        <div class="flex items-center gap-3">
            <a href="mahasiswa.php" class="text-text-secondary hover:text-white transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <h1 class="text-2xl font-bold text-white">Absen via Kode</h1>
        </div>
        
        <?php if(isset($success)): ?>
        <div class="bg-green-900/30 border border-green-900 text-green-300 px-4 py-3 rounded-lg"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if(isset($error)): ?>
        <div class="bg-red-900/30 border border-red-900 text-red-300 px-4 py-3 rounded-lg"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="post" class="rounded-xl border border-border-dark bg-surface-dark p-6">
            <label class="block text-sm font-medium text-text-secondary mb-2">Kode Sesi</label>
            <input type="text" name="kode" placeholder="Masukkan 6 digit kode" required maxlength="10"
                class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white text-center text-2xl font-mono tracking-widest mb-4">
            <button class="w-full bg-primary hover:bg-primary-hover text-white font-bold py-3 rounded-xl">Absen Sekarang</button>
        </form>
    </div>
    <?php layout("Absen via Link", ob_get_clean(), false, 'absen_via_link', 'mahasiswa.php'); exit;
}

// ============================================================
// RIWAYAT KEHADIRAN
// ============================================================
if ($action === 'riwayat_saya') {
    $stmt = $pdo->prepare("SELECT a.*, p.pertemuan_ke, p.tanggal, p.mulai, km.id_kelas_mk, k.nama_kelas, m.nama_mk 
        FROM absensi a 
        JOIN pertemuan p ON p.id_pertemuan=a.id_pertemuan 
        JOIN kelas_mk km ON km.id_kelas_mk=p.id_kelas_mk 
        JOIN kelas k ON k.id_kelas=km.id_kelas 
        JOIN mata_kuliah m ON m.id_mk=km.id_mk 
        WHERE a.id_mhs=? ORDER BY p.tanggal DESC, p.mulai DESC");
    $stmt->execute([$user['id']]); $rows = $stmt->fetchAll();

    ob_start(); ?>
    <div class="flex flex-col gap-6">
        <div class="flex items-center gap-3">
            <a href="mahasiswa.php" class="text-text-secondary hover:text-white transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <h1 class="text-2xl font-bold text-white">Riwayat Kehadiran</h1>
        </div>
        
        <?php if(empty($rows)): ?>
        <div class="rounded-xl border border-border-dark bg-surface-dark p-12 text-center">
            <span class="material-symbols-outlined text-6xl text-text-secondary mb-4">history</span>
            <p class="text-text-secondary">Belum ada riwayat absensi.</p>
        </div>
        <?php else: ?>
        <div class="rounded-xl border border-border-dark bg-surface-dark overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-background-dark/50 text-white uppercase font-medium text-xs">
                        <tr>
                            <th class="px-6 py-4">Tanggal</th>
                            <th class="px-6 py-4">Mata Kuliah</th>
                            <th class="px-6 py-4">Pertemuan</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Waktu Absen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-dark">
                        <?php foreach($rows as $r): 
                            $statusClass = match($r['status']) {
                                'Hadir' => 'bg-green-900/50 text-green-300',
                                'Terlambat' => 'bg-amber-900/50 text-amber-300',
                                'Izin','Sakit' => 'bg-blue-900/50 text-blue-300',
                                default => 'bg-red-900/50 text-red-300'
                            };
                        ?>
                        <tr class="hover:bg-background-dark/30 transition-colors">
                            <td class="px-6 py-4 text-white"><?php echo format_date_id($r['tanggal']); ?></td>
                            <td class="px-6 py-4 text-text-secondary"><?php echo h($r['nama_mk']); ?></td>
                            <td class="px-6 py-4 text-text-secondary">Ke-<?php echo h($r['pertemuan_ke']); ?></td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $statusClass; ?> border">
                                    <?php echo h($r['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-text-secondary"><?php echo $r['waktu_absen'] ? date('H:i:s', strtotime($r['waktu_absen'])) : '-'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php layout("Riwayat Kehadiran", ob_get_clean(), false, 'riwayat_saya', 'mahasiswa.php'); exit;
}

// ============================================================
// AJUKAN IZIN
// ============================================================
if ($action === 'ajukan_izin') {
    // Get enrolled class
    $kmm = $pdo->prepare("SELECT kmm.*, km.id_kelas_mk FROM kelas_mk_mahasiswa kmm JOIN kelas_mk km ON km.id_kelas_mk=kmm.id_kelas_mk WHERE kmm.id_mhs=? LIMIT 1");
    $kmm->execute([$user['id']]); $kelas = $kmm->fetch();
    
    if($_SERVER['REQUEST_METHOD']==='POST' && $kelas){
        $jenis = $_POST['jenis'] ?? 'Izin';
        $tanggal_mulai = $_POST['tanggal_mulai'] ?? date('Y-m-d');
        $tanggal_selesai = $_POST['tanggal_selesai'] ?? date('Y-m-d');
        $alasan = $_POST['alasan'] ?? '';
        
        try {
            $ins = $pdo->prepare("INSERT INTO izin_requests(id_mhs, id_kelas_mk, jenis, tanggal_mulai, tanggal_selesai, alasan, status) VALUES(?,?,?,?,?,?,'pending')");
            $ins->execute([$user['id'], $kelas['id_kelas_mk'], $jenis, $tanggal_mulai, $tanggal_selesai, $alasan]);
            $success = "Pengajuan izin berhasil dikirim!";
        } catch(Exception $e) {
            $error = "Gagal mengajukan izin.";
        }
    }

    ob_start(); ?>
    <div class="flex flex-col gap-6 max-w-xl mx-auto">
        <div class="flex items-center gap-3">
            <a href="mahasiswa.php" class="text-text-secondary hover:text-white transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <h1 class="text-2xl font-bold text-white">Ajukan Izin</h1>
        </div>
        
        <?php if(isset($success)): ?>
        <div class="bg-green-900/30 border border-green-900 text-green-300 px-4 py-3 rounded-lg"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if(isset($error)): ?>
        <div class="bg-red-900/30 border border-red-900 text-red-300 px-4 py-3 rounded-lg"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if(!$kelas): ?>
        <div class="rounded-xl border border-border-dark bg-surface-dark p-12 text-center">
            <p class="text-text-secondary">Anda belum terdaftar di kelas manapun.</p>
        </div>
        <?php else: ?>
        <form method="post" class="rounded-xl border border-border-dark bg-surface-dark p-6 flex flex-col gap-4">
            <div>
                <label class="block text-sm font-medium text-text-secondary mb-2">Jenis</label>
                <select name="jenis" class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white">
                    <option value="Izin">Izin</option>
                    <option value="Sakit">Sakit</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-text-secondary mb-2">Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" value="<?php echo date('Y-m-d'); ?>" required
                        class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-text-secondary mb-2">Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" value="<?php echo date('Y-m-d'); ?>" required
                        class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-text-secondary mb-2">Alasan</label>
                <textarea name="alasan" rows="3" required placeholder="Jelaskan alasan izin..."
                    class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white"></textarea>
            </div>
            <button class="w-full bg-primary hover:bg-primary-hover text-white font-bold py-3 rounded-xl">Kirim Pengajuan</button>
        </form>
        <?php endif; ?>
    </div>
    <?php layout("Ajukan Izin", ob_get_clean(), false, 'ajukan_izin', 'mahasiswa.php'); exit;
}

// ============================================================
// STATUS IZIN
// ============================================================
if ($action === 'status_izin') {
    $stmt = $pdo->prepare("SELECT * FROM izin_requests WHERE id_mhs=? ORDER BY created_at DESC");
    $stmt->execute([$user['id']]); $rows = $stmt->fetchAll();

    ob_start(); ?>
    <div class="flex flex-col gap-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="mahasiswa.php" class="text-text-secondary hover:text-white transition-colors">
                    <span class="material-symbols-outlined">arrow_back</span>
                </a>
                <h1 class="text-2xl font-bold text-white">Status Pengajuan Izin</h1>
            </div>
            <a href="mahasiswa.php?action=ajukan_izin" class="flex items-center gap-2 px-4 py-2 bg-primary hover:bg-primary-hover text-white rounded-lg font-bold">
                <span class="material-symbols-outlined text-sm">add</span>
                Ajukan Baru
            </a>
        </div>
        
        <?php if(empty($rows)): ?>
        <div class="rounded-xl border border-border-dark bg-surface-dark p-12 text-center">
            <span class="material-symbols-outlined text-6xl text-text-secondary mb-4">assignment</span>
            <p class="text-text-secondary">Belum ada pengajuan izin.</p>
        </div>
        <?php else: ?>
        <div class="grid gap-4">
            <?php foreach($rows as $r): 
                $statusClass = match($r['status']) {
                    'pending' => 'bg-yellow-900/50 text-yellow-300 border-yellow-900',
                    'approved' => 'bg-green-900/50 text-green-300 border-green-900',
                    default => 'bg-red-900/50 text-red-300 border-red-900'
                };
            ?>
            <div class="rounded-xl border border-border-dark bg-surface-dark p-5">
                <div class="flex items-center justify-between mb-3">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium <?php echo $statusClass; ?> border">
                        <?php echo ucfirst($r['status']); ?>
                    </span>
                    <span class="text-text-secondary text-sm"><?php echo format_date_id($r['tanggal_mulai']); ?></span>
                </div>
                <p class="text-white font-bold"><?php echo h($r['jenis']); ?></p>
                <p class="text-text-secondary text-sm mt-1"><?php echo h($r['alasan']); ?></p>
                <?php if($r['catatan_dosen']): ?>
                <p class="text-blue-300 text-sm mt-2 pt-2 border-t border-border-dark">Catatan: <?php echo h($r['catatan_dosen']); ?></p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php layout("Status Izin", ob_get_clean(), false, 'status_izin', 'mahasiswa.php'); exit;
}

// 404
ob_start(); ?>
<div class="rounded-xl border border-border-dark bg-surface-dark p-12 text-center">
    <span class="material-symbols-outlined text-6xl text-text-secondary mb-4">error</span>
    <h2 class="text-xl font-bold text-white mb-2">Halaman Tidak Ditemukan</h2>
    <a href="mahasiswa.php" class="inline-block bg-primary hover:bg-primary-hover text-white px-6 py-3 rounded-lg font-bold mt-4">Kembali ke Dashboard</a>
</div>
<?php layout("404 - Not Found", ob_get_clean(), false, '', 'mahasiswa.php');
