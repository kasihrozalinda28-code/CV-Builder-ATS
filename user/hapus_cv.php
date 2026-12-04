
<?php
session_start();
require_once "../koneksi.php";

// ========================================
// 1. CEK LOGIN USER
// ========================================
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role_id']) ||
    $_SESSION['role_id'] != 2
) {
    header("Location: ../auth/login.php");
    exit;
}

// ========================================
// 2. HANYA MENERIMA POST
// ========================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: riwayat_cv.php");
    exit;
}

// ========================================
// 3. VALIDASI TOKEN KEAMANAN
// ========================================
if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token']
    )
) {
    header("Location: riwayat_cv.php?gagal_hapus=1");
    exit;
}

// ========================================
// 4. AMBIL ID USER DAN CV
// ========================================
$user_id = (int) $_SESSION['user_id'];
$cv_id = filter_input(INPUT_POST, 'cv_id', FILTER_VALIDATE_INT);

if (!$cv_id || $cv_id <= 0) {
    header("Location: riwayat_cv.php?gagal_hapus=1");
    exit;
}

// Mengaktifkan laporan error MySQLi
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    // ========================================
    // 5. MULAI TRANSAKSI
    // ========================================
    $conn->begin_transaction();

    // ========================================
    // 6. CEK KEPEMILIKAN CV
    // ========================================
    $stmt = $conn->prepare("
        SELECT cv_id
        FROM cv
        WHERE cv_id = ? AND user_id = ?
        FOR UPDATE
    ");

    $stmt->bind_param("ii", $cv_id, $user_id);
    $stmt->execute();

    $hasil = $stmt->get_result();

    if ($hasil->num_rows === 0) {
        $stmt->close();
        throw new Exception("CV tidak ditemukan atau bukan milik user.");
    }

    $stmt->close();

    // ========================================
    // 7. HAPUS DATA TEKNOLOGI PROYEK
    // ========================================
    $stmt = $conn->prepare("
        DELETE pt
        FROM proyek_teknologi pt
        INNER JOIN proyek p
            ON pt.proyek_id = p.proyek_id
        WHERE p.cv_id = ?
    ");

    $stmt->bind_param("i", $cv_id);
    $stmt->execute();
    $stmt->close();

    // ========================================
    // 8. HAPUS DATA PENDIDIKAN
    // ========================================
    $stmt = $conn->prepare("
        DELETE FROM pendidikan
        WHERE cv_id = ?
    ");

    $stmt->bind_param("i", $cv_id);
    $stmt->execute();
    $stmt->close();

    // ========================================
    // 9. HAPUS DATA PENGALAMAN KERJA
    // ========================================
    $stmt = $conn->prepare("
        DELETE FROM pengalaman_kerja
        WHERE cv_id = ?
    ");

    $stmt->bind_param("i", $cv_id);
    $stmt->execute();
    $stmt->close();

    // ========================================
    // 10. HAPUS DATA ORGANISASI
    // ========================================
    $stmt = $conn->prepare("
        DELETE FROM organisasi
        WHERE cv_id = ?
    ");

    $stmt->bind_param("i", $cv_id);
    $stmt->execute();
    $stmt->close();

    // ========================================
    // 11. HAPUS DATA KETERAMPILAN
    // ========================================
    $stmt = $conn->prepare("
        DELETE FROM keterampilan
        WHERE cv_id = ?
    ");

    $stmt->bind_param("i", $cv_id);
    $stmt->execute();
    $stmt->close();

    // ========================================
    // 12. HAPUS DATA SERTIFIKAT
    // ========================================
    $stmt = $conn->prepare("
        DELETE FROM sertifikat
        WHERE cv_id = ?
    ");

    $stmt->bind_param("i", $cv_id);
    $stmt->execute();
    $stmt->close();

    // ========================================
    // 13. HAPUS DATA PROYEK
    // ========================================
    $stmt = $conn->prepare("
        DELETE FROM proyek
        WHERE cv_id = ?
    ");

    $stmt->bind_param("i", $cv_id);
    $stmt->execute();
    $stmt->close();

    // ========================================
    // 14. HAPUS CV UTAMA
    // ========================================
    $stmt = $conn->prepare("
        DELETE FROM cv
        WHERE cv_id = ? AND user_id = ?
    ");

    $stmt->bind_param("ii", $cv_id, $user_id);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        $stmt->close();
        throw new Exception("CV gagal dihapus.");
    }

    $stmt->close();

    // ========================================
    // 15. SIMPAN PERUBAHAN
    // ========================================
    $conn->commit();

    header("Location: riwayat_cv.php?berhasil_hapus=1");
    exit;

} catch (Throwable $e) {

    // Batalkan seluruh proses jika terjadi kesalahan
    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        error_log("Rollback gagal: " . $rollbackError->getMessage());
    }

    error_log("Gagal menghapus CV: " . $e->getMessage());

    header("Location: riwayat_cv.php?gagal_hapus=1");
    exit;
}
?>
