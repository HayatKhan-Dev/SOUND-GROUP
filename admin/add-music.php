<?php
session_start();

if (!isset($_SESSION['user_db_id'])) {
    header("Location: ../login.php");
    exit;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . "/../config/db.php";
$pageTitle = "Add Music | SOUND";
$adminPageHeading = "Add Music";
$adminPageStylesheet = "assets/css/add-media.css";
$error = "";
$success = "";

$artists = [];
$albums = [];
$genres = [];
$languages = [];

$artistResult = mysqli_query($conn, "SELECT id, artist_name FROM artists ORDER BY artist_name ASC");
if (!$artistResult) {
    $error = "Unable to retrieve artists.";
} else {
    while ($row = mysqli_fetch_assoc($artistResult)) {
        $artists[] = $row;
    }
    mysqli_free_result($artistResult);
}

$albumResult = mysqli_query($conn, "SELECT id, album_name, artist_id FROM albums ORDER BY album_name ASC");
if (!$albumResult) {
    $error = "Unable to retrieve albums.";
} else {
    while ($row = mysqli_fetch_assoc($albumResult)) {
        $albums[] = $row;
    }
    mysqli_free_result($albumResult);
}

$genreResult = mysqli_query($conn, "SELECT id, genre_name FROM genres ORDER BY genre_name ASC");
if (!$genreResult) {
    $error = "Unable to retrieve the genres.";
} else {
    while ($row = mysqli_fetch_assoc($genreResult)) {
        $genres[] = $row;
    }
    mysqli_free_result($genreResult);
}

$languageResult = mysqli_query($conn, "SELECT id, language_name FROM languages ORDER BY language_name ASC");
if (!$languageResult) {
    $error = "Unable to retrieve language right now.";
} else {
    while ($row = mysqli_fetch_assoc($languageResult)) {
        $languages[] = $row;
    }
    mysqli_free_result($languageResult);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $artistId = $_POST['artist_id'] ?? '';
    $albumId = $_POST['album_id'] ?? '';
    $genreId = $_POST['genre_id'] ?? '';
    $languageId = $_POST['language_id'] ?? '';
    $releaseYear = $_POST['release_year'] ?? '';
    $mediaFile = $_FILES['media_file'] ?? null;
    $thumbnail = $_FILES['thumbnail'] ?? null;

    $validArtistId = null;
    $validAlbumId = null;
    $validGenreId = null;
    $validLanguageId = null;

    if ($title === '') {
        $error = "Music title cannot be empty.";
    } else if (!is_array($mediaFile) || ($mediaFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = "Please select a valid audio file and try again.";
    } else if (is_array($thumbnail) && !in_array($thumbnail['error'] ?? UPLOAD_ERR_NO_FILE, [UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE], true)) {
        $error = "There was a problem uploading the thumbnail.";
    } else if ($releaseYear !== "") {
        $validYear = filter_var($releaseYear, FILTER_VALIDATE_INT);
        if ($validYear === false) {
            $error = "Enter a valid release year.";
        } else if ($validYear > (int) date('Y')) {
            $error = "Cannot set the year greater than the current year.";
        } else if ($validYear < 1800) {
            $error = "Release year cannot be less than 1800.";
        }
    }

    if ($error === '' && $artistId !== "") {
        $validArtistId = filter_var($artistId, FILTER_VALIDATE_INT);
        if ($validArtistId <= 0) {
            $error = "Artist id cannot be less than or equals to 0.";
        } else if ($validArtistId === false) {
            $error = "Please enter a valid artist id";
        } else {
            $artistCheck = mysqli_query($conn, "SELECT id from artists WHERE id = {$validArtistId} LIMIT 1");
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

    if ($error === '' && $albumId !== '') {
        $validAlbumId = filter_var($albumId, FILTER_VALIDATE_INT);
        if ($validAlbumId === false || $validAlbumId <= 0) {
            $error = "Invalid album ID.";
        } else {
            $albumCheck = mysqli_query($conn, "SELECT id, artist_id FROM albums WHERE id = " . (int) $validAlbumId . " LIMIT 1");
            if (!$albumCheck) {
                $error = "Unable to verify the selected album.";
            } else {
                $albumRecord = mysqli_fetch_assoc($albumCheck);
                if (!$albumRecord) {
                    $error = "Selected album does not exist.";
                } else if ($validArtistId === null) {
                    $error = "Please select the artist associated with this album.";
                } else if ((int) $albumRecord['artist_id'] !== $validArtistId) {
                    $error = "The selected album does not belong to the selected artist.";
                }
                mysqli_free_result($albumCheck);
            }
        }
    }

    if ($error === '' && $genreId !== '') {
        $validGenreId = filter_var($genreId, FILTER_VALIDATE_INT);
        if ($validGenreId === false || $validGenreId <= 0) {
            $error = "Invalid genre ID.";
        } else {
            $genreCheck = mysqli_query($conn, "SELECT id FROM genres WHERE id = " . (int) $validGenreId . " LIMIT 1");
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

    if ($error === '' && $languageId !== '') {
        $validLanguageId = filter_var($languageId, FILTER_VALIDATE_INT);
        if ($validLanguageId === false || $validLanguageId <= 0) {
            $error = "Invalid language ID.";
        } else {
            $languageCheck = mysqli_query($conn, "SELECT id FROM languages WHERE id = " . (int) $validLanguageId . " LIMIT 1");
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

    $thumbnailMimeType = null;
    if ($error === '' && is_array($thumbnail) && ($thumbnail['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $thumbnailTmpPath = $thumbnail['tmp_name'] ?? '';
        $maxThumbnailSize = 5 * 1024 * 1024;
        if (!is_uploaded_file($thumbnailTmpPath)) {
            $error = "Invalid thumbnail upload.";
        } else {
            $thumbnailSize = filesize($thumbnailTmpPath);
            if ($thumbnailSize === false || $thumbnailSize <= 0 || $thumbnailSize > $maxThumbnailSize) {
                $error = "Thumbnail cannot be empty or larger than 5 MB.";
            } else {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                if ($finfo === false) {
                    $error = "Unable to validate thumbnail file.";
                } else {
                    $thumbnailMimeType = finfo_file($finfo, $thumbnailTmpPath);
                    finfo_close($finfo);
                    $allowedThumbnailTypes = ['image/jpeg', 'image/png', 'image/webp'];
                    if ($thumbnailMimeType === false || !in_array($thumbnailMimeType, $allowedThumbnailTypes, true)) {
                        $error = "Only JPEG, PNG and WebP thumbnails are allowed.";
                    } else {
                        $imageInfo = getimagesize($thumbnailTmpPath);
                        if ($imageInfo === false) {
                            $error = "The uploaded thumbnail is not a valid image.";
                        } else if ($imageInfo['mime'] !== $thumbnailMimeType) {
                            $error = "Invalid thumbnail image format.";
                        }
                    }
                }
            }
        }
    }




}

include __DIR__ . "/includes/admin-header.php";
?>


<!-- =========================================
     ADD MUSIC PAGE
========================================= -->

<section class="add-media-page">

    <!-- Page Heading -->
    <div class="add-media-heading">

        <div>
            <span class="media-eyebrow">CONTENT MANAGEMENT</span>

            <h2>Add New Music</h2>

            <p>
                Add a new music record to your SOUND library.
                Complete the information below.
            </p>
        </div>

        <a href="manage-music.php" class="add-media-back">
            <i class="fa-solid fa-arrow-left"></i>
            Back to Library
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


    <!-- Music Form Card -->
    <div class="add-media-card">

        <div class="add-media-card-heading">

            <div class="add-media-card-icon">
                <i class="fa-solid fa-music"></i>
            </div>

            <div>
                <h3>Music Information</h3>
                <p>Provide the details of your music record.</p>
            </div>

        </div>


        <form action="" method="POST" enctype="multipart/form-data" class="add-media-form">


            <!-- =========================================
                 BASIC INFORMATION
            ========================================== -->

            <div class="add-media-section">

                <div class="add-media-section-heading">
                    <span class="section-number">01</span>

                    <div>
                        <h4>Basic Information</h4>
                        <p>Enter the main details of your music.</p>
                    </div>
                </div>


                <div class="add-media-grid">

                    <!-- Music Title -->
                    <div class="add-media-field field-full">

                        <label for="title">
                            Music Title <span class="required-mark">*</span>
                        </label>

                        <input type="text" id="title" name="title" placeholder="Enter the music title" maxlength="255"
                            required>

                    </div>


                    <!-- Description -->
                    <div class="add-media-field field-full">

                        <label for="description">Description</label>

                        <textarea id="description" name="description" rows="4"
                            placeholder="Write something about this music..."></textarea>

                        <span class="field-hint">
                            Provide a short description of the music.
                        </span>

                    </div>

                </div>

            </div>


            <!-- =========================================
                 MUSIC DETAILS
            ========================================== -->

            <div class="add-media-section">

                <div class="add-media-section-heading">

                    <span class="section-number">02</span>

                    <div>
                        <h4>Music Details</h4>
                        <p>Organize the music using its categories.</p>
                    </div>

                </div>


                <div class="add-media-grid">


                    <!-- Artist -->
                    <div class="add-media-field">

                        <label for="artist_id">Artist</label>

                        <select id="artist_id" name="artist_id">

                            <option value="">
                                Select Artist (Optional)
                            </option>

                            <?php foreach ($artists as $artist): ?>

                                <option value="<?= (int) $artist['id'] ?>">
                                    <?= htmlspecialchars($artist['artist_name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- Album -->
                    <div class="add-media-field">

                        <label for="album_id">Album</label>

                        <select id="album_id" name="album_id">

                            <option value="">
                                Select Album (Optional)
                            </option>

                            <?php foreach ($albums as $album): ?>

                                <option value="<?= (int) $album['id'] ?>" data-artist-id="<?= (int) $album['artist_id'] ?>">
                                    <?= htmlspecialchars($album['album_name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- Genre -->
                    <div class="add-media-field">

                        <label for="genre_id">Genre</label>

                        <select id="genre_id" name="genre_id">

                            <option value="">
                                Select Genre (Optional)
                            </option>

                            <?php foreach ($genres as $genre): ?>

                                <option value="<?= (int) $genre['id'] ?>">
                                    <?= htmlspecialchars($genre['genre_name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- Language -->
                    <div class="add-media-field">

                        <label for="language_id">Language</label>

                        <select id="language_id" name="language_id">

                            <option value="">
                                Select Language (Optional)
                            </option>

                            <?php foreach ($languages as $language): ?>

                                <option value="<?= (int) $language['id'] ?>">
                                    <?= htmlspecialchars($language['language_name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- Release Year -->
                    <div class="add-media-field">

                        <label for="release_year">Release Year</label>

                        <input type="number" id="release_year" name="release_year" placeholder="e.g. 2025" min="1800"
                            max="<?= (int) date('Y') ?>">

                    </div>

                </div>

            </div>


            <!-- =========================================
                 MEDIA UPLOADS
            ========================================== -->

            <div class="add-media-section">

                <div class="add-media-section-heading">

                    <span class="section-number">03</span>

                    <div>
                        <h4>Media Files</h4>
                        <p>Upload the audio file and its thumbnail.</p>
                    </div>

                </div>


                <div class="add-media-grid">


                    <!-- Music File -->
                    <div class="add-media-field field-full">

                        <label for="media_file">
                            Music File <span class="required-mark">*</span>
                        </label>

                        <div class="media-upload-box">

                            <div class="media-upload-icon">
                                <i class="fa-solid fa-file-audio"></i>
                            </div>

                            <div class="media-upload-content">

                                <strong>Select Audio File</strong>

                                <span>
                                    Choose the audio file for this music record.
                                </span>

                            </div>

                            <input type="file" id="media_file" name="media_file" accept="audio/*" required>

                        </div>

                    </div>


                    <!-- Thumbnail -->
                    <div class="add-media-field field-full">

                        <label for="thumbnail">Music Thumbnail</label>

                        <div class="media-upload-box">

                            <div class="media-upload-icon">
                                <i class="fa-solid fa-image"></i>
                            </div>

                            <div class="media-upload-content">

                                <strong>Select Thumbnail</strong>

                                <span>
                                    Choose an image for the music artwork.
                                </span>

                            </div>

                            <input type="file" id="thumbnail" name="thumbnail" accept="image/jpeg,image/png,image/webp">

                        </div>

                    </div>

                </div>

            </div>


            <!-- =========================================
                 FORM ACTIONS
            ========================================== -->

            <div class="add-media-actions">

                <a href="manage-music.php" class="add-media-cancel">
                    Cancel
                </a>

                <button type="submit" class="add-media-submit">

                    <i class="fa-solid fa-plus"></i>

                    <span>Add Music to SOUND</span>

                </button>

            </div>


        </form>

    </div>

</section>


<?php include __DIR__ . "/includes/admin-footer.php"; ?>