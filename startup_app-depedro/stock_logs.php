<?php
// ============================================================
//  stock_logs.php — Stock Movement & Audit Trail Ledger
// ============================================================

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/auth.php';
requireLogin('login.php');

$currentAdmin = getLoggedInAdmin();

// ── Filter Parameters ───────────────────────────────────────
$filterAction = trim($_GET['action'] ?? '');
$filterItem   = (int)($_GET['item_id'] ?? 0);
$searchNote   = trim($_GET['q'] ?? '');

$sql = "
    SELECT 
        sl.*,
        i.name AS item_name,
        i.brand AS item_brand,
        i.sku AS item_sku,
        i.price AS item_price
    FROM stock_logs sl
    LEFT JOIN items i ON sl.item_id = i.id
    WHERE 1=1
";
$params = [];

if (!empty($filterAction) && $filterAction !== 'all') {
    $sql .= " AND sl.action_type = ?";
    $params[] = $filterAction;
}

if ($filterItem > 0) {
    $sql .= " AND sl.item_id = ?";
    $params[] = $filterItem;
}

if (!empty($searchNote)) {
    $sql .= " AND (sl.notes LIKE ? OR i.name LIKE ? OR sl.admin_username LIKE ? OR i.sku LIKE ?)";
    $like = "%{$searchNote}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY sl.created_at DESC LIMIT 300";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// ── Summary KPI Calculations ────────────────────────────────
$stats = $pdo->query("
    SELECT 
        COUNT(*) AS total_logs,
        SUM(CASE WHEN qty_change > 0 THEN qty_change ELSE 0 END) AS total_restocked,
        SUM(CASE WHEN action_type = 'sale' THEN ABS(qty_change) ELSE 0 END) AS total_sold,
        COUNT(DISTINCT item_id) AS distinct_items_moved
    FROM stock_logs
")->fetch();

// Device list for filter dropdown
$devices = $pdo->query("SELECT id, name FROM items ORDER BY name ASC")->fetchAll();

$activePage = 'stock_logs';
$rootPath   = './';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Movements & Audit Ledger — PhoneVault</title>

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

    <!-- Page Header -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
        <div>
            <h1 class="pv-page-title mb-1">Stock Movement & Audit Ledger</h1>
            <p class="pv-page-sub mb-0">Immutable tracking of restocks, inventory dispatches, and warehouse count adjustments.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-primary pv-btn-submit d-inline-flex align-items-center gap-2"
                    data-bs-toggle="modal" data-bs-target="#quickRestockModal">
                <i class="bi bi-boxes"></i>
                <span>New Stock Adjustment</span>
            </button>
            <a href="actions/export_pdf.php" target="_blank" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1">
                <i class="bi bi-file-earmark-pdf text-danger"></i> PDF Audit
            </a>
        </div>
    </div>

    <!-- ── KPI METRICS SUMMARY ────────────────────────────── -->
    <div class="row g-3 mb-4">
        
        <div class="col-6 col-md-3">
            <div class="card pv-kpi-card h-100 border-0 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="pv-kpi-label">Audit Records</span>
                    <div class="pv-kpi-icon bg-primary bg-opacity-10 text-primary" style="width:34px;height:34px;">
                        <i class="bi bi-journal-text"></i>
                    </div>
                </div>
                <div class="pv-kpi-value"><?= number_format((int)($stats['total_logs'] ?? 0)) ?></div>
                <div class="pv-card-sub mt-1">Total recorded movements</div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="card pv-kpi-card h-100 border-0 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="pv-kpi-label">Units Restocked</span>
                    <div class="pv-kpi-icon bg-success bg-opacity-10 text-success" style="width:34px;height:34px;">
                        <i class="bi bi-box-arrow-in-down"></i>
                    </div>
                </div>
                <div class="pv-kpi-value text-success">+<?= number_format((int)($stats['total_restocked'] ?? 0)) ?></div>
                <div class="pv-card-sub mt-1">Total physical inbound</div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="card pv-kpi-card h-100 border-0 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="pv-kpi-label">Units Sold / Dispatched</span>
                    <div class="pv-kpi-icon bg-danger bg-opacity-10 text-danger" style="width:34px;height:34px;">
                        <i class="bi bi-cart-check"></i>
                    </div>
                </div>
                <div class="pv-kpi-value text-danger">-<?= number_format((int)($stats['total_sold'] ?? 0)) ?></div>
                <div class="pv-card-sub mt-1">Total outbound sales</div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="card pv-kpi-card h-100 border-0 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="pv-kpi-label">Active SKUs Moved</span>
                    <div class="pv-kpi-icon bg-info bg-opacity-10 text-info" style="width:34px;height:34px;">
                        <i class="bi bi-cpu"></i>
                    </div>
                </div>
                <div class="pv-kpi-value"><?= number_format((int)($stats['distinct_items_moved'] ?? 0)) ?></div>
                <div class="pv-card-sub mt-1">Unique device catalog IDs</div>
            </div>
        </div>

    </div>

    <!-- ── FILTER TOOLBAR ─────────────────────────────────── -->
    <div class="card pv-panel border-0 mb-4 p-3">
        <form method="GET" action="stock_logs.php" id="logFilterForm">
            <div class="row g-2 align-items-center">
                
                <!-- Search input -->
                <div class="col-12 col-lg-5">
                    <div class="input-group">
                        <span class="input-group-text pv-input-addon"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" class="form-control pv-input" placeholder="Search notes, admin user, or device..."
                               value="<?= htmlspecialchars($searchNote) ?>">
                    </div>
                </div>

                <!-- Action Type Filter -->
                <div class="col-6 col-sm-4 col-lg-3">
                    <select name="action" class="form-select pv-input" onchange="document.getElementById('logFilterForm').submit()">
                        <option value="all">All Movement Types</option>
                        <option value="restock" <?= ($filterAction === 'restock') ? 'selected' : '' ?>>Restock (+ Inbound)</option>
                        <option value="sale" <?= ($filterAction === 'sale') ? 'selected' : '' ?>>Sale (- Outbound)</option>
                        <option value="adjustment" <?= ($filterAction === 'adjustment') ? 'selected' : '' ?>>Audit Adjustment (=)</option>
                        <option value="initial" <?= ($filterAction === 'initial') ? 'selected' : '' ?>>Initial Registration</option>
                    </select>
                </div>

                <!-- Device Filter -->
                <div class="col-6 col-sm-4 col-lg-3">
                    <select name="item_id" class="form-select pv-input" onchange="document.getElementById('logFilterForm').submit()">
                        <option value="0">All Devices</option>
                        <?php foreach ($devices as $d): ?>
                            <option value="<?= $d['id'] ?>" <?= ($filterItem === (int)$d['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($d['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Reset Button -->
                <div class="col-12 col-sm-4 col-lg-1 d-grid">
                    <a href="stock_logs.php" class="btn btn-outline-secondary">Reset</a>
                </div>

            </div>
        </form>
    </div>

    <!-- ── AUDIT LEDGER TABLE ─────────────────────────────── -->
    <div class="card pv-panel border-0 shadow-sm">
        
        <div class="card-header pv-panel-header d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-clock-history text-primary fs-5"></i>
                <div>
                    <div class="fw-bold text-light">Transaction History & Movement Logs</div>
                    <div class="pv-card-sub">Showing latest <?= count($logs) ?> audit entries</div>
                </div>
            </div>
            <a href="index.php" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-grid-1x2 me-1"></i> Return to Inventory
            </a>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover pv-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col" class="ps-4">Timestamp</th>
                            <th scope="col">Device & SKU</th>
                            <th scope="col" class="text-center">Action Type</th>
                            <th scope="col" class="text-center">Qty Change</th>
                            <th scope="col" class="text-center">New Balance</th>
                            <th scope="col">Admin User</th>
                            <th scope="col" class="pe-4">Notes / Reason</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-journal-x display-6 text-secondary d-block mb-2"></i>
                                    No stock movement records found matching your filters.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): 
                                $qty = (int)$log['qty_change'];
                                $action = $log['action_type'];
                                
                                $badgeClass = 'bg-secondary';
                                $badgeIcon  = 'bi-info-circle';
                                if ($action === 'restock') {
                                    $badgeClass = 'bg-success bg-opacity-15 text-success border border-success border-opacity-25';
                                    $badgeIcon  = 'bi-box-arrow-in-down';
                                } elseif ($action === 'sale') {
                                    $badgeClass = 'bg-danger bg-opacity-15 text-danger border border-danger border-opacity-25';
                                    $badgeIcon  = 'bi-cart-check';
                                } elseif ($action === 'adjustment') {
                                    $badgeClass = 'bg-warning bg-opacity-15 text-warning border border-warning border-opacity-25';
                                    $badgeIcon  = 'bi-sliders';
                                } elseif ($action === 'initial') {
                                    $badgeClass = 'bg-primary bg-opacity-15 text-primary border border-primary border-opacity-25';
                                    $badgeIcon  = 'bi-plus-circle';
                                }
                            ?>
                            <tr class="table-row-item align-middle">
                                
                                <!-- Timestamp -->
                                <td class="ps-4 font-mono text-secondary" style="font-size:0.75rem;">
                                    <?= date('M d, Y &bull; H:i', strtotime($log['created_at'])) ?>
                                </td>

                                <!-- Device & SKU -->
                                <td>
                                    <div class="fw-bold text-light">
                                        <?= htmlspecialchars($log['item_name'] ?? 'Device #' . $log['item_id']) ?>
                                    </div>
                                    <div class="text-secondary font-mono" style="font-size:0.72rem;">
                                        SKU: <?= htmlspecialchars($log['item_sku'] ?? 'N/A') ?> &bull; <?= htmlspecialchars($log['item_brand'] ?? '') ?>
                                    </div>
                                </td>

                                <!-- Action Type Badge -->
                                <td class="text-center">
                                    <span class="badge <?= $badgeClass ?> px-2 py-1" style="font-size:0.72rem; text-transform:uppercase; letter-spacing:0.4px;">
                                        <i class="bi <?= $badgeIcon ?> me-1"></i> <?= htmlspecialchars($action) ?>
                                    </span>
                                </td>

                                <!-- Quantity Change -->
                                <td class="text-center font-mono fw-bold" style="font-size:0.9rem;">
                                    <?php if ($qty > 0): ?>
                                        <span class="text-success">+<?= $qty ?></span>
                                    <?php elseif ($qty < 0): ?>
                                        <span class="text-danger"><?= $qty ?></span>
                                    <?php else: ?>
                                        <span class="text-secondary">0</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Resulting Stock Balance -->
                                <td class="text-center font-mono fw-bold text-light">
                                    <span class="badge bg-secondary bg-opacity-25 text-light px-2 py-1">
                                        <?= $log['resulting_qty'] ?> units
                                    </span>
                                </td>

                                <!-- Admin -->
                                <td>
                                    <span class="badge bg-dark border border-secondary border-opacity-25 text-light">
                                        <i class="bi bi-person me-1"></i> @<?= htmlspecialchars($log['admin_username']) ?>
                                    </span>
                                </td>

                                <!-- Notes -->
                                <td class="pe-4 text-secondary" style="font-size:0.8rem;">
                                    <?= htmlspecialchars($log['notes'] ?: '—') ?>
                                </td>

                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
