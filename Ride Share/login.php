<?php
// login.php
require_once __DIR__.'/lib/auth.php';
require_once __DIR__.'/lib/util.php';

if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) { set_flash('Invalid CSRF','error'); redirect('login.php'); }
  $email = strtolower(trim($_POST['email'] ?? ''));
  $pass  = $_POST['password'] ?? '';
  $u = find_user_by_email($email);
  if (!$u || !verify_password($pass, $u['password_hash'])) {
    set_flash('Invalid email or password','error'); redirect('login.php');
  }
  $_SESSION['user'] = ['id'=>$u['id'],'email'=>$u['email'],'role'=>$u['role'],'name'=>$u['name']];
  redirect($u['role']==='rider' ? 'dashboard_rider.php' : 'dashboard_user.php');
}
$f=get_flash();
?>
<!doctype html><html><head><meta charset="utf-8"><title>Login – UniVroom</title>
<link rel="stylesheet" href="assets/style.css"></head><body><div class="container">
  <div class="nav"><a href="index.php">← Back</a></div>
  <?php if($f): ?><div class="flash <?=$f['t']?>"><?=$f['m']?></div><?php endif; ?>
  <div class="card">
    <h2>Login</h2>
    <form method="post" class="grid">
      <input type="hidden" name="csrf" value="<?=csrf_token()?>">
      <div><label>Email</label><input class="input" name="email" required></div>
      <div><label>Password</label><input class="input" type="password" name="password" required></div>
      <button class="btn">Login</button>
      <div>No account? <a href="register.php">Register</a></div>
    </form>
  </div>
</div></body></html>
