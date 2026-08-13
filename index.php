<?php
// 1. Force Error Visibility
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. Authentication & Database Connection
require_once __DIR__ . '/config/auth.php';
requireLogin('login.php');

$currentAdmin = getLoggedInAdmin();

// 3. Handle CREATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    $name        = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price       = $_POST['price'];

    $stmt = $pdo->prepare('INSERT INTO items (name, description, price) VALUES (?, ?, ?)');
    $stmt->execute([$name, $description, $price]);

    header('Location: index.php');
    exit;
}

// 4. Fetch All Items
$stmt  = $pdo->query('SELECT * FROM items ORDER BY created_at DESC');
$items = $stmt->fetchAll();

// 5. KPI Calculations
$total_count     = count($items);
$total_valuation = array_sum(array_column($items, 'price'));
$avg_price       = $total_count > 0 ? $total_valuation / $total_count : 0;
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="PhoneVault — Premium smartphone inventory management dashboard.">
    <title>PhoneVault — Inventory Dashboard</title>

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Styles -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- ══════════════════════════════════════════
     RESPONSIVE NAVIGATION BAR (Bootstrap)
══════════════════════════════════════════ -->
<nav class="navbar navbar-expand-lg navbar-dark pv-navbar sticky-top">
    <div class="container-fluid px-4">

        <!-- Brand -->
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
            <span class="pv-brand-icon">
                <i class="bi bi-phone-fill"></i>
            </span>
            <span class="pv-brand-text">PhoneVault</span>
        </a>

        <!-- Mobile Toggle -->
        <button class="navbar-toggler border-0" type="button"
                data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Nav Links -->
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-3">
                <li class="nav-item">
                    <a class="nav-link active" href="index.php">
                        <i class="bi bi-grid-fill me-1"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="actions/export_pdf.php" target="_blank">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
                    </a>
                </li>
            </ul>

            <!-- Right Side -->
            <div class="d-flex align-items-center gap-3">
                <!-- DB Status Badge -->
                <span class="badge pv-badge-online d-none d-sm-inline-flex">
                    <span class="pv-status-dot"></span> DB Connected
                </span>

                <!-- System Admin Profile Dropdown -->
                <div class="dropdown">
                    <button class="btn pv-admin-pill dropdown-toggle d-flex align-items-center gap-2 p-1 pe-2 pe-md-3 border-0" 
                            type="button" id="adminDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="pv-admin-avatar">
                            <i class="bi bi-person-fill-gear"></i>
                        </div>
                        <div class="d-none d-md-flex flex-column text-start">
                            <span class="pv-admin-name"><?= htmlspecialchars($currentAdmin['full_name'] ?? 'System Admin') ?></span>
                            <span class="pv-admin-role"><?= htmlspecialchars($currentAdmin['role'] ?? 'Superuser') ?></span>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end pv-dropdown-menu shadow-lg border-0" aria-labelledby="adminDropdown">
                        <li class="dropdown-header">
                            <div class="fw-bold text-light"><?= htmlspecialchars($currentAdmin['full_name'] ?? 'System Administrator') ?></div>
                            <small class="text-secondary"><?= htmlspecialchars($currentAdmin['email'] ?? 'admin@phonevault.local') ?></small>
                        </li>
                        <li><hr class="dropdown-divider border-secondary opacity-25"></li>
                        <li>
                            <div class="dropdown-item-text text-secondary d-flex align-items-center justify-content-between" style="font-size:0.75rem;">
                                <span>Username</span> <span class="text-light fw-semibold">@<?= htmlspecialchars($currentAdmin['username'] ?? 'admin') ?></span>
                            </div>
                        </li>
                        <li>
                            <div class="dropdown-item-text text-secondary d-flex align-items-center justify-content-between" style="font-size:0.75rem;">
                                <span>Role</span> <span class="badge bg-primary bg-opacity-25 text-primary border border-primary border-opacity-25"><?= htmlspecialchars($currentAdmin['role'] ?? 'Superadmin') ?></span>
                            </div>
                        </li>
                        <li>
                            <div class="dropdown-item-text text-secondary d-flex align-items-center justify-content-between" style="font-size:0.75rem;">
                                <span>Privilege</span> <span class="text-success fw-semibold"><i class="bi bi-shield-check"></i> Full Access</span>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider border-secondary opacity-25"></li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 text-light" href="actions/export_pdf.php" target="_blank">
                                <i class="bi bi-file-earmark-pdf text-danger"></i> Export PDF Report
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 text-light" href="javascript:location.reload()">
                                <i class="bi bi-arrow-clockwise text-primary"></i> Refresh Dashboard
                            </a>
                        </li>
                        <li><hr class="dropdown-divider border-secondary opacity-25"></li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 text-danger" href="actions/logout.php">
                                <i class="bi bi-box-arrow-right"></i> Sign Out
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

    </div>
</nav>


<!-- ══════════════════════════════════════════
     MAIN CONTENT — Bootstrap Fluid Container
══════════════════════════════════════════ -->
<div class="container-fluid px-4 py-4">

    <!-- Page Header -->
    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between mb-4 gap-2">
        <div>
            <h1 class="pv-page-title mb-0">Inventory Dashboard</h1>
            <p class="pv-page-sub mb-0">Manage, track, and monitor your smartphone catalog.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge pv-admin-badge d-inline-flex align-items-center gap-1">
                <i class="bi bi-shield-lock-fill"></i> System Admin Mode
            </span>
            <span class="badge bg-secondary">
                <?= $total_count ?> Device<?= $total_count !== 1 ? 's' : '' ?>
            </span>
        </div>
    </div>

    <!-- ── KPI Cards ──────────────────────────────────── -->
    <div class="row g-3 mb-4">

        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card pv-kpi-card h-100 border-0">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="pv-kpi-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-box-seam fs-5"></i>
                    </div>
                    <div>
                        <div class="pv-kpi-label">Total Devices</div>
                        <div class="pv-kpi-value"><?= $total_count ?></div>
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 mt-1">
                            Catalog Items
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card pv-kpi-card h-100 border-0">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="pv-kpi-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-currency-dollar fs-5"></i>
                    </div>
                    <div>
                        <div class="pv-kpi-label">Total Valuation</div>
                        <div class="pv-kpi-value" style="font-size:1.3rem;">
                            ₱<?= number_format($total_valuation, 2) ?>
                        </div>
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 mt-1">
                            PHP
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card pv-kpi-card h-100 border-0">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="pv-kpi-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-bar-chart-fill fs-5"></i>
                    </div>
                    <div>
                        <div class="pv-kpi-label">Average Unit Price</div>
                        <div class="pv-kpi-value" style="font-size:1.3rem;">
                            ₱<?= number_format($avg_price, 2) ?>
                        </div>
                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 mt-1">
                            Mean Cost
                        </span>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /KPI row -->


    <!-- ── Main Grid: Form + Table ────────────────────── -->
    <div class="row g-4 align-items-start">

        <!-- ── ADD ITEM FORM (Bootstrap form) ─────────── -->
        <div class="col-12 col-lg-3">
            <div class="card pv-panel border-0 h-100">
                <div class="card-header pv-panel-header d-flex align-items-center gap-2">
                    <i class="bi bi-plus-circle-fill text-primary"></i>
                    <div>
                        <div class="fw-bold">Add New Device</div>
                        <div class="pv-card-sub">Register a new phone to the catalog.</div>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" id="addItemForm" novalidate>

                        <!-- Device Name -->
                        <div class="mb-3">
                            <label for="item-name" class="form-label pv-form-label">
                                <i class="bi bi-phone me-1"></i> Device Name
                            </label>
                            <input id="item-name" type="text" name="name" required
                                   class="form-control pv-input"
                                   placeholder="e.g., Samsung Galaxy S24">
                            <div class="invalid-feedback">Please enter a device name.</div>
                        </div>

                        <!-- Description -->
                        <div class="mb-3">
                            <label for="item-desc" class="form-label pv-form-label">
                                <i class="bi bi-card-text me-1"></i> Description
                            </label>
                            <textarea id="item-desc" name="description" rows="3"
                                      class="form-control pv-input"
                                      placeholder="Specs, features, notes..."></textarea>
                        </div>

                        <!-- Price -->
                        <div class="mb-4">
                            <label for="item-price" class="form-label pv-form-label">
                                <i class="bi bi-tag me-1"></i> Price (₱)
                            </label>
                            <div class="input-group">
                                <span class="input-group-text pv-input-addon">₱</span>
                                <input id="item-price" type="number" step="0.01" min="0"
                                       name="price" required
                                       class="form-control pv-input"
                                       placeholder="0.00">
                                <div class="invalid-feedback">Please enter a valid price.</div>
                            </div>
                        </div>

                        <!-- Submit -->
                        <div class="d-grid">
                            <button type="submit" name="add_item"
                                    class="btn btn-primary pv-btn-submit">
                                <i class="bi bi-plus-lg me-1"></i> Save Device Entry
                            </button>
                        </div>

                    </form>
                </div>
            </div>
        </div>


        <!-- ── LISTINGS TABLE ─────────────────────────── -->
        <div class="col-12 col-lg-9">
            <div class="card pv-panel border-0">

                <!-- Table Header -->
                <div class="card-header pv-panel-header d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-table text-primary"></i>
                        <div>
                            <div class="fw-bold">Current Listings</div>
                            <div class="pv-card-sub"><?= $total_count ?> device<?= $total_count !== 1 ? 's' : '' ?> in catalog</div>
                        </div>
                    </div>

                    <!-- Search -->
                    <div class="input-group pv-search-wrap">
                        <span class="input-group-text pv-input-addon">
                            <i class="bi bi-search"></i>
                        </span>
                        <input id="searchInput" type="text" onkeyup="filterTable()"
                               class="form-control pv-input"
                               placeholder="Search devices...">
                    </div>
                </div>

                <!-- Responsive Table -->
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover pv-table mb-0" id="itemsTable">
                            <thead>
                                <tr>
                                    <th scope="col" class="ps-4" style="width:48px;">#</th>
                                    <th scope="col">Device & Info</th>
                                    <th scope="col">Tier</th>
                                    <th scope="col">Unit Price</th>
                                    <th scope="col" class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($items)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-5">
                                            <i class="bi bi-inbox display-6 text-secondary d-block mb-2"></i>
                                            <span class="text-muted">No devices found. Add your first device using the form.</span>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($items as $index => $item): ?>
                                    <tr class="table-row-item align-middle">

                                        <!-- Row Number -->
                                        <td class="ps-4 text-secondary fw-semibold" style="font-size:.78rem;">
                                            <?= $index + 1 ?>
                                        </td>

                                        <!-- Device Info -->
                                        <td>
                                            <div class="fw-bold item-name"><?= htmlspecialchars($item['name']) ?></div>
                                            <div class="text-secondary item-desc" style="font-size:.78rem; max-width:280px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                                <?= htmlspecialchars($item['description']) ?>
                                            </div>
                                        </td>

                                        <!-- Tier Badge -->
                                        <td>
                                            <?php if ($item['price'] >= 600): ?>
                                                <span class="badge bg-purple pv-tier-flagship">
                                                    <i class="bi bi-star-fill me-1"></i>Flagship
                                                </span>
                                            <?php elseif ($item['price'] >= 200): ?>
                                                <span class="badge pv-tier-midtier">
                                                    <i class="bi bi-diamond-fill me-1"></i>Mid-Tier
                                                </span>
                                            <?php else: ?>
                                                <span class="badge pv-tier-budget">
                                                    <i class="bi bi-wallet2 me-1"></i>Budget
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Price -->
                                        <td class="fw-bold pv-price">
                                            ₱<?= number_format($item['price'], 2) ?>
                                        </td>

                                        <!-- Actions -->
                                        <td class="text-end pe-4">
                                            <div class="d-inline-flex gap-2">
                                                <a href="actions/edit.php?id=<?= $item['id'] ?>"
                                                   class="btn btn-sm btn-outline-primary d-flex align-items-center gap-1">
                                                    <i class="bi bi-pencil-fill"></i>
                                                    <span class="d-none d-md-inline">Edit</span>
                                                </a>
                                                <a href="actions/delete.php?id=<?= $item['id'] ?>"
                                                   onclick="return confirm('Delete \'<?= htmlspecialchars(addslashes($item['name'])) ?>\'? This cannot be undone.')"
                                                   class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1">
                                                    <i class="bi bi-trash3-fill"></i>
                                                    <span class="d-none d-md-inline">Delete</span>
                                                </a>
                                            </div>
                                        </td>

                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Table Footer -->
                <?php if ($total_count > 0): ?>
                <div class="card-footer pv-panel-footer text-end text-secondary" style="font-size:.75rem;">
                    Showing <?= $total_count ?> record<?= $total_count !== 1 ? 's' : '' ?>
                </div>
                <?php endif; ?>

            </div>
        </div>

    </div><!-- /main row -->

</div><!-- /container-fluid -->


<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Live search
    function filterTable() {
        const q    = document.getElementById('searchInput').value.toLowerCase();
        const rows = document.querySelectorAll('.table-row-item');
        rows.forEach(row => {
            const name = row.querySelector('.item-name')?.textContent.toLowerCase() || '';
            const desc = row.querySelector('.item-desc')?.textContent.toLowerCase() || '';
            row.style.display = (name.includes(q) || desc.includes(q)) ? '' : 'none';
        });
    }

    // Bootstrap form validation
    (() => {
        const form = document.getElementById('addItemForm');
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