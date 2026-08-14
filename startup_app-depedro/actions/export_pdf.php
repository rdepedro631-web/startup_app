<?php
// ============================================================
//  actions/export_pdf.php — Executive Fullstock Printable Report
// ============================================================

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../config/auth.php';
requireLogin('../login.php');

$admin = getLoggedInAdmin();

// Fetch Items
$stmt = $pdo->query('SELECT * FROM items ORDER BY brand ASC, name ASC');
$items = $stmt->fetchAll();

// KPIs
$totalModels = count($items);
$totalUnits  = array_sum(array_column($items, 'stock_qty'));
$totalCostVal = 0;
$totalRetailVal = 0;
$lowStockCount = 0;

foreach ($items as $it) {
    $qty = (int)$it['stock_qty'];
    $cost = (float)$it['cost_price'];
    $price = (float)$it['price'];
    $min = (int)$it['min_stock'];

    $totalCostVal += ($cost * $qty);
    $totalRetailVal += ($price * $qty);
    if ($qty <= $min) {
        $lowStockCount++;
    }
}
$unrealizedProfit = $totalRetailVal - $totalCostVal;
$overallMargin = $totalRetailVal > 0 ? ($unrealizedProfit / $totalRetailVal) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PhoneVault — Fullstock Inventory Audit Report (<?= date('Y-m-d') ?>)</title>
    <!-- Tailwind CSS for crisp print styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .page-break { page-break-after: always; }
        }
        body { font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
    </style>
</head>
<body class="bg-slate-50 p-6 text-slate-800 antialiased">

    <!-- Screen Control Bar -->
    <div class="no-print max-w-5xl mx-auto mb-6 bg-slate-900 text-white p-4 rounded-xl shadow-lg flex flex-wrap justify-between items-center gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="bg-indigo-500 text-white font-black text-xs px-2 py-1 rounded">PhoneVault</span>
                <h1 class="text-base font-bold">Executive Fullstock Inventory PDF Report</h1>
            </div>
            <p class="text-xs text-slate-400 mt-1">Generated for System Administrator (<?= htmlspecialchars($admin['full_name'] ?? 'Admin') ?>)</p>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="window.print()" class="bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                Print / Save PDF
            </button>
            <a href="../index.php" class="bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold px-4 py-2 rounded-lg transition">
                &larr; Return to Dashboard
            </a>
        </div>
    </div>

    <!-- Official Document Container -->
    <div class="max-w-5xl mx-auto bg-white border border-slate-200 p-8 sm:p-10 rounded-2xl shadow-sm">
        
        <!-- Header -->
        <div class="flex justify-between items-start border-b-2 border-slate-900 pb-6 mb-6">
            <div>
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-indigo-600 text-white rounded-lg flex items-center justify-center font-bold text-lg">PV</div>
                    <span class="text-2xl font-black tracking-tight text-slate-900">PhoneVault Enterprise</span>
                </div>
                <p class="text-xs font-semibold uppercase tracking-widest text-indigo-600 mt-1">Fullstock Smartphone Inventory & Valuation Audit</p>
            </div>
            <div class="text-right text-xs text-slate-500 space-y-1">
                <p><span class="font-bold text-slate-800">Generated:</span> <?= date('F d, Y &bull; h:i A') ?></p>
                <p><span class="font-bold text-slate-800">Auditor:</span> <?= htmlspecialchars($admin['full_name'] ?? 'Admin') ?> (@<?= htmlspecialchars($admin['username'] ?? 'admin') ?>)</p>
                <p><span class="font-bold text-slate-800">Status:</span> <span class="text-emerald-600 font-semibold">Active &bull; Live DB</span></p>
            </div>
        </div>

        <!-- Summary KPI Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 bg-slate-50 rounded-xl border border-slate-200 mb-6 text-center text-xs">
            <div class="p-2 border-r border-slate-200 last:border-0">
                <div class="text-slate-500 font-medium uppercase text-[10px]">Catalog Models</div>
                <div class="text-lg font-black text-slate-900 mt-0.5"><?= number_format($totalModels) ?></div>
                <div class="text-[10px] text-slate-500"><?= number_format($totalUnits) ?> total physical units</div>
            </div>
            <div class="p-2 border-r border-slate-200 last:border-0">
                <div class="text-slate-500 font-medium uppercase text-[10px]">Total Cost Valuation</div>
                <div class="text-lg font-black text-slate-800 mt-0.5">₱<?= number_format($totalCostVal, 2) ?></div>
                <div class="text-[10px] text-slate-500">Warehouse acquisition</div>
            </div>
            <div class="p-2 border-r border-slate-200 last:border-0">
                <div class="text-slate-500 font-medium uppercase text-[10px]">Total Retail Valuation</div>
                <div class="text-lg font-black text-indigo-700 mt-0.5">₱<?= number_format($totalRetailVal, 2) ?></div>
                <div class="text-[10px] text-emerald-600 font-semibold">+₱<?= number_format($unrealizedProfit, 2) ?> profit</div>
            </div>
            <div class="p-2">
                <div class="text-slate-500 font-medium uppercase text-[10px]">Stock Health Status</div>
                <div class="text-lg font-black <?= $lowStockCount > 0 ? 'text-amber-600' : 'text-emerald-600' ?> mt-0.5">
                    <?= $lowStockCount ?> Low / Alert
                </div>
                <div class="text-[10px] text-slate-500"><?= number_format($overallMargin, 1) ?>% avg margin</div>
            </div>
        </div>

        <!-- Fullstock Inventory Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-[11px]">
                <thead>
                    <tr class="border-b-2 border-slate-800 bg-slate-100 text-slate-900 uppercase font-bold text-[10px] tracking-wider">
                        <th class="py-2.5 px-3">#</th>
                        <th class="py-2.5 px-3">SKU</th>
                        <th class="py-2.5 px-3">Brand & Model Name</th>
                        <th class="py-2.5 px-3 text-center">In-Stock</th>
                        <th class="py-2.5 px-3 text-right">Cost Price</th>
                        <th class="py-2.5 px-3 text-right">Retail Price</th>
                        <th class="py-2.5 px-3 text-right">Unit Margin</th>
                        <th class="py-2.5 px-3 text-right">Total Valuation</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-400 italic">No devices found in catalog.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $idx => $it): 
                            $cost = (float)$it['cost_price'];
                            $price = (float)$it['price'];
                            $qty = (int)$it['stock_qty'];
                            $min = (int)$it['min_stock'];
                            $profit = $price - $cost;
                            $margin = $price > 0 ? ($profit / $price) * 100 : 0;
                            $rowValuation = $price * $qty;
                            
                            $statusClass = 'bg-emerald-100 text-emerald-800';
                            $statusLabel = 'In Stock';
                            if ($qty == 0) {
                                $statusClass = 'bg-rose-100 text-rose-800';
                                $statusLabel = 'Out of Stock';
                            } elseif ($qty <= $min) {
                                $statusClass = 'bg-amber-100 text-amber-800';
                                $statusLabel = 'Low (' . $qty . '/' . $min . ')';
                            }
                        ?>
                        <tr class="hover:bg-slate-50 <?= $qty <= $min ? 'bg-amber-50/50' : '' ?>">
                            <td class="py-2 px-3 text-slate-400 font-mono"><?= $idx + 1 ?></td>
                            <td class="py-2 px-3 font-mono font-semibold text-slate-700 text-[10px]"><?= htmlspecialchars($it['sku'] ?? 'PV-' . $it['id']) ?></td>
                            <td class="py-2 px-3">
                                <span class="font-bold text-slate-900"><?= htmlspecialchars($it['name']) ?></span>
                                <span class="ml-1 text-[9px] bg-slate-200 text-slate-700 px-1.5 py-0.5 rounded font-semibold uppercase"><?= htmlspecialchars($it['brand'] ?? 'Device') ?></span>
                            </td>
                            <td class="py-2 px-3 text-center font-bold text-slate-800"><?= $qty ?></td>
                            <td class="py-2 px-3 text-right font-mono text-slate-600">₱<?= number_format($cost, 2) ?></td>
                            <td class="py-2 px-3 text-right font-mono font-bold text-slate-900">₱<?= number_format($price, 2) ?></td>
                            <td class="py-2 px-3 text-right font-mono text-emerald-700">
                                +₱<?= number_format($profit, 2) ?>
                                <span class="text-[9px] text-slate-500 block"><?= number_format($margin, 1) ?>%</span>
                            </td>
                            <td class="py-2 px-3 text-right font-mono font-bold text-indigo-700">₱<?= number_format($rowValuation, 2) ?></td>
                            <td class="py-2 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider <?= $statusClass ?>">
                                    <?= $statusLabel ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-slate-900 bg-slate-100 font-bold text-[11px] text-slate-900">
                        <td colspan="3" class="py-3 px-3">CATALOG TOTALS (<?= $totalModels ?> Models)</td>
                        <td class="py-3 px-3 text-center"><?= number_format($totalUnits) ?> Units</td>
                        <td class="py-3 px-3 text-right font-mono">--</td>
                        <td class="py-3 px-3 text-right font-mono">--</td>
                        <td class="py-3 px-3 text-right font-mono text-emerald-700">+₱<?= number_format($unrealizedProfit, 2) ?></td>
                        <td class="py-3 px-3 text-right font-mono text-indigo-800">₱<?= number_format($totalRetailVal, 2) ?></td>
                        <td class="py-3 px-3 text-center">--</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Footer Audit Note -->
        <div class="mt-8 pt-4 border-t border-slate-200 flex flex-wrap justify-between items-center text-[10px] text-slate-400">
            <div>PhoneVault Enterprise Fullstock Inventory Management System &bull; Confidential & Internal Use Only</div>
            <div>Report Ref: PV-AUD-<?= date('Ymd-His') ?></div>
        </div>

    </div>

    <!-- Print dialog trigger script -->
    <script>
        window.addEventListener('load', () => {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('auto') === '1' || urlParams.get('print') === '1') {
                window.print();
            }
        });
    </script>
</body>
</html>
