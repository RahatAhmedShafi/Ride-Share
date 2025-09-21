<?php
require_once __DIR__.'/config/db.php'; require_once __DIR__.'/lib/util.php'; require_login();
$u=current_user();
if ($u['role']==='rider') {
  $sql="SELECT ri.*, p.final_amount, ROUND(p.final_amount*0.05,2) AS bonus_amount, p.currency
        FROM rides ri LEFT JOIN payments p ON p.ride_id=ri.id
        WHERE ri.rider_id=? ORDER BY ri.started_at DESC";
  $stmt=$pdo->prepare($sql); $stmt->execute([$u['id']]); $rows=$stmt->fetchAll();
} else {
  $sql="SELECT ri.*, p.base_amount, p.discount_amount, p.final_amount, p.currency
        FROM rides ri LEFT JOIN payments p ON p.ride_id=ri.id
        WHERE ri.user_id=? ORDER BY ri.started_at DESC";
  $stmt=$pdo->prepare($sql); $stmt->execute([$u['id']]); $rows=$stmt->fetchAll();
}
$ann=$pdo->query("SELECT * FROM announcements ORDER BY pinned DESC, created_at DESC LIMIT 10")->fetchAll();
?>
<!doctype html><html><head><meta charset="utf-8"><title>Trips – UniVroom</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="container">
  <div class="nav"><a href="index.php">UniVroom</a><a class="btn secondary" href="<?= $u['role']==='rider'?'dashboard_rider.php':'dashboard_user.php'?>">Back</a></div>

  <div class="card">
    <h3>Trip History</h3>
    <table class="table">
      <tr>
        <th>ID</th><th>Status</th><th>Started</th><th>Completed</th>
        <?php if($u['role']==='rider'): ?><th>Final</th><th>Bonus</th><?php else: ?><th>Base</th><th>Discount</th><th>Final</th><?php endif; ?>
      </tr>
      <?php foreach($rows as $r): ?>
      <tr>
        <td>#<?=$r['id']?></td>
        <td><?=$r['status']?></td>
        <td><?=htmlspecialchars($r['started_at'])?></td>
        <td><?=htmlspecialchars($r['completed_at'])?></td>
        <?php if($u['role']==='rider'): ?>
          <td><?=number_format((float)($r['final_amount']??0),2)?> <?=$r['currency']??'BDT'?></td>
          <td><?=number_format((float)($r['bonus_amount']??0),2)?></td>
        <?php else: ?>
          <td><?=number_format((float)($r['base_amount']??0),2)?></td>
          <td><?=number_format((float)($r['discount_amount']??0),2)?></td>
          <td><?=number_format((float)($r['final_amount']??0),2)?> <?=$r['currency']??'BDT'?></td>
        <?php endif; ?>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>

  <div id="ann" class="card" style="margin-top:16px;">
    <h3>Announcements</h3>
    <ul>
      <?php foreach($ann as $a): ?>
        <li><strong><?=htmlspecialchars($a['title'])?></strong> — <span style="color:var(--sub)"><?=htmlspecialchars($a['body'])?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
</div></body></html>
