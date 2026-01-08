<?php
/**
 * ADMIN Panel
 * Semua halaman untuk role Admin
 */

require_once __DIR__ . "/layout.php";

$action = $_GET['action'] ?? 'home';
$user = current_user();

// Cek role
if (!$user || $user['role'] !== 'admin') {
    header("Location: index.php"); exit;
}

require_login();

// ============================================================
// DASHBOARD
// ============================================================
if ($action === 'home') {
    $totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalMhs = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='mahasiswa'")->fetchColumn();
    $totalDosen = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='dosen'")->fetchColumn();
    $totalKelas = (int)$pdo->query("SELECT COUNT(*) FROM kelas")->fetchColumn();
    $totalMK = (int)$pdo->query("SELECT COUNT(*) FROM mata_kuliah")->fetchColumn();
    $recentUsers = $pdo->query("SELECT id, name, email, role, nim, nidn FROM users ORDER BY id DESC LIMIT 5")->fetchAll();
    $todayAttendance = $pdo->query("SELECT COUNT(*) FROM absensi WHERE DATE(waktu_absen) = CURDATE()")->fetchColumn() ?: 0;
    
    ob_start(); ?>
    <div class="flex flex-col gap-8">
        <div class="flex flex-col gap-2">
            <h1 class="text-3xl font-black text-white">Selamat Datang, Admin 👋</h1>
            <p class="text-text-secondary">Kelola semua data sistem absensi dari sini.</p>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="flex flex-col gap-1 p-5 rounded-xl bg-surface-dark border border-border-dark">
                <div class="flex items-center justify-between">
                    <p class="text-text-secondary text-sm font-medium">Total Mahasiswa</p>
                    <span class="material-symbols-outlined text-blue-500 bg-blue-500/10 p-1.5 rounded-lg">school</span>
                </div>
                <p class="text-3xl font-bold text-white mt-2"><?php echo $totalMhs; ?></p>
                <p class="text-green-400 text-xs">+5% dari bulan lalu</p>
            </div>
            <div class="flex flex-col gap-1 p-5 rounded-xl bg-surface-dark border border-border-dark">
                <div class="flex items-center justify-between">
                    <p class="text-text-secondary text-sm font-medium">Total Dosen</p>
                    <span class="material-symbols-outlined text-purple-500 bg-purple-500/10 p-1.5 rounded-lg">person</span>
                </div>
                <p class="text-3xl font-bold text-white mt-2"><?php echo $totalDosen; ?></p>
            </div>
            <div class="flex flex-col gap-1 p-5 rounded-xl bg-surface-dark border border-border-dark">
                <div class="flex items-center justify-between">
                    <p class="text-text-secondary text-sm font-medium">Kehadiran Hari Ini</p>
                    <span class="material-symbols-outlined text-green-500 bg-green-500/10 p-1.5 rounded-lg">check_circle</span>
                </div>
                <p class="text-3xl font-bold text-white mt-2"><?php echo $todayAttendance; ?></p>
            </div>
            <div class="flex flex-col gap-1 p-5 rounded-xl bg-surface-dark border border-border-dark">
                <div class="flex items-center justify-between">
                    <p class="text-text-secondary text-sm font-medium">Total Kelas</p>
                    <span class="material-symbols-outlined text-amber-500 bg-amber-500/10 p-1.5 rounded-lg">class</span>
                </div>
                <p class="text-3xl font-bold text-white mt-2"><?php echo $totalKelas; ?></p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Recent Users -->
            <div class="lg:col-span-2 rounded-xl border border-border-dark bg-surface-dark overflow-hidden">
                <div class="flex items-center justify-between p-5 border-b border-border-dark">
                    <h3 class="text-white font-bold">Pengguna Terbaru</h3>
                    <a href="admin.php?action=admin_users" class="text-primary text-sm font-bold hover:underline">Lihat Semua</a>
                </div>
                <table class="w-full text-left text-sm">
                    <thead class="bg-background-dark/50 text-white uppercase font-medium text-xs">
                        <tr>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Email</th>
                            <th class="px-5 py-3">Role</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-dark">
                        <?php foreach($recentUsers as $ru): 
                            $roleClass = match($ru['role']) {
                                'admin' => 'bg-red-900/50 text-red-300',
                                'dosen' => 'bg-purple-900/50 text-purple-300',
                                default => 'bg-blue-900/50 text-blue-300'
                            };
                        ?>
                        <tr class="hover:bg-background-dark/30">
                            <td class="px-5 py-3 text-white font-medium"><?php echo h($ru['name']); ?></td>
                            <td class="px-5 py-3 text-text-secondary"><?php echo h($ru['email']); ?></td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium <?php echo $roleClass; ?>">
                                    <?php echo ucfirst($ru['role']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Quick Actions -->
            <div class="rounded-xl border border-border-dark bg-surface-dark p-5">
                <h3 class="text-white font-bold mb-4">Quick Actions</h3>
                <div class="flex flex-col gap-3">
                    <a href="admin.php?action=admin_users" class="flex items-center gap-3 p-3 rounded-lg bg-background-dark hover:bg-primary/20 transition-colors">
                        <span class="material-symbols-outlined text-primary">group</span>
                        <span class="text-white text-sm font-medium">Kelola Users</span>
                    </a>
                    <a href="admin.php?action=admin_kelas" class="flex items-center gap-3 p-3 rounded-lg bg-background-dark hover:bg-primary/20 transition-colors">
                        <span class="material-symbols-outlined text-green-400">class</span>
                        <span class="text-white text-sm font-medium">Kelola Kelas</span>
                    </a>
                    <a href="admin.php?action=admin_mk" class="flex items-center gap-3 p-3 rounded-lg bg-background-dark hover:bg-primary/20 transition-colors">
                        <span class="material-symbols-outlined text-purple-400">school</span>
                        <span class="text-white text-sm font-medium">Kelola Mata Kuliah</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php layout("Dashboard", ob_get_clean(), false, 'home', 'admin.php'); exit;
}

// ============================================================
// ADMIN USERS
// ============================================================
if ($action === 'admin_users') {
    $success = null;
    $error = null;
    
    // Handle DELETE user
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
        $deleteId = (int)$_POST['delete_id'];
        // Jangan hapus diri sendiri
        if ($deleteId === $user['id']) {
            $error = "Tidak dapat menghapus akun sendiri!";
        } else {
            try {
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$deleteId]);
                $success = "User berhasil dihapus!";
            } catch (Exception $e) {
                $error = "Gagal menghapus user!";
            }
        }
    }
    
    // Handle EDIT user
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
        $editId = (int)$_POST['edit_id'];
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'mahasiswa';
        $nim = trim($_POST['nim'] ?? '');
        $nidn = trim($_POST['nidn'] ?? '');
        
        if (!$name || !$email) {
            $error = "Nama dan Email wajib diisi!";
        } else {
            // Cek email duplikat (bukan milik user ini)
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $editId]);
            if ($stmt->fetch()) {
                $error = "Email sudah digunakan user lain!";
            } else {
                try {
                    if ($password) {
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, password=?, role=?, nim=?, nidn=? WHERE id=?");
                        $stmt->execute([$name, $email, $hashedPassword, $role, 
                            $role === 'mahasiswa' ? $nim : null,
                            $role === 'dosen' ? $nidn : null,
                            $editId]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, role=?, nim=?, nidn=? WHERE id=?");
                        $stmt->execute([$name, $email, $role, 
                            $role === 'mahasiswa' ? $nim : null,
                            $role === 'dosen' ? $nidn : null,
                            $editId]);
                    }
                    $success = "User berhasil diupdate!";
                } catch (Exception $e) {
                    $error = "Gagal mengupdate user!";
                }
            }
        }
    }
    
    // Handle ADD user
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'mahasiswa';
        $nim = trim($_POST['nim'] ?? '');
        $nidn = trim($_POST['nidn'] ?? '');
        
        if (!$name || !$email || !$password) {
            $error = "Nama, Email, dan Password wajib diisi!";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Format email tidak valid!";
        } elseif ($role === 'mahasiswa' && !$nim) {
            $error = "NIM wajib diisi untuk Mahasiswa!";
        } elseif ($role === 'dosen' && !$nidn) {
            $error = "NIDN wajib diisi untuk Dosen!";
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Email sudah terdaftar!";
            } else {
                try {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, nim, nidn) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $email, $hashedPassword, $role,
                        $role === 'mahasiswa' ? $nim : null,
                        $role === 'dosen' ? $nidn : null
                    ]);
                    $success = "User berhasil ditambahkan!";
                } catch (Exception $e) {
                    $error = "Gagal menambahkan user!";
                }
            }
        }
    }
    
    $users = $pdo->query("SELECT * FROM users ORDER BY role, name")->fetchAll();
    
    ob_start(); ?>
    <div class="flex flex-col gap-6">
        <div class="flex items-center gap-3">
            <a href="admin.php" class="text-text-secondary hover:text-white transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <h1 class="text-2xl font-bold text-white">Kelola Pengguna</h1>
        </div>
        
        <?php if ($success): ?>
        <div class="bg-green-900/30 border border-green-900 text-green-300 px-4 py-3 rounded-lg flex items-center gap-2">
            <span class="material-symbols-outlined">check_circle</span>
            <?php echo $success; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="bg-red-900/30 border border-red-900 text-red-300 px-4 py-3 rounded-lg flex items-center gap-2">
            <span class="material-symbols-outlined">error</span>
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <!-- Form Tambah User -->
        <div class="rounded-xl border border-border-dark bg-surface-dark p-5">
            <h3 class="text-white font-bold mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">person_add</span>
                Tambah User Baru
            </h3>
            <form method="post" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="flex flex-col gap-2">
                    <label class="text-text-secondary text-sm font-medium">Nama Lengkap*</label>
                    <input type="text" name="name" placeholder="Masukkan nama lengkap" required
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none transition-colors">
                </div>
                <div class="flex flex-col gap-2">
                    <label class="text-text-secondary text-sm font-medium">Email*</label>
                    <input type="email" name="email" placeholder="contoh@email.com" required
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none transition-colors">
                </div>
                <div class="flex flex-col gap-2">
                    <label class="text-text-secondary text-sm font-medium">Password*</label>
                    <input type="password" name="password" placeholder="Minimal 6 karakter" required minlength="6"
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none transition-colors">
                </div>
                <div class="flex flex-col gap-2">
                    <label class="text-text-secondary text-sm font-medium">Role*</label>
                    <select name="role" id="role-select" required
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none transition-colors">
                        <option value="mahasiswa">Mahasiswa</option>
                        <option value="dosen">Dosen</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div id="nim-field" class="flex flex-col gap-2">
                    <label class="text-text-secondary text-sm font-medium">NIM*</label>
                    <input type="text" name="nim" id="nim-input" placeholder="Nomor Induk Mahasiswa"
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none transition-colors">
                </div>
                <div id="nidn-field" class="flex flex-col gap-2 hidden">
                    <label class="text-text-secondary text-sm font-medium">NIDN*</label>
                    <input type="text" name="nidn" id="nidn-input" placeholder="Nomor Induk Dosen Nasional"
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none transition-colors">
                </div>
                <div class="flex items-end md:col-span-2 lg:col-span-3">
                    <button name="add_user" class="bg-primary hover:bg-primary-hover text-white px-6 py-3 rounded-lg font-bold flex items-center gap-2 transition-colors">
                        <span class="material-symbols-outlined">add</span>
                        Tambah User
                    </button>
                </div>
            </form>
        </div>
        
        <div class="rounded-xl border border-border-dark bg-surface-dark overflow-hidden">
            <div class="p-5 border-b border-border-dark flex items-center justify-between">
                <h3 class="text-white font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-blue-400">group</span>
                    Daftar Pengguna
                </h3>
                <span class="text-text-secondary text-sm"><?php echo count($users); ?> pengguna</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-background-dark/50 text-white uppercase font-medium text-xs">
                        <tr>
                            <th class="px-6 py-4">Nama</th>
                            <th class="px-6 py-4">Email</th>
                            <th class="px-6 py-4">Role</th>
                            <th class="px-6 py-4">NIM/NIDN</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-dark">
                        <?php foreach($users as $u): 
                            $roleClass = match($u['role']) {
                                'admin' => 'bg-red-900/50 text-red-300',
                                'dosen' => 'bg-purple-900/50 text-purple-300',
                                default => 'bg-blue-900/50 text-blue-300'
                            };
                        ?>
                        <tr class="hover:bg-background-dark/30 transition-colors">
                            <td class="px-6 py-4 text-white font-medium"><?php echo h($u['name']); ?></td>
                            <td class="px-6 py-4 text-text-secondary"><?php echo h($u['email']); ?></td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $roleClass; ?>">
                                    <?php echo ucfirst($u['role']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-text-secondary font-mono"><?php echo h($u['nim'] ?: $u['nidn'] ?: '-'); ?></td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <button onclick="openEditUserModal(<?php echo htmlspecialchars(json_encode($u)); ?>)" 
                                        class="p-2 rounded-lg bg-blue-500/20 text-blue-400 hover:bg-blue-500/30 transition-colors" title="Edit">
                                        <span class="material-symbols-outlined text-sm">edit</span>
                                    </button>
                                    <?php if ($u['id'] !== $user['id']): ?>
                                    <form method="post" class="inline" onsubmit="return confirm('Yakin ingin menghapus user ini?')">
                                        <input type="hidden" name="delete_id" value="<?php echo $u['id']; ?>">
                                        <button name="delete_user" class="p-2 rounded-lg bg-red-500/20 text-red-400 hover:bg-red-500/30 transition-colors" title="Hapus">
                                            <span class="material-symbols-outlined text-sm">delete</span>
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Edit User Modal -->
    <div id="editUserModal" class="fixed inset-0 bg-black/70 hidden items-center justify-center z-50 p-4">
        <div class="bg-surface-dark rounded-xl border border-border-dark w-full max-w-lg max-h-[90vh] overflow-y-auto">
            <div class="p-5 border-b border-border-dark flex items-center justify-between">
                <h3 class="text-white font-bold">Edit User</h3>
                <button onclick="closeEditUserModal()" class="text-text-secondary hover:text-white">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <form method="post" class="p-5 flex flex-col gap-4">
                <input type="hidden" name="edit_id" id="edit_user_id">
                <div class="flex flex-col gap-2">
                    <label class="text-text-secondary text-sm font-medium">Nama Lengkap*</label>
                    <input type="text" name="name" id="edit_user_name" required
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none">
                </div>
                <div class="flex flex-col gap-2">
                    <label class="text-text-secondary text-sm font-medium">Email*</label>
                    <input type="email" name="email" id="edit_user_email" required
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none">
                </div>
                <div class="flex flex-col gap-2">
                    <label class="text-text-secondary text-sm font-medium">Password (kosongkan jika tidak diubah)</label>
                    <input type="password" name="password" placeholder="Minimal 6 karakter"
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none">
                </div>
                <div class="flex flex-col gap-2">
                    <label class="text-text-secondary text-sm font-medium">Role*</label>
                    <select name="role" id="edit_user_role" required
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none">
                        <option value="mahasiswa">Mahasiswa</option>
                        <option value="dosen">Dosen</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div id="edit_nim_field" class="flex flex-col gap-2">
                    <label class="text-text-secondary text-sm font-medium">NIM</label>
                    <input type="text" name="nim" id="edit_user_nim"
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none">
                </div>
                <div id="edit_nidn_field" class="flex flex-col gap-2 hidden">
                    <label class="text-text-secondary text-sm font-medium">NIDN</label>
                    <input type="text" name="nidn" id="edit_user_nidn"
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none">
                </div>
                <button name="edit_user" class="bg-primary hover:bg-primary-hover text-white px-6 py-3 rounded-lg font-bold transition-colors">
                    Simpan Perubahan
                </button>
            </form>
        </div>
    </div>
    
    <script>
    // Add form role toggle
    document.getElementById('role-select').addEventListener('change', function() {
        const nimField = document.getElementById('nim-field');
        const nidnField = document.getElementById('nidn-field');
        const nimInput = document.getElementById('nim-input');
        const nidnInput = document.getElementById('nidn-input');
        
        if (this.value === 'mahasiswa') {
            nimField.classList.remove('hidden');
            nidnField.classList.add('hidden');
            nimInput.required = true;
            nidnInput.required = false;
            nidnInput.value = '';
        } else if (this.value === 'dosen') {
            nimField.classList.add('hidden');
            nidnField.classList.remove('hidden');
            nimInput.required = false;
            nidnInput.required = true;
            nimInput.value = '';
        } else {
            nimField.classList.add('hidden');
            nidnField.classList.add('hidden');
            nimInput.required = false;
            nidnInput.required = false;
            nimInput.value = '';
            nidnInput.value = '';
        }
    });
    
    // Edit modal functions
    function openEditUserModal(user) {
        document.getElementById('edit_user_id').value = user.id;
        document.getElementById('edit_user_name').value = user.name;
        document.getElementById('edit_user_email').value = user.email;
        document.getElementById('edit_user_role').value = user.role;
        document.getElementById('edit_user_nim').value = user.nim || '';
        document.getElementById('edit_user_nidn').value = user.nidn || '';
        
        // Toggle NIM/NIDN fields
        const nimField = document.getElementById('edit_nim_field');
        const nidnField = document.getElementById('edit_nidn_field');
        if (user.role === 'mahasiswa') {
            nimField.classList.remove('hidden');
            nidnField.classList.add('hidden');
        } else if (user.role === 'dosen') {
            nimField.classList.add('hidden');
            nidnField.classList.remove('hidden');
        } else {
            nimField.classList.add('hidden');
            nidnField.classList.add('hidden');
        }
        
        document.getElementById('editUserModal').classList.remove('hidden');
        document.getElementById('editUserModal').classList.add('flex');
    }
    
    function closeEditUserModal() {
        document.getElementById('editUserModal').classList.add('hidden');
        document.getElementById('editUserModal').classList.remove('flex');
    }
    
    // Edit form role toggle
    document.getElementById('edit_user_role').addEventListener('change', function() {
        const nimField = document.getElementById('edit_nim_field');
        const nidnField = document.getElementById('edit_nidn_field');
        
        if (this.value === 'mahasiswa') {
            nimField.classList.remove('hidden');
            nidnField.classList.add('hidden');
        } else if (this.value === 'dosen') {
            nimField.classList.add('hidden');
            nidnField.classList.remove('hidden');
        } else {
            nimField.classList.add('hidden');
            nidnField.classList.add('hidden');
        }
    });
    
    // Close modal on outside click
    document.getElementById('editUserModal').addEventListener('click', function(e) {
        if (e.target === this) closeEditUserModal();
    });
    </script>
    <?php layout("Admin - Pengguna", ob_get_clean(), false, 'admin_users', 'admin.php'); exit;
}

// ============================================================
// ADMIN KELAS
// ============================================================
if ($action === 'admin_kelas') {
    $success = null;
    $error = null;
    
    // Handle DELETE
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_kelas'])) {
        $deleteId = (int)$_POST['delete_id'];
        try {
            $pdo->prepare("DELETE FROM kelas WHERE id_kelas = ?")->execute([$deleteId]);
            $success = "Kelas berhasil dihapus!";
        } catch (Exception $e) {
            $error = "Gagal menghapus kelas! Mungkin masih digunakan.";
        }
    }
    
    // Handle EDIT
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_kelas'])) {
        $editId = (int)$_POST['edit_id'];
        $nama = trim($_POST['nama_kelas'] ?? '');
        if ($nama) {
            try {
                $pdo->prepare("UPDATE kelas SET nama_kelas = ? WHERE id_kelas = ?")->execute([$nama, $editId]);
                $success = "Kelas berhasil diupdate!";
            } catch (Exception $e) {
                $error = "Gagal mengupdate kelas!";
            }
        }
    }
    
    // Handle ADD
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_kelas'])) {
        $nama = trim($_POST['nama_kelas'] ?? '');
        if ($nama) {
            try {
                $pdo->prepare("INSERT INTO kelas(nama_kelas) VALUES(?)")->execute([$nama]);
                $success = "Kelas berhasil ditambahkan!";
            } catch (Exception $e) {
                $error = "Gagal menambahkan kelas.";
            }
        }
    }
    
    $kelas = $pdo->query("SELECT * FROM kelas ORDER BY nama_kelas")->fetchAll();
    
    ob_start(); ?>
    <div class="flex flex-col gap-6">
        <div class="flex items-center gap-3">
            <a href="admin.php" class="text-text-secondary hover:text-white transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <h1 class="text-2xl font-bold text-white">Kelola Kelas</h1>
        </div>
        
        <?php if ($success): ?>
        <div class="bg-green-900/30 border border-green-900 text-green-300 px-4 py-3 rounded-lg flex items-center gap-2">
            <span class="material-symbols-outlined">check_circle</span>
            <?php echo $success; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="bg-red-900/30 border border-red-900 text-red-300 px-4 py-3 rounded-lg flex items-center gap-2">
            <span class="material-symbols-outlined">error</span>
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <!-- Form Tambah Kelas -->
        <div class="rounded-xl border border-border-dark bg-surface-dark p-5">
            <h3 class="text-white font-bold mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-green-400">add_circle</span>
                Tambah Kelas Baru
            </h3>
            <form method="post" class="flex gap-4 flex-wrap">
                <input type="text" name="nama_kelas" placeholder="Nama Kelas (contoh: TI-2A)" required
                    class="flex-1 min-w-64 bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none">
                <button name="add_kelas" class="bg-primary hover:bg-primary-hover text-white px-6 py-3 rounded-lg font-bold flex items-center gap-2 transition-colors">
                    <span class="material-symbols-outlined">add</span>
                    Tambah
                </button>
            </form>
        </div>
        
        <div class="rounded-xl border border-border-dark bg-surface-dark overflow-hidden">
            <div class="p-5 border-b border-border-dark flex items-center justify-between">
                <h3 class="text-white font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-amber-400">class</span>
                    Daftar Kelas
                </h3>
                <span class="text-text-secondary text-sm"><?php echo count($kelas); ?> kelas</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-background-dark/50 text-white uppercase font-medium text-xs">
                        <tr>
                            <th class="px-6 py-4">ID</th>
                            <th class="px-6 py-4">Nama Kelas</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-dark">
                        <?php foreach($kelas as $k): ?>
                        <tr class="hover:bg-background-dark/30 transition-colors">
                            <td class="px-6 py-4 text-text-secondary"><?php echo $k['id_kelas']; ?></td>
                            <td class="px-6 py-4 text-white font-medium"><?php echo h($k['nama_kelas']); ?></td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <button onclick="openEditKelasModal(<?php echo $k['id_kelas']; ?>, '<?php echo h($k['nama_kelas']); ?>')" 
                                        class="p-2 rounded-lg bg-blue-500/20 text-blue-400 hover:bg-blue-500/30 transition-colors" title="Edit">
                                        <span class="material-symbols-outlined text-sm">edit</span>
                                    </button>
                                    <form method="post" class="inline" onsubmit="return confirm('Yakin ingin menghapus kelas ini?')">
                                        <input type="hidden" name="delete_id" value="<?php echo $k['id_kelas']; ?>">
                                        <button name="delete_kelas" class="p-2 rounded-lg bg-red-500/20 text-red-400 hover:bg-red-500/30 transition-colors" title="Hapus">
                                            <span class="material-symbols-outlined text-sm">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Edit Kelas Modal -->
    <div id="editKelasModal" class="fixed inset-0 bg-black/70 hidden items-center justify-center z-50 p-4">
        <div class="bg-surface-dark rounded-xl border border-border-dark w-full max-w-md">
            <div class="p-5 border-b border-border-dark flex items-center justify-between">
                <h3 class="text-white font-bold">Edit Kelas</h3>
                <button onclick="closeEditKelasModal()" class="text-text-secondary hover:text-white">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <form method="post" class="p-5 flex flex-col gap-4">
                <input type="hidden" name="edit_id" id="edit_kelas_id">
                <div class="flex flex-col gap-2">
                    <label class="text-text-secondary text-sm font-medium">Nama Kelas*</label>
                    <input type="text" name="nama_kelas" id="edit_kelas_nama" required
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none">
                </div>
                <button name="edit_kelas" class="bg-primary hover:bg-primary-hover text-white px-6 py-3 rounded-lg font-bold transition-colors">
                    Simpan Perubahan
                </button>
            </form>
        </div>
    </div>
    
    <script>
    function openEditKelasModal(id, nama) {
        document.getElementById('edit_kelas_id').value = id;
        document.getElementById('edit_kelas_nama').value = nama;
        document.getElementById('editKelasModal').classList.remove('hidden');
        document.getElementById('editKelasModal').classList.add('flex');
    }
    
    function closeEditKelasModal() {
        document.getElementById('editKelasModal').classList.add('hidden');
        document.getElementById('editKelasModal').classList.remove('flex');
    }
    
    document.getElementById('editKelasModal').addEventListener('click', function(e) {
        if (e.target === this) closeEditKelasModal();
    });
    </script>
    <?php layout("Admin - Kelas", ob_get_clean(), false, 'admin_kelas', 'admin.php'); exit;
}

// ============================================================
// ADMIN MATA KULIAH
// ============================================================
if ($action === 'admin_mk') {
    $success = null;
    $error = null;
    
    // Handle DELETE
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_mk'])) {
        $deleteId = (int)$_POST['delete_id'];
        try {
            $pdo->prepare("DELETE FROM mata_kuliah WHERE id_mk = ?")->execute([$deleteId]);
            $success = "Mata kuliah berhasil dihapus!";
        } catch (Exception $e) {
            $error = "Gagal menghapus mata kuliah! Mungkin masih digunakan.";
        }
    }
    
    // Handle EDIT
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_mk'])) {
        $editId = (int)$_POST['edit_id'];
        $kode = trim($_POST['kode_mk'] ?? '');
        $nama = trim($_POST['nama_mk'] ?? '');
        $sks = (int)($_POST['sks'] ?? 3);
        if ($kode && $nama) {
            try {
                $pdo->prepare("UPDATE mata_kuliah SET kode_mk=?, nama_mk=?, sks=? WHERE id_mk=?")->execute([$kode, $nama, $sks, $editId]);
                $success = "Mata kuliah berhasil diupdate!";
            } catch (Exception $e) {
                $error = "Gagal mengupdate mata kuliah!";
            }
        }
    }
    
    // Handle ADD
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_mk'])) {
        $kode = trim($_POST['kode_mk'] ?? '');
        $nama = trim($_POST['nama_mk'] ?? '');
        $sks = (int)($_POST['sks'] ?? 3);
        if ($kode && $nama) {
            try {
                $pdo->prepare("INSERT INTO mata_kuliah(kode_mk, nama_mk, sks) VALUES(?,?,?)")->execute([$kode, $nama, $sks]);
                $success = "Mata kuliah berhasil ditambahkan!";
            } catch (Exception $e) {
                $error = "Gagal menambahkan mata kuliah.";
            }
        }
    }
    
    $mk = $pdo->query("SELECT * FROM mata_kuliah ORDER BY kode_mk")->fetchAll();
    
    ob_start(); ?>
    <div class="flex flex-col gap-6">
        <div class="flex items-center gap-3">
            <a href="admin.php" class="text-text-secondary hover:text-white transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <h1 class="text-2xl font-bold text-white">Kelola Mata Kuliah</h1>
        </div>
        
        <?php if ($success): ?>
        <div class="bg-green-900/30 border border-green-900 text-green-300 px-4 py-3 rounded-lg flex items-center gap-2">
            <span class="material-symbols-outlined">check_circle</span>
            <?php echo $success; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="bg-red-900/30 border border-red-900 text-red-300 px-4 py-3 rounded-lg flex items-center gap-2">
            <span class="material-symbols-outlined">error</span>
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <!-- Form Tambah MK -->
        <div class="rounded-xl border border-border-dark bg-surface-dark p-5">
            <h3 class="text-white font-bold mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-purple-400">add_circle</span>
                Tambah Mata Kuliah Baru
            </h3>
            <form method="post" class="flex gap-4 flex-wrap">
                <input type="text" name="kode_mk" placeholder="Kode MK" required 
                    class="w-32 bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none">
                <input type="text" name="nama_mk" placeholder="Nama Mata Kuliah" required 
                    class="flex-1 min-w-48 bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none">
                <input type="number" name="sks" placeholder="SKS" value="3" min="1" max="6" 
                    class="w-20 bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none">
                <button name="add_mk" class="bg-primary hover:bg-primary-hover text-white px-6 py-3 rounded-lg font-bold flex items-center gap-2 transition-colors">
                    <span class="material-symbols-outlined">add</span>
                    Tambah
                </button>
            </form>
        </div>
        
        <div class="rounded-xl border border-border-dark bg-surface-dark overflow-hidden">
            <div class="p-5 border-b border-border-dark flex items-center justify-between">
                <h3 class="text-white font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-purple-400">school</span>
                    Daftar Mata Kuliah
                </h3>
                <span class="text-text-secondary text-sm"><?php echo count($mk); ?> mata kuliah</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-background-dark/50 text-white uppercase font-medium text-xs">
                        <tr>
                            <th class="px-6 py-4">Kode</th>
                            <th class="px-6 py-4">Nama</th>
                            <th class="px-6 py-4">SKS</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-dark">
                        <?php foreach($mk as $m): ?>
                        <tr class="hover:bg-background-dark/30 transition-colors">
                            <td class="px-6 py-4 font-mono text-primary"><?php echo h($m['kode_mk']); ?></td>
                            <td class="px-6 py-4 text-white font-medium"><?php echo h($m['nama_mk']); ?></td>
                            <td class="px-6 py-4 text-text-secondary"><?php echo $m['sks']; ?></td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <button onclick="openEditMKModal(<?php echo htmlspecialchars(json_encode($m)); ?>)" 
                                        class="p-2 rounded-lg bg-blue-500/20 text-blue-400 hover:bg-blue-500/30 transition-colors" title="Edit">
                                        <span class="material-symbols-outlined text-sm">edit</span>
                                    </button>
                                    <form method="post" class="inline" onsubmit="return confirm('Yakin ingin menghapus mata kuliah ini?')">
                                        <input type="hidden" name="delete_id" value="<?php echo $m['id_mk']; ?>">
                                        <button name="delete_mk" class="p-2 rounded-lg bg-red-500/20 text-red-400 hover:bg-red-500/30 transition-colors" title="Hapus">
                                            <span class="material-symbols-outlined text-sm">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Edit MK Modal -->
    <div id="editMKModal" class="fixed inset-0 bg-black/70 hidden items-center justify-center z-50 p-4">
        <div class="bg-surface-dark rounded-xl border border-border-dark w-full max-w-md">
            <div class="p-5 border-b border-border-dark flex items-center justify-between">
                <h3 class="text-white font-bold">Edit Mata Kuliah</h3>
                <button onclick="closeEditMKModal()" class="text-text-secondary hover:text-white">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <form method="post" class="p-5 flex flex-col gap-4">
                <input type="hidden" name="edit_id" id="edit_mk_id">
                <div class="flex flex-col gap-2">
                    <label class="text-text-secondary text-sm font-medium">Kode MK*</label>
                    <input type="text" name="kode_mk" id="edit_mk_kode" required
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none">
                </div>
                <div class="flex flex-col gap-2">
                    <label class="text-text-secondary text-sm font-medium">Nama Mata Kuliah*</label>
                    <input type="text" name="nama_mk" id="edit_mk_nama" required
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none">
                </div>
                <div class="flex flex-col gap-2">
                    <label class="text-text-secondary text-sm font-medium">SKS</label>
                    <input type="number" name="sks" id="edit_mk_sks" min="1" max="6"
                        class="bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:border-primary focus:outline-none">
                </div>
                <button name="edit_mk" class="bg-primary hover:bg-primary-hover text-white px-6 py-3 rounded-lg font-bold transition-colors">
                    Simpan Perubahan
                </button>
            </form>
        </div>
    </div>
    
    <script>
    function openEditMKModal(mk) {
        document.getElementById('edit_mk_id').value = mk.id_mk;
        document.getElementById('edit_mk_kode').value = mk.kode_mk;
        document.getElementById('edit_mk_nama').value = mk.nama_mk;
        document.getElementById('edit_mk_sks').value = mk.sks;
        document.getElementById('editMKModal').classList.remove('hidden');
        document.getElementById('editMKModal').classList.add('flex');
    }
    
    function closeEditMKModal() {
        document.getElementById('editMKModal').classList.add('hidden');
        document.getElementById('editMKModal').classList.remove('flex');
    }
    
    document.getElementById('editMKModal').addEventListener('click', function(e) {
        if (e.target === this) closeEditMKModal();
    });
    </script>
    <?php layout("Admin - Mata Kuliah", ob_get_clean(), false, 'admin_mk', 'admin.php'); exit;
}

// 404
ob_start(); ?>
<div class="rounded-xl border border-border-dark bg-surface-dark p-12 text-center">
    <span class="material-symbols-outlined text-6xl text-text-secondary mb-4">error</span>
    <h2 class="text-xl font-bold text-white mb-2">Halaman Tidak Ditemukan</h2>
    <a href="admin.php" class="inline-block bg-primary hover:bg-primary-hover text-white px-6 py-3 rounded-lg font-bold mt-4">Kembali ke Dashboard</a>
</div>
<?php layout("404 - Not Found", ob_get_clean(), false, '', 'admin.php');
