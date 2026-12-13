
<?php
    session_start();

    if (!isset($_SESSION['user_db_id'])) {
        header("Location: ../login.php");
        exit;
    }

    if (($_SESSION['role'] ?? '') !== 'admin') {
        header("Location: ../index.php");
        exit;
    }

    include __DIR__ . "/../config/db.php";
    $pageTitle = "Admin Dashboard | SOUND";
    $adminPageHeading = "Dashboard";
    $error = "";

    $sql = "SELECT
    (SELECT COUNT(*) FROM users WHERE role = 'user') AS total_users,
    (SELECT COUNT(*) FROM media WHERE media_type = 'music') AS total_music,
    (SELECT COUNT(*) FROM media WHERE media_type = 'video') AS total_videos,
    (SELECT COUNT(*) FROM artists) AS total_artists";

    $stats = ['total_users' => 0, 'total_music' => 0, 'total_videos' => 0, 'total_artists' => 0];
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        $error = "Error while executing the query!";
    } else {
        $stats = mysqli_fetch_assoc($result);
        mysqli_free_result($result);
    }


    include __DIR__ . "/includes/admin-header.php";
?>


<!-- =========================================
     DASHBOARD WELCOME SECTION
========================================= -->

<section class="admin-welcome">

    <div class="admin-welcome-content">

        <span class="admin-section-eyebrow">
            OVERVIEW
        </span>

        <h2>
            Welcome back,
            <?= htmlspecialchars($_SESSION['name'] ?? 'Administrator', ENT_QUOTES, 'UTF-8') ?>.
        </h2>

        <p>
            Here's what's happening across your SOUND platform.
            Manage your content and keep everything running smoothly.
        </p>

    </div>

    <div class="admin-welcome-date">
        <i class="fa-regular fa-calendar"></i>

        <span>
            <?= date('F j, Y') ?>
        </span>
    </div>

</section>


<!-- =========================================
     DATABASE ERROR MESSAGE
========================================= -->

<?php if ($error !== ''): ?>

    <div class="admin-alert admin-alert-error" role="alert">
        <i class="fa-solid fa-circle-exclamation"></i>

        <span>
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </span>
    </div>

<?php endif; ?>


<!-- =========================================
     STATISTICS SECTION
========================================= -->

<section class="admin-stats-section">

    <div class="admin-section-heading">

        <div>
            <span class="admin-section-eyebrow">
                PLATFORM ANALYTICS
            </span>

            <h3>Platform Overview</h3>
        </div>

        <span class="admin-live-indicator">
            <span></span>
            Live Database Stats
        </span>

    </div>


    <div class="admin-stats-grid">


        <!-- TOTAL USERS -->
        <article class="admin-stat-card">

            <div class="admin-stat-top">

                <div class="admin-stat-icon users-stat-icon">
                    <i class="fa-solid fa-users"></i>
                </div>

                <span class="admin-stat-category">
                    COMMUNITY
                </span>

            </div>

            <div class="admin-stat-info">

                <p>Total Users</p>

                <h4>
                    <?= (int) $stats['total_users'] ?>
                </h4>

                <span>Registered members</span>

            </div>

        </article>


        <!-- TOTAL MUSIC -->
        <article class="admin-stat-card">

            <div class="admin-stat-top">

                <div class="admin-stat-icon music-stat-icon">
                    <i class="fa-solid fa-music"></i>
                </div>

                <span class="admin-stat-category">
                    AUDIO
                </span>

            </div>

            <div class="admin-stat-info">

                <p>Total Music</p>

                <h4>
                    <?= (int) $stats['total_music'] ?>
                </h4>

                <span>Music records</span>

            </div>

        </article>


        <!-- TOTAL VIDEOS -->
        <article class="admin-stat-card">

            <div class="admin-stat-top">

                <div class="admin-stat-icon videos-stat-icon">
                    <i class="fa-solid fa-film"></i>
                </div>

                <span class="admin-stat-category">
                    VISUALS
                </span>

            </div>

            <div class="admin-stat-info">

                <p>Total Videos</p>

                <h4>
                    <?= (int) $stats['total_videos'] ?>
                </h4>

                <span>Video records</span>

            </div>

        </article>


        <!-- TOTAL ARTISTS -->
        <article class="admin-stat-card">

            <div class="admin-stat-top">

                <div class="admin-stat-icon artists-stat-icon">
                    <i class="fa-solid fa-microphone-lines"></i>
                </div>

                <span class="admin-stat-category">
                    CREATORS
                </span>

            </div>

            <div class="admin-stat-info">

                <p>Total Artists</p>

                <h4>
                    <?= (int) $stats['total_artists'] ?>
                </h4>

                <span>Registered artists</span>

            </div>

        </article>


    </div>

</section>



<?php include __DIR__ . "/includes/admin-footer.php"; ?>
