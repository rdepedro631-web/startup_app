<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../config/auth.php';
requireLogin('../login.php');

$currentAdmin = getLoggedInAdmin();

if (!isset($_GET['id'])) {
    header('Location: ../index.php');
    exit;
}

$id   = $_GET['id'];
$stmt = $pdo->prepare('SELECT * FROM items WHERE id = ?');
$stmt->execute([$id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price       = $_POST['price'];

    $stmt = $pdo->prepare('UPDATE items SET name = ?, description = ?, price = ? WHERE id = ?');
    $stmt->execute([$name, $description, $price, $id]);

    header('Location: ../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Device — PhoneVault</title>

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Styles -->
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100">

<!-- ══════════════════════════════════════════
     RESPONSIVE NAVIGATION BAR (Bootstrap)
══════════════════════════════════════════ -->
<nav class="navbar navbar-expand-lg navbar-dark pv-navbar fixed-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand d-flex align-items-center gap-2" href="../index.php">
            <span class="pv-brand-icon"><i class="bi bi-phone-fill"></i></span>
            <span class="pv-brand-text">PhoneVault</span>
        </a>

        <button class="navbar-toggler border-0" type="button"
                data-bs-toggle="collapse" data-bs-target="#editNav"
                aria-controls="editNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="editNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-3">
                <li class="nav-item">
                    <a class="nav-link" href="../index.php">
                        <i class="bi bi-grid-fill me-1"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="../actions/export_pdf.php" target="_blank">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
                    </a>
                </li>
            </ul>
            <div class="d-flex align-items-center gap-3">
                <span class="badge pv-badge-online d-none d-sm-inline-flex">
                    <span class="pv-status-dot"></span> DB Connected
                </span>

                <!-- System Admin Profile Dropdown -->
                <div class="dropdown">
                    <button class="btn pv-admin-pill dropdown-toggle d-flex align-items-center gap-2 p-1 pe-2 pe-md-3 border-0" 
                            type="button" id="editAdminDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="pv-admin-avatar">
                            <i class="bi bi-person-fill-gear"></i>
                        </div>
                        <div class="d-none d-md-flex flex-column text-start">
                            <span class="pv-admin-name"><?= htmlspecialchars($currentAdmin['full_name'] ?? 'System Admin') ?></span>
                            <span class="pv-admin-role"><?= htmlspecialchars($currentAdmin['role'] ?? 'Superuser') ?></span>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end pv-dropdown-menu shadow-lg border-0" aria-labelledby="editAdminDropdown">
                        <li class="dropdown-header">
                            <div class="fw-bold text-light"><?= htmlspecialchars($currentAdmin['full_name'] ?? 'System Administrator') ?></div>
                            <small class="text-secondary"><?= htmlspecialchars($currentAdmin['email'] ?? 'admin@phonevault.local') ?></small>
                        </li>
                        <li><hr class="dropdown-divider border-secondary opacity-25"></li>
                        <li>
                            <div class="dropdown-item-text text-secondary d-flex align-items-center justify-content-between" style="font-size:0.75rem;">
                                <span>Role</span> <span class="badge bg-primary bg-opacity-25 text-primary border border-primary border-opacity-25"><?= htmlspecialchars($currentAdmin['role'] ?? 'Superadmin') ?></span>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider border-secondary opacity-25"></li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 text-danger" href="../actions/logout.php">
                                <i class="bi bi-box-arrow-right"></i> Sign Out
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>

<!-- Bootstrap Container (centered edit card) -->
<div class="container" style="margin-top: 80px;">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-8 col-lg-6 col-xl-5">

            <div class="card pv-panel border-0 shadow-lg">

                <!-- Card Header -->
                <div class="card-header pv-panel-header">
                    <a href="../index.php"
                       class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 mb-3">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary bg-opacity-15 text-primary border border-primary border-opacity-25 px-3 py-2">
                            <i class="bi bi-hash"></i> Record #<?= $item['id'] ?>
                        </span>
                    </div>
                    <h1 class="pv-page-title mt-2 mb-0" style="font-size:1.4rem;">Edit Device</h1>
                    <p class="pv-card-sub mb-0">Update the details for this inventory entry.</p>
                </div>

                <!-- Card Body — Bootstrap Form -->
                <div class="card-body">
                    <form method="POST" id="editForm" novalidate>

                        <!-- Device Name -->
                        <div class="mb-3">
                            <label for="edit-name" class="form-label pv-form-label">
                                <i class="bi bi-phone me-1"></i> Device Name
                            </label>
                            <input id="edit-name" type="text" name="name" required
                                   class="form-control pv-input"
                                   value="<?= htmlspecialchars($item['name']) ?>">
                            <div class="invalid-feedback">Please enter a device name.</div>
                        </div>

                        <!-- Description -->
                        <div class="mb-3">
                            <label for="edit-desc" class="form-label pv-form-label">
                                <i class="bi bi-card-text me-1"></i> Description
                            </label>
                            <textarea id="edit-desc" name="description" rows="4"
                                      class="form-control pv-input"><?= htmlspecialchars($item['description']) ?></textarea>
                            <div class="form-text text-secondary">Optional — specs, features, or notes.</div>
                        </div>

                        <!-- Price -->
                        <div class="mb-4">
                            <label for="edit-price" class="form-label pv-form-label">
                                <i class="bi bi-tag me-1"></i> Price (₱)
                            </label>
                            <div class="input-group">
                                <span class="input-group-text pv-input-addon">₱</span>
                                <input id="edit-price" type="number" step="0.01" min="0"
                                       name="price" required
                                       class="form-control pv-input"
                                       value="<?= htmlspecialchars($item['price']) ?>">
                                <div class="invalid-feedback">Please enter a valid price.</div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-grid gap-2 d-sm-flex justify-content-sm-end">
                            <a href="../index.php" class="btn btn-outline-secondary">
                                <i class="bi bi-x-lg me-1"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary pv-btn-submit flex-sm-grow-1">
                                <i class="bi bi-floppy-fill me-1"></i> Save Changes
                            </button>
                        </div>

                    </form>
                </div>

            </div><!-- /card -->

        </div>
    </div>
</div>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    (() => {
        const form = document.getElementById('editForm');
        form.addEventListener('submit', e => {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    })();
</script>

</body>
</html>
