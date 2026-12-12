<?php
session_start();
$pageTitle = "Login | SOUND";
$pageStylesheet = "assets/css/pages/auth.css";
$pageScripts = ["assets/js/pages/auth.js"];

include "config/db.php";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginIdentifier = trim($_POST['login_identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($loginIdentifier === '' || $password === '') {
        $error = 'All fields are required!';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, user_id, name, email, password, role, status FROM users WHERE email = ? LIMIT 1");
        if (!$stmt) {
            $error = "Something went wrong. Please try again.";
        } else {
            mysqli_stmt_bind_param($stmt, "s", $loginIdentifier);
            if (!mysqli_stmt_execute($stmt)) {
                $error = "Something went wrong. Please try again.";
            } else {
                $result = mysqli_stmt_get_result($stmt);
                if ($result === false) {
                    $error = "Something went wrong. Please try again.";
                } else {
                    $row = mysqli_fetch_assoc($result);
                    if (!$row) {
                        $error = "Invalid email or password.";
                    } else if ($row['status'] !== 'active') {
                        $error = "This account is currently disabled.";
                    } else if (!password_verify($password, $row['password'])) {
                        $error = "Invalid email or password.";
                    } else {
                        session_regenerate_id(true);
                        $_SESSION['user_db_id'] = (int) $row['id'];
                        $_SESSION['sound_user_id'] = $row['user_id'];
                        $_SESSION['name'] = $row['name'];
                        $_SESSION['email'] = $row['email'];
                        $_SESSION['role'] = $row['role'];
                        if ($row['role'] === 'admin') {
                            header("Location: admin/dashboard.php");
                            exit;
                        } else if ($row['role'] === 'user') {
                            header("Location: index.php");
                            exit;
                        } else {
                            $_SESSION = [];
                            session_destroy();
                            $error = "Unable to authenticate this account.";
                        }
                    }
                    mysqli_free_result($result);
                }
            }
            mysqli_stmt_close($stmt);
        }
    }

}

include "includes/header.php";
?>

<main class="auth-page">

    <section class="auth-shell">

        <!-- Login Introduction -->
        <div class="auth-intro">

            <span class="auth-eyebrow">
                <span class="eyebrow-dot"></span>
                WELCOME BACK TO SOUND
            </span>

            <h1>
                Your sound.
                Your space.
                <span>Welcome back.</span>
            </h1>

            <p class="auth-intro-text">
                Your favorite music, visual stories, and
                discoveries are waiting for you.
                Sign in and continue exploring SOUND.
            </p>


            <div class="auth-benefits">

                <div class="auth-benefit">

                    <span class="benefit-icon">
                        <i class="fa-solid fa-music"></i>
                    </span>

                    <div>
                        <h3>Your Music Collection</h3>
                        <p>Discover music from your favorite artists.</p>
                    </div>

                </div>


                <div class="auth-benefit">

                    <span class="benefit-icon">
                        <i class="fa-solid fa-film"></i>
                    </span>

                    <div>
                        <h3>Visual Entertainment</h3>
                        <p>Explore videos and visual stories.</p>
                    </div>

                </div>


                <div class="auth-benefit">

                    <span class="benefit-icon">
                        <i class="fa-solid fa-star"></i>
                    </span>

                    <div>
                        <h3>Your Reviews and Ratings</h3>
                        <p>Share your opinions and rate your discoveries.</p>
                    </div>

                </div>

            </div>


            <div class="auth-quote">
                <span class="quote-line"></span>
                <p>Every return is another opportunity to discover.</p>
            </div>

        </div>


        <!-- Login Card -->
        <div class="auth-card login-card">

            <div class="auth-card-header">

                <span class="auth-card-label">MEMBER ACCESS</span>

                <h2>Sign in to SOUND</h2>

                <p>
                    Enter your account credentials to continue.
                </p>

                <p class="auth-id-note">
                    <i class="fa-solid fa-fingerprint"></i>
                    Use your registered email.
                </p>

            </div>


            <!-- Error Message -->
            <?php if ($error !== ''): ?>

                <div class="auth-message auth-error" role="alert">
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php endif; ?>


            <!-- Login Form -->
            <form action="" method="POST" class="auth-form">

                <div class="auth-form-grid login-form-grid">

                    <!-- Email or User ID -->
                    <div class="form-group">

                        <label for="login_identifier">
                            Email Address
                        </label>

                        <input type="text" id="login_identifier" name="login_identifier"
                            placeholder="Enter your registered email " autocomplete="username" required>

                    </div>


                    <!-- Password -->
                    <div class="form-group">

                        <label for="password">Password</label>

                        <div class="password-field">

                            <input type="password" id="password" name="password" placeholder="Enter your password"
                                autocomplete="current-password" required>

                            <button type="button" class="password-toggle" data-password-toggle
                                aria-label="Show password" aria-pressed="false">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            </button>

                        </div>

                    </div>

                </div>


                <button type="submit" class="auth-submit-btn">

                    <span>Sign In</span>

                    <i class="fa-solid fa-arrow-right"></i>

                </button>


                <p class="auth-switch">
                    Don't have an account?
                    <a href="register.php">Create Account</a>
                </p>

            </form>

        </div>

    </section>

</main>

<?php include "includes/footer.php"; ?>