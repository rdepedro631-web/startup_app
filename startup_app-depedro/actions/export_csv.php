<?php
// ============================================================
//  actions/export_csv.php — Export Fullstock Data to CSV
// ============================================================

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../config/auth.php';
requireLogin('../login.php');

$stmt = $pdo->query("SELECT * FROM items ORDER BY brand ASC, name ASC");
$items = $stmt->fetchAll();

$filename = 'phonevault_fullstock_inventory_' . date('Y-m-d_His') . '.csv';

// Send CSV download headers
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// Output UTF-8 BOM for Microsoft Excel compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// CSV Header Row
fputcsv($output, [
    'Item ID',
    'Device Name',
    'Brand',
    'SKU',
    'Cost Price (PHP)',
    'Selling Price (PHP)',
    'Unit Profit (PHP)',
    'Margin (%)',
    'Stock Qty',
    'Min Stock Alert',
    'Stock Status',
    'Total Cost Value (PHP)',
    'Total Retail Value (PHP)',
    'Specifications / Description',
    'Date Added',
    'Last Updated'
]);

foreach ($items as $item) {
    $cost       = (float)($item['cost_price'] ?? 0);
    $price      = (float)($item['price'] ?? 0);
    $stock      = (int)($item['stock_qty'] ?? 0);
    $minStock   = (int)($item['min_stock'] ?? 5);
    $unitProfit = $price - $cost;
    $marginPct  = $price > 0 ? round(($unitProfit / $price) * 100, 2) : 0;
    
    $totalCostValuation   = $cost * $stock;
    $totalRetailValuation = $price * $stock;
    
    $status = 'In Stock';
    if ($stock == 0) {
        $status = 'Out of Stock';
    } elseif ($stock <= $minStock) {
        $status = 'Low Stock Alert';
    }

    fputcsv($output, [
        $item['id'],
        $item['name'],
        $item['brand'] ?? 'Other',
        $item['sku'] ?? 'N/A',
        number_format($cost, 2, '.', ''),
        number_format($price, 2, '.', ''),
        number_format($unitProfit, 2, '.', ''),
        $marginPct . '%',
        $stock,
        $minStock,
        $status,
        number_format($totalCostValuation, 2, '.', ''),
        number_format($totalRetailValuation, 2, '.', ''),
        $item['description'] ?? '',
        $item['created_at'],
        $item['updated_at'] ?? $item['created_at']
    ]);
}

fclose($output);
exit;
