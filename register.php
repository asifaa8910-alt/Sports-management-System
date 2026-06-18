<?php
declare(strict_types=1);
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register | LPU Sports Management</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <style>
    :root{--primary:#f68222;--primary-dark:#c35f18;--text:#242123;--muted:#5c404a;--white:#fff}
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:"Poppins",Arial,sans-serif;background:linear-gradient(135deg,rgba(246,130,34,.88),rgba(36,33,35,.92)),url("https://images.unsplash.com/photo-1517466787929-bc90951d0974?auto=format&fit=crop&w=1600&q=80") center/cover no-repeat;min-height:100vh;color:var(--text)}
    .container{width:min(1100px,92%);margin:0 auto}
    .top-nav{position:sticky;top:0;z-index:100;background:rgba(255,255,255,.95);backdrop-filter:blur(8px);border-bottom:1px solid #f2d9c7}
    .nav-inner{display:flex;justify-content:space-between;align-items:center;padding:14px 0;gap:14px;flex-wrap:wrap}
    .logo{color:var(--primary);font-weight:700;text-decoration:none}
    .nav-links{display:flex;gap:10px;flex-wrap:wrap}
    .nav-link{text-decoration:none;color:#7f4d33;border:1px solid #efceb8;border-radius:999px;padding:7px 12px;font-size:.86rem;font-weight:600;background:#fff9f4}
    .nav-link.active{background:var(--primary);color:#fff;border-color:var(--primary)}
    .page-content{min-height:calc(100vh - 67px);display:grid;place-items:center;padding:20px}
    .auth-wrapper{width:min(1100px,100%);display:grid;grid-template-columns:1fr 1fr;border-radius:20px;overflow:hidden;box-shadow:0 22px 55px rgba(0,0,0,.28)}
    .side-panel{background:linear-gradient(160deg,rgba(246,130,34,.83),rgba(36,33,35,.88)),url("https://images.unsplash.com/photo-1517649763962-0c623066013b?auto=format&fit=crop&w=1300&q=80") center/cover no-repeat;color:#fff4ea;padding:34px 30px;display:flex;flex-direction:column;justify-content:space-between;min-height:620px}
    .side-panel p{color:#ffe4cc}
    .benefits{list-style:none;display:grid;gap:9px;font-size:.92rem}
    .auth-card{background:rgba(255,255,255,.96);padding:30px 26px}
    .brand{text-align:center;margin-bottom:18px}
    .brand h1{font-size:1.2rem;color:var(--primary)}
    .grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    .field.full{grid-column:1/-1}
    label{display:block;margin-bottom:6px;font-weight:600;font-size:.9rem}
    input,select{width:100%;padding:12px 13px;border:1px solid #d9e3f2;border-radius:10px;font-family:inherit;font-size:.95rem;background:#fff}
    .role-toggle{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:12px}
    .role-toggle input{display:none}
    .role-toggle label{margin:0;padding:10px 12px;border:1px solid #efceb8;border-radius:10px;background:#fff9f4;color:#7f4d33;text-align:center;cursor:pointer;font-size:.88rem;font-weight:600}
    .role-toggle input:checked + label{background:var(--primary);color:#fff;border-color:var(--primary)}
    .btn{width:100%;border:none;background:var(--primary);color:#fff;padding:12px;border-radius:10px;font-weight:700;cursor:pointer;margin-top:10px}
    .error{background:#ffe9e9;border:1px solid #ffb8b8;color:#8f1b1b;padding:10px;border-radius:8px;margin-bottom:12px}
    @media (max-width:980px){.auth-wrapper{grid-template-columns:1fr}.side-panel{min-height:auto}}
    @media (max-width:560px){.grid{grid-template-columns:1fr}}
  </style>
</head>
<body>
  <header class="top-nav">
    <div class="container nav-inner">
      <a class="logo" href="index.php"><i class="fa-solid fa-trophy"></i> LPU Sports Management</a>
      <nav class="nav-links">
        <a class="nav-link" href="index.php"><i class="fa-solid fa-house"></i> Home</a>
        <a class="nav-link" href="login.php"><i class="fa-solid fa-right-to-bracket"></i> Login</a>
        <a class="nav-link active" href="register.php"><i class="fa-solid fa-user-plus"></i> Register</a>
      </nav>
    </div>
  </header>
  <main class="page-content">
    <section class="auth-wrapper">
      <aside class="side-panel">
        <div>
          <h2>Join LPU Sports Community</h2>
          <p>Create your profile and unlock tournament registrations, team trials, and performance analytics.</p>
          <ul class="benefits">
            <li><i class="fa-solid fa-clipboard-check"></i> Quick event enrollment and team invites</li>
            <li><i class="fa-solid fa-dumbbell"></i> Training slots and practice session booking</li>
            <li><i class="fa-solid fa-chart-simple"></i> Stats and leaderboard tracking</li>
          </ul>
        </div>
      </aside>
      <section class="auth-card">
        <div class="brand"><h1><i class="fa-solid fa-user-plus"></i> Register for LPU Sports</h1><p>Create your account to join events and teams</p></div>
        <?php if (!empty($_SESSION["flash_error"])): ?><div class="error"><?= htmlspecialchars($_SESSION["flash_error"]) ?></div><?php unset($_SESSION["flash_error"]); endif; ?>
        <form action="register_process.php" method="post">
          <label>Register As</label>
          <div class="role-toggle">
            <input type="radio" id="reg_student" name="role" value="student" checked>
            <label for="reg_student"><i class="fa-solid fa-user-graduate"></i> Student</label>
            <input type="radio" id="reg_staff" name="role" value="coach">
            <label for="reg_staff"><i class="fa-solid fa-user-tie"></i> Coach</label>
          </div>
          <div class="grid">
            <div class="field"><label for="first_name">First Name</label><input id="first_name" name="first_name" type="text" required></div>
            <div class="field"><label for="last_name">Last Name</label><input id="last_name" name="last_name" type="text" required></div>
            <div class="field full"><label for="email">Email Address</label><input id="email" name="email" type="email" required></div>
            <div class="field"><label for="reg_no">Registration No.</label><input id="reg_no" name="reg_no" type="text" required></div>
            <div class="field"><label for="sport">Preferred Sport</label><select id="sport" name="sport" required><option value="">Select sport</option><option>Football</option><option>Cricket</option><option>Basketball</option><option>Badminton</option><option>Athletics</option></select></div>
            <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" minlength="8" required></div>
            <div class="field"><label for="confirm_password">Confirm Password</label><input id="confirm_password" name="confirm_password" type="password" minlength="8" required></div>
          </div>
          <button class="btn" type="submit"><i class="fa-solid fa-user-check"></i> Register</button>
        </form>
      </section>
    </section>
  </main>
</body>
</html>
