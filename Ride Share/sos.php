<?php
require_once __DIR__.'/config/db.php'; require_once __DIR__.'/lib/util.php'; require_login();
$u=current_user(); $f=get_flash();
if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) { set_flash('Invalid CSRF','error'); redirect('sos.php'); }
  $action = $_POST['action_suggested'] ?? 'univroom_help';
  $msg = trim($_POST['message'] ?? '');
  $stmt=$pdo->prepare("INSERT INTO sos_requests (user_id, action_suggested, message) VALUES (?,?,?)");
  $stmt->execute([$u['id'],$action,$msg]);
  set_flash('SOS sent. Our team will contact you. If emergency, dial 999.','success'); redirect('sos.php');
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>SOS – UniVroom</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="container">
  <div class="nav"><a href="index.php">UniVroom</a><a class="btn secondary" href="<?= $u['role']==='rider'?'dashboard_rider.php':'dashboard_user.php'?>">Back</a></div>
  <?php if($f): ?><div class="flash <?=$f['t']?>"><?=$f['m']?></div><?php endif; ?>
  <div class="card">
    <h3>Get Help</h3>
    <p class="tag">Get help from UniVroom or call 999.</p>
    <form method="post" class="grid">
      <input type="hidden" name="csrf" value="<?=csrf_token()?>">
      <div>
        <label>Action</label>
        <select class="input" name="action_suggested">
          <option value="univroom_help">Get help from UniVroom</option>
          <option value="call_999">Call 999</option>
        </select>
      </div>
      <div><label>Message</label><input class="input" name="message" placeholder="Describe the situation"></div>
      <button class="btn">Send SOS</button>
    </form>
  </div>
</div></body></html>
