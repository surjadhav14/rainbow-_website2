<?php
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$phone   = trim($_POST['phone'] ?? '');
$company = trim($_POST['company'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

// Validation
$errors = [];
if (empty($name))              $errors[] = 'Name is required.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
if (empty($message))           $errors[] = 'Message is required.';
if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// Rate limiting: max 3 submissions per hour per IP
$pdo = getDB();
$ip = $_SERVER['REMOTE_ADDR'];
$stmt = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
$stmt->execute([$ip]);
if ($stmt->fetchColumn() >= 3) {
    echo json_encode(['success' => false, 'message' => 'Too many submissions. Please try again later.']);
    exit;
}

// Insert
$ins = $pdo->prepare("INSERT INTO enquiries (name,email,phone,company,subject,message,ip_address) VALUES (?,?,?,?,?,?,?)");
$ins->execute([$name, $email, $phone, $company, $subject, $message, $ip]);
$id = $pdo->lastInsertId();

// Optional: send email notification
// mail('rainbowcolurs@gmail.com', 'New Enquiry: '.$subject, "Name: $name\nEmail: $email\nPhone: $phone\nMessage: $message");

echo json_encode(['success' => true, 'message' => 'Thank you! We will respond within 24 hours.', 'id' => $id]);
