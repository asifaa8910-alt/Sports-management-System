<?php
declare(strict_types=1);
session_start();
require __DIR__ . "/db.php";

$isLoggedIn = isset($_SESSION["user_id"]);
$studentName = $isLoggedIn ? ($_SESSION["first_name"] ?? "Student") : "";

$events = [];
try {
    $eventsStmt = $pdo->query(
        "SELECT id, title, sport, event_date, venue, description, image_path 
         FROM events 
         ORDER BY event_date ASC"
    );
    $events = $eventsStmt->fetchAll();
} catch (Throwable $e) {
    // Handle error
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>All Events | LPU Sports Management</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <style>
    :root{--primary:#f68222;--primary-dark:#c35f18;--text:#242123;--muted:#5c404a;--white:#fff;--card:#f3d6bc}
    *{margin:0;padding:0;box-sizing:border-box}
    body{font-family:"Poppins",Arial,sans-serif;background:#fdfdfd;color:var(--text);line-height:1.6}
    .container{width:min(1100px,92%);margin:0 auto}
    header{background:rgba(255,255,255,.96);border-bottom:1px solid #dbe5f4;backdrop-filter:blur(8px);position:sticky;top:0;z-index:100}
    .navbar{display:flex;justify-content:space-between;align-items:center;padding:16px 0;gap:16px;flex-wrap:wrap}
    .logo{font-size:1.1rem;font-weight:800;color:var(--primary);display:flex;align-items:center;gap:10px;text-decoration:none}
    .logo-mark{width:35px;height:35px;border-radius:50%;object-fit:cover;border:2px solid rgba(246,130,34,.28)}
    nav ul{list-style:none;display:flex;gap:18px;flex-wrap:wrap;align-items:center}
    nav a{text-decoration:none;color:var(--text);font-weight:600;font-size:.95rem}
    nav a.active{color:var(--primary)}
    .auth-actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
    .btn{text-decoration:none;padding:10px 16px;border-radius:10px;font-weight:700;border:1px solid transparent;font-size:.92rem;display:inline-flex;gap:8px;align-items:center}
    .btn-login{color:var(--primary);border-color:var(--primary);background:var(--white)}
    .btn-register{background:var(--primary);color:var(--white)}
    .hero{padding:50px 0;background:linear-gradient(120deg,rgba(246,130,34,.92) 0%,rgba(195,95,24,.9) 52%,rgba(36,33,35,.96) 100%),url("https://images.unsplash.com/photo-1541534741688-6078c6bfb5c5?auto=format&fit=crop&w=1700&q=80") center/cover no-repeat;color:#f8fbff;text-align:center;}
    .hero h1{font-size:2.5rem;margin-bottom:10px;}
    .hero p{font-size:1.1rem;color:#dfebff;}
    
    .events-section{padding:50px 0;}
    .events-grid{display:grid;grid-template-columns:repeat(auto-fill, minmax(320px, 1fr));gap:24px;}
    .event-card{background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 10px 30px rgba(0,0,0,0.08);border:1px solid #eaeaea;transition:transform 0.3s ease;}
    .event-card:hover{transform:translateY(-5px);}
    .event-img{width:100%;height:200px;object-fit:cover;background:#f3f4f6;display:flex;align-items:center;justify-content:center;color:#a0aabf;font-size:3rem;}
    .event-content{padding:20px;}
    .event-sport{display:inline-block;padding:5px 12px;background:#fff1e6;color:#c35f18;border-radius:20px;font-size:0.8rem;font-weight:700;margin-bottom:10px;text-transform:uppercase;}
    .event-title{font-size:1.3rem;font-weight:700;margin-bottom:10px;color:var(--text);}
    .event-details{display:flex;flex-direction:column;gap:8px;margin-bottom:16px;font-size:0.9rem;color:var(--muted);}
    .event-details div{display:flex;align-items:center;gap:8px;}
    .event-details i{color:var(--primary);width:16px;}
    .event-desc{font-size:0.9rem;color:#666;margin-bottom:20px;line-height:1.5;}
    .event-footer{display:flex;justify-content:space-between;align-items:center;padding-top:16px;border-top:1px solid #f0f0f0;}
    .btn-register-event{background:var(--primary);color:#fff;padding:8px 16px;border-radius:8px;text-decoration:none;font-weight:600;font-size:0.9rem;transition:background 0.2s;}
    .btn-register-event:hover{background:var(--primary-dark);}
    
    footer{margin-top:40px;background:#0b1220;color:#cbd5e1;padding:24px 0;text-align:center;font-size:.92rem}
  </style>
</head>
<body>
  <header>
    <div class="container navbar">
      <a class="logo" href="index.php"><img class="logo-mark" src="lpu_logo.png" alt="LPU logo"><span>LPU Sports</span></a>
      <nav>
        <ul>
          <li><a href="index.php"><i class="fa-solid fa-house"></i> Home</a></li>
          <li><a href="events.php" class="active"><i class="fa-solid fa-calendar-days"></i> Events</a></li>
          <li><a href="contact.php"><i class="fa-solid fa-phone"></i> Contact</a></li>
        </ul>
      </nav>
      <div class="auth-actions">
        <a href="admin_dashboard.php" class="btn" style="background:#242123;color:#fff;"><i class="fa-solid fa-user-gear"></i> Admin Portal</a>
        <?php if ($isLoggedIn): ?>
          <span><strong>Hi, <?= htmlspecialchars($studentName) ?></strong></span>
          <?php if (($_SESSION["role"] ?? "") === "student"): ?>
            <a href="student_dashboard.php" class="btn btn-login"><i class="fa-solid fa-chart-column"></i> Dashboard</a>
          <?php elseif (($_SESSION["role"] ?? "") === "coach"): ?>
            <a href="coach_dashboard.php" class="btn btn-login"><i class="fa-solid fa-chalkboard-user"></i> Coach Panel</a>
          <?php elseif (($_SESSION["role"] ?? "") === "admin"): ?>
            <a href="admin_dashboard.php" class="btn btn-login"><i class="fa-solid fa-user-gear"></i> Admin Panel</a>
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
      <div class="container">
        <h1>All Upcoming Events</h1>
        <p>Discover and register for the latest sports events and tournaments.</p>
      </div>
    </section>
    
    <section class="events-section container">
      <?php if (empty($events)): ?>
        <div style="text-align:center; padding: 40px; background:#f9f9f9; border-radius: 12px;">
          <i class="fa-solid fa-calendar-xmark" style="font-size: 3rem; color: #ccc; margin-bottom: 10px;"></i>
          <h2>No Events Available</h2>
          <p>Check back later for new sporting events.</p>
        </div>
      <?php else: ?>
        <div class="events-grid">
          <?php foreach ($events as $event): ?>
            <div class="event-card">
              <?php if (!empty($event["image_path"]) && file_exists(__DIR__ . '/' . $event["image_path"])): ?>
                <img src="<?= htmlspecialchars($event["image_path"]) ?>" alt="<?= htmlspecialchars($event["title"]) ?>" class="event-img">
              <?php else: ?>
                <div class="event-img"><i class="fa-solid fa-image"></i></div>
              <?php endif; ?>
              
              <div class="event-content">
                <span class="event-sport"><?= htmlspecialchars($event["sport"]) ?></span>
                <h3 class="event-title"><?= htmlspecialchars($event["title"]) ?></h3>
                
                <div class="event-details">
                  <div><i class="fa-regular fa-calendar"></i> <?= date('F j, Y', strtotime($event["event_date"])) ?></div>
                  <div><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($event["venue"]) ?></div>
                </div>
                
                <?php if (!empty($event["description"])): ?>
                  <p class="event-desc"><?= nl2br(htmlspecialchars(substr($event["description"], 0, 100))) ?><?= strlen($event["description"]) > 100 ? '...' : '' ?></p>
                <?php endif; ?>
                
                <div class="event-footer">
                  <?php if (strtotime($event["event_date"]) >= strtotime('today')): ?>
                    <form action="register_event.php" method="post" style="margin:0;">
                      <input type="hidden" name="event_id" value="<?= (int) $event["id"] ?>">
                      <button type="submit" class="btn-register-event">Register Now</button>
                    </form>
                  <?php else: ?>
                    <span style="color:#e53e3e; font-weight:600; font-size:0.9rem;">Event Concluded</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </main>
  
  <footer>
    <div class="container">&copy; 2026 LPU Sports Management | Built for student athletes, coaches, and event coordinators.</div>
  </footer>
</body>
</html>
