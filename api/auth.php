<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => false,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

require_once __DIR__ . '/../config/database.php';

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? 'me';

try {
    if ($action === 'register') {
        $name = trim($input['name'] ?? '');
        $email = strtolower(trim($input['email'] ?? ''));
        $phone = trim($input['phone'] ?? '');
        $password = $input['password'] ?? '';

        if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Enter a valid name, email and password (at least 6 characters).']);
            exit;
        }

        $check = $pdo->prepare("SELECT id FROM customers WHERE email = ?");
        $check->execute([$email]);

        if ($check->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'This email is already registered. Please log in.']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO customers (name, email, phone, password) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);

        $_SESSION['customer_id'] = (int)$pdo->lastInsertId();
    } elseif ($action === 'login') {
        $email = strtolower(trim($input['email'] ?? ''));
        $password = $input['password'] ?? '';

        $stmt = $pdo->prepare("SELECT id, name, email, phone, password FROM customers WHERE email = ?");
        $stmt->execute([$email]);
        $customer = $stmt->fetch();

        if (!$customer || !password_verify($password, $customer['password'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Incorrect email or password.']);
            exit;
        }

        session_regenerate_id(true);
        $_SESSION['customer_id'] = (int)$customer['id'];
    } elseif ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        echo json_encode(['success' => true]);
        exit;
    } elseif ($action !== 'me') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        exit;
    }

    if (empty($_SESSION['customer_id'])) {
        echo json_encode(['success' => true, 'user' => null]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, name, email, phone, created_at FROM customers WHERE id = ?");
    $stmt->execute([$_SESSION['customer_id']]);
    $user = $stmt->fetch();

    echo json_encode(['success' => true, 'user' => $user]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error. Please try again.']);
}
?>