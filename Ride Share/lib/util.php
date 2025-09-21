<?php
// lib/util.php
function redirect($path) {
  header("Location: $path");
  exit;
}

function is_logged_in() {
  return isset($_SESSION['user']);
}

function require_login() {
  if (!is_logged_in()) redirect('login.php');
}

function current_user() {
  return $_SESSION['user'] ?? null;
}

function set_flash($msg, $type='success') {
  $_SESSION['flash'] = ['m'=>$msg,'t'=>$type];
}
function get_flash() {
  $f = $_SESSION['flash'] ?? null;
  unset($_SESSION['flash']);
  return $f;
}

function csrf_token() {
  if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
  }
  return $_SESSION['csrf'];
}
function csrf_check($token) {
  return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token ?? '');
}

// institutional email quick check (DB trigger enforces too)
function is_institutional_email($email) {
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
  $domain = substr(strrchr($email, "@"), 1);
  return (bool)preg_match('/(\.ac(\.|$))|(\.edu(\.|$))/', $domain);
}
