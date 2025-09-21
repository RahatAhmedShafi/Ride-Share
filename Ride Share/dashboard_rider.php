<?php require_once __DIR__.'/config/db.php'; require_once __DIR__.'/lib/util.php'; require_login(); $u=current_user(); if($u['role']!=='rider'){redirect('dashboard_user.php');} $f=get_flash(); ?>
<!doctype html><html><head><meta charset="utf-8"><title>Rider Dashboard – UniVroom</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="container">
  <div class="nav"><a href="index.php">UniVroom</a><div class="row"><a class="btn secondary" href="trips.php">Trips</a><a class="btn secondary" href="products.php">Sell</a><a class="btn secondary" href="vehicle.php">My Vehicle</a><a class="btn secondary" href="profile.php">My Account</a><a class="btn" href="logout.php">Logout</a></div></div>
  <?php if($f): ?><div class="flash <?=$f['t']?>"><?=$f['m']?></div><?php endif; ?>
  <div class="grid grid-2">
    <div class="card"><h3>My Vehicle</h3><p>Add or update your bike/car.</p><a class="btn" href="vehicle.php">Manage</a></div>
    <div class="card"><h3>Announcements</h3><p>Bonus & updates for riders.</p><a class="btn secondary" href="trips.php#ann">View</a></div>
  </div>
</div></body></html>
