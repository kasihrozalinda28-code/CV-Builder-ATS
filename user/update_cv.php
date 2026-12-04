
<?php
session_start();
require_once "../koneksi.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ==================================================
// 1. CEK LOGIN USER
// ==================================================
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role_id']) ||
    $_SESSION['role_id'] != 2
) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// ==================================================
// 2. CEK METODE POST
// ==================================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: riwayat_cv.php");
    exit;
}

$cv_id = isset($_POST['cv_id']) ? (int) $_POST['cv_id'] : 0;

if ($cv_id <= 0) {
    die("ID CV tidak valid.");
}

// ==================================================
// 3. FUNGSI BANTUAN
// ==================================================
function ambilPost($nama) {
    return trim($_POST[$nama] ?? '');
}

function nilaiNull($nilai) {
    return $nilai === '' ? null : $nilai;
}

function tanggalNull($nilai) {
    if ($nilai === '') {
        return null;
    }

    $date = DateTime::createFromFormat('Y-m-d', $nilai);

    if (!$date || $date->format('Y-m-d') !== $nilai) {
        throw new Exception("Format tanggal tidak valid.");
    }

    return $nilai;
}

function uploadGambarUpdate($field, $folder) {
    if (
        !isset($_FILES[$field]) ||
        $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Upload gambar gagal.");
    }

    if ($_FILES[$field]['size'] > 2 * 1024 * 1024) {
        throw new Exception("Ukuran gambar maksimal 2 MB.");
    }

    $tmp = $_FILES[$field]['tmp_name'];

    $info = getimagesize($tmp);

    if ($info === false) {
        throw new Exception("File yang diunggah bukan gambar.");
    }

    $mime = $info['mime'];

    $ekstensi = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png'
    ];

    if (!isset($ekstensi[$mime])) {
        throw new Exception("Format gambar harus JPG atau PNG.");
    }

    $namaFile = bin2hex(random_bytes(12)) . '.' . $ekstensi[$mime];

    $folderFisik = __DIR__ . '/' . trim($folder, '/');

    if (!is_dir($folderFisik)) {
        if (!mkdir($folderFisik, 0775, true)) {
            throw new Exception("Folder upload tidak dapat dibuat.");
        }
    }

    $tujuan = $folderFisik . '/' . $namaFile;

    if (!move_uploaded_file($tmp, $tujuan)) {
        throw new Exception("Gagal menyimpan gambar.");
    }

    return trim($folder, '/') . '/' . $namaFile;
}

// ==================================================
// 4. VARIABEL FILE BARU
// ==================================================
$fileBaru = [];

// ==================================================
// 5. MULAI PROSES UPDATE
// ==================================================
try {

    // ----------------------------------------------
    // PASTIKAN CV MILIK USER YANG LOGIN
    // ----------------------------------------------
    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM cv
         WHERE cv_id = ? AND user_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "ii", $cv_id, $user_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $cvLama = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$cvLama) {
        throw new Exception(
            "CV tidak ditemukan atau bukan milik akun Anda."
        );
    }

    // ----------------------------------------------
    // AMBIL DATA FORM
    // ----------------------------------------------
    $judul_cv = ambilPost('judul_cv');
    $nama_lengkap = ambilPost('nama_lengkap');
    $email_cv = ambilPost('email_cv');
    $nomor_hp = ambilPost('nomor_hp');

    $alamat = nilaiNull(ambilPost('alamat'));
    $kota = nilaiNull(ambilPost('kota'));
    $linkedin = nilaiNull(ambilPost('linkedin'));
    $portofolio = nilaiNull(ambilPost('portofolio'));
    $profil_singkat = nilaiNull(ambilPost('profil_singkat'));

    $template_id = (int) ($_POST['template_id'] ?? 0);

    if (
        $judul_cv === '' ||
        $nama_lengkap === '' ||
        $email_cv === '' ||
        $nomor_hp === '' ||
        !filter_var($email_cv, FILTER_VALIDATE_EMAIL)
    ) {
        throw new Exception(
            "Lengkapi data pribadi dan pastikan email valid."
        );
    }

    if ($template_id <= 0) {
        throw new Exception("Silakan pilih template CV.");
    }

    // ----------------------------------------------
    // VALIDASI TEMPLATE
    // ----------------------------------------------
    $stmt = mysqli_prepare(
        $conn,
        "SELECT template_id FROM template
         WHERE template_id = ?
         AND (status = 'aktif' OR template_id = ?)
         LIMIT 1"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $template_id,
        $cvLama['template_id']
    );

    mysqli_stmt_execute($stmt);

    $templateResult = mysqli_stmt_get_result($stmt);
    $templateAda = mysqli_fetch_assoc($templateResult);

    mysqli_stmt_close($stmt);

    if (!$templateAda) {
        throw new Exception(
            "Template tidak tersedia atau tidak aktif."
        );
    }

    // ----------------------------------------------
    // FOTO PROFIL
    // ----------------------------------------------
    $foto = $cvLama['foto'];

    $fotoBaru = uploadGambarUpdate('foto', 'uploads');

    if ($fotoBaru !== null) {
        $foto = $fotoBaru;
        $fileBaru[] = __DIR__ . '/' . $fotoBaru;
    }

    // ----------------------------------------------
    // FOTO SERTIFIKAT
    // ----------------------------------------------
    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM sertifikat
         WHERE cv_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "i", $cv_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $sertifikatLama = mysqli_fetch_assoc($result) ?: [];

    mysqli_stmt_close($stmt);

    $fotoSertifikat = $sertifikatLama['foto_sertifikat'] ?? null;

    $fotoSertifikatBaru = uploadGambarUpdate(
        'foto_sertifikat',
        'uploads/sertifikat'
    );

    if ($fotoSertifikatBaru !== null) {
        $fotoSertifikat = $fotoSertifikatBaru;
        $fileBaru[] = __DIR__ . '/' . $fotoSertifikatBaru;
    }

    // ==================================================
    // 6. DATA PENDIDIKAN
    // ==================================================
    $nama_institusi = ambilPost('nama_institusi');

    if ($nama_institusi === '') {
        throw new Exception(
            "Nama institusi pendidikan wajib diisi."
        );
    }

    $jurusan = nilaiNull(ambilPost('jurusan'));
    $jenjang = nilaiNull(ambilPost('jenjang'));

    $tahun_masuk = nilaiNull(ambilPost('tahun_masuk'));
    $tahun_selesai = nilaiNull(ambilPost('tahun_selesai'));

    $ipk = nilaiNull(ambilPost('ipk'));

    if (
        $tahun_masuk !== null &&
        !preg_match('/^\d{4}$/', $tahun_masuk)
    ) {
        throw new Exception(
            "Tahun masuk harus terdiri dari 4 angka."
        );
    }

    if (
        $tahun_selesai !== null &&
        !preg_match('/^\d{4}$/', $tahun_selesai)
    ) {
        throw new Exception(
            "Tahun selesai harus terdiri dari 4 angka."
        );
    }

    if ($ipk !== null) {
        if (!is_numeric($ipk) || $ipk < 0 || $ipk > 9.99) {
            throw new Exception("Nilai IPK tidak valid.");
        }
    }

    // ==================================================
    // 7. DATA PENGALAMAN KERJA
    // ==================================================
    $nama_perusahaan = ambilPost('nama_perusahaan');
    $posisi = nilaiNull(ambilPost('posisi'));
    $lokasi_kerja = nilaiNull(ambilPost('lokasi_kerja'));

    $tanggal_mulai_kerja = tanggalNull(
        ambilPost('tanggal_mulai_kerja')
    );

    $tanggal_selesai_kerja = tanggalNull(
        ambilPost('tanggal_selesai_kerja')
    );

    $deskripsi_kerja = nilaiNull(
        ambilPost('deskripsi_kerja')
    );

    // ==================================================
    // 8. DATA ORGANISASI
    // ==================================================
    $nama_organisasi = ambilPost('nama_organisasi');

    $jabatan_organisasi = nilaiNull(
        ambilPost('jabatan_organisasi')
    );

    $tanggal_mulai_organisasi = tanggalNull(
        ambilPost('tanggal_mulai_organisasi')
    );

    $tanggal_selesai_organisasi = tanggalNull(
        ambilPost('tanggal_selesai_organisasi')
    );

    $deskripsi_organisasi = nilaiNull(
        ambilPost('deskripsi_organisasi')
    );

    // ==================================================
    // 9. DATA SERTIFIKAT
    // ==================================================
    $nama_sertifikat = ambilPost('nama_sertifikat');

    $penerbit = nilaiNull(ambilPost('penerbit'));
    $tahun_sertifikat = nilaiNull(
        ambilPost('tahun_sertifikat')
    );

    if (
        $tahun_sertifikat !== null &&
        !preg_match('/^\d{4}$/', $tahun_sertifikat)
    ) {
        throw new Exception(
            "Tahun sertifikat harus terdiri dari 4 angka."
        );
    }

    // ==================================================
    // 10. DATA PROYEK
    // ==================================================
    $nama_proyek = ambilPost('nama_proyek');

    $peran_proyek = nilaiNull(
        ambilPost('peran_proyek')
    );

    $deskripsi_proyek = nilaiNull(
        ambilPost('deskripsi_proyek')
    );

    $daftarTeknologi = array_filter(
        array_map(
            'trim',
            explode(',', ambilPost('teknologi_proyek'))
        ),
        function ($item) {
            return $item !== '';
        }
    );

    // ==================================================
    // 11. DATA KETERAMPILAN
    // ==================================================
    $daftarNamaSkill = $_POST['nama_keterampilan'] ?? [];
    $daftarJenisSkill = $_POST['jenis_keterampilan'] ?? [];

    if (
        !is_array($daftarNamaSkill) ||
        !is_array($daftarJenisSkill)
    ) {
        throw new Exception("Data keterampilan tidak valid.");
    }

    $daftarSkill = [];

    foreach ($daftarNamaSkill as $index => $namaSkill) {

        $namaSkill = trim($namaSkill);
        $jenisSkill = trim($daftarJenisSkill[$index] ?? '');

        if ($namaSkill === '') {
            continue;
        }

        $daftarSkill[] = [
            'nama' => $namaSkill,
            'jenis' => $jenisSkill !== '' ? $jenisSkill : null
        ];
    }

    // ==================================================
    // 12. MULAI TRANSAKSI DATABASE
    // ==================================================
    mysqli_begin_transaction($conn);

    // ==================================================
    // 13. UPDATE TABEL CV
    // ==================================================
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE cv SET
            template_id = ?,
            judul_cv = ?,
            nama_lengkap = ?,
            email_cv = ?,
            nomor_hp = ?,
            alamat = ?,
            kota = ?,
            foto = ?,
            linkedin = ?,
            portofolio = ?,
            profil_singkat = ?
         WHERE cv_id = ? AND user_id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "issssssssssii",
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
        $profil_singkat,
        $cv_id,
        $user_id
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // ==================================================
    // 14. UPDATE PENDIDIKAN
    // ==================================================
    $stmt = mysqli_prepare(
        $conn,
        "SELECT pendidikan_id FROM pendidikan
         WHERE cv_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "i", $cv_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($data) {

        $id = (int) $data['pendidikan_id'];

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE pendidikan SET
                nama_institusi = ?,
                jurusan = ?,
                jenjang = ?,
                tahun_masuk = ?,
                tahun_selesai = ?,
                ipk = ?
             WHERE pendidikan_id = ? AND cv_id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sssiisii",
            $nama_institusi,
            $jurusan,
            $jenjang,
            $tahun_masuk,
            $tahun_selesai,
            $ipk,
            $id,
            $cv_id
        );

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO pendidikan
            (
                cv_id,
                nama_institusi,
                jurusan,
                jenjang,
                tahun_masuk,
                tahun_selesai,
                ipk
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "issiiis",
            $cv_id,
            $nama_institusi,
            $jurusan,
            $jenjang,
            $tahun_masuk,
            $tahun_selesai,
            $ipk
        );
    }

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // ==================================================
    // 15. UPDATE PENGALAMAN KERJA
    // ==================================================
    $stmt = mysqli_prepare(
        $conn,
        "SELECT pengalaman_id FROM pengalaman_kerja
         WHERE cv_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "i", $cv_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($nama_perusahaan !== '') {

        if ($data) {

            $id = (int) $data['pengalaman_id'];

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE pengalaman_kerja SET
                    nama_perusahaan = ?,
                    posisi = ?,
                    lokasi = ?,
                    tanggal_mulai = ?,
                    tanggal_selesai = ?,
                    deskripsi = ?
                 WHERE pengalaman_id = ? AND cv_id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssssssii",
                $nama_perusahaan,
                $posisi,
                $lokasi_kerja,
                $tanggal_mulai_kerja,
                $tanggal_selesai_kerja,
                $deskripsi_kerja,
                $id,
                $cv_id
            );

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO pengalaman_kerja
                (
                    cv_id,
                    nama_perusahaan,
                    posisi,
                    lokasi,
                    tanggal_mulai,
                    tanggal_selesai,
                    deskripsi
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "issssss",
                $cv_id,
                $nama_perusahaan,
                $posisi,
                $lokasi_kerja,
                $tanggal_mulai_kerja,
                $tanggal_selesai_kerja,
                $deskripsi_kerja
            );
        }

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM pengalaman_kerja
             WHERE cv_id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $cv_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // ==================================================
    // 16. UPDATE ORGANISASI
    // ==================================================
    $stmt = mysqli_prepare(
        $conn,
        "SELECT organisasi_id FROM organisasi
         WHERE cv_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "i", $cv_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($nama_organisasi !== '') {

        if ($data) {

            $id = (int) $data['organisasi_id'];

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE organisasi SET
                    nama_organisasi = ?,
                    jabatan = ?,
                    tanggal_mulai = ?,
                    tanggal_selesai = ?,
                    deskripsi = ?
                 WHERE organisasi_id = ? AND cv_id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "sssssii",
                $nama_organisasi,
                $jabatan_organisasi,
                $tanggal_mulai_organisasi,
                $tanggal_selesai_organisasi,
                $deskripsi_organisasi,
                $id,
                $cv_id
            );

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO organisasi
                (
                    cv_id,
                    nama_organisasi,
                    jabatan,
                    tanggal_mulai,
                    tanggal_selesai,
                    deskripsi
                )
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "isssss",
                $cv_id,
                $nama_organisasi,
                $jabatan_organisasi,
                $tanggal_mulai_organisasi,
                $tanggal_selesai_organisasi,
                $deskripsi_organisasi
            );
        }

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM organisasi
             WHERE cv_id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $cv_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // ==================================================
    // 17. UPDATE KETERAMPILAN
    // ==================================================
    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM keterampilan
         WHERE cv_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $cv_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    foreach ($daftarSkill as $skill) {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO keterampilan
            (
                cv_id,
                nama_keterampilan,
                jenis_keterampilan
            )
            VALUES (?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "iss",
            $cv_id,
            $skill['nama'],
            $skill['jenis']
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // ==================================================
    // 18. UPDATE SERTIFIKAT
    // ==================================================
    if ($nama_sertifikat !== '') {

        if (!empty($sertifikatLama['sertifikat_id'])) {

            $sertifikat_id = (int) $sertifikatLama['sertifikat_id'];

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE sertifikat SET
                    nama_sertifikat = ?,
                    penerbit = ?,
                    tahun = ?,
                    foto_sertifikat = ?
                 WHERE sertifikat_id = ? AND cv_id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssisii",
                $nama_sertifikat,
                $penerbit,
                $tahun_sertifikat,
                $fotoSertifikat,
                $sertifikat_id,
                $cv_id
            );

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO sertifikat
                (
                    cv_id,
                    nama_sertifikat,
                    penerbit,
                    tahun,
                    foto_sertifikat
                )
                VALUES (?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "issis",
                $cv_id,
                $nama_sertifikat,
                $penerbit,
                $tahun_sertifikat,
                $fotoSertifikat
            );
        }

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM sertifikat
             WHERE cv_id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $cv_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // ==================================================
    // 19. UPDATE PROYEK
    // ==================================================
    $stmt = mysqli_prepare(
        $conn,
        "SELECT proyek_id FROM proyek
         WHERE cv_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "i", $cv_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $dataProyek = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($nama_proyek !== '') {

        if ($dataProyek) {

            $proyek_id = (int) $dataProyek['proyek_id'];

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE proyek SET
                    nama_proyek = ?,
                    peran = ?,
                    deskripsi = ?
                 WHERE proyek_id = ? AND cv_id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "sssii",
                $nama_proyek,
                $peran_proyek,
                $deskripsi_proyek,
                $proyek_id,
                $cv_id
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO proyek
                (
                    cv_id,
                    nama_proyek,
                    peran,
                    deskripsi
                )
                VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "isss",
                $cv_id,
                $nama_proyek,
                $peran_proyek,
                $deskripsi_proyek
            );

            mysqli_stmt_execute($stmt);

            $proyek_id = mysqli_insert_id($conn);

            mysqli_stmt_close($stmt);
        }

        // ----------------------------------------------
        // UPDATE TEKNOLOGI PROYEK
        // ----------------------------------------------
        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM proyek_teknologi
             WHERE proyek_id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $proyek_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        foreach ($daftarTeknologi as $namaTeknologi) {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO proyek_teknologi
                (proyek_id, nama_teknologi)
                VALUES (?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "is",
                $proyek_id,
                $namaTeknologi
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

    } else {

        if ($dataProyek) {

            $proyek_id = (int) $dataProyek['proyek_id'];

            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM proyek_teknologi
                 WHERE proyek_id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $proyek_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM proyek
             WHERE cv_id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $cv_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // ==================================================
    // 20. SIMPAN TRANSAKSI
    // ==================================================
    mysqli_commit($conn);

    header("Location: riwayat_cv.php?berhasil_edit=1");
    exit;

} catch (Throwable $e) {

    // ----------------------------------------------
    // BATALKAN TRANSAKSI JIKA MASIH BERJALAN
    // ----------------------------------------------
    try {
        mysqli_rollback($conn);
    } catch (Throwable $rollbackError) {
        // Tidak ada tindakan tambahan
    }

    // ----------------------------------------------
    // HAPUS FILE BARU JIKA UPDATE GAGAL
    // ----------------------------------------------
    foreach ($fileBaru as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }

    // ----------------------------------------------
    // TAMPILKAN PESAN ERROR
    // ----------------------------------------------
    echo "<!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Gagal Memperbarui CV</title>

        <style>
            * {
                box-sizing: border-box;
            }

            body {
                font-family: Arial, sans-serif;
                background: #f4f7fc;
                padding: 50px 20px;
                margin: 0;
            }

            .box {
                max-width: 550px;
                margin: auto;
                background: white;
                padding: 30px;
                border-radius: 12px;
                box-shadow: 0 3px 15px rgba(0,0,0,.06);
            }

            h2 {
                color: #c03939;
                margin-top: 0;
            }

            p {
                color: #555;
                line-height: 1.6;
                overflow-wrap: anywhere;
            }

            a {
                display: inline-block;
                background: #1e5a9e;
                color: white;
                padding: 11px 18px;
                text-decoration: none;
                border-radius: 7px;
                margin-top: 10px;
            }

            a:hover {
                background: #164477;
            }
        </style>
    </head>

    <body>
        <div class='box'>
            <h2>Gagal Memperbarui CV</h2>

            <p>"
            . htmlspecialchars(
                $e->getMessage(),
                ENT_QUOTES,
                'UTF-8'
            )
            . "</p>

            <a href='edit_cv.php?id="
            . $cv_id
            . "'>Kembali ke Edit CV</a>
        </div>
    </body>
    </html>";
}
