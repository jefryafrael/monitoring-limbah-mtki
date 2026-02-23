<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/app.php';

function requireLogin()
{
    if (!isset($_SESSION['user'])) {
        header("Location: " . BASE_URL . "/login.php");
        exit;
    }
}

function requireRole($roles)
{
    requireLogin(); // ⬅ pastikan session ada

    $userRole = $_SESSION['user']['role'] ?? null;

    if (!$userRole) {
        die('Role tidak dikenali');
    }

    if (!in_array($userRole, (array)$roles)) {
        die('Akses ditolak');
    }
}
