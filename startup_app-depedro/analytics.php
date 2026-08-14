<?php
// ============================================================
//  analytics.php — Fullstock Financials & Inventory Analytics
// ============================================================

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/auth.php';
requireLogin('login.php');

$currentAdmin = getLoggedInAdmin();

// Fetch all items
$stmt = $pdo->query('SELECT * FROM items');
$items = $stmt->fetchAll();

// ── Financial & Inventory Computations ───────────────────────
$totalModels     = count($items);
$totalUnits      = 0;
$totalRetailVal  = 0;
$totalCostVal    = 0;
$inStockCount    = 0;
$lowStockCount   = 0;
$outOfStockCount = 0;

$brandStats = [];
$tierStats  = [
    'flagship' => ['count' => 0, 'units' => 0, 'val' => 0],
    'midtier'  => ['count' => 0, 'units' => 0, 'val' => 0],
    'budget'   => ['count' => 0, 'units' => 0, 'val' => 0]
];

foreach ($items as $item) {
    $qty   = (int)$item['stock_qty'];
    $cost  = (float)$item['cost_price'];
    $price = (float)$item['price'];
    $min   = (int)$item['min_stock'];
    $brand = $item['brand'] ?? 'Other';

    $itemRetailVal = $price * $qty;
    $itemCostVal   = $cost * $qty;

    $totalUnits     += $qty;
    $totalRetailVal += $itemRetailVal;
    $totalCostVal   += $itemCostVal;

    // Health
    if ($qty == 0) {
        $outOfStockCount++;
        $lowStockCount++;
    } elseif ($qty <= $min) {
        $lowStockCount++;
    } else {
        $inStockCount++;
    }

    // Brand grouping
    if (!isset($brandStats[$brand])) {
        $brandStats[$brand] = ['brand' => $brand, 'models' => 0, 'units' => 0, 'retail_val' => 0, 'cost_val' => 0];
    }
    $brandStats[$brand]['models']++;
    $brandStats[$brand]['units']      += $qty;
    $brandStats[$brand]['retail_val'] += $itemRetailVal;
    $brandStats[$brand]['cost_val']   += $itemCostVal;

    // Tier grouping
    if ($price >= 50000) {
        $tierStats['flagship']['count']++;
        $tierStats['flagship']['units'] += $qty;
        $tierStats['flagship']['val']   += $itemRetailVal;
    } elseif ($price >= 15000) {
        $tierStats['midtier']['count']++;
        $tierStats['midtier']['units'] += $qty;
        $tierStats['midtier']['val']   += $itemRetailVal;
    } else {
        $tierStats['budget']['count']++;
        $tierStats['budget']['units'] += $qty;
        $tierStats['budget']['val']   += $itemRetailVal;
    }
}

$unrealizedProfit = $totalRetailVal - $totalCostVal;
$overallMarginPct = $totalRetailVal > 0 ? ($unrealizedProfit / $totalRetailVal) * 100 : 0;

// Sort brands by valuation descending
usort($brandStats, fn($a, $b) => $b['retail_val'] <=> $a['retail_val']);

// Top 5 Highest Valuation Devices
$topValuationItems = $items;
usort($topValuationItems, fn($a, $b) => ($b['price'] * $b['stock_qty']) <=> ($a['price'] * $a['stock_qty']));
$topValuationItems = array_slice($topValuationItems, 0, 5);

// Top 5 Highest Margin Devices (price >= 1000)
$topMarginItems = $items;
usort($topMarginItems, function($a, $b) {
    $marginA = $a['price'] > 0 ? (($a['price'] - $a['cost_price']) / $a['price']) : 0;
    $marginB = $b['price'] > 0 ? (($b['price'] - $b['cost_price']) / $b['price']) : 0;
    return $marginB <=> $marginA;
});
$topMarginItems = array_slice($topMarginItems, 0, 5);

$activePage = 'analytics';
$rootPath   = './';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financials & Inventory Analytics — PhoneVault</title>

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
            <h1 class="pv-page-title mb-1">Financial & Inventory Analytics</h1>
            <p class="pv-page-sub mb-0">High-level asset breakdown, margin profitability analysis, and brand portfolio metrics.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="actions/export_pdf.php" target="_blank" class="btn btn-primary pv-btn-submit d-inline-flex align-items-center gap-2">
                <i class="bi bi-printer-fill"></i>
                <span>Executive Print Audit</span>
            </a>
            <a href="actions/export_csv.php" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1">
                <i class="bi bi-file-earmark-spreadsheet text-success"></i> CSV Export
            </a>
        </div>
    </div>

    <!-- ── TOP FINANCIAL HIGHLIGHTS ───────────────────────── -->
    <div class="row g-3 mb-4">
        
        <!-- Retail Valuation -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card pv-kpi-card h-100 border-0 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="pv-kpi-label">Total Asset Retail Value</span>
                    <div class="pv-kpi-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-cash-coin fs-5"></i>
                    </div>
                </div>
                <div class="pv-kpi-value text-light">₱<?= number_format($totalRetailVal, 2) ?></div>
                <div class="pv-card-sub mt-2 text-secondary">
                    Market gross value across <?= number_format($totalUnits) ?> physical devices
                </div>
            </div>
        </div>

        <!-- Cost Valuation -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card pv-kpi-card h-100 border-0 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="pv-kpi-label">Total Acquisition Cost</span>
                    <div class="pv-kpi-icon bg-secondary bg-opacity-15 text-secondary">
                        <i class="bi bi-wallet2 fs-5"></i>
                    </div>
                </div>
                <div class="pv-kpi-value text-secondary">₱<?= number_format($totalCostVal, 2) ?></div>
                <div class="pv-card-sub mt-2 text-secondary">
                    Warehouse capital invested
                </div>
            </div>
        </div>

        <!-- Unrealized Gross Profit -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card pv-kpi-card h-100 border-0 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="pv-kpi-label">Projected Net Margin</span>
                    <div class="pv-kpi-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-graph-up-arrow fs-5"></i>
                    </div>
                </div>
                <div class="pv-kpi-value text-success">+₱<?= number_format($unrealizedProfit, 2) ?></div>
                <div class="pv-card-sub mt-2 text-success fw-semibold">
                    <i class="bi bi-arrow-up-right"></i> <?= number_format($overallMarginPct, 1) ?>% overall profit margin
                </div>
            </div>
        </div>

        <!-- Inventory Health Score -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card pv-kpi-card h-100 border-0 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="pv-kpi-label">Warehouse Health</span>
                    <div class="pv-kpi-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-heart-pulse-fill fs-5"></i>
                    </div>
                </div>
                <?php 
                $healthScore = $totalModels > 0 ? round(($inStockCount / $totalModels) * 100) : 0;
                ?>
                <div class="pv-kpi-value text-info"><?= $healthScore ?>% Healthy</div>
                <div class="pv-card-sub mt-2 text-secondary">
                    <?= $inStockCount ?> healthy &bull; <?= $lowStockCount ?> low / out
                </div>
            </div>
        </div>

    </div>

    <!-- ── ROW 2: BRAND DISTRIBUTION & INVENTORY HEALTH ───── -->
    <div class="row g-4 mb-4">
        
        <!-- Brand Portfolio Share -->
        <div class="col-12 col-lg-7">
            <div class="card pv-panel border-0 h-100 shadow-sm">
                
                <div class="card-header pv-panel-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-pie-chart-fill text-primary"></i>
                        <div>
                            <div class="fw-bold text-light">Brand Portfolio & Value Distribution</div>
                            <div class="pv-card-sub">Stock distribution by device manufacturer</div>
                        </div>
                    </div>
                    <span class="badge bg-secondary bg-opacity-25 text-secondary">
                        <?= count($brandStats) ?> Brands
                    </span>
                </div>

                <div class="card-body p-3">
                    <div class="table-responsive">
                        <table class="table pv-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Brand</th>
                                    <th class="text-center">Models</th>
                                    <th class="text-center">Units</th>
                                    <th class="text-end">Asset Worth (₱)</th>
                                    <th style="min-width: 140px;">Share of Inventory</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($brandStats as $b): 
                                    $sharePct = $totalRetailVal > 0 ? round(($b['retail_val'] / $totalRetailVal) * 100, 1) : 0;
                                    $bNameLower = strtolower($b['brand']);
                                    $badgeCls = in_array($bNameLower, ['apple','samsung','google','xiaomi','oneplus','realme','vivo','poco','tecno'])
                                              ? "brand-{$bNameLower}" : "brand-other";
                                ?>
                                <tr>
                                    <td>
                                        <span class="pv-brand-badge <?= $badgeCls ?>">
                                            <?= htmlspecialchars($b['brand']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center font-mono"><?= $b['models'] ?></td>
                                    <td class="text-center font-mono fw-bold"><?= $b['units'] ?></td>
                                    <td class="text-end font-mono fw-bold text-light">₱<?= number_format($b['retail_val'], 2) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px; background: rgba(255,255,255,0.06);">
                                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $sharePct ?>%" aria-valuenow="<?= $sharePct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
                                            <span class="font-mono text-secondary" style="font-size:0.75rem; width: 40px; text-align:right;"><?= $sharePct ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>

        <!-- Price Tier & Stock Status Cards -->
        <div class="col-12 col-lg-5">
            <div class="d-flex flex-column gap-4 h-100">
                
                <!-- Price Tier Breakdown -->
                <div class="card pv-panel border-0 shadow-sm flex-fill">
                    <div class="card-header pv-panel-header d-flex align-items-center justify-content-between">
                        <div class="fw-bold text-light d-flex align-items-center gap-2">
                            <i class="bi bi-layers-fill text-warning"></i> Price Tier Breakdown
                        </div>
                    </div>
                    <div class="card-body p-3">
                        
                        <!-- Flagship -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge pv-tier-flagship"><i class="bi bi-star-fill me-1"></i> Flagship (₱50k+)</span>
                                <span class="font-mono fw-bold text-light">₱<?= number_format($tierStats['flagship']['val'], 2) ?> (<?= $tierStats['flagship']['units'] ?> units)</span>
                            </div>
                            <div class="progress" style="height: 6px; background: rgba(255,255,255,0.06);">
                                <?php $flagshipPct = $totalRetailVal > 0 ? ($tierStats['flagship']['val'] / $totalRetailVal) * 100 : 0; ?>
                                <div class="progress-bar bg-purple" style="width: <?= $flagshipPct ?>%"></div>
                            </div>
                        </div>

                        <!-- Mid-Tier -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge pv-tier-midtier"><i class="bi bi-diamond-fill me-1"></i> Mid-Tier (₱15k-50k)</span>
                                <span class="font-mono fw-bold text-light">₱<?= number_format($tierStats['midtier']['val'], 2) ?> (<?= $tierStats['midtier']['units'] ?> units)</span>
                            </div>
                            <div class="progress" style="height: 6px; background: rgba(255,255,255,0.06);">
                                <?php $midPct = $totalRetailVal > 0 ? ($tierStats['midtier']['val'] / $totalRetailVal) * 100 : 0; ?>
                                <div class="progress-bar bg-info" style="width: <?= $midPct ?>%"></div>
                            </div>
                        </div>

                        <!-- Budget -->
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge pv-tier-budget"><i class="bi bi-wallet2 me-1"></i> Budget (&lt; ₱15k)</span>
                                <span class="font-mono fw-bold text-light">₱<?= number_format($tierStats['budget']['val'], 2) ?> (<?= $tierStats['budget']['units'] ?> units)</span>
                            </div>
                            <div class="progress" style="height: 6px; background: rgba(255,255,255,0.06);">
                                <?php $budPct = $totalRetailVal > 0 ? ($tierStats['budget']['val'] / $totalRetailVal) * 100 : 0; ?>
                                <div class="progress-bar bg-secondary" style="width: <?= $budPct ?>%"></div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Stock Health Status Card -->
                <div class="card pv-panel border-0 shadow-sm flex-fill">
                    <div class="card-header pv-panel-header d-flex align-items-center justify-content-between">
                        <div class="fw-bold text-light d-flex align-items-center gap-2">
                            <i class="bi bi-shield-check text-success"></i> Stock Health Summary
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-2 text-center">
                            <div class="col-4">
                                <div class="p-3 rounded" style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.2);">
                                    <div class="text-success fw-bold fs-4"><?= $inStockCount ?></div>
                                    <div class="text-secondary" style="font-size:0.7rem; text-transform:uppercase;">Healthy Stock</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-3 rounded" style="background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.2);">
                                    <div class="text-warning fw-bold fs-4"><?= $lowStockCount - $outOfStockCount ?></div>
                                    <div class="text-secondary" style="font-size:0.7rem; text-transform:uppercase;">Low Warning</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-3 rounded" style="background: rgba(244, 63, 94, 0.08); border: 1px solid rgba(244, 63, 94, 0.2);">
                                    <div class="text-danger fw-bold fs-4"><?= $outOfStockCount ?></div>
                                    <div class="text-secondary" style="font-size:0.7rem; text-transform:uppercase;">Out of Stock</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div><!-- /Row 2 -->

    <!-- ── ROW 3: TOP RANKINGS ────────────────────────────── -->
    <div class="row g-4">
        
        <!-- Top 5 Highest Valuation Devices -->
        <div class="col-12 col-lg-6">
            <div class="card pv-panel border-0 shadow-sm">
                <div class="card-header pv-panel-header d-flex align-items-center justify-content-between">
                    <div class="fw-bold text-light d-flex align-items-center gap-2">
                        <i class="bi bi-trophy-fill text-warning"></i> Top 5 Most Valuable Warehouse Assets
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table pv-table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th class="ps-4">Device</th>
                                    <th class="text-center">Stock</th>
                                    <th class="text-end">Unit Price</th>
                                    <th class="text-end pe-4">Total Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topValuationItems as $idx => $tItem): 
                                    $tVal = $tItem['price'] * $tItem['stock_qty'];
                                ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-light"><?= htmlspecialchars($tItem['name']) ?></div>
                                        <small class="text-secondary font-mono"><?= htmlspecialchars($tItem['sku'] ?? 'PV-' . $tItem['id']) ?></small>
                                    </td>
                                    <td class="text-center font-mono fw-bold"><?= $tItem['stock_qty'] ?></td>
                                    <td class="text-end font-mono text-secondary">₱<?= number_format($tItem['price'], 2) ?></td>
                                    <td class="text-end pe-4 font-mono fw-bold text-info">₱<?= number_format($tVal, 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top 5 Highest Profit Margins -->
        <div class="col-12 col-lg-6">
            <div class="card pv-panel border-0 shadow-sm">
                <div class="card-header pv-panel-header d-flex align-items-center justify-content-between">
                    <div class="fw-bold text-light d-flex align-items-center gap-2">
                        <i class="bi bi-graph-up-arrow text-success"></i> Top 5 Highest Profit Margin Drivers
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table pv-table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th class="ps-4">Device</th>
                                    <th class="text-end">Unit Cost</th>
                                    <th class="text-end">Retail Price</th>
                                    <th class="text-end pe-4">Margin %</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topMarginItems as $mItem): 
                                    $uProfit = $mItem['price'] - $mItem['cost_price'];
                                    $mPct    = $mItem['price'] > 0 ? round(($uProfit / $mItem['price']) * 100, 1) : 0;
                                ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-light"><?= htmlspecialchars($mItem['name']) ?></div>
                                        <small class="text-secondary"><?= htmlspecialchars($mItem['brand']) ?></small>
                                    </td>
                                    <td class="text-end font-mono text-secondary">₱<?= number_format($mItem['cost_price'], 2) ?></td>
                                    <td class="text-end font-mono text-light">₱<?= number_format($mItem['price'], 2) ?></td>
                                    <td class="text-end pe-4">
                                        <span class="pv-margin-pill pv-margin-high">
                                            +<?= $mPct ?>% (+₱<?= number_format($uProfit, 2) ?>)
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
