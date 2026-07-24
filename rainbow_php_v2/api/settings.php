<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(['success' => true, 'data' => getAllSettings()]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    foreach ($data as $k => $v) {
        if (is_string($k) && is_string($v)) setSetting($k, $v);
    }
    echo json_encode(['success' => true]);
    exit;
}
