<?php
declare(strict_types=1);
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | LPU Sports Management</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <style>
    :root{--primary:#f68222;--primary-dark:#c35f18;--text:#242123;--muted:#5c404a;--white:#fff}
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:"Poppins",Arial,sans-serif;background:linear-gradient(135deg,rgba(246,130,34,.88),rgba(36,33,35,.92)),url("https://images.unsplash.com/photo-1517649763962-0c623066013b?auto=format&fit=crop&w=1600&q=80") center/cover no-repeat;min-height:100vh;color:var(--text)}
    .container{width:min(1100px,92%);margin:0 auto}
    .top-nav{position:sticky;top:0;z-index:100;background:rgba(255,255,255,.95);backdrop-filter:blur(8px);border-bottom:1px solid #f2d9c7}
    .nav-inner{display:flex;justify-content:space-between;align-items:center;padding:14px 0;gap:14px;flex-wrap:wrap}
    .logo{color:var(--primary);font-weight:700;text-decoration:none}
    .nav-links{display:flex;gap:10px;flex-wrap:wrap}
    .nav-link{text-decoration:none;color:#7f4d33;border:1px solid #efceb8;border-radius:999px;padding:7px 12px;font-size:.86rem;font-weight:600;background:#fff9f4}
    .nav-link.active{background:var(--primary);color:#fff;border-color:var(--primary)}
    .page-content{min-height:calc(100vh - 67px);display:grid;place-items:center;padding:20px}
    .auth-wrapper{width:min(980px,100%);display:grid;grid-template-columns:1.1fr .9fr;border-radius:20px;overflow:hidden;box-shadow:0 22px 55px rgba(0,0,0,.26)}
    .auth-info{background:linear-gradient(145deg,rgba(36,33,35,.84),rgba(246,130,34,.8)),url("https://images.unsplash.com/photo-1526676037777-05a232554f77?auto=format&fit=crop&w=1200&q=80") center/cover no-repeat;color:#fff4ea;padding:34px 30px;display:flex;flex-direction:column;justify-content:space-between;min-height:560px}
    .auth-info p{color:#ffe4cc}
    .info-list{list-style:none;display:grid;gap:10px;font-size:.92rem}
    .auth-card{background:rgba(255,255,255,.95);padding:30px 26px}
    .brand{text-align:center;margin-bottom:18px}
    .brand h1{font-size:1.2rem;color:var(--primary)}
    label{display:block;margin-bottom:6px;font-weight:600;font-size:.9rem}
    input{width:100%;padding:12px 13px;border:1px solid #d9e3f2;border-radius:10px;font-family:inherit;font-size:.95rem;margin-bottom:12px}
    .role-toggle{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:12px}
    .role-toggle input{display:none}
    .role-toggle label{margin:0;padding:10px 12px;border:1px solid #efceb8;border-radius:10px;background:#fff9f4;color:#7f4d33;text-align:center;cursor:pointer;font-size:.88rem;font-weight:600}
    .role-toggle input:checked + label{background:var(--primary);color:#fff;border-color:var(--primary)}
    .btn{width:100%;border:none;background:var(--primary);color:var(--white);padding:12px;border-radius:10px;font-weight:700;cursor:pointer}
    .error{background:#ffe9e9;border:1px solid #ffb8b8;color:#8f1b1b;padding:10px;border-radius:8px;margin-bottom:12px}
    .ok{background:#e8f7e8;border:1px solid #9dd8a9;color:#0c5f28;padding:10px;border-radius:8px;margin-bottom:12px}
    @media (max-width:880px){.auth-wrapper{grid-template-columns:1fr}.auth-info{min-height:auto}}
  </style>
</head>
<body>
  <header class="top-nav">
    <div class="container nav-inner">
      <a class="logo" href="index.php"><i class="fa-solid fa-trophy"></i> LPU Sports Management</a>
      <nav class="nav-links">
        <a class="nav-link" href="index.php"><i class="fa-solid fa-house"></i> Home</a>
        <a class="nav-link active" href="login.php"><i class="fa-solid fa-right-to-bracket"></i> Login</a>
        <a class="nav-link" href="register.php"><i class="fa-solid fa-user-plus"></i> Register</a>
      </nav>
    </div>
  </header>
  <main class="page-content">
    <section class="auth-wrapper">
      <aside class="auth-info">
        <div>
          <h2>LPU Sports Portal</h2>
          <p>Access your athlete profile, event registrations, practice sessions, and tournament schedules from one dashboard.</p>
          <ul class="info-list">
            <li><i class="fa-solid fa-futbol"></i> Live fixtures and score tracking</li>
            <li><i class="fa-solid fa-medal"></i> Inter-department competitions</li>
            <li><i class="fa-solid fa-calendar-check"></i> Smart training schedules</li>
          </ul>
        </div>
      </aside>
      <section class="auth-card">
        <div class="brand"><h1><i class="fa-solid fa-right-to-bracket"></i> LPU Sports Login</h1><p>Sign in to your sports dashboard</p></div>
        <?php if (!empty($_SESSION["flash_error"])): ?><div class="error"><?= htmlspecialchars($_SESSION["flash_error"]) ?></div><?php unset($_SESSION["flash_error"]); endif; ?>
        <?php if (!empty($_SESSION["flash_success"])): ?><div class="ok"><?= htmlspecialchars($_SESSION["flash_success"]) ?></div><?php unset($_SESSION["flash_success"]); endif; ?>
        <form action="login_process.php" method="post">
          <label>Login As</label>
          <div class="role-toggle">
            <input type="radio" id="login_student" name="role" value="student" checked>
            <label for="login_student"><i class="fa-solid fa-user-graduate"></i> Student</label>
            <input type="radio" id="login_staff" name="role" value="coach">
            <label for="login_staff"><i class="fa-solid fa-user-tie"></i> Coach</label>
          </div>
          <label for="email">Email</label>
          <input id="email" name="email" type="email" required>
          <label for="password">Password</label>
          <input id="password" name="password" type="password" required>
          <button class="btn" type="submit"><i class="fa-solid fa-arrow-right-to-bracket"></i> Login</button>
        </form>
      </section>
    </section>
  </main>
</body>
</html>
