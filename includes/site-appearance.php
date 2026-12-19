<?php
/*
 * includes/site-appearance.php
 * Loads the global appearance settings (theme, accent, border width) saved by the admin
 * and prints them into the <head> of every page.
 *
 * Used by:
 *   - includes/header.php              (public pages)
 *   - admin/includes/admin-header.php  (admin pages)
 *   - admin/site-settings.php          (the settings page itself)
 *
 * If the settings cannot be loaded (missing table, database problem...),
 * the project defaults are used, so the website never crashes because of this file.
 */

// Make MySQLi return false on errors (instead of stopping the page), so a failed
// settings query can never break the website.
mysqli_report(MYSQLI_REPORT_OFF);

// Make sure the database connection exists ($conn from config/db.php).
if (!isset($conn)) {
    include_once __DIR__ . "/../config/db.php";
}


/* =========================================
   TABLE AND COLUMN NAMES
   If your site_settings columns are named differently,
   change ONLY these names. Everything else uses them.
========================================= */

function sound_settings_table()
{
    return 'site_settings';
}

function sound_settings_columns()
{
    return [
        'key'        => 'setting_key',     // the setting name, e.g. site_theme
        'value'      => 'setting_value',   // the setting value, e.g. dark
        'updated_by' => 'updated_by',      // users.id of the admin who changed it
    ];
}

// The setting keys stored in the database.
function sound_setting_keys()
{
    return [
        'theme'        => 'site_theme',
        'accent'       => 'site_accent',
        'border_width' => 'site_border_width',
    ];
}


/* =========================================
   ALLOWED VALUES (allowlists)
   Nothing outside these lists is ever accepted or printed.
========================================= */

// Project defaults (used on first run, on reset, and if the database fails).
function sound_default_settings()
{
    return [
        'theme'        => 'dark',
        'accent'       => 'violet',
        'border_width' => '1',        // pixels (this is the "Thin" option, the current look)
    ];
}

function sound_allowed_values()
{
    return [
        'theme'        => ['dark', 'light'],
        'accent'       => ['violet', 'blue', 'green', 'orange', 'pink'],
        'border_width' => ['0.5', '1', '1.5', '2', '3'],
    ];
}


/* =========================================
   LOAD THE SAVED SETTINGS
========================================= */

function sound_get_site_settings()
{
    static $cache = null;

    // Only query the database once per request.
    if ($cache !== null) {
        return $cache;
    }

    $settings = sound_default_settings();
    $allowed  = sound_allowed_values();
    $db       = $GLOBALS['conn'] ?? null;

    if ($db) {

        $table = sound_settings_table();
        $cols  = sound_settings_columns();
        $keys  = sound_setting_keys();

        $sql = "SELECT `{$cols['key']}`, `{$cols['value']}`
                FROM `{$table}`
                WHERE `{$cols['key']}` IN (?, ?, ?)";

        $stmt = mysqli_prepare($db, $sql);

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, "sss", $keys['theme'], $keys['accent'], $keys['border_width']);

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_bind_result($stmt, $savedKey, $savedValue);

                while (mysqli_stmt_fetch($stmt)) {

                    $name = array_search($savedKey, $keys, true);

                    // Only accept values that are in the allowlist.
                    if ($name !== false && in_array((string)$savedValue, $allowed[$name], true)) {
                        $settings[$name] = (string)$savedValue;
                    }
                }
            }

            mysqli_stmt_close($stmt);
        }
    }

    $cache = $settings;
    return $cache;
}


/* =========================================
   PRINT INTO <head>
   Must be placed AFTER the style.css <link>, so the border width
   below can override the default --border-width from style.css.
========================================= */

function sound_render_appearance_head()
{
    $settings = sound_get_site_settings();

    // All three values come from the allowlists, so they are safe to print.
    $borderWidth = $settings['border_width'];
    $defaults = [
        'theme'  => $settings['theme'],
        'accent' => $settings['accent'],
    ];

    echo "<style id=\"site-appearance\">:root { --border-width: {$borderWidth}px; }</style>\n";

    // Runs before the page is painted, so there is no flash of the wrong theme.
    // A visitor's own choice (saved in localStorage by theme.js) wins over the admin default.
    echo "<script>\n";
    echo "window.SOUND_DEFAULTS = " . json_encode($defaults) . ";\n";
    echo "(function () {\n";
    echo "    var root = document.documentElement;\n";
    echo "    var theme = null, accent = null;\n";
    echo "    try {\n";
    echo "        theme = localStorage.getItem('theme');\n";
    echo "        accent = localStorage.getItem('accent');\n";
    echo "    } catch (e) {}\n";
    echo "    var themes = " . json_encode(sound_allowed_values()['theme']) . ";\n";
    echo "    var accents = " . json_encode(sound_allowed_values()['accent']) . ";\n";
    echo "    if (themes.indexOf(theme) === -1) { theme = null; }\n";
    echo "    if (accents.indexOf(accent) === -1) { accent = null; }\n";
    echo "    root.setAttribute('data-theme', theme || window.SOUND_DEFAULTS.theme);\n";
    echo "    root.setAttribute('data-accent', accent || window.SOUND_DEFAULTS.accent);\n";
    echo "})();\n";
    echo "</script>\n";
}
