<?php
require_once __DIR__.'/lib/auth.php';
require_once __DIR__.'/lib/util.php';

if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) { set_flash('Invalid CSRF','error'); redirect('register.php'); }
  $role   = $_POST['role'] ?? 'user';
  $name   = trim($_POST['name'] ?? '');
  $email  = strtolower(trim($_POST['email'] ?? ''));
  $pass   = $_POST['password'] ?? '';
  $pass2  = $_POST['password2'] ?? '';

  if (!in_array($role,['user','rider'])) { set_flash('Choose User or Rider','error'); redirect('register.php'); }
  if (!is_institutional_email($email)) { set_flash('Use institutional email (.ac / .edu)','error'); redirect('register.php'); }
  if ($pass==='' || $pass!==$pass2) { set_flash('Passwords do not match','error'); redirect('register.php'); }
  if (find_user_by_email($email)) { set_flash('Email already registered','error'); redirect('register.php'); }

  try {
    $id = create_user($role,$email,$pass,$name);
    $_SESSION['user'] = ['id'=>$id,'email'=>$email,'role'=>$role,'name'=>$name];
    set_flash('Registration successful!','success');
    redirect($role==='rider' ? 'dashboard_rider.php' : 'dashboard_user.php');
  } catch (PDOException $e) {
    set_flash('DB Error: '.$e->getMessage(),'error');
    redirect('register.php');
  }
}
$f = get_flash();
?>
<!doctype html><html><head>
<meta charset="utf-8"><title>Register – UniVroom</title>
<link rel="stylesheet" href="assets/style.css">
</head><body><div class="container">
  <div class="nav"><a href="index.php">← Back</a></div>
  <?php if($f): ?><div class="flash <?=$f['t']?>"><?=$f['m']?></div><?php endif; ?>
  <div class="card">
    <h2>Create account</h2>
    <form method="post" class="grid">
      <input type="hidden" name="csrf" value="<?=csrf_token()?>">
      <div>
        <label>Role</label>
        <select class="input" name="role">
          <option value="user">User (Passenger)</option>
          <option value="rider">Rider</option>
        </select>
      </div>
      <div><label>Name</label><input class="input" name="name" required></div>
      <div><label>Institutional Email</label><input class="input" name="email" required placeholder="you@uiu.ac.bd"></div>
      <div class="grid grid-2">
        <div><label>Password</label><input class="input" type="password" name="password" required></div>
        <div><label>Confirm</label><input class="input" type="password" name="password2" required></div>
      </div>
      <button class="btn">Register</button>
      <div>Already have an account? <a href="login.php">Login</a></div>
    </form>
  </div>
</div></body></html>
