<?php
/* No session guard here: this is a public login entry for Admin */
?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login</title>
<style>
body { margin:0; height:100vh; font-family:system-ui,-apple-system,"Segoe UI",Arial; background:#0b1220; color:#e2e8f0; display:flex; align-items:center; justify-content:center; }
.box { width:380px; background:rgba(255,255,255,.06); backdrop-filter:blur(8px); border:1px solid rgba(148,163,184,.15); border-radius:14px; box-shadow:0 18px 36px rgba(2,6,23,.35); padding:24px; }
.title { text-align:center; margin:0 0 6px; color:#fff; }
.sub { text-align:center; font-size:13px; color:#cbd5e1; margin-bottom:16px; }
label { font-size:13px; font-weight:600; color:#e2e8f0; display:block; margin:10px 0 6px; }
input { width:100%; padding:12px; border-radius:8px; border:1px solid #334155; background:#0f172a; color:#e2e8f0; }
input:focus { outline:none; border-color:#ef4444; box-shadow:0 0 0 2px rgba(239,68,68,.25); }
.password-wrap { position:relative; }
.password-wrap span { position:absolute; right:12px; top:50%; transform:translateY(-50%); cursor:pointer; color:#94a3b8; }
button { width:100%; padding:12px; border:none; border-radius:8px; color:#fff; font-weight:700; background:linear-gradient(90deg,#ef4444,#f59e0b); cursor:pointer; }
button:hover { filter:brightness(1.1); }
.back { text-align:center; margin-top:12px; }
.back a { color:#60a5fa; text-decoration:none; font-weight:600; }
</style>
</head>
<body>
<div class="box">
  <h2 class="title">Admin Portal</h2>
  <div class="sub">Secure Access</div>
  <form method="POST" action="../auth/login_process.php">
    <input type="hidden" name="user_type" value="admin">
    <label>Email</label>
    <input type="text" name="email" required>
    <label>Password</label>
    <div class="password-wrap">
      <input type="password" id="password" name="password" required>
      <span onclick="togglePassword()">👁</span>
    </div>
    <button type="submit">Login</button>
    <div class="back"><a href="../index.php">← Employee Login</a></div>
  </form>
</div>
<script>
function togglePassword(){ const p=document.getElementById('password'); p.type=p.type==='password'?'text':'password'; }
</script>
</body>
</html>
