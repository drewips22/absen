<?php
session_start();
require_once __DIR__ . "/db.php";

function current_user(){ return $_SESSION['user'] ?? null; }
function require_login(){ if(!current_user()){ header("Location: index.php?action=login"); exit; } }
function is_role($r){ return isset($_SESSION['user']) && $_SESSION['user']['role']===$r; }

if (($_GET['action'] ?? '') === 'do_login' && $_SERVER['REQUEST_METHOD']==='POST'){
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $stmt = $pdo->prepare("SELECT * FROM users WHERE email=?");
  $stmt->execute([$email]); $u = $stmt->fetch();
  if($u && password_verify($password, $u['password_hash'])){
    $_SESSION['user'] = $u;
    header("Location: index.php"); exit;
  } else {
    $_SESSION['flash'] = "Email atau password salah.";
    header("Location: index.php?action=login"); exit;
  }
}

if (($_GET['action'] ?? '') === 'logout'){
  session_destroy(); header("Location: index.php?action=login"); exit;
}
