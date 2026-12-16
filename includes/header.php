<?php
use App\Helpers\AuthHelper;
AuthHelper::startSession();

$role = $_SESSION['role'] ?? 'customer';
$themeClass = match ($role) {
    'admin'   => 'theme-admin',
    'cashier' => 'theme-cashier',
    default   => 'theme-customer',
};
$baseUrl = AuthHelper::getBaseUrl();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= AuthHelper::e($pageTitle ?? 'Teman Setia Surabaya') ?></title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/style.css">
    <script src="<?= $baseUrl ?>/assets/js/app.js" defer></script>
</head>
<body class="<?= $themeClass ?>">
