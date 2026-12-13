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

$pageTitle = "Manage Music | SOUND";
$adminPageHeading = "Manage Music";
$adminPageStylesheet = "assets/css/manage-media.css";

$error = "";
$musicRecords = [];

$sql = "SELECT m.id, m.title, m.release_year,  m.thumbnail_path, m.created_at, a.artist_name, al.album_name, g.genre_name, l.language_name FROM media AS m LEFT JOIN artists AS a ON m.artist_id = a.id
LEFT JOIN albums AS al ON m.album_id = al.id LEFT JOIN genres AS g ON m.genre_id = g.id
LEFT JOIN languages AS l ON m.language_id = l.id WHERE m.media_type = 'music' ORDER BY m.created_at DESC";
$result = mysqli_query($conn , $sql);
if (!$result) {
    $error = "Error while executing the query!";
} else {
    while ($row = mysqli_fetch_assoc($result)) {
        $musicRecords[] = $row;
    }
    mysqli_free_result($result);
}

include __DIR__ . "/includes/admin-header.php";
?>


<!-- =========================================
     MANAGE MUSIC PAGE
========================================= -->

<section class="media-page">

    <!-- Page Introduction -->
    <div class="media-page-heading">

        <div class="media-heading-copy">

            <span class="media-eyebrow">
                CONTENT MANAGEMENT
            </span>

            <h2>Your Music Library</h2>

            <p>
                Manage, organize and maintain the music
                available across your SOUND platform.
            </p>

        </div>


        <div class="media-heading-actions">

            <span class="media-total-pill">
                <i class="fa-solid fa-music"></i>
                <?= count($musicRecords) ?> Records
            </span>

            <a href="add-music.php" class="media-primary-btn">
                <i class="fa-solid fa-plus"></i>
                <span>Add Music</span>
            </a>

        </div>

    </div>


    <!-- Database Error -->
    <?php if ($error !== ''): ?>

        <div class="media-alert media-alert-error" role="alert">

            <i class="fa-solid fa-circle-exclamation"></i>

            <span>
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </span>

        </div>

    <?php endif; ?>


    <!-- Music Statistics -->
    <div class="media-overview-card">

        <div class="media-overview-icon">
            <i class="fa-solid fa-compact-disc"></i>
        </div>

        <div class="media-overview-info">

            <span>Total Music Records</span>

            <h3><?= count($musicRecords) ?></h3>

            <p>Music stored in your SOUND database</p>

        </div>

        <div class="media-overview-decoration">
            <i class="fa-solid fa-music"></i>
        </div>

    </div>


    <!-- Music Records Section -->
    <section class="media-table-section">

        <div class="media-table-heading">

            <div>

                <span class="media-eyebrow">
                    LIBRARY CONTENT
                </span>

                <h3>All Music</h3>

                <p>
                    Browse and manage your existing music records.
                </p>

            </div>

            <span class="media-record-count">
                <?= count($musicRecords) ?> Total Records
            </span>

        </div>


        <?php if (!$result): ?>

            <!-- Query Error State -->
            <div class="media-empty-state">

                <div class="media-empty-icon">
                    <i class="fa-solid fa-database"></i>
                </div>

                <h4>Unable to load music records</h4>

                <p>
                    Something went wrong while retrieving your music library.
                    Please try again.
                </p>

            </div>


        <?php elseif (empty($musicRecords)): ?>

            <!-- Empty State -->
            <div class="media-empty-state">

                <div class="media-empty-icon">
                    <i class="fa-solid fa-music"></i>
                </div>

                <h4>Your music library is empty</h4>

                <p>
                    You haven't added any music records yet.
                    Start building your collection.
                </p>

                <a href="add-music.php" class="media-primary-btn">
                    <i class="fa-solid fa-plus"></i>
                    Add Your First Music
                </a>

            </div>


        <?php else: ?>

            <!-- Music Table -->
            <div class="media-table-wrapper">

                <table class="media-table">

                    <thead>

                        <tr>
                            <th>#</th>
                            <th>Music</th>
                            <th>Artist</th>
                            <th>Album</th>
                            <th>Genre</th>
                            <th>Language</th>
                            <th>Year</th>
                            <th>Date Added</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($musicRecords as $index => $record): ?>

                            <?php
                                $thumbnail = trim((string) ($record['thumbnail_path'] ?? ''));

                                $addedDate = !empty($record['created_at'])
                                    ? date('M j, Y', strtotime($record['created_at']))
                                    : '—';
                            ?>

                            <tr>

                                <td class="media-row-number">
                                    <?= $index + 1 ?>
                                </td>


                                <!-- Music Details -->
                                <td>

                                    <div class="media-record-info">

                                        <?php if ($thumbnail !== ''): ?>

                                            <img
                                                src="../<?= htmlspecialchars(ltrim($thumbnail, '/'), ENT_QUOTES, 'UTF-8') ?>"
                                                alt="<?= htmlspecialchars($record['title'], ENT_QUOTES, 'UTF-8') ?>"
                                                class="media-record-thumbnail"
                                                loading="lazy"
                                            >

                                        <?php else: ?>

                                            <div class="media-record-placeholder">
                                                <i class="fa-solid fa-music"></i>
                                            </div>

                                        <?php endif; ?>


                                        <div class="media-record-details">

                                            <strong>
                                                <?= htmlspecialchars($record['title'], ENT_QUOTES, 'UTF-8') ?>
                                            </strong>

                                            <span>
                                                ID: #<?= (int) $record['id'] ?>
                                            </span>

                                        </div>

                                    </div>

                                </td>


                                <!-- Artist -->
                                <td>
                                    <?= htmlspecialchars($record['artist_name'] ?? 'Not specified', ENT_QUOTES, 'UTF-8') ?>
                                </td>


                                <!-- Album -->
                                <td>
                                    <?= htmlspecialchars($record['album_name'] ?? 'Not specified', ENT_QUOTES, 'UTF-8') ?>
                                </td>


                                <!-- Genre -->
                                <td>
                                    <?= htmlspecialchars($record['genre_name'] ?? 'Not specified', ENT_QUOTES, 'UTF-8') ?>
                                </td>


                                <!-- Language -->
                                <td>
                                    <?= htmlspecialchars($record['language_name'] ?? 'Not specified', ENT_QUOTES, 'UTF-8') ?>
                                </td>


                                <!-- Release Year -->
                                <td>
                                    <?= htmlspecialchars((string) ($record['release_year'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                                </td>


                                <!-- Date Added -->
                                <td class="media-date">
                                    <?= htmlspecialchars($addedDate, ENT_QUOTES, 'UTF-8') ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</section>


<?php include __DIR__ . "/includes/admin-footer.php"; ?>
