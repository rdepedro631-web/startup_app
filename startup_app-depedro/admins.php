<?php
// ============================================================
//  admins.php — System Administrator & Privilege Management
// ============================================================

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/auth.php';
requireLogin('login.php');

$currentAdmin = getLoggedInAdmin();

$msgSuccess = '';
$msgError   = '';

// ── Handle Add New Admin ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_create_admin'])) {
    $newUsername = trim($_POST['username'] ?? '');
    $newPassword = $_POST['password'] ?? '';
    $newFullName = trim($_POST['full_name'] ?? '');
    $newEmail    = trim($_POST['email'] ?? '');
    $newRole     = trim($_POST['role'] ?? 'Manager');

    $result = createAdmin($pdo, $newUsername, $newPassword, $newFullName, $newEmail, $newRole);
    if ($result['success']) {
        $msgSuccess = $result['message'];
    } else {
        $msgError = $result['message'];
    }
}

// ── Handle Update Profile ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_update_profile'])) {
    $updName  = trim($_POST['full_name'] ?? '');
    $updEmail = trim($_POST['email'] ?? '');

    if (!empty($updName) && !empty($updEmail)) {
        if (updateAdminProfile($pdo, (int)$currentAdmin['id'], $updName, $updEmail)) {
            $msgSuccess = 'Profile information updated successfully.';
            $currentAdmin = getLoggedInAdmin();
        } else {
            $msgError = 'Failed to update profile details.';
        }
    } else {
        $msgError = 'Please provide both your full name and email address.';
    }
}

// ── Handle Password Change ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_change_password'])) {
    $newPass = $_POST['new_password'] ?? '';
    $cfmPass = $_POST['confirm_password'] ?? '';

    if (empty($newPass) || strlen($newPass) < 4) {
        $msgError = 'Password must be at least 4 characters long.';
    } elseif ($newPass !== $cfmPass) {
        $msgError = 'Password confirmation does not match.';
    } else {
        if (updateAdminPassword($pdo, (int)$currentAdmin['id'], $newPass)) {
            $msgSuccess = 'Password updated successfully! Keep your credentials secure.';
        } else {
            $msgError = 'Failed to update password.';
        }
    }
}

// Fetch all registered admins
$admins = getAllAdmins($pdo);

$activePage = 'admins';
$rootPath   = './';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Directory & Credentials — PhoneVault</title>

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Styles -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- Unified Navigation Bar Component -->
<?php include __DIR__ . '/components/navbar.php'; ?>

<div class="container-fluid px-3 px-lg-4 py-4">

    <!-- Flash Alerts -->
    <?php if (!empty($msgSuccess)): ?>
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div><?= htmlspecialchars($msgSuccess) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($msgError)): ?>
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <div><?= htmlspecialchars($msgError) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Page Header -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
        <div>
            <h1 class="pv-page-title mb-1">System Administrators & Privileges</h1>
            <p class="pv-page-sub mb-0">Manage authorized personnel, role privileges, and account security.</p>
        </div>
        <div>
            <button type="button" class="btn btn-primary pv-btn-submit d-inline-flex align-items-center gap-2"
                    data-bs-toggle="modal" data-bs-target="#newAdminModal">
                <i class="bi bi-person-plus-fill"></i>
                <span>Register New Admin</span>
            </button>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="row g-4">
        
        <!-- Left Column: Admins Directory Table -->
        <div class="col-12 col-lg-8">
            <div class="card pv-panel border-0 shadow-sm">
                
                <div class="card-header pv-panel-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-people-fill text-primary fs-5"></i>
                        <div>
                            <div class="fw-bold text-light">Authorized Personnel Directory</div>
                            <div class="pv-card-sub"><?= count($admins) ?> registered administrator<?= count($admins) !== 1 ? 's' : '' ?></div>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table pv-table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th class="ps-4">User</th>
                                    <th>Username</th>
                                    <th>Email Address</th>
                                    <th>Role & Access</th>
                                    <th class="pe-4 text-end">Registered</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($admins as $adm): 
                                    $isMe = ($adm['id'] == ($currentAdmin['id'] ?? 0));
                                ?>
                                <tr class="table-row-item">
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="pv-admin-avatar" style="width:34px;height:34px;font-size:0.85rem;">
                                                <?= strtoupper(substr($adm['full_name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-light">
                                                    <?= htmlspecialchars($adm['full_name']) ?>
                                                    <?php if ($isMe): ?>
                                                        <span class="badge bg-primary bg-opacity-20 text-primary ms-1" style="font-size:0.65rem;">You</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="font-mono text-light fw-semibold">@<?= htmlspecialchars($adm['username']) ?></span>
                                    </td>
                                    <td class="text-secondary">
                                        <?= htmlspecialchars($adm['email']) ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary bg-opacity-15 text-primary border border-primary border-opacity-25 px-2 py-1">
                                            <i class="bi bi-shield-check me-1"></i> <?= htmlspecialchars($adm['role']) ?>
                                        </span>
                                    </td>
                                    <td class="pe-4 text-end font-mono text-secondary" style="font-size:0.75rem;">
                                        <?= date('M d, Y', strtotime($adm['created_at'])) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>

        <!-- Right Column: My Profile & Password Settings -->
        <div class="col-12 col-lg-4">
            <div class="d-flex flex-column gap-4">
                
                <!-- Profile Settings -->
                <div class="card pv-panel border-0 shadow-sm">
                    <div class="card-header pv-panel-header">
                        <div class="fw-bold text-light d-flex align-items-center gap-2">
                            <i class="bi bi-person-gear text-info"></i> My Administrator Profile
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <form method="POST" id="profileForm">
                            <input type="hidden" name="action_update_profile" value="1">
                            
                            <div class="mb-3">
                                <label class="form-label pv-form-label">Username</label>
                                <input type="text" class="form-control pv-input" value="@<?= htmlspecialchars($currentAdmin['username'] ?? 'admin') ?>" disabled readonly>
                                <div class="form-text text-secondary" style="font-size:0.7rem;">Username cannot be modified.</div>
                            </div>

                            <div class="mb-3">
                                <label for="prof_name" class="form-label pv-form-label">Full Name</label>
                                <input type="text" name="full_name" id="prof_name" required class="form-control pv-input"
                                       value="<?= htmlspecialchars($currentAdmin['full_name'] ?? 'System Administrator') ?>">
                            </div>

                            <div class="mb-3">
                                <label for="prof_email" class="form-label pv-form-label">Email Address</label>
                                <input type="email" name="email" id="prof_email" required class="form-control pv-input"
                                       value="<?= htmlspecialchars($currentAdmin['email'] ?? 'admin@phonevault.local') ?>">
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-outline-primary btn-sm py-2">
                                    <i class="bi bi-check2 me-1"></i> Save Profile Details
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Password Change Form -->
                <div class="card pv-panel border-0 shadow-sm">
                    <div class="card-header pv-panel-header">
                        <div class="fw-bold text-light d-flex align-items-center gap-2">
                            <i class="bi bi-key-fill text-warning"></i> Update Security Password
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <form method="POST" id="passwordForm">
                            <input type="hidden" name="action_change_password" value="1">
                            
                            <div class="mb-3">
                                <label for="new_pass" class="form-label pv-form-label">New Password</label>
                                <input type="password" name="new_password" id="new_pass" required minlength="4" class="form-control pv-input" placeholder="••••••••">
                            </div>

                            <div class="mb-3">
                                <label for="cfm_pass" class="form-label pv-form-label">Confirm Password</label>
                                <input type="password" name="confirm_password" id="cfm_pass" required minlength="4" class="form-control pv-input" placeholder="••••••••">
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-outline-warning btn-sm py-2">
                                    <i class="bi bi-shield-lock me-1"></i> Change Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>

    </div>

</div>

<!-- ══════════════════════════════════════════════════════════
     MODAL: REGISTER NEW ADMIN
══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="newAdminModal" tabindex="-1" aria-labelledby="newAdminModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content pv-modal-content border-0 shadow-lg">
            <div class="modal-header pv-panel-header">
                <div class="d-flex align-items-center gap-2">
                    <div class="pv-brand-icon" style="width:30px;height:30px;font-size:0.85rem;">
                        <i class="bi bi-person-plus-fill"></i>
                    </div>
                    <h5 class="modal-title fw-bold text-light mb-0" id="newAdminModalLabel">Create Administrator</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <form method="POST" action="admins.php">
                <input type="hidden" name="action_create_admin" value="1">
                
                <div class="modal-body p-4">
                    
                    <div class="mb-3">
                        <label for="reg_username" class="form-label pv-form-label">Username *</label>
                        <input type="text" name="username" id="reg_username" required class="form-control pv-input" placeholder="e.g. manager1">
                    </div>

                    <div class="mb-3">
                        <label for="reg_fullname" class="form-label pv-form-label">Full Name *</label>
                        <input type="text" name="full_name" id="reg_fullname" required class="form-control pv-input" placeholder="e.g. Sarah Jenkins">
                    </div>

                    <div class="mb-3">
                        <label for="reg_email" class="form-label pv-form-label">Email Address *</label>
                        <input type="email" name="email" id="reg_email" required class="form-control pv-input" placeholder="s.jenkins@phonevault.local">
                    </div>

                    <div class="mb-3">
                        <label for="reg_role" class="form-label pv-form-label">Access Role *</label>
                        <select name="role" id="reg_role" class="form-select pv-input">
                            <option value="Superadmin">Superadmin (Full Access)</option>
                            <option value="Inventory Manager" selected>Inventory Manager</option>
                            <option value="Staff Auditor">Staff Auditor</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="reg_pass" class="form-label pv-form-label">Temporary Password *</label>
                        <input type="password" name="password" id="reg_pass" required minlength="4" class="form-control pv-input" placeholder="••••••••">
                    </div>

                </div>

                <div class="modal-footer pv-panel-footer d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary pv-btn-submit">
                        <i class="bi bi-person-check-fill me-1"></i> Register Admin
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
