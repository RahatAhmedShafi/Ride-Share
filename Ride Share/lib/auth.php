<?php
// lib/auth.php
require_once __DIR__ . '/../config/db.php';

function find_user_by_email($email) {
  global $pdo;
  $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
  $stmt->execute([$email]);
  return $stmt->fetch();
}

function create_user($role, $email, $password, $name) {
  global $pdo;
  $hash = password_hash($password, PASSWORD_BCRYPT);
  $stmt = $pdo->prepare("INSERT INTO users (role, email, password_hash, name) VALUES (?,?,?,?)");
  $stmt->execute([$role, $email, $hash, $name]);
  $id = $pdo->lastInsertId();

  // if role=rider ensure riders row (your SQL also has a trigger for this)
  if ($role === 'rider') {
    $pdo->prepare("INSERT IGNORE INTO riders (user_id) VALUES (?)")->execute([$id]);
  }
  return $id;
}

function verify_password($plain, $hash) {
  return password_verify($plain, $hash);
}
