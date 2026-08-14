<?php
// ============================================================
//  actions/stock_adjust.php — Quick Inventory Adjustment Handler
// ============================================================

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../config/auth.php';
requireLogin('../login.php');

$admin = getLoggedInAdmin();
$adminUsername = $admin['username'] ?? 'admin';

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
       || (isset($_GET['format']) && $_GET['format'] === 'json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $itemId     = isset($_POST['item_id']) ? (int)$_POST['item_id'] : 0;
    if ($itemId === 0 && isset($_POST['select_item_id'])) {
        $itemId = (int)$_POST['select_item_id'];
    }
    
    $actionType = trim($_POST['action_type'] ?? 'restock');
    $quantity   = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
    $notes      = trim($_POST['notes'] ?? '');
    $returnUrl  = trim($_POST['return_url'] ?? '../index.php');

    if ($itemId <= 0) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Please select a valid device.']);
            exit;
        }
        header('Location: ' . ($returnUrl ?: '../index.php') . '?error=invalid_item');
        exit;
    }

    try {
        // Fetch current item
        $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
        $stmt->execute([$itemId]);
        $item = $stmt->fetch();

        if (!$item) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Device not found.']);
                exit;
            }
            header('Location: ' . ($returnUrl ?: '../index.php') . '?error=item_not_found');
            exit;
        }

        $currentStock = (int)$item['stock_qty'];
        $qtyChange = 0;
        $resultingQty = $currentStock;

        if ($actionType === 'restock') {
            $qtyChange    = abs($quantity);
            $resultingQty = $currentStock + $qtyChange;
            if (empty($notes)) $notes = 'Standard inventory restock';
        } elseif ($actionType === 'sale') {
            $qtyChange    = -abs($quantity);
            $resultingQty = max(0, $currentStock + $qtyChange);
            if (empty($notes)) $notes = 'Unit sale / customer fulfillment';
        } elseif ($actionType === 'adjustment') {
            $resultingQty = max(0, (int)$quantity);
            $qtyChange    = $resultingQty - $currentStock;
            if (empty($notes)) $notes = 'Manual warehouse count adjustment';
        } else {
            $actionType = 'adjustment';
            $qtyChange = 0;
        }

        // Update items table
        $update = $pdo->prepare("UPDATE items SET stock_qty = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $update->execute([$resultingQty, $itemId]);

        // Insert stock log
        logStockMovement($pdo, $itemId, $adminUsername, $actionType, $qtyChange, $resultingQty, $notes);

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success'       => true,
                'message'       => 'Stock updated successfully.',
                'item_id'       => $itemId,
                'item_name'     => $item['name'],
                'previous_qty'  => $currentStock,
                'qty_change'    => $qtyChange,
                'resulting_qty' => $resultingQty,
                'min_stock'     => (int)$item['min_stock'],
                'status_class'  => ($resultingQty == 0) ? 'danger' : (($resultingQty <= $item['min_stock']) ? 'warning' : 'success')
            ]);
            exit;
        }

        // Standard redirect
        $target = $returnUrl ?: '../index.php';
        $sep = (strpos($target, '?') !== false) ? '&' : '?';
        header("Location: {$target}{$sep}msg=stock_updated&id={$itemId}");
        exit;

    } catch (PDOException $e) {
        error_log('Stock adjustment exception: ' . $e->getMessage());
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Database operation failed: ' . $e->getMessage()]);
            exit;
        }
        header('Location: ' . ($returnUrl ?: '../index.php') . '?error=db_error');
        exit;
    }
}

// Quick GET adjustment endpoint (for fast single-click +1 / -1 buttons)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id']) && isset($_GET['quick'])) {
    $itemId = (int)$_GET['id'];
    $mode   = $_GET['quick']; // 'plus' or 'minus'
    $return = $_GET['return'] ?? '../index.php';

    try {
        $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
        $stmt->execute([$itemId]);
        $item = $stmt->fetch();

        if ($item) {
            $current = (int)$item['stock_qty'];
            if ($mode === 'plus') {
                $newStock = $current + 1;
                $update = $pdo->prepare("UPDATE items SET stock_qty = ? WHERE id = ?");
                $update->execute([$newStock, $itemId]);
                logStockMovement($pdo, $itemId, $adminUsername, 'restock', 1, $newStock, 'Quick +1 stock restock');
            } elseif ($mode === 'minus' && $current > 0) {
                $newStock = $current - 1;
                $update = $pdo->prepare("UPDATE items SET stock_qty = ? WHERE id = ?");
                $update->execute([$newStock, $itemId]);
                logStockMovement($pdo, $itemId, $adminUsername, 'sale', -1, $newStock, 'Quick -1 unit sale');
            }
        }
    } catch (Exception $e) {
        error_log('Quick adjustment error: ' . $e->getMessage());
    }

    header('Location: ' . $return);
    exit;
}

header('Location: ../index.php');
exit;
