<?php
require_once __DIR__.'/config/db.php'; require_once __DIR__.'/lib/util.php'; require_login();
$u=current_user(); $f=get_flash();
if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) { set_flash('Invalid CSRF','error'); redirect('products.php'); }
  $title=trim($_POST['title'] ?? ''); $desc=trim($_POST['description'] ?? ''); $price=(float)($_POST['price'] ?? 0);
  $stmt=$pdo->prepare("INSERT INTO products (seller_id,title,description,price) VALUES (?,?,?,?)");
  $stmt->execute([$u['id'],$title,$desc,$price]);
  set_flash('Product listed','success'); redirect('products.php');
}
$list=$pdo->prepare("SELECT * FROM products WHERE status='active' ORDER BY id DESC LIMIT 50"); $list->execute(); $items=$list->fetchAll();
?>
<!doctype html><html><head><meta charset="utf-8"><title>Products – UniVroom</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="container">
  <div class="nav"><a href="index.php">UniVroom</a><a class="btn secondary" href="<?= $u['role']==='rider'?'dashboard_rider.php':'dashboard_user.php'?>">Back</a></div>
  <?php if($f): ?><div class="flash <?=$f['t']?>"><?=$f['m']?></div><?php endif; ?>
  <div class="grid grid-2">
    <div class="card">
      <h3>Sell an Item</h3>
      <form method="post" class="grid">
        <input type="hidden" name="csrf" value="<?=csrf_token()?>">
        <div><label>Title</label><input class="input" name="title" required></div>
        <div><label>Description</label><input class="input" name="description"></div>
        <div><label>Price (BDT)</label><input class="input" type="number" step="0.01" name="price" required></div>
        <button class="btn">List Item</button>
      </form>
    </div>
    <div class="card">
      <h3>Marketplace</h3>
      <?php foreach($items as $it): ?>
        <div class="row" style="justify-content:space-between;border-bottom:1px solid #1f2937;padding:10px 0;">
          <div>
            <strong><?=htmlspecialchars($it['title'])?></strong>
            <div style="color:var(--sub)"><?=htmlspecialchars($it['description'] ?? '')?></div>
          </div>
          <div><span class="tag"><?=number_format($it['price'],2)?> BDT</span></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div></body></html>
