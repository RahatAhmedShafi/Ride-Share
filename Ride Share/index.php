<?php require_once __DIR__.'/config/db.php'; require_once __DIR__.'/lib/util.php'; ?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>UniVroom</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="container">
  <div class="nav">
    <div class="row" style="gap:12px;">
      <strong style="font-size:20px;">🚗 UniVroom</strong>
      <span class="tag">Ride sharing for campus</span>
    </div>
    <div class="row">
      <?php if (is_logged_in()): $u=current_user(); ?>
        <span class="tag"><?=htmlspecialchars($u['email'])?> (<?=htmlspecialchars($u['role'])?>)</span>
        <a class="btn secondary" href="trips.php">Trips</a>
        <a class="btn" href="<?= $u['role']==='rider' ? 'dashboard_rider.php' : 'dashboard_user.php'?>">Dashboard</a>
        <a class="btn secondary" href="logout.php">Logout</a>
      <?php else: ?>
        <a class="btn secondary" href="login.php">Login</a>
        <a class="btn" href="register.php">Register</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="grid grid-2">
    <div class="card">
      <h2>From – To</h2>
      <p class="tag">Live map search (placeholder) + GPS access</p>
      <form class="grid" action="ride_request.php" method="get">
        <div>
          <label>Pickup (lat,lng)</label>
          <input class="input" name="from" placeholder="23.8103,90.4125" required>
        </div>
        <div>
          <label>Dropoff (lat,lng)</label>
          <input class="input" name="to" placeholder="23.7500,90.3700" required>
        </div>
        <button class="btn">Request Ride</button>
      </form>
      <p style="margin-top:10px;color:var(--sub);font-size:14px">On a real app you'd embed a JS map (Leaflet/Mapbox) and call <code>navigator.geolocation.getCurrentPosition</code>.</p>
    </div>

    <div class="grid">
      <div class="card">
        <h3>Share Ride</h3>
        <p>Post your route and pickup to share a ride with campus peers.</p>
        <a class="btn" href="<?= is_logged_in() ? 'ride_request.php' : 'login.php'?>">Start</a>
      </div>
      <div class="card">
        <h3>Sell Products</h3>
        <p>List books, electronics, accessories for sale.</p>
        <a class="btn" href="<?= is_logged_in() ? 'products.php' : 'login.php'?>">Sell now</a>
      </div>
    </div>
  </div>

  <div class="footer">© <?=date('Y')?> UniVroom</div>
</div>
</body>
</html>
