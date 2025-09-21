<?php
require_once __DIR__.'/config/db.php'; require_once __DIR__.'/lib/util.php'; require_login();
$u=current_user(); $f=get_flash();
if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) { set_flash('Invalid CSRF','error'); redirect('report.php'); }
  $ride_id = (int)($_POST['ride_id'] ?? 0);
  $reason  = $_POST['reason'] ?? 'other';
  $details = trim($_POST['details'] ?? '');
  $role = $u['role'];
  $stmt=$pdo->prepare("INSERT INTO ride_reports (ride_id, reporter_id, reporter_role, reason, details) VALUES (?,?,?,?,?)");
  $stmt->execute([$ride_id,$u['id'],$role,$reason,$details]);
  set_flash('Report submitted','success'); redirect('report.php');
}
$rides = $pdo->prepare("SELECT id FROM rides WHERE user_id=? OR rider_id=? ORDER BY id DESC"); $rides->execute([$u['id'],$u['id']]); $rides=$rides->fetchAll();
?>
<!doctype html><html><head><meta charset="utf-8"><title>Report Ride – UniVroom</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="container">
  <div class="nav"><a href="index.php">UniVroom</a><a class="btn secondary" href="<?= $u['role']==='rider'?'dashboard_rider.php':'dashboard_user.php'?>">Back</a></div>
  <?php if($f): ?><div class="flash <?=$f['t']?>"><?=$f['m']?></div><?php endif; ?>
  <div class="card">
    <h3>Report a Ride</h3>
    <form method="post" class="grid">
      <input type="hidden" name="csrf" value="<?=csrf_token()?>">
      <div>
        <label>Ride ID</label>
        <select name="ride_id" class="input">
          <?php foreach($rides as $r): ?><option value="<?=$r['id']?>">#<?=$r['id']?></option><?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Reason</label>
        <select class="input" name="reason">
          <option value="extra_charge">Extra charge</option>
          <option value="low_charge">Low charge</option>
          <option value="misbehave">Misbehave</option>
          <option value="safety">Safety</option>
          <option value="other">Other</option>
        </select>
      </div>
      <div><label>Details</label><input class="input" name="details" placeholder="Describe the issue"></div>
      <button class="btn">Submit</button>
    </form>
  </div>
</div></body></html>
