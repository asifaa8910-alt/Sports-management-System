<?php
declare(strict_types=1);
session_start();
$isLoggedIn = isset($_SESSION["user_id"]);
$studentName = $isLoggedIn ? ($_SESSION["first_name"] ?? "Student") : "";
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LPU Sports Management</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <style>
    :root {
      --primary: #f68222;
      --primary-dark: #c35f18;
      --text: #242123;
      --muted: #5c404a;
      --white: #fff;
      --card: #f3d6bc
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box
    }

    body {
      font-family: "Poppins", Arial, sans-serif;
      background: #fdfdfd;
      color: var(--text);
      line-height: 1.6
    }

    .container {
      width: min(1100px, 92%);
      margin: 0 auto
    }

    header {
      background: rgba(255, 255, 255, .96);
      border-bottom: 1px solid #dbe5f4;
      backdrop-filter: blur(8px);
      position: sticky;
      top: 0;
      z-index: 100
    }

    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 16px 0;
      gap: 16px;
      flex-wrap: wrap
    }

    .logo {
      font-size: 1.1rem;
      font-weight: 800;
      color: var(--primary);
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none
    }

    .logo-mark {
      width: 35px;
      height: 35px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid rgba(246, 130, 34, .28)
    }

    nav ul {
      list-style: none;
      display: flex;
      gap: 18px;
      flex-wrap: wrap;
      align-items: center
    }

    nav a {
      text-decoration: none;
      color: var(--text);
      font-weight: 600;
      font-size: .95rem
    }

    .auth-actions {
      display: flex;
      gap: 10px;
      align-items: center;
      flex-wrap: wrap
    }

    .btn {
      text-decoration: none;
      padding: 10px 16px;
      border-radius: 10px;
      font-weight: 700;
      border: 1px solid transparent;
      font-size: .92rem;
      display: inline-flex;
      gap: 8px;
      align-items: center
    }

    .btn-login {
      color: var(--primary);
      border-color: var(--primary);
      background: var(--white)
    }

    .btn-register {
      background: var(--primary);
      color: var(--white)
    }

    .hero {
      padding: 80px 0 60px;
      background: linear-gradient(120deg, rgba(246, 130, 34, .92) 0%, rgba(195, 95, 24, .9) 52%, rgba(36, 33, 35, .96) 100%), url("https://images.unsplash.com/photo-1461896836934-ffe607ba8211?auto=format&fit=crop&w=1700&q=80") center/cover no-repeat;
      color: #f8fbff
    }

    .hero-grid {
      display: grid;
      grid-template-columns: 1.15fr .85fr;
      gap: 30px;
      align-items: center
    }

    .hero-tag {
      color: #fff;
      font-weight: 700;
      margin-bottom: 10px;
      text-transform: uppercase;
      letter-spacing: .8px;
      font-size: .82rem
    }

    .hero h1 {
      font-size: clamp(2rem, 4.4vw, 3rem);
      line-height: 1.2;
      margin-bottom: 16px
    }

    .hero p {
      color: #dbe9ff;
      max-width: 640px;
      margin-bottom: 28px
    }

    .hero-buttons {
      display: flex;
      gap: 12px;
      flex-wrap: wrap
    }

    .btn-primary {
      background: #242123;
      color: #fff
    }

    .btn-secondary {
      background: rgba(255, 255, 255, .12);
      color: #f8fbff;
      border-color: rgba(255, 255, 255, .35)
    }

    .hero-card {
      background: rgba(255, 255, 255, .12);
      border: 1px solid rgba(255, 255, 255, .22);
      border-radius: 16px;
      padding: 16px;
      backdrop-filter: blur(6px)
    }

    .hero-card img {
      width: 100%;
      height: 230px;
      object-fit: cover;
      border-radius: 12px;
      margin-bottom: 12px
    }

    .hero-card p {
      margin: 0;
      color: #dfebff;
      font-size: .9rem
    }

    .notice {
      margin-bottom: 14px;
      padding: 12px;
      border-radius: 10px;
      background: #e8f7e8;
      color: #0c5f28;
      border: 1px solid #9dd8a9
    }

    .highlights {
      padding: 50px 0 30px
    }

    .section-title {
      margin-bottom: 20px;
      font-size: 1.4rem
    }

    .cards {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 16px
    }

    .card {
      background: #fff;
      border: 1px solid var(--card);
      border-radius: 14px;
      padding: 18px;
      box-shadow: 0 6px 20px rgba(2, 30, 84, .06)
    }

    .card i {
      font-size: 1.35rem;
      color: var(--primary);
      margin-bottom: 10px
    }

    .card p {
      color: var(--muted);
      font-size: .92rem
    }

    .gallery {
      padding: 15px 0 60px
    }

    .gallery-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 18px;
    }

    .gallery-item {
      position: relative;
      border-radius: 14px;
      overflow: hidden;
      height: 230px;
      box-shadow: 0 6px 15px rgba(2, 30, 84, .06);
      cursor: pointer;
    }

    .gallery-item img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.5s ease;
      display: block;
    }

    .gallery-item:hover img {
      transform: scale(1.08);
    }

    .gallery-overlay {
      position: absolute;
      inset: 0;
      background: linear-gradient(to top, rgba(11, 18, 32, 0.85) 0%, transparent 60%);
      display: flex;
      flex-direction: column;
      justify-content: flex-end;
      padding: 22px;
      color: #fff;
      transition: all 0.4s ease;
      border-radius: 14px;
    }

    .gallery-item:hover .gallery-overlay {
      background: linear-gradient(to top, rgba(195, 95, 24, 0.95) 0%, rgba(246, 130, 34, 0.4) 100%);
    }

    .gallery-overlay h4 {
      font-size: 1.25rem;
      margin-bottom: 5px;
      font-weight: 700;
      text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5);
    }

    .gallery-overlay p {
      font-size: 0.95rem;
      color: #eef4ff;
      margin: 0;
      transform: translateY(15px);
      opacity: 0;
      transition: all 0.4s ease;
      text-shadow: 0 1px 3px rgba(0, 0, 0, 0.5);
    }

    .gallery-item:hover .gallery-overlay p {
      transform: translateY(0);
      opacity: 1;
    }

    footer {
      margin-top: 8px;
      background: #0b1220;
      color: #cbd5e1;
      padding: 24px 0;
      text-align: center;
      font-size: .92rem
    }

    @media (max-width:700px) {

      .hero-grid,
      .cards,
      .gallery-grid {
        grid-template-columns: 1fr
      }
    }
  </style>
</head>

<body>
  <header>
    <div class="container navbar">
      <a class="logo" href="index.php"><img class="logo-mark" src="lpu_logo.png" alt="LPU logo"><span>LPU Sports
          Management</span></a>
      <nav>
        <ul>
          <li><a href="index.php"><i class="fa-solid fa-house"></i> Home</a></li>
          <li><a href="events.php"><i class="fa-solid fa-calendar-days"></i> Events</a></li>
          <li><a href="contact.php"><i class="fa-solid fa-phone"></i> Contact</a></li>
        </ul>
      </nav>
      <div class="auth-actions">
        <a href="admin_dashboard.php" class="btn" style="background:#242123;color:#fff;"><i
            class="fa-solid fa-user-gear"></i> Admin Portal</a>
        <?php if ($isLoggedIn): ?>
          <span><strong>Hi, <?= htmlspecialchars($studentName) ?></strong></span>
          <?php if (($_SESSION["role"] ?? "") === "student"): ?>
            <a href="student_dashboard.php" class="btn btn-login"><i class="fa-solid fa-chart-column"></i> Dashboard</a>
          <?php elseif (($_SESSION["role"] ?? "") === "coach"): ?>
            <a href="coach_dashboard.php" class="btn btn-login"><i class="fa-solid fa-chalkboard-user"></i> Coach Panel</a>
          <?php endif; ?>
          <a href="logout.php" class="btn btn-login"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        <?php else: ?>
          <a href="login.php" class="btn btn-login"><i class="fa-solid fa-right-to-bracket"></i> Login</a>
          <a href="register.php" class="btn btn-register"><i class="fa-solid fa-user-plus"></i> Register</a>
        <?php endif; ?>
      </div>
    </div>
  </header>
  <main>
    <section class="hero">
      <div class="container hero-grid">
        <div class="hero-content">
          <?php if (!empty($_SESSION["flash_success"])): ?>
            <div class="notice"><?= htmlspecialchars($_SESSION["flash_success"]) ?></div>
            <?php unset($_SESSION["flash_success"]); endif; ?>
          <p class="hero-tag">Welcome to LPU Sports</p>
          <h1>Train Hard, Compete Better, and Manage Every Match Digitally</h1>
          <p>A vibrant portal for students, coaches, and organizers to manage registrations, tournaments, schedules, and
            campus sports activities at Lovely Professional University.</p>
          <div class="hero-buttons">
            <a href="register.php" class="btn btn-primary"><i class="fa-solid fa-trophy"></i> Explore Events</a>
            <a href="login.php" class="btn btn-secondary"><i class="fa-solid fa-clock"></i> View Schedules</a>
          </div>
        </div>
        <div class="hero-card">
          <img src="https://images.unsplash.com/photo-1521412644187-c49fa049e84d?auto=format&fit=crop&w=1000&q=80"
            alt="Students playing sports">
          <h3><i class="fa-solid fa-medal"></i> LPU Championship Week</h3>
          <p>Live updates, fixtures, and team rankings in one place.</p>
        </div>
      </div>
    </section>
    <section class="highlights">
      <div class="container">
        <h2 class="section-title">Sports Highlights</h2>
        <div class="cards">
          <div class="card"><i class="fa-solid fa-futbol"></i>
            <h4>Multi-Sport Coverage</h4>
            <p>Track football, cricket, badminton, athletics, and many campus events.</p>
          </div>
          <div class="card"><i class="fa-solid fa-user-check"></i>
            <h4>Easy Registration</h4>
            <p>One-click participation for students with smart profile management.</p>
          </div>
          <div class="card"><i class="fa-solid fa-chart-line"></i>
            <h4>Performance Dashboard</h4>
            <p>Analyze player performance, team results, and progress instantly.</p>
          </div>
        </div>
      </div>
    </section>
    <section class="gallery">
      <div class="container">
        <h2 class="section-title">Campus Sports Gallery</h2>
        <div class="gallery-grid">

          <div class="gallery-item">
            <img src="https://images.unsplash.com/photo-1541534741688-6078c6bfb5c5?auto=format&fit=crop&w=900&q=80"
              alt="Athletics">
            <div class="gallery-overlay">
              <h4><i class="fa-solid fa-person-running"></i>Gym</h4>
              <p>Track sprints, hurdles, and relays.</p>
            </div>
          </div>

          <div class="gallery-item">
            <img src="https://images.unsplash.com/photo-1518611012118-696072aa579a?auto=format&fit=crop&w=900&q=80"
              alt="Basketball">
            <div class="gallery-overlay">
              <h4><i class="fa-solid fa-basketball"></i> Yoga</h4>
              <p>Fast-paced indoor court battles.</p>
            </div>
          </div>

          <div class="gallery-item">
            <img src="https://images.unsplash.com/photo-1546519638-68e109498ffc?auto=format&fit=crop&w=900&q=80"
              alt="Football">
            <div class="gallery-overlay">
              <h4><i class="fa-regular fa-futbol"></i> Basketball</h4>
              <p>Championship leagues and club matches.</p>
            </div>
          </div>

          <div class="gallery-item">
            <img src="https://images.unsplash.com/photo-1534158914592-062992fbe900?auto=format&fit=crop&w=900&q=80"
              alt="Table Tennis">
            <div class="gallery-overlay">
              <h4><i class="fa-solid fa-table-tennis-paddle-ball"></i> Table Tennis</h4>
              <p>Rapid reflexes and strategic spin serves.</p>
            </div>
          </div>

          <div class="gallery-item">
            <img src="badminton.png" alt="Badminton">
            <div class="gallery-overlay">
              <h4><i class="fa-solid fa-medal"></i> Badminton</h4>
              <p>Precision drop shots and powerful smashes.</p>
            </div>
          </div>

          <div class="gallery-item">
            <img src="swimming.png" alt="Swimming">
            <div class="gallery-overlay">
              <h4><i class="fa-solid fa-water-ladder"></i> Swimming</h4>
              <p>Freestyle, butterfly, and relay competitions.</p>
            </div>
          </div>

          <div class="gallery-item">
            <img src="https://images.unsplash.com/photo-1529699211952-734e80c4d42b?auto=format&fit=crop&w=900&q=80"
              alt="Chess">
            <div class="gallery-overlay">
              <h4><i class="fa-solid fa-chess-knight"></i> Chess</h4>
              <p>Intense tactical and grandmaster tournaments.</p>
            </div>
          </div>

          <div class="gallery-item">
            <img src="https://images.unsplash.com/photo-1599839619722-39751411ea63?auto=format&fit=crop&w=900&q=80"
              alt="Volleyball">
            <div class="gallery-overlay">
              <h4><i class="fa-solid fa-volleyball"></i> Volleyball</h4>
              <p>Court spikes, blocks, and dynamic teamwork.</p>
            </div>
          </div>

        </div>
      </div>
    </section>
  </main>
  <footer>
    <div class="container">&copy; 2026 LPU Sports Management | Built for student athletes, coaches, and event
      coordinators.</div>
  </footer>
</body>

</html>