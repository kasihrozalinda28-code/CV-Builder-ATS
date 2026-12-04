
<?php
// Mengambil nama admin dari session
$namaAdminHeader = $_SESSION['nama'] ?? 'Administrator';

// Mengambil logo aplikasi dari database
$logoAplikasiHeader = '';

$queryLogoHeader = mysqli_query($conn, "
    SELECT logo_aplikasi
    FROM pengaturan_aplikasi
    WHERE id = 1
    LIMIT 1
");

if ($queryLogoHeader && mysqli_num_rows($queryLogoHeader) > 0) {
    $dataLogoHeader = mysqli_fetch_assoc($queryLogoHeader);
    $logoAplikasiHeader = trim($dataLogoHeader['logo_aplikasi'] ?? '');
}

// Memeriksa file logo
$logoFileHeader = __DIR__ . '/' . ltrim($logoAplikasiHeader, '/\\');

$logoTersediaHeader = (
    $logoAplikasiHeader !== '' &&
    is_file($logoFileHeader)
);
?>

<style>
.admin-shared-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 22px;
}

.admin-shared-title {
    font-size: 24px;
    color: #17365f;
    margin-bottom: 5px;
}

.admin-shared-subtitle {
    color: #778ba8;
    font-size: 13px;
}

.admin-shared-profile {
    display: flex;
    align-items: center;
    gap: 10px;
    background: white;
    padding: 8px 13px;
    border: 1px solid #dce6f5;
    border-radius: 10px;
    font-size: 12px;
    color: #294568;
    white-space: nowrap;
}

.admin-shared-avatar {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    background: #e4edfc;
    color: #1c559e;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    overflow: hidden;
}

.admin-shared-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

@media(max-width: 750px) {
    .admin-shared-topbar {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>

<header class="admin-shared-topbar">

    <div>
        <h1 class="admin-shared-title">
            <?= htmlspecialchars($judulHalaman ?? 'Dashboard', ENT_QUOTES, 'UTF-8') ?>
        </h1>

        <p class="admin-shared-subtitle">
            <?= htmlspecialchars($deskripsiHalaman ?? '', ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>

    <div class="admin-shared-profile">

        <div class="admin-shared-avatar">

            <?php if ($logoTersediaHeader): ?>

                <img
                    src="<?= htmlspecialchars($logoAplikasiHeader, ENT_QUOTES, 'UTF-8') ?>"
                    alt="Logo Aplikasi"
                >

            <?php else: ?>

                A

            <?php endif; ?>

        </div>

        <strong>
            <?= htmlspecialchars($namaAdminHeader, ENT_QUOTES, 'UTF-8') ?>
            ⌄
        </strong>

    </div>

</header>
