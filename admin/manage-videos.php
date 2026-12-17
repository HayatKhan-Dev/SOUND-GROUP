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

$pageTitle = "Manage Videos | SOUND";
$adminPageHeading = "Manage Videos";
$adminPageStylesheet = "assets/css/manage-media.css";

$error = "";
$success = $_SESSION['manage_videos_success'] ?? '';
$videoRecords = [];

unset($_SESSION['manage_videos_success']);


/* =========================================
   DELETE AN UPLOADED VIDEO OR THUMBNAIL
========================================= */

function deleteMediaUpload($filePath, $expectedFolder)
{
    if (empty($filePath)) {
        return true;
    }

    $filePath = str_replace('\\', '/', trim($filePath));
    $prefix = $expectedFolder . '/';

    // Only remove files stored in the expected upload folder.
    if (strpos($filePath, $prefix) !== 0) {
        return false;
    }

    $filename = substr($filePath, strlen($prefix));

    // Prevent directory traversal or nested paths.
    if ($filename === '' || basename($filename) !== $filename) {
        return false;
    }

    $directory = realpath(__DIR__ . "/../" . $expectedFolder);

    if ($directory === false) {
        return true;
    }

    $fullPath = $directory . DIRECTORY_SEPARATOR . $filename;

    if (!file_exists($fullPath)) {
        return true;
    }

    if (!is_file($fullPath)) {
        return false;
    }

    return unlink($fullPath);
}


/* =========================================
   CREATE CSRF TOKEN
========================================= */

if (empty($_SESSION['delete_video_token'])) {
    $_SESSION['delete_video_token'] = bin2hex(random_bytes(32));
}


/* =========================================
   DELETE VIDEO
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_video'])) {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !isset($_SESSION['delete_video_token']) ||
        !hash_equals($_SESSION['delete_video_token'], $submittedToken)
    ) {
        $error = "Invalid request. Please refresh the page and try again.";
    } else {

        $videoId = filter_var(
            $_POST['video_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($videoId === false || $videoId === null || $videoId <= 0) {
            $error = "Invalid video record.";
        } else {

            // Get the video and thumbnail paths before deleting the record.
            $selectSql = "SELECT media_file_path, thumbnail_path
                          FROM media
                          WHERE id = ? AND media_type = 'video'
                          LIMIT 1";

            $selectStmt = mysqli_prepare($conn, $selectSql);

            if ($selectStmt) {

                mysqli_stmt_bind_param($selectStmt, "i", $videoId);
                mysqli_stmt_execute($selectStmt);

                $selectResult = mysqli_stmt_get_result($selectStmt);
                $video = mysqli_fetch_assoc($selectResult);

                mysqli_free_result($selectResult);
                mysqli_stmt_close($selectStmt);

                if (!$video) {
                    $error = "Video record not found.";
                } else {

                    // Delete only the selected video record.
                    $deleteSql = "DELETE FROM media
                                  WHERE id = ? AND media_type = 'video'";

                    $deleteStmt = mysqli_prepare($conn, $deleteSql);

                    if ($deleteStmt) {

                        mysqli_stmt_bind_param($deleteStmt, "i", $videoId);

                        $deleted = mysqli_stmt_execute($deleteStmt)
                            && mysqli_stmt_affected_rows($deleteStmt) === 1;

                        mysqli_stmt_close($deleteStmt);

                        if ($deleted) {

                            // Remove the uploaded video and thumbnail files.
                            $videoDeleted = deleteMediaUpload(
                                $video['media_file_path'],
                                'uploads/videos'
                            );

                            $thumbnailDeleted = deleteMediaUpload(
                                $video['thumbnail_path'],
                                'uploads/thumbnails'
                            );

                            if ($videoDeleted && $thumbnailDeleted) {
                                $_SESSION['manage_videos_success'] =
                                    "Video and its uploaded files were deleted successfully.";
                            } else {
                                $_SESSION['manage_videos_success'] =
                                    "Video record deleted, but one or more uploaded files could not be removed. Please check your uploads folders.";
                            }

                            // Generate a fresh token after successful deletion.
                            unset($_SESSION['delete_video_token']);

                            // Redirect to prevent form resubmission.
                            header("Location: manage-videos.php");
                            exit;

                        } else {
                            $error = "Unable to delete this video record.";
                        }

                    } else {
                        $error = "Unable to prepare the delete query.";
                    }
                }

            } else {
                $error = "Unable to retrieve the video record.";
            }
        }
    }
}


/* =========================================
   FETCH VIDEO RECORDS
========================================= */

$sql = "SELECT
            m.id,
            m.title,
            m.release_year,
            m.media_file_path,
            m.thumbnail_path,
            m.created_at,
            a.artist_name,
            al.album_name,
            g.genre_name,
            l.language_name

        FROM media AS m

        LEFT JOIN artists AS a
            ON m.artist_id = a.id

        LEFT JOIN albums AS al
            ON m.album_id = al.id

        LEFT JOIN genres AS g
            ON m.genre_id = g.id

        LEFT JOIN languages AS l
            ON m.language_id = l.id

        WHERE m.media_type = 'video'

        ORDER BY m.created_at DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    $error = "Error while loading the video library.";
} else {

    while ($row = mysqli_fetch_assoc($result)) {
        $videoRecords[] = $row;
    }

    mysqli_free_result($result);
}


include __DIR__ . "/includes/admin-header.php";
?>


<!-- =========================================
     MANAGE VIDEOS PAGE
========================================= -->

<section class="media-page">

    <!-- Page Introduction -->
    <div class="media-page-heading">

        <div class="media-heading-copy">

            <span class="media-eyebrow">
                CONTENT MANAGEMENT
            </span>

            <h2>Your Video Library</h2>

            <p>
                Manage, organize and maintain the videos
                available across your SOUND platform.
            </p>

        </div>

        <div class="media-heading-actions">

            <span class="media-total-pill">
                <i class="fa-solid fa-video"></i>
                <?= count($videoRecords) ?> Records
            </span>

            <a href="add-video.php" class="media-primary-btn">
                <i class="fa-solid fa-plus"></i>
                <span>Add Video</span>
            </a>

        </div>

    </div>


    <!-- Success Message -->
    <?php if ($success !== ''): ?>

        <div class="media-alert media-alert-success" role="status">

            <i class="fa-solid fa-circle-check"></i>

            <span>
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </span>

        </div>

    <?php endif; ?>


    <!-- Error Message -->
    <?php if ($error !== ''): ?>

        <div class="media-alert media-alert-error" role="alert">

            <i class="fa-solid fa-circle-exclamation"></i>

            <span>
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </span>

        </div>

    <?php endif; ?>


    <!-- Video Statistics -->
    <div class="media-overview-card">

        <div class="media-overview-icon">
            <i class="fa-solid fa-video"></i>
        </div>

        <div class="media-overview-info">

            <span>Total Video Records</span>

            <h3><?= count($videoRecords) ?></h3>

            <p>Videos stored in your SOUND database</p>

        </div>

        <div class="media-overview-decoration">
            <i class="fa-solid fa-film"></i>
        </div>

    </div>


    <!-- Video Records Section -->
    <section class="media-table-section">

        <div class="media-table-heading">

            <div>

                <span class="media-eyebrow">
                    LIBRARY CONTENT
                </span>

                <h3>All Videos</h3>

                <p>
                    Browse and manage your existing video records.
                </p>

            </div>

            <span class="media-record-count">
                <?= count($videoRecords) ?> Total Records
            </span>

        </div>


        <?php if (!$result): ?>

            <!-- Query Error State -->
            <div class="media-empty-state">

                <div class="media-empty-icon">
                    <i class="fa-solid fa-database"></i>
                </div>

                <h4>Unable to load video records</h4>

                <p>
                    Something went wrong while retrieving your video library.
                    Please try again.
                </p>

            </div>


        <?php elseif (empty($videoRecords)): ?>

            <!-- Empty State -->
            <div class="media-empty-state">

                <div class="media-empty-icon">
                    <i class="fa-solid fa-video"></i>
                </div>

                <h4>Your video library is empty</h4>

                <p>
                    You haven't added any video records yet.
                    Start building your collection.
                </p>

                <a href="add-video.php" class="media-primary-btn">
                    <i class="fa-solid fa-plus"></i>
                    Add Your First Video
                </a>

            </div>


        <?php else: ?>

            <!-- Video Table -->
            <div class="media-table-wrapper">

                <table class="media-table">

                    <thead>

                        <tr>
                            <th>#</th>
                            <th>Video</th>
                            <th>Artist</th>
                            <th>Album</th>
                            <th>Genre</th>
                            <th>Language</th>
                            <th>Year</th>
                            <th>Date Added</th>
                            <th>Actions</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($videoRecords as $index => $record): ?>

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


                                <!-- Video Details -->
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
                                                <i class="fa-solid fa-video"></i>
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


                                <!-- Delete Video -->
                                <td>

                                    <form
                                        method="POST"
                                        action="manage-videos.php"
                                        onsubmit="return confirm('Are you sure you want to permanently delete this video and its uploaded files?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="video_id"
                                            value="<?= (int) $record['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION['delete_video_token'], ENT_QUOTES, 'UTF-8') ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="delete_video"
                                            value="1"
                                            class="media-delete-btn"
                                        >

                                            <i class="fa-solid fa-trash"></i>

                                            Delete

                                        </button>

                                    </form>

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
