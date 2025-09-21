<?php
require_once __DIR__.'/config/db.php'; require_once __DIR__.'/lib/util.php'; require_login();
$u=current_user();
if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) { set_flash('Invalid CSRF','error'); redirect('ride_request.php'); }
  [$from_lat,$from_lng] = array_map('trim', explode(',', $_POST['from'] ?? ''));
  [$to_lat,$to_lng]     = array_map('trim', explode(',', $_POST['to'] ?? ''));
  $pickup = trim($_POST['pickup_text'] ?? '');
  $drop   = trim($_POST['dropoff_text'] ?? '');

  $stmt=$pdo->prepare("INSERT INTO ride_requests (user_id,from_lat,from_lng,to_lat,to_lng,pickup_text,dropoff_text,status) VALUES (?,?,?,?,?,?,?,'pending')");
  $stmt->execute([$u['id'],$from_lat,$from_lng,$to_lat,$to_lng,$pickup,$drop]);
  set_flash('Ride request created','success'); redirect('trips.php');
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Ride Request – UniVroom</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="container">
  <div class="nav"><a href="index.php">UniVroom</a><a class="btn secondary" href="<?= $u['role']==='rider'?'dashboard_rider.php':'dashboard_user.php'?>">Back</a></div>
  <div class="card">
    <h3>New Ride Request</h3>
    <form method="post" class="grid">
      <input type="hidden" name="csrf" value="<?=csrf_token()?>">
      <div><label>From (lat,lng)</label><input class="input" name="from" placeholder="23.8103,90.4125" required></div>
      <div><label>To (lat,lng)</label><input class="input" name="to" placeholder="23.7500,90.3700" required></div>
      <div><label>Pickup Text</label><input class="input" name="pickup_text" placeholder="UIU Gate"></div>
      <div><label>Dropoff Text</label><input class="input" name="dropoff_text" placeholder="Dhanmondi 27"></div>
      <button class="btn">Create</button>
    </form>
  </div>
</div></body></html>
