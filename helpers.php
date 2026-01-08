<?php
/**
 * Helper functions for QR Attendance System
 */

// HTML escape
function h($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

// Get today's date
function today_date(){ return date('Y-m-d'); }

// Get current datetime
function now_str(){ return date('Y-m-d H:i:s'); }

// Generate random code
function random_code(int $len = 6): string {
  return strtoupper(substr(bin2hex(random_bytes($len)), 0, $len));
}

// Time bucket for QR rotation
function time_bucket(int $intervalSec = 30): int {
  return intdiv(time(), max(1, $intervalSec));
}

// HMAC token for QR validation
function hmac_token(string $secret, string $kode, int $bucket): string {
  return substr(hash_hmac('sha256', $kode . $bucket, $secret), 0, 12);
}

/**
 * Calculate attendance status based on time
 * @param string $waktu_mulai Session start time
 * @param string $waktu_absen Attendance time
 * @param int $toleransi_menit Late tolerance in minutes
 * @return string 'Hadir' or 'Terlambat'
 */
function calculate_status(string $waktu_mulai, string $waktu_absen, int $toleransi_menit = 15): string {
  $mulai = strtotime($waktu_mulai);
  $absen = strtotime($waktu_absen);
  $batas = $mulai + ($toleransi_menit * 60);
  
  return ($absen <= $batas) ? 'Hadir' : 'Terlambat';
}

/**
 * Calculate distance between two coordinates using Haversine formula
 * @return float Distance in meters
 */
function haversine_distance(float $lat1, float $lng1, float $lat2, float $lng2): float {
  $R = 6371000; // Earth radius in meters
  
  $lat1Rad = deg2rad($lat1);
  $lat2Rad = deg2rad($lat2);
  $deltaLat = deg2rad($lat2 - $lat1);
  $deltaLng = deg2rad($lng2 - $lng1);
  
  $a = sin($deltaLat / 2) * sin($deltaLat / 2) +
       cos($lat1Rad) * cos($lat2Rad) *
       sin($deltaLng / 2) * sin($deltaLng / 2);
  
  $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
  
  return $R * $c;
}

/**
 * Validate if user is within allowed radius
 */
function validate_location(float $userLat, float $userLng, float $targetLat, float $targetLng, int $radiusMeter): bool {
  $distance = haversine_distance($userLat, $userLng, $targetLat, $targetLng);
  return $distance <= $radiusMeter;
}

/**
 * Format distance for display
 */
function format_distance(float $meters): string {
  if ($meters < 1000) {
    return round($meters) . ' m';
  }
  return round($meters / 1000, 2) . ' km';
}

/**
 * Get attendance statistics for a student
 */
function get_student_stats(PDO $pdo, int $id_mhs, ?int $id_kelas_mk = null): array {
  $where = $id_kelas_mk ? "AND p.id_kelas_mk = ?" : "";
  $params = $id_kelas_mk ? [$id_mhs, $id_kelas_mk] : [$id_mhs];
  
  $sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) as hadir,
    SUM(CASE WHEN a.status = 'Terlambat' THEN 1 ELSE 0 END) as terlambat,
    SUM(CASE WHEN a.status IN ('Izin', 'Sakit') THEN 1 ELSE 0 END) as izin,
    SUM(CASE WHEN a.status = 'Alpha' THEN 1 ELSE 0 END) as alpha
    FROM absensi a
    JOIN pertemuan p ON p.id_pertemuan = a.id_pertemuan
    WHERE a.id_mhs = ? $where";
  
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  $stats = $stmt->fetch();
  
  $total = max(1, (int)$stats['total']);
  $hadir = (int)$stats['hadir'] + (int)$stats['terlambat']; // Count late as present
  
  return [
    'total' => (int)$stats['total'],
    'hadir' => (int)$stats['hadir'],
    'terlambat' => (int)$stats['terlambat'],
    'izin' => (int)$stats['izin'],
    'alpha' => (int)$stats['alpha'],
    'persentase' => round(($hadir / $total) * 100, 1)
  ];
}

/**
 * Get session statistics for a meeting
 */
function get_session_stats(PDO $pdo, int $id_pertemuan): array {
  $sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'Hadir' THEN 1 ELSE 0 END) as hadir,
    SUM(CASE WHEN status = 'Terlambat' THEN 1 ELSE 0 END) as terlambat,
    SUM(CASE WHEN status IN ('Izin', 'Sakit') THEN 1 ELSE 0 END) as izin,
    SUM(CASE WHEN status = 'Alpha' THEN 1 ELSE 0 END) as alpha
    FROM absensi WHERE id_pertemuan = ?";
  
  $stmt = $pdo->prepare($sql);
  $stmt->execute([$id_pertemuan]);
  return $stmt->fetch();
}

/**
 * Get class-wide statistics
 */
function get_class_stats(PDO $pdo, int $id_kelas_mk): array {
  $sql = "SELECT 
    COUNT(DISTINCT p.id_pertemuan) as total_pertemuan,
    COUNT(DISTINCT a.id_mhs) as total_mhs,
    COUNT(a.id_absen) as total_absen,
    SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) as hadir,
    SUM(CASE WHEN a.status = 'Terlambat' THEN 1 ELSE 0 END) as terlambat,
    SUM(CASE WHEN a.status IN ('Izin', 'Sakit') THEN 1 ELSE 0 END) as izin,
    SUM(CASE WHEN a.status = 'Alpha' THEN 1 ELSE 0 END) as alpha
    FROM pertemuan p
    LEFT JOIN absensi a ON a.id_pertemuan = p.id_pertemuan
    WHERE p.id_kelas_mk = ?";
  
  $stmt = $pdo->prepare($sql);
  $stmt->execute([$id_kelas_mk]);
  return $stmt->fetch();
}

/**
 * Get status badge class
 */
function status_badge_class(string $status): string {
  $map = [
    'Hadir' => 'hadir',
    'Terlambat' => 'terlambat',
    'Izin' => 'izin',
    'Sakit' => 'sakit',
    'Alpha' => 'alpha',
    'pending' => 'pending',
    'approved' => 'success',
    'rejected' => 'danger',
    'dibuka' => 'dibuka',
    'ditutup' => 'ditutup',
    'admin' => 'admin',
    'dosen' => 'dosen',
    'mahasiswa' => 'mahasiswa'
  ];
  return $map[$status] ?? '';
}

/**
 * Format date to Indonesian format
 */
function format_date_id(string $date): string {
  $months = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  $d = date_parse($date);
  return $d['day'] . ' ' . $months[$d['month']] . ' ' . $d['year'];
}

/**
 * Format datetime to Indonesian format
 */
function format_datetime_id(string $datetime): string {
  return format_date_id($datetime) . ' ' . date('H:i', strtotime($datetime));
}

/**
 * Get pending izin count for dosen
 */
function get_pending_izin_count(PDO $pdo, int $id_dosen): int {
  $sql = "SELECT COUNT(*) as cnt FROM izin_requests ir
          JOIN kelas_mk km ON km.id_kelas_mk = ir.id_kelas_mk
          WHERE km.id_dosen = ? AND ir.status = 'pending'";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([$id_dosen]);
  return (int)$stmt->fetch()['cnt'];
}
?>
