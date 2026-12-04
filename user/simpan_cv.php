
<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: buat_cv.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function ambil($nama) {
    return trim($_POST[$nama] ?? '');
}

// Fungsi upload foto
function uploadGambar($field, $subfolder) {

    if (
        !isset($_FILES[$field]) ||
        $_FILES[$field]['error'] == UPLOAD_ERR_NO_FILE
    ) {
        return NULL;
    }

    if ($_FILES[$field]['error'] != UPLOAD_ERR_OK) {
        throw new Exception("File gagal diunggah.");
    }

    if ($_FILES[$field]['size'] > 2 * 1024 * 1024) {
        throw new Exception("Ukuran gambar maksimal 2 MB.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES[$field]['tmp_name']);

    $jenis = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png'
    ];

    if (!isset($jenis[$mime])) {
        throw new Exception("Format gambar harus JPG atau PNG.");
    }

    $folder = __DIR__ . '/' . $subfolder . '/';

    if (!is_dir($folder)) {
        if (!mkdir($folder, 0755, true)) {
            throw new Exception("Folder upload gagal dibuat.");
        }
    }

    $nama_file = bin2hex(random_bytes(16)) . '.' . $jenis[$mime];

    if (!move_uploaded_file(
        $_FILES[$field]['tmp_name'],
        $folder . $nama_file
    )) {
        throw new Exception("Gambar gagal disimpan.");
    }

    return $subfolder . '/' . $nama_file;
}

$user_id = $_SESSION['user_id'];

// Validasi data wajib
$judul_cv = ambil('judul_cv');
$nama_lengkap = ambil('nama_lengkap');
$email_cv = ambil('email_cv');
$nomor_hp = ambil('nomor_hp');
$nama_institusi = ambil('nama_institusi');
$template_id = (int) ($_POST['template_id'] ?? 0);

if (
    $judul_cv == '' ||
    $nama_lengkap == '' ||
    !filter_var($email_cv, FILTER_VALIDATE_EMAIL) ||
    $nomor_hp == '' ||
    $nama_institusi == '' ||
    $template_id <= 0
) {
    die("Data wajib belum lengkap. Silakan kembali dan periksa formulir.");
}

// Informasi pribadi
$alamat = ambil('alamat');
$kota = ambil('kota');
$linkedin = ambil('linkedin');
$portofolio = ambil('portofolio');
$profil = ambil('profil_singkat');

$foto = NULL;
$foto_sertifikat = NULL;
$file_terunggah = [];

try {

    // Upload foto profil
    $foto = uploadGambar('foto', 'uploads');

    if ($foto !== NULL) {
        $file_terunggah[] = __DIR__ . '/' . $foto;
    }

    // Upload foto sertifikat
    $nama_sertifikat = ambil('nama_sertifikat');

    if ($nama_sertifikat != '') {

        $foto_sertifikat = uploadGambar(
            'foto_sertifikat',
            'uploads/sertifikat'
        );

        if ($foto_sertifikat !== NULL) {
            $file_terunggah[] = __DIR__ . '/' . $foto_sertifikat;
        }

    } elseif (
        isset($_FILES['foto_sertifikat']) &&
        $_FILES['foto_sertifikat']['error'] != UPLOAD_ERR_NO_FILE
    ) {
        throw new Exception(
            "Isi nama sertifikat terlebih dahulu."
        );
    }

    mysqli_begin_transaction($conn);

    // 1. Simpan data CV utama
    $sql = "INSERT INTO cv
        (user_id, template_id, judul_cv, nama_lengkap,
        email_cv, nomor_hp, alamat, kota, foto,
        linkedin, portofolio, profil_singkat)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "iissssssssss",
        $user_id,
        $template_id,
        $judul_cv,
        $nama_lengkap,
        $email_cv,
        $nomor_hp,
        $alamat,
        $kota,
        $foto,
        $linkedin,
        $portofolio,
        $profil
    );

    mysqli_stmt_execute($stmt);

    $cv_id = mysqli_insert_id($conn);

    // 2. Simpan pendidikan
    if ($nama_institusi != '') {

        $jurusan = ambil('jurusan');
        $jenjang = ambil('jenjang');

        $tahun_masuk = ambil('tahun_masuk');
        $tahun_selesai = ambil('tahun_selesai');
        $ipk = ambil('ipk');

        $tahun_masuk = $tahun_masuk === '' ? NULL : (int)$tahun_masuk;
        $tahun_selesai = $tahun_selesai === '' ? NULL : (int)$tahun_selesai;
        $ipk = $ipk === '' ? NULL : (float)$ipk;

        $stmt = mysqli_prepare($conn,
            "INSERT INTO pendidikan
            (cv_id, nama_institusi, jurusan, jenjang,
            tahun_masuk, tahun_selesai, ipk)
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt, "isssiid",
            $cv_id, $nama_institusi, $jurusan, $jenjang,
            $tahun_masuk, $tahun_selesai, $ipk
        );

        mysqli_stmt_execute($stmt);
    }

    // 3. Simpan pengalaman kerja
    $perusahaan = ambil('nama_perusahaan');

    if ($perusahaan != '') {

        $posisi = ambil('posisi');
        $lokasi = ambil('lokasi_kerja');
        $mulai = ambil('tanggal_mulai_kerja') ?: NULL;
        $selesai = ambil('tanggal_selesai_kerja') ?: NULL;
        $deskripsi = ambil('deskripsi_kerja');

        $stmt = mysqli_prepare($conn,
            "INSERT INTO pengalaman_kerja
            (cv_id, nama_perusahaan, posisi, lokasi,
            tanggal_mulai, tanggal_selesai, deskripsi)
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt, "issssss",
            $cv_id, $perusahaan, $posisi, $lokasi,
            $mulai, $selesai, $deskripsi
        );

        mysqli_stmt_execute($stmt);
    }

    // 4. Simpan organisasi
    $nama_organisasi = ambil('nama_organisasi');

    if ($nama_organisasi != '') {

        $jabatan = ambil('jabatan_organisasi');
        $mulai = ambil('tanggal_mulai_organisasi') ?: NULL;
        $selesai = ambil('tanggal_selesai_organisasi') ?: NULL;
        $deskripsi = ambil('deskripsi_organisasi');

        $stmt = mysqli_prepare($conn,
            "INSERT INTO organisasi
            (cv_id, nama_organisasi, jabatan,
            tanggal_mulai, tanggal_selesai, deskripsi)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt, "isssss",
            $cv_id, $nama_organisasi, $jabatan,
            $mulai, $selesai, $deskripsi
        );

        mysqli_stmt_execute($stmt);
    }

    // 5. Simpan beberapa keterampilan
    $daftar_nama = $_POST['nama_keterampilan'] ?? [];
    $daftar_jenis = $_POST['jenis_keterampilan'] ?? [];

    if (is_array($daftar_nama) && is_array($daftar_jenis)) {

        $stmt = mysqli_prepare($conn,
            "INSERT INTO keterampilan
            (cv_id, nama_keterampilan, jenis_keterampilan)
            VALUES (?, ?, ?)"
        );

        foreach ($daftar_nama as $index => $nama) {

            $nama = trim($nama);
            $jenis = trim($daftar_jenis[$index] ?? '');

            if ($nama != '' && $jenis != '') {

                mysqli_stmt_bind_param(
                    $stmt, "iss",
                    $cv_id, $nama, $jenis
                );

                mysqli_stmt_execute($stmt);
            }
        }
    }

    // 6. Simpan sertifikat menggunakan foto
    if ($nama_sertifikat != '') {

        $penerbit = ambil('penerbit');
        $tahun = ambil('tahun_sertifikat');
        $tahun = $tahun === '' ? NULL : (int)$tahun;

        $stmt = mysqli_prepare($conn,
            "INSERT INTO sertifikat
            (cv_id, nama_sertifikat, penerbit, tahun, foto_sertifikat)
            VALUES (?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt, "issis",
            $cv_id,
            $nama_sertifikat,
            $penerbit,
            $tahun,
            $foto_sertifikat
        );

        mysqli_stmt_execute($stmt);
    }

    // 7. Simpan proyek
    $nama_proyek = ambil('nama_proyek');

    if ($nama_proyek != '') {

        $peran = ambil('peran_proyek');
        $deskripsi = ambil('deskripsi_proyek');

        $stmt = mysqli_prepare($conn,
            "INSERT INTO proyek
            (cv_id, nama_proyek, peran, deskripsi)
            VALUES (?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt, "isss",
            $cv_id, $nama_proyek, $peran, $deskripsi
        );

        mysqli_stmt_execute($stmt);

        $proyek_id = mysqli_insert_id($conn);

        // 8. Simpan teknologi proyek
        $teknologi = ambil('teknologi_proyek');

        if ($teknologi != '') {

            $daftar_teknologi = explode(',', $teknologi);

            $stmt_teknologi = mysqli_prepare($conn,
                "INSERT INTO proyek_teknologi
                (proyek_id, nama_teknologi)
                VALUES (?, ?)"
            );

            foreach ($daftar_teknologi as $nama_teknologi) {

                $nama_teknologi = trim($nama_teknologi);

                if ($nama_teknologi != '') {

                    mysqli_stmt_bind_param(
                        $stmt_teknologi,
                        "is",
                        $proyek_id,
                        $nama_teknologi
                    );

                    mysqli_stmt_execute($stmt_teknologi);
                }
            }
        }
    }

    // Simpan seluruh transaksi
    mysqli_commit($conn);

    header("Location: riwayat_cv.php?berhasil=1");
    exit;

} catch (Throwable $e) {

    try {
        mysqli_rollback($conn);
    } catch (Throwable $rollbackError) {
        // Abaikan jika transaksi belum dimulai
    }

    // Hapus file upload jika penyimpanan CV gagal
    foreach ($file_terunggah as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }

    die("CV gagal disimpan: " . htmlspecialchars($e->getMessage()));
}
?>
