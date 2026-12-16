<?php
require_once __DIR__ . '/../vendor/autoload.php';
use App\Helpers\AuthHelper;

AuthHelper::startSession();
session_unset();
session_destroy();
$base = AuthHelper::getBaseUrl();
header("Location: $base/public/login.php");
exit;
