<?php
declare(strict_types=1);
session_start();
require __DIR__ . "/db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "coach") {
    $_SESSION["flash_error"] = "Please login as coach to access dashboard.";
    header("Location: login.php");
    exit;
}

$coachId = (int) $_SESSION["user_id"];
$coachName = $_SESSION["first_name"] ?? "Coach";

$dashboardWarning = "";
$editEventId = isset($_GET["edit_event_id"]) ? (int) $_GET["edit_event_id"] : 0;
$viewEventId = isset($_GET["view_event_id"]) ? (int) $_GET["view_event_id"] : 0;
$editEvent = null;
$selectedEvent = null;
$selectedEventStudents = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = trim($_POST["action"] ?? "create");
    $eventId = (int) ($_POST["event_id"] ?? 0);

    if ($action === "delete") {
        if ($eventId <= 0) {
            $_SESSION["flash_error"] = "Invalid event selected for delete.";
            header("Location: coach_dashboard.php");
            exit;
        }
        try {
            // Delete image if exists
            $stmt = $pdo->prepare("SELECT image_path FROM events WHERE id = :id AND created_by_coach_id = :coach_id");
            $stmt->execute([':id' => $eventId, ':coach_id' => $coachId]);
            $event = $stmt->fetch();
            if ($event && !empty($event['image_path']) && file_exists(__DIR__ . '/' . $event['image_path'])) {
                unlink(__DIR__ . '/' . $event['image_path']);
            }

            $deleteStmt = $pdo->prepare("DELETE FROM events WHERE id = :event_id AND created_by_coach_id = :coach_id");
            $deleteStmt->execute([
                ":event_id" => $eventId,
                ":coach_id" => $coachId,
            ]);
            $_SESSION["flash_success"] = "Event deleted successfully.";
        } catch (Throwable $e) {
            $_SESSION["flash_error"] = "Could not delete event right now.";
        }
        header("Location: coach_dashboard.php");
        exit;
    }

    $title = trim($_POST["title"] ?? "");
    $sport = trim($_POST["sport"] ?? "");
    $eventDate = trim($_POST["event_date"] ?? "");
    $venue = trim($_POST["venue"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($title === "" || $sport === "" || $eventDate === "" || $venue === "") {
        $_SESSION["flash_error"] = "Please fill all required event fields.";
        header("Location: coach_dashboard.php");
        exit;
    }

    // Handle Image Upload
    $imagePath = "";
    if ($action === "update") {
        $stmt = $pdo->prepare("SELECT image_path FROM events WHERE id = :id AND created_by_coach_id = :coach_id");
        $stmt->execute([':id' => $eventId, ':coach_id' => $coachId]);
        $existing = $stmt->fetch();
        $imagePath = $existing['image_path'] ?? "";
    }

    if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploads/';
        if (!is_dir(__DIR__ . '/' . $uploadDir)) {
            mkdir(__DIR__ . '/' . $uploadDir, 0777, true);
        }
        $fileName = time() . '_' . basename($_FILES['event_image']['name']);
        $targetPath = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['event_image']['tmp_name'], __DIR__ . '/' . $targetPath)) {
            // Remove old image
            if (!empty($imagePath) && file_exists(__DIR__ . '/' . $imagePath)) {
                unlink(__DIR__ . '/' . $imagePath);
            }
            $imagePath = $targetPath;
        }
    }

    try {
        if ($action === "update") {
            if ($eventId <= 0) {
                $_SESSION["flash_error"] = "Invalid event selected for update.";
                header("Location: coach_dashboard.php");
                exit;
            }
            $updateSql = "UPDATE events
                          SET title = :title, sport = :sport, event_date = :event_date, venue = :venue, description = :description, image_path = :image_path
                          WHERE id = :event_id AND created_by_coach_id = :coach_id";
            $updateStmt = $pdo->prepare($updateSql);
            $updateStmt->execute([
                ":title" => $title,
                ":sport" => $sport,
                ":event_date" => $eventDate,
                ":venue" => $venue,
                ":description" => $description,
                ":image_path" => $imagePath,
                ":event_id" => $eventId,
                ":coach_id" => $coachId,
            ]);
            $_SESSION["flash_success"] = "Event updated successfully.";
        } else {
            $insertSql = "INSERT INTO events (title, sport, event_date, venue, description, image_path, created_by_coach_id)
                          VALUES (:title, :sport, :event_date, :venue, :description, :image_path, :coach_id)";
            $insertStmt = $pdo->prepare($insertSql);
            $insertStmt->execute([
                ":title" => $title,
                ":sport" => $sport,
                ":event_date" => $eventDate,
                ":venue" => $venue,
                ":description" => $description,
                ":image_path" => $imagePath,
                ":coach_id" => $coachId,
            ]);
            $_SESSION["flash_success"] = "Event created successfully.";
        }
    } catch (Throwable $e) {
        $detail = $e->getMessage();
        $_SESSION["flash_error"] = "Event save failed. " . $detail;
    }

    header("Location: coach_dashboard.php");
    exit;
}

$stats = [
    "total_events" => 0,
    "upcoming_events" => 0,
    "total_registrations" => 0,
];

try {
    $totalEventsStmt = $pdo->prepare("SELECT COUNT(*) FROM events WHERE created_by_coach_id = :coach_id");
    $totalEventsStmt->execute([":coach_id" => $coachId]);
    $stats["total_events"] = (int) $totalEventsStmt->fetchColumn();

    $upcomingEventsStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM events WHERE created_by_coach_id = :coach_id AND event_date >= CURDATE()"
    );
    $upcomingEventsStmt->execute([":coach_id" => $coachId]);
    $stats["upcoming_events"] = (int) $upcomingEventsStmt->fetchColumn();

    $registrationCountStmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM student_event_registrations ser
         INNER JOIN events e ON e.id = ser.event_id
         WHERE e.created_by_coach_id = :coach_id"
    );
    $registrationCountStmt->execute([":coach_id" => $coachId]);
    $stats["total_registrations"] = (int) $registrationCountStmt->fetchColumn();
} catch (Throwable $e) {
    $dashboardWarning = "Some stats could not load.";
}

$events = [];
try {
    $eventsStmt = $pdo->prepare(
        "SELECT e.id, e.title, e.sport, e.event_date, e.venue, COALESCE(e.description, '') AS description, e.image_path, e.created_at,
                (SELECT COUNT(*) FROM student_event_registrations ser WHERE ser.event_id = e.id) AS registered_students
         FROM events e
         WHERE e.created_by_coach_id = :coach_id
         ORDER BY e.event_date ASC"
    );
    $eventsStmt->execute([":coach_id" => $coachId]);
    $events = $eventsStmt->fetchAll();
} catch (Throwable $e) {
    $dashboardWarning = "Event list could not load.";
}

if ($editEventId > 0) {
    try {
        $editStmt = $pdo->prepare(
            "SELECT id, title, sport, event_date, venue, COALESCE(description, '') AS description, image_path
             FROM events
             WHERE id = :event_id AND created_by_coach_id = :coach_id
             LIMIT 1"
        );
        $editStmt->execute([
            ":event_id" => $editEventId,
            ":coach_id" => $coachId,
        ]);
        $editEvent = $editStmt->fetch() ?: null;
    } catch (Throwable $e) {
        $editEvent = null;
    }
}

if ($viewEventId > 0) {
    try {
        $selectedEventStmt = $pdo->prepare(
            "SELECT id, title, sport, event_date, venue, COALESCE(description, '') AS description, image_path
             FROM events
             WHERE id = :event_id AND created_by_coach_id = :coach_id
             LIMIT 1"
        );
        $selectedEventStmt->execute([
            ":event_id" => $viewEventId,
            ":coach_id" => $coachId,
        ]);
        $selectedEvent = $selectedEventStmt->fetch() ?: null;

        if ($selectedEvent) {
            $studentsStmt = $pdo->prepare(
                "SELECT s.first_name, s.last_name, s.email, s.reg_no, s.sport, ser.registered_at
                 FROM student_event_registrations ser
                 INNER JOIN students s ON s.id = ser.student_id
                 WHERE ser.event_id = :event_id
                 ORDER BY ser.registered_at DESC"
            );
            $studentsStmt->execute([":event_id" => $viewEventId]);
            $selectedEventStudents = $studentsStmt->fetchAll();
        }
    } catch (Throwable $e) {
        $selectedEvent = null;
        $selectedEventStudents = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Coach Dashboard | LPU Sports</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <style>
    :root{--primary:#f68222;--primary-dark:#c35f18;--dark:#242123;--muted:#5c404a;--bg:#f7f8fb}
    *{margin:0;padding:0;box-sizing:border-box}
    body{font-family:"Poppins",Arial,sans-serif;background:var(--bg);color:var(--dark)}
    .container{width:min(1120px,96%);margin:0 auto}
    .top-nav{background:#fff;border-bottom:1px solid #eceff5;position:sticky;top:0;z-index:40;box-shadow:0 2px 10px rgba(0,0,0,0.02)}
    .nav-inner{display:flex;justify-content:space-between;align-items:center;padding:14px 0;gap:10px;flex-wrap:wrap}
    .logo{text-decoration:none;color:var(--primary);font-weight:700;font-size:1.2rem;display:flex;align-items:center;gap:8px;}
    .nav-actions a{text-decoration:none;color:#fff;background:var(--dark);padding:8px 14px;border-radius:8px;font-weight:600;transition:0.2s;}
    .nav-actions a:hover{background:#3a3538;}
    .hero{margin-top:20px;background:linear-gradient(135deg,rgba(246,130,34,.95),rgba(195,95,24,.98)), url('https://images.unsplash.com/photo-1461896836934-ffe607ba8211?auto=format&fit=crop&w=1200&q=80') center/cover;color:#fff;padding:34px;border-radius:16px;box-shadow:0 8px 20px rgba(246,130,34,0.15);position:relative;overflow:hidden;}
    .hero h1{font-size:2rem;margin-bottom:8px;z-index:2;position:relative;}
    .hero p{color:#ffe8d4;font-size:1.05rem;z-index:2;position:relative;}
    .hero i.bg-icon {position:absolute; right:-20px; bottom:-40px; font-size:10rem; color:rgba(255,255,255,0.1); transform:rotate(-15deg); z-index:1;}
    .flash{margin-top:16px;padding:14px;border-radius:10px;font-weight:500;}
    .flash-ok{background:#e8f7e8;color:#0c5f28;border:1px solid #9dd8a9}
    .flash-error{background:#ffe9e9;color:#8f1b1b;border:1px solid #ffb8b8}
    .cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:18px;margin:24px 0}
    .card{background:#fff;border:1px solid #ece6e1;border-radius:14px;padding:22px;box-shadow:0 4px 15px rgba(0,0,0,.04);display:flex;align-items:center;gap:18px;transition:0.2s;}
    .card:hover{transform:translateY(-3px);box-shadow:0 8px 25px rgba(0,0,0,.06);}
    .card-icon{width:56px;height:56px;border-radius:14px;background:#fff1e6;color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:1.6rem;}
    .card-content h3{font-size:1.8rem;color:var(--dark);line-height:1.2;}
    .card-content p{color:var(--muted);font-weight:500;font-size:0.95rem;}
    .section{background:#fff;border:1px solid #ece6e1;border-radius:14px;padding:24px;margin-bottom:24px;box-shadow:0 4px 15px rgba(0,0,0,.03);}
    .section h2{margin-bottom:18px;font-size:1.3rem;display:flex;align-items:center;gap:10px;padding-bottom:12px;border-bottom:1px solid #f0f1f4;}
    .grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    .full{grid-column:1 / -1}
    label{display:block;font-size:.92rem;font-weight:600;margin-bottom:6px;color:#4a3f44}
    input,select,textarea{width:100%;padding:12px 14px;border:1px solid #d8dce6;border-radius:10px;font-family:inherit;font-size:0.95rem;transition:0.2s;}
    input:focus,textarea:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(246,130,34,0.15);}
    input[type="file"]{padding:9px 14px;background:#fafafa;}
    textarea{min-height:100px;resize:vertical}
    .btn{border:none;background:var(--primary);color:#fff;padding:12px 20px;border-radius:10px;font-weight:600;font-size:0.95rem;cursor:pointer;transition:0.2s;display:inline-flex;align-items:center;gap:8px;}
    .btn:hover{background:var(--primary-dark);}
    .inline-actions{display:flex;gap:10px;flex-wrap:wrap;}
    .link-btn{display:inline-flex;align-items:center;gap:6px;text-decoration:none;background:#f5f6f8;color:#5c404a;padding:8px 14px;border-radius:8px;font-weight:600;transition:0.2s;}
    .link-btn:hover{background:#ebeef2;}
    .danger-btn{background:#e53e3e;color:white;}
    .danger-btn:hover{background:#c53030;}
    .edit-btn{background:#fff1e6;color:#c35f18;}
    .edit-btn:hover{background:#ffe4cc;}
    table{width:100%;border-collapse:separate;border-spacing:0;}
    th,td{text-align:left;padding:14px;border-bottom:1px solid #f0f1f4;font-size:.92rem;vertical-align:middle}
    th{background:#f8f9fc;color:#5c404a;font-weight:600;}
    th:first-child{border-top-left-radius:10px;}
    th:last-child{border-top-right-radius:10px;}
    .badge{display:inline-block;padding:5px 10px;border-radius:999px;background:#fff1e6;color:#c35f18;font-weight:600;font-size:.8rem}
    .event-img-thumb{width:60px;height:45px;object-fit:cover;border-radius:6px;background:#f0f1f4;display:flex;align-items:center;justify-content:center;color:#a0aabf;}
    @media (max-width:860px){.grid{grid-template-columns:1fr}table,thead,tbody,tr,th,td{display:block}th{display:none}td{padding:10px 0}tr{border:1px solid #ece6e1;border-radius:10px;padding:14px;margin-bottom:14px;}}
  </style>
</head>
<body>
  <header class="top-nav">
    <div class="container nav-inner">
      <a class="logo" href="index.php"><i class="fa-solid fa-trophy"></i> LPU Sports Management</a>
      <div class="nav-actions">
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
      </div>
    </div>
  </header>

  <main class="container">
    <section class="hero">
      <i class="fa-solid fa-whistle bg-icon"></i>
      <h1>Coach Dashboard</h1>
      <p>Welcome, <?= htmlspecialchars($coachName) ?>. Create events, upload event graphics, and monitor your student registrations.</p>
    </section>

    <?php if (!empty($_SESSION["flash_success"])): ?>
      <div class="flash flash-ok"><i class="fa-solid fa-check-circle"></i> <?= htmlspecialchars($_SESSION["flash_success"]) ?></div>
      <?php unset($_SESSION["flash_success"]); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION["flash_error"])): ?>
      <div class="flash flash-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($_SESSION["flash_error"]) ?></div>
      <?php unset($_SESSION["flash_error"]); ?>
    <?php endif; ?>
    <?php if ($dashboardWarning !== ""): ?>
      <div class="flash flash-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($dashboardWarning) ?></div>
    <?php endif; ?>

    <section class="cards">
      <article class="card">
        <div class="card-icon"><i class="fa-solid fa-calendar-days"></i></div>
        <div class="card-content">
          <h3><?= (int) $stats["total_events"] ?></h3>
          <p>Your Total Events</p>
        </div>
      </article>
      <article class="card">
        <div class="card-icon" style="background:#f0fdf4;color:#16a34a;"><i class="fa-solid fa-clock"></i></div>
        <div class="card-content">
          <h3><?= (int) $stats["upcoming_events"] ?></h3>
          <p>Upcoming Events</p>
        </div>
      </article>
      <article class="card">
        <div class="card-icon" style="background:#fefce8;color:#ca8a04;"><i class="fa-solid fa-users"></i></div>
        <div class="card-content">
          <h3><?= (int) $stats["total_registrations"] ?></h3>
          <p>Student Registrations</p>
        </div>
      </article>
    </section>

    <section class="section" id="event-form">
      <h2><i class="fa-solid <?= $editEvent ? 'fa-pen-to-square' : 'fa-calendar-plus' ?>"></i> <?= $editEvent ? "Edit Event" : "Create New Event" ?></h2>
      <form method="post" action="coach_dashboard.php" enctype="multipart/form-data">
        <input type="hidden" name="action" value="<?= $editEvent ? "update" : "create" ?>">
        <?php if ($editEvent): ?>
          <input type="hidden" name="event_id" value="<?= (int) $editEvent["id"] ?>">
        <?php endif; ?>
        <div class="grid">
          <div>
            <label for="title">Event Title</label>
            <input id="title" name="title" type="text" value="<?= htmlspecialchars((string) ($editEvent["title"] ?? "")) ?>" required>
          </div>
          <div>
            <label for="sport">Sport</label>
            <input id="sport" name="sport" type="text" placeholder="e.g. Football" value="<?= htmlspecialchars((string) ($editEvent["sport"] ?? "")) ?>" required>
          </div>
          <div>
            <label for="event_date">Event Date</label>
            <input id="event_date" name="event_date" type="date" value="<?= htmlspecialchars((string) ($editEvent["event_date"] ?? "")) ?>" required>
          </div>
          <div>
            <label for="venue">Venue</label>
            <input id="venue" name="venue" type="text" value="<?= htmlspecialchars((string) ($editEvent["venue"] ?? "")) ?>" required>
          </div>
          <div class="full">
            <label for="event_image">Event Image (Optional)</label>
            <input type="file" id="event_image" name="event_image" accept="image/*">
            <?php if ($editEvent && !empty($editEvent['image_path'])): ?>
              <p style="margin-top:8px;font-size:0.9rem;color:var(--primary);"><i class="fa-solid fa-image"></i> <a href="<?= htmlspecialchars($editEvent['image_path']) ?>" target="_blank" style="color:inherit;">View current image</a></p>
            <?php endif; ?>
          </div>
          <div class="full">
            <label for="description">Description</label>
            <textarea id="description" name="description" placeholder="Event details, format, and instructions..."><?= htmlspecialchars((string) ($editEvent["description"] ?? "")) ?></textarea>
          </div>
        </div>
        <div class="inline-actions" style="margin-top:20px;">
          <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= $editEvent ? "Update Event" : "Create Event" ?></button>
          <?php if ($editEvent): ?>
            <a class="link-btn" href="coach_dashboard.php"><i class="fa-solid fa-xmark"></i> Cancel Edit</a>
          <?php endif; ?>
        </div>
      </form>
    </section>

    <section class="section">
      <h2><i class="fa-solid fa-list-check"></i> Your Events</h2>
      <?php if (empty($events)): ?>
        <p style="color:var(--muted);text-align:center;padding:20px;">No events created yet. Use the form above to create your first event.</p>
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
                <th>Reg.</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($events as $event): ?>
                <tr>
                  <td>
                    <?php if (!empty($event["image_path"]) && file_exists(__DIR__ . '/' . $event["image_path"])): ?>
                      <img src="<?= htmlspecialchars($event["image_path"]) ?>" alt="Event" class="event-img-thumb">
                    <?php else: ?>
                      <div class="event-img-thumb"><i class="fa-solid fa-image"></i></div>
                    <?php endif; ?>
                  </td>
                  <td style="font-weight:600;">
                    <a href="coach_dashboard.php?view_event_id=<?= (int) $event["id"] ?>" style="color:var(--dark);text-decoration:none;">
                      <?= htmlspecialchars($event["title"]) ?> <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:0.8rem;color:var(--primary);margin-left:4px;"></i>
                    </a>
                  </td>
                  <td><span class="badge"><?= htmlspecialchars($event["sport"]) ?></span></td>
                  <td><?= date('M j, Y', strtotime($event["event_date"])) ?></td>
                  <td><?= htmlspecialchars($event["venue"]) ?></td>
                  <td><span style="font-weight:bold;color:var(--primary);"><?= (int) $event["registered_students"] ?></span></td>
                  <td>
                    <div class="inline-actions">
                      <a class="link-btn edit-btn" href="coach_dashboard.php?edit_event_id=<?= (int) $event["id"] ?>#event-form"><i class="fa-solid fa-pen"></i></a>
                      <form method="post" action="coach_dashboard.php" onsubmit="return confirm('Delete this event?');" style="margin:0;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="event_id" value="<?= (int) $event["id"] ?>">
                        <button class="btn danger-btn" type="submit" style="padding:8px 12px;border-radius:8px;"><i class="fa-solid fa-trash"></i></button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <?php if ($selectedEvent): ?>
      <section class="section" id="view-registrations">
        <h2><i class="fa-solid fa-users"></i> Registered Students: <?= htmlspecialchars($selectedEvent["title"]) ?></h2>
        <p style="color:var(--muted);margin-bottom:16px;">
          <span class="badge"><?= htmlspecialchars($selectedEvent["sport"]) ?></span> | 
          <i class="fa-regular fa-calendar"></i> <?= date('F j, Y', strtotime($selectedEvent["event_date"])) ?> | 
          <i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($selectedEvent["venue"]) ?>
        </p>
        <?php if (empty($selectedEventStudents)): ?>
          <p style="color:var(--muted);text-align:center;padding:20px;background:#f8f9fc;border-radius:10px;">No students registered for this event yet.</p>
        <?php else: ?>
          <div style="overflow-x:auto;">
            <table>
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Registration No.</th>
                  <th>Student Sport</th>
                  <th>Registered At</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($selectedEventStudents as $student): ?>
                  <tr>
                    <td style="font-weight:600;color:var(--dark);"><?= htmlspecialchars($student["first_name"] . " " . $student["last_name"]) ?></td>
                    <td><?= htmlspecialchars($student["email"]) ?></td>
                    <td><span style="font-family:monospace;background:#f0f1f4;padding:4px 8px;border-radius:4px;"><?= htmlspecialchars($student["reg_no"]) ?></span></td>
                    <td><?= htmlspecialchars($student["sport"]) ?></td>
                    <td style="color:var(--muted);font-size:0.85rem;"><?= htmlspecialchars($student["registered_at"]) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
      <script>
        // Scroll to view section automatically if present
        document.getElementById('view-registrations').scrollIntoView({behavior: 'smooth'});
      </script>
    <?php endif; ?>
  </main>
</body>
</html>
