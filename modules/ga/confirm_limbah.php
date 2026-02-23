<?php
session_start();

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/middleware.php';

requireLogin();
requireRole('ga');

$id = $_POST['id'] ?? null;

if (!$id) {
    die('ID limbah tidak valid');
}

$stmt = $pdo->prepare("
    UPDATE limbah_input
    SET is_confirmed_ga = 1
    WHERE id = ?
");

$stmt->execute([$id]);

header("Location: dashboard.php");
exit;
