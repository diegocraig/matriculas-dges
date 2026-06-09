<?php
require_once __DIR__ . '/config.php';
session_name(SESSION_NM);
session_start();

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['usuario'] ?? '');
    $p = trim($_POST['contrasena'] ?? '');
    if ($u === AUTH_USER && $p === AUTH_PASS) {
        $_SESSION['ok'] = true;
        header('Location: /matriculas/');
        exit;
    }
    $err = 'Usuario o contraseña incorrectos.';
}
if (!empty($_SESSION['ok'])) {
    header('Location: /matriculas/');
    exit;
}
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ingresar — <?= APP_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#F4EDD8;--card:#EDE4CC;--border:#C8B99A;
  --primary:#7B6248;--primary-h:#5E4A35;
  --text:#3C2A14;--muted:#7A6A5A;
  --white:#FDFAF4;--danger:#A0522D;
}
body{font-family:'Barlow',sans-serif;background:var(--bg);min-height:100vh;display:flex;align-items:center;justify-content:center;}
.card{background:var(--card);border:1px solid var(--border);border-radius:12px;padding:40px 44px;width:100%;max-width:380px;box-shadow:0 4px 20px rgba(60,42,20,.12);}
.brand{text-align:center;margin-bottom:28px;}
.brand-icon{font-size:36px;margin-bottom:8px;}
.brand h1{font-size:1.25rem;font-weight:700;color:var(--text);}
.brand p{font-size:.85rem;color:var(--muted);margin-top:4px;}
label{display:block;font-size:.85rem;font-weight:600;color:var(--text);margin-bottom:5px;}
input{width:100%;padding:10px 14px;border:1px solid var(--border);border-radius:7px;background:var(--white);font-family:'Barlow',sans-serif;font-size:.95rem;color:var(--text);outline:none;transition:border-color .2s;}
input:focus{border-color:var(--primary);}
.field{margin-bottom:18px;}
.btn{width:100%;padding:11px;background:var(--primary);color:var(--white);border:none;border-radius:7px;font-family:'Barlow',sans-serif;font-size:1rem;font-weight:600;cursor:pointer;transition:background .2s;margin-top:6px;}
.btn:hover{background:var(--primary-h);}
.error{background:#f9ede8;border:1px solid #d9a090;color:var(--danger);border-radius:7px;padding:10px 14px;font-size:.88rem;margin-bottom:16px;}
</style>
</head>
<body>
<div class="card">
  <div class="brand">
    <div class="brand-icon">🎓</div>
    <h1><?= APP_NAME ?></h1>
    <p>Sistema de Planificación – DGES Corrientes</p>
  </div>
  <?php if ($err): ?>
  <div class="error"><?= htmlspecialchars($err) ?></div>
  <?php endif; ?>
  <form method="post">
    <div class="field">
      <label for="usuario">Usuario</label>
      <input type="text" id="usuario" name="usuario" autocomplete="username" autofocus>
    </div>
    <div class="field">
      <label for="contrasena">Contraseña</label>
      <input type="password" id="contrasena" name="contrasena" autocomplete="current-password">
    </div>
    <button type="submit" class="btn">Ingresar</button>
  </form>
</div>
</body>
</html>
