<?php
$pageTitle = $pageTitle ?? "SOUND | Entertainment";

$isLoggedIn = isset($_SESSION['user_db_id'], $_SESSION['role']);
$userName = $_SESSION['name'] ?? 'User';
$userRole = $_SESSION['role'] ?? '';


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/header.css?v=3">
    <link rel="stylesheet" href="assets/css/footer.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/all.min.css">

    <?php if (!empty($pageStylesheet)): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($pageStylesheet, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    
    <?php
    include_once __DIR__ . "/site-appearance.php";
    sound_render_appearance_head();
    ?>
</head>



<body>
    <header>
        <nav class="navbar" aria-label="Main navigation">

            <div class="navbar-brand">
                <a href="index.php" class="logo" aria-label="SOUND homepage">
                    <span class="logo-name">
                        <span class="logo-initial">S</span>OUND
                        <span class="logo-dot"></span>
                    </span>
                    <span class="logo-tagline">MUSIC · VIDEO · DISCOVERY</span>
                </a>
            </div>

            <ul class="nav-links">
                <li class="nav-item"><a href="index.php" class="nav-link" aria-current="page">Home</a></li>
                <li class="nav-item"><a href="music.php" class="nav-link">Music</a></li>
                <li class="nav-item"><a href="videos.php" class="nav-link">Videos</a></li>
                <li class="nav-item"><a href="artists.php" class="nav-link">Artists</a></li>
                <li class="nav-item"><a href="about.php" class="nav-link">About</a></li>
            </ul>

            <form action="search.php" method="GET" class="nav-search">
                <input type="search" name="q" id="site-search" placeholder="Search music, videos..."
                    aria-label="Search music and videos">
                <button type="submit" class="search-btn">Search</button>
            </form>

            <div class="auth-actions">
                <button type="button" class="theme-toggle" id="theme-toggle" aria-label="Toggle light  dark theme"
                    title="Toggle theme">
                    <i class="fa-solid fa-sun theme-icon theme-icon-light" aria-hidden="true"></i>
                    <i class="fa-solid fa-moon theme-icon theme-icon-dark" aria-hidden="true"></i>
                </button>

                <?php if ($isLoggedIn): ?>

                    <span class="nav-user-name">
                        Welcome, <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
                    </span>

                    <?php if ($userRole === 'admin'): ?>
                        <a href="admin/dashboard.php" class="btn-login">Dashboard</a>
                    <?php endif; ?>

                    <a href="logout.php" class="btn-register">Logout</a>

                <?php else: ?>

                    <a href="login.php" class="btn-login">Login</a>
                    <a href="register.php" class="btn-register">Register</a>

                <?php endif; ?>
            </div>
        </nav>
    </header>