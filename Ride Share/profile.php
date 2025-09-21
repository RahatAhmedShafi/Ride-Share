<?php
require_once __DIR__.'/config/db.php'; require_once __DIR__.'/lib/util.php'; require_login();
$u = current_user();
$f = get_flash();

if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) { set_flash('Invalid CSRF','error'); redirect('profile.php'); }
  $name = trim($_POST['name'] ?? '');
  $gender = $_POST['gender'] ?? 'unspecified';
  $birthday = $_POST['birthday'] ?? null;

  // photo upload (simple demo)
  $photoPath = null;
  if (!empty($_FILES['photo']['name'])) {
    if (!is_dir(__DIR__.'/uploads')) mkdir(__DIR__.'/uploads',0777,true);
    $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
    $fname = 'u_'.$u['id'].'_'.time().'.'.preg_replace('/[^a-z0-9]+/i','',$ext);
    $dest = __DIR__.'/uploads/'.$fname;
    if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
      $photoPath = 'uploads/'.$fname;
    }
  }

  // update profile
  $sql = "UPDATE users SET name=?, gender=?, birthday=?, updated_at=NOW() ".($photoPath ? ", photo_url=?" : "")." WHERE id=?";
  $params = [$name,$gender,$birthday];
  if ($photoPath) $params[] = $photoPath;
  $params[] = $u['id'];
  $stmt = $pdo->prepare($sql); $stmt->execute($params);

  // password change (optional)
  if (!empty($_POST['new_password'])) {
    if (($_POST['new_password'] ?? '') === ($_POST['confirm_password'] ?? '')) {
      $hash = password_hash($_POST['new_password'], PASSWORD_BCRYPT);
      $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$hash,$u['id']]);
    } else {
      set_flash('Passwords do not match','error'); redirect('profile.php');
    }
  }

  // refresh session
  $fresh = $pdo->prepare("SELECT id,email,role,name FROM users WHERE id=?");
  $fresh->execute([$u['id']]);
  $_SESSION['user'] = $fresh->fetch();

  set_flash('Profile updated','success'); redirect('profile.php');
}

$stmt=$pdo->prepare("SELECT * FROM users WHERE id=?"); $stmt->execute([$u['id']]); $me=$stmt->fetch();
?>
<!doctype html><html><head><meta charset="utf-8"><title>My Account – UniVroom</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="container">
  <div class="nav"><a href="index.php">UniVroom</a><a class="btn secondary" href="<?= $u['role']==='rider'?'dashboard_rider.php':'dashboard_user.php'?>">Back</a></div>
  <?php if($f): ?><div class="flash <?=$f['t']?>"><?=$f['m']?></div><?php endif; ?>

  <div class="card grid grid-2">
    <div>
      <h3>Profile</h3>
      <img class="avatar" src="<?= htmlspecialchars($me['photo_url'] ?? 'https://via.placeholder.com/84') ?>" alt="avatar">
      <form method="post" enctype="multipart/form-data" class="grid" style="margin-top:10px;">
        <input type="hidden" name="csrf" value="<?=csrf_token()?>">
        <div><label>Photo</label><input class="input" type="file" name="photo" accept="image/*"></div>
        <div><label>Name</label><input class="input" name="name" value="<?=htmlspecialchars($me['name'] ?? '')?>"></div>
        <div><label>Gender</label>
          <select class="input" name="gender">
            <?php foreach(['male','female','nonbinary','unspecified'] as $g): ?>
              <option value="<?=$g?>" <?=($me['gender']===$g?'selected':'')?>><?=$g?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div><label>Birthday</label><input class="input" type="date" name="birthday" value="<?=htmlspecialchars($me['birthday'] ?? '')?>"></div>
        <button class="btn">Save</button>
      </form>
    </div>

    <div>
      <h3>Change Password</h3>
      <form method="post" class="grid">
        <input type="hidden" name="csrf" value="<?=csrf_token()?>">
        <div><label>New password</label><input class="input" type="password" name="new_password"></div>
        <div><label>Confirm</label><input class="input" type="password" name="confirm_password"></div>
        <button class="btn">Update Password</button>
      </form>
    </div>
  </div>
</div></body></html>
