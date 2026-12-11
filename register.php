<?php
$pageTitle = "Create Account | SOUND";
$pageStylesheet = "assets/css/pages/auth.css";
$pageScripts = [
    "assets/js/pages/auth.js"
];

include "config/db.php";

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $address === '' || $phone === '' || $email === '' || $password === '') {
        $error = 'All fields are required!';
    } else if (strlen($name) > 100) {
        $error = 'Name cannot be longer than 100 characters!';
    } else if (strlen($address) > 500) {
        $error = 'Address cannot be longer than 500 characters!';
    } else if (strlen($phone) > 30) {
        $error = 'Phone number cannot be longer than 30 characters!';
    } else if (strlen($email) > 255) {
        $error = 'Email Address cannot be longer than 255 characters!';
    } else if (strlen($password) < 8) {
        $error = 'Password must contain at least 8 character.';
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid Email!';
    } else {
        $checkEmail = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1');
        if (!$checkEmail) {
            $error = "Something went wrong. Please try again.";
        } else {
            mysqli_stmt_bind_param($checkEmail, "s", $email);
            mysqli_stmt_execute($checkEmail);
            mysqli_stmt_store_result($checkEmail);
            if (mysqli_stmt_num_rows($checkEmail) > 0) {
                $error = 'This email is already registered.';
            } else {
                $checkUserId = mysqli_prepare($conn, "SELECT id FROM users WHERE user_id = ? LIMIT 1");
                if (!$checkUserId) {
                    $error = "Something went wrong. Please try again.";
                } else {
                    do {
                        $userId = "SND-" . strtoupper(bin2hex(random_bytes(4)));

                        mysqli_stmt_bind_param($checkUserId, "s", $userId);
                        mysqli_stmt_execute($checkUserId);
                        mysqli_stmt_store_result($checkUserId);
                        $userIdExists = mysqli_stmt_num_rows($checkUserId) > 0;
                        mysqli_stmt_free_result($checkUserId);
                    } while ($userIdExists);
                    mysqli_stmt_close($checkUserId);
                }
            }
            mysqli_stmt_close($checkEmail);

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $insertUser = mysqli_prepare($conn, "INSERT INTO users (user_id, name, address, phone, email, password) VALUES (?, ?, ?, ?, ?, ?)");

            if (!$insertUser) {
                $error = "Something went wrong. Please try again.";
            } else {
                mysqli_stmt_bind_param($insertUser, 'ssssss', $userId, $name, $address, $phone, $email, $hashedPassword);
                if (mysqli_stmt_execute($insertUser)) {
                    $success = "Your SOUND account has been created successfully!";
                } else {
                    $error = "Registration failed. Please try again.";
                }
                mysqli_stmt_close($insertUser);
            }
        }
    }
}

include "includes/header.php";
?>

<main class="auth-page">

    <section class="auth-shell">

        <!-- Registration Introduction -->
        <div class="auth-intro">

            <span class="auth-eyebrow">
                <span class="eyebrow-dot"></span>
                JOIN THE SOUND COMMUNITY
            </span>

            <h1>
                Your next favorite
                <span>discovery</span>
                starts here.
            </h1>

            <p class="auth-intro-text">
                Create your SOUND account and explore music,
                visual stories, artists, and fresh discoveries
                all in one place.
            </p>

            <div class="auth-benefits">

                <div class="auth-benefit">

                    <span class="benefit-icon">
                        <i class="fa-solid fa-music"></i>
                    </span>

                    <div>
                        <h3>Discover Music</h3>
                        <p>Explore music from different artists and genres.</p>
                    </div>

                </div>


                <div class="auth-benefit">

                    <span class="benefit-icon">
                        <i class="fa-solid fa-film"></i>
                    </span>

                    <div>
                        <h3>Explore Videos</h3>
                        <p>Find visual stories worth watching.</p>
                    </div>

                </div>


                <div class="auth-benefit">

                    <span class="benefit-icon">
                        <i class="fa-solid fa-star"></i>
                    </span>

                    <div>
                        <h3>Share Your Experience</h3>
                        <p>Rate content and share your reviews.</p>
                    </div>

                </div>

            </div>


            <div class="auth-quote">
                <span class="quote-line"></span>
                <p>Music brings us together. Discovery keeps us moving.</p>
            </div>

        </div>


        <!-- Registration Card -->
        <div class="auth-card">

            <?php if ($error !== ''): ?>

                <div class="auth-message auth-error">
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php endif; ?>


            <?php if ($success !== ''): ?>

                <div class="auth-message auth-success">
                    <?= htmlspecialchars($success) ?>
                </div>

            <?php endif; ?>

            <div class="auth-card-header">

                <span class="auth-card-label">GET STARTED</span>

                <h2>Create your account</h2>

                <p>
                    Enter your details below to become part
                    of the SOUND community.
                </p>

                <p class="auth-id-note">
                    <i class="fa-solid fa-fingerprint"></i>
                    Your unique SOUND ID will be generated automatically.
                </p>

            </div>


            <!-- Registration Form -->
            <form action="" method="POST" class="auth-form">

                <div class="auth-form-grid">

                    <!-- Database column: name -->
                    <div class="form-group">

                        <label for="name">Name</label>

                        <input type="text" id="name" name="name" placeholder="Enter your full name" maxlength="100"
                            autocomplete="name" required>

                    </div>


                    <!-- Database column: email -->
                    <div class="form-group">

                        <label for="email">Email Address</label>

                        <input type="email" id="email" name="email" placeholder="Enter your email" maxlength="255"
                            autocomplete="email" required>

                    </div>


                    <!-- Database column: phone -->
                    <div class="form-group">

                        <label for="phone">Phone Number</label>

                        <input type="tel" id="phone" name="phone" placeholder="Enter your phone number" maxlength="30"
                            autocomplete="tel" required>

                    </div>


                    <!-- Database column: address -->
                    <div class="form-group">

                        <label for="address">Address</label>

                        <input type="text" id="address" name="address" placeholder="Enter your complete address"
                            maxlength="500" autocomplete="street-address" required>

                    </div>



                    <!-- Database column: password -->
                    <div class="form-group form-group-full">

                        <label for="password">Password</label>

                        <div class="password-field">

                            <input type="password" id="password" name="password" placeholder="Create a password"
                                minlength="8" autocomplete="new-password" required>

                            <button type="button" class="password-toggle" data-password-toggle
                                aria-label="Show password" aria-pressed="false">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            </button>

                        </div>

                        <span class="input-hint">
                            Use at least 8 characters.
                        </span>

                    </div>


                </div>


                <button type="submit" class="auth-submit-btn">

                    <span>Create Account</span>

                    <i class="fa-solid fa-arrow-right"></i>

                </button>


                <p class="auth-switch">
                    Already have an account?
                    <a href="login.php">Log in</a>
                </p>

            </form>

        </div>

    </section>

</main>

<?php include "includes/footer.php"; ?>