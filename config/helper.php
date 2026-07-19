<?php
/**
 * Kumpulan fungsi bantuan yang digunakan seluruh halaman aplikasi.
 */

require_once __DIR__ . '/config.php';

/**
 * Mengamankan teks sebelum ditampilkan ke halaman HTML.
 *
 * @param mixed $value
 * @return string
 */
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Mengalihkan pengguna ke path relatif aplikasi.
 *
 * @param string $path
 * @return void
 */
function redirect($path)
{
    header('Location: ' . base_url($path));
    exit;
}

/**
 * Mengecek status login pengguna.
 *
 * @return bool
 */
function is_logged_in()
{
    return !empty($_SESSION['login']) && !empty($_SESSION['id_user']);
}

/**
 * Menyimpan pesan sekali tampil pada session.
 *
 * @param string $type success|danger|warning|info
 * @param string $message
 * @return void
 */
function set_flash($type, $message)
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        $_SESSION['flash'] = array();
    }

    $_SESSION['flash'][] = array(
        'type' => $type,
        'message' => $message,
    );
}

/**
 * Mengambil sekaligus menghapus seluruh pesan sekali tampil.
 *
 * @return array
 */
function get_flash()
{
    $flash = isset($_SESSION['flash']) && is_array($_SESSION['flash']) ? $_SESSION['flash'] : array();
    unset($_SESSION['flash']);

    return $flash;
}

/**
 * Menghasilkan atau mengambil token CSRF pada session.
 *
 * @return string
 */
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        try {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } catch (Exception $exception) {
            $_SESSION['csrf_token'] = hash('sha256', uniqid((string) mt_rand(), true));
        }
    }

    return $_SESSION['csrf_token'];
}

/**
 * Memvalidasi token CSRF dari form.
 *
 * @param string|null $token
 * @return bool
 */
function verify_csrf($token)
{
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Format nilai angka sebagai rupiah Indonesia.
 *
 * @param float|int|string $nominal
 * @return string
 */
function format_rupiah($nominal)
{
    return 'Rp ' . number_format((float) $nominal, 0, ',', '.');
}

/**
 * Menjalankan query agregat dan mengembalikan nilai kolom pertama.
 *
 * @param mysqli $conn
 * @param string $sql
 * @param mixed $default
 * @return mixed
 */
function db_scalar($conn, $sql, $default = 0)
{
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return $default;
    }

    $row = mysqli_fetch_row($result);
    return isset($row[0]) ? $row[0] : $default;
}

/**
 * Memberikan URL logo aktif jika file upload tersedia; selain itu logo bawaan.
 *
 * @param string|null $filename
 * @return string
 */
function school_logo_url($filename = null)
{
    $filename = basename((string) $filename);
    $uploadPath = ROOT_PATH . '/assets/uploads/logo/' . $filename;

    if ($filename !== '' && is_file($uploadPath)) {
        return base_url('assets/uploads/logo/' . rawurlencode($filename));
    }

    return base_url('assets/images/logo/icp-logo.svg');
}

/**
 * Membuat inisial nama pengguna untuk avatar fallback.
 *
 * @param string $name
 * @return string
 */
function initials($name)
{
    $words = preg_split('/\s+/', trim((string) $name));
    $result = '';

    foreach ($words as $word) {
        if ($word !== '') {
            $result .= function_exists('mb_substr') ? mb_substr($word, 0, 1, 'UTF-8') : substr($word, 0, 1);
        }

        if (strlen($result) >= 2) {
            break;
        }
    }

    return strtoupper($result !== '' ? $result : 'U');
}

/**
 * Menampilkan label role yang mudah dibaca.
 *
 * @param string $role
 * @return string
 */
function role_label($role)
{
    $labels = array(
        'admin' => 'Administrator',
        'petugas' => 'Petugas SPP',
        'siswa' => 'Siswa',
    );

    return isset($labels[$role]) ? $labels[$role] : 'Pengguna';
}

/**
 * Menampilkan label metode pembayaran yang mudah dibaca.
 *
 * @param string $method
 * @return string
 */
function payment_method_label($method)
{
    $labels = array(
        'tunai' => 'Tunai',
        'transfer_bank' => 'Transfer Bank',
        'qris' => 'QRIS',
    );

    return isset($labels[$method]) ? $labels[$method] : '-';
}

/**
 * Menampilkan label status pembayaran.
 *
 * @param string $status
 * @return string
 */
function payment_status_label($status)
{
    $labels = array(
        'lunas' => 'Lunas',
        'pending' => 'Menunggu',
        'terlambat' => 'Terlambat',
        'belum_bayar' => 'Belum Bayar',
    );

    return isset($labels[$status]) ? $labels[$status] : '-';
}

/**
 * Menentukan kelas warna badge status pembayaran.
 *
 * @param string $status
 * @return string
 */
function payment_status_class($status)
{
    $classes = array(
        'lunas' => 'success',
        'pending' => 'warning',
        'terlambat' => 'danger',
        'belum_bayar' => 'secondary',
    );

    return isset($classes[$status]) ? $classes[$status] : 'secondary';
}

/**
 * Memformat tanggal/datetime MySQL dalam Bahasa Indonesia.
 *
 * @param string|null $date
 * @param bool $withTime
 * @return string
 */
function format_tanggal_indonesia($date, $withTime = false)
{
    if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
        return '-';
    }

    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return '-';
    }

    $months = array(
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    );

    $result = date('d', $timestamp) . ' ' . $months[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);

    if ($withTime) {
        $result .= ' ' . date('H:i', $timestamp) . ' WIB';
    }

    return $result;
}

/**
 * Mengembalikan SVG ikon antarmuka standar untuk modul CRUD.
 *
 * @param string $name
 * @return string
 */
function ui_icon($name)
{
    $icons = array(
        'plus' => '<path d="M19 11h-6V5h-2v6H5v2h6v6h2v-6h6v-2Z"/>',
        'search' => '<path d="M9.5 3a6.5 6.5 0 0 0 0 13c1.61 0 3.08-.59 4.21-1.57L19.3 20 20.7 18.6l-5.57-5.59A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 0 0 9.5 3Zm0 2A4.5 4.5 0 1 1 5 9.5 4.5 4.5 0 0 1 9.5 5Z"/>',
        'filter' => '<path d="M3 5h18v2H3V5Zm3 6h12v2H6v-2Zm4 6h4v2h-4v-2Z"/>',
        'eye' => '<path d="M12 5c-5 0-9.3 3.1-11 7 1.7 3.9 6 7 11 7s9.3-3.1 11-7c-1.7-3.9-6-7-11-7Zm0 11.5A4.5 4.5 0 1 1 12 7a4.5 4.5 0 0 1 0 9.5Zm0-2A2.5 2.5 0 1 0 12 9a2.5 2.5 0 0 0 0 5.5Z"/>',
        'edit' => '<path d="m3 17.25-.01 3.76H6.75L17.81 9.95l-3.76-3.76L3 17.25Zm17.71-10.21a1 1 0 0 0 0-1.42l-2.33-2.33a1 1 0 0 0-1.42 0l-1.82 1.82 3.76 3.76 1.81-1.83Z"/>',
        'delete' => '<path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12ZM8 9h8v10H8V9Zm7.5-5-1-1h-5l-1 1H5v2h14V4h-3.5Z"/>',
        'back' => '<path d="m14.7 5.3-1.4 1.4L17.6 11H4v2h13.6l-4.3 4.3 1.4 1.4 6.7-6.7-6.7-6.7Z" transform="rotate(180 12 12)"/>',
        'user' => '<path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0-8a3 3 0 1 1 0 6 3 3 0 0 1 0-6Zm0 10c-4.6 0-8 2.2-8 5v2h16v-2c0-2.8-3.4-5-8-5Zm-5.8 5c.5-1.3 2.8-3 5.8-3s5.3 1.7 5.8 3H6.2Z"/>',
        'school' => '<path d="m12 3-9 4v2h18V7l-9-4Zm-5 8v7H5v2h14v-2h-2v-7h-2v7h-2v-7h-2v7H9v-7H7Z"/>',
        'money' => '<path d="M11 2a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm1 15.8V19h-2v-1.2c-1.9-.36-3.08-1.53-3.16-3.24h2c.1.9.75 1.5 2.16 1.5 1.32 0 2-.48 2-1.27 0-.72-.56-1.1-2.2-1.45-1.92-.42-3.65-1.04-3.65-3.24 0-1.63 1.12-2.72 2.85-3.04V5h2v1.08c1.65.32 2.64 1.38 2.76 2.88h-2c-.1-.74-.68-1.25-1.82-1.25-1.2 0-1.74.5-1.74 1.2 0 .66.5 1.02 2.16 1.4 1.98.45 3.7 1.1 3.7 3.33 0 1.72-1.2 2.82-3.06 3.16Z"/>',
        'contact' => '<path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2ZM4 6h16v2l-8 5-8-5V6Zm0 12v-7.65l7.47 4.67a1 1 0 0 0 1.06 0L20 10.35V18H4Z"/>',
        'key' => '<path d="M7.5 15A5.5 5.5 0 1 1 12.7 8l7.3 7.3V19h-3v-2h-2v-2h-2.3A5.5 5.5 0 0 1 7.5 15Zm0-9A3.5 3.5 0 1 0 11 9.5 3.5 3.5 0 0 0 7.5 6Z"/>',
        'info' => '<path d="M11 17h2v-6h-2v6Zm1-15a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm0 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16Zm-1-11h2V7h-2v2Z"/>',
    );

    $path = isset($icons[$name]) ? $icons[$name] : $icons['info'];
    return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $path . '</svg>';
}

/**
 * Menghasilkan nomor transaksi pembayaran unik berdasarkan metode dan tanggal.
 *
 * @param mysqli $conn
 * @param string $method
 * @return string
 */
function generate_payment_number($conn, $method)
{
    $prefix = $method === 'qris' ? 'QRIS' : 'TRX';
    $datePart = date('Ymd');
    $baseNumber = $prefix . '-' . $datePart;
    $like = $baseNumber . '%';
    $sequence = 1;

    $statement = mysqli_prepare($conn, 'SELECT no_transaksi FROM pembayaran_spp WHERE no_transaksi LIKE ? ORDER BY id DESC LIMIT 1');
    if ($statement) {
        mysqli_stmt_bind_param($statement, 's', $like);
        mysqli_stmt_execute($statement);
        $result = mysqli_stmt_get_result($statement);
        $row = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($statement);

        if ($row && preg_match('/(\d{3})$/', $row['no_transaksi'], $matches)) {
            $sequence = (int) $matches[1] + 1;
        }
    }

    return $baseNumber . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
}

/**
 * Mengunggah bukti pembayaran dengan validasi format dan ukuran file.
 *
 * @param array|null $file
 * @return array{success: bool, filename: string|null, error: string|null}
 */
function upload_payment_proof($file)
{
    if (!is_array($file) || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return array('success' => true, 'filename' => null, 'error' => null);
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return array('success' => false, 'filename' => null, 'error' => 'Upload bukti pembayaran gagal.');
    }

    if (!isset($file['size']) || (int) $file['size'] > 2 * 1024 * 1024) {
        return array('success' => false, 'filename' => null, 'error' => 'Ukuran bukti pembayaran maksimal 2 MB.');
    }

    if (!function_exists('finfo_open') || !isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return array('success' => false, 'filename' => null, 'error' => 'Berkas bukti pembayaran tidak valid.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowedTypes = array(
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    );

    if (!isset($allowedTypes[$mime])) {
        return array('success' => false, 'filename' => null, 'error' => 'Bukti pembayaran hanya boleh berupa JPG, PNG, atau PDF.');
    }

    try {
        $random = bin2hex(random_bytes(10));
    } catch (Exception $exception) {
        $random = uniqid('', true);
    }

    $filename = 'bukti_' . date('YmdHis') . '_' . str_replace('.', '', $random) . '.' . $allowedTypes[$mime];
    $destinationDirectory = ROOT_PATH . '/assets/uploads/bukti-pembayaran';

    if (!is_dir($destinationDirectory) && !mkdir($destinationDirectory, 0755, true)) {
        return array('success' => false, 'filename' => null, 'error' => 'Folder bukti pembayaran tidak dapat dibuat.');
    }

    $destination = $destinationDirectory . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return array('success' => false, 'filename' => null, 'error' => 'Bukti pembayaran gagal disimpan.');
    }

    return array('success' => true, 'filename' => $filename, 'error' => null);
}

/**
 * Menghapus file bukti pembayaran yang sebelumnya telah terunggah.
 *
 * @param string|null $filename
 * @return void
 */
function remove_payment_proof($filename)
{
    $filename = basename((string) $filename);
    if ($filename === '') {
        return;
    }

    $path = ROOT_PATH . '/assets/uploads/bukti-pembayaran/' . $filename;
    if (is_file($path)) {
        @unlink($path);
    }
}

/**
 * Mengunggah logo sekolah dengan validasi format gambar.
 *
 * @param array|null $file
 * @return array{success: bool, filename: string|null, error: string|null}
 */
function upload_school_logo($file)
{
    if (!is_array($file) || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return array('success' => false, 'filename' => null, 'error' => 'Pilih file logo terlebih dahulu.');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return array('success' => false, 'filename' => null, 'error' => 'Upload logo gagal.');
    }

    if (!isset($file['size']) || (int) $file['size'] > 2 * 1024 * 1024) {
        return array('success' => false, 'filename' => null, 'error' => 'Ukuran logo maksimal 2 MB.');
    }

    if (!function_exists('finfo_open') || !isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return array('success' => false, 'filename' => null, 'error' => 'Berkas logo tidak valid.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowedTypes = array('image/jpeg' => 'jpg', 'image/png' => 'png');
    if (!isset($allowedTypes[$mime])) {
        return array('success' => false, 'filename' => null, 'error' => 'Logo hanya boleh berupa gambar JPG atau PNG.');
    }

    try {
        $random = bin2hex(random_bytes(10));
    } catch (Exception $exception) {
        $random = str_replace('.', '', uniqid('', true));
    }

    $filename = 'logo_' . date('YmdHis') . '_' . $random . '.' . $allowedTypes[$mime];
    $directory = ROOT_PATH . '/assets/uploads/logo';
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
        return array('success' => false, 'filename' => null, 'error' => 'Folder logo tidak dapat dibuat.');
    }

    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        return array('success' => false, 'filename' => null, 'error' => 'Logo gagal disimpan.');
    }

    return array('success' => true, 'filename' => $filename, 'error' => null);
}

/**
 * Menghapus file logo upload lama bila file masih berada pada folder upload logo.
 *
 * @param string|null $filename
 * @return void
 */
function remove_school_logo($filename)
{
    $filename = basename((string) $filename);
    if ($filename === '') {
        return;
    }

    $path = ROOT_PATH . '/assets/uploads/logo/' . $filename;
    if (is_file($path)) {
        @unlink($path);
    }
}

/**
 * Menghitung denda otomatis berdasarkan jumlah hari setelah jatuh tempo.
 *
 * @param string|null $dueDate
 * @param string|null $paymentDate
 * @return float
 */
function calculate_late_fee($dueDate, $paymentDate = null, $dailyFee = null)
{
    if (empty($dueDate)) {
        return 0;
    }

    $dueTimestamp = strtotime($dueDate . ' 23:59:59');
    $paymentTimestamp = strtotime(($paymentDate ?: date('Y-m-d')) . ' 00:00:00');
    if ($dueTimestamp === false || $paymentTimestamp === false || $paymentTimestamp <= $dueTimestamp) {
        return 0;
    }

    $daysLate = (int) floor(($paymentTimestamp - $dueTimestamp) / 86400);
    return (float) ($daysLate * ($dailyFee === null ? DAILY_LATE_FEE : max(0, (float) $dailyFee)));
}

/**
 * Membuat notifikasi database untuk pengguna tertentu atau semua pengguna.
 *
 * @param mysqli $conn
 * @param int|null $idUser Null berarti notifikasi umum untuk admin/petugas.
 * @param string $title
 * @param string $message
 * @param string $category
 * @param string|null $link
 * @return bool
 */
function create_notification($conn, $idUser, $title, $message, $category = 'sistem', $link = null)
{
    $allowedCategories = array('pembayaran', 'tagihan', 'siswa', 'sistem', 'laporan');
    if (!in_array($category, $allowedCategories, true)) {
        $category = 'sistem';
    }

    $statement = mysqli_prepare($conn, 'INSERT INTO notifikasi (id_user, judul, pesan, kategori, tautan) VALUES (?, ?, ?, ?, ?)');
    if (!$statement) {
        return false;
    }

    mysqli_stmt_bind_param($statement, 'issss', $idUser, $title, $message, $category, $link);
    $result = mysqli_stmt_execute($statement);
    mysqli_stmt_close($statement);
    return $result;
}

/**
 * Menyimpan jejak aktivitas pengguna.
 *
 * @param mysqli $conn
 * @param int|null $idUser
 * @param string $activity
 * @param string|null $description
 * @return bool
 */
function log_activity($conn, $idUser, $activity, $description = null)
{
    $ipAddress = isset($_SERVER['REMOTE_ADDR']) ? substr($_SERVER['REMOTE_ADDR'], 0, 45) : null;
    $statement = mysqli_prepare($conn, 'INSERT INTO log_aktivitas (id_user, aktivitas, deskripsi, ip_address) VALUES (?, ?, ?, ?)');
    if (!$statement) {
        return false;
    }

    mysqli_stmt_bind_param($statement, 'isss', $idUser, $activity, $description, $ipAddress);
    $result = mysqli_stmt_execute($statement);
    mysqli_stmt_close($statement);
    return $result;
}

/**
 * Membuat nomor tagihan SPP unik.
 *
 * @param mysqli $conn
 * @param string $month
 * @param int $year
 * @return string
 */
function generate_bill_number($conn, $month, $year)
{
    $monthCode = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $month), 0, 3));
    $base = 'TGH-' . $year . '-' . ($monthCode !== '' ? $monthCode : 'SPP');
    $like = $base . '%';
    $sequence = 1;
    $statement = mysqli_prepare($conn, 'SELECT no_tagihan FROM tagihan_spp WHERE no_tagihan LIKE ? ORDER BY id DESC LIMIT 1');
    if ($statement) {
        mysqli_stmt_bind_param($statement, 's', $like);
        mysqli_stmt_execute($statement);
        $result = mysqli_stmt_get_result($statement);
        $row = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($statement);
        if ($row && preg_match('/(\d{3})$/', $row['no_tagihan'], $matches)) {
            $sequence = (int) $matches[1] + 1;
        }
    }
    return $base . '-' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
}

/**
 * Label status tagihan untuk antarmuka.
 *
 * @param string $status
 * @return string
 */
function bill_status_label($status)
{
    $labels = array('belum_bayar' => 'Belum Bayar', 'pending' => 'Menunggu', 'lunas' => 'Lunas', 'terlambat' => 'Terlambat');
    return isset($labels[$status]) ? $labels[$status] : '-';
}

/** Mengambil nilai konfigurasi sistem dari database. */
function get_system_setting($conn, $key, $default = null)
{
    $statement = @mysqli_prepare($conn, 'SELECT nilai_konfigurasi FROM konfigurasi_sistem WHERE nama_konfigurasi = ? LIMIT 1');
    if (!$statement) { return $default; }
    mysqli_stmt_bind_param($statement, 's', $key);
    mysqli_stmt_execute($statement);
    $result = mysqli_stmt_get_result($statement);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($statement);
    return $row ? $row['nilai_konfigurasi'] : $default;
}

/** Menyimpan konfigurasi sistem berbasis key-value. */
function set_system_setting($conn, $key, $value)
{
    $statement = @mysqli_prepare($conn, 'INSERT INTO konfigurasi_sistem (nama_konfigurasi, nilai_konfigurasi) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai_konfigurasi = VALUES(nilai_konfigurasi)');
    if (!$statement) { return false; }
    mysqli_stmt_bind_param($statement, 'ss', $key, $value);
    $result = mysqli_stmt_execute($statement);
    mysqli_stmt_close($statement);
    return $result;
}

/** Menghitung nominal diskon/keringanan aktif untuk siswa. */
function get_student_discount($conn, $studentId, $baseAmount, $date = null)
{
    $date = $date ?: date('Y-m-d');
    $query = "SELECT * FROM keringanan_spp WHERE id_siswa = " . (int) $studentId . " AND status = 'aktif' AND (tanggal_mulai IS NULL OR tanggal_mulai <= '" . mysqli_real_escape_string($conn, $date) . "') AND (tanggal_selesai IS NULL OR tanggal_selesai >= '" . mysqli_real_escape_string($conn, $date) . "') ORDER BY id DESC LIMIT 1";
    $result = @mysqli_query($conn, $query);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    if (!$row) { return array('amount' => 0, 'plan' => null); }
    $amount = 0;
    if ($row['jenis'] === 'diskon_persen' || $row['jenis'] === 'beasiswa') {
        $percent = $row['jenis'] === 'beasiswa' && (float) $row['persentase'] <= 0 ? 100 : (float) $row['persentase'];
        $amount = ((float) $baseAmount * $percent) / 100;
    } else {
        $amount = (float) $row['nominal'];
    }
    return array('amount' => min((float) $baseAmount, $amount), 'plan' => $row);
}
