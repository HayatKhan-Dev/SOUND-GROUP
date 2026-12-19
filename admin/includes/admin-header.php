<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle ?? 'SOUND Admin', ENT_QUOTES, 'UTF-8') ?></title>

    <!-- Global Theme Variables -->
    <link rel="stylesheet" href="../assets/css/style.css">

    <!-- Admin Dashboard Styles -->
    <link rel="stylesheet" href="assets/css/dashboard.css">

    <?php if (!empty($adminPageStylesheet)): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($adminPageStylesheet, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/all.min.css">

    <?php
    include_once __DIR__ . "/../../includes/site-appearance.php";
    sound_render_appearance_head();
    ?>
</head>


<body class="admin-body">

    <div class="admin-layout">

        <?php include __DIR__ . "/sidebar.php"; ?>


        <!-- Main Dashboard Area -->
        <div class="admin-main">


            <!-- Top Header -->
            <header class="admin-topbar">

                <div class="admin-topbar-left">

                    <span class="admin-topbar-eyebrow">
                        SOUND ADMINISTRATION
                    </span>

                    <h1>
                        <?= htmlspecialchars($adminPageHeading ?? 'Dashboard', ENT_QUOTES, 'UTF-8') ?>
                    </h1>

                </div>


                <div class="admin-topbar-right">

                    <span class="admin-status">
                        <span class="admin-status-dot"></span>
                        System Online
                    </span>

                    <button type="button" class="theme-toggle admin-theme-toggle" id="theme-toggle"
                        aria-label="Toggle light and dark theme" title="Toggle theme">
                        <i class="fa-solid fa-sun theme-icon theme-icon-light" aria-hidden="true"></i>
                        <i class="fa-solid fa-moon theme-icon theme-icon-dark" aria-hidden="true"></i>
                    </button>

                </div>

            </header>


            <!-- Dashboard Content Starts Here -->
            <main class="admin-content">