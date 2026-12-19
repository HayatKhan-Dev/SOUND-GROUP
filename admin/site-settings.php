<?php
/*
 * admin/site-settings.php
 * Global Site Settings: website theme, accent color and border width.
 *
 * How this page works (short version for your teacher):
 *  1. Only a logged-in admin can open it.
 *  2. The three settings are saved in the existing site_settings table
 *     (site_theme, site_accent, site_border_width) together with the admin's id.
 *  3. Every value is checked against an allowlist (includes/site-appearance.php),
 *     so no arbitrary CSS can ever be saved.
 *  4. The headers print the saved values into every page, and theme.js uses them
 *     as defaults. A visitor's own choice in localStorage still wins.
 *  5. The preview on this page is only for demonstration. Nothing is saved
 *     until the admin clicks "Save Settings".
 */

session_start();

/* ---------- Authentication & authorization ---------- */
if (!isset($_SESSION['user_db_id'])) {
    header("Location: ../login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . "/../config/db.php";
include_once __DIR__ . "/../includes/site-appearance.php";

/* ---------- Page variables for the admin header ---------- */
$pageTitle = "Site Settings | SOUND";
$adminPageHeading = "Site Settings";
$adminPageStylesheet = "assets/css/site-settings.css";

$adminId = (int)$_SESSION['user_db_id'];   // users.id of the logged-in admin


/* =========================================
   SMALL HELPER FUNCTIONS
========================================= */

// Safe output (prevents XSS).
function ss_h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Save a message in the session, then redirect (POST-Redirect-GET).
function ss_redirect($type, $message)
{
    $_SESSION['ss_flash'] = ['type' => $type, 'message' => $message];
    header("Location: site-settings.php");
    exit;
}

// Insert or update ONE setting and store which admin changed it.
function ss_save_setting($conn, $settingKey, $settingValue, $adminId)
{
    $table = sound_settings_table();
    $cols  = sound_settings_columns();

    // Does this setting already exist?
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM `{$table}` WHERE `{$cols['key']}` = ?");
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, "s", $settingKey);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $existing);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    if ($existing > 0) {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE `{$table}` SET `{$cols['value']}` = ?, `{$cols['updated_by']}` = ? WHERE `{$cols['key']}` = ?"
        );
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, "sis", $settingValue, $adminId, $settingKey);
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO `{$table}` (`{$cols['key']}`, `{$cols['value']}`, `{$cols['updated_by']}`) VALUES (?, ?, ?)"
        );
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, "ssi", $settingKey, $settingValue, $adminId);
    }

    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}

// Save all three settings together (all or nothing).
function ss_save_all($conn, $values, $adminId)
{
    $keys = sound_setting_keys();

    mysqli_begin_transaction($conn);

    foreach ($keys as $name => $settingKey) {
        if (!ss_save_setting($conn, $settingKey, $values[$name], $adminId)) {
            mysqli_rollback($conn);
            return false;
        }
    }

    mysqli_commit($conn);
    return true;
}


/* =========================================
   OPTIONS SHOWN ON THE PAGE
========================================= */

$allowed  = sound_allowed_values();
$defaults = sound_default_settings();

$themeOptions = [
    'dark'  => ['label' => 'Dark',  'icon' => 'fa-moon', 'text' => 'Deep, low-glare surfaces'],
    'light' => ['label' => 'Light', 'icon' => 'fa-sun',  'text' => 'Bright, clean surfaces'],
];

$accentOptions = [
    'violet' => 'Violet',
    'blue'   => 'Blue',
    'green'  => 'Green',
    'orange' => 'Orange',
    'pink'   => 'Pink',
];

$borderOptions = [
    '0.5' => 'Subtle',
    '1'   => 'Thin',
    '1.5' => 'Normal',
    '2'   => 'Bold',
    '3'   => 'Heavy',
];


/* =========================================
   CSRF TOKEN AND FLASH MESSAGE
========================================= */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$flash = $_SESSION['ss_flash'] ?? null;
unset($_SESSION['ss_flash']);


/* =========================================
   HANDLE FORM SUBMISSIONS (POST)
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';
    $error = '';

    if (!isset($_POST['csrf_token']) || !hash_equals($csrf, (string)$_POST['csrf_token'])) {

        $error = "Security check failed. Please reload the page and try again.";

    } elseif ($action === 'save') {

        $newTheme  = $_POST['theme'] ?? '';
        $newAccent = $_POST['accent'] ?? '';
        $newBorder = $_POST['border_width'] ?? '';

        // Allowlist validation: only the predefined values are accepted.
        if (!in_array($newTheme, $allowed['theme'], true)) {
            $error = "Please choose a valid theme.";
        } elseif (!in_array($newAccent, $allowed['accent'], true)) {
            $error = "Please choose a valid accent color.";
        } elseif (!in_array($newBorder, $allowed['border_width'], true)) {
            $error = "Please choose a valid border thickness.";
        } else {

            $newValues = [
                'theme'        => $newTheme,
                'accent'       => $newAccent,
                'border_width' => $newBorder,
            ];

            if (ss_save_all($conn, $newValues, $adminId)) {
                ss_redirect('success', "Appearance settings saved. They now apply across the whole website.");
            }

            $error = "Unable to save the settings. Please try again.";
        }

    } elseif ($action === 'reset') {

        if (ss_save_all($conn, $defaults, $adminId)) {
            ss_redirect('success', "Appearance settings were reset to the project defaults.");
        }

        $error = "Unable to reset the settings. Please try again.";

    } else {

        $error = "Invalid request.";
    }

    if ($error !== '') {
        $flash = ['type' => 'error', 'message' => $error];
    }
}


/* =========================================
   CURRENT SAVED SETTINGS (shown when the page opens)
========================================= */

$saved = sound_get_site_settings();


include __DIR__ . "/includes/admin-header.php";
// If your other admin pages include the sidebar themselves (and admin-header.php does not),
// uncomment the next line:
// include __DIR__ . "/includes/sidebar.php";
?>


<!-- =========================================
     SITE SETTINGS PAGE
========================================= -->

<section class="ss-page">

    <!-- Page Introduction -->
    <div class="ss-page-heading">

        <div class="ss-heading-copy">

            <span class="ss-eyebrow">
                SITE SETTINGS
            </span>

            <h2>Website Appearance</h2>

            <p>
                Manage the visual experience and customize the appearance
                of your SOUND platform.
            </p>

        </div>

    </div>


    <!-- Success / Error Message -->
    <?php if ($flash): ?>

        <?php $isSuccess = ($flash['type'] === 'success'); ?>

        <div class="ss-alert <?= $isSuccess ? 'ss-alert-success' : 'ss-alert-error' ?>"
             role="<?= $isSuccess ? 'status' : 'alert' ?>">

            <i class="fa-solid <?= $isSuccess ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>

            <span><?= ss_h($flash['message']) ?></span>

        </div>

    <?php endif; ?>


    <div class="ss-layout">

        <!-- =====================================
             APPEARANCE FORM
        ===================================== -->
        <form method="post" action="site-settings.php" id="settings-form" class="ss-card" autocomplete="off">

            <input type="hidden" name="csrf_token" value="<?= ss_h($csrf) ?>">

            <div class="ss-card-heading">

                <div class="ss-card-icon">
                    <i class="fa-solid fa-palette"></i>
                </div>

                <div>
                    <h3>Appearance Controls</h3>
                    <p>
                        Currently saved:
                        <strong><?= ss_h($themeOptions[$saved['theme']]['label']) ?></strong> theme,
                        <strong><?= ss_h($accentOptions[$saved['accent']]) ?></strong> accent,
                        <strong><?= ss_h($saved['border_width']) ?>px</strong> borders
                    </p>
                </div>

            </div>


            <!-- 1. Theme -->
            <div class="ss-section">

                <div class="ss-section-heading">
                    <span class="ss-section-number">1</span>
                    <div>
                        <h4>Website Theme</h4>
                        <p>The default theme for visitors who have not chosen their own.</p>
                    </div>
                </div>

                <div class="ss-options ss-options-2">

                    <?php foreach ($themeOptions as $value => $option): ?>

                        <label class="ss-choice">
                            <input type="radio" name="theme" value="<?= ss_h($value) ?>"
                                   <?= $saved['theme'] === $value ? 'checked' : '' ?>>
                            <span class="ss-choice-card">
                                <i class="fa-solid <?= ss_h($option['icon']) ?> ss-choice-icon"></i>
                                <strong><?= ss_h($option['label']) ?></strong>
                                <small><?= ss_h($option['text']) ?></small>
                            </span>
                        </label>

                    <?php endforeach; ?>

                </div>

            </div>


            <!-- 2. Accent -->
            <div class="ss-section">

                <div class="ss-section-heading">
                    <span class="ss-section-number">2</span>
                    <div>
                        <h4>Accent Color</h4>
                        <p>Used for buttons, highlights and active states across the website.</p>
                    </div>
                </div>

                <div class="ss-options ss-options-5">

                    <?php foreach ($accentOptions as $value => $label): ?>

                        <label class="ss-choice ss-swatch" data-accent="<?= ss_h($value) ?>">
                            <input type="radio" name="accent" value="<?= ss_h($value) ?>"
                                   <?= $saved['accent'] === $value ? 'checked' : '' ?>>
                            <span class="ss-choice-card">
                                <span class="ss-swatch-color"><i class="fa-solid fa-check"></i></span>
                                <strong><?= ss_h($label) ?></strong>
                            </span>
                        </label>

                    <?php endforeach; ?>

                </div>

            </div>


            <!-- 3. Border width -->
            <div class="ss-section">

                <div class="ss-section-heading">
                    <span class="ss-section-number">3</span>
                    <div>
                        <h4>Border Thickness</h4>
                        <p>Controls the border width of cards, tables, fields and buttons site-wide.</p>
                    </div>
                </div>

                <div class="ss-options ss-options-5">

                    <?php foreach ($borderOptions as $value => $label): ?>

                        <label class="ss-choice">
                            <input type="radio" name="border_width" value="<?= ss_h($value) ?>"
                                   <?= $saved['border_width'] === $value ? 'checked' : '' ?>>
                            <span class="ss-choice-card">
                                <span class="ss-border-sample" style="border-width: <?= ss_h($value) ?>px;"></span>
                                <strong><?= ss_h($label) ?></strong>
                                <small><?= ss_h($value) ?>px</small>
                            </span>
                        </label>

                    <?php endforeach; ?>

                </div>

            </div>


            <!-- Actions (Save comes first in the HTML so Enter never triggers Reset;
                 CSS shows Reset on the left and Save on the right) -->
            <div class="ss-actions">

                <button type="submit" name="action" value="save" class="ss-submit-btn">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Save Settings
                </button>

                <button type="submit" name="action" value="reset" class="ss-cancel-btn"
                        onclick="return confirm('Reset the theme, accent color and border thickness to the project defaults (Dark, Violet, 1px)?');">
                    <i class="fa-solid fa-rotate-left"></i>
                    Reset to Defaults
                </button>

            </div>

        </form>


        <!-- =====================================
             LIVE PREVIEW (does not save anything)
        ===================================== -->
        <aside class="ss-preview-panel">

            <div class="ss-preview-heading">

                <span class="ss-eyebrow">
                    LIVE PREVIEW
                </span>

                <h3>Preview</h3>

                <p>
                    Shows your pending choices. Nothing is saved until
                    you click Save Settings.
                </p>

            </div>

            <div class="ss-preview"
                 id="ss-preview"
                 data-theme="<?= ss_h($saved['theme']) ?>"
                 data-accent="<?= ss_h($saved['accent']) ?>"
                 style="--border-width: <?= ss_h($saved['border_width']) ?>px;">

                <div class="ss-pv-card">

                    <span class="ss-pv-badge">Sample badge</span>

                    <h4 class="ss-pv-heading">Sample heading</h4>

                    <p class="ss-pv-text">
                        This is how cards, text and borders will look on SOUND.
                    </p>

                    <div class="ss-pv-field">Sample bordered field</div>

                    <div class="ss-pv-actions">
                        <button type="button" class="ss-pv-btn ss-pv-btn-primary">Primary button</button>
                        <button type="button" class="ss-pv-btn ss-pv-btn-secondary">Secondary</button>
                    </div>

                </div>

            </div>

            <div class="ss-pv-summary">
                <span class="ss-pv-chip"><i class="fa-solid fa-circle-half-stroke"></i> <span id="ss-sum-theme">Dark</span></span>
                <span class="ss-pv-chip"><i class="fa-solid fa-droplet"></i> <span id="ss-sum-accent">Violet</span></span>
                <span class="ss-pv-chip"><i class="fa-solid fa-border-all"></i> <span id="ss-sum-border">1px</span></span>
            </div>

        </aside>

    </div>

</section>


<script>
/* Live preview: only changes the preview panel, never saves anything. */
(function () {

    var form    = document.getElementById('settings-form');
    var preview = document.getElementById('ss-preview');

    var themeNames  = { dark: 'Dark', light: 'Light' };
    var accentNames = { violet: 'Violet', blue: 'Blue', green: 'Green', orange: 'Orange', pink: 'Pink' };

    function updatePreview() {
        var theme  = form.elements['theme'].value;
        var accent = form.elements['accent'].value;
        var border = form.elements['border_width'].value;

        preview.setAttribute('data-theme', theme);
        preview.setAttribute('data-accent', accent);
        preview.style.setProperty('--border-width', border + 'px');

        document.getElementById('ss-sum-theme').textContent  = themeNames[theme] || theme;
        document.getElementById('ss-sum-accent').textContent = accentNames[accent] || accent;
        document.getElementById('ss-sum-border').textContent = border + 'px';
    }

    form.addEventListener('change', updatePreview);
    updatePreview();

})();
</script>


<?php include __DIR__ . "/includes/admin-footer.php"; ?>
