<?php
// ============================================================
//  actions/edit.php — Edit Fullstock Device Information
// ============================================================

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

$id   = (int)$_GET['id'];
$stmt = $pdo->prepare('SELECT * FROM items WHERE id = ?');
$stmt->execute([$id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    header('Location: ../index.php');
    exit;
}

$errorMsg   = '';
$successMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $brand       = trim($_POST['brand'] ?? 'Other');
    $sku         = trim($_POST['sku'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $costPrice   = (float)($_POST['cost_price'] ?? 0);
    $price       = (float)($_POST['price'] ?? 0);
    $newStock    = (int)($_POST['stock_qty'] ?? 0);
    $minStock    = (int)($_POST['min_stock'] ?? 5);

    if (empty($name)) {
        $errorMsg = 'Device model name is required.';
    } else {
        try {
            $prevStock = (int)$item['stock_qty'];

            $stmt = $pdo->prepare('
                UPDATE items 
                SET name = ?, brand = ?, sku = ?, description = ?, cost_price = ?, price = ?, stock_qty = ?, min_stock = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ');
            $stmt->execute([$name, $brand, $sku, $description, $costPrice, $price, $newStock, $minStock, $id]);

            // If stock changed, record movement log
            if ($newStock !== $prevStock) {
                $diff = $newStock - $prevStock;
                $action = $diff > 0 ? 'restock' : 'adjustment';
                logStockMovement(
                    $pdo,
                    $id,
                    $currentAdmin['username'] ?? 'admin',
                    $action,
                    $diff,
                    $newStock,
                    "Stock updated via device edit (was {$prevStock}, now {$newStock})"
                );
            }

            header('Location: ../index.php?msg=device_updated');
            exit;
        } catch (PDOException $e) {
            $errorMsg = 'Database error: ' . $e->getMessage();
        }
    }
}

$rootPath   = '../';
$activePage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Edit fullstock device details in PhoneVault.">
    <title>Edit Device: <?= htmlspecialchars($item['name']) ?> — PhoneVault</title>

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Styles -->
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<!-- Unified Navigation Bar -->
<?php include __DIR__ . '/../components/navbar.php'; ?>

<!-- Main Container -->
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8 col-xl-7">

            <div class="card pv-panel border-0 shadow-lg animate-fade-in">

                <!-- Card Header -->
                <div class="card-header pv-panel-header d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <a href="../index.php" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
                            <i class="bi bi-arrow-left"></i> Back to Inventory
                        </a>
                        <span class="badge bg-primary bg-opacity-20 text-primary border border-primary border-opacity-25 px-2 py-1">
                            ID #<?= $item['id'] ?>
                        </span>
                        <?php if (!empty($item['sku'])): ?>
                            <span class="badge bg-secondary bg-opacity-25 text-secondary border border-secondary border-opacity-25">
                                <?= htmlspecialchars($item['sku']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-success" 
                                onclick="openQuickRestock(<?= $item['id'] ?>, '<?= htmlspecialchars(addslashes($item['name'])) ?>', <?= $item['stock_qty'] ?>)">
                            <i class="bi bi-plus-slash-minus me-1"></i> Quick Adjust
                        </button>
                    </div>
                </div>

                <div class="card-body p-4">
                    
                    <div class="mb-4">
                        <h1 class="pv-page-title mb-1" style="font-size:1.4rem;">Edit Fullstock Device</h1>
                        <p class="pv-card-sub mb-0">Update hardware specifications, inventory counts, and pricing tier.</p>
                    </div>

                    <?php if (!empty($errorMsg)): ?>
                        <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <div><?= htmlspecialchars($errorMsg) ?></div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="editFullstockForm" novalidate>
                        
                        <div class="row g-3">

                            <!-- Device Name -->
                            <div class="col-12 col-md-8">
                                <label for="edit_name" class="form-label pv-form-label">
                                    <i class="bi bi-phone me-1"></i> Device Model Name *
                                </label>
                                <input type="text" name="name" id="edit_name" required class="form-control pv-input"
                                       value="<?= htmlspecialchars($item['name']) ?>">
                                <div class="invalid-feedback">Please enter the device name.</div>
                            </div>

                            <!-- Brand -->
                            <div class="col-12 col-md-4">
                                <label for="edit_brand" class="form-label pv-form-label">
                                    <i class="bi bi-tag-fill me-1"></i> Brand *
                                </label>
                                <select name="brand" id="edit_brand" required class="form-select pv-input">
                                    <?php 
                                    $brands = ['Apple', 'Samsung', 'Google', 'Xiaomi', 'OnePlus', 'Realme', 'Vivo', 'POCO', 'Tecno', 'Infinix', 'Huawei', 'Other'];
                                    foreach ($brands as $b):
                                    ?>
                                        <option value="<?= $b ?>" <?= ($item['brand'] === $b) ? 'selected' : '' ?>><?= $b ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- SKU -->
                            <div class="col-12 col-md-4">
                                <label for="edit_sku" class="form-label pv-form-label">
                                    <i class="bi bi-upc-scan me-1"></i> SKU Code
                                </label>
                                <input type="text" name="sku" id="edit_sku" class="form-control pv-input"
                                       value="<?= htmlspecialchars($item['sku'] ?? '') ?>">
                            </div>

                            <!-- Cost Price -->
                            <div class="col-12 col-md-4">
                                <label for="edit_cost_price" class="form-label pv-form-label">
                                    <i class="bi bi-cash-stack me-1"></i> Cost Price (₱)
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text pv-input-addon">₱</span>
                                    <input type="number" step="0.01" min="0" name="cost_price" id="edit_cost_price" required class="form-control pv-input"
                                           value="<?= htmlspecialchars($item['cost_price'] ?? '0.00') ?>" oninput="recalcMargin()">
                                </div>
                            </div>

                            <!-- Selling Price -->
                            <div class="col-12 col-md-4">
                                <label for="edit_price" class="form-label pv-form-label">
                                    <i class="bi bi-tag me-1"></i> Selling Retail Price (₱) *
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text pv-input-addon">₱</span>
                                    <input type="number" step="0.01" min="0" name="price" id="edit_price" required class="form-control pv-input"
                                           value="<?= htmlspecialchars($item['price']) ?>" oninput="recalcMargin()">
                                </div>
                            </div>

                            <!-- Financial Margin Calculated Box -->
                            <div class="col-12">
                                <div class="p-3 rounded d-flex align-items-center justify-content-between" style="background: rgba(108,99,255,0.08); border: 1px dashed rgba(108,99,255,0.3);">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-graph-up text-primary fs-5"></i>
                                        <div>
                                            <div class="text-secondary" style="font-size:0.7rem; text-transform:uppercase;">Unit Margin & Profit</div>
                                            <div class="fw-bold text-light" id="edit_margin_text">Calculating...</div>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="text-secondary" style="font-size:0.7rem; text-transform:uppercase;">Total Asset Value</div>
                                        <div class="fw-bold text-info" id="edit_total_asset_text">--</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Stock Qty -->
                            <div class="col-12 col-md-6">
                                <label for="edit_stock_qty" class="form-label pv-form-label">
                                    <i class="bi bi-boxes me-1"></i> Current Stock Units *
                                </label>
                                <div class="input-group">
                                    <input type="number" min="0" name="stock_qty" id="edit_stock_qty" required class="form-control pv-input fw-bold fs-5 text-center"
                                           value="<?= (int)$item['stock_qty'] ?>" oninput="recalcMargin()">
                                </div>
                                <div class="form-text text-secondary" style="font-size:0.7rem;">
                                    Changing this value will automatically generate an audit log record.
                                </div>
                            </div>

                            <!-- Min Stock Alert -->
                            <div class="col-12 col-md-6">
                                <label for="edit_min_stock" class="form-label pv-form-label">
                                    <i class="bi bi-exclamation-circle me-1"></i> Low Stock Threshold *
                                </label>
                                <input type="number" min="1" name="min_stock" id="edit_min_stock" required class="form-control pv-input fw-bold fs-5 text-center"
                                       value="<?= (int)($item['min_stock'] ?? 5) ?>">
                                <div class="form-text text-secondary" style="font-size:0.7rem;">
                                    Threshold for low inventory alert warnings.
                                </div>
                            </div>

                            <!-- Description -->
                            <div class="col-12">
                                <label for="edit_description" class="form-label pv-form-label">
                                    <i class="bi bi-card-text me-1"></i> Specifications, Features & Notes
                                </label>
                                <textarea name="description" id="edit_description" rows="4" class="form-control pv-input"
                                          placeholder="Specs, features, warranty, condition notes..."><?= htmlspecialchars($item['description'] ?? '') ?></textarea>
                            </div>

                        </div>

                        <hr class="my-4 border-secondary opacity-25">

                        <!-- Action Buttons -->
                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3">
                            <a href="../actions/delete.php?id=<?= $item['id'] ?>" 
                               onclick="return confirm('Delete <?= htmlspecialchars(addslashes($item['name'])) ?> permanently from catalog? This cannot be undone.')"
                               class="btn btn-outline-danger w-100 w-sm-auto">
                                <i class="bi bi-trash3-fill me-1"></i> Delete Device
                            </a>

                            <div class="d-flex gap-2 w-100 w-sm-auto justify-content-end">
                                <a href="../index.php" class="btn btn-outline-secondary">
                                    Cancel
                                </a>
                                <button type="submit" class="btn btn-primary pv-btn-submit px-4">
                                    <i class="bi bi-floppy-fill me-1"></i> Save Fullstock Changes
                                </button>
                            </div>
                        </div>

                    </form>

                </div>

            </div><!-- /card -->

        </div>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
function recalcMargin() {
    const cost  = parseFloat(document.getElementById('edit_cost_price')?.value || 0);
    const price = parseFloat(document.getElementById('edit_price')?.value || 0);
    const qty   = parseInt(document.getElementById('edit_stock_qty')?.value || 0, 10);
    
    const marginEl = document.getElementById('edit_margin_text');
    const assetEl  = document.getElementById('edit_total_asset_text');
    
    if (price > 0) {
        const profit = price - cost;
        const pct = ((profit / price) * 100).toFixed(1);
        const color = profit >= 0 ? 'text-success' : 'text-danger';
        marginEl.innerHTML = `<span class="${color}">+₱${profit.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2})} (${pct}% margin)</span>`;
    } else {
        marginEl.textContent = '₱0.00 (0.0% margin)';
    }

    const totalAsset = price * qty;
    assetEl.textContent = '₱' + totalAsset.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
}

// Recalculate on page load
document.addEventListener('DOMContentLoaded', recalcMargin);

// Form Validation
(() => {
    const form = document.getElementById('editFullstockForm');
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
