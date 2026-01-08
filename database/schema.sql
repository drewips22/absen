-- =====================================================
-- SCHEMA ONLY - SISTEM ABSENSI (MySQL/MariaDB)
-- Source: attendance.sql (sanitized)
-- =====================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- ----------------------------
-- Table: users
-- ----------------------------
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','dosen','mahasiswa') NOT NULL,
  `nim` varchar(20) DEFAULT NULL,
  `nidn` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `nim` (`nim`),
  UNIQUE KEY `nidn` (`nidn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------
-- Table: kelas
-- ----------------------------
CREATE TABLE `kelas` (
  `id_kelas` int(11) NOT NULL AUTO_INCREMENT,
  `nama_kelas` varchar(50) NOT NULL,
  `tahun_ajaran` varchar(9) NOT NULL,
  `semester` enum('Ganjil','Genap') NOT NULL,
  PRIMARY KEY (`id_kelas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------
-- Table: mata_kuliah
-- ----------------------------
CREATE TABLE `mata_kuliah` (
  `id_mk` int(11) NOT NULL AUTO_INCREMENT,
  `kode_mk` varchar(20) NOT NULL,
  `nama_mk` varchar(120) NOT NULL,
  `sks` tinyint(4) NOT NULL,
  PRIMARY KEY (`id_mk`),
  UNIQUE KEY `kode_mk` (`kode_mk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------
-- Table: kelas_mk (kelas + mata kuliah + dosen)
-- ----------------------------
CREATE TABLE `kelas_mk` (
  `id_kelas_mk` int(11) NOT NULL AUTO_INCREMENT,
  `id_kelas` int(11) NOT NULL,
  `id_mk` int(11) NOT NULL,
  `id_dosen` int(11) NOT NULL,
  PRIMARY KEY (`id_kelas_mk`),
  KEY `id_kelas` (`id_kelas`),
  KEY `id_mk` (`id_mk`),
  KEY `id_dosen` (`id_dosen`),
  CONSTRAINT `kelas_mk_ibfk_1` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`),
  CONSTRAINT `kelas_mk_ibfk_2` FOREIGN KEY (`id_mk`) REFERENCES `mata_kuliah` (`id_mk`),
  CONSTRAINT `kelas_mk_ibfk_3` FOREIGN KEY (`id_dosen`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------
-- Table: kelas_mk_mahasiswa (enrollment)
-- ----------------------------
CREATE TABLE `kelas_mk_mahasiswa` (
  `id_kelas_mk` int(11) NOT NULL,
  `id_mhs` int(11) NOT NULL,
  PRIMARY KEY (`id_kelas_mk`,`id_mhs`),
  KEY `id_mhs` (`id_mhs`),
  CONSTRAINT `kelas_mk_mahasiswa_ibfk_1` FOREIGN KEY (`id_kelas_mk`) REFERENCES `kelas_mk` (`id_kelas_mk`) ON DELETE CASCADE,
  CONSTRAINT `kelas_mk_mahasiswa_ibfk_2` FOREIGN KEY (`id_mhs`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------
-- Table: pertemuan (sesi perkuliahan)
-- ----------------------------
CREATE TABLE `pertemuan` (
  `id_pertemuan` int(11) NOT NULL AUTO_INCREMENT,
  `id_kelas_mk` int(11) NOT NULL,
  `pertemuan_ke` tinyint(4) NOT NULL,
  `tanggal` date NOT NULL,
  `kode_sesi` varchar(12) NOT NULL,
  `mulai` datetime NOT NULL,
  `selesai` datetime NOT NULL,
  `status_sesi` enum('dibuka','ditutup') NOT NULL DEFAULT 'dibuka',
  `rotate_secret` varchar(64) DEFAULT NULL,
  `rotate_interval_sec` int(11) NOT NULL DEFAULT 30,
  `toleransi_menit` int(11) NOT NULL DEFAULT 15,
  `lokasi_lat` decimal(10,8) DEFAULT NULL,
  `lokasi_lng` decimal(11,8) DEFAULT NULL,
  `radius_meter` int(11) NOT NULL DEFAULT 100,
  PRIMARY KEY (`id_pertemuan`),
  UNIQUE KEY `uk_pertemuan_jadwal_ke` (`id_kelas_mk`,`pertemuan_ke`),
  CONSTRAINT `fk_pertemuan_km` FOREIGN KEY (`id_kelas_mk`) REFERENCES `kelas_mk` (`id_kelas_mk`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------
-- Table: absensi (check-in)
-- ----------------------------
CREATE TABLE `absensi` (
  `id_absen` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_pertemuan` int(11) NOT NULL,
  `id_mhs` int(11) NOT NULL,
  `waktu_absen` datetime NOT NULL,
  `status` enum('Hadir','Terlambat','Izin','Sakit','Alpha') NOT NULL,
  `catatan` varchar(200) DEFAULT NULL,
  `lat` decimal(10,8) DEFAULT NULL,
  `lng` decimal(11,8) DEFAULT NULL,
  PRIMARY KEY (`id_absen`),
  UNIQUE KEY `uk_absen_unik` (`id_pertemuan`,`id_mhs`),
  KEY `id_mhs` (`id_mhs`),
  CONSTRAINT `absensi_ibfk_1` FOREIGN KEY (`id_pertemuan`) REFERENCES `pertemuan` (`id_pertemuan`) ON DELETE CASCADE,
  CONSTRAINT `absensi_ibfk_2` FOREIGN KEY (`id_mhs`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------
-- Table: izin_requests (izin/sakit)
-- ----------------------------
CREATE TABLE `izin_requests` (
  `id_izin` int(11) NOT NULL AUTO_INCREMENT,
  `id_mhs` int(11) NOT NULL,
  `id_pertemuan` int(11) DEFAULT NULL,
  `id_kelas_mk` int(11) DEFAULT NULL,
  `jenis` enum('Izin','Sakit') NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `alasan` text NOT NULL,
  `file_bukti` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `catatan_dosen` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_izin`),
  KEY `id_mhs` (`id_mhs`),
  KEY `id_pertemuan` (`id_pertemuan`),
  KEY `id_kelas_mk` (`id_kelas_mk`),
  CONSTRAINT `izin_requests_ibfk_1` FOREIGN KEY (`id_mhs`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `izin_requests_ibfk_2` FOREIGN KEY (`id_pertemuan`) REFERENCES `pertemuan` (`id_pertemuan`) ON DELETE SET NULL,
  CONSTRAINT `izin_requests_ibfk_3` FOREIGN KEY (`id_kelas_mk`) REFERENCES `kelas_mk` (`id_kelas_mk`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
