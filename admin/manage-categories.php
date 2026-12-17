<?php
/*
 * admin/manage-categories.php
 * Admin Category Management: Artists, Albums, Genres, Languages.
 *
 * How this page works (short version for your teacher):
 *  1. Only a logged-in admin can open it.
 *  2. Every form is a normal POST form with a hidden CSRF token, a "type"
 *     (artist/album/genre/language), an "action" (add/edit/delete) and an "id".
 *  3. On success we save a message in the session and redirect (POST-Redirect-GET).
 *  4. On a validation error we show the page again with the error and the
 *     values the admin typed, so they don't lose their input.
 *  5. Delete is blocked when other records still use the category.
 */

session_start();

/* ---------- Authentication & authorization ---------- */
if (!isset($_SESSION['user_db_id'])) {
    header("Location: ../login.php");
    exit;
}
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . "/../config/db.php";

// Make MySQLi functions return false on errors instead of stopping the page.
// We then check mysqli_stmt_errno() to detect duplicate / foreign-key errors.
mysqli_report(MYSQLI_REPORT_OFF);

/* ---------- Page variables for the admin header ---------- */
$pageTitle = "Manage Categories | SOUND";
$adminPageHeading = "Manage Categories";
$adminPageStylesheet = "assets/css/manage-categories.css";

/* ---------- Small helper functions ---------- */

// Safe output (prevents XSS).
function mc_h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Save a message in the session, then redirect (POST-Redirect-GET).
function mc_redirect($type, $message, $section)
{
    $_SESSION['mc_flash'] = ['type' => $type, 'message' => $message, 'section' => $section];
    header("Location: manage-categories.php#" . $section);
    exit;
}

// Run a "SELECT COUNT(*) ... WHERE something = ?" query with one integer parameter.
function mc_count($conn, $sql, $id)
{
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $total);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    return (int)$total;
}

// Turn a MySQL error number into a friendly message.
// 1062 = duplicate entry, 1451 = row is referenced by a foreign key.
function mc_db_error($errno, $label)
{
    if ($errno == 1062) {
        return "That $label already exists.";
    }
    if ($errno == 1451) {
        return "Cannot delete this $label because other records still use it.";
    }
    return "A database error occurred. Please try again.";
}

// Print a success/error box if the message belongs to this section.
function mc_show_flash($flash, $section)
{
    if ($flash && $flash['section'] === $section) {
        $isSuccess = $flash['type'] === 'success';
        echo '<div class="mc-alert mc-alert-' . ($isSuccess ? 'success' : 'danger') . '" role="alert">';
        echo '<i class="fas ' . ($isSuccess ? 'fa-check-circle' : 'fa-exclamation-circle') . '"></i>';
        echo '<span>' . mc_h($flash['message']) . '</span></div>';
    }
}

/* ---------- Category configuration (fixed values, never from user input) ---------- */
$labels   = ['artist' => 'Artist', 'album' => 'Album', 'genre' => 'Genre', 'language' => 'Language'];
$sections = ['artist' => 'artists', 'album' => 'albums', 'genre' => 'genres', 'language' => 'languages'];
$tables   = [
    'artist'   => ['artists',   'artist_name'],
    'album'    => ['albums',    'album_name'],
    'genre'    => ['genres',    'genre_name'],
    'language' => ['languages', 'language_name'],
];
// Maximum name length (adjust if your column sizes are different).
$maxName = ['artist' => 100, 'album' => 100, 'genre' => 50, 'language' => 50];

// For each category: which other records use it? [description, SQL].
$usageChecks = [
    'artist' => [
        ['album(s)',        "SELECT COUNT(*) FROM albums WHERE artist_id = ?"],
        ['media record(s)', "SELECT COUNT(*) FROM media WHERE artist_id = ?"],
    ],
    'album' => [
        ['media record(s)', "SELECT COUNT(*) FROM media WHERE album_id = ?"],
    ],
    'genre' => [
        ['media record(s)', "SELECT COUNT(*) FROM media WHERE genre_id = ?"],
    ],
    'language' => [
        ['media record(s)', "SELECT COUNT(*) FROM media WHERE language_id = ?"],
    ],
];

/* ---------- CSRF token ---------- */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

/* ---------- Flash message from a previous request ---------- */
$flash = $_SESSION['mc_flash'] ?? null;
unset($_SESSION['mc_flash']);

/* ---------- Default values for the four forms ---------- */
$form = [
    'artist'   => ['id' => 0, 'name' => '', 'bio' => ''],
    'album'    => ['id' => 0, 'name' => '', 'artist_id' => 0, 'year' => ''],
    'genre'    => ['id' => 0, 'name' => ''],
    'language' => ['id' => 0, 'name' => ''],
];

$currentYear = (int)date('Y');

/* =====================================================================
   HANDLE FORM SUBMISSIONS (POST)
   ===================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $type   = $_POST['type'] ?? '';
    $action = $_POST['action'] ?? '';
    $error  = '';
    $errorSection = 'top';   // where the error box is shown

    if (!isset($_POST['csrf_token']) || !hash_equals($csrf, (string)$_POST['csrf_token'])) {
        $error = "Security check failed. Please reload the page and try again.";
    } elseif (!isset($labels[$type]) || !in_array($action, ['add', 'edit', 'delete'], true)) {
        $error = "Invalid request.";
    } else {
        $label   = $labels[$type];
        $section = $sections[$type];
        $errorSection = $section;
        $table   = $tables[$type][0];
        $column  = $tables[$type][1];

        // Validate the record ID (0 is used for "add").
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        if ($action !== 'add' && ($id === false || $id < 1)) {
            $error = "Invalid $label ID.";
        }
        if ($id === false) {
            $id = 0;
        }

        // Read and validate the submitted fields (for add / edit).
        $name = trim($_POST['name'] ?? '');
        $bio = '';
        $artistId = 0;
        $year = '';

        if ($action !== 'delete') {
            if ($type === 'artist') {
                $bio = trim($_POST['bio'] ?? '');
            }
            if ($type === 'album') {
                $artistId = (int)filter_var($_POST['artist_id'] ?? 0, FILTER_VALIDATE_INT);
                $year = trim($_POST['release_year'] ?? '');
            }

            // Keep what the admin typed, so the form is refilled if there is an error.
            $form[$type]['id']   = $id;
            $form[$type]['name'] = $name;
            if ($type === 'artist') { $form[$type]['bio'] = $bio; }
            if ($type === 'album')  { $form[$type]['artist_id'] = $artistId; $form[$type]['year'] = $year; }

            if ($error === '') {
                if ($name === '') {
                    $error = "$label name cannot be empty.";
                } elseif (mb_strlen($name) > $maxName[$type]) {
                    $error = "$label name must be {$maxName[$type]} characters or fewer.";
                } elseif ($type === 'artist' && mb_strlen($bio) > 2000) {
                    $error = "Artist bio must be 2000 characters or fewer.";
                } elseif ($type === 'album') {
                    if ($artistId < 1) {
                        $error = "Please choose an artist for this album.";
                    } elseif ($year === '' || !ctype_digit($year) || (int)$year < 1900 || (int)$year > $currentYear + 1) {
                        $error = "Release year must be a number between 1900 and " . ($currentYear + 1) . ".";
                    }
                }
            }
        }

        // ---- Database work (only when validation passed) ----
        if ($error === '') {

            /* ----- DELETE ----- */
            if ($action === 'delete') {
                // Make sure the record exists and get its name for the message.
                $stmt = mysqli_prepare($conn, "SELECT $column FROM $table WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_bind_result($stmt, $existingName);
                $found = mysqli_stmt_fetch($stmt);
                mysqli_stmt_close($stmt);

                if (!$found) {
                    $error = "$label not found. It may already have been deleted.";
                } else {
                    // Is anything still using this record?
                    $usedBy = [];
                    foreach ($usageChecks[$type] as $check) {
                        $total = mc_count($conn, $check[1], $id);
                        if ($total > 0) {
                            $usedBy[] = $total . " " . $check[0];
                        }
                    }

                    if (!empty($usedBy)) {
                        $error = "Cannot delete $label \"$existingName\" because it is still used by "
                               . implode(" and ", $usedBy)
                               . ". Remove or reassign those records first, then try again.";
                    } else {
                        $stmt = mysqli_prepare($conn, "DELETE FROM $table WHERE id = ?");
                        mysqli_stmt_bind_param($stmt, "i", $id);
                        if (mysqli_stmt_execute($stmt)) {
                            mysqli_stmt_close($stmt);
                            mc_redirect('success', "$label \"$existingName\" was deleted.", $section);
                        }
                        $error = mc_db_error(mysqli_stmt_errno($stmt), $label);
                        mysqli_stmt_close($stmt);
                    }
                }
            }

            /* ----- ADD / EDIT ----- */
            else {
                // Edit: the record must exist.
                if ($action === 'edit') {
                    $stmt = mysqli_prepare($conn, "SELECT id FROM $table WHERE id = ?");
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_store_result($stmt);
                    $exists = mysqli_stmt_num_rows($stmt) > 0;
                    mysqli_stmt_close($stmt);
                    if (!$exists) {
                        $error = "$label not found. It may have been deleted.";
                    }
                }

                // Album: the chosen artist must exist.
                if ($error === '' && $type === 'album') {
                    $stmt = mysqli_prepare($conn, "SELECT id FROM artists WHERE id = ?");
                    mysqli_stmt_bind_param($stmt, "i", $artistId);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_store_result($stmt);
                    $artistExists = mysqli_stmt_num_rows($stmt) > 0;
                    mysqli_stmt_close($stmt);
                    if (!$artistExists) {
                        $error = "The selected artist does not exist.";
                    }
                }

                // Duplicate check (ignore the record being edited).
                if ($error === '') {
                    $checkId = ($action === 'edit') ? $id : 0;
                    if ($type === 'album') {
                        $stmt = mysqli_prepare($conn, "SELECT id FROM albums WHERE album_name = ? AND artist_id = ? AND id <> ? LIMIT 1");
                        mysqli_stmt_bind_param($stmt, "sii", $name, $artistId, $checkId);
                    } else {
                        $stmt = mysqli_prepare($conn, "SELECT id FROM $table WHERE $column = ? AND id <> ? LIMIT 1");
                        mysqli_stmt_bind_param($stmt, "si", $name, $checkId);
                    }
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_store_result($stmt);
                    $isDuplicate = mysqli_stmt_num_rows($stmt) > 0;
                    mysqli_stmt_close($stmt);

                    if ($isDuplicate) {
                        $error = ($type === 'album')
                            ? "This artist already has an album named \"$name\"."
                            : "$label \"$name\" already exists.";
                    }
                }

                // Save (INSERT for add, UPDATE for edit).
                if ($error === '') {
                    $bioValue  = ($bio === '') ? null : $bio;
                    $yearValue = (int)$year;

                    if ($action === 'add') {
                        if ($type === 'artist') {
                            $stmt = mysqli_prepare($conn, "INSERT INTO artists (artist_name, bio) VALUES (?, ?)");
                            mysqli_stmt_bind_param($stmt, "ss", $name, $bioValue);
                        } elseif ($type === 'album') {
                            $stmt = mysqli_prepare($conn, "INSERT INTO albums (album_name, artist_id, release_year) VALUES (?, ?, ?)");
                            mysqli_stmt_bind_param($stmt, "sii", $name, $artistId, $yearValue);
                        } else {
                            $stmt = mysqli_prepare($conn, "INSERT INTO $table ($column) VALUES (?)");
                            mysqli_stmt_bind_param($stmt, "s", $name);
                        }
                        $successMessage = "$label \"$name\" was added successfully.";
                    } else {
                        if ($type === 'artist') {
                            $stmt = mysqli_prepare($conn, "UPDATE artists SET artist_name = ?, bio = ? WHERE id = ?");
                            mysqli_stmt_bind_param($stmt, "ssi", $name, $bioValue, $id);
                        } elseif ($type === 'album') {
                            $stmt = mysqli_prepare($conn, "UPDATE albums SET album_name = ?, artist_id = ?, release_year = ? WHERE id = ?");
                            mysqli_stmt_bind_param($stmt, "siii", $name, $artistId, $yearValue, $id);
                        } else {
                            $stmt = mysqli_prepare($conn, "UPDATE $table SET $column = ? WHERE id = ?");
                            mysqli_stmt_bind_param($stmt, "si", $name, $id);
                        }
                        $successMessage = "$label \"$name\" was updated successfully.";
                    }

                    if (mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        mc_redirect('success', $successMessage, $section);
                    }
                    $error = mc_db_error(mysqli_stmt_errno($stmt), $label);
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }

    // If we get here, something went wrong: show the error on this request (no redirect).
    if ($error !== '') {
        $flash = ['type' => 'danger', 'message' => $error, 'section' => $errorSection];
    }
}

/* =====================================================================
   EDIT MODE (GET): ?edit=artist&id=5
   ===================================================================== */
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $editType = $_GET['edit'];
    $editId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if (!isset($labels[$editType]) || !$editId || $editId < 1) {
        $flash = ['type' => 'danger', 'message' => "Invalid edit request.", 'section' => 'top'];
    } else {
        $stmt = mysqli_prepare($conn, "SELECT * FROM " . $tables[$editType][0] . " WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $editId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$row) {
            $flash = ['type' => 'danger', 'message' => $labels[$editType] . " not found.", 'section' => $sections[$editType]];
        } else {
            $form[$editType]['id'] = (int)$row['id'];
            $form[$editType]['name'] = $row[$tables[$editType][1]];
            if ($editType === 'artist') {
                $form['artist']['bio'] = $row['bio'] ?? '';
            }
            if ($editType === 'album') {
                $form['album']['artist_id'] = (int)$row['artist_id'];
                $form['album']['year'] = $row['release_year'];
            }
        }
    }
}

/* =====================================================================
   LOAD DATA FOR THE TABLES (no user input here, so plain queries are fine)
   ===================================================================== */
$artists = mysqli_fetch_all(mysqli_query($conn, 
    "SELECT a.id, a.artist_name, a.bio, a.created_at,
            (SELECT COUNT(*) FROM albums WHERE artist_id = a.id) AS album_count,
            (SELECT COUNT(*) FROM media  WHERE artist_id = a.id) AS media_count
     FROM artists a
     ORDER BY a.artist_name"
), MYSQLI_ASSOC);

$albums = mysqli_fetch_all(mysqli_query($conn, 
    "SELECT al.id, al.album_name, al.artist_id, al.release_year, ar.artist_name,
            (SELECT COUNT(*) FROM media WHERE album_id = al.id) AS media_count
     FROM albums al
     LEFT JOIN artists ar ON ar.id = al.artist_id
     ORDER BY ar.artist_name, al.album_name"
), MYSQLI_ASSOC);

$genres = mysqli_fetch_all(mysqli_query($conn, 
    "SELECT g.id, g.genre_name,
            (SELECT COUNT(*) FROM media WHERE genre_id = g.id) AS media_count
     FROM genres g
     ORDER BY g.genre_name"
), MYSQLI_ASSOC);

$languages = mysqli_fetch_all(mysqli_query($conn, 
    "SELECT l.id, l.language_name,
            (SELECT COUNT(*) FROM media WHERE language_id = l.id) AS media_count
     FROM languages l
     ORDER BY l.language_name"
), MYSQLI_ASSOC);

include __DIR__ . "/includes/admin-header.php";
// If your other admin pages include the sidebar themselves (and admin-header.php does not),
// uncomment the next line:
// include __DIR__ . "/includes/sidebar.php";
?>

<div class="mc-page">

    <?php mc_show_flash($flash, 'top'); ?>

    <!-- Quick links to the four sections -->
    <nav class="mc-jump" aria-label="Category sections">
        <a href="#artists"><i class="fas fa-microphone"></i> Artists <span class="mc-count"><?= count($artists) ?></span></a>
        <a href="#albums"><i class="fas fa-compact-disc"></i> Albums <span class="mc-count"><?= count($albums) ?></span></a>
        <a href="#genres"><i class="fas fa-layer-group"></i> Genres <span class="mc-count"><?= count($genres) ?></span></a>
        <a href="#languages"><i class="fas fa-language"></i> Languages <span class="mc-count"><?= count($languages) ?></span></a>
    </nav>

    <!-- ===================== ARTISTS ===================== -->
    <section class="mc-card" id="artists">
        <div class="mc-card-head">
            <h2><i class="fas fa-microphone"></i> Artists</h2>
            <p>Artists can only be deleted when they have no albums or media.</p>
        </div>

        <?php mc_show_flash($flash, 'artists'); ?>

        <?php $f = $form['artist']; $editing = $f['id'] > 0; ?>
        <form method="post" action="manage-categories.php#artists" class="mc-form" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= mc_h($csrf) ?>">
            <input type="hidden" name="type" value="artist">
            <input type="hidden" name="action" value="<?= $editing ? 'edit' : 'add' ?>">
            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">

            <h3 class="mc-form-title">
                <i class="fas <?= $editing ? 'fa-edit' : 'fa-plus' ?>"></i>
                <?= $editing ? 'Edit artist' : 'Add new artist' ?>
            </h3>

            <div class="mc-fields">
                <div class="mc-field">
                    <label for="artist_name">Artist name</label>
                    <input type="text" id="artist_name" name="name" maxlength="100" required
                           value="<?= mc_h($f['name']) ?>" placeholder="e.g. Coldplay">
                </div>
                <div class="mc-field mc-field-wide">
                    <label for="artist_bio">Bio <span class="mc-optional">(optional)</span></label>
                    <textarea id="artist_bio" name="bio" rows="3" maxlength="2000"
                              placeholder="A short description of the artist"><?= mc_h($f['bio']) ?></textarea>
                </div>
            </div>

            <div class="mc-actions">
                <button type="submit" class="mc-btn mc-btn-primary">
                    <i class="fas <?= $editing ? 'fa-save' : 'fa-plus' ?>"></i> <?= $editing ? 'Save changes' : 'Add artist' ?>
                </button>
                <?php if ($editing): ?>
                    <a href="manage-categories.php#artists" class="mc-btn mc-btn-ghost"><i class="fas fa-times"></i> Cancel</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if (empty($artists)): ?>
            <div class="mc-empty">
                <i class="fas fa-microphone-slash"></i>
                <p>No artists yet. Add your first artist above.</p>
            </div>
        <?php else: ?>
            <div class="mc-table-wrap">
                <table class="mc-table">
                    <thead>
                        <tr>
                            <th>#</th><th>Name</th><th>Bio</th><th>Albums</th><th>Media</th><th>Added</th><th class="mc-col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($artists as $row): ?>
                        <tr class="<?= $f['id'] === (int)$row['id'] ? 'mc-row-editing' : '' ?>">
                            <td data-label="#"><?= (int)$row['id'] ?></td>
                            <td data-label="Name"><strong><?= mc_h($row['artist_name']) ?></strong></td>
                            <td data-label="Bio" class="mc-muted"><?= $row['bio'] ? mc_h(mb_strimwidth($row['bio'], 0, 80, '…')) : '—' ?></td>
                            <td data-label="Albums"><span class="mc-badge <?= $row['album_count'] > 0 ? 'mc-badge-used' : '' ?>"><?= (int)$row['album_count'] ?></span></td>
                            <td data-label="Media"><span class="mc-badge <?= $row['media_count'] > 0 ? 'mc-badge-used' : '' ?>"><?= (int)$row['media_count'] ?></span></td>
                            <td data-label="Added" class="mc-muted"><?= $row['created_at'] ? mc_h(date('M j, Y', strtotime($row['created_at']))) : '—' ?></td>
                            <td data-label="Actions" class="mc-col-actions">
                                <div class="mc-row-actions">
                                    <a href="manage-categories.php?edit=artist&amp;id=<?= (int)$row['id'] ?>#artists" class="mc-btn mc-btn-ghost mc-btn-sm"><i class="fas fa-edit"></i> Edit</a>
                                    <form method="post" action="manage-categories.php#artists" class="mc-inline-form" onsubmit="return confirm('Delete this artist? This cannot be undone.');">
                                        <input type="hidden" name="csrf_token" value="<?= mc_h($csrf) ?>">
                                        <input type="hidden" name="type" value="artist">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                        <button type="submit" class="mc-btn mc-btn-danger mc-btn-sm"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- ===================== ALBUMS ===================== -->
    <section class="mc-card" id="albums">
        <div class="mc-card-head">
            <h2><i class="fas fa-compact-disc"></i> Albums</h2>
            <p>Every album belongs to an artist. Albums can only be deleted when no media uses them.</p>
        </div>

        <?php mc_show_flash($flash, 'albums'); ?>

        <?php $f = $form['album']; $editing = $f['id'] > 0; ?>
        <form method="post" action="manage-categories.php#albums" class="mc-form" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= mc_h($csrf) ?>">
            <input type="hidden" name="type" value="album">
            <input type="hidden" name="action" value="<?= $editing ? 'edit' : 'add' ?>">
            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">

            <h3 class="mc-form-title">
                <i class="fas <?= $editing ? 'fa-edit' : 'fa-plus' ?>"></i>
                <?= $editing ? 'Edit album' : 'Add new album' ?>
            </h3>

            <?php if (empty($artists)): ?>
                <div class="mc-alert mc-alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <span>Add at least one artist first. Albums must belong to an artist.</span>
                </div>
            <?php endif; ?>

            <div class="mc-fields">
                <div class="mc-field">
                    <label for="album_name">Album name</label>
                    <input type="text" id="album_name" name="name" maxlength="100" required
                           value="<?= mc_h($f['name']) ?>" placeholder="e.g. Parachutes">
                </div>
                <div class="mc-field">
                    <label for="album_artist">Artist</label>
                    <select id="album_artist" name="artist_id" required>
                        <option value="">— Select artist —</option>
                        <?php foreach ($artists as $a): ?>
                            <option value="<?= (int)$a['id'] ?>" <?= (int)$f['artist_id'] === (int)$a['id'] ? 'selected' : '' ?>>
                                <?= mc_h($a['artist_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mc-field">
                    <label for="album_year">Release year</label>
                    <input type="number" id="album_year" name="release_year" min="1900" max="<?= $currentYear + 1 ?>" required
                           value="<?= mc_h($f['year']) ?>" placeholder="<?= $currentYear ?>">
                </div>
            </div>

            <div class="mc-actions">
                <button type="submit" class="mc-btn mc-btn-primary">
                    <i class="fas <?= $editing ? 'fa-save' : 'fa-plus' ?>"></i> <?= $editing ? 'Save changes' : 'Add album' ?>
                </button>
                <?php if ($editing): ?>
                    <a href="manage-categories.php#albums" class="mc-btn mc-btn-ghost"><i class="fas fa-times"></i> Cancel</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if (empty($albums)): ?>
            <div class="mc-empty">
                <i class="fas fa-compact-disc"></i>
                <p>No albums yet. Add your first album above.</p>
            </div>
        <?php else: ?>
            <div class="mc-table-wrap">
                <table class="mc-table">
                    <thead>
                        <tr><th>#</th><th>Album</th><th>Artist</th><th>Year</th><th>Media</th><th class="mc-col-actions">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($albums as $row): ?>
                        <tr class="<?= $f['id'] === (int)$row['id'] ? 'mc-row-editing' : '' ?>">
                            <td data-label="#"><?= (int)$row['id'] ?></td>
                            <td data-label="Album"><strong><?= mc_h($row['album_name']) ?></strong></td>
                            <td data-label="Artist"><?= mc_h($row['artist_name'] ?? 'Unknown artist') ?></td>
                            <td data-label="Year"><?= mc_h($row['release_year']) ?></td>
                            <td data-label="Media"><span class="mc-badge <?= $row['media_count'] > 0 ? 'mc-badge-used' : '' ?>"><?= (int)$row['media_count'] ?></span></td>
                            <td data-label="Actions" class="mc-col-actions">
                                <div class="mc-row-actions">
                                    <a href="manage-categories.php?edit=album&amp;id=<?= (int)$row['id'] ?>#albums" class="mc-btn mc-btn-ghost mc-btn-sm"><i class="fas fa-edit"></i> Edit</a>
                                    <form method="post" action="manage-categories.php#albums" class="mc-inline-form" onsubmit="return confirm('Delete this album? This cannot be undone.');">
                                        <input type="hidden" name="csrf_token" value="<?= mc_h($csrf) ?>">
                                        <input type="hidden" name="type" value="album">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                        <button type="submit" class="mc-btn mc-btn-danger mc-btn-sm"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- ===================== GENRES ===================== -->
    <section class="mc-card" id="genres">
        <div class="mc-card-head">
            <h2><i class="fas fa-layer-group"></i> Genres</h2>
            <p>Genres can only be deleted when no media uses them.</p>
        </div>

        <?php mc_show_flash($flash, 'genres'); ?>

        <?php $f = $form['genre']; $editing = $f['id'] > 0; ?>
        <form method="post" action="manage-categories.php#genres" class="mc-form" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= mc_h($csrf) ?>">
            <input type="hidden" name="type" value="genre">
            <input type="hidden" name="action" value="<?= $editing ? 'edit' : 'add' ?>">
            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">

            <h3 class="mc-form-title">
                <i class="fas <?= $editing ? 'fa-edit' : 'fa-plus' ?>"></i>
                <?= $editing ? 'Edit genre' : 'Add new genre' ?>
            </h3>

            <div class="mc-fields">
                <div class="mc-field">
                    <label for="genre_name">Genre name</label>
                    <input type="text" id="genre_name" name="name" maxlength="50" required
                           value="<?= mc_h($f['name']) ?>" placeholder="e.g. Pop">
                </div>
            </div>

            <div class="mc-actions">
                <button type="submit" class="mc-btn mc-btn-primary">
                    <i class="fas <?= $editing ? 'fa-save' : 'fa-plus' ?>"></i> <?= $editing ? 'Save changes' : 'Add genre' ?>
                </button>
                <?php if ($editing): ?>
                    <a href="manage-categories.php#genres" class="mc-btn mc-btn-ghost"><i class="fas fa-times"></i> Cancel</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if (empty($genres)): ?>
            <div class="mc-empty">
                <i class="fas fa-layer-group"></i>
                <p>No genres yet. Add your first genre above.</p>
            </div>
        <?php else: ?>
            <div class="mc-table-wrap">
                <table class="mc-table">
                    <thead>
                        <tr><th>#</th><th>Genre</th><th>Media</th><th class="mc-col-actions">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($genres as $row): ?>
                        <tr class="<?= $f['id'] === (int)$row['id'] ? 'mc-row-editing' : '' ?>">
                            <td data-label="#"><?= (int)$row['id'] ?></td>
                            <td data-label="Genre"><strong><?= mc_h($row['genre_name']) ?></strong></td>
                            <td data-label="Media"><span class="mc-badge <?= $row['media_count'] > 0 ? 'mc-badge-used' : '' ?>"><?= (int)$row['media_count'] ?></span></td>
                            <td data-label="Actions" class="mc-col-actions">
                                <div class="mc-row-actions">
                                    <a href="manage-categories.php?edit=genre&amp;id=<?= (int)$row['id'] ?>#genres" class="mc-btn mc-btn-ghost mc-btn-sm"><i class="fas fa-edit"></i> Edit</a>
                                    <form method="post" action="manage-categories.php#genres" class="mc-inline-form" onsubmit="return confirm('Delete this genre? This cannot be undone.');">
                                        <input type="hidden" name="csrf_token" value="<?= mc_h($csrf) ?>">
                                        <input type="hidden" name="type" value="genre">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                        <button type="submit" class="mc-btn mc-btn-danger mc-btn-sm"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- ===================== LANGUAGES ===================== -->
    <section class="mc-card" id="languages">
        <div class="mc-card-head">
            <h2><i class="fas fa-language"></i> Languages</h2>
            <p>Languages can only be deleted when no media uses them.</p>
        </div>

        <?php mc_show_flash($flash, 'languages'); ?>

        <?php $f = $form['language']; $editing = $f['id'] > 0; ?>
        <form method="post" action="manage-categories.php#languages" class="mc-form" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= mc_h($csrf) ?>">
            <input type="hidden" name="type" value="language">
            <input type="hidden" name="action" value="<?= $editing ? 'edit' : 'add' ?>">
            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">

            <h3 class="mc-form-title">
                <i class="fas <?= $editing ? 'fa-edit' : 'fa-plus' ?>"></i>
                <?= $editing ? 'Edit language' : 'Add new language' ?>
            </h3>

            <div class="mc-fields">
                <div class="mc-field">
                    <label for="language_name">Language name</label>
                    <input type="text" id="language_name" name="name" maxlength="50" required
                           value="<?= mc_h($f['name']) ?>" placeholder="e.g. English">
                </div>
            </div>

            <div class="mc-actions">
                <button type="submit" class="mc-btn mc-btn-primary">
                    <i class="fas <?= $editing ? 'fa-save' : 'fa-plus' ?>"></i> <?= $editing ? 'Save changes' : 'Add language' ?>
                </button>
                <?php if ($editing): ?>
                    <a href="manage-categories.php#languages" class="mc-btn mc-btn-ghost"><i class="fas fa-times"></i> Cancel</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if (empty($languages)): ?>
            <div class="mc-empty">
                <i class="fas fa-language"></i>
                <p>No languages yet. Add your first language above.</p>
            </div>
        <?php else: ?>
            <div class="mc-table-wrap">
                <table class="mc-table">
                    <thead>
                        <tr><th>#</th><th>Language</th><th>Media</th><th class="mc-col-actions">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($languages as $row): ?>
                        <tr class="<?= $f['id'] === (int)$row['id'] ? 'mc-row-editing' : '' ?>">
                            <td data-label="#"><?= (int)$row['id'] ?></td>
                            <td data-label="Language"><strong><?= mc_h($row['language_name']) ?></strong></td>
                            <td data-label="Media"><span class="mc-badge <?= $row['media_count'] > 0 ? 'mc-badge-used' : '' ?>"><?= (int)$row['media_count'] ?></span></td>
                            <td data-label="Actions" class="mc-col-actions">
                                <div class="mc-row-actions">
                                    <a href="manage-categories.php?edit=language&amp;id=<?= (int)$row['id'] ?>#languages" class="mc-btn mc-btn-ghost mc-btn-sm"><i class="fas fa-edit"></i> Edit</a>
                                    <form method="post" action="manage-categories.php#languages" class="mc-inline-form" onsubmit="return confirm('Delete this language? This cannot be undone.');">
                                        <input type="hidden" name="csrf_token" value="<?= mc_h($csrf) ?>">
                                        <input type="hidden" name="type" value="language">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                        <button type="submit" class="mc-btn mc-btn-danger mc-btn-sm"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

</div>

<?php include __DIR__ . "/includes/admin-footer.php"; ?>
