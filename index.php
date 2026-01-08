<?php
/**
 * Main Entry Point - Login & Redirect
 * Redirects authenticated users to their role-specific file
 */

require_once __DIR__ . "/layout.php";

$action = $_GET['action'] ?? 'home';
$user = current_user();

// If logged in, redirect to appropriate role file
if ($user && $action === 'home') {
    switch($user['role']) {
        case 'admin':
            header("Location: admin.php"); exit;
        case 'dosen':
            header("Location: dosen.php"); exit;
        case 'mahasiswa':
            header("Location: mahasiswa.php"); exit;
    }
}

// ============================================================
// LOGIN PAGE
// ============================================================
if ($action === 'login' || !$user) {
    $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
    ob_start(); ?>
    <div class="w-full max-w-md">
        <div class="bg-surface-dark rounded-2xl border border-border-dark p-8 shadow-2xl">
            <div class="text-center mb-8">
                <div class="bg-primary/20 rounded-2xl size-16 flex items-center justify-center mx-auto mb-4">
                    <span class="material-symbols-outlined text-primary text-3xl">qr_code_scanner</span>
                </div>
                <h1 class="text-2xl font-bold text-white">Selamat Datang</h1>
                <p class="text-text-secondary text-sm mt-1">Masuk ke Sistem Kehadiran</p>
            </div>
            <?php if($flash): ?>
                <div class="bg-red-900/30 border border-red-900 text-red-300 px-4 py-3 rounded-lg mb-6 text-sm">⚠️ <?php echo h($flash); ?></div>
            <?php endif; ?>
            <form method="post" action="auth.php?action=do_login" class="flex flex-col gap-4">
                <div>
                    <label class="block text-sm font-medium text-text-secondary mb-2">Email</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-text-secondary text-xl">mail</span>
                        <input type="email" name="email" placeholder="Masukkan email" required 
                            class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 pl-11 text-white placeholder:text-text-secondary focus:outline-none focus:border-primary transition-colors">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-text-secondary mb-2">Password</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-text-secondary text-xl">lock</span>
                        <input type="password" name="password" placeholder="Masukkan password" required 
                            class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 pl-11 text-white placeholder:text-text-secondary focus:outline-none focus:border-primary transition-colors">
                    </div>
                </div>
                <button class="w-full bg-primary hover:bg-primary-hover text-white font-bold py-3 rounded-lg transition-colors shadow-lg shadow-primary/20 mt-2">
                    Masuk
                </button>
            </form>
            <div class="mt-6 pt-6 border-t border-border-dark">
                <p class="text-text-secondary text-xs text-center">Demo Accounts:</p>
                <div class="flex flex-col gap-1 mt-2 text-xs text-center text-text-secondary">
                    <span>admin@example.com / 123456</span>
                    <span>dosen@example.com / 123456</span>
                    <span>mhs1@example.com / 123456</span>
                </div>
            </div>
        </div>
    </div>
    <?php layout("Login", ob_get_clean(), true); exit;
}

// Fallback redirect
if ($user) {
    switch($user['role']) {
        case 'admin':
            header("Location: admin.php"); break;
        case 'dosen':
            header("Location: dosen.php"); break;
        case 'mahasiswa':
            header("Location: mahasiswa.php"); break;
        default:
            header("Location: index.php?action=login");
    }
    exit;
}
