<?php
require_once __DIR__ . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.php');
    exit;
}

verify_csrf();
$admin = require_admin($pdo);
$carId = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT id FROM cars WHERE id = ? LIMIT 1');
$stmt->execute([$carId]);
$car = $stmt->fetch();

if (!$car) {
    http_response_code(404);
    exit('Көлік табылмады.');
}

$del = $pdo->prepare('DELETE FROM cars WHERE id = ?');
$del->execute([$carId]);

$redirect = $_POST['redirect'] ?? 'admin.php';
$safeRedirect = in_array($redirect, ['profile.php', 'admin.php', 'cars.php'], true) ? $redirect : 'admin.php';
header("Location: {$safeRedirect}");
exit;
