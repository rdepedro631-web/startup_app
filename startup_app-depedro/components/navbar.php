<?php
// ============================================================
//  components/navbar.php — Unified Fullstock Navigation Bar
// ============================================================

if (!isset($pdo)) {
    require_once __DIR__ . '/../config/database.php';
}
if (!function_exists('isLoggedIn')) {
    require_once __DIR__ . '/../config/auth.php';
}

$currentAdmin = getLoggedInAdmin();
$activePage   = $activePage ?? 'dashboard';
$rootPath     = $rootPath ?? './';

// Fetch low stock items for the live notification bell
$lowStockItems = getLowStockItems($pdo, 8);
$lowStockCount = getLowStockCount($pdo);
?>

<nav class="navbar navbar-expand-xl navbar-dark pv-navbar sticky-top">
    <div class="container-fluid px-3 px-lg-4">

        <!-- Brand -->
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= $rootPath ?>index.php">
            <span class="pv-brand-icon">
                <i class="bi bi-phone-fill"></i>
            </span>
            <div class="d-flex flex-column">
                <div class="d-flex align-items-center gap-2">
                    <span class="pv-brand-text">PhoneVault</span>
                    <span class="badge pv-nav-version d-none d-sm-inline-block">Fullstock</span>
                </div>
            </div>
        </a>

        <!-- Mobile Toggle Button -->
        <div class="d-flex align-items-center gap-2 d-xl-none">
            <!-- Mobile notification bell -->
            <a href="#lowStockModal" data-bs-toggle="modal" class="btn btn-sm pv-nav-icon-btn position-relative">
                <i class="bi bi-bell-fill"></i>
                <?php if ($lowStockCount > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-dark" style="font-size: 0.65rem;">
                        <?= $lowStockCount > 99 ? '99+' : $lowStockCount ?>
                    </span>
                <?php endif; ?>
            </a>

            <button class="navbar-toggler border-0 shadow-none p-1" type="button"
                    data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <!-- Collapsible Navigation -->
        <div class="collapse navbar-collapse" id="mainNav">
            
            <!-- Left Main Nav Links -->
            <ul class="navbar-nav me-auto mb-2 mb-xl-0 ms-xl-3 gap-1">
                
                <!-- 1. Dashboard / Inventory -->
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'dashboard') ? 'active' : '' ?>" href="<?= $rootPath ?>index.php">
                        <i class="bi bi-grid-1x2-fill me-1"></i> Dashboard
                    </a>
                </li>

                <!-- 2. Stock Movements & Audit Ledger -->
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'stock_logs') ? 'active' : '' ?>" href="<?= $rootPath ?>stock_logs.php">
                        <i class="bi bi-clock-history me-1"></i> Stock Ledger
                    </a>
                </li>

                <!-- 3. Financials & Analytics -->
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'analytics') ? 'active' : '' ?>" href="<?= $rootPath ?>analytics.php">
                        <i class="bi bi-graph-up-arrow me-1"></i> Analytics
                    </a>
                </li>

                <!-- 4. System Administrators -->
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'admins') ? 'active' : '' ?>" href="<?= $rootPath ?>admins.php">
                        <i class="bi bi-shield-lock-fill me-1"></i> Administrators
                    </a>
                </li>

                <!-- 5. Operations & Tools Dropdown -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= in_array($activePage, ['export', 'tools']) ? 'active' : '' ?>" 
                       href="#" id="toolsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-tools me-1"></i> Actions & Reports
                    </a>
                    <ul class="dropdown-menu pv-dropdown-menu shadow-lg border-0" aria-labelledby="toolsDropdown">
                        <li class="dropdown-header text-uppercase" style="font-size:0.68rem; letter-spacing:0.5px;">Export Data</li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 text-light" href="<?= $rootPath ?>actions/export_pdf.php" target="_blank">
                                <i class="bi bi-file-earmark-pdf-fill text-danger"></i> Export PDF Report
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 text-light" href="<?= $rootPath ?>actions/export_csv.php">
                                <i class="bi bi-file-earmark-spreadsheet-fill text-success"></i> Export CSV Spreadsheet
                            </a>
                        </li>
                        <li><hr class="dropdown-divider border-secondary opacity-25"></li>
                        <li class="dropdown-header text-uppercase" style="font-size:0.68rem; letter-spacing:0.5px;">Inventory Controls</li>
                        <li>
                            <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-light border-0 bg-transparent" 
                                    data-bs-toggle="modal" data-bs-target="#quickRestockModal">
                                <i class="bi bi-boxes text-primary"></i> Quick Stock Restock / Sale
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-light border-0 bg-transparent" 
                                    data-bs-toggle="modal" data-bs-target="#addDeviceModal">
                                <i class="bi bi-plus-circle-fill text-info"></i> Register New Device
                            </button>
                        </li>
                    </ul>
                </li>

            </ul>

            <!-- Right Side Controls -->
            <div class="d-flex flex-column flex-xl-row align-items-xl-center gap-2 gap-xl-3 mt-3 mt-xl-0">
                
                <!-- Quick Add Device Button -->
                <button type="button" class="btn btn-sm pv-btn-quick-add d-inline-flex align-items-center justify-content-center gap-2"
                        data-bs-toggle="modal" data-bs-target="#addDeviceModal">
                    <i class="bi bi-plus-lg"></i>
                    <span>Add Device</span>
                </button>

                <!-- Low Stock Notification Dropdown (Desktop) -->
                <div class="dropdown d-none d-xl-block">
                    <button class="btn pv-nav-icon-btn position-relative" type="button" id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false" title="Low Stock Alerts">
                        <i class="bi bi-bell-fill"></i>
                        <?php if ($lowStockCount > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-dark" style="font-size: 0.65rem;">
                                <?= $lowStockCount > 99 ? '99+' : $lowStockCount ?>
                            </span>
                        <?php endif; ?>
                    </button>
                    
                    <div class="dropdown-menu dropdown-menu-end pv-notif-menu shadow-lg border-0" aria-labelledby="notifDropdown">
                        <div class="pv-notif-header d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-exclamation-triangle-fill text-warning"></i>
                                <span class="fw-bold text-light" style="font-size:0.85rem;">Low Stock Alerts</span>
                            </div>
                            <span class="badge bg-warning bg-opacity-20 text-warning border border-warning border-opacity-25" style="font-size:0.7rem;">
                                <?= $lowStockCount ?> item<?= $lowStockCount !== 1 ? 's' : '' ?>
                            </span>
                        </div>

                        <div class="pv-notif-list">
                            <?php if ($lowStockCount === 0): ?>
                                <div class="p-3 text-center text-muted" style="font-size:0.8rem;">
                                    <i class="bi bi-check-circle text-success fs-5 d-block mb-1"></i>
                                    All inventory levels are healthy!
                                </div>
                            <?php else: ?>
                                <?php foreach ($lowStockItems as $lItem): ?>
                                    <div class="pv-notif-item d-flex align-items-center justify-content-between p-2 px-3 border-bottom border-secondary border-opacity-10">
                                        <div style="max-width: 200px;">
                                            <div class="text-light fw-semibold text-truncate" style="font-size:0.78rem;">
                                                <?= htmlspecialchars($lItem['name']) ?>
                                            </div>
                                            <div class="text-secondary" style="font-size:0.7rem;">
                                                SKU: <?= htmlspecialchars($lItem['sku'] ?? 'N/A') ?> &bull; 
                                                <span class="text-warning fw-bold"><?= $lItem['stock_qty'] ?> left</span> (Min: <?= $lItem['min_stock'] ?>)
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-xs btn-outline-primary py-1 px-2" style="font-size:0.7rem;"
                                                onclick="openQuickRestock(<?= $lItem['id'] ?>, '<?= htmlspecialchars(addslashes($lItem['name'])) ?>', <?= $lItem['stock_qty'] ?>)">
                                            Restock
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <?php if ($lowStockCount > 0): ?>
                        <div class="p-2 text-center bg-black bg-opacity-25">
                            <a href="<?= $rootPath ?>index.php?filter=low_stock" class="text-decoration-none text-info fw-semibold" style="font-size:0.74rem;">
                                View all <?= $lowStockCount ?> low stock items &rarr;
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- DB Status Badge -->
                <span class="badge pv-badge-online d-none d-xxl-inline-flex" title="MySQL InnoDB Database Active">
                    <span class="pv-status-dot"></span> DB Online
                </span>

                <!-- System Admin Profile Dropdown -->
                <div class="dropdown">
                    <button class="btn pv-admin-pill dropdown-toggle d-flex align-items-center gap-2 p-1 pe-2 pe-md-3 border-0 w-100" 
                            type="button" id="adminDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="pv-admin-avatar">
                            <i class="bi bi-person-fill-gear"></i>
                        </div>
                        <div class="d-flex flex-column text-start">
                            <span class="pv-admin-name"><?= htmlspecialchars($currentAdmin['full_name'] ?? 'System Admin') ?></span>
                            <span class="pv-admin-role"><?= htmlspecialchars($currentAdmin['role'] ?? 'Superadmin') ?></span>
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
                                <span>Privilege</span> <span class="badge bg-primary bg-opacity-25 text-primary border border-primary border-opacity-25"><?= htmlspecialchars($currentAdmin['role'] ?? 'Superadmin') ?></span>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider border-secondary opacity-25"></li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 text-light" href="<?= $rootPath ?>admins.php">
                                <i class="bi bi-person-gear text-info"></i> Admin & Profile Settings
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 text-light" href="<?= $rootPath ?>stock_logs.php">
                                <i class="bi bi-list-check text-warning"></i> Audit Log Ledger
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 text-light" href="<?= $rootPath ?>actions/export_pdf.php" target="_blank">
                                <i class="bi bi-file-earmark-pdf text-danger"></i> Export PDF Report
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 text-light" href="<?= $rootPath ?>actions/export_csv.php">
                                <i class="bi bi-file-earmark-spreadsheet text-success"></i> Export CSV Spreadsheet
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 text-light" href="javascript:location.reload()">
                                <i class="bi bi-arrow-clockwise text-primary"></i> Refresh Current View
                            </a>
                        </li>
                        <li><hr class="dropdown-divider border-secondary opacity-25"></li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 text-danger" href="<?= $rootPath ?>actions/logout.php">
                                <i class="bi bi-box-arrow-right"></i> Sign Out
                            </a>
                        </li>
                    </ul>
                </div>

            </div>

        </div>

    </div>
</nav>

<!-- ══════════════════════════════════════════════════════════
     GLOBAL MODAL: QUICK RESTOCK / STOCK ADJUSTMENT
══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="quickRestockModal" tabindex="-1" aria-labelledby="quickRestockModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content pv-modal-content border-0 shadow-lg">
            <div class="modal-header pv-panel-header border-bottom border-secondary border-opacity-25">
                <div class="d-flex align-items-center gap-2">
                    <div class="pv-brand-icon" style="width:28px;height:28px;font-size:0.8rem;">
                        <i class="bi bi-boxes"></i>
                    </div>
                    <h5 class="modal-title fw-bold text-light mb-0" id="quickRestockModalLabel" style="font-size:1.1rem;">Quick Stock Adjustment</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form method="POST" action="<?= $rootPath ?>actions/stock_adjust.php" id="quickRestockForm">
                <div class="modal-body p-4">
                    <input type="hidden" name="item_id" id="modal_item_id" value="">
                    <input type="hidden" name="return_url" value="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? '') ?>">

                    <!-- Target Item Selection (if not preselected) -->
                    <div class="mb-3" id="modal_item_select_wrapper">
                        <label for="modal_item_select" class="form-label pv-form-label">Select Device</label>
                        <select name="select_item_id" id="modal_item_select" class="form-select pv-input" onchange="onModalItemSelectChange(this)">
                            <option value="">-- Choose a device to adjust --</option>
                            <?php
                            $allStockItems = $pdo->query("SELECT id, name, brand, sku, stock_qty, min_stock FROM items ORDER BY name ASC")->fetchAll();
                            foreach ($allStockItems as $sItem):
                            ?>
                                <option value="<?= $sItem['id'] ?>" data-stock="<?= $sItem['stock_qty'] ?>" data-name="<?= htmlspecialchars($sItem['name']) ?>">
                                    <?= htmlspecialchars($sItem['name']) ?> (Current: <?= $sItem['stock_qty'] ?> units)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Selected Item Info Card -->
                    <div class="card pv-surface-card p-3 mb-3" id="modal_item_card" style="background: rgba(255,255,255,0.03); border: 1px solid var(--pv-border); border-radius: var(--pv-radius-sm);">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-secondary" style="font-size:0.72rem; text-transform:uppercase;">Selected Device</div>
                                <div class="fw-bold text-light" id="modal_display_name">Please choose a device</div>
                            </div>
                            <div class="text-end">
                                <div class="text-secondary" style="font-size:0.72rem; text-transform:uppercase;">Current Stock</div>
                                <div class="badge bg-primary fs-6 px-3 py-1" id="modal_display_stock">--</div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Type: Restock (+), Sale (-), or Direct Adjustment -->
                    <div class="mb-3">
                        <label class="form-label pv-form-label">Adjustment Type</label>
                        <div class="row g-2">
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="action_type" id="act_restock" value="restock" checked>
                                <label class="btn btn-outline-success w-100 py-2 d-flex flex-column align-items-center gap-1" for="act_restock" style="font-size:0.75rem;">
                                    <i class="bi bi-box-arrow-in-down fs-5"></i>
                                    <span>Restock (+)</span>
                                </label>
                            </div>
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="action_type" id="act_sale" value="sale">
                                <label class="btn btn-outline-danger w-100 py-2 d-flex flex-column align-items-center gap-1" for="act_sale" style="font-size:0.75rem;">
                                    <i class="bi bi-cart-check fs-5"></i>
                                    <span>Sale / Dispatch (-)</span>
                                </label>
                            </div>
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="action_type" id="act_adj" value="adjustment">
                                <label class="btn btn-outline-warning w-100 py-2 d-flex flex-column align-items-center gap-1" for="act_adj" style="font-size:0.75rem;">
                                    <i class="bi bi-sliders fs-5"></i>
                                    <span>Audit Set (=)</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Quantity Input -->
                    <div class="mb-3">
                        <label for="modal_qty" class="form-label pv-form-label" id="modal_qty_label">Units to Add</label>
                        <div class="input-group">
                            <button type="button" class="btn btn-outline-secondary" onclick="stepQty(-1)">-</button>
                            <input type="number" name="quantity" id="modal_qty" min="1" value="10" required class="form-control pv-input text-center fw-bold fs-5">
                            <button type="button" class="btn btn-outline-secondary" onclick="stepQty(1)">+</button>
                        </div>
                        <div class="form-text text-secondary" style="font-size:0.72rem;" id="modal_qty_help">
                            Adds this number of units to current inventory and creates an audit log entry.
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="mb-2">
                        <label for="modal_notes" class="form-label pv-form-label">Movement Notes / Reason</label>
                        <input type="text" name="notes" id="modal_notes" class="form-control pv-input" placeholder="e.g. Supplier PO #4092, Customer walk-in, Warehouse count audit">
                    </div>

                </div>

                <div class="modal-footer pv-panel-footer border-top border-secondary border-opacity-25 d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="submit_stock_adjust" class="btn btn-primary pv-btn-submit px-4">
                        <i class="bi bi-check2-circle me-1"></i> Apply Stock Adjustment
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════
     GLOBAL MODAL: ADD DEVICE (FULLSTOCK)
══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="addDeviceModal" tabindex="-1" aria-labelledby="addDeviceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content pv-modal-content border-0 shadow-lg">
            <div class="modal-header pv-panel-header border-bottom border-secondary border-opacity-25">
                <div class="d-flex align-items-center gap-2">
                    <div class="pv-brand-icon" style="width:28px;height:28px;font-size:0.8rem;">
                        <i class="bi bi-plus-circle-fill"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-light mb-0" id="addDeviceModalLabel" style="font-size:1.1rem;">Register New Device</h5>
                        <div class="text-secondary" style="font-size:0.72rem;">Add a new smartphone model to the fullstock catalog.</div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form method="POST" action="<?= $rootPath ?>index.php" id="modalAddDeviceForm" novalidate>
                <div class="modal-body p-4">
                    <input type="hidden" name="add_item" value="1">
                    
                    <div class="row g-3">
                        
                        <!-- Device Name -->
                        <div class="col-12 col-md-8">
                            <label for="m_name" class="form-label pv-form-label">
                                <i class="bi bi-phone me-1"></i> Device Model Name *
                            </label>
                            <input type="text" name="name" id="m_name" required class="form-control pv-input"
                                   placeholder="e.g., Apple iPhone 16 Pro Max 256GB" oninput="autoSuggestSKU()">
                            <div class="invalid-feedback">Please enter the device name.</div>
                        </div>

                        <!-- Brand -->
                        <div class="col-12 col-md-4">
                            <label for="m_brand" class="form-label pv-form-label">
                                <i class="bi bi-tag-fill me-1"></i> Brand *
                            </label>
                            <select name="brand" id="m_brand" required class="form-select pv-input" onchange="autoSuggestSKU()">
                                <option value="Apple">Apple</option>
                                <option value="Samsung" selected>Samsung</option>
                                <option value="Google">Google</option>
                                <option value="Xiaomi">Xiaomi</option>
                                <option value="OnePlus">OnePlus</option>
                                <option value="Realme">Realme</option>
                                <option value="Vivo">Vivo</option>
                                <option value="POCO">POCO</option>
                                <option value="Tecno">Tecno</option>
                                <option value="Infinix">Infinix</option>
                                <option value="Huawei">Huawei</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <!-- SKU -->
                        <div class="col-12 col-md-4">
                            <label for="m_sku" class="form-label pv-form-label">
                                <i class="bi bi-upc-scan me-1"></i> SKU Code
                            </label>
                            <input type="text" name="sku" id="m_sku" class="form-control pv-input" placeholder="e.g., PV-SAM-S24U">
                            <div class="form-text text-secondary" style="font-size:0.7rem;">Stock keeping unit / Barcode identifier</div>
                        </div>

                        <!-- Cost Price -->
                        <div class="col-12 col-md-4">
                            <label for="m_cost_price" class="form-label pv-form-label">
                                <i class="bi bi-cash-stack me-1"></i> Cost / Wholesale Price (₱) *
                            </label>
                            <div class="input-group">
                                <span class="input-group-text pv-input-addon">₱</span>
                                <input type="number" step="0.01" min="0" name="cost_price" id="m_cost_price" required class="form-control pv-input" placeholder="0.00" oninput="calcProfitMargin()">
                            </div>
                        </div>

                        <!-- Selling Price -->
                        <div class="col-12 col-md-4">
                            <label for="m_price" class="form-label pv-form-label">
                                <i class="bi bi-tag me-1"></i> Selling Retail Price (₱) *
                            </label>
                            <div class="input-group">
                                <span class="input-group-text pv-input-addon">₱</span>
                                <input type="number" step="0.01" min="0" name="price" id="m_price" required class="form-control pv-input" placeholder="0.00" oninput="calcProfitMargin()">
                            </div>
                        </div>

                        <!-- Calculated Margin Preview -->
                        <div class="col-12">
                            <div class="p-2 px-3 rounded d-flex align-items-center justify-content-between" style="background: rgba(108,99,255,0.08); border: 1px dashed rgba(108,99,255,0.3); font-size:0.78rem;">
                                <div class="text-secondary">
                                    <i class="bi bi-calculator me-1 text-primary"></i> Projected Unit Profit & Margin:
                                </div>
                                <div class="fw-bold text-light" id="m_margin_preview">
                                    ₱0.00 (0.0% margin)
                                </div>
                            </div>
                        </div>

                        <!-- Initial Stock Qty -->
                        <div class="col-12 col-md-6">
                            <label for="m_stock_qty" class="form-label pv-form-label">
                                <i class="bi bi-boxes me-1"></i> Initial In-Stock Units *
                            </label>
                            <input type="number" min="0" name="stock_qty" id="m_stock_qty" value="10" required class="form-control pv-input" placeholder="10">
                            <div class="form-text text-secondary" style="font-size:0.7rem;">Initial quantity in warehouse</div>
                        </div>

                        <!-- Min Stock Alert Threshold -->
                        <div class="col-12 col-md-6">
                            <label for="m_min_stock" class="form-label pv-form-label">
                                <i class="bi bi-exclamation-circle me-1"></i> Low Stock Alert Threshold *
                            </label>
                            <input type="number" min="1" name="min_stock" id="m_min_stock" value="5" required class="form-control pv-input" placeholder="5">
                            <div class="form-text text-secondary" style="font-size:0.7rem;">Triggers low-stock warning when reached</div>
                        </div>

                        <!-- Description -->
                        <div class="col-12">
                            <label for="m_description" class="form-label pv-form-label">
                                <i class="bi bi-card-text me-1"></i> Specifications & Features
                            </label>
                            <textarea name="description" id="m_description" rows="3" class="form-control pv-input"
                                      placeholder="e.g., Snapdragon 8 Gen 3, 200MP Camera, 12GB RAM, 512GB Storage, 5000mAh Battery..."></textarea>
                        </div>

                    </div>
                </div>

                <div class="modal-footer pv-panel-footer border-top border-secondary border-opacity-25 d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary pv-btn-submit px-4">
                        <i class="bi bi-plus-lg me-1"></i> Save Fullstock Device
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<!-- Mobile Low Stock Modal -->
<div class="modal fade" id="lowStockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content pv-modal-content border-0 shadow-lg">
            <div class="modal-header pv-panel-header">
                <h5 class="modal-title fw-bold text-warning mb-0">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>Low Stock Items (<?= $lowStockCount ?>)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <?php if ($lowStockCount === 0): ?>
                    <div class="p-4 text-center text-muted">All stock levels healthy!</div>
                <?php else: ?>
                    <div class="list-group list-group-flush bg-transparent">
                        <?php foreach ($lowStockItems as $lItem): ?>
                            <div class="list-group-item bg-transparent text-light border-secondary border-opacity-20 d-flex align-items-center justify-content-between p-3">
                                <div>
                                    <div class="fw-bold"><?= htmlspecialchars($lItem['name']) ?></div>
                                    <small class="text-warning"><?= $lItem['stock_qty'] ?> units remaining (Min: <?= $lItem['min_stock'] ?>)</small>
                                </div>
                                <button type="button" class="btn btn-sm btn-primary" data-bs-dismiss="modal"
                                        onclick="openQuickRestock(<?= $lItem['id'] ?>, '<?= htmlspecialchars(addslashes($lItem['name'])) ?>', <?= $lItem['stock_qty'] ?>)">
                                    Restock
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// JavaScript helpers for global navbar modals
function openQuickRestock(itemId, itemName, currentStock) {
    const modalEl = document.getElementById('quickRestockModal');
    if (!modalEl) return;
    
    document.getElementById('modal_item_id').value = itemId;
    document.getElementById('modal_display_name').textContent = itemName;
    document.getElementById('modal_display_stock').textContent = currentStock + ' units';
    
    // Hide item selector if item is preselected
    const selWrapper = document.getElementById('modal_item_select_wrapper');
    if (selWrapper) selWrapper.style.display = 'none';
    
    const bsModal = new bootstrap.Modal(modalEl);
    bsModal.show();
}

function onModalItemSelectChange(select) {
    const opt = select.options[select.selectedIndex];
    if (!opt || !opt.value) {
        document.getElementById('modal_item_id').value = '';
        document.getElementById('modal_display_name').textContent = 'Please choose a device';
        document.getElementById('modal_display_stock').textContent = '--';
        return;
    }
    document.getElementById('modal_item_id').value = opt.value;
    document.getElementById('modal_display_name').textContent = opt.getAttribute('data-name');
    document.getElementById('modal_display_stock').textContent = opt.getAttribute('data-stock') + ' units';
}

function stepQty(delta) {
    const input = document.getElementById('modal_qty');
    let val = parseInt(input.value || 0, 10) + delta;
    if (val < 1) val = 1;
    input.value = val;
}

// Update radio action behavior
document.addEventListener('DOMContentLoaded', () => {
    const radios = document.querySelectorAll('input[name="action_type"]');
    radios.forEach(r => {
        r.addEventListener('change', () => {
            const lbl = document.getElementById('modal_qty_label');
            const hlp = document.getElementById('modal_qty_help');
            if (r.value === 'restock') {
                lbl.textContent = 'Units to Add (+)';
                hlp.textContent = 'Adds this number of units to current inventory.';
            } else if (r.value === 'sale') {
                lbl.textContent = 'Units to Deduct (-)';
                hlp.textContent = 'Subtracts this number of units from current inventory.';
            } else {
                lbl.textContent = 'New Exact Count (=)';
                hlp.textContent = 'Sets total inventory count to this exact value.';
            }
        });
    });
});

// Auto-suggest SKU
function autoSuggestSKU() {
    const brand = document.getElementById('m_brand')?.value || 'GEN';
    const name  = document.getElementById('m_name')?.value || '';
    const skuInput = document.getElementById('m_sku');
    if (!skuInput || skuInput.value.trim() !== '') return;
    
    const brandCode = brand.substring(0, 3).toUpperCase();
    const cleanName = name.replace(/[^a-zA-Z0-9]/g, '').substring(0, 6).toUpperCase();
    if (cleanName) {
        skuInput.placeholder = `PV-${brandCode}-${cleanName}`;
    }
}

// Calculate profit margin in add device modal
function calcProfitMargin() {
    const cost = parseFloat(document.getElementById('m_cost_price')?.value || 0);
    const price = parseFloat(document.getElementById('m_price')?.value || 0);
    const preview = document.getElementById('m_margin_preview');
    if (!preview) return;

    if (price > 0 && cost >= 0) {
        const profit = price - cost;
        const marginPct = ((profit / price) * 100).toFixed(1);
        const color = profit >= 0 ? 'text-success' : 'text-danger';
        preview.innerHTML = `<span class="${color}">₱${profit.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} (${marginPct}% margin)</span>`;
    } else {
        preview.textContent = '₱0.00 (0.0% margin)';
    }
}
</script>
