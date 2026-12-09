<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';
    if ($email) {
        $q = $pdo->prepare("SELECT id,name,email,password FROM admins WHERE email=? LIMIT 1");
        $q->execute([$email]);
        $admin = $q->fetch();
        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            header('Location: index.php');
            exit;
        }
    }
    $error = 'Invalid administrator email or password.';
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>BagHub Admin Login</title><link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet"><style>*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f4f5f1;font-family:Montserrat,Arial;color:#20251f}.login{background:white;padding:42px;width:min(420px,92vw);border:1px solid #e5e8e0;border-radius:9px;box-shadow:0 15px 45px #20251f12}.logo{font-size:30px;font-weight:800}.logo span{color:#829078}.eyebrow{font-size:10px;letter-spacing:2px;color:#829078;margin-top:35px}h1{font-size:25px;margin:10px 0}p{color:#777;font-size:13px;line-height:1.6}label{display:block;font-size:11px;font-weight:700;margin-top:18px}input{width:100%;padding:14px;border:1px solid #dce1d8;margin-top:8px;font:inherit;border-radius:4px}.btn{width:100%;margin-top:24px;padding:15px;background:#20251f;color:white;border:0;font:700 12px Montserrat;letter-spacing:1px;cursor:pointer}.error{padding:12px;background:#fce8e6;color:#a22;margin-top:15px;font-size:12px}</style></head><body><form class="login" method="post"><div class="logo">BagHub<span>.</span></div><div class="eyebrow">ADMINISTRATION PORTAL</div><h1>Welcome back</h1><p>Sign in to manage your store.</p><?php if($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif ?><label>ADMIN EMAIL</label><input type="email" name="email" required autocomplete="username"><label>PASSWORD</label><input type="password" name="password" required autocomplete="current-password"><button class="btn">SIGN IN TO DASHBOARD</button></form></body></html>
