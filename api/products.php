<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:5173');

require_once __DIR__ . '/../config/database.php';

try {
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.description, p.price,
               p.discount, p.stock, p.image,
               c.name AS category
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        ORDER BY p.created_at DESC
    ");

    $stmt->execute();

    echo json_encode([
        'success' => true,
        'products' => $stmt->fetchAll()
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to retrieve products.'
    ]);
}
?>
