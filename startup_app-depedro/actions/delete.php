<?php
// ============================================================
//  actions/delete.php — Delete Inventory Item Handler
// ============================================================

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../config/auth.php';
requireLogin('../login.php');

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    try {
        // Delete related stock logs first to preserve data integrity
        $stmtLogs = $pdo->prepare('DELETE FROM stock_logs WHERE item_id = ?');
        $stmtLogs->execute([$id]);

        // Delete the item
        $stmt = $pdo->prepare('DELETE FROM items WHERE id = ?');
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        error_log('Delete error: ' . $e->getMessage());
    }
}

header('Location: ../index.php?msg=device_deleted');
exit;
