<?php
require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/helpers.php";

$action = $_GET['action'] ?? 'home';
$user = current_user();

function layout($title, $content){
  $isDark = isset($_COOKIE['theme']) && $_COOKIE['theme']==='dark';
  ?><!doctype html>
  <html lang="id" class="<?php echo $isDark?'dark':''; ?>">
  <head>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?php echo h($title); ?></title>
    <link rel="stylesheet" href="assets/style.css">
    <script>
      try{ if(localStorage.getItem('theme')==='dark'){ document.documentElement.classList.add('dark'); } }catch(e){}
      function toggleTheme(){
        const c=document.documentElement.classList.toggle('dark');
        try{ localStorage.setItem('theme', document.documentElement.classList.contains('dark')?'dark':'light'); }catch(e){}
        document.cookie='theme='+(document.documentElement.classList.contains('dark')?'dark':'light')+';path=/';
      }
    </script>
  </head>
  <body>
    <header>
      <div class="wrap">
        <div class="brand"><div class="logo">📚</div><div><div class="title">Sistem Kehadiran</div><div class="muted">Fun + elegan · QR-only</div></div></div>
        <div class="right">
          <?php if(isset($_SESSION['user'])){ $u=$_SESSION['user']; ?>
            <span class="muted" style="color:#fff"><?php echo h($u['name']); ?> <span class="badge" style="background:rgba(255,255,255,.2);color:#fff"><?php echo h($u['role']); ?></span></span>
            <a class="btn dan" href="auth.php?action=logout">Logout</a>
          <?php } ?>
          <button class="theme-toggle" onclick="toggleTheme()">🌓</button>
        </div>
      </div>
    </header>
    <div class="container">
      <?php echo $content; ?>
    </div>
    <footer>Mode absen QR-only · © 2025</footer>
  </body></html><?php
}

// ---------- Login page ----------
if ($action === 'login'){
  $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
  ob_start(); ?>
  <div class="card" style="max-width:420px;margin:24px auto">
    <h2>Login</h2>
    <?php if($flash) echo "<p style='color:#ef4444'>".h($flash)."</p>"; ?>
    <form method="post" action="auth.php?action=do_login" class="grid">
      <div>
        <label>Email</label>
        <input type="email" name="email" required>
      </div>
      <div>
        <label>Password</label>
        <input type="password" name="password" required>
      </div>
      <button class="btn">Masuk</button>
    </form>
    <p class="muted">Akun dibuat oleh Admin. Contoh: admin@example.com / 123456, dosen@example.com / 123456, mhs1@example.com / 123456</p>
  </div>
  <?php layout("Login", ob_get_clean()); exit;
}

require_login();

// ---------- Dashboard ----------
if ($action === 'home'){
  ob_start(); ?>
    <div class="card">
      <h2>Halo, <?php echo h($user['name']); ?> 👋</h2>
      <?php if($user['role']==='dosen'): ?>
        <div class="grid grid-3">
          <a class="btn" href="index.php?action=open_session">Buka Sesi Pertemuan</a>
          <a class="btn sec" href="index.php?action=list_pertemuan">Daftar Pertemuan</a>
          <a class="btn" href="index.php?action=dosen_enroll">Enroll Mahasiswa</a>
        </div>
      <?php elseif($user['role']==='mahasiswa'): ?>
        <div class="grid grid-2">
          <a class="btn" href="index.php?action=riwayat_saya">Riwayat Kehadiran Saya</a>
        </div>
      <?php else: ?>
        <div class="grid grid-3">
          <a class="btn" href="index.php?action=admin_users">Kelola Pengguna</a>
          <a class="btn" href="index.php?action=admin_mahasiswa">Kelola Mahasiswa</a>
          <a class="btn" href="index.php?action=admin_dosen">Kelola Dosen</a>
          <a class="btn" href="index.php?action=admin_kelas">Kelola Kelas</a>
          <a class="btn" href="index.php?action=admin_mk">Kelola Mata Kuliah</a>
          <a class="btn" href="index.php?action=admin_kelas_mk">Kelas-MK & Pengampu</a>
          <a class="btn" href="index.php?action=admin_enroll">Enroll Mahasiswa</a>
        </div>
      <?php endif; ?>
    </div>
  <?php layout("Dashboard", ob_get_clean()); exit;
}

// ---------- Dosen: Buka Sesi (30s rotate, no late) ----------
if ($action === 'open_session' && $user['role']==='dosen'){
  $stmt = $pdo->prepare("SELECT * FROM kelas_mk WHERE id_dosen = ? LIMIT 1");
  $stmt->execute([$user['id']]); $km = $stmt->fetch();
  if(!$km){ layout("Buka Sesi","<div class='card'>Dosen belum punya kelas-mk terdaftar.</div>"); exit; }

  if ($_SERVER['REQUEST_METHOD']==='POST'){
    $pertemuan_ke = (int)($_POST['pertemuan_ke'] ?? 1);
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $mulai = $_POST['mulai'] ?? date('Y-m-d H:i:s');
    $selesai = $_POST['selesai'] ?? date('Y-m-d H:i:s', time()+3600);
    $kode = random_code(6);
    $secret = bin2hex(random_bytes(8));
    $interval = (int)($_POST['rot_interval'] ?? 30);
    $stmt = $pdo->prepare("INSERT INTO pertemuan(id_kelas_mk,pertemuan_ke,tanggal,kode_sesi,mulai,selesai,status_sesi,rotate_secret,rotate_interval_sec) 
                           VALUES(?,?,?,?,?,'dibuka',?,?,?)");
    try { $stmt->execute([$km['id_kelas_mk'],$pertemuan_ke,$tanggal,$kode,$mulai,$selesai,$secret,$interval]); header("Location: index.php?action=list_pertemuan"); exit; }
    catch(Exception $e){ $err = "Gagal membuka sesi: ".h($e->getMessage()); }
  }
  ob_start(); ?>
  <div class="card">
    <h3>Buka Sesi Pertemuan</h3>
    <?php if(isset($err)) echo "<p style='color:#ef4444'>$err</p>"; ?>
    <form method="post" class="grid grid-2">
      <div><label>Pertemuan ke</label><input type="number" name="pertemuan_ke" min="1" value="1" required></div>
      <div><label>Tanggal</label><input type="date" name="tanggal" value="<?php echo h(today_date()); ?>" required></div>
      <div><label>Mulai</label><input type="datetime-local" name="mulai" required></div>
      <div><label>Selesai</label><input type="datetime-local" name="selesai" required></div>
      <div><label>Interval Rotasi QR (detik)</label><input type="number" name="rot_interval" min="5" value="30"></div>
      <div><label>&nbsp;</label><button class="btn">Buka Sesi</button></div>
    </form>
    <p class="muted">Selama sesi berstatus <b>dibuka</b>, setiap scan = <b>Hadir</b>. Saat <b>Tutup</b>, sisa otomatis <b>Alpha</b>.</p>
  </div>
  <?php layout("Buka Sesi", ob_get_clean()); exit;
}

// ---------- Dosen: Daftar Pertemuan ----------
if ($action === 'list_pertemuan' && $user['role']==='dosen'){
  $stmt = $pdo->prepare("SELECT * FROM kelas_mk WHERE id_dosen = ? LIMIT 1");
  $stmt->execute([$user['id']]); $km = $stmt->fetch();
  $stmt = $pdo->prepare("SELECT * FROM pertemuan WHERE id_kelas_mk = ? ORDER BY pertemuan_ke");
  $stmt->execute([$km['id_kelas_mk']]); $rows = $stmt->fetchAll();
  ob_start(); ?>
  <div class="card">
    <div class="flex" style="justify-content:space-between">
      <h3>Daftar Pertemuan</h3>
      <a class="btn" href="index.php?action=open_session">Buka Sesi</a>
    </div>
    <div class="card">
      <table>
        <tr><th>Ke</th><th>Tanggal</th><th>Kode</th><th>Mulai</th><th>Selesai</th><th>Status</th><th>QR</th><th>Aksi</th></tr>
        <?php foreach($rows as $r): 
          $bucket=time_bucket($r['rotate_interval_sec']); 
          $tok=hmac_token($r['rotate_secret']??'',$r['kode_sesi'],$bucket);
          $qrLink='index.php?action=absen_qr&kode='.urlencode($r['kode_sesi']).'&t='.$bucket.'&tok='.$tok;
          $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
if ($host === 'localhost' || $host === '192.168.1.2') {
    $ip = getHostByName(getHostName()); // coba IP LAN (contoh 192.168.x.x)
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        // pertahankan port kalau ada (mis. :8080)
        $port = '8080';
        if (strpos($host, ':') !== false) { $port = substr($host, strpos($host, ':')); }
        $host = $ip . $port;
    }
}
$base = $scheme . rtrim($host, '/') . rtrim(dirname($_SERVER['PHP_SELF']), '/') . '/';
$absUrl = $base . $qrLink;

          $qrImg='https://chart.googleapis.com/chart?cht=qr&chs=160x160&chl='.urlencode($absUrl); ?>
          <tr>
            <td><?php echo h($r['pertemuan_ke']); ?></td>
            <td><?php echo h($r['tanggal']); ?></td>
            <td><code><?php echo h($r['kode_sesi']); ?></code></td>
            <td><?php echo h($r['mulai']); ?></td>
            <td><?php echo h($r['selesai']); ?></td>
            <td><span class="badge"><?php echo h($r['status_sesi']); ?></span></td>
            <td>
          <td>
  <div id="qr-<?php echo (int)$r['id_pertemuan']; ?>" style="width:160px;height:160px"></div>
  <div class="muted" id="cd-<?php echo (int)$r['id_pertemuan']; ?>">--s</div>
  <script>
    (function(){
      // gambar QR lokal (tanpa Google Chart)
      var absUrl = "<?php echo $absUrl; ?>";
      new QRCode(document.getElementById("qr-<?php echo (int)$r['id_pertemuan']; ?>"), {
        text: absUrl, width: 160, height: 160, correctLevel: QRCode.CorrectLevel.M
      });

      // countdown sinkron lokal ke interval
      var interval = <?php echo (int)$r['rotate_interval_sec']; ?>;
      var el = document.getElementById("cd-<?php echo (int)$r['id_pertemuan']; ?>");
      function upd(){
        var now = Math.floor(Date.now()/1000);
        var remain = interval - (now % interval);
        el.textContent = remain + 's';
      }
      upd(); setInterval(upd, 1000);
    })();
  </script>
</td>


            <td class="flex">
              <a class="btn sec" href="index.php?action=lihat_absen&id=<?php echo $r['id_pertemuan']; ?>">Daftar Hadir</a>
              <a class="btn" href="index.php?action=show_qr&id=<?php echo $r['id_pertemuan']; ?>">Tampilkan QR</a>
              <?php if($r['status_sesi']==='dibuka'): ?>
                <a class="btn dan" href="index.php?action=tutup_sesi&id=<?php echo $r['id_pertemuan']; ?>">Tutup</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
    <p class="muted">Gunakan <b>Tampilkan QR</b> saat di kelas. Saat <b>Tutup</b>, sisa yang belum scan akan di-mark <b>Alpha</b>.</p>
  </div>
  <?php layout("Daftar Pertemuan", ob_get_clean()); exit;
}

// ---------- Dosen: Tampilkan QR besar (auto-rotate) ----------
if ($action === 'show_qr' && $user['role']==='dosen'){
  $id=(int)($_GET['id'] ?? 0);
  $p=$pdo->prepare("SELECT * FROM pertemuan WHERE id_pertemuan=?"); $p->execute([$id]); $per=$p->fetch();
  if(!$per){ layout("QR","<div class='card'>Pertemuan tidak ditemukan.</div>"); exit; }
  $bucket=time_bucket($per['rotate_interval_sec']); $tok=hmac_token($per['rotate_secret']??'',$per['kode_sesi'],$bucket);
  $qrLink = 'index.php?action=absen_qr&kode='.urlencode($per['kode_sesi']).'&t='.$bucket.'&tok='.$tok;
  $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
if ($host === 'localhost' || $host === '192.168.1.2') {
    $ip = getHostByName(getHostName()); // coba IP LAN (contoh 192.168.x.x)
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        // pertahankan port kalau ada (mis. :8080)
        $port = '8080';
        if (strpos($host, ':') !== false) { $port = substr($host, strpos($host, ':')); }
        $host = $ip . $port;
    }
}
$base = $scheme . rtrim($host, '/') . rtrim(dirname($_SERVER['PHP_SELF']), '/') . '/';
$absUrl = $base . $qrLink;
  ob_start(); ?>
  <div class="card center">
  <h3>QR Absen • Kode: <code><?php echo h($per['kode_sesi']); ?></code></h3>
  <p class="muted">QR berganti otomatis setiap <?php echo (int)$per['rotate_interval_sec']; ?> detik.</p>

  <div class="qr-wrap">
    <div id="countdown" class="qr-timer big">--s</div>
    <div id="qrbig" style="width:360px;height:360px"></div>
  </div>


  <p class="muted" id="qrurl"></p>
  <a class="btn" href="index.php?action=list_pertemuan">Kembali</a>
</div>

<script>
  const interval = Math.max(5, <?php echo (int)$per['rotate_interval_sec']; ?>);
  const cdEl = document.getElementById('countdown');

  // render pertama + setiap rotasi
  async function refreshQR(){
    const r = await fetch('index.php?action=qr_payload&id=<?php echo (int)$per['id_pertemuan']; ?>');
    const d = await r.json();

    const el = document.getElementById('qrbig');
    el.innerHTML = '';
    new QRCode(el, { text: d.absUrl, width: 360, height: 360, correctLevel: QRCode.CorrectLevel.M });

    document.getElementById('qrurl').textContent = d.absUrl;
    // reset countdown penuh tiap kali QR baru
    remain = interval;
    cdEl.textContent = remain + 's';
  }

  // timer 1-detik
  let remain = interval;
  setInterval(() => {
    remain -= 1;
    if (remain <= 0) remain = interval;      // visual loop
    cdEl.textContent = remain + 's';
  }, 1000);

  // rotasi token
  refreshQR();
  setInterval(refreshQR, interval * 1000);
</script>


  <?php layout("QR Absen", ob_get_clean()); exit;
}

// ---------- Dosen: QR payload JSON ----------
if ($action === 'qr_payload' && $user['role']==='dosen'){
  header('Content-Type: application/json');
  $id=(int)($_GET['id'] ?? 0);
  $p=$pdo->prepare("SELECT * FROM pertemuan WHERE id_pertemuan=?"); $p->execute([$id]); $per=$p->fetch();
  if(!$per){ echo json_encode(['error'=>'not_found']); exit; }
  $bucket=time_bucket($per['rotate_interval_sec']); $tok=hmac_token($per['rotate_secret']??'',$per['kode_sesi'],$bucket);
  $qrLink = 'index.php?action=absen_qr&kode='.urlencode($per['kode_sesi']).'&t='.$bucket.'&tok='.$tok;
  $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
if ($host === 'localhost' || $host === '192.168.1.2') {
    $ip = getHostByName(getHostName()); // coba IP LAN (contoh 192.168.x.x)
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        // pertahankan port kalau ada (mis. :8080)
        $port = '8080';
        if (strpos($host, ':') !== false) { $port = substr($host, strpos($host, ':')); }
        $host = $ip . $port;
    }
}
$base = $scheme . rtrim($host, '/') . rtrim(dirname($_SERVER['PHP_SELF']), '/') . '/';
$absUrl = $base . $qrLink;
  echo json_encode(['absUrl'=>$absUrl]); exit;
}

// ---------- Dosen: Tutup Sesi => auto Alpha ----------
if ($action === 'tutup_sesi' && $user['role']==='dosen'){
  $id=(int)($_GET['id'] ?? 0);
  $pdo->prepare("UPDATE pertemuan SET status_sesi='ditutup' WHERE id_pertemuan=?")->execute([$id]);
  $km = $pdo->prepare("SELECT id_kelas_mk FROM pertemuan WHERE id_pertemuan=?"); $km->execute([$id]); $kmid = $km->fetch()['id_kelas_mk'] ?? null;
  if($kmid){
    $mhs = $pdo->prepare("SELECT id_mhs FROM kelas_mk_mahasiswa WHERE id_kelas_mk=?"); $mhs->execute([$kmid]); $list=$mhs->fetchAll();
    foreach($list as $row){
      $id_mhs = $row['id_mhs'];
      $cek = $pdo->prepare("SELECT 1 FROM absensi WHERE id_pertemuan=? AND id_mhs=?"); $cek->execute([$id,$id_mhs]);
      if(!$cek->fetch()){
        $ins = $pdo->prepare("INSERT INTO absensi(id_pertemuan,id_mhs,waktu_absen,status,catatan) VALUES(?,?,?,?,?)");
        $ins->execute([$id,$id_mhs,now_str(),'Alpha','auto saat sesi ditutup']);
      }
    }
  }
  header("Location: index.php?action=list_pertemuan"); exit;
}

// ---------- Dosen: Daftar Hadir / Koreksi ----------
if ($action === 'lihat_absen' && $user['role']==='dosen'){
  $id=(int)($_GET['id'] ?? 0);
  $p=$pdo->prepare("SELECT * FROM pertemuan WHERE id_pertemuan=?"); $p->execute([$id]); $per=$p->fetch();
  if(!$per){ layout("Daftar Hadir","<div class='card'>Pertemuan tidak ditemukan.</div>"); exit; }
  if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['update_status'])){
    foreach($_POST['status'] as $id_absen=>$status){
      $catatan = $_POST['catatan'][$id_absen] ?? null;
      $upd = $pdo->prepare("UPDATE absensi SET status=?, catatan=? WHERE id_absen=?"); $upd->execute([$status,$catatan,$id_absen]);
    }
  }
  $stmt=$pdo->prepare("SELECT a.*, u.name, u.nim FROM absensi a JOIN users u ON u.id=a.id_mhs WHERE a.id_pertemuan=? ORDER BY u.name"); $stmt->execute([$id]); $rows=$stmt->fetchAll();
  ob_start(); ?>
  <div class="card">
    <h3>Daftar Hadir - Pertemuan <?php echo h($per['pertemuan_ke']); ?> (<?php echo h($per['tanggal']); ?>)</h3>
    <form method="post">
      <table>
        <tr><th>NIM</th><th>Nama</th><th>Waktu</th><th>Status</th><th>Catatan</th></tr>
        <?php foreach($rows as $r): ?>
        <tr>
          <td><?php echo h($r['nim']); ?></td>
          <td><?php echo h($r['name']); ?></td>
          <td><?php echo h($r['waktu_absen']); ?></td>
          <td>
            <select name="status[<?php echo $r['id_absen']; ?>]">
              <?php foreach(['Hadir','Izin','Alpha'] as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo $s===$r['status']?'selected':''; ?>><?php echo $s; ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td><input name="catatan[<?php echo $r['id_absen']; ?>]" value="<?php echo h($r['catatan']); ?>"></td>
        </tr>
        <?php endforeach; ?>
      </table>
      <button class="btn" name="update_status" value="1">Simpan Perubahan</button>
    </form>
  </div>
  <?php layout("Daftar Hadir", ob_get_clean()); exit;
}

// ---------- Dosen: Enroll mahasiswa (kelas sendiri) ----------
if ($action==='dosen_enroll' && $user['role']==='dosen'){
  $km = $pdo->prepare("SELECT * FROM kelas_mk WHERE id_dosen=? LIMIT 1");
  $km->execute([$user['id']]); $kelas = $km->fetch();
  if(!$kelas){ layout("Enroll","<div class='card'>Anda belum memiliki kelas-mk terdaftar.</div>"); exit; }

  if($_SERVER['REQUEST_METHOD']==='POST'){
    $id_mhs=(int)($_POST['id_mhs']??0);
    if($id_mhs){
      try{ $pdo->prepare("INSERT INTO kelas_mk_mahasiswa(id_kelas_mk,id_mhs) VALUES(?,?)")->execute([$kelas['id_kelas_mk'],$id_mhs]); }
      catch(Exception $e){ /* ignore duplicate */ }
    }
  }

  $mhs = $pdo->query("SELECT id,nim,name FROM users WHERE role='mahasiswa' ORDER BY name")->fetchAll();
  $enrolled = $pdo->prepare("SELECT u.id,u.nim,u.name FROM kelas_mk_mahasiswa kmm JOIN users u ON u.id=kmm.id_mhs WHERE kmm.id_kelas_mk=? ORDER BY u.name");
  $enrolled->execute([$kelas['id_kelas_mk']]);
  $en = $enrolled->fetchAll();

  ob_start(); ?>
  <div class="card">
    <h3>Enroll Mahasiswa (Kelas saya)</h3>
    <form method="post" class="grid grid-2">
      <select name="id_mhs">
        <?php foreach($mhs as $m){ echo "<option value='{$m['id']}'>".h(($m['nim']?:'-')." - ".$m['name'])."</option>"; } ?>
      </select>
      <button class="btn">Tambah</button>
    </form>
    <table>
      <tr><th>NIM</th><th>Nama</th></tr>
      <?php foreach($en as $r): ?>
        <tr><td><?php echo h($r['nim']); ?></td><td><?php echo h($r['name']); ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
  <?php layout("Enroll Mahasiswa", ob_get_clean()); exit;
}

// ---------- Mahasiswa: absen via QR (QR-only) ----------
if ($action === 'absen_qr' && $user['role']==='mahasiswa'){
  $kode=strtoupper(trim($_GET['kode'] ?? '')); $tok=$_GET['tok'] ?? null; $t = isset($_GET['t']) ? (int)$_GET['t'] : null;
  $stmt=$pdo->prepare("SELECT * FROM pertemuan WHERE kode_sesi=? AND status_sesi='dibuka'"); $stmt->execute([$kode]); $per=$stmt->fetch();
  if(!$per){ $flash="Sesi tidak valid atau sudah ditutup."; goto SHOW_QR_RES; }

  $interval=max(5,(int)($per['rotate_interval_sec'] ?? 30)); $nowBucket=time_bucket($interval); $valid=false;
  foreach([$nowBucket,$nowBucket-1,$nowBucket+1] as $b){ $expect=hmac_token($per['rotate_secret']??'',$kode,$b); if($tok===$expect && (is_null($t) || $t==$b)){ $valid=true; break; } }
  if(!$valid){ $flash="QR kedaluwarsa / token salah."; goto SHOW_QR_RES; }

  // enroll check
  $cekEnroll = $pdo->prepare("SELECT 1 FROM kelas_mk_mahasiswa WHERE id_kelas_mk=? AND id_mhs=?"); $cekEnroll->execute([$per['id_kelas_mk'],$user['id']]);
  if(!$cekEnroll->fetch()){ $flash="Anda tidak terdaftar di kelas ini."; goto SHOW_QR_RES; }

  // Any scan while session open = Hadir (allow rescan -> upsert)
  $now=now_str();
  try{
    $ins=$pdo->prepare("INSERT INTO absensi(id_pertemuan,id_mhs,waktu_absen,status,catatan) VALUES(?,?,?,?,?) 
                        ON DUPLICATE KEY UPDATE waktu_absen=VALUES(waktu_absen), status='Hadir', catatan='rescan QR'");
    $ins->execute([$per['id_pertemuan'],$user['id'],$now,'Hadir','via QR']);
    $flash="Absen berhasil. Status: Hadir";
  } catch(Exception $e){ $flash="Gagal absen."; }

SHOW_QR_RES:
  ob_start(); ?>
  <div class="card center" style="max-width:520px;margin:24px auto">
    <h3>Absen via QR</h3>
    <p><b><?php echo h($flash); ?></b></p>
    <div class="flex" style="justify-content:center"><a class="btn" href="index.php?action=riwayat_saya">Riwayat</a><a class="btn sec" href="index.php">Dashboard</a></div>
  </div>
  <?php layout("Absen QR", ob_get_clean()); exit;
}

// ---------- Mahasiswa: riwayat dirinya ----------
if ($action === 'riwayat_saya' && $user['role']==='mahasiswa'){
  $stmt=$pdo->prepare("SELECT a.*, p.pertemuan_ke, p.tanggal FROM absensi a JOIN pertemuan p ON p.id_pertemuan=a.id_pertemuan WHERE a.id_mhs=? ORDER BY p.pertemuan_ke");
  $stmt->execute([$user['id']]); $rows=$stmt->fetchAll();
  ob_start(); ?>
  <div class="card">
    <h3>Riwayat Kehadiran</h3>
    <table>
      <tr><th>Pertemuan</th><th>Tanggal</th><th>Waktu</th><th>Status</th></tr>
      <?php foreach($rows as $r): ?>
        <tr>
          <td><?php echo h($r['pertemuan_ke']); ?></td>
          <td><?php echo h($r['tanggal']); ?></td>
          <td><?php echo h($r['waktu_absen']); ?></td>
          <td><span class="badge"><?php echo h($r['status']); ?></span></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <?php layout("Riwayat", ob_get_clean()); exit;
}

// ---------- ADMIN ROUTES ----------
if ($user['role']==='admin'){
  if ($action==='admin_users'){
    $rows=$pdo->query("SELECT id,name,email,role,nim,nidn FROM users ORDER BY role,name")->fetchAll();
    ob_start(); ?>
    <div class="card">
      <h3>Kelola Pengguna</h3>
      <table>
        <tr><th>ID</th><th>Nama</th><th>Email</th><th>Role</th><th>NIM/NIDN</th></tr>
        <?php foreach($rows as $r): ?><tr><td><?php echo h($r['id']); ?></td><td><?php echo h($r['name']); ?></td><td><?php echo h($r['email']); ?></td><td><span class="badge"><?php echo h($r['role']); ?></span></td><td><?php echo h($r['nim']?:$r['nidn']); ?></td></tr><?php endforeach; ?>
      </table>
    </div>
    <?php layout("Admin - Pengguna", ob_get_clean()); exit; }

  if ($action==='admin_mahasiswa'){
    if($_SERVER['REQUEST_METHOD']==='POST'){
      $name=trim($_POST['name']??''); $email=trim($_POST['email']??''); $nim=trim($_POST['nim']??''); $pw=$_POST['password']??'123456';
      if($name && $email && $nim){ $pdo->prepare("INSERT INTO users(name,email,password_hash,role,nim) VALUES(?,?,?,?,?)")->execute([$name,$email,password_hash($pw,PASSWORD_DEFAULT),'mahasiswa',$nim]); }
    }
    $rows=$pdo->query("SELECT id,name,email,nim FROM users WHERE role='mahasiswa' ORDER BY name")->fetchAll();
    ob_start(); ?>
    <div class="card">
      <h3>Mahasiswa</h3>
      <form method="post" class="grid grid-2">
        <input name="name" placeholder="Nama" required>
        <input name="email" type="email" placeholder="Email" required>
        <input name="nim" placeholder="NIM" required>
        <input name="password" placeholder="Password (default 123456)">
        <button class="btn">Tambah</button>
      </form>
      <table>
        <tr><th>ID</th><th>NIM</th><th>Nama</th><th>Email</th></tr>
        <?php foreach($rows as $r): ?><tr><td><?php echo h($r['id']); ?></td><td><?php echo h($r['nim']); ?></td><td><?php echo h($r['name']); ?></td><td><?php echo h($r['email']); ?></td></tr><?php endforeach; ?>
      </table>
    </div>
    <?php layout("Admin - Mahasiswa", ob_get_clean()); exit; }

  if ($action==='admin_dosen'){
    if($_SERVER['REQUEST_METHOD']==='POST'){
      $name=trim($_POST['name']??''); $email=trim($_POST['email']??''); $nidn=trim($_POST['nidn']??''); $pw=$_POST['password']??'123456';
      if($name && $email && $nidn){ $pdo->prepare("INSERT INTO users(name,email,password_hash,role,nidn) VALUES(?,?,?,?,?)")->execute([$name,$email,password_hash($pw,PASSWORD_DEFAULT),'dosen',$nidn]); }
    }
    $rows=$pdo->query("SELECT id,name,email,nidn FROM users WHERE role='dosen' ORDER BY name")->fetchAll();
    ob_start(); ?>
    <div class="card">
      <h3>Dosen</h3>
      <form method="post" class="grid grid-2">
        <input name="name" placeholder="Nama" required>
        <input name="email" type="email" placeholder="Email" required>
        <input name="nidn" placeholder="NIDN" required>
        <input name="password" placeholder="Password (default 123456)">
        <button class="btn">Tambah</button>
      </form>
      <table>
        <tr><th>ID</th><th>NIDN</th><th>Nama</th><th>Email</th></tr>
        <?php foreach($rows as $r): ?><tr><td><?php echo h($r['id']); ?></td><td><?php echo h($r['nidn']); ?></td><td><?php echo h($r['name']); ?></td><td><?php echo h($r['email']); ?></td></tr><?php endforeach; ?>
      </table>
    </div>
    <?php layout("Admin - Dosen", ob_get_clean()); exit; }

  if ($action==='admin_kelas'){
    if($_SERVER['REQUEST_METHOD']==='POST'){
      $nama=trim($_POST['nama_kelas']??''); $ta=trim($_POST['tahun_ajaran']??''); $sem=$_POST['semester']??'Ganjil';
      if($nama && $ta){ $pdo->prepare("INSERT INTO kelas(nama_kelas,tahun_ajaran,semester) VALUES(?,?,?)")->execute([$nama,$ta,$sem]); }
    }
    $rows=$pdo->query("SELECT * FROM kelas ORDER BY tahun_ajaran DESC, nama_kelas")->fetchAll();
    ob_start(); ?>
    <div class="card">
      <h3>Kelas</h3>
      <form method="post" class="grid grid-3">
        <input name="nama_kelas" placeholder="Nama Kelas" required>
        <input name="tahun_ajaran" placeholder="2025/2026" required>
        <select name="semester"><option>Ganjil</option><option>Genap</option></select>
        <button class="btn">Tambah</button>
      </form>
      <table>
        <tr><th>ID</th><th>Nama</th><th>TA</th><th>Semester</th></tr>
        <?php foreach($rows as $r): ?><tr><td><?php echo h($r['id_kelas']); ?></td><td><?php echo h($r['nama_kelas']); ?></td><td><?php echo h($r['tahun_ajaran']); ?></td><td><?php echo h($r['semester']); ?></td></tr><?php endforeach; ?>
      </table>
    </div>
    <?php layout("Admin - Kelas", ob_get_clean()); exit; }

  if ($action==='admin_mk'){
    if($_SERVER['REQUEST_METHOD']==='POST'){
      $kode=trim($_POST['kode_mk']??''); $nama=trim($_POST['nama_mk']??''); $sks=(int)($_POST['sks']??3);
      if($kode && $nama){ $pdo->prepare("INSERT INTO mata_kuliah(kode_mk,nama_mk,sks) VALUES(?,?,?)")->execute([$kode,$nama,$sks]); }
    }
    $rows=$pdo->query("SELECT * FROM mata_kuliah ORDER BY kode_mk")->fetchAll();
    ob_start(); ?>
    <div class="card">
      <h3>Mata Kuliah</h3>
      <form method="post" class="grid grid-3">
        <input name="kode_mk" placeholder="Kode MK" required>
        <input name="nama_mk" placeholder="Nama MK" required>
        <input name="sks" type="number" min="1" max="6" value="3">
        <button class="btn">Tambah</button>
      </form>
      <table>
        <tr><th>ID</th><th>Kode</th><th>Nama</th><th>SKS</th></tr>
        <?php foreach($rows as $r): ?><tr><td><?php echo h($r['id_mk']); ?></td><td><?php echo h($r['kode_mk']); ?></td><td><?php echo h($r['nama_mk']); ?></td><td><?php echo h($r['sks']); ?></td></tr><?php endforeach; ?>
      </table>
    </div>
    <?php layout("Admin - MK", ob_get_clean()); exit; }

  if ($action==='admin_kelas_mk'){
    if($_SERVER['REQUEST_METHOD']==='POST'){
      $id_kelas=(int)($_POST['id_kelas']??0); $id_mk=(int)($_POST['id_mk']??0); $id_dosen=(int)($_POST['id_dosen']??0);
      if($id_kelas && $id_mk && $id_dosen){ $pdo->prepare("INSERT INTO kelas_mk(id_kelas,id_mk,id_dosen) VALUES(?,?,?)")->execute([$id_kelas,$id_mk,$id_dosen]); }
    }
    $kelas=$pdo->query("SELECT * FROM kelas ORDER BY nama_kelas")->fetchAll();
    $mk=$pdo->query("SELECT * FROM mata_kuliah ORDER BY kode_mk")->fetchAll();
    $dosen=$pdo->query("SELECT id,name FROM users WHERE role='dosen' ORDER BY name")->fetchAll();
    $rows=$pdo->query("SELECT km.id_kelas_mk, k.nama_kelas, mk.kode_mk, mk.nama_mk, u.name AS dosen
                       FROM kelas_mk km
                       JOIN kelas k ON k.id_kelas=km.id_kelas
                       JOIN mata_kuliah mk ON mk.id_mk=km.id_mk
                       JOIN users u ON u.id=km.id_dosen
                       ORDER BY k.nama_kelas, mk.kode_mk")->fetchAll();
    ob_start(); ?>
    <div class="card">
      <h3>Kelas-MK & Pengampu</h3>
      <form method="post" class="grid grid-3">
        <select name="id_kelas"><?php foreach($kelas as $k){ echo "<option value='{$k['id_kelas']}'>".h($k['nama_kelas'])."</option>"; } ?></select>
        <select name="id_mk"><?php foreach($mk as $m){ echo "<option value='{$m['id_mk']}'>".h($m['kode_mk'].' - '.$m['nama_mk'])."</option>"; } ?></select>
        <select name="id_dosen"><?php foreach($dosen as $d){ echo "<option value='{$d['id']}'>".h($d['name'])."</option>"; } ?></select>
        <button class="btn">Tambah</button>
      </form>
      <table>
        <tr><th>ID</th><th>Kelas</th><th>MK</th><th>Dosen</th></tr>
        <?php foreach($rows as $r): ?><tr><td><?php echo h($r['id_kelas_mk']); ?></td><td><?php echo h($r['nama_kelas']); ?></td><td><?php echo h($r['kode_mk'].' - '.$r['nama_mk']); ?></td><td><?php echo h($r['dosen']); ?></td></tr><?php endforeach; ?>
      </table>
    </div>
    <?php layout("Admin - Kelas-MK", ob_get_clean()); exit; }

  if ($action==='admin_enroll'){
    if($_SERVER['REQUEST_METHOD']==='POST'){
      $id_kelas_mk=(int)($_POST['id_kelas_mk']??0); $id_mhs=(int)($_POST['id_mhs']??0);
      if($id_kelas_mk && $id_mhs){ try{ $pdo->prepare("INSERT INTO kelas_mk_mahasiswa(id_kelas_mk,id_mhs) VALUES(?,?)")->execute([$id_kelas_mk,$id_mhs]); }catch(Exception $e){} }
    }
    $kmm=$pdo->query("SELECT km.id_kelas_mk, k.nama_kelas, mk.kode_mk, u.name as dosen
                      FROM kelas_mk km
                      JOIN kelas k ON k.id_kelas=km.id_kelas
                      JOIN mata_kuliah mk ON mk.id_mk=km.id_mk
                      JOIN users u ON u.id=km.id_dosen
                      ORDER BY k.nama_kelas, mk.kode_mk")->fetchAll();
    $mhs=$pdo->query("SELECT id,name,nim FROM users WHERE role='mahasiswa' ORDER BY name")->fetchAll();
    $rows=$pdo->query("SELECT km.id_kelas_mk, k.nama_kelas, mk.kode_mk, u.name AS dosen, COUNT(kmm.id_mhs) jml
                       FROM kelas_mk km
                       JOIN kelas k ON k.id_kelas=km.id_kelas
                       JOIN mata_kuliah mk ON mk.id_mk=km.id_mk
                       JOIN users u ON u.id=km.id_dosen
                       LEFT JOIN kelas_mk_mahasiswa kmm ON kmm.id_kelas_mk=km.id_kelas_mk
                       GROUP BY km.id_kelas_mk,k.nama_kelas,mk.kode_mk,u.name
                       ORDER BY k.nama_kelas, mk.kode_mk")->fetchAll();
    ob_start(); ?>
    <div class="card">
      <h3>Enroll Mahasiswa</h3>
      <form method="post" class="grid grid-2">
        <select name="id_kelas_mk">
          <?php foreach($kmm as $x){ echo "<option value='{$x['id_kelas_mk']}'>".h($x['nama_kelas'].' - '.$x['kode_mk'].' - '.$x['dosen'])."</option>"; } ?>
        </select>
        <select name="id_mhs">
          <?php foreach($mhs as $m){ echo "<option value='{$m['id']}'>".h($m['nim'].' - '.$m['name'])."</option>"; } ?>
        </select>
        <button class="btn">Tambah</button>
      </form>
      <table>
        <tr><th>ID Kelas-MK</th><th>Info</th><th>Jumlah Mahasiswa</th></tr>
        <?php foreach($rows as $r): ?><tr><td><?php echo h($r['id_kelas_mk']); ?></td><td><?php echo h($r['nama_kelas'].' - '.$r['kode_mk'].' - '.$r['dosen']); ?></td><td><?php echo h($r['jml']); ?></td></tr><?php endforeach; ?>
      </table>
    </div>
    <?php layout("Admin - Enroll", ob_get_clean()); exit; }
}

layout("404","<div class='card'>Halaman tidak ditemukan.</div>");
