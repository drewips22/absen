<?php
$config = require __DIR__ . "/config.php";
date_default_timezone_set($config['timezone'] ?? 'Asia/Jakarta');

try {
  $pdo = new PDO($config['dsn'], $config['user'], $config['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
} catch (Exception $e) {
  die("DB connection failed: " . htmlspecialchars($e->getMessage()));
}

// --- Schema ---
$pdo->exec("CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','dosen','mahasiswa') NOT NULL,
  nim VARCHAR(20) UNIQUE NULL,
  nidn VARCHAR(20) UNIQUE NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS kelas (
  id_kelas INT AUTO_INCREMENT PRIMARY KEY,
  nama_kelas VARCHAR(50) NOT NULL,
  tahun_ajaran VARCHAR(9) NOT NULL,
  semester ENUM('Ganjil','Genap') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS mata_kuliah (
  id_mk INT AUTO_INCREMENT PRIMARY KEY,
  kode_mk VARCHAR(20) NOT NULL UNIQUE,
  nama_mk VARCHAR(120) NOT NULL,
  sks TINYINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS kelas_mk (
  id_kelas_mk INT AUTO_INCREMENT PRIMARY KEY,
  id_kelas INT NOT NULL,
  id_mk INT NOT NULL,
  id_dosen INT NOT NULL,
  FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE RESTRICT,
  FOREIGN KEY (id_mk) REFERENCES mata_kuliah(id_mk) ON DELETE RESTRICT,
  FOREIGN KEY (id_dosen) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS kelas_mk_mahasiswa (
  id_kelas_mk INT NOT NULL,
  id_mhs INT NOT NULL,
  PRIMARY KEY (id_kelas_mk, id_mhs),
  FOREIGN KEY (id_kelas_mk) REFERENCES kelas_mk(id_kelas_mk) ON DELETE CASCADE,
  FOREIGN KEY (id_mhs) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS pertemuan (
  id_pertemuan INT AUTO_INCREMENT PRIMARY KEY,
  id_kelas_mk INT NOT NULL,
  pertemuan_ke TINYINT NOT NULL,
  tanggal DATE NOT NULL,
  kode_sesi VARCHAR(12) NOT NULL,
  mulai DATETIME NOT NULL,
  selesai DATETIME NOT NULL,
  status_sesi ENUM('dibuka','ditutup') NOT NULL DEFAULT 'dibuka',
  rotate_secret VARCHAR(64) NULL,
  rotate_interval_sec INT NOT NULL DEFAULT 30,
  toleransi_menit INT NOT NULL DEFAULT 15,
  lokasi_lat DECIMAL(10,8) NULL,
  lokasi_lng DECIMAL(11,8) NULL,
  radius_meter INT NOT NULL DEFAULT 100,
  UNIQUE KEY uk_pertemuan_jadwal_ke (id_kelas_mk, pertemuan_ke)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

# Add foreign key constraint for pertemuan
try {
  $pdo->exec("ALTER TABLE pertemuan ADD CONSTRAINT fk_pertemuan_km FOREIGN KEY (id_kelas_mk) REFERENCES kelas_mk(id_kelas_mk) ON DELETE CASCADE");
} catch (Exception $e) {}

# Add new columns if they don't exist
try { $pdo->exec("ALTER TABLE pertemuan ADD COLUMN toleransi_menit INT NOT NULL DEFAULT 15"); } catch (Exception $e) {}
try { $pdo->exec("ALTER TABLE pertemuan ADD COLUMN lokasi_lat DECIMAL(10,8) NULL"); } catch (Exception $e) {}
try { $pdo->exec("ALTER TABLE pertemuan ADD COLUMN lokasi_lng DECIMAL(11,8) NULL"); } catch (Exception $e) {}
try { $pdo->exec("ALTER TABLE pertemuan ADD COLUMN radius_meter INT NOT NULL DEFAULT 100"); } catch (Exception $e) {}

// Updated absensi table with new status values and geolocation
$pdo->exec("CREATE TABLE IF NOT EXISTS absensi (
  id_absen BIGINT AUTO_INCREMENT PRIMARY KEY,
  id_pertemuan INT NOT NULL,
  id_mhs INT NOT NULL,
  waktu_absen DATETIME NOT NULL,
  status ENUM('Hadir','Terlambat','Izin','Sakit','Alpha') NOT NULL,
  catatan VARCHAR(200) NULL,
  lat DECIMAL(10,8) NULL,
  lng DECIMAL(11,8) NULL,
  UNIQUE KEY uk_absen_unik (id_pertemuan, id_mhs),
  FOREIGN KEY (id_pertemuan) REFERENCES pertemuan(id_pertemuan) ON DELETE CASCADE,
  FOREIGN KEY (id_mhs) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

# Update absensi ENUM to include new statuses
try {
  $pdo->exec("ALTER TABLE absensi MODIFY COLUMN status ENUM('Hadir','Terlambat','Izin','Sakit','Alpha') NOT NULL");
} catch (Exception $e) {}

# Add geolocation columns to absensi if not exists
try { $pdo->exec("ALTER TABLE absensi ADD COLUMN lat DECIMAL(10,8) NULL"); } catch (Exception $e) {}
try { $pdo->exec("ALTER TABLE absensi ADD COLUMN lng DECIMAL(11,8) NULL"); } catch (Exception $e) {}

// New table for leave/sick requests (izin)
$pdo->exec("CREATE TABLE IF NOT EXISTS izin_requests (
  id_izin INT AUTO_INCREMENT PRIMARY KEY,
  id_mhs INT NOT NULL,
  id_pertemuan INT NULL,
  id_kelas_mk INT NULL,
  jenis ENUM('Izin','Sakit') NOT NULL,
  tanggal_mulai DATE NOT NULL,
  tanggal_selesai DATE NOT NULL,
  alasan TEXT NOT NULL,
  file_bukti VARCHAR(255) NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  catatan_dosen VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (id_mhs) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (id_pertemuan) REFERENCES pertemuan(id_pertemuan) ON DELETE SET NULL,
  FOREIGN KEY (id_kelas_mk) REFERENCES kelas_mk(id_kelas_mk) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// --- Seed minimal ---
$cnt = (int)$pdo->query("SELECT COUNT(*) c FROM users")->fetch()['c'];
if ($cnt === 0) {
  $pass = password_hash('123456', PASSWORD_DEFAULT);
  $pdo->prepare("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)")->execute(['Admin','admin@example.com',$pass,'admin']);
  $pdo->prepare("INSERT INTO users(name,email,password_hash,role,nidn) VALUES(?,?,?,?,?)")->execute(['Pak Dosen','dosen@example.com',$pass,'dosen','1234567890']);
  $dosen_id = (int)$pdo->lastInsertId();
  $pdo->prepare("INSERT INTO users(name,email,password_hash,role,nim) VALUES(?,?,?,?,?)")->execute(['Mahasiswa 1','mhs1@example.com',$pass,'mahasiswa','312310601']);
  $m1 = (int)$pdo->lastInsertId();
  
  // Add more sample students
  $pdo->prepare("INSERT INTO users(name,email,password_hash,role,nim) VALUES(?,?,?,?,?)")->execute(['Mahasiswa 2','mhs2@example.com',$pass,'mahasiswa','312310602']);
  $m2 = (int)$pdo->lastInsertId();
  $pdo->prepare("INSERT INTO users(name,email,password_hash,role,nim) VALUES(?,?,?,?,?)")->execute(['Mahasiswa 3','mhs3@example.com',$pass,'mahasiswa','312310603']);
  $m3 = (int)$pdo->lastInsertId();

  $pdo->prepare("INSERT INTO kelas(nama_kelas,tahun_ajaran,semester) VALUES(?,?,?)")->execute(['TI.23.C8','2025/2026','Ganjil']);
  $id_kelas = (int)$pdo->lastInsertId();

  $pdo->prepare("INSERT INTO mata_kuliah(kode_mk,nama_mk,sks) VALUES(?,?,?)")->execute(['IF-301','Perancangan SI',3]);
  $id_mk = (int)$pdo->lastInsertId();

  $pdo->prepare("INSERT INTO kelas_mk(id_kelas,id_mk,id_dosen) VALUES(?,?,?)")->execute([$id_kelas,$id_mk,$dosen_id]);
  $id_kelas_mk = (int)$pdo->lastInsertId();

  $pdo->prepare("INSERT INTO kelas_mk_mahasiswa(id_kelas_mk,id_mhs) VALUES(?,?)")->execute([$id_kelas_mk,$m1]);
  $pdo->prepare("INSERT INTO kelas_mk_mahasiswa(id_kelas_mk,id_mhs) VALUES(?,?)")->execute([$id_kelas_mk,$m2]);
  $pdo->prepare("INSERT INTO kelas_mk_mahasiswa(id_kelas_mk,id_mhs) VALUES(?,?)")->execute([$id_kelas_mk,$m3]);
}
?>
