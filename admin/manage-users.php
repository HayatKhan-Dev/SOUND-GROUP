<?php
/*
 * admin/manage-users.php
 * View, search, filter, edit, activate and disable user accounts.
 * User accounts are never deleted. Passwords and roles are never changed here.
 */

session_start();

/* ---------- Authentication and authorization ---------- */
if (!isset($_SESSION['user_db_id'])) {
    header("Location: ../login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../index.php");
    exit;
}

include __DIR__ . "/../config/db.php";

// Let this page handle database errors without displaying raw SQL errors.
mysqli_report(MYSQLI_REPORT_OFF);

/* ---------- Page settings ---------- */
$pageTitle = "Manage Users | SOUND";
$adminPageHeading = "Manage Users";
$adminPageStylesheet = "assets/css/manage-users.css";

$currentUserId = (int) $_SESSION['user_db_id'];

/* ---------- Helper functions ---------- */

function mu_h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function mu_input($source, $key, $default = '')
{
    $value = $source[$key] ?? $default;
    return is_scalar($value) ? (string) $value : (string) $default;
}

function mu_length($value)
{
    return function_exists('mb_strlen')
        ? mb_strlen($value, 'UTF-8')
        : strlen($value);
}

function mu_substring($value, $length)
{
    return function_exists('mb_substr')
        ? mb_substr($value, 0, $length, 'UTF-8')
        : substr($value, 0, $length);
}

// Bind a variable number of parameters safely for a prepared statement.
function mu_bind_dynamic($stmt, $types, &$params)
{
    if ($types === '') {
        return true;
    }

    $arguments = [$stmt, $types];

    foreach ($params as $key => $value) {
        $arguments[] = &$params[$key];
    }

    return call_user_func_array('mysqli_stmt_bind_param', $arguments);
}

// Preserve search and filter values after a successful POST.
function mu_query($search, $status, $role, $extra = [])
{
    $params = array_merge($extra, [
        'q' => $search,
        'status' => $status,
        'role' => $role
    ]);

    $params = array_filter($params, function ($value) {
        return $value !== '' && $value !== null;
    });

    return empty($params) ? '' : '?' . http_build_query($params);
}

// Store a message and redirect using POST-Redirect-GET.
function mu_redirect($type, $message, $search, $status, $role)
{
    $_SESSION['mu_flash'] = [
        'type' => $type,
        'message' => $message,
        'section' => 'top'
    ];

    header("Location: manage-users.php" . mu_query($search, $status, $role));
    exit;
}

function mu_show_flash($flash, $section)
{
    if ($flash && ($flash['section'] ?? '') === $section) {
        $isSuccess = ($flash['type'] ?? '') === 'success';

        echo '<div class="mu-alert ' . ($isSuccess ? 'mu-alert-success' : 'mu-alert-error') . '" role="' . ($isSuccess ? 'status' : 'alert') . '">';
        echo '<i class="fa-solid ' . ($isSuccess ? 'fa-circle-check' : 'fa-circle-exclamation') . '"></i>';
        echo '<span>' . mu_h($flash['message'] ?? '') . '</span></div>';
    }
}

/* ---------- CSRF token ---------- */
if (empty($_SESSION['mu_csrf_token'])) {
    $_SESSION['mu_csrf_token'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['mu_csrf_token'];

/* ---------- Flash message ---------- */
$flash = $_SESSION['mu_flash'] ?? null;
unset($_SESSION['mu_flash']);

/* ---------- Search and filter values ---------- */
$input = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : $_GET;

$search = trim(mu_substring(trim(mu_input($input, 'q')), 100));

$statusFilter = mu_input($input, 'status');
if (!in_array($statusFilter, ['active', 'disabled'], true)) {
    $statusFilter = '';
}

$roleFilter = mu_input($input, 'role');
if (!in_array($roleFilter, ['admin', 'user'], true)) {
    $roleFilter = '';
}

$editId = 0;
$editValues = null;

/* =====================================================================
   HANDLE FORM SUBMISSIONS
   ===================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = mu_input($_POST, 'action');
    $error = '';
    $errorSection = 'top';
    $id = filter_var(mu_input($_POST, 'id', '0'), FILTER_VALIDATE_INT);
    $submittedToken = mu_input($_POST, 'csrf_token');

    if (!hash_equals($csrf, $submittedToken)) {
        $error = "Security check failed. Please reload the page and try again.";
    } elseif (!in_array($action, ['edit', 'disable', 'activate'], true)) {
        $error = "Invalid request.";
    } elseif ($id === false || $id < 1) {
        $error = "Invalid user ID.";
    }

    /* ----- ACTIVATE OR DISABLE ACCOUNT ----- */
    if ($error === '' && in_array($action, ['disable', 'activate'], true)) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT name, role, status FROM users WHERE id = ? LIMIT 1"
        );

        if (!$stmt) {
            $error = "Unable to retrieve this account. Please try again.";
        } else {
            mysqli_stmt_bind_param($stmt, "i", $id);
            $executed = mysqli_stmt_execute($stmt);

            if (!$executed) {
                $error = "Unable to retrieve this account. Please try again.";
                mysqli_stmt_close($stmt);
            } else {
                mysqli_stmt_bind_result($stmt, $targetName, $targetRole, $targetStatus);
                $found = mysqli_stmt_fetch($stmt);
                mysqli_stmt_close($stmt);

                $newStatus = ($action === 'disable') ? 'disabled' : 'active';

                if (!$found) {
                    $error = "User not found.";
                } elseif ($id === $currentUserId) {
                    $error = "You cannot change the status of your own account.";
                } elseif ($targetRole !== 'user') {
                    $error = "Administrator accounts are protected. Their status cannot be changed here.";
                } elseif ($targetStatus === $newStatus) {
                    $error = "This account is already " . $newStatus . ".";
                } else {
                    // The WHERE conditions provide a second check against changing an admin
                    // or overwriting a status that changed after the SELECT query.
                    $updateStmt = mysqli_prepare(
                        $conn,
                        "UPDATE users SET status = ? WHERE id = ? AND role = 'user' AND status = ?"
                    );

                    if (!$updateStmt) {
                        $error = "Unable to update this account. Please try again.";
                    } else {
                        mysqli_stmt_bind_param($updateStmt, "sis", $newStatus, $id, $targetStatus);
                        $updated = mysqli_stmt_execute($updateStmt);
                        $affectedRows = mysqli_stmt_affected_rows($updateStmt);
                        mysqli_stmt_close($updateStmt);

                        if ($updated && $affectedRows === 1) {
                            $word = ($newStatus === 'active') ? 'activated' : 'disabled';
                            mu_redirect('success', "Account \"$targetName\" was $word.", $search, $statusFilter, $roleFilter);
                        }

                        $error = "The account could not be updated. It may have changed; refresh and try again.";
                    }
                }
            }
        }
    }

    /* ----- EDIT BASIC USER INFORMATION ----- */
    if ($error === '' && $action === 'edit') {
        $errorSection = 'edit';

        $name = trim(mu_input($_POST, 'name'));
        $address = trim(mu_input($_POST, 'address'));
        $phone = trim(mu_input($_POST, 'phone'));
        $email = trim(mu_input($_POST, 'email'));

        // Keep entered values in the form if validation fails.
        $editId = $id;
        $editValues = [
            'name' => $name,
            'address' => $address,
            'phone' => $phone,
            'email' => $email
        ];

        if ($name === '') {
            $error = "Name cannot be empty.";
        } elseif (mu_length($name) > 100) {
            $error = "Name must be 100 characters or fewer.";
        } elseif (mu_length($address) > 500) {
            $error = "Address must be 500 characters or fewer.";
        } elseif (mu_length($phone) > 30) {
            $error = "Phone must be 30 characters or fewer.";
        } elseif ($email === '') {
            $error = "Email cannot be empty.";
        } elseif (mu_length($email) > 255) {
            $error = "Email must be 255 characters or fewer.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        }

        // Check that the account still exists.
        if ($error === '') {
            $checkStmt = mysqli_prepare($conn, "SELECT id FROM users WHERE id = ? LIMIT 1");

            if (!$checkStmt) {
                $error = "Unable to verify this account. Please try again.";
            } else {
                mysqli_stmt_bind_param($checkStmt, "i", $id);
                $checkExecuted = mysqli_stmt_execute($checkStmt);

                if (!$checkExecuted) {
                    $error = "Unable to verify this account. Please try again.";
                } else {
                    mysqli_stmt_store_result($checkStmt);
                    $exists = mysqli_stmt_num_rows($checkStmt) > 0;
                    if (!$exists) {
                        $error = "User not found.";
                        $errorSection = 'top';
                        $editId = 0;
                        $editValues = null;
                    }
                }

                mysqli_stmt_close($checkStmt);
            }
        }

        // Check that another account does not already use this email.
        if ($error === '') {
            $duplicateStmt = mysqli_prepare(
                $conn,
                "SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1"
            );

            if (!$duplicateStmt) {
                $error = "Unable to verify the email address. Please try again.";
            } else {
                mysqli_stmt_bind_param($duplicateStmt, "si", $email, $id);
                $duplicateExecuted = mysqli_stmt_execute($duplicateStmt);

                if (!$duplicateExecuted) {
                    $error = "Unable to verify the email address. Please try again.";
                } else {
                    mysqli_stmt_store_result($duplicateStmt);
                    $duplicate = mysqli_stmt_num_rows($duplicateStmt) > 0;
                    if ($duplicate) {
                        $error = "Another account already uses this email address.";
                    }
                }

                mysqli_stmt_close($duplicateStmt);
            }
        }

        // Only update the four editable fields. User ID, role and password stay unchanged.
        if ($error === '') {
            $updateStmt = mysqli_prepare(
                $conn,
                "UPDATE users
                 SET name = ?, address = ?, phone = ?, email = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ?"
            );

            if (!$updateStmt) {
                $error = "Unable to prepare the account update. Please try again.";
            } else {
                mysqli_stmt_bind_param($updateStmt, "ssssi", $name, $address, $phone, $email, $id);
                $updated = mysqli_stmt_execute($updateStmt);
                $statementError = mysqli_stmt_errno($updateStmt);
                mysqli_stmt_close($updateStmt);

                if ($updated) {
                    mu_redirect('success', "User \"$name\" was updated successfully.", $search, $statusFilter, $roleFilter);
                }

                $error = ($statementError === 1062)
                    ? "Another account already uses this email address."
                    : "Unable to update this account. Please try again.";
            }
        }
    }

    if ($error !== '') {
        $flash = [
            'type' => 'error',
            'message' => $error,
            'section' => $errorSection
        ];
    }
}

/* =====================================================================
   EDIT MODE (GET): ?edit=5
   ===================================================================== */
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $requestedId = filter_var(mu_input($_GET, 'edit'), FILTER_VALIDATE_INT);

    if ($requestedId !== false && $requestedId > 0) {
        $editId = $requestedId;
    } else {
        $flash = [
            'type' => 'error',
            'message' => "Invalid user ID.",
            'section' => 'top'
        ];
    }
}

$editUser = null;

if ($editId > 0) {
    $editStmt = mysqli_prepare(
        $conn,
        "SELECT id, user_id, name, address, phone, email, role, status
         FROM users WHERE id = ? LIMIT 1"
    );

    if (!$editStmt) {
        $flash = [
            'type' => 'error',
            'message' => "Unable to load this account for editing.",
            'section' => 'top'
        ];
        $editId = 0;
        $editValues = null;
    } else {
        mysqli_stmt_bind_param($editStmt, "i", $editId);
        $editExecuted = mysqli_stmt_execute($editStmt);

        if ($editExecuted) {
            $editResult = mysqli_stmt_get_result($editStmt);
            if ($editResult) {
                $editUser = mysqli_fetch_assoc($editResult);
                mysqli_free_result($editResult);
            }
        }

        mysqli_stmt_close($editStmt);

        if (!$editUser) {
            $flash = [
                'type' => 'error',
                'message' => "User not found or could not be loaded.",
                'section' => 'top'
            ];
            $editId = 0;
            $editValues = null;
        } elseif ($editValues === null) {
            $editValues = [
                'name' => $editUser['name'],
                'address' => $editUser['address'] ?? '',
                'phone' => $editUser['phone'] ?? '',
                'email' => $editUser['email']
            ];
        }
    }
}

/* =====================================================================
   STATISTICS (full database counts, not affected by the filters)
   ===================================================================== */
$totalUsers = 0;
$activeUsers = 0;
$disabledUsers = 0;
$statsError = false;

$statsResult = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'active'), 0) AS active_count,
            COALESCE(SUM(status = 'disabled'), 0) AS disabled_count
     FROM users"
);

if ($statsResult) {
    $stats = mysqli_fetch_assoc($statsResult);
    mysqli_free_result($statsResult);

    if ($stats) {
        $totalUsers = (int) $stats['total'];
        $activeUsers = (int) $stats['active_count'];
        $disabledUsers = (int) $stats['disabled_count'];
    }
} else {
    $statsError = true;
    if (!$flash) {
        $flash = [
            'type' => 'error',
            'message' => "Unable to load user statistics.",
            'section' => 'top'
        ];
    }
}

/* =====================================================================
   USERS LIST (search and filters use a prepared statement)
   Password is deliberately not selected.
   ===================================================================== */
$sql = "SELECT id, user_id, name, address, phone, email, role, status, created_at FROM users";
$where = [];
$types = '';
$params = [];

if ($search !== '') {
    // Treat %, _ and backslash as ordinary search characters.
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where[] = "(name LIKE ? OR user_id LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $types .= 'ssss';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($statusFilter !== '') {
    $where[] = "status = ?";
    $types .= 's';
    $params[] = $statusFilter;
}

if ($roleFilter !== '') {
    $where[] = "role = ?";
    $types .= 's';
    $params[] = $roleFilter;
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY created_at DESC, id DESC";

$users = [];
$listError = '';
$listStmt = mysqli_prepare($conn, $sql);

if (!$listStmt) {
    $listError = "Unable to prepare the user list. Please try again.";
} else {
    $bound = mu_bind_dynamic($listStmt, $types, $params);

    if (!$bound || !mysqli_stmt_execute($listStmt)) {
        $listError = "Unable to load user accounts. Please try again.";
    } else {
        $listResult = mysqli_stmt_get_result($listStmt);

        if ($listResult) {
            $users = mysqli_fetch_all($listResult, MYSQLI_ASSOC);
            mysqli_free_result($listResult);
        } else {
            $listError = "Unable to read the user records. Please check the database connection.";
        }
    }

    mysqli_stmt_close($listStmt);
}

include __DIR__ . "/includes/admin-header.php";
?>


<!-- =========================================
     MANAGE USERS PAGE
========================================= -->

<section class="mu-page">

    <!-- Page Introduction -->
    <div class="mu-page-heading">

        <div class="mu-heading-copy">

            <span class="mu-eyebrow">
                USER MANAGEMENT
            </span>

            <h2>Manage registered accounts</h2>

            <p>
                View registered accounts, update their basic details,
                and activate or disable access. Accounts are never deleted
                so reviews and ratings keep their history.
            </p>

        </div>

        <div class="mu-heading-actions">

            <span class="mu-total-pill">
                <i class="fa-solid fa-users"></i>
                <?= $totalUsers ?> Users
            </span>

        </div>

    </div>


    <!-- Success / Error Message -->
    <?php mu_show_flash($flash, 'top'); ?>


    <!-- User Statistics (full database counts) -->
    <div class="mu-stats-grid">

        <div class="mu-stat-card">
            <div class="mu-stat-top">
                <div class="mu-stat-icon mu-icon-total">
                    <i class="fa-solid fa-users"></i>
                </div>
                <span class="mu-stat-category">ALL ACCOUNTS</span>
            </div>
            <div class="mu-stat-info">
                <p>Total Accounts</p>
                <h4><?= $totalUsers ?></h4>
                <span>Admin and user accounts</span>
            </div>
        </div>

        <div class="mu-stat-card">
            <div class="mu-stat-top">
                <div class="mu-stat-icon mu-icon-active">
                    <i class="fa-solid fa-user-check"></i>
                </div>
                <span class="mu-stat-category">ACTIVE</span>
            </div>
            <div class="mu-stat-info">
                <p>Active Accounts</p>
                <h4><?= $activeUsers ?></h4>
                <span>Accounts currently enabled</span>
            </div>
        </div>

        <div class="mu-stat-card">
            <div class="mu-stat-top">
                <div class="mu-stat-icon mu-icon-disabled">
                    <i class="fa-solid fa-user-slash"></i>
                </div>
                <span class="mu-stat-category">DISABLED</span>
            </div>
            <div class="mu-stat-info">
                <p>Disabled Accounts</p>
                <h4><?= $disabledUsers ?></h4>
                <span>Accounts currently disabled</span>
            </div>
        </div>

    </div>


    <!-- Edit User (only shown in edit mode) -->
    <?php if ($editUser): ?>

        <section class="mu-edit-card" id="edit-user">

            <div class="mu-edit-heading">

                <div class="mu-edit-icon">
                    <i class="fa-solid fa-pen-to-square"></i>
                </div>

                <div>
                    <h3>Edit User</h3>
                    <p>Update this account's basic information.</p>
                </div>

            </div>

            <div class="mu-edit-body">

                <?php mu_show_flash($flash, 'edit'); ?>

                <!-- Read-only details -->
                <div class="mu-readonly">

                    <span class="mu-readonly-id">
                        <i class="fa-solid fa-id-badge"></i>
                        User ID: <strong><?= mu_h($editUser['user_id']) ?></strong>
                    </span>

                    <span class="mu-badge mu-badge-<?= $editUser['role'] === 'admin' ? 'admin' : 'user' ?>">
                        <?= $editUser['role'] === 'admin' ? 'Admin' : 'User' ?>
                    </span>

                    <span class="mu-badge mu-badge-<?= $editUser['status'] === 'active' ? 'active' : 'disabled' ?>">
                        <?= $editUser['status'] === 'active' ? 'Active' : 'Disabled' ?>
                    </span>

                </div>

                <form method="post" action="manage-users.php#edit-user" autocomplete="off">

                    <input type="hidden" name="csrf_token" value="<?= mu_h($csrf) ?>">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?= (int)$editUser['id'] ?>">
                    <input type="hidden" name="q" value="<?= mu_h($search) ?>">
                    <input type="hidden" name="status" value="<?= mu_h($statusFilter) ?>">
                    <input type="hidden" name="role" value="<?= mu_h($roleFilter) ?>">

                    <div class="mu-form-grid">

                        <div class="mu-field">
                            <label for="edit_name">Name <span class="mu-required">*</span></label>
                            <input type="text" id="edit_name" name="name" maxlength="100" required
                                   value="<?= mu_h($editValues['name']) ?>">
                        </div>

                        <div class="mu-field">
                            <label for="edit_email">Email <span class="mu-required">*</span></label>
                            <input type="email" id="edit_email" name="email" maxlength="255" required
                                   value="<?= mu_h($editValues['email']) ?>">
                        </div>

                        <div class="mu-field">
                            <label for="edit_phone">Phone</label>
                            <input type="text" id="edit_phone" name="phone" maxlength="30"
                                   value="<?= mu_h($editValues['phone']) ?>">
                        </div>

                        <div class="mu-field mu-field-full">
                            <label for="edit_address">Address</label>
                            <textarea id="edit_address" name="address" rows="3" maxlength="500"><?= mu_h($editValues['address']) ?></textarea>
                            <span class="mu-field-hint">User ID, role and password cannot be changed here.</span>
                        </div>

                    </div>

                    <div class="mu-form-actions">

                        <a href="manage-users.php<?= mu_h(mu_query($search, $statusFilter, $roleFilter)) ?>" class="mu-cancel-btn">
                            Cancel
                        </a>

                        <button type="submit" class="mu-submit-btn">
                            <i class="fa-solid fa-floppy-disk"></i>
                            Save Changes
                        </button>

                    </div>

                </form>

            </div>

        </section>

    <?php endif; ?>


    <!-- Users Section -->
    <section class="mu-table-section">

        <div class="mu-table-heading">

            <div>

                <span class="mu-eyebrow">
                    ACCOUNT LIST
                </span>

                <h3>All Accounts</h3>

                <p>
                    Search, filter and manage the accounts registered on SOUND.
                </p>

            </div>

            <span class="mu-record-count">
                Showing <?= count($users) ?> of <?= $totalUsers ?> accounts
            </span>

        </div>


        <!-- Search and Filters -->
        <form method="get" action="manage-users.php" class="mu-filters">

            <div class="mu-field mu-field-search">
                <label for="q">Search</label>
                <div class="mu-search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="q" name="q" maxlength="100"
                           value="<?= mu_h($search) ?>"
                           placeholder="Name, User ID, email or phone">
                </div>
            </div>

            <div class="mu-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All statuses</option>
                    <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="disabled" <?= $statusFilter === 'disabled' ? 'selected' : '' ?>>Disabled</option>
                </select>
            </div>

            <div class="mu-field">
                <label for="role">Role</label>
                <select id="role" name="role">
                    <option value="">All roles</option>
                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="user" <?= $roleFilter === 'user' ? 'selected' : '' ?>>User</option>
                </select>
            </div>

            <div class="mu-filter-actions">

                <button type="submit" class="mu-primary-btn">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Search
                </button>

                <a href="manage-users.php" class="mu-cancel-btn">
                    <i class="fa-solid fa-rotate-left"></i>
                    Reset
                </a>

            </div>

        </form>


        <?php if ($listError !== ''): ?>

            <div class="mu-alert mu-alert-error" role="alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= mu_h($listError) ?></span>
            </div>

        <?php elseif ($totalUsers === 0): ?>

            <!-- Empty State: no users registered -->
            <div class="mu-empty-state">

                <div class="mu-empty-icon">
                    <i class="fa-solid fa-users-slash"></i>
                </div>

                <h4>No users registered yet</h4>

                <p>
                    When people register on SOUND, their accounts
                    will appear here.
                </p>

            </div>

        <?php elseif (empty($users)): ?>

            <!-- Empty State: no search results -->
            <div class="mu-empty-state">

                <div class="mu-empty-icon">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>

                <h4>No users match your search</h4>

                <p>
                    Try a different keyword or clear the filters
                    to see every account.
                </p>

                <a href="manage-users.php" class="mu-primary-btn">
                    <i class="fa-solid fa-rotate-left"></i>
                    Reset Filters
                </a>

            </div>

        <?php else: ?>

            <!-- Users Table -->
            <div class="mu-table-wrapper">

                <table class="mu-table">

                    <thead>

                        <tr>
                            <th>#</th>
                            <th>User ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Registered</th>
                            <th class="mu-col-actions">Actions</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($users as $index => $row): ?>

                            <?php

                            $rowId    = (int)$row['id'];
                            $isAdmin  = ($row['role'] === 'admin');
                            $isSelf   = ($rowId === $currentUserId);
                            $isActive = ($row['status'] === 'active');

                            ?>

                            <tr class="<?= $editId === $rowId ? 'mu-row-editing' : '' ?>">

                                <td data-label="#" class="mu-row-number">
                                    <?= $index + 1 ?>
                                </td>

                                <!-- User ID -->
                                <td data-label="User ID" class="mu-nowrap">
                                    <code><?= mu_h($row['user_id']) ?></code>
                                </td>

                                <!-- Name -->
                                <td data-label="Name" class="mu-nowrap">
                                    <strong><?= mu_h($row['name']) ?></strong>
                                    <?php if ($isSelf): ?>
                                        <span class="mu-you">You</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Email -->
                                <td data-label="Email" class="mu-nowrap">
                                    <?= mu_h($row['email']) ?>
                                </td>

                                <!-- Phone -->
                                <td data-label="Phone" class="mu-nowrap">
                                    <?= ($row['phone'] !== null && $row['phone'] !== '') ? mu_h($row['phone']) : '—' ?>
                                </td>

                                <!-- Role -->
                                <td data-label="Role">
                                    <span class="mu-badge mu-badge-<?= $isAdmin ? 'admin' : 'user' ?>">
                                        <i class="fa-solid <?= $isAdmin ? 'fa-user-shield' : 'fa-user' ?>"></i>
                                        <?= $isAdmin ? 'Admin' : 'User' ?>
                                    </span>
                                </td>

                                <!-- Status -->
                                <td data-label="Status">
                                    <span class="mu-badge mu-badge-<?= $isActive ? 'active' : 'disabled' ?>">
                                        <i class="fa-solid <?= $isActive ? 'fa-circle-check' : 'fa-ban' ?>"></i>
                                        <?= $isActive ? 'Active' : 'Disabled' ?>
                                    </span>
                                </td>

                                <!-- Registration Date -->
                                <td data-label="Registered" class="mu-date">
                                    <?= $row['created_at'] ? mu_h(date('M j, Y', strtotime($row['created_at']))) : '—' ?>
                                </td>

                                <!-- Actions -->
                                <td data-label="Actions" class="mu-col-actions">

                                    <div class="mu-row-actions">

                                        <a href="manage-users.php<?= mu_h(mu_query($search, $statusFilter, $roleFilter, ['edit' => $rowId])) ?>#edit-user"
                                           class="mu-edit-btn">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                            Edit
                                        </a>

                                        <?php if ($isAdmin): ?>

                                            <span class="mu-protected" title="Administrator accounts cannot be disabled here">
                                                <i class="fa-solid fa-lock"></i>
                                                Protected
                                            </span>

                                        <?php else: ?>

                                            <form method="post" action="manage-users.php" class="mu-inline-form"
                                                  <?php if ($isActive): ?>
                                                  onsubmit='return confirm(<?= json_encode("Disable the account of \"" . $row["name"] . "\"? They will no longer be able to use their account.", JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>);'
                                                  <?php endif; ?>>

                                                <input type="hidden" name="csrf_token" value="<?= mu_h($csrf) ?>">
                                                <input type="hidden" name="action" value="<?= $isActive ? 'disable' : 'activate' ?>">
                                                <input type="hidden" name="id" value="<?= $rowId ?>">
                                                <input type="hidden" name="q" value="<?= mu_h($search) ?>">
                                                <input type="hidden" name="status" value="<?= mu_h($statusFilter) ?>">
                                                <input type="hidden" name="role" value="<?= mu_h($roleFilter) ?>">

                                                <?php if ($isActive): ?>

                                                    <button type="submit" class="mu-disable-btn">
                                                        <i class="fa-solid fa-ban"></i>
                                                        Disable
                                                    </button>

                                                <?php else: ?>

                                                    <button type="submit" class="mu-activate-btn">
                                                        <i class="fa-solid fa-check"></i>
                                                        Activate
                                                    </button>

                                                <?php endif; ?>

                                            </form>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</section>


<?php include __DIR__ . "/includes/admin-footer.php"; ?>
