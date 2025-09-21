<?php
require_once __DIR__.'/config/db.php'; require_once __DIR__.'/lib/util.php'; require_login();
$u=current_user(); if($u['role']!=='rider') redirect('dashboard_user.php'); $f=get_flash();

if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) { set_flash('Invalid CSRF','error'); redirect('vehicle.php'); }
  $type = $_POST['vehicle_type'] ?? 'Bike';
  $brand = trim($_POST['brand'] ?? '');
  $model = trim($_POST['model'] ?? '');
  $chassis = trim($_POST['chassis_number'] ?? '');
  $reg = trim($_POST['reg_card_number'] ?? '');
  $plate = trim($_POST['number_plate'] ?? '');

  // Upsert: try update else insert
  $exists = $pdo->prepare("SELECT id FROM vehicles WHERE rider_id=?");
  $exists->execute([$u['id']]); $v=$exists->fetch();

  if ($v) {
    $stmt=$pdo->prepare("UPDATE vehicles SET vehicle_type=?,brand=?,model=?,chassis_number=?,reg_card_number=?,number_plate=? WHERE id=?");
    $stmt->execute([$type,$brand,$model,$chassis,$reg,$plate,$v['id']]);
  } else {
    $stmt=$pdo->prepare("INSERT INTO vehicles (rider_id,vehicle_type,brand,model,chassis_number,reg_card_number,number_plate) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([$u['id'],$type,$brand,$model,$chassis,$reg,$plate]);
  }
  set_flash('Vehicle saved','success'); redirect('vehicle.php');
}

$stmt=$pdo->prepare("SELECT * FROM vehicles WHERE rider_id=?"); $stmt->execute([$u['id']]); $veh=$stmt->fetch();
?>
<!doctype html><html><head><meta charset="utf-8"><title>My Vehicle – UniVroom</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="container">
  <div class="nav"><a href="index.php">UniVroom</a><a class="btn secondary" href="dashboard_rider.php">Back</a></div>
  <?php if($f): ?><div class="flash <?=$f['t']?>"><?=$f['m']?></div><?php endif; ?>
  <div class="card">
    <h3>Vehicle</h3>
    <form method="post" class="grid grid-2">
      <input type="hidden" name="csrf" value="<?=csrf_token()?>">
      <div>
        <label>Type</label>
        <select class="input" name="vehicle_type">
          <option <?=$veh && $veh['vehicle_type']==='Bike'?'selected':''?>>Bike</option>
          <option <?=$veh && $veh['vehicle_type']==='Car'?'selected':''?>>Car</option>
        </select>
      </div>
      <div><label>Brand</label><input class="input" name="brand" value="<?=htmlspecialchars($veh['brand'] ?? '')?>"></div>
      <div><label>Model</label><input class="input" name="model" value="<?=htmlspecialchars($veh['model'] ?? '')?>"></div>
      <div><label>Chassis No.</label><input class="input" name="chassis_number" value="<?=htmlspecialchars($veh['chassis_number'] ?? '')?>"></div>
      <div><label>Reg Card No.</label><input class="input" name="reg_card_number" value="<?=htmlspecialchars($veh['reg_card_number'] ?? '')?>"></div>
      <div><label>Number Plate</label><input class="input" name="number_plate" value="<?=htmlspecialchars($veh['number_plate'] ?? '')?>"></div>
      <button class="btn">Save</button>
    </form>
  </div>
</div></body></html>
