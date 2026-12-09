<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

session_set_cookie_params(['path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>false]);
session_start();
require_once __DIR__ . '/../config/database.php';

function reply($success, $message, $extra = []) {
    echo json_encode(array_merge(['success'=>$success,'message'=>$message],$extra));
    exit;
}

if (empty($_SESSION['customer_id'])) {
    http_response_code(401);
    reply(false, 'Please login before continuing.');
}

$customerId = (int)$_SESSION['customer_id'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? $_GET['action'] ?? 'list';

try {
    if ($action === 'place') {
        $name = trim($input['name'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $address = trim($input['address'] ?? '');
        $pincode = trim($input['pincode'] ?? '');
        $items = $input['items'] ?? [];

        if (!$name || !preg_match('/^[0-9]{10}$/', $phone) ||
            !$address || !preg_match('/^[0-9]{6}$/', $pincode) ||
            !is_array($items) || count($items) === 0) {
            http_response_code(422);
            reply(false, 'Enter valid delivery details and add products.');
        }

        $pdo->beginTransaction();
        $subtotal = 0;
        $orderItems = [];

        foreach ($items as $item) {
            $id = (int)($item['id'] ?? 0);
            $qty = (int)($item['quantity'] ?? 0);
            if ($id < 1 || $qty < 1) throw new Exception('Invalid cart item.');

            $stmt = $pdo->prepare('SELECT id,name,price,stock FROM products WHERE id=? FOR UPDATE');
            $stmt->execute([$id]);
            $product = $stmt->fetch();

            if (!$product || (int)$product['stock'] < $qty) {
                throw new Exception('A product is unavailable or has insufficient stock.');
            }

            $price = (float)$product['price'];
            $subtotal += $price * $qty;
            $orderItems[] = ['id'=>$id,'name'=>$product['name'],'price'=>$price,'quantity'=>$qty];
        }

        $delivery = $subtotal > 999 ? 0 : 60;
        $total = $subtotal + $delivery;

        $stmt = $pdo->prepare("INSERT INTO orders
            (customer_id,customer_name,phone,address,pincode,subtotal,delivery_fee,total,status)
            VALUES (?,?,?,?,?,?,?,?, 'Pending')");
        $stmt->execute([$customerId,$name,$phone,$address,$pincode,$subtotal,$delivery,$total]);
        $orderId = (int)$pdo->lastInsertId();

        $insert = $pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,quantity,price) VALUES (?,?,?,?,?)');
        $stock = $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=?');

        foreach ($orderItems as $item) {
            $insert->execute([$orderId,$item['id'],$item['name'],$item['quantity'],$item['price']]);
            $stock->execute([$item['quantity'],$item['id']]);
        }

        $pdo->commit();
        reply(true, 'Your order has been placed!', ['order_id'=>$orderId,'total'=>$total]);
    }

    $stmt = $pdo->prepare('SELECT id,customer_name,phone,address,pincode,subtotal,delivery_fee,total,status,created_at FROM orders WHERE customer_id=? ORDER BY created_at DESC');
    $stmt->execute([$customerId]);
    $orders = $stmt->fetchAll();

    $itemsQuery = $pdo->prepare('SELECT product_name,quantity,price FROM order_items WHERE order_id=?');
    foreach ($orders as &$order) {
        $itemsQuery->execute([$order['id']]);
        $order['items'] = $itemsQuery->fetchAll();
    }
    unset($order);
    reply(true, 'Orders loaded.', ['orders'=>$orders]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    reply(false, $e instanceof PDOException ? 'Unable to process the order. Please try again.' : $e->getMessage());
}
?>
