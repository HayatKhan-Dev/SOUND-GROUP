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

$pageTitle = "Add Video | SOUND";
$adminPageHeading = "Add Video";
$adminPageStylesheet = "assets/css/add-media.css";

$error = "";
$success = $_SESSION['add_video_success'] ?? '';
unset($_SESSION['add_video_success']);

// =====================================
// INITIALIZE CATEGORY ARRAYS
// =====================================

$artists = [];
$albums = [];
$genres = [];
$languages = [];

// =====================================
// RETRIEVE ARTISTS
// =====================================

$artistResult = mysqli_query(
    $conn,
    "SELECT id, artist_name FROM artists ORDER BY artist_name ASC"
);

if (!$artistResult) {
    $error = "Unable to retrieve artists.";
} else {
    while ($row = mysqli_fetch_assoc($artistResult)) {
        $artists[] = $row;
    }
    mysqli_free_result($artistResult);
}

// =====================================
// RETRIEVE ALBUMS
// =====================================

$albumResult = mysqli_query(
    $conn,
    "SELECT id, album_name, artist_id FROM albums ORDER BY album_name ASC"
);

if (!$albumResult) {
    $error = "Unable to retrieve albums.";
} else {
    while ($row = mysqli_fetch_assoc($albumResult)) {
        $albums[] = $row;
    }
    mysqli_free_result($albumResult);
}

// =====================================
// RETRIEVE GENRES
// =====================================

$genreResult = mysqli_query(
    $conn,
    "SELECT id, genre_name FROM genres ORDER BY genre_name ASC"
);

if (!$genreResult) {
    $error = "Unable to retrieve genres.";
} else {
    while ($row = mysqli_fetch_assoc($genreResult)) {
        $genres[] = $row;
    }
    mysqli_free_result($genreResult);
}

// =====================================
// RETRIEVE LANGUAGES
// =====================================

$languageResult = mysqli_query(
    $conn,
    "SELECT id, language_name FROM languages ORDER BY language_name ASC"
);

if (!$languageResult) {
    $error = "Unable to retrieve languages.";
} else {
    while ($row = mysqli_fetch_assoc($languageResult)) {
        $languages[] = $row;
    }
    mysqli_free_result($languageResult);
}

// =====================================
// PROCESS ADD VIDEO FORM
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {

    // Retrieve form values
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    $artistId = $_POST['artist_id'] ?? '';
    $albumId = $_POST['album_id'] ?? '';
    $genreId = $_POST['genre_id'] ?? '';
    $languageId = $_POST['language_id'] ?? '';
    $releaseYear = $_POST['release_year'] ?? '';

    // Retrieve uploaded files
    $mediaFile = $_FILES['media_file'] ?? null;
    $thumbnail = $_FILES['thumbnail'] ?? null;

    // Initialize optional database values
    $validArtistId = null;
    $validAlbumId = null;
    $validGenreId = null;
    $validLanguageId = null;
    $validYear = null;

    $videoExtension = '';
    $thumbnailExtension = null;

    // =====================================
    // BASIC VALIDATION
    // =====================================

    if ($title === '') {
        $error = "Video title cannot be empty.";
    } else if (strlen($title) > 255) {
        $error = "Video title cannot exceed 255 characters.";
    } else if (
        !is_array($mediaFile) ||
        ($mediaFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
    ) {
        $error = "Please select a valid video file.";
    } else if (
        is_array($thumbnail) &&
        !in_array(
            $thumbnail['error'] ?? UPLOAD_ERR_NO_FILE,
            [UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE],
            true
        )
    ) {
        $error = "There was a problem uploading the thumbnail.";
    }

    // =====================================
    // RELEASE YEAR VALIDATION
    // =====================================

    if ($error === '' && $releaseYear !== '') {

        $validYear = filter_var($releaseYear, FILTER_VALIDATE_INT);

        if ($validYear === false) {
            $error = "Enter a valid release year.";
        } else if ($validYear < 1800 || $validYear > (int) date('Y')) {
            $error = "Release year must be between 1800 and the current year.";
        }
    }

    // =====================================
    // ARTIST VALIDATION
    // =====================================

    if ($error === '' && $artistId !== '') {

        $validArtistId = filter_var($artistId, FILTER_VALIDATE_INT);

        if ($validArtistId === false || $validArtistId <= 0) {
            $error = "Invalid artist ID.";
        } else {

            $artistCheck = mysqli_query(
                $conn,
                "SELECT id FROM artists WHERE id = " . (int) $validArtistId . " LIMIT 1"
            );

            if (!$artistCheck) {
                $error = "Unable to verify the selected artist.";
            } else {
                if (mysqli_num_rows($artistCheck) === 0) {
                    $error = "Selected artist does not exist.";
                }
                mysqli_free_result($artistCheck);
            }
        }
    }

    // =====================================
    // ALBUM VALIDATION
    // =====================================

    if ($error === '' && $albumId !== '') {

        $validAlbumId = filter_var($albumId, FILTER_VALIDATE_INT);

        if ($validAlbumId === false || $validAlbumId <= 0) {
            $error = "Invalid album ID.";
        } else if ($validArtistId === null) {
            $error = "Please select the artist associated with this album.";
        } else {

            $albumCheck = mysqli_query(
                $conn,
                "SELECT id, artist_id FROM albums WHERE id = " . (int) $validAlbumId . " LIMIT 1"
            );

            if (!$albumCheck) {
                $error = "Unable to verify the selected album.";
            } else {

                $albumRecord = mysqli_fetch_assoc($albumCheck);

                if (!$albumRecord) {
                    $error = "Selected album does not exist.";
                } else if ((int) $albumRecord['artist_id'] !== $validArtistId) {
                    $error = "Selected album does not belong to the selected artist.";
                }

                mysqli_free_result($albumCheck);
            }
        }
    }

    // =====================================
    // GENRE VALIDATION
    // =====================================

    if ($error === '' && $genreId !== '') {

        $validGenreId = filter_var($genreId, FILTER_VALIDATE_INT);

        if ($validGenreId === false || $validGenreId <= 0) {
            $error = "Invalid genre ID.";
        } else {

            $genreCheck = mysqli_query(
                $conn,
                "SELECT id FROM genres WHERE id = " . (int) $validGenreId . " LIMIT 1"
            );

            if (!$genreCheck) {
                $error = "Unable to verify the selected genre.";
            } else {
                if (mysqli_num_rows($genreCheck) === 0) {
                    $error = "Selected genre does not exist.";
                }
                mysqli_free_result($genreCheck);
            }
        }
    }

    // =====================================
    // LANGUAGE VALIDATION
    // =====================================

    if ($error === '' && $languageId !== '') {

        $validLanguageId = filter_var($languageId, FILTER_VALIDATE_INT);

        if ($validLanguageId === false || $validLanguageId <= 0) {
            $error = "Invalid language ID.";
        } else {

            $languageCheck = mysqli_query(
                $conn,
                "SELECT id FROM languages WHERE id = " . (int) $validLanguageId . " LIMIT 1"
            );

            if (!$languageCheck) {
                $error = "Unable to verify the selected language.";
            } else {
                if (mysqli_num_rows($languageCheck) === 0) {
                    $error = "Selected language does not exist.";
                }
                mysqli_free_result($languageCheck);
            }
        }
    }

    // =====================================
    // VIDEO FILE VALIDATION
    // =====================================

    if ($error === '') {

        $videoTmpPath = $mediaFile['tmp_name'];
        $maxVideoSize = 100 * 1024 * 1024; // 100 MB

        if (!is_uploaded_file($videoTmpPath)) {
            $error = "Invalid video file upload.";
        } else {

            $videoSize = filesize($videoTmpPath);

            if ($videoSize === false || $videoSize <= 0 || $videoSize > $maxVideoSize) {
                $error = "Video file cannot be empty or larger than 100 MB.";
            } else {

                $finfo = finfo_open(FILEINFO_MIME_TYPE);

                if ($finfo === false) {
                    $error = "Unable to check video file type.";
                } else {

                    $videoMimeType = finfo_file($finfo, $videoTmpPath);
                    finfo_close($finfo);

                    // Browser-friendly video formats
                    $allowedVideoTypes = [
                        'video/mp4' => 'mp4',
                        'video/webm' => 'webm',
                        'video/ogg' => 'ogv'
                    ];

                    if (!isset($allowedVideoTypes[$videoMimeType])) {
                        $error = "Only MP4, WebM and OGG video files are allowed.";
                    } else {
                        $videoExtension = $allowedVideoTypes[$videoMimeType];
                    }
                }
            }
        }
    }

    // =====================================
    // OPTIONAL THUMBNAIL VALIDATION
    // =====================================

    if (
        $error === '' &&
        is_array($thumbnail) &&
        ($thumbnail['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
    ) {

        $thumbnailTmpPath = $thumbnail['tmp_name'];
        $maxThumbnailSize = 5 * 1024 * 1024;

        if (!is_uploaded_file($thumbnailTmpPath)) {
            $error = "Invalid thumbnail upload.";
        } else {

            $thumbnailSize = filesize($thumbnailTmpPath);

            if ($thumbnailSize === false || $thumbnailSize <= 0 || $thumbnailSize > $maxThumbnailSize) {
                $error = "Thumbnail cannot be empty or larger than 5 MB.";
            } else {

                $imageInfo = getimagesize($thumbnailTmpPath);

                if ($imageInfo === false) {
                    $error = "Please upload a valid image.";
                } else {

                    $allowedThumbnailTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    $thumbnailMimeType = $imageInfo['mime'];

                    if (!isset($allowedThumbnailTypes[$thumbnailMimeType])) {
                        $error = "Only JPEG, PNG and WebP thumbnails are allowed.";
                    } else {
                        $thumbnailExtension = $allowedThumbnailTypes[$thumbnailMimeType];
                    }
                }
            }
        }
    }

    // =====================================
    // UPLOAD FILES
    // =====================================

    $videoFullPath = null;
    $thumbnailFullPath = null;

    $videoDbPath = null;
    $thumbnailDbPath = null;

    if ($error === '') {

        // Project upload directories
        $videoUploadDir = __DIR__ . "/../uploads/videos/";
        $thumbnailUploadDir = __DIR__ . "/../uploads/thumbnails/";

        // Create directories if they do not exist
        if (!is_dir($videoUploadDir)) {
            mkdir($videoUploadDir, 0755, true);
        }

        if (!is_dir($thumbnailUploadDir)) {
            mkdir($thumbnailUploadDir, 0755, true);
        }

        if (
            !is_dir($videoUploadDir) ||
            !is_writable($videoUploadDir) ||
            !is_dir($thumbnailUploadDir) ||
            !is_writable($thumbnailUploadDir)
        ) {
            $error = "Upload directories are not available.";
        } else {

            // Generate a unique video filename
            $videoFileName = "video_" . bin2hex(random_bytes(8)) . "." . $videoExtension;

            $videoFullPath = $videoUploadDir . $videoFileName;
            $videoDbPath = "uploads/videos/" . $videoFileName;

            // Move the video file
            if (!move_uploaded_file($mediaFile['tmp_name'], $videoFullPath)) {
                $error = "Unable to save the video file.";
            }

            // Move the optional thumbnail
            if ($error === '' && $thumbnailExtension !== null) {

                $thumbnailFileName = "thumb_" . bin2hex(random_bytes(8)) . "." . $thumbnailExtension;

                $thumbnailFullPath = $thumbnailUploadDir . $thumbnailFileName;
                $thumbnailDbPath = "uploads/thumbnails/" . $thumbnailFileName;

                if (!move_uploaded_file($thumbnail['tmp_name'], $thumbnailFullPath)) {
                    $error = "Unable to save the thumbnail.";
                }
            }
        }
    }

    // =====================================
    // INSERT VIDEO INTO DATABASE
    // =====================================

    if ($error === '') {

        $insertSql = "INSERT INTO media (
            title,
            media_type,
            description,
            artist_id,
            album_id,
            genre_id,
            language_id,
            release_year,
            media_file_path,
            thumbnail_path
        ) VALUES (?, 'video', ?, ?, ?, ?, ?, ?, ?, ?)";

        $insertStmt = mysqli_prepare($conn, $insertSql);

        if (!$insertStmt) {
            $error = "Unable to prepare the video record.";
        } else {

            mysqli_stmt_bind_param(
                $insertStmt,
                "ssiiiiiss",
                $title,
                $description,
                $validArtistId,
                $validAlbumId,
                $validGenreId,
                $validLanguageId,
                $validYear,
                $videoDbPath,
                $thumbnailDbPath
            );

            if (mysqli_stmt_execute($insertStmt)) {

                $_SESSION['add_video_success'] = "Video has been added successfully.";

                mysqli_stmt_close($insertStmt);

                header("Location: add-video.php");
                exit;

            } else {
                $error = "Unable to insert the video record.";
            }

            mysqli_stmt_close($insertStmt);
        }
    }

    // =====================================
    // REMOVE UPLOADED FILES IF INSERT FAILS
    // =====================================

    if ($error !== '') {

        if ($videoFullPath !== null && file_exists($videoFullPath)) {
            unlink($videoFullPath);
        }

        if ($thumbnailFullPath !== null && file_exists($thumbnailFullPath)) {
            unlink($thumbnailFullPath);
        }
    }
}

// =====================================
// LOAD ADMIN HEADER
// =====================================

include __DIR__ . "/includes/admin-header.php";
?>


<!-- =========================================
     ADD VIDEO PAGE
========================================= -->

<section class="add-media-page">

    <div class="add-media-heading">

        <div>
            <span class="media-eyebrow">CONTENT MANAGEMENT</span>

            <h2>Add New Video</h2>

            <p>
                Add a new video record to your SOUND library.
                Complete the information below.
            </p>
        </div>

        <a href="manage-videos.php" class="add-media-back">
            <i class="fa-solid fa-arrow-left"></i>
            Back to Videos
        </a>

    </div>


    <!-- Error Message -->
    <?php if ($error !== ''): ?>

        <div class="add-media-alert add-media-error" role="alert">

            <i class="fa-solid fa-circle-exclamation"></i>

            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>

        </div>

    <?php endif; ?>


    <!-- Success Message -->
    <?php if ($success !== ''): ?>

        <div class="add-media-alert add-media-success" role="status">

            <i class="fa-solid fa-circle-check"></i>

            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>

        </div>

    <?php endif; ?>


    <!-- Video Form Card -->
    <div class="add-media-card">

        <div class="add-media-card-heading">

            <div class="add-media-card-icon">
                <i class="fa-solid fa-video"></i>
            </div>

            <div>
                <h3>Video Information</h3>
                <p>Provide the details of your video record.</p>
            </div>

        </div>


        <form action="" method="POST" enctype="multipart/form-data"
            class="add-media-form">


            <!-- BASIC INFORMATION -->
            <div class="add-media-section">

                <div class="add-media-section-heading">
                    <span class="section-number">01</span>

                    <div>
                        <h4>Basic Information</h4>
                        <p>Enter the main details of your video.</p>
                    </div>
                </div>


                <div class="add-media-grid">

                    <div class="add-media-field field-full">

                        <label for="title">
                            Video Title <span class="required-mark">*</span>
                        </label>

                        <input
                            type="text"
                            id="title"
                            name="title"
                            placeholder="Enter the video title"
                            maxlength="255"
                            value="<?= htmlspecialchars($_POST['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            required
                        >

                    </div>


                    <div class="add-media-field field-full">

                        <label for="description">Description</label>

                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            placeholder="Write something about this video..."
                        ><?= htmlspecialchars($_POST['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

                        <span class="field-hint">
                            Provide a short description of the video.
                        </span>

                    </div>

                </div>

            </div>


            <!-- VIDEO DETAILS -->
            <div class="add-media-section">

                <div class="add-media-section-heading">
                    <span class="section-number">02</span>

                    <div>
                        <h4>Video Details</h4>
                        <p>Organize the video using its categories.</p>
                    </div>
                </div>


                <div class="add-media-grid">

                    <!-- ARTIST -->
                    <div class="add-media-field">

                        <label for="artist_id">Artist</label>

                        <select id="artist_id" name="artist_id">

                            <option value="">Select Artist (Optional)</option>

                            <?php foreach ($artists as $artist): ?>

                                <option
                                    value="<?= (int) $artist['id'] ?>"
                                    <?= (($_POST['artist_id'] ?? '') == $artist['id']) ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($artist['artist_name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- ALBUM -->
                    <div class="add-media-field">

                        <label for="album_id">Album</label>

                        <select id="album_id" name="album_id">

                            <option value="">Select Album (Optional)</option>

                            <?php foreach ($albums as $album): ?>

                                <option
                                    value="<?= (int) $album['id'] ?>"
                                    data-artist-id="<?= (int) $album['artist_id'] ?>"
                                    <?= (($_POST['album_id'] ?? '') == $album['id']) ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($album['album_name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- GENRE -->
                    <div class="add-media-field">

                        <label for="genre_id">Genre</label>

                        <select id="genre_id" name="genre_id">

                            <option value="">Select Genre (Optional)</option>

                            <?php foreach ($genres as $genre): ?>

                                <option
                                    value="<?= (int) $genre['id'] ?>"
                                    <?= (($_POST['genre_id'] ?? '') == $genre['id']) ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($genre['genre_name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- LANGUAGE -->
                    <div class="add-media-field">

                        <label for="language_id">Language</label>

                        <select id="language_id" name="language_id">

                            <option value="">Select Language (Optional)</option>

                            <?php foreach ($languages as $language): ?>

                                <option
                                    value="<?= (int) $language['id'] ?>"
                                    <?= (($_POST['language_id'] ?? '') == $language['id']) ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($language['language_name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- RELEASE YEAR -->
                    <div class="add-media-field">

                        <label for="release_year">Release Year</label>

                        <input
                            type="number"
                            id="release_year"
                            name="release_year"
                            placeholder="e.g. 2025"
                            min="1800"
                            max="<?= (int) date('Y') ?>"
                            value="<?= htmlspecialchars($_POST['release_year'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        >

                    </div>

                </div>

            </div>


            <!-- MEDIA UPLOADS -->
            <div class="add-media-section">

                <div class="add-media-section-heading">
                    <span class="section-number">03</span>

                    <div>
                        <h4>Media Files</h4>
                        <p>Upload the video file and its thumbnail.</p>
                    </div>
                </div>


                <div class="add-media-grid">

                    <!-- VIDEO FILE -->
                    <div class="add-media-field field-full">

                        <label for="media_file">
                            Video File <span class="required-mark">*</span>
                        </label>

                        <div class="media-upload-box">

                            <div class="media-upload-icon">
                                <i class="fa-solid fa-file-video"></i>
                            </div>

                            <div class="media-upload-content">

                                <strong>Select Video File</strong>

                                <span>
                                    MP4, WebM or OGG. Maximum 100 MB.
                                </span>

                            </div>

                            <input
                                type="file"
                                id="media_file"
                                name="media_file"
                                accept=".mp4,.webm,.ogv,video/mp4,video/webm,video/ogg"
                                required
                            >

                        </div>

                    </div>


                    <!-- THUMBNAIL -->
                    <div class="add-media-field field-full">

                        <label for="thumbnail">Video Thumbnail</label>

                        <div class="media-upload-box">

                            <div class="media-upload-icon">
                                <i class="fa-solid fa-image"></i>
                            </div>

                            <div class="media-upload-content">

                                <strong>Select Thumbnail</strong>

                                <span>
                                    JPEG, PNG or WebP. Maximum 5 MB. Optional.
                                </span>

                            </div>

                            <input
                                type="file"
                                id="thumbnail"
                                name="thumbnail"
                                accept=".jpg,.jpeg,.png,.webp,image/*"
                            >

                        </div>

                    </div>

                </div>

            </div>


            <!-- FORM ACTIONS -->
            <div class="add-media-actions">

                <a href="manage-videos.php" class="add-media-cancel">
                    Cancel
                </a>

                <button type="submit" class="add-media-submit">

                    <i class="fa-solid fa-plus"></i>

                    <span>Add Video to SOUND</span>

                </button>

            </div>


        </form>

    </div>

</section>


<?php include __DIR__ . "/includes/admin-footer.php"; ?>
