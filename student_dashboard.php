<?php
declare(strict_types=1);
session_start();
require __DIR__ . "/db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
    $_SESSION["flash_error"] = "Please login as student to access dashboard.";
    header("Location: login.php");
    exit;
}

$studentId = (int) $_SESSION["user_id"];
$studentName = $_SESSION["first_name"] ?? "Student";

$registeredCount = 0;
$upcomingCount = 0;
$registeredEvents = [];
$upcomingEvents = [];
$registeredLookup = [];

try {
    $registeredCountSql = "SELECT COUNT(*) FROM student_event_registrations WHERE student_id = :student_id";
    $registeredCountStmt = $pdo->prepare($registeredCountSql);
    $registeredCountStmt->execute([":student_id" => $studentId]);
    $registeredCount = (int) $registeredCountStmt->fetchColumn();

    $upcomingCountSql = "SELECT COUNT(*) FROM events WHERE event_date >= CURDATE()";
    $upcomingCount = (int) $pdo->query($upcomingCountSql)->fetchColumn();

    $registeredEventsSql = "SELECT e.title, e.sport, e.event_date, e.venue, e.description, e.image_path, ser.registered_at
                            FROM student_event_registrations ser
                            INNER JOIN events e ON e.id = ser.event_id
                            WHERE ser.student_id = :student_id
                            ORDER BY e.event_date ASC";
    $registeredEventsStmt = $pdo->prepare($registeredEventsSql);
    $registeredEventsStmt->execute([":student_id" => $studentId]);
    $registeredEvents = $registeredEventsStmt->fetchAll();

    $upcomingEventsSql = "SELECT id, title, sport, event_date, venue, image_path
                          FROM events
                          WHERE event_date >= CURDATE()
                          ORDER BY event_date ASC
                          LIMIT 8";
    $upcomingEvents = $pdo->query($upcomingEventsSql)->fetchAll();

    $registeredIdSql = "SELECT event_id FROM student_event_registrations WHERE student_id = :student_id";
    $registeredIdStmt = $pdo->prepare($registeredIdSql);
    $registeredIdStmt->execute([":student_id" => $studentId]);
    $registeredEventIds = array_map("intval", array_column($registeredIdStmt->fetchAll(), "event_id"));
    $registeredLookup = array_flip($registeredEventIds);
} catch (Throwable $e) {
    // Keep page usable even if some data queries fail.
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Dashboard | LPU Sports</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <style>
    :root{--primary:#f68222;--primary-dark:#c35f18;--dark:#242123;--muted:#5c404a;--white:#fff;--bg:#f8f9fa}
    *{margin:0;padding:0;box-sizing:border-box}
    body{font-family:"Poppins",Arial,sans-serif;background:var(--bg);color:var(--dark)}
    .container{width:min(1100px,96%);margin:0 auto}
    .top-nav{background:#fff;border-bottom:1px solid #ebedf2;position:sticky;top:0;z-index:40;box-shadow:0 1px 5px rgba(0,0,0,0.03)}
    .nav-inner{display:flex;justify-content:space-between;align-items:center;padding:16px 0;gap:10px;flex-wrap:wrap}
    .logo{text-decoration:none;color:var(--primary);font-weight:700;font-size:1.2rem;display:flex;align-items:center;gap:8px;}
    .nav-actions a{text-decoration:none;color:#fff;background:var(--dark);padding:8px 16px;border-radius:10px;font-weight:600;transition:0.2s;}
    .nav-actions a:hover{background:#3a3538;}
    .hero{margin-top:24px;background:linear-gradient(135deg,rgba(36,33,35,.94),rgba(246,130,34,.9)), url('https://images.unsplash.com/photo-1541534741688-6078c6bfb5c5?auto=format&fit=crop&w=1200&q=80') center/cover;color:#fff;padding:40px;border-radius:16px;box-shadow:0 10px 25px rgba(0,0,0,0.1);position:relative;overflow:hidden;}
    .hero h1{font-size:2.2rem;margin-bottom:10px;z-index:2;position:relative;}
    .hero p{color:#ffe8d4;font-size:1.05rem;z-index:2;position:relative;max-width:600px;}
    .hero i.bg-icon{position:absolute; right:-20px; bottom:-40px; font-size:14rem; color:rgba(255,255,255,0.05); transform:rotate(-15deg); z-index:1;}
    .cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:20px;margin:24px 0}
    .card{background:#fff;border:1px solid #ece6e1;border-radius:16px;padding:24px;box-shadow:0 4px 6px -1px rgba(0,0,0,.04);display:flex;align-items:center;gap:20px;transition:0.2s;}
    .card:hover{transform:translateY(-4px);box-shadow:0 10px 15px -3px rgba(0,0,0,.08);}
    .card-icon{width:60px;height:60px;border-radius:16px;background:#fff1e6;color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:1.8rem;}
    .card h3{font-size:2rem;color:var(--dark);line-height:1.2;}
    .card p{color:var(--muted);font-weight:500;}
    .section{background:#fff;border:1px solid #ece6e1;border-radius:16px;padding:24px;margin-bottom:24px;box-shadow:0 4px 6px -1px rgba(0,0,0,.03);}
    .section h2{margin-bottom:20px;font-size:1.3rem;display:flex;align-items:center;gap:10px;padding-bottom:12px;border-bottom:1px solid #f0f1f4;}
    table{width:100%;border-collapse:separate;border-spacing:0;}
    th,td{text-align:left;padding:16px;border-bottom:1px solid #f0f1f4;font-size:.95rem;vertical-align:middle}
    th{background:#f8f9fa;color:#495057;font-weight:600;text-transform:uppercase;font-size:0.85rem;}
    th:first-child{border-top-left-radius:10px;}
    th:last-child{border-top-right-radius:10px;}
    .muted{color:var(--muted)}
    .badge{display:inline-block;padding:6px 12px;border-radius:999px;background:#fff1e6;color:#c35f18;font-weight:600;font-size:.8rem}
    .flash{margin-top:20px;padding:14px;border-radius:10px;font-weight:500;}
    .flash-ok{background:#e8f7e8;color:#0c5f28;border:1px solid #9dd8a9}
    .flash-error{background:#ffe9e9;color:#8f1b1b;border:1px solid #ffb8b8}
    .action-btn{border:none;background:var(--primary);color:#fff;padding:10px 18px;border-radius:10px;font-weight:600;cursor:pointer;transition:0.2s;display:inline-flex;align-items:center;gap:8px;}
    .action-btn:hover:not([disabled]){background:var(--primary-dark);}
    .action-btn[disabled]{background:#e2e8f0;color:#94a3b8;cursor:not-allowed}
    .event-img-thumb{width:60px;height:45px;object-fit:cover;border-radius:6px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:1.2rem;}
    @media (max-width:760px){.cards{grid-template-columns:1fr}table,thead,tbody,tr,th,td{display:block}th{display:none}td{padding:12px 0}td:first-child{font-weight:bold;font-size:1.1rem;}tr{border:1px solid #e2e8f0;border-radius:10px;padding:16px;margin-bottom:16px;}}
  </style>
</head>
<body>
  <header class="top-nav">
    <div class="container nav-inner">
      <a class="logo" href="index.php"><i class="fa-solid fa-trophy"></i> LPU Sports</a>
      <div class="nav-actions">
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
      </div>
    </div>
  </header>

  <main class="container">
    <section class="hero">
      <i class="fa-solid fa-medal bg-icon"></i>
      <h1>Athlete Dashboard</h1>
      <p>Welcome back, <?= htmlspecialchars($studentName) ?>! Track your registered events, explore upcoming tournaments, and gear up for victory.</p>
    </section>
    
    <?php if (!empty($_SESSION["flash_success"])): ?>
      <div class="flash flash-ok"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($_SESSION["flash_success"]) ?></div>
      <?php unset($_SESSION["flash_success"]); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION["flash_error"])): ?>
      <div class="flash flash-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($_SESSION["flash_error"]) ?></div>
      <?php unset($_SESSION["flash_error"]); ?>
    <?php endif; ?>

    <section class="cards">
      <article class="card">
        <div class="card-icon"><i class="fa-solid fa-clipboard-check"></i></div>
        <div>
          <h3><?= $registeredCount ?></h3>
          <p>Registered Events</p>
        </div>
      </article>
      <article class="card">
        <div class="card-icon" style="background:#eff6ff;color:#3b82f6;"><i class="fa-solid fa-calendar-star"></i></div>
        <div>
          <h3><?= $upcomingCount ?></h3>
          <p>Upcoming Events</p>
        </div>
      </article>
    </section>

    <section class="section">
      <h2><i class="fa-solid fa-clipboard-list" style="color:var(--primary);"></i> My Event Registrations</h2>
      <?php if (empty($registeredEvents)): ?>
        <p style="color:var(--muted);text-align:center;padding:20px;background:#f8f9fc;border-radius:10px;">You have not registered for any events yet.</p>
      <?php else: ?>
        <div style="overflow-x:auto;">
          <table>
            <thead>
              <tr>
                <th>Image</th>
                <th>Event</th>
                <th>Sport</th>
                <th>Event Date</th>
                <th>Venue</th>
                <th>Registered On</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($registeredEvents as $row): ?>
                <tr>
                  <td>
                    <?php if (!empty($row["image_path"]) && file_exists(__DIR__ . '/' . $row["image_path"])): ?>
                      <img src="<?= htmlspecialchars($row["image_path"]) ?>" alt="Event" class="event-img-thumb">
                    <?php else: ?>
                      <div class="event-img-thumb"><i class="fa-solid fa-image"></i></div>
                    <?php endif; ?>
                  </td>
                  <td style="font-weight:600;color:var(--dark);"><?= htmlspecialchars($row["title"]) ?></td>
                  <td><span class="badge"><?= htmlspecialchars($row["sport"]) ?></span></td>
                  <td><i class="fa-regular fa-calendar" style="color:var(--muted);margin-right:4px;"></i> <?= date('M j, Y', strtotime($row["event_date"])) ?></td>
                  <td><i class="fa-solid fa-location-dot" style="color:var(--muted);margin-right:4px;"></i> <?= htmlspecialchars($row["venue"]) ?></td>
                  <td style="color:var(--muted);font-size:0.85rem;"><?= date('M j, Y h:i A', strtotime($row["registered_at"])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <section class="section">
      <h2><i class="fa-solid fa-fire" style="color:#ef4444;"></i> Recommended Upcoming Events</h2>
      <?php if (empty($upcomingEvents)): ?>
        <p style="color:var(--muted);text-align:center;padding:20px;">No upcoming events available at the moment.</p>
      <?php else: ?>
        <div style="overflow-x:auto;">
          <table>
            <thead>
              <tr>
                <th>Image</th>
                <th>Event</th>
                <th>Sport</th>
                <th>Date</th>
                <th>Venue</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($upcomingEvents as $event): ?>
                <tr>
                  <td>
                    <?php if (!empty($event["image_path"]) && file_exists(__DIR__ . '/' . $event["image_path"])): ?>
                      <img src="<?= htmlspecialchars($event["image_path"]) ?>" alt="Event" class="event-img-thumb">
                    <?php else: ?>
                      <div class="event-img-thumb"><i class="fa-solid fa-image"></i></div>
                    <?php endif; ?>
                  </td>
                  <td style="font-weight:600;color:var(--dark);"><?= htmlspecialchars($event["title"]) ?></td>
                  <td><span class="badge"><?= htmlspecialchars($event["sport"]) ?></span></td>
                  <td><?= date('M j, Y', strtotime($event["event_date"])) ?></td>
                  <td><?= htmlspecialchars($event["venue"]) ?></td>
                  <td>
                    <?php if (isset($registeredLookup[(int) $event["id"]])): ?>
                      <button class="action-btn" type="button" disabled><i class="fa-solid fa-check"></i> Registered</button>
                    <?php else: ?>
                      <form action="register_event.php" method="post" style="margin:0;">
                        <input type="hidden" name="event_id" value="<?= (int) $event["id"] ?>">
                        <button class="action-btn" type="submit">Join Event</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
