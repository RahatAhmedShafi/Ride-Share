<?php
// logout.php
require_once __DIR__.'/config/db.php';  // ensures session_start()
require_once __DIR__.'/lib/util.php';

// Wipe all session data (keep session alive long enough for redirect)
$_SESSION = [];

// Kill the session cookie (important for some browsers)
if (ini_get('session.use_cookies')) {
  $p = session_get_cookie_params();
  setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// Destroy the session storage
session_destroy();

// Optional: start a fresh session just for a flash message
session_start();
set_flash('You have been logged out.', 'success');

redirect('index.php');
