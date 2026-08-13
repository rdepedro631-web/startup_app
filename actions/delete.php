<?php
require_once __DIR__ . '/../config/auth.php';
requireLogin('../login.php');

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $pdo->prepare('DELETE FROM items WHERE id = ?');
    $stmt->execute([$id]);
}

header('Location: ../index.php');
exit;
?>
