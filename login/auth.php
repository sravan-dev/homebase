<?php
require_once __DIR__ . '/config.php';
session_start();

function requireAdmin() {
    if (!isset($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}
