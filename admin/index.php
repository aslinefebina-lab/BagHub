<?php
require_once __DIR__ . '/../config/database.php';
session_start();

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
$stats = [];
$stats['products'] = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$stats['orders'] = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$stats['customers'] = (int)$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$stats['sales'] = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'Cancelled'")->fetchColumn();

function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$allowed = ['dashboard','products','categories','orders','customers'];
$page = $_GET['page'] ?? 'dashboard';
if (!in_array($page, $allowed, true)) $page = 'dashboard';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'product_save') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price = (float)($_POST['price'] ?? 0);
            $discount = (float)($_POST['discount'] ?? 0);
            $stock = (int)($_POST['stock'] ?? 0);
            $categoryId = (int)($_POST['category_id'] ?? 0);
            if ($name === '' || $price <= 0 || $stock < 0 || $discount < 0 || $discount > 100) throw new Exception('Enter valid product details.');
            $image = trim($_POST['old_image'] ?? '');
            if (!empty($_FILES['image']['name'])) {
                $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg','jpeg','png','webp'], true) || $_FILES['image']['size'] > 4*1024*1024) throw new Exception('Use JPG, PNG or WEBP under 4 MB.');
                if (getimagesize($_FILES['image']['tmp_name']) === false) throw new Exception('Invalid image file.');
                $dir = __DIR__ . '/../uploads/products/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $filename = bin2hex(random_bytes(12)) . '.' . $ext;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $dir . $filename)) throw new Exception('Image upload failed.');
                $image = 'uploads/products/' . $filename;
            }
            if ($id) {
                $q = $pdo->prepare("UPDATE products SET category_id=?,name=?,description=?,price=?,discount=?,stock=?,image=? WHERE id=?");
                $q->execute([$categoryId ?: null,$name,$description,$price,$discount,$stock,$image,$id]);
            } else {
                $q = $pdo->prepare("INSERT INTO products (category_id,name,description,price,discount,stock,image) VALUES (?,?,?,?,?,?,?)");
                $q->execute([$categoryId ?: null,$name,$description,$price,$discount,$stock,$image]);
            }
            header('Location: index.php?page=products&saved=1'); exit;
        }
        if ($action === 'product_delete') {
            $q=$pdo->prepare("DELETE FROM products WHERE id=?"); $q->execute([(int)$_POST['id']]);
            header('Location: index.php?page=products&deleted=1'); exit;
        }
        if ($action === 'category_save') {
            $id=(int)($_POST['id']??0); $name=trim($_POST['name']??''); $description=trim($_POST['description']??'');
            if ($name==='') throw new Exception('Category name is required.');
            if ($id) { $q=$pdo->prepare("UPDATE categories SET name=?,description=? WHERE id=?"); $q->execute([$name,$description,$id]); }
            else { $q=$pdo->prepare("INSERT INTO categories (name,description) VALUES (?,?)"); $q->execute([$name,$description]); }
            header('Location: index.php?page=categories&saved=1'); exit;
        }
        if ($action === 'category_delete') {
            $q=$pdo->prepare("DELETE FROM categories WHERE id=?"); $q->execute([(int)$_POST['id']]);
            header('Location: index.php?page=categories&deleted=1'); exit;
        }
        if ($action === 'order_status') {
            $status=$_POST['status']??'';
            if (!in_array($status,['Pending','Shipped','Delivered','Cancelled'],true)) throw new Exception('Invalid order status.');
            $q=$pdo->prepare("UPDATE orders SET status=? WHERE id=?"); $q->execute([$status,(int)$_POST['id']]);
            header('Location: index.php?page=orders&saved=1'); exit;
        }
    } catch (Throwable $e) { $error=$e->getMessage(); }
}
$categories=$pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>BagHub Admin</title><link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet"><style>
*{box-sizing:border-box}body{margin:0;background:#f4f5f1;color:#263126;font-family:Montserrat,Arial,sans-serif;font-size:13px}.layout{display:flex;min-height:100vh}.side{width:245px;background:#20251f;color:white;padding:30px 20px;flex-shrink:0}.brand{font-size:26px;font-weight:800;margin:0 0 8px}.brand span{color:#a5b69a}.side small{color:#b5bdb0}.nav{display:grid;gap:8px;margin-top:42px}.nav a{padding:14px;color:#dce2d7;text-decoration:none;border-radius:5px}.nav a:hover,.nav a.active{background:#829078;color:white}.main{flex:1;min-width:0;padding:32px}.top{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:30px}.top h1{font-size:26px;margin:0}.btn{border:0;background:#53634d;color:white;padding:11px 16px;border-radius:4px;cursor:pointer;font:600 12px Montserrat}.btn.red{background:#a53e35}.btn.light{background:#e8ece4;color:#34412f}.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:25px}.stat,.panel{background:white;border:1px solid #e6e9e2;border-radius:8px;padding:21px}.stat span{color:#7b8376}.stat strong{display:block;font-size:28px;margin-top:12px}.panel{overflow-x:auto;margin-bottom:20px}table{width:100%;border-collapse:collapse;min-width:650px}th,td{text-align:left;padding:13px 10px;border-bottom:1px solid #edf0ea;vertical-align:middle}th{color:#75806e;font-size:10px;letter-spacing:1px}input,select,textarea{padding:11px;border:1px solid #dce1d8;border-radius:4px;font:inherit;width:100%;margin:5px 0 13px}textarea{min-height:75px}.formgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.formgrid .wide{grid-column:1/-1}label{font-weight:600;font-size:11px}.notice{padding:13px;background:#e8f0e4;margin-bottom:15px}.error{background:#fce8e6;color:#9d2d25;padding:13px;margin-bottom:15px}.actions{display:flex;gap:7px;align-items:center;flex-wrap:wrap}.actions form{margin:0}.thumb{width:52px;height:52px;object-fit:cover;border-radius:4px}.inline{display:flex;gap:8px;align-items:center}.inline select{margin:0;min-width:125px}.muted{color:#7a8276}@media(max-width:850px){.side{width:190px}.main{padding:20px}.stats{grid-template-columns:repeat(2,1fr)}}@media(max-width:600px){.layout{display:block}.side{width:100%;padding:18px}.nav{display:flex;overflow:auto;margin-top:15px}.nav a{white-space:nowrap;padding:10px}.main{padding:16px}.stats{grid-template-columns:1fr 1fr}.top h1{font-size:20px}.formgrid{grid-template-columns:1fr}.formgrid .wide{grid-column:auto}}
</style></head><body><div class="layout"><aside class="side"><p class="brand">BagHub<span>.</span></p><small>ADMINISTRATION</small><nav class="nav">
<?php foreach(['dashboard'=>'Dashboard','products'=>'Products','categories'=>'Categories','orders'=>'Orders','customers'=>'Customers'] as $key=>$label): ?><a class="<?= $page===$key?'active':'' ?>" href="?page=<?= $key ?>"><?= $label ?></a><?php endforeach ?>
<a href="logout.php">Logout</a></nav></aside><main class="main"><div class="top"><div><p class="muted">Welcome, <?= h($adminName) ?></p><h1><?= ucfirst($page) ?></h1></div><a href="logout.php"><button class="btn light">LOG OUT</button></a></div>
<?php if (!empty($error)): ?><div class="error"><?= h($error) ?></div><?php endif ?>
<?php if (isset($_GET['saved'])): ?><div class="notice">Changes saved successfully.</div><?php endif ?><?php if (isset($_GET['deleted'])): ?><div class="notice">Item deleted successfully.</div><?php endif ?>
<?php if($page==='dashboard'): ?><div class="stats"><?php foreach(['products'=>'Products','orders'=>'Orders','customers'=>'Customers','sales'=>'Total Sales'] as $key=>$label): ?><div class="stat"><span><?= $label ?></span><strong><?= $key==='sales'?'₹'.number_format($stats[$key],2):number_format($stats[$key]) ?></strong></div><?php endforeach ?></div><div class="panel"><h3>Recent Orders</h3><?php $recent=$pdo->query("SELECT id,customer_name,total,status,created_at FROM orders ORDER BY id DESC LIMIT 8")->fetchAll(); ?><table><tr><th>ORDER</th><th>CUSTOMER</th><th>TOTAL</th><th>STATUS</th><th>DATE</th></tr><?php foreach($recent as $r): ?><tr><td>#<?= h($r['id']) ?></td><td><?= h($r['customer_name']) ?></td><td>₹<?= number_format($r['total'],2) ?></td><td><?= h($r['status']) ?></td><td><?= h($r['created_at']) ?></td></tr><?php endforeach ?></table></div>
<?php elseif($page==='products'): ?>
<div class="panel"><h3>Add Product</h3><form method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="product_save"><div class="formgrid"><div><label>Product Name</label><input name="name" required></div><div><label>Category</label><select name="category_id"><option value="">Choose category</option><?php foreach($categories as $c): ?><option value="<?= $c['id'] ?>"><?= h($c['name']) ?></option><?php endforeach ?></select></div><div><label>Price (₹)</label><input type="number" step=".01" min=".01" name="price" required></div><div><label>Discount (%)</label><input type="number" min="0" max="100" name="discount" value="0"></div><div><label>Stock</label><input type="number" min="0" name="stock" value="0"></div><div><label>Product Image</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></div><div class="wide"><label>Description</label><textarea name="description"></textarea></div></div><button class="btn">ADD PRODUCT</button></form></div>
<div class="panel"><h3>All Products</h3><table><tr><th>IMAGE</th><th>PRODUCT</th><th>CATEGORY</th><th>PRICE</th><th>STOCK</th><th>ACTION</th></tr><?php $items=$pdo->query("SELECT p.*,c.name category FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.id DESC")->fetchAll(); foreach($items as $p): ?><tr><td><?php if($p['image']): ?><img class="thumb" src="../<?= h($p['image']) ?>"><?php endif ?></td><td><?= h($p['name']) ?></td><td><?= h($p['category']) ?></td><td>₹<?= number_format($p['price'],2) ?></td><td><?= h($p['stock']) ?></td><td><div class="actions"><a href="edit-product.php?id=<?= $p['id'] ?>"><button class="btn light">EDIT</button></a><form method="post" onsubmit="return confirm('Delete this product?')"><input type="hidden" name="action" value="product_delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn red">DELETE</button></form></div></td></tr><?php endforeach ?></table></div>
<?php elseif($page==='categories'): ?><div class="panel"><h3>Add Category</h3><form method="post"><input type="hidden" name="action" value="category_save"><div class="formgrid"><div><label>Name</label><input name="name" required></div><div><label>Description</label><input name="description"></div></div><button class="btn">ADD CATEGORY</button></form></div><div class="panel"><h3>Categories</h3><table><tr><th>NAME</th><th>DESCRIPTION</th><th>ACTION</th></tr><?php foreach($categories as $c): ?><tr><td><?= h($c['name']) ?></td><td><?= h($c['description']) ?></td><td><div class="actions"><form method="post" onsubmit="return confirm('Delete category? Products in it may become uncategorised.')"><input type="hidden" name="action" value="category_delete"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn red">DELETE</button></form></div></td></tr><?php endforeach ?></table></div>
<?php elseif($page==='orders'): ?><div class="panel"><h3>Manage Orders</h3><?php $items=$pdo->query("SELECT * FROM orders ORDER BY id DESC")->fetchAll(); ?><table><tr><th>ORDER</th><th>CUSTOMER</th><th>PHONE</th><th>TOTAL</th><th>STATUS</th><th>UPDATE</th></tr><?php foreach($items as $o): ?><tr><td>#<?= $o['id'] ?><br><small><?= h($o['created_at']) ?></small></td><td><?= h($o['customer_name']) ?><br><?= h($o['address']) ?></td><td><?= h($o['phone']) ?></td><td>₹<?= number_format($o['total'],2) ?></td><td><?= h($o['status']) ?></td><td><form method="post" class="inline"><input type="hidden" name="action" value="order_status"><input type="hidden" name="id" value="<?= $o['id'] ?>"><select name="status"><?php foreach(['Pending','Shipped','Delivered','Cancelled'] as $s): ?><option <?= $o['status']===$s?'selected':'' ?>><?= $s ?></option><?php endforeach ?></select><button class="btn">SAVE</button></form></td></tr><?php endforeach ?></table></div>
<?php elseif($page==='customers'): ?><div class="panel"><h3>Registered Customers</h3><?php $items=$pdo->query("SELECT id,name,email,phone,created_at FROM customers ORDER BY id DESC")->fetchAll(); ?><table><tr><th>ID</th><th>NAME</th><th>EMAIL</th><th>PHONE</th><th>JOINED</th></tr><?php foreach($items as $c): ?><tr><td><?= $c['id'] ?></td><td><?= h($c['name']) ?></td><td><?= h($c['email']) ?></td><td><?= h($c['phone']) ?></td><td><?= h($c['created_at']) ?></td></tr><?php endforeach ?></table></div><?php endif ?>
</main></div></body></html>
