<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/session.php';
mulai_sesi();

if (!isset($_SESSION["user_id"])) {
    header('location: ' . $base . 'auth/login.php');
    exit;
}
