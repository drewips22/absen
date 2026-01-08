-- =====================================================
-- SEED DUMMY DATA - SISTEM ABSENSI (AMAN UNTUK GITHUB)
-- =====================================================

-- Users (admin/dosen/mahasiswa)
INSERT INTO users (name, email, password_hash, role, nim, nidn)
VALUES
('Admin Demo', 'admin@demo.local', '$2y$10$ukWOVw9CPJ6TeWOe9K9HO.yf8kraRNtcY5rRZTDT1aJg2Oxk25/JC', 'admin', NULL, NULL),
('Dosen Demo', 'dosen@demo.local', '$2y$10$ukWOVw9CPJ6TeWOe9K9HO.yf8kraRNtcY5rRZTDT1aJg2Oxk25/JC', 'dosen', NULL, '0000000000'),
('Mahasiswa Demo 1', 'mhs1@demo.local', '$2y$10$ukWOVw9CPJ6TeWOe9K9HO.yf8kraRNtcY5rRZTDT1aJg2Oxk25/JC', 'mahasiswa', 'DEMO001', NULL),
('Mahasiswa Demo 2', 'mhs2@demo.local', '$2y$10$ukWOVw9CPJ6TeWOe9K9HO.yf8kraRNtcY5rRZTDT1aJg2Oxk25/JC', 'mahasiswa', 'DEMO002', NULL);

-- Kelas
INSERT INTO kelas (nama_kelas, tahun_ajaran, semester)
VALUES ('TI.23.C8', '2025/2026', 'Ganjil');

-- Mata Kuliah
INSERT INTO mata_kuliah (kode_mk, nama_mk, sks)
VALUES ('IF-301', 'Perancangan SI', 3);

-- Kelas-MK (link dosen ke kelas+mk)
-- asumsi: dosen id = 2, kelas id = 1, mk id = 1
INSERT INTO kelas_mk (id_kelas, id_mk, id_dosen)
VALUES (1, 1, 2);

-- Enrollment mahasiswa ke kelas_mk
-- asumsi: kelas_mk id = 1, mahasiswa ids = 3 dan 4
INSERT INTO kelas_mk_mahasiswa (id_kelas_mk, id_mhs)
VALUES (1, 3), (1, 4);

-- Pertemuan (sesi)
INSERT INTO pertemuan (
  id_kelas_mk, pertemuan_ke, tanggal, kode_sesi, mulai, selesai,
  status_sesi, rotate_secret, rotate_interval_sec, toleransi_menit, radius_meter
) VALUES (
  1, 1, '2026-01-08', 'ABC123', '2026-01-08 19:00:00', '2026-01-08 21:00:00',
  'dibuka', 'demo_secret_123', 30, 15, 100
);

-- Absensi mahasiswa demo
INSERT INTO absensi (id_pertemuan, id_mhs, waktu_absen, status, catatan)
VALUES
(1, 3, '2026-01-08 19:05:00', 'Hadir', NULL),
(1, 4, '2026-01-08 19:25:00', 'Terlambat', 'Macet');
