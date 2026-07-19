<?php
/**
 * Export laporan SPP ke dokumen PDF tanpa library eksternal.
 * Hak akses: admin.
 */

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helper.php';

/**
 * Mengubah string UTF-8 menjadi teks aman untuk font PDF bawaan.
 *
 * @param string $text
 * @return string
 */
function pdf_text($text)
{
    $text = strip_tags((string) $text);
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted !== false) { $text = $converted; }
    }
    $text = str_replace(array('\\', '(', ')', "\r", "\n"), array('\\\\', '\\(', '\\)', '', ' '), $text);
    return $text;
}

/**
 * Menyusun dokumen PDF sederhana dengan font Helvetica internal PDF.
 *
 * @param string $title
 * @param array $lines
 * @return string
 */
function build_report_pdf($title, $lines)
{
    $wrappedLines = array();
    foreach ($lines as $line) {
        $parts = wordwrap((string) $line, 96, "\n", true);
        foreach (explode("\n", $parts) as $part) { $wrappedLines[] = $part; }
    }
    if (empty($wrappedLines)) { $wrappedLines[] = 'Tidak ada data laporan.'; }
    $linePerPage = 46;
    $pages = array_chunk($wrappedLines, $linePerPage);
    $objects = array();
    $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
    $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';
    $kids = array();

    foreach ($pages as $index => $pageLines) {
        $pageId = 5 + ($index * 2);
        $contentId = $pageId + 1;
        $kids[] = $pageId . ' 0 R';
        $content = "BT\n/F2 16 Tf\n50 795 Td\n(" . pdf_text($title) . ") Tj\nET\n";
        $content .= "BT\n/F1 9 Tf\n";
        $y = 770;
        foreach ($pageLines as $line) {
            $content .= "1 0 0 1 50 {$y} Tm\n(" . pdf_text($line) . ") Tj\n";
            $y -= 15;
        }
        $content .= "ET\n";
        $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $contentId . ' 0 R >>';
        $objects[$contentId] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream";
    }

    $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($pages) . ' >>';
    ksort($objects);
    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = array(0);
    $maximumObject = max(array_keys($objects));
    for ($id = 1; $id <= $maximumObject; $id++) {
        $offsets[$id] = strlen($pdf);
        $pdf .= $id . " 0 obj\n" . $objects[$id] . "\nendobj\n";
    }
    $xrefOffset = strlen($pdf);
    $pdf .= 'xref' . "\n0 " . ($maximumObject + 1) . "\n0000000000 65535 f \n";
    for ($id = 1; $id <= $maximumObject; $id++) { $pdf .= sprintf('%010d 00000 n ', $offsets[$id]) . "\n"; }
    $pdf .= "trailer\n<< /Size " . ($maximumObject + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";
    return $pdf;
}

$jenis = isset($_GET['jenis']) ? $_GET['jenis'] : 'pemasukan';
$allowedTypes = array('pemasukan', 'transaksi', 'kelas', 'status');
if (!in_array($jenis, $allowedTypes, true)) { $jenis = 'pemasukan'; }
$startDate = isset($_GET['mulai']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['mulai']) ? $_GET['mulai'] : '';
$endDate = isset($_GET['selesai']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['selesai']) ? $_GET['selesai'] : '';
$idKelas = isset($_GET['kelas']) ? max(0, (int) $_GET['kelas']) : 0;
$conditions = array('1 = 1');
if ($idKelas > 0) { $conditions[] = 's.id_kelas = ' . $idKelas; }
if ($startDate !== '') { $conditions[] = "DATE(COALESCE(p.tanggal_bayar, p.created_at)) >= '" . mysqli_real_escape_string($conn, $startDate) . "'"; }
if ($endDate !== '') { $conditions[] = "DATE(COALESCE(p.tanggal_bayar, p.created_at)) <= '" . mysqli_real_escape_string($conn, $endDate) . "'"; }
if ($jenis === 'pemasukan') { $conditions[] = "p.status IN ('lunas', 'terlambat')"; }
$whereSql = implode(' AND ', $conditions);
$schoolName = (string) db_scalar($conn, 'SELECT nama_sekolah FROM pengaturan ORDER BY id ASC LIMIT 1', 'SMK Insan Cendekia Parung Panjang');
$titles = array('pemasukan' => 'LAPORAN PEMASUKAN SPP', 'transaksi' => 'LAPORAN TRANSAKSI PEMBAYARAN', 'kelas' => 'LAPORAN PEMBAYARAN PER KELAS', 'status' => 'LAPORAN STATUS PEMBAYARAN');
$title = $titles[$jenis];
$period = ($startDate ? format_tanggal_indonesia($startDate) : 'Semua tanggal') . ' - ' . ($endDate ? format_tanggal_indonesia($endDate) : format_tanggal_indonesia(date('Y-m-d')));
$lines = array($schoolName, $title, 'Periode: ' . $period, str_repeat('-', 92));
$revenueConditions = $whereSql . ($jenis === 'pemasukan' ? '' : " AND p.status IN ('lunas', 'terlambat')");
$totalRevenue = (float) db_scalar($conn, "SELECT COALESCE(SUM(p.total_bayar),0) FROM pembayaran_spp p INNER JOIN siswa s ON s.id = p.id_siswa WHERE {$revenueConditions}");
$totalTransactions = (int) db_scalar($conn, "SELECT COUNT(*) FROM pembayaran_spp p INNER JOIN siswa s ON s.id = p.id_siswa WHERE {$whereSql}");
$lines[] = 'Total pemasukan: ' . format_rupiah($totalRevenue);
$lines[] = 'Jumlah transaksi: ' . number_format($totalTransactions, 0, ',', '.');
$lines[] = str_repeat('-', 92);

if ($jenis === 'kelas') {
    $lines[] = 'NO  KELAS                           JUMLAH TRANSAKSI     TOTAL PEMASUKAN';
    $query = "SELECT k.nama_kelas, COUNT(p.id) AS jumlah, COALESCE(SUM(p.total_bayar),0) AS total FROM pembayaran_spp p INNER JOIN siswa s ON s.id = p.id_siswa INNER JOIN kelas k ON k.id = s.id_kelas WHERE {$revenueConditions} GROUP BY k.id ORDER BY total DESC";
    $result = mysqli_query($conn, $query); $number = 1;
    if ($result) { while ($row = mysqli_fetch_assoc($result)) { $lines[] = str_pad((string) $number++, 4) . str_pad($row['nama_kelas'], 32) . str_pad((string) $row['jumlah'], 22) . format_rupiah($row['total']); } }
} elseif ($jenis === 'status') {
    $lines[] = 'NO  STATUS PEMBAYARAN              JUMLAH TRANSAKSI     TOTAL NOMINAL';
    $query = "SELECT p.status, COUNT(p.id) AS jumlah, COALESCE(SUM(p.total_bayar),0) AS total FROM pembayaran_spp p INNER JOIN siswa s ON s.id = p.id_siswa WHERE {$whereSql} GROUP BY p.status ORDER BY jumlah DESC";
    $result = mysqli_query($conn, $query); $number = 1;
    if ($result) { while ($row = mysqli_fetch_assoc($result)) { $lines[] = str_pad((string) $number++, 4) . str_pad(payment_status_label($row['status']), 32) . str_pad((string) $row['jumlah'], 22) . format_rupiah($row['total']); } }
} else {
    $lines[] = 'NO  TANGGAL       TRANSAKSI          SISWA / KELAS                  TOTAL          STATUS';
    $query = "SELECT p.*, s.nama_siswa, k.nama_kelas FROM pembayaran_spp p INNER JOIN siswa s ON s.id = p.id_siswa INNER JOIN kelas k ON k.id = s.id_kelas WHERE {$whereSql} ORDER BY COALESCE(p.tanggal_bayar,p.created_at) DESC, p.id DESC LIMIT 250";
    $result = mysqli_query($conn, $query); $number = 1;
    if ($result) { while ($row = mysqli_fetch_assoc($result)) { $student = substr($row['nama_siswa'] . ' / ' . $row['nama_kelas'], 0, 29); $lines[] = str_pad((string) $number++, 4) . str_pad(format_tanggal_indonesia($row['tanggal_bayar'] ?: $row['created_at']), 14) . str_pad($row['no_transaksi'], 20) . str_pad($student, 33) . str_pad(format_rupiah($row['total_bayar']), 15) . payment_status_label($row['status']); } }
}
if (count($lines) <= 7) { $lines[] = 'Tidak ada data sesuai filter laporan.'; }
$lines[] = str_repeat('-', 92); $lines[] = 'Diekspor pada: ' . format_tanggal_indonesia(date('Y-m-d H:i:s'), true);
$pdf = build_report_pdf($title, $lines);
$filename = strtolower(str_replace(' ', '_', $jenis)) . '_spp_' . date('Ymd_His') . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, max-age=0, must-revalidate');
echo $pdf;
exit;
