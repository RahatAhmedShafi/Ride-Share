<?php require_once __DIR__.'/config/db.php'; require_once __DIR__.'/lib/util.php'; require_login(); $u=current_user(); if($u['role']!=='user'){redirect('dashboard_rider.php');} $f=get_flash(); ?>
<!doctype html><html><head><meta charset="utf-8"><title>User Dashboard – UniVroom</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="container">
  <div class="nav"><a href="index.php">UniVroom</a><div class="row"><a class="btn secondary" href="trips.php">Trips</a><a class="btn secondary" href="products.php">Sell</a><a class="btn secondary" href="profile.php">My Account</a><a class="btn" href="logout.php">Logout</a></div></div>
  <?php if($f): ?><div class="flash <?=$f['t']?>"><?=$f['m']?></div><?php endif; ?>
  <div class="grid grid-2">
    <div class="card"><h3>Request a Ride</h3><p>Set pickup/dropoff coordinates.</p><a class="btn" href="ride_request.php">New Request</a></div>
    <div class="card"><h3>SOS</h3><p>Get help from UniVroom or call 999.</p><a class="btn" href="sos.php">Open SOS</a></div>
    <div class="card"><h3>Report Ride</h3><p>Fare issues or misbehavior.</p><a class="btn" href="report.php">Report</a></div>
    <div class="card"><h3>Announcements</h3><p>Admin & rider updates.</p><a class="btn secondary" href="trips.php#ann">View</a></div>
  </div>
</div></body></html>
