<?php
/**
 * Shared Layout File
 * Include this in all role-specific files
 */

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/helpers.php";

// ============================================================
// URL BUILDER FOR QR
// ============================================================
function build_abs_url(string $qrLink): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $hostOnly = $host; $port = '';
    if (strpos($host, ':') !== false) { [$hostOnly, $p] = explode(':', $host, 2); $port = ':' . $p; }
    if ($hostOnly === 'localhost' || $hostOnly === '127.0.0.1') {
        $ip = gethostbyname(gethostname());
        if (filter_var($ip, FILTER_VALIDATE_IP)) { $hostOnly = $ip; }
    }
    if ($port === '') {
        $srvPort = (int)($_SERVER['SERVER_PORT'] ?? 80);
        if (!in_array($srvPort, [80, 443], true)) { $port = ':' . $srvPort; }
    }
    $base = $scheme . $hostOnly . $port . rtrim(dirname($_SERVER['PHP_SELF']), '/') . '/';
    return $base . ltrim($qrLink, '/');
}

// ============================================================
// LAYOUT FUNCTION - TAILWIND CSS VERSION
// ============================================================
function layout($title, $content, $hideHeader = false, $currentAction = 'home', $roleFile = null){
  $user = current_user();
  $role = $user['role'] ?? 'guest';
  
  // Determine base file for navigation links
  $baseFile = $roleFile ?? match($role) {
    'admin' => 'admin.php',
    'dosen' => 'dosen.php',
    'mahasiswa' => 'mahasiswa.php',
    default => 'index.php'
  };
  
  // Helper function to check if menu is active
  $isActive = function($actions) use ($currentAction) {
    if (is_array($actions)) {
      return in_array($currentAction, $actions);
    }
    return $currentAction === $actions;
  };
  
  // Active/inactive class helpers
  $activeClass = 'flex items-center gap-3 px-3 py-3 rounded-xl bg-primary shadow-lg shadow-primary/20 text-white';
  $inactiveClass = 'flex items-center gap-3 px-3 py-3 rounded-xl hover:bg-surface-dark text-text-secondary hover:text-white transition-all';
  ?><!doctype html>
  <html lang="id" class="dark">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?php echo h($title); ?> - Sistem Kehadiran</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            colors: {
              "primary": "#135bec",
              "primary-hover": "#1d4ed8",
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
    <script src="https://unpkg.com/html5-qrcode"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <style>
      body { font-family: 'Inter', sans-serif; }
      .material-symbols-outlined { font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
      ::-webkit-scrollbar { width: 8px; height: 8px; }
      ::-webkit-scrollbar-track { background: #101622; }
      ::-webkit-scrollbar-thumb { background: #2a3649; border-radius: 4px; }
      ::-webkit-scrollbar-thumb:hover { background: #3b4d66; }
      @keyframes scan { 0% { top: 0%; opacity: 0; } 10% { opacity: 1; } 90% { opacity: 1; } 100% { top: 100%; opacity: 0; } }
    </style>
  </head>
  <body class="bg-background-dark text-white font-display overflow-hidden antialiased">
    <?php if($hideHeader): ?>
      <div class="min-h-screen flex items-center justify-center p-4">
        <?php echo $content; ?>
      </div>
    <?php else: ?>
    <div class="flex h-screen w-full">
      <!-- Sidebar -->
      <aside class="hidden lg:flex flex-col w-72 bg-[#151b29] border-r border-border-dark flex-shrink-0 z-20">
        <div class="flex flex-col h-full p-4 justify-between">
          <div class="flex flex-col gap-6">
            <!-- Logo -->
            <div class="flex items-center gap-3 px-2">
              <div class="bg-primary/20 flex items-center justify-center rounded-lg size-10">
                <span class="material-symbols-outlined text-primary" style="font-size: 24px;">qr_code_scanner</span>
              </div>
              <div class="flex flex-col">
                <h1 class="text-white text-lg font-bold leading-tight">Sistem Absensi</h1>
                <p class="text-text-secondary text-xs font-normal"><?php echo ucfirst($role); ?> Panel</p>
              </div>
            </div>
            <!-- Navigation -->
            <nav class="flex flex-col gap-2">
              <a class="<?php echo $isActive('home') ? $activeClass : $inactiveClass; ?>" href="<?php echo $baseFile; ?>">
                <span class="material-symbols-outlined">dashboard</span>
                <p class="text-sm font-medium">Dashboard</p>
              </a>
              <?php if($role === 'mahasiswa'): ?>
              <a class="<?php echo $isActive(['scan_qr','absen_qr','absen_via_link']) ? $activeClass : $inactiveClass; ?>" href="<?php echo $baseFile; ?>?action=scan_qr">
                <span class="material-symbols-outlined">qr_code_scanner</span>
                <p class="text-sm font-medium">Scan QR</p>
              </a>
              <a class="<?php echo $isActive('riwayat_saya') ? $activeClass : $inactiveClass; ?>" href="<?php echo $baseFile; ?>?action=riwayat_saya">
                <span class="material-symbols-outlined">history</span>
                <p class="text-sm font-medium">Riwayat Absensi</p>
              </a>
              <a class="<?php echo $isActive(['ajukan_izin','status_izin']) ? $activeClass : $inactiveClass; ?>" href="<?php echo $baseFile; ?>?action=ajukan_izin">
                <span class="material-symbols-outlined">edit_note</span>
                <p class="text-sm font-medium">Ajukan Izin</p>
              </a>
              <?php elseif($role === 'dosen'): ?>
              <a class="<?php echo $isActive('open_session') ? $activeClass : $inactiveClass; ?>" href="<?php echo $baseFile; ?>?action=open_session">
                <span class="material-symbols-outlined">add_circle</span>
                <p class="text-sm font-medium">Buka Sesi</p>
              </a>
              <a class="<?php echo $isActive(['list_pertemuan','show_qr','lihat_absen','tutup_sesi']) ? $activeClass : $inactiveClass; ?>" href="<?php echo $baseFile; ?>?action=list_pertemuan">
                <span class="material-symbols-outlined">calendar_month</span>
                <p class="text-sm font-medium">Daftar Pertemuan</p>
              </a>
              <a class="<?php echo $isActive('rekap_kehadiran') ? $activeClass : $inactiveClass; ?>" href="<?php echo $baseFile; ?>?action=rekap_kehadiran">
                <span class="material-symbols-outlined">bar_chart</span>
                <p class="text-sm font-medium">Rekap & Export</p>
              </a>
              <a class="<?php echo $isActive('kelola_izin') ? $activeClass : $inactiveClass; ?>" href="<?php echo $baseFile; ?>?action=kelola_izin">
                <span class="material-symbols-outlined">assignment</span>
                <p class="text-sm font-medium">Kelola Izin</p>
              </a>
              <?php elseif($role === 'admin'): ?>
              <a class="<?php echo $isActive(['admin_users','admin_mahasiswa','admin_dosen']) ? $activeClass : $inactiveClass; ?>" href="<?php echo $baseFile; ?>?action=admin_users">
                <span class="material-symbols-outlined">group</span>
                <p class="text-sm font-medium">Users</p>
              </a>
              <a class="<?php echo $isActive('admin_mk') ? $activeClass : $inactiveClass; ?>" href="<?php echo $baseFile; ?>?action=admin_mk">
                <span class="material-symbols-outlined">school</span>
                <p class="text-sm font-medium">Mata Kuliah</p>
              </a>
              <a class="<?php echo $isActive(['admin_kelas','admin_kelas_mk','admin_enroll']) ? $activeClass : $inactiveClass; ?>" href="<?php echo $baseFile; ?>?action=admin_kelas">
                <span class="material-symbols-outlined">class</span>
                <p class="text-sm font-medium">Kelas</p>
              </a>
              <?php endif; ?>
            </nav>
          </div>
          <!-- Bottom -->
          <div class="flex flex-col gap-2 border-t border-border-dark pt-4">
            <a class="flex items-center gap-3 px-3 py-3 rounded-xl hover:bg-red-900/20 text-red-400 transition-all" href="auth.php?action=logout">
              <span class="material-symbols-outlined">logout</span>
              <p class="text-sm font-medium">Keluar</p>
            </a>
          </div>
        </div>
      </aside>
      
      <!-- Main Content -->
      <main class="flex-1 flex flex-col h-full overflow-hidden relative">
        <!-- Top Header -->
        <header class="flex items-center justify-between border-b border-border-dark bg-background-dark/95 backdrop-blur px-6 py-4 z-10 sticky top-0">
          <div class="flex items-center gap-4">
            <button class="lg:hidden text-white" onclick="document.getElementById('mobileSidebar').classList.toggle('hidden')">
              <span class="material-symbols-outlined">menu</span>
            </button>
            <h2 class="text-white text-xl font-bold"><?php echo h($title); ?></h2>
          </div>
          <div class="flex items-center gap-4">
            <div class="hidden md:flex items-center gap-3">
              <div class="flex flex-col items-end">
                <span class="text-white text-sm font-bold"><?php echo h($user['name']); ?></span>
                <span class="text-text-secondary text-xs"><?php echo ucfirst($role); ?></span>
              </div>
              <div class="bg-primary/20 rounded-full size-10 flex items-center justify-center">
                <span class="material-symbols-outlined text-primary">person</span>
              </div>
            </div>
            <a href="auth.php?action=logout" class="flex items-center justify-center rounded-lg h-10 px-4 bg-primary hover:bg-primary-hover text-white text-sm font-bold transition-colors">
              Logout
            </a>
          </div>
        </header>
        
        <!-- Scrollable Content -->
        <div class="flex-1 overflow-y-auto p-4 md:p-8">
          <div class="max-w-7xl mx-auto">
            <?php echo $content; ?>
          </div>
        </div>
        
        <!-- Footer -->
        <div class="py-4 text-center text-xs text-text-secondary border-t border-border-dark">
          © <?php echo date('Y'); ?> Sistem Kehadiran QR. All rights reserved.
        </div>
      </main>
    </div>
    <?php endif; ?>
  </body></html><?php
}
