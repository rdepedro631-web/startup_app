<?php
// ============================================================
//  index.php — PhoneVault Enterprise Fullstock Dashboard
// ============================================================

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/auth.php';
requireLogin('login.php');

$currentAdmin = getLoggedInAdmin();

// ── Handle Add New Fullstock Device (POST) ──────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    $name        = trim($_POST['name'] ?? '');
    $brand       = trim($_POST['brand'] ?? 'Other');
    $sku         = trim($_POST['sku'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $costPrice   = (float)($_POST['cost_price'] ?? 0);
    $price       = (float)($_POST['price'] ?? 0);
    $stockQty    = (int)($_POST['stock_qty'] ?? 10);
    $minStock    = (int)($_POST['min_stock'] ?? 5);

    if (empty($sku)) {
        $brandCode = strtoupper(substr($brand, 0, 3));
        $cleanName = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $name), 0, 4));
        $sku = "PV-{$brandCode}-" . ($cleanName ?: rand(100, 999));
    }

    if (!empty($name) && $price >= 0) {
        $stmt = $pdo->prepare('
            INSERT INTO items (name, brand, sku, description, cost_price, price, stock_qty, min_stock)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([$name, $brand, $sku, $description, $costPrice, $price, $stockQty, $minStock]);
        $newId = (int)$pdo->lastInsertId();

        // Audit initial stock
        if ($stockQty > 0) {
            logStockMovement(
                $pdo,
                $newId,
                $currentAdmin['username'] ?? 'admin',
                'initial',
                $stockQty,
                $stockQty,
                'Initial stock registered on item creation'
            );
        }

        header('Location: index.php?msg=device_created');
        exit;
    }
}

// ── Filter & Sort Parameters ────────────────────────────────
$searchQuery = trim($_GET['q'] ?? '');
$filterBrand = trim($_GET['brand'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');
$filterTier  = trim($_GET['tier'] ?? '');
$sortBy      = trim($_GET['sort'] ?? 'newest');

// Base query
$sql = 'SELECT * FROM items WHERE 1=1';
$params = [];

if (!empty($searchQuery)) {
    $sql .= ' AND (name LIKE ? OR sku LIKE ? OR description LIKE ? OR brand LIKE ?)';
    $like = "%{$searchQuery}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if (!empty($filterBrand) && $filterBrand !== 'all') {
    $sql .= ' AND brand = ?';
    $params[] = $filterBrand;
}

if ($filterStatus === 'low_stock') {
    $sql .= ' AND stock_qty <= min_stock AND stock_qty > 0';
} elseif ($filterStatus === 'out_of_stock') {
    $sql .= ' AND stock_qty = 0';
} elseif ($filterStatus === 'in_stock') {
    $sql .= ' AND stock_qty > min_stock';
}

if ($filterTier === 'flagship') {
    $sql .= ' AND price >= 50000';
} elseif ($filterTier === 'midtier') {
    $sql .= ' AND price >= 15000 AND price < 50000';
} elseif ($filterTier === 'budget') {
    $sql .= ' AND price < 15000';
}

// Sorting logic
switch ($sortBy) {
    case 'stock_asc':
        $sql .= ' ORDER BY stock_qty ASC, name ASC';
        break;
    case 'stock_desc':
        $sql .= ' ORDER BY stock_qty DESC, name ASC';
        break;
    case 'price_asc':
        $sql .= ' ORDER BY price ASC';
        break;
    case 'price_desc':
        $sql .= ' ORDER BY price DESC';
        break;
    case 'name_asc':
        $sql .= ' ORDER BY name ASC';
        break;
    case 'margin_desc':
        $sql .= ' ORDER BY (price - cost_price) DESC';
        break;
    case 'newest':
    default:
        $sql .= ' ORDER BY id DESC';
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// ── Calculate Global Catalog KPIs ───────────────────────────
$allStmt = $pdo->query('SELECT * FROM items');
$allItems = $allStmt->fetchAll();

$total_models       = count($allItems);
$total_units        = array_sum(array_column($allItems, 'stock_qty'));
$total_retail_val   = 0;
$total_cost_val     = 0;
$total_low_stock    = 0;
$total_out_of_stock = 0;

foreach ($allItems as $it) {
    $qty   = (int)$it['stock_qty'];
    $cost  = (float)$it['cost_price'];
    $price = (float)$it['price'];
    $min   = (int)$it['min_stock'];

    $total_retail_val += ($price * $qty);
    $total_cost_val   += ($cost * $qty);

    if ($qty == 0) {
        $total_out_of_stock++;
        $total_low_stock++;
    } elseif ($qty <= $min) {
        $total_low_stock++;
    }
}

$unrealized_profit = $total_retail_val - $total_cost_val;
$overall_margin_pct = $total_retail_val > 0 ? ($unrealized_profit / $total_retail_val) * 100 : 0;

// Unique brands list for filter tabs
$brandStmt = $pdo->query('SELECT DISTINCT brand FROM items ORDER BY brand ASC');
$availableBrands = $brandStmt->fetchAll(PDO::FETCH_COLUMN);

$activePage = 'dashboard';
$rootPath   = './';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="PhoneVault Enterprise — Fullstock smartphone inventory dashboard.">
    <title>PhoneVault — Fullstock Inventory Dashboard</title>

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

<!-- ══════════════════════════════════════════
     MAIN CONTAINER
══════════════════════════════════════════ -->
<div class="container-fluid px-3 px-lg-4 py-4">

    <!-- Flash Messages / Feedback -->
    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div>
                <?php if ($_GET['msg'] === 'device_created'): ?>
                    <strong>Success!</strong> New device successfully added to fullstock catalog with initial inventory logged.
                <?php elseif ($_GET['msg'] === 'device_updated'): ?>
                    <strong>Updated!</strong> Device details and inventory levels saved.
                <?php elseif ($_GET['msg'] === 'stock_updated'): ?>
                    <strong>Stock Adjusted!</strong> Inventory counts updated and recorded in the audit ledger.
                <?php endif; ?>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Page Title & Header Bar -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
        <div>
            <h1 class="pv-page-title mb-1">Fullstock Inventory Command Hub</h1>
            <p class="pv-page-sub mb-0">Real-time smartphone asset tracking, stock movement control, and profitability intelligence.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-primary pv-btn-submit d-inline-flex align-items-center gap-2"
                    data-bs-toggle="modal" data-bs-target="#addDeviceModal">
                <i class="bi bi-plus-circle-fill"></i>
                <span>Register Device</span>
            </button>
            <a href="actions/export_pdf.php" target="_blank" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1">
                <i class="bi bi-file-earmark-pdf text-danger"></i> PDF Audit
            </a>
            <a href="actions/export_csv.php" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1">
                <i class="bi bi-file-earmark-spreadsheet text-success"></i> CSV Export
            </a>
        </div>
    </div>

    <!-- ── LOW STOCK ALERT BANNER (If any) ────────────────── -->
    <?php if ($total_low_stock > 0): ?>
    <div class="card border-0 mb-4 p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 shadow-sm"
         style="background: linear-gradient(90deg, rgba(245, 158, 11, 0.15), rgba(244, 63, 94, 0.08)); border-left: 4px solid var(--pv-amber) !important; border-radius: var(--pv-radius-sm);">
        <div class="d-flex align-items-center gap-3">
            <div class="pv-kpi-icon bg-warning bg-opacity-20 text-warning" style="width:40px;height:40px;">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            </div>
            <div>
                <div class="fw-bold text-light" style="font-size:0.9rem;">
                    Attention Required: <?= $total_low_stock ?> device<?= $total_low_stock !== 1 ? 's' : '' ?> at or below minimum threshold!
                </div>
                <div class="text-secondary" style="font-size:0.75rem;">
                    <?= $total_out_of_stock ?> out of stock, <?= $total_low_stock - $total_out_of_stock ?> nearing replenishment limit.
                </div>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="index.php?status=low_stock" class="btn btn-sm btn-warning text-dark fw-bold px-3">
                <i class="bi bi-funnel-fill me-1"></i> Filter Low Stock
            </a>
            <button type="button" class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#quickRestockModal">
                <i class="bi bi-boxes me-1"></i> Quick Restock
            </button>
        </div>
    </div>
    <?php endif; ?>

    <!-- ── KPI METRICS CARDS ──────────────────────────────── -->
    <div class="row g-3 mb-4">
        
        <!-- Total Models & Units -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card pv-kpi-card h-100 border-0 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="pv-kpi-label">Physical Units</span>
                    <div class="pv-kpi-icon bg-primary bg-opacity-10 text-primary" style="width:34px;height:34px;">
                        <i class="bi bi-boxes"></i>
                    </div>
                </div>
                <div class="pv-kpi-value"><?= number_format($total_units) ?></div>
                <div class="pv-card-sub text-truncate mt-1">Across <?= $total_models ?> device models</div>
            </div>
        </div>

        <!-- Total Retail Asset Value -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card pv-kpi-card h-100 border-0 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="pv-kpi-label">Retail Valuation</span>
                    <div class="pv-kpi-icon bg-info bg-opacity-10 text-info" style="width:34px;height:34px;">
                        <i class="bi bi-tag-fill"></i>
                    </div>
                </div>
                <div class="pv-kpi-value" style="font-size:1.35rem;">₱<?= number_format($total_retail_val, 2) ?></div>
                <div class="pv-card-sub text-truncate mt-1">Market selling worth</div>
            </div>
        </div>

        <!-- Total Cost Acquisition -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card pv-kpi-card h-100 border-0 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="pv-kpi-label">Cost Basis</span>
                    <div class="pv-kpi-icon bg-secondary bg-opacity-15 text-secondary" style="width:34px;height:34px;">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
                <div class="pv-kpi-value" style="font-size:1.35rem;">₱<?= number_format($total_cost_val, 2) ?></div>
                <div class="pv-card-sub text-truncate mt-1">Warehouse purchase cost</div>
            </div>
        </div>

        <!-- Projected Gross Profit -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card pv-kpi-card h-100 border-0 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="pv-kpi-label">Gross Margin Profit</span>
                    <div class="pv-kpi-icon bg-success bg-opacity-10 text-success" style="width:34px;height:34px;">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                </div>
                <div class="pv-kpi-value text-success" style="font-size:1.35rem;">+₱<?= number_format($unrealized_profit, 2) ?></div>
                <div class="pv-card-sub text-truncate mt-1"><?= number_format($overall_margin_pct, 1) ?>% average return</div>
            </div>
        </div>

        <!-- Low Stock Health Alert -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card pv-kpi-card h-100 border-0 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="pv-kpi-label">Stock Alerts</span>
                    <div class="pv-kpi-icon bg-warning bg-opacity-10 text-warning" style="width:34px;height:34px;">
                        <i class="bi bi-bell-fill"></i>
                    </div>
                </div>
                <div class="pv-kpi-value <?= $total_low_stock > 0 ? 'text-warning' : 'text-success' ?>">
                    <?= $total_low_stock ?>
                </div>
                <div class="pv-card-sub text-truncate mt-1"><?= $total_out_of_stock ?> critically out</div>
            </div>
        </div>

        <!-- Quick Ledger & Activity -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card pv-kpi-card h-100 border-0 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="pv-kpi-label">Audit Ledger</span>
                    <div class="pv-kpi-icon bg-purple bg-opacity-10 text-purple" style="width:34px;height:34px;">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
                <?php 
                $logsCount = (int)$pdo->query("SELECT COUNT(*) FROM stock_logs")->fetchColumn();
                ?>
                <div class="pv-kpi-value"><?= number_format($logsCount) ?></div>
                <div class="pv-card-sub text-truncate mt-1"><a href="stock_logs.php" class="text-decoration-none text-info">View full audit &rarr;</a></div>
            </div>
        </div>

    </div><!-- /KPI Row -->

    <!-- ── SEARCH & FILTER CONTROLS TOOLBAR ───────────────── -->
    <div class="card pv-panel border-0 mb-4 p-3">
        <form method="GET" action="index.php" id="filterForm">
            
            <div class="row g-2 align-items-center">
                
                <!-- Live Search Box -->
                <div class="col-12 col-lg-4">
                    <div class="input-group">
                        <span class="input-group-text pv-input-addon">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" name="q" id="catalogSearch" class="form-control pv-input"
                               placeholder="Search device name, SKU, specs..."
                               value="<?= htmlspecialchars($searchQuery) ?>">
                        <?php if (!empty($searchQuery)): ?>
                            <a href="index.php" class="input-group-text pv-input-addon text-decoration-none" title="Clear Search">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Brand Dropdown Filter -->
                <div class="col-6 col-sm-4 col-lg-2">
                    <select name="brand" class="form-select pv-input" onchange="document.getElementById('filterForm').submit()">
                        <option value="all">All Brands</option>
                        <?php foreach ($availableBrands as $b): ?>
                            <option value="<?= htmlspecialchars($b) ?>" <?= ($filterBrand === $b) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($b) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Stock Health Status Filter -->
                <div class="col-6 col-sm-4 col-lg-2">
                    <select name="status" class="form-select pv-input" onchange="document.getElementById('filterForm').submit()">
                        <option value="">Stock: All</option>
                        <option value="in_stock" <?= ($filterStatus === 'in_stock') ? 'selected' : '' ?>>🟢 Healthy In-Stock</option>
                        <option value="low_stock" <?= ($filterStatus === 'low_stock') ? 'selected' : '' ?>>🟠 Low Stock Alert</option>
                        <option value="out_of_stock" <?= ($filterStatus === 'out_of_stock') ? 'selected' : '' ?>>🔴 Out of Stock</option>
                    </select>
                </div>

                <!-- Price Tier Filter -->
                <div class="col-6 col-sm-4 col-lg-2">
                    <select name="tier" class="form-select pv-input" onchange="document.getElementById('filterForm').submit()">
                        <option value="">Tier: All</option>
                        <option value="flagship" <?= ($filterTier === 'flagship') ? 'selected' : '' ?>>⭐ Flagship (₱50k+)</option>
                        <option value="midtier" <?= ($filterTier === 'midtier') ? 'selected' : '' ?>>🔷 Mid-Tier (₱15k-50k)</option>
                        <option value="budget" <?= ($filterTier === 'budget') ? 'selected' : '' ?>>💼 Budget (&lt; ₱15k)</option>
                    </select>
                </div>

                <!-- Sort Selector -->
                <div class="col-6 col-sm-4 col-lg-2">
                    <select name="sort" class="form-select pv-input" onchange="document.getElementById('filterForm').submit()">
                        <option value="newest" <?= ($sortBy === 'newest') ? 'selected' : '' ?>>Sort: Newest Added</option>
                        <option value="stock_asc" <?= ($sortBy === 'stock_asc') ? 'selected' : '' ?>>Stock: Lowest First</option>
                        <option value="stock_desc" <?= ($sortBy === 'stock_desc') ? 'selected' : '' ?>>Stock: Highest First</option>
                        <option value="price_desc" <?= ($sortBy === 'price_desc') ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="price_asc" <?= ($sortBy === 'price_asc') ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="margin_desc" <?= ($sortBy === 'margin_desc') ? 'selected' : '' ?>>Profit Margin: Top</option>
                        <option value="name_asc" <?= ($sortBy === 'name_asc') ? 'selected' : '' ?>>Model Name (A-Z)</option>
                    </select>
                </div>

            </div>

            <!-- Active filter chips -->
            <?php if (!empty($searchQuery) || (!empty($filterBrand) && $filterBrand !== 'all') || !empty($filterStatus) || !empty($filterTier)): ?>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-2 border-top border-secondary border-opacity-15">
                <span class="text-secondary" style="font-size:0.72rem; text-transform:uppercase;">Active Filters:</span>
                <?php if (!empty($searchQuery)): ?>
                    <span class="badge bg-secondary bg-opacity-25 text-light">Query: "<?= htmlspecialchars($searchQuery) ?>"</span>
                <?php endif; ?>
                <?php if (!empty($filterBrand) && $filterBrand !== 'all'): ?>
                    <span class="badge bg-primary bg-opacity-25 text-primary">Brand: <?= htmlspecialchars($filterBrand) ?></span>
                <?php endif; ?>
                <?php if (!empty($filterStatus)): ?>
                    <span class="badge bg-warning bg-opacity-25 text-warning">Status: <?= htmlspecialchars($filterStatus) ?></span>
                <?php endif; ?>
                <?php if (!empty($filterTier)): ?>
                    <span class="badge bg-info bg-opacity-25 text-info">Tier: <?= htmlspecialchars($filterTier) ?></span>
                <?php endif; ?>
                <a href="index.php" class="btn btn-xs btn-outline-danger py-0 px-2" style="font-size:0.72rem;">
                    <i class="bi bi-x-circle me-1"></i> Reset All
                </a>
            </div>
            <?php endif; ?>

        </form>
    </div>

    <!-- ── FULLSTOCK LISTINGS DATA TABLE ──────────────────── -->
    <div class="card pv-panel border-0 shadow-sm">
        
        <!-- Table Header -->
        <div class="card-header pv-panel-header d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-table text-primary fs-5"></i>
                <div>
                    <div class="fw-bold text-light">Smartphone Catalog & Stock Units</div>
                    <div class="pv-card-sub">Showing <?= count($items) ?> of <?= $total_models ?> models</div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-secondary bg-opacity-25 text-secondary">
                    <?= number_format(array_sum(array_column($items, 'stock_qty'))) ?> units in current view
                </span>
            </div>
        </div>

        <!-- Table Body -->
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover pv-table mb-0" id="fullstockTable">
                    <thead>
                        <tr>
                            <th scope="col" class="ps-4" style="width: 48px;">#</th>
                            <th scope="col" style="min-width: 220px;">Device & Brand</th>
                            <th scope="col" style="min-width: 110px;">SKU</th>
                            <th scope="col" style="min-width: 140px;" class="text-center">Stock & Status</th>
                            <th scope="col" class="text-end" style="min-width: 105px;">Unit Cost</th>
                            <th scope="col" class="text-end" style="min-width: 115px;">Retail Price</th>
                            <th scope="col" class="text-end" style="min-width: 110px;">Unit Margin</th>
                            <th scope="col" class="text-center" style="min-width: 110px;">Quick Stock</th>
                            <th scope="col" class="text-end pe-4" style="min-width: 130px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <i class="bi bi-inbox display-5 text-secondary d-block mb-3"></i>
                                    <div class="fw-bold text-light">No devices matched your query</div>
                                    <p class="text-muted small mt-1">Try adjusting your filters or click below to register a new phone.</p>
                                    <button type="button" class="btn btn-sm btn-primary mt-2" data-bs-toggle="modal" data-bs-target="#addDeviceModal">
                                        <i class="bi bi-plus-lg me-1"></i> Register New Device
                                    </button>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($items as $index => $item): 
                                $cost      = (float)$item['cost_price'];
                                $price     = (float)$item['price'];
                                $stock     = (int)$item['stock_qty'];
                                $minStock  = (int)($item['min_stock'] ?? 5);
                                $unitProfit = $price - $cost;
                                $marginPct  = $price > 0 ? round(($unitProfit / $price) * 100, 1) : 0;
                                
                                $brandLower = strtolower($item['brand'] ?? 'other');
                                $brandClass = in_array($brandLower, ['apple','samsung','google','xiaomi','oneplus','realme','vivo','poco','tecno'])
                                            ? "brand-{$brandLower}" : "brand-other";
                            ?>
                            <tr class="table-row-item align-middle">
                                
                                <!-- Index -->
                                <td class="ps-4 text-secondary font-mono" style="font-size:0.75rem;">
                                    <?= $index + 1 ?>
                                </td>

                                <!-- Device & Specs -->
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="pv-brand-badge <?= $brandClass ?>">
                                            <?= htmlspecialchars($item['brand'] ?? 'Device') ?>
                                        </span>
                                        <span class="fw-bold text-light item-name"><?= htmlspecialchars($item['name']) ?></span>
                                    </div>
                                    <?php if (!empty($item['description'])): ?>
                                        <div class="text-secondary item-desc mt-0.5" style="font-size:0.75rem; max-width:280px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="<?= htmlspecialchars($item['description']) ?>">
                                            <?= htmlspecialchars($item['description']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- SKU -->
                                <td>
                                    <span class="badge bg-secondary bg-opacity-20 text-light font-mono px-2 py-1" style="font-size:0.74rem;">
                                        <?= htmlspecialchars($item['sku'] ?: ('PV-' . str_pad($item['id'], 3, '0', STR_PAD_LEFT))) ?>
                                    </span>
                                </td>

                                <!-- Stock Status & Count -->
                                <td class="text-center">
                                    <div class="d-flex flex-column align-items-center gap-1">
                                        <span class="fw-bold fs-6 <?= ($stock <= $minStock) ? 'text-warning' : 'text-light' ?>">
                                            <?= $stock ?> <span class="text-secondary" style="font-size:0.7rem;">units</span>
                                        </span>
                                        <?php if ($stock == 0): ?>
                                            <span class="pv-stock-out">Out of Stock</span>
                                        <?php elseif ($stock <= $minStock): ?>
                                            <span class="pv-stock-low">Low Stock (≤ <?= $minStock ?>)</span>
                                        <?php else: ?>
                                            <span class="pv-stock-instock">In Stock</span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Cost Price -->
                                <td class="text-end text-secondary pv-price">
                                    ₱<?= number_format($cost, 2) ?>
                                </td>

                                <!-- Retail Price -->
                                <td class="text-end fw-bold text-light pv-price">
                                    ₱<?= number_format($price, 2) ?>
                                </td>

                                <!-- Profit Margin -->
                                <td class="text-end">
                                    <div class="fw-bold text-emerald pv-price" style="color: var(--pv-emerald);">
                                        +₱<?= number_format($unitProfit, 2) ?>
                                    </div>
                                    <span class="pv-margin-pill <?= ($marginPct >= 30) ? 'pv-margin-high' : (($marginPct >= 15) ? 'pv-margin-mid' : 'pv-margin-low') ?>">
                                        <?= $marginPct ?>% margin
                                    </span>
                                </td>

                                <!-- Quick Stock Adjustment Controls -->
                                <td class="text-center">
                                    <div class="pv-quick-stock-wrap">
                                        <a href="actions/stock_adjust.php?id=<?= $item['id'] ?>&quick=minus&return=<?= urlencode($_SERVER['REQUEST_URI'] ?? 'index.php') ?>"
                                           class="pv-stock-btn btn-minus text-decoration-none" title="Quick Sell (-1)">-</a>
                                        <button type="button" class="btn btn-xs btn-outline-secondary border-0 text-light px-1" style="font-size:0.75rem;"
                                                onclick="openQuickRestock(<?= $item['id'] ?>, '<?= htmlspecialchars(addslashes($item['name'])) ?>', <?= $stock ?>)"
                                                title="Adjust Custom Quantity">
                                            <i class="bi bi-sliders"></i>
                                        </button>
                                        <a href="actions/stock_adjust.php?id=<?= $item['id'] ?>&quick=plus&return=<?= urlencode($_SERVER['REQUEST_URI'] ?? 'index.php') ?>"
                                           class="pv-stock-btn text-decoration-none" title="Quick Restock (+1)">+</a>
                                    </div>
                                </td>

                                <!-- Actions -->
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-1">
                                        <a href="actions/edit.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary py-1 px-2" title="Edit Fullstock Details">
                                            <i class="bi bi-pencil-fill"></i>
                                            <span class="d-none d-xxl-inline ms-1">Edit</span>
                                        </a>
                                        <a href="actions/delete.php?id=<?= $item['id'] ?>"
                                           onclick="return confirm('Permanently remove \'<?= htmlspecialchars(addslashes($item['name'])) ?>\' from inventory?')"
                                           class="btn btn-sm btn-outline-danger py-1 px-2" title="Delete Device">
                                            <i class="bi bi-trash3-fill"></i>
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

        <!-- Table Footer Summary -->
        <?php if (!empty($items)): ?>
        <div class="card-footer pv-panel-footer d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2" style="font-size:0.78rem;">
            <div class="text-secondary">
                Showing <?= count($items) ?> device records &bull; Total Valuation in current view: <strong class="text-light">₱<?= number_format(array_sum(array_map(fn($it) => $it['price'] * $it['stock_qty'], $items)), 2) ?></strong>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="actions/export_pdf.php" target="_blank" class="text-decoration-none text-danger fw-semibold">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Print PDF
                </a>
                <span class="text-secondary">&bull;</span>
                <a href="actions/export_csv.php" class="text-decoration-none text-success fw-semibold">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i> Download CSV
                </a>
            </div>
        </div>
        <?php endif; ?>

    </div><!-- /card table -->

</div><!-- /container-fluid -->

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Form validation for modal Add Device
(() => {
    const form = document.getElementById('modalAddDeviceForm');
    if (form) {
        form.addEventListener('submit', e => {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    }
})();
</script>

</body>
</html>