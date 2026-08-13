<?php
// 1. Force Error Visibility
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. Database Connection & Authentication
require_once __DIR__ . '/../config/auth.php';
requireLogin('../login.php');

// 3. Fetch Items
$stmt = $pdo->query('SELECT * FROM items ORDER BY created_at DESC');
$items = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Startup Inventory Report - PDF</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Force page printing settings */
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; }
        }
    </style>
</head>
<body class="bg-white p-8 text-slate-800 font-sans">

    <!-- Control Header for User -->
    <div class="no-print mb-8 pb-4 border-b border-slate-200 flex justify-between items-center">
        <div>
            <h1 class="text-xl font-bold">PDF Report Generator</h1>
            <p class="text-xs text-slate-500">Your browser PDF window will automatically trigger below.</p>
        </div>
        <div class="space-x-3">
            <button onclick="window.print()" class="bg-indigo-600 text-white text-xs font-semibold px-4 py-2 rounded-lg hover:bg-indigo-700">
                Save / Print PDF
            </button>
            <a href="../index.php" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                ← Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Official Printable Report Content -->
    <div class="max-w-4xl mx-auto border border-slate-200 p-8 rounded-xl shadow-sm">
        
        <header class="flex justify-between items-start border-b border-slate-200 pb-6 mb-6">
            <div>
                <h1 class="text-2xl font-black text-slate-900 uppercase tracking-tight">System Inventory Report</h1>
                <p class="text-xs text-slate-500 mt-1">Startup Core Operational Log</p>
            </div>
            <div class="text-right text-xs text-slate-500">
                <p><span class="font-bold text-slate-700">Generated:</span> <?= date('Y-m-d H:i:s') ?></p>
                <p><span class="font-bold text-slate-700">Total Records:</span> <?= count($items) ?></p>
            </div>
        </header>

        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="border-b-2 border-slate-800 text-slate-900 uppercase font-bold">
                    <th class="py-3 px-2"># ID</th>
                    <th class="py-3 px-2">Item Name</th>
                    <th class="py-3 px-2">Description</th>
                    <th class="py-3 px-2 text-right">Unit Price</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php if (empty($items)): ?>
                    <tr>
                        <td colspan="4" class="py-6 text-center text-slate-400 italic">No inventory records found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td class="py-3 px-2 font-mono text-slate-500"><?= $item['id'] ?></td>
                        <td class="py-3 px-2 font-bold text-slate-900"><?= htmlspecialchars($item['name']) ?></td>
                        <td class="py-3 px-2 text-slate-600 max-w-xs"><?= htmlspecialchars($item['description']) ?></td>
                        <td class="py-3 px-2 text-right font-bold text-slate-900">₱<?= number_format($item['price'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <footer class="mt-12 pt-4 border-t border-slate-200 text-center text-[10px] text-slate-400">
            Internal Startup Core Inventory Document • Confidential
        </footer>
    </div>

    <!-- Automatically open browser print/PDF dialog on load -->
    <script>
        window.onload = function() {
            window.print();
        }
    </script>

</body>
</html>
