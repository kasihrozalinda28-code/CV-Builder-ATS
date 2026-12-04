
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
// 2. TOKEN KEAMANAN
// ==================================================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

// ==================================================
// 3. AMBIL ID CV
// ==================================================
$cv_id = isset($_GET['id'])
    ? (int) $_GET['id']
    : (int) ($_POST['cv_id'] ?? 0);

if ($cv_id <= 0) {
    header("Location: riwayat_cv.php");
    exit;
}

$pesan_error = "";

// ==================================================
// 4. AMBIL DATA CV MILIK USER
// ==================================================
$stmt = $conn->prepare("
    SELECT
        cv.cv_id,
        cv.judul_cv,
        cv.template_id,
        template.nama_template
    FROM cv
    LEFT JOIN template
        ON cv.template_id = template.template_id
    WHERE cv.cv_id = ? AND cv.user_id = ?
    LIMIT 1
");

$stmt->bind_param("ii", $cv_id, $user_id);
$stmt->execute();

$hasil = $stmt->get_result();
$cv = $hasil->fetch_assoc();

$stmt->close();

if (!$cv) {
    die("CV tidak ditemukan atau bukan milik akun Anda.");
}

// ==================================================
// 5. PROSES PENYIMPANAN TEMPLATE BARU
// ==================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validasi token keamanan
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Permintaan tidak valid. Silakan coba kembali.");
    }

    $template_id = isset($_POST['template_id'])
        ? (int) $_POST['template_id']
        : 0;

    if ($template_id <= 0) {

        $pesan_error = "Silakan pilih template terlebih dahulu.";

    } else {

        // ------------------------------------------
        // CEK TEMPLATE AKTIF
        // ------------------------------------------
        $cek = $conn->prepare("
            SELECT template_id
            FROM template
            WHERE template_id = ?
            AND status = 'aktif'
            LIMIT 1
        ");

        $cek->bind_param("i", $template_id);
        $cek->execute();

        $template_tersedia = $cek->get_result()->num_rows > 0;

        $cek->close();

        if (!$template_tersedia) {

            $pesan_error = "Template tidak tersedia atau tidak aktif.";

        } else {

            // --------------------------------------
            // UPDATE TEMPLATE CV
            // --------------------------------------
            $update = $conn->prepare("
                UPDATE cv
                SET template_id = ?
                WHERE cv_id = ? AND user_id = ?
            ");

            $update->bind_param(
                "iii",
                $template_id,
                $cv_id,
                $user_id
            );

            $update->execute();
            $update->close();

            header("Location: riwayat_cv.php?berhasil_template=1");
            exit;
        }
    }
}

// ==================================================
// 6. AMBIL SEMUA TEMPLATE AKTIF
// ==================================================
$stmt = $conn->prepare("
    SELECT
        template_id,
        nama_template,
        deskripsi
    FROM template
    WHERE status = 'aktif'
    ORDER BY template_id ASC
");

$stmt->execute();

$templates = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Ganti Template CV</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            background: #f3f6fc;
            font-family: Arial, sans-serif;
            color: #26344d;
        }

        .container {
            max-width: 900px;
            margin: 20px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.07);
        }

        h2 {
            margin-top: 0;
            color: #183b70;
        }

        .judul {
            color: #64748b;
            margin-bottom: 25px;
        }

        .template-list {
            display: grid;
            grid-template-columns: repeat(
                auto-fit,
                minmax(220px, 1fr)
            );
            gap: 18px;
        }

        .template-card {
            border: 2px solid #e1e8f2;
            border-radius: 10px;
            padding: 20px;
            cursor: pointer;
            transition: 0.2s;
        }

        .template-card:hover {
            border-color: #3478d4;
            background: #f7faff;
        }

        .template-card:has(input:checked) {
            border-color: #2563eb;
            background: #eff6ff;
        }

        .template-card input {
            margin-right: 8px;
        }

        .template-card h3 {
            margin: 10px 0;
            color: #244b82;
            font-size: 17px;
        }

        .template-card p {
            color: #64748b;
            font-size: 13px;
            line-height: 1.5;
        }

        .tombol {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }

        button,
        .kembali {
            padding: 12px 20px;
            border: none;
            border-radius: 7px;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
        }

        button {
            background: #2563eb;
            color: white;
        }

        button:hover {
            background: #1d4ed8;
        }

        .kembali {
            background: #e5eaf2;
            color: #334155;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {
            body {
                padding: 12px;
            }

            .container {
                padding: 20px;
            }

            .tombol {
                flex-direction: column;
            }

            button,
            .kembali {
                text-align: center;
            }
        }
    </style>

</head>

<body>

<div class="container">

    <h2>Ganti Template CV</h2>

    <p class="judul">
        CV:
        <strong>
            <?= htmlspecialchars(
                $cv['judul_cv'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </strong>
    </p>

    <p>
        Template saat ini:
        <strong>
            <?= htmlspecialchars(
                $cv['nama_template'] ?? 'Belum dipilih',
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </strong>
    </p>

    <?php if (!empty($pesan_error)): ?>

        <div class="error">
            <?= htmlspecialchars(
                $pesan_error,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>

    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="cv_id"
            value="<?= $cv_id ?>"
        >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(
                $csrf_token,
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >

        <h3>Pilih Template Baru</h3>

        <div class="template-list">

            <?php if ($templates->num_rows > 0): ?>

                <?php while ($template = $templates->fetch_assoc()): ?>

                    <label class="template-card">

                        <input
                            type="radio"
                            name="template_id"
                            value="<?= (int) $template['template_id'] ?>"
                            <?= (
                                (int) $template['template_id'] ===
                                (int) $cv['template_id']
                            ) ? 'checked' : '' ?>
                            required
                        >

                        <h3>
                            <?= htmlspecialchars(
                                $template['nama_template'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars(
                                $template['deskripsi'] ?? 'Template CV',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </p>

                        <?php if (
                            (int) $template['template_id'] ===
                            (int) $cv['template_id']
                        ): ?>

                            <strong>Template saat ini</strong>

                        <?php endif; ?>

                    </label>

                <?php endwhile; ?>

            <?php else: ?>

                <p>Belum ada template yang aktif.</p>

            <?php endif; ?>

        </div>

        <div class="tombol">

            <button type="submit">
                Simpan Template
            </button>

            <a href="riwayat_cv.php" class="kembali">
                Kembali
            </a>

        </div>

    </form>

</div>

</body>
</html>

<?php
$stmt->close();
?>
