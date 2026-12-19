
<?php
    $currentPage = basename($_SERVER['PHP_SELF']);
    $adminName = $_SESSION['name'] ?? 'Administrator';
?>

<aside class="admin-sidebar">

    <!-- Sidebar Brand -->
    <div class="admin-brand">
        <a href="dashboard.php" class="admin-logo">
            <span class="admin-logo-initial">S</span>OUND
            <span class="admin-logo-dot"></span>
        </a>

        <span class="admin-brand-tagline">ADMINISTRATION PANEL</span>
    </div>


    <!-- Sidebar Navigation -->
    <nav class="admin-sidebar-nav">

        <span class="admin-nav-label">WORKSPACE</span>

        <a href="dashboard.php" class="admin-nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-chart-pie"></i>
            <span>Dashboard</span>
        </a>


        <span class="admin-nav-label">MANAGEMENT</span>

        <a href="manage-music.php" class="admin-nav-link <?= $currentPage === 'manage-music.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-music"></i>
            <span>Manage Music</span>
        </a>

        <a href="manage-videos.php" class="admin-nav-link <?= $currentPage === 'manage-videos.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-video"></i>
            <span>Manage Videos</span>
        </a>

        <a href="manage-users.php" class="admin-nav-link <?= $currentPage === 'manage-users.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-users"></i>
            <span>Manage Users</span>
        </a>


        <span class="admin-nav-label">CONTENT SETTINGS</span>

        <a href="manage-categories.php" class="admin-nav-link">
            <i class="fa-solid fa-layer-group"></i>
            <span>Manage Categories</span>
        </a>

        <a href="site-settings.php"
   class="admin-nav-link <?= basename($_SERVER['PHP_SELF']) === 'site-settings.php' ? 'active' : '' ?>">
    <i class="fa-solid fa-palette"></i>
    <span>Site Settings</span>
</a>

    </nav>


    <!-- Sidebar Footer -->
    <div class="admin-sidebar-footer">

        <div class="admin-profile">
            <div class="admin-avatar">
                <i class="fa-solid fa-user-shield"></i>
            </div>

            <div class="admin-profile-info">
                <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong>
                <span>Administrator</span>
            </div>
        </div>

        <a href="../index.php" class="admin-back-home">
            <i class="fa-solid fa-arrow-up-right-from-square"></i>
            <span>Visit Website</span>
        </a>

        <a href="../logout.php" class="admin-logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>

    </div>

</aside>
