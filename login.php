<?php
session_start();
require_once __DIR__ . '/config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT id, name, password FROM customers WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $customer = $stmt->fetch();

    if ($customer && password_verify($password, $customer['password'])) {
        session_regenerate_id(true);
        $_SESSION['customer_id'] = (int)$customer['id'];
        $_SESSION['customer_name'] = $customer['name'];

        header('Location: index.php');
        exit;
    } else {
        $error = 'Incorrect email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | BagHub</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>body{font-family:Montserrat,sans-serif}</style>
</head>
<body class="min-h-screen bg-stone-100 flex items-center justify-center p-5">
<div class="bg-white shadow-xl max-w-md w-full p-8 md:p-12">
<a href="index.php" class="text-2xl font-extrabold tracking-widest text-[#26352d]">BagHub.</a>
<h1 class="text-3xl font-extrabold mt-9 text-[#26352d]">Welcome Back</h1>
<p class="text-sm text-stone-500 mt-2">Login to your BagHub account.</p>

<?php if ($error): ?>
<div class="bg-red-100 text-red-700 p-3 mt-5 text-sm"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" class="mt-7 space-y-5">
<div>
<label class="block text-xs font-bold mb-2">EMAIL ADDRESS</label>
<input type="email" name="email" required class="w-full border p-4 text-sm">
</div>
<div>
<label class="block text-xs font-bold mb-2">PASSWORD</label>
<input type="password" name="password" required class="w-full border p-4 text-sm">
</div>
<button class="w-full bg-[#26352d] text-white py-4 font-bold text-xs tracking-widest">LOGIN</button>
</form>

<p class="text-sm text-center mt-7 text-stone-500">
New customer? <a href="register.php" class="text-amber-700 font-bold">Create Account</a>
</p>
<a href="index.php" class="block text-center text-sm mt-5">Back to Home</a>
</div>
</body>
</html>
