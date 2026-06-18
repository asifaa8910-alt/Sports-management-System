<?php
declare(strict_types=1);
session_start();
require __DIR__ . "/db.php";

$adminName = "Developer";
$currentTab = $_GET['tab'] ?? 'events';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $entityType = $_POST["entity_type"] ?? "";
    $action = trim($_POST["action"] ?? "create");

    if ($entityType === "event") {
        $eventId = (int) ($_POST["event_id"] ?? 0);

        if ($action === "delete") {
            try {
                $stmt = $pdo->prepare("SELECT image_path FROM events WHERE id = :id");
                $stmt->execute([':id' => $eventId]);
                $event = $stmt->fetch();
                if ($event && !empty($event['image_path']) && file_exists(__DIR__ . '/' . $event['image_path'])) {
                    unlink(__DIR__ . '/' . $event['image_path']);
                }

                $deleteStmt = $pdo->prepare("DELETE FROM events WHERE id = :event_id");
                $deleteStmt->execute([":event_id" => $eventId]);
                $_SESSION["flash_success"] = "Event deleted successfully.";
            } catch (Throwable $e) {
                $_SESSION["flash_error"] = "Could not delete event.";
            }
            header("Location: admin_dashboard.php?tab=events");
            exit;
        }

        $title = trim($_POST["title"] ?? "");
        $sport = trim($_POST["sport"] ?? "");
        $eventDate = trim($_POST["event_date"] ?? "");
        $venue = trim($_POST["venue"] ?? "");
        $description = trim($_POST["description"] ?? "");

        if ($title === "" || $sport === "" || $eventDate === "" || $venue === "") {
            $_SESSION["flash_error"] = "Please fill all required event fields.";
            header("Location: admin_dashboard.php?tab=events");
            exit;
        }

        $imagePath = "";
        if ($action === "update") {
            $stmt = $pdo->prepare("SELECT image_path FROM events WHERE id = :id");
            $stmt->execute([':id' => $eventId]);
            $existing = $stmt->fetch();
            $imagePath = $existing['image_path'] ?? "";
        }

        if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/';
            if (!is_dir(__DIR__ . '/' . $uploadDir)) mkdir(__DIR__ . '/' . $uploadDir, 0777, true);
            $fileName = time() . '_' . basename($_FILES['event_image']['name']);
            $targetPath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['event_image']['tmp_name'], __DIR__ . '/' . $targetPath)) {
                if (!empty($imagePath) && file_exists(__DIR__ . '/' . $imagePath)) unlink(__DIR__ . '/' . $imagePath);
                $imagePath = $targetPath;
            }
        }

        try {
            if ($action === "update") {
                $updateSql = "UPDATE events SET title = :title, sport = :sport, event_date = :event_date, venue = :venue, description = :description, image_path = :image_path WHERE id = :event_id";
                $pdo->prepare($updateSql)->execute([":title" => $title, ":sport" => $sport, ":event_date" => $eventDate, ":venue" => $venue, ":description" => $description, ":image_path" => $imagePath, ":event_id" => $eventId]);
                $_SESSION["flash_success"] = "Event updated successfully.";
            } else {
                $insertSql = "INSERT INTO events (title, sport, event_date, venue, description, image_path) VALUES (:title, :sport, :event_date, :venue, :description, :image_path)";
                $pdo->prepare($insertSql)->execute([":title" => $title, ":sport" => $sport, ":event_date" => $eventDate, ":venue" => $venue, ":description" => $description, ":image_path" => $imagePath]);
                $_SESSION["flash_success"] = "Event created successfully.";
            }
        } catch (Throwable $e) {
            $_SESSION["flash_error"] = "Event save failed. " . $e->getMessage();
        }
        header("Location: admin_dashboard.php?tab=events");
        exit;

    } elseif ($entityType === "coach") {
        $coachId = (int) ($_POST["coach_id"] ?? 0);
        
        if ($action === "delete") {
            try {
                $pdo->prepare("UPDATE events SET created_by_coach_id = NULL WHERE created_by_coach_id = :id")->execute([':id' => $coachId]);
                $pdo->prepare("DELETE FROM coaches WHERE id = :id")->execute([':id' => $coachId]);
                $_SESSION["flash_success"] = "Coach deleted successfully.";
            } catch (Throwable $e) {
                $_SESSION["flash_error"] = "Could not delete coach.";
            }
            header("Location: admin_dashboard.php?tab=coaches");
            exit;
        }

        $firstName = trim($_POST["first_name"] ?? "");
        $lastName = trim($_POST["last_name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $regNo = trim($_POST["reg_no"] ?? "");
        $sport = trim($_POST["sport"] ?? "");
        $password = trim($_POST["password"] ?? "");

        if ($firstName === "" || $lastName === "" || $email === "" || $regNo === "" || $sport === "") {
            $_SESSION["flash_error"] = "Please fill all required fields.";
            header("Location: admin_dashboard.php?tab=coaches");
            exit;
        }

        try {
            if ($action === "update") {
                if ($password !== "") {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE coaches SET first_name = :fn, last_name = :ln, email = :email, reg_no = :reg, sport = :sport, password_hash = :hash WHERE id = :id");
                    $stmt->execute([':fn' => $firstName, ':ln' => $lastName, ':email' => $email, ':reg' => $regNo, ':sport' => $sport, ':hash' => $hash, ':id' => $coachId]);
                } else {
                    $stmt = $pdo->prepare("UPDATE coaches SET first_name = :fn, last_name = :ln, email = :email, reg_no = :reg, sport = :sport WHERE id = :id");
                    $stmt->execute([':fn' => $firstName, ':ln' => $lastName, ':email' => $email, ':reg' => $regNo, ':sport' => $sport, ':id' => $coachId]);
                }
                $_SESSION["flash_success"] = "Coach updated successfully.";
            } else {
                if ($password === "") {
                    $_SESSION["flash_error"] = "Password is required for new coach.";
                    header("Location: admin_dashboard.php?tab=coaches");
                    exit;
                }
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO coaches (first_name, last_name, email, reg_no, sport, password_hash) VALUES (:fn, :ln, :email, :reg, :sport, :hash)");
                $stmt->execute([':fn' => $firstName, ':ln' => $lastName, ':email' => $email, ':reg' => $regNo, ':sport' => $sport, ':hash' => $hash]);
                $_SESSION["flash_success"] = "Coach created successfully.";
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) $_SESSION["flash_error"] = "Email or Reg No already exists.";
            else $_SESSION["flash_error"] = "Database error occurred.";
        }
        header("Location: admin_dashboard.php?tab=coaches");
        exit;

    } elseif ($entityType === "student") {
        $studentId = (int) ($_POST["student_id"] ?? 0);
        
        if ($action === "delete") {
            try {
                $pdo->prepare("DELETE FROM student_event_registrations WHERE student_id = :id")->execute([':id' => $studentId]);
                $pdo->prepare("DELETE FROM students WHERE id = :id")->execute([':id' => $studentId]);
                $_SESSION["flash_success"] = "Student deleted successfully.";
            } catch (Throwable $e) {
                $_SESSION["flash_error"] = "Could not delete student.";
            }
            header("Location: admin_dashboard.php?tab=students");
            exit;
        }

        $firstName = trim($_POST["first_name"] ?? "");
        $lastName = trim($_POST["last_name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $regNo = trim($_POST["reg_no"] ?? "");
        $sport = trim($_POST["sport"] ?? "");
        $password = trim($_POST["password"] ?? "");

        if ($firstName === "" || $lastName === "" || $email === "" || $regNo === "" || $sport === "") {
            $_SESSION["flash_error"] = "Please fill all required fields.";
            header("Location: admin_dashboard.php?tab=students");
            exit;
        }

        try {
            if ($action === "update") {
                if ($password !== "") {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE students SET first_name = :fn, last_name = :ln, email = :email, reg_no = :reg, sport = :sport, password_hash = :hash WHERE id = :id");
                    $stmt->execute([':fn' => $firstName, ':ln' => $lastName, ':email' => $email, ':reg' => $regNo, ':sport' => $sport, ':hash' => $hash, ':id' => $studentId]);
                } else {
                    $stmt = $pdo->prepare("UPDATE students SET first_name = :fn, last_name = :ln, email = :email, reg_no = :reg, sport = :sport WHERE id = :id");
                    $stmt->execute([':fn' => $firstName, ':ln' => $lastName, ':email' => $email, ':reg' => $regNo, ':sport' => $sport, ':id' => $studentId]);
                }
                $_SESSION["flash_success"] = "Student updated successfully.";
            } else {
                if ($password === "") {
                    $_SESSION["flash_error"] = "Password is required for new student.";
                    header("Location: admin_dashboard.php?tab=students");
                    exit;
                }
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO students (first_name, last_name, email, reg_no, sport, password_hash) VALUES (:fn, :ln, :email, :reg, :sport, :hash)");
                $stmt->execute([':fn' => $firstName, ':ln' => $lastName, ':email' => $email, ':reg' => $regNo, ':sport' => $sport, ':hash' => $hash]);
                $_SESSION["flash_success"] = "Student created successfully.";
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) $_SESSION["flash_error"] = "Email or Reg No already exists.";
            else $_SESSION["flash_error"] = "Database error occurred.";
        }
        header("Location: admin_dashboard.php?tab=students");
        exit;
    }
}

// Fetch stats
$totalEvents = 0; $totalRegistrations = 0; $totalCoaches = 0; $totalStudents = 0;
try {
    $totalEvents = (int) $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
    $totalRegistrations = (int) $pdo->query("SELECT COUNT(*) FROM student_event_registrations")->fetchColumn();
    $totalCoaches = (int) $pdo->query("SELECT COUNT(*) FROM coaches")->fetchColumn();
    $totalStudents = (int) $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
} catch (Throwable $e) {}

$events = []; $coaches = []; $students = [];
$editEvent = null; $editCoach = null; $editStudent = null;

if ($currentTab === 'events') {
    try {
        $events = $pdo->query("SELECT e.id, e.title, e.sport, e.event_date, e.venue, e.description, e.image_path, (SELECT COUNT(*) FROM student_event_registrations ser WHERE ser.event_id = e.id) AS registered_students FROM events e ORDER BY e.event_date DESC")->fetchAll();
        if (isset($_GET['edit_event_id'])) {
            $stmt = $pdo->prepare("SELECT * FROM events WHERE id = :id LIMIT 1");
            $stmt->execute([":id" => (int)$_GET['edit_event_id']]);
            $editEvent = $stmt->fetch() ?: null;
        }
    } catch (Throwable $e) {}
} elseif ($currentTab === 'coaches') {
    try {
        $coaches = $pdo->query("SELECT * FROM coaches ORDER BY id DESC")->fetchAll();
        if (isset($_GET['edit_coach_id'])) {
            $stmt = $pdo->prepare("SELECT * FROM coaches WHERE id = :id LIMIT 1");
            $stmt->execute([":id" => (int)$_GET['edit_coach_id']]);
            $editCoach = $stmt->fetch() ?: null;
        }
    } catch (Throwable $e) {}
} elseif ($currentTab === 'students') {
    try {
        $students = $pdo->query("SELECT * FROM students ORDER BY id DESC")->fetchAll();
        if (isset($_GET['edit_student_id'])) {
            $stmt = $pdo->prepare("SELECT * FROM students WHERE id = :id LIMIT 1");
            $stmt->execute([":id" => (int)$_GET['edit_student_id']]);
            $editStudent = $stmt->fetch() ?: null;
        }
    } catch (Throwable $e) {}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard | LPU Sports</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <style>
    :root{--primary:#2563eb;--primary-dark:#1d4ed8;--dark:#0f172a;--muted:#64748b;--bg:#f1f5f9;--white:#fff}
    *{margin:0;padding:0;box-sizing:border-box}
    body{font-family:"Poppins",Arial,sans-serif;background:var(--bg);color:var(--dark)}
    .container{width:min(1200px,96%);margin:0 auto}
    .top-nav{background:#fff;border-bottom:1px solid #e2e8f0;position:sticky;top:0;z-index:40;box-shadow:0 1px 3px rgba(0,0,0,0.05)}
    .nav-inner{display:flex;justify-content:space-between;align-items:center;padding:16px 0;gap:10px;flex-wrap:wrap}
    .logo{text-decoration:none;color:var(--primary);font-weight:800;font-size:1.2rem;display:flex;align-items:center;gap:8px;}
    .nav-actions a{text-decoration:none;color:#fff;background:var(--dark);padding:10px 16px;border-radius:10px;font-weight:600;transition:0.2s;}
    .nav-actions a:hover{background:#334155;}
    .hero{margin-top:24px;background:linear-gradient(135deg,#1e3a8a,#3b82f6);color:#fff;padding:40px;border-radius:20px;box-shadow:0 10px 25px rgba(37,99,235,0.2);position:relative;overflow:hidden;}
    .hero h1{font-size: 2.2rem; margin-bottom: 8px; z-index: 2; position:relative;}
    .hero p{color:#bfdbfe; font-size:1.1rem; z-index: 2; position:relative;}
    .hero i.bg-icon {position:absolute; right:-20px; bottom:-40px; font-size:12rem; color:rgba(255,255,255,0.1); transform:rotate(-15deg); z-index:1;}
    .flash{margin-top:20px;padding:16px;border-radius:12px;font-weight:500;}
    .flash-ok{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
    .flash-error{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
    .cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;margin:24px 0}
    .card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:24px;box-shadow:0 4px 6px -1px rgba(0,0,0,.05);display:flex;align-items:center;gap:20px;}
    .card-icon{width:60px;height:60px;border-radius:16px;background:#eff6ff;color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:1.8rem;}
    .card-content h3{font-size:2rem;color:var(--dark);line-height:1.2;}
    .card-content p{color:var(--muted);font-weight:500;font-size:0.95rem;}
    .tabs{display:flex;gap:12px;margin-bottom:24px;border-bottom:2px solid #e2e8f0;padding-bottom:12px;overflow-x:auto;}
    .tab{text-decoration:none;padding:12px 24px;border-radius:12px;font-weight:600;color:var(--muted);transition:0.2s;display:flex;align-items:center;gap:8px;white-space:nowrap;}
    .tab:hover{background:#f1f5f9;color:var(--dark);}
    .tab.active{background:var(--primary);color:#fff;box-shadow:0 4px 10px rgba(37,99,235,0.2);}
    .section{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:24px;margin-bottom:24px;box-shadow:0 4px 6px -1px rgba(0,0,0,.05);}
    .section h2{margin-bottom:20px;font-size:1.4rem;display:flex;align-items:center;gap:10px;padding-bottom:12px;border-bottom:1px solid #f1f5f9;}
    .grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
    .full{grid-column:1 / -1}
    label{display:block;font-size:.95rem;font-weight:600;margin-bottom:6px;color:#334155}
    input,select,textarea{width:100%;padding:12px 16px;border:1px solid #cbd5e1;border-radius:10px;font-family:inherit;font-size:1rem;transition:0.2s;}
    input:focus,textarea:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(37,99,235,0.1);}
    textarea{min-height:120px;resize:vertical}
    input[type="file"]{padding:9px 16px; background:#f8fafc;}
    .btn{border:none;background:var(--primary);color:#fff;padding:12px 24px;border-radius:10px;font-weight:600;font-size:1rem;cursor:pointer;transition:0.2s;display:inline-flex;align-items:center;gap:8px;}
    .btn:hover{background:var(--primary-dark);}
    .inline-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:10px;}
    .link-btn{display:inline-flex;align-items:center;gap:6px;text-decoration:none;background:#f1f5f9;color:#475569;padding:8px 16px;border-radius:8px;font-weight:600;transition:0.2s;}
    .link-btn:hover{background:#e2e8f0;}
    .danger-btn{background:#ef4444;color:white;}
    .danger-btn:hover{background:#dc2626;}
    .edit-btn{background:#e0f2fe;color:#0369a1;}
    .edit-btn:hover{background:#bae6fd;}
    table{width:100%;border-collapse:separate;border-spacing:0;}
    th,td{text-align:left;padding:16px;border-bottom:1px solid #e2e8f0;font-size:.95rem;vertical-align:middle}
    th{background:#f8fafc;color:#475569;font-weight:600;text-transform:uppercase;font-size:0.85rem;letter-spacing:0.5px;}
    th:first-child{border-top-left-radius:10px;}
    th:last-child{border-top-right-radius:10px;}
    .badge{display:inline-block;padding:6px 12px;border-radius:999px;background:#eff6ff;color:#1d4ed8;font-weight:600;font-size:.8rem}
    .event-img-thumb{width:60px;height:45px;object-fit:cover;border-radius:6px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:1.2rem;}
    @media (max-width:860px){.grid{grid-template-columns:1fr}table,thead,tbody,tr,th,td{display:block}th{display:none}td{padding:10px 0}td:first-child{font-weight:bold;font-size:1.1rem;}tr{border:1px solid #e2e8f0;border-radius:10px;padding:16px;margin-bottom:16px;}}
  </style>
</head>
<body>
  <header class="top-nav">
    <div class="container nav-inner">
      <a class="logo" href="index.php"><i class="fa-solid fa-shield-halved"></i> LPU Admin Portal</a>
      <div class="nav-actions">
        <a href="index.php"><i class="fa-solid fa-house"></i> Home</a>
      </div>
    </div>
  </header>

  <main class="container">
    <section class="hero">
      <i class="fa-solid fa-gears bg-icon"></i>
      <h1>Developer Dashboard</h1>
      <p>Manage all campus sports events, track registrations, and maintain the platform coaches and students.</p>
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
        <div class="card-icon"><i class="fa-solid fa-calendar-check"></i></div>
        <div class="card-content"><h3><?= $totalEvents ?></h3><p>Total Events</p></div>
      </article>
      <article class="card">
        <div class="card-icon" style="background:#f0fdf4;color:#16a34a;"><i class="fa-solid fa-users"></i></div>
        <div class="card-content"><h3><?= $totalRegistrations ?></h3><p>Total Registrations</p></div>
      </article>
      <article class="card">
        <div class="card-icon" style="background:#fefce8;color:#ca8a04;"><i class="fa-solid fa-user-tie"></i></div>
        <div class="card-content"><h3><?= $totalCoaches ?></h3><p>Registered Coaches</p></div>
      </article>
      <article class="card">
        <div class="card-icon" style="background:#fdf2f8;color:#db2777;"><i class="fa-solid fa-user-graduate"></i></div>
        <div class="card-content"><h3><?= $totalStudents ?></h3><p>Registered Students</p></div>
      </article>
    </section>

    <div class="tabs">
      <a href="?tab=events" class="tab <?= $currentTab === 'events' ? 'active' : '' ?>"><i class="fa-solid fa-calendar-days"></i> Manage Events</a>
      <a href="?tab=coaches" class="tab <?= $currentTab === 'coaches' ? 'active' : '' ?>"><i class="fa-solid fa-user-tie"></i> Manage Coaches</a>
      <a href="?tab=students" class="tab <?= $currentTab === 'students' ? 'active' : '' ?>"><i class="fa-solid fa-user-graduate"></i> Manage Students</a>
    </div>

    <?php if ($currentTab === 'events'): ?>
      <section class="section" id="form-section">
        <h2><i class="fa-solid <?= $editEvent ? 'fa-pen-to-square' : 'fa-calendar-plus' ?>"></i> <?= $editEvent ? "Edit Event" : "Create New Event" ?></h2>
        <form method="post" action="admin_dashboard.php?tab=events" enctype="multipart/form-data">
          <input type="hidden" name="entity_type" value="event">
          <input type="hidden" name="action" value="<?= $editEvent ? "update" : "create" ?>">
          <?php if ($editEvent): ?><input type="hidden" name="event_id" value="<?= (int) $editEvent["id"] ?>"><?php endif; ?>
          <div class="grid">
            <div><label>Event Title</label><input name="title" type="text" value="<?= htmlspecialchars((string) ($editEvent["title"] ?? "")) ?>" required></div>
            <div><label>Sport</label><input name="sport" type="text" value="<?= htmlspecialchars((string) ($editEvent["sport"] ?? "")) ?>" required></div>
            <div><label>Event Date</label><input name="event_date" type="date" value="<?= htmlspecialchars((string) ($editEvent["event_date"] ?? "")) ?>" required></div>
            <div><label>Venue</label><input name="venue" type="text" value="<?= htmlspecialchars((string) ($editEvent["venue"] ?? "")) ?>" required></div>
            <div class="full">
              <label>Event Image (Optional)</label>
              <input type="file" name="event_image" accept="image/*">
              <?php if ($editEvent && !empty($editEvent['image_path'])): ?>
                <p style="margin-top:8px;font-size:0.9rem;color:var(--primary);"><i class="fa-solid fa-image"></i> <a href="<?= htmlspecialchars($editEvent['image_path']) ?>" target="_blank" style="color:inherit;">View current image</a></p>
              <?php endif; ?>
            </div>
            <div class="full"><label>Description</label><textarea name="description"><?= htmlspecialchars((string) ($editEvent["description"] ?? "")) ?></textarea></div>
          </div>
          <div class="inline-actions" style="margin-top: 20px;">
            <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= $editEvent ? "Save Changes" : "Create Event" ?></button>
            <?php if ($editEvent): ?><a class="link-btn" href="admin_dashboard.php?tab=events"><i class="fa-solid fa-xmark"></i> Cancel Edit</a><?php endif; ?>
          </div>
        </form>
      </section>

      <section class="section">
        <h2><i class="fa-solid fa-list-check"></i> All Events Overview</h2>
        <?php if (empty($events)): ?>
          <p style="color:var(--muted);text-align:center;padding:20px;">No events exist in the system yet.</p>
        <?php else: ?>
          <div style="overflow-x:auto;">
            <table>
              <thead><tr><th>Image</th><th>Event Title</th><th>Sport</th><th>Date</th><th>Venue</th><th>Reg.</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($events as $event): ?>
                  <tr>
                    <td>
                      <?php if (!empty($event["image_path"]) && file_exists(__DIR__ . '/' . $event["image_path"])): ?>
                        <img src="<?= htmlspecialchars($event["image_path"]) ?>" alt="Event" class="event-img-thumb">
                      <?php else: ?><div class="event-img-thumb"><i class="fa-solid fa-image"></i></div><?php endif; ?>
                    </td>
                    <td style="font-weight:600;color:var(--dark);"><?= htmlspecialchars($event["title"]) ?></td>
                    <td><span class="badge"><?= htmlspecialchars($event["sport"]) ?></span></td>
                    <td><?= date('M j, Y', strtotime($event["event_date"])) ?></td>
                    <td><?= htmlspecialchars($event["venue"]) ?></td>
                    <td><span style="font-weight:bold;color:var(--primary);"><?= (int) $event["registered_students"] ?></span></td>
                    <td>
                      <div class="inline-actions">
                        <a class="link-btn edit-btn" href="admin_dashboard.php?tab=events&edit_event_id=<?= (int) $event["id"] ?>#form-section"><i class="fa-solid fa-pen"></i></a>
                        <form method="post" action="admin_dashboard.php?tab=events" onsubmit="return confirm('Delete this event?');" style="margin:0;">
                          <input type="hidden" name="entity_type" value="event"><input type="hidden" name="action" value="delete"><input type="hidden" name="event_id" value="<?= (int) $event["id"] ?>">
                          <button class="btn danger-btn" type="submit" style="padding:10px 14px;border-radius:8px;"><i class="fa-solid fa-trash"></i></button>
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
    
    <?php elseif ($currentTab === 'coaches'): ?>
      <section class="section" id="form-section">
        <h2><i class="fa-solid <?= $editCoach ? 'fa-pen-to-square' : 'fa-user-plus' ?>"></i> <?= $editCoach ? "Edit Coach" : "Add New Coach" ?></h2>
        <form method="post" action="admin_dashboard.php?tab=coaches">
          <input type="hidden" name="entity_type" value="coach">
          <input type="hidden" name="action" value="<?= $editCoach ? "update" : "create" ?>">
          <?php if ($editCoach): ?><input type="hidden" name="coach_id" value="<?= (int) $editCoach["id"] ?>"><?php endif; ?>
          <div class="grid">
            <div><label>First Name</label><input name="first_name" type="text" value="<?= htmlspecialchars((string) ($editCoach["first_name"] ?? "")) ?>" required></div>
            <div><label>Last Name</label><input name="last_name" type="text" value="<?= htmlspecialchars((string) ($editCoach["last_name"] ?? "")) ?>" required></div>
            <div><label>Email</label><input name="email" type="email" value="<?= htmlspecialchars((string) ($editCoach["email"] ?? "")) ?>" required></div>
            <div><label>Registration Number</label><input name="reg_no" type="text" value="<?= htmlspecialchars((string) ($editCoach["reg_no"] ?? "")) ?>" required></div>
            <div><label>Sport</label><input name="sport" type="text" value="<?= htmlspecialchars((string) ($editCoach["sport"] ?? "")) ?>" required></div>
            <div>
              <label>Password <?= $editCoach ? '(Leave blank to keep current)' : '' ?></label>
              <input name="password" type="password" <?= $editCoach ? '' : 'required' ?>>
            </div>
          </div>
          <div class="inline-actions" style="margin-top: 20px;">
            <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= $editCoach ? "Save Changes" : "Create Coach" ?></button>
            <?php if ($editCoach): ?><a class="link-btn" href="admin_dashboard.php?tab=coaches"><i class="fa-solid fa-xmark"></i> Cancel Edit</a><?php endif; ?>
          </div>
        </form>
      </section>

      <section class="section">
        <h2><i class="fa-solid fa-users-gear"></i> All Registered Coaches</h2>
        <?php if (empty($coaches)): ?>
          <p style="color:var(--muted);text-align:center;padding:20px;">No coaches exist in the system yet.</p>
        <?php else: ?>
          <div style="overflow-x:auto;">
            <table>
              <thead><tr><th>Name</th><th>Email</th><th>Reg No.</th><th>Sport</th><th>Registered On</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($coaches as $coach): ?>
                  <tr>
                    <td style="font-weight:600;color:var(--dark);"><?= htmlspecialchars($coach["first_name"] . " " . $coach["last_name"]) ?></td>
                    <td><?= htmlspecialchars($coach["email"]) ?></td>
                    <td><code><?= htmlspecialchars($coach["reg_no"]) ?></code></td>
                    <td><span class="badge"><?= htmlspecialchars($coach["sport"]) ?></span></td>
                    <td><?= date('M j, Y', strtotime($coach["created_at"])) ?></td>
                    <td>
                      <div class="inline-actions">
                        <a class="link-btn edit-btn" href="admin_dashboard.php?tab=coaches&edit_coach_id=<?= (int) $coach["id"] ?>#form-section"><i class="fa-solid fa-pen"></i></a>
                        <form method="post" action="admin_dashboard.php?tab=coaches" onsubmit="return confirm('Delete this coach? Events created by them will be preserved but unlinked.');" style="margin:0;">
                          <input type="hidden" name="entity_type" value="coach"><input type="hidden" name="action" value="delete"><input type="hidden" name="coach_id" value="<?= (int) $coach["id"] ?>">
                          <button class="btn danger-btn" type="submit" style="padding:10px 14px;border-radius:8px;"><i class="fa-solid fa-trash"></i></button>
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

    <?php elseif ($currentTab === 'students'): ?>
      <section class="section" id="form-section">
        <h2><i class="fa-solid <?= $editStudent ? 'fa-pen-to-square' : 'fa-user-plus' ?>"></i> <?= $editStudent ? "Edit Student" : "Add New Student" ?></h2>
        <form method="post" action="admin_dashboard.php?tab=students">
          <input type="hidden" name="entity_type" value="student">
          <input type="hidden" name="action" value="<?= $editStudent ? "update" : "create" ?>">
          <?php if ($editStudent): ?><input type="hidden" name="student_id" value="<?= (int) $editStudent["id"] ?>"><?php endif; ?>
          <div class="grid">
            <div><label>First Name</label><input name="first_name" type="text" value="<?= htmlspecialchars((string) ($editStudent["first_name"] ?? "")) ?>" required></div>
            <div><label>Last Name</label><input name="last_name" type="text" value="<?= htmlspecialchars((string) ($editStudent["last_name"] ?? "")) ?>" required></div>
            <div><label>Email</label><input name="email" type="email" value="<?= htmlspecialchars((string) ($editStudent["email"] ?? "")) ?>" required></div>
            <div><label>Registration Number</label><input name="reg_no" type="text" value="<?= htmlspecialchars((string) ($editStudent["reg_no"] ?? "")) ?>" required></div>
            <div><label>Sport Interest</label><input name="sport" type="text" value="<?= htmlspecialchars((string) ($editStudent["sport"] ?? "")) ?>" required></div>
            <div>
              <label>Password <?= $editStudent ? '(Leave blank to keep current)' : '' ?></label>
              <input name="password" type="password" <?= $editStudent ? '' : 'required' ?>>
            </div>
          </div>
          <div class="inline-actions" style="margin-top: 20px;">
            <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= $editStudent ? "Save Changes" : "Create Student" ?></button>
            <?php if ($editStudent): ?><a class="link-btn" href="admin_dashboard.php?tab=students"><i class="fa-solid fa-xmark"></i> Cancel Edit</a><?php endif; ?>
          </div>
        </form>
      </section>

      <section class="section">
        <h2><i class="fa-solid fa-users"></i> All Registered Students</h2>
        <?php if (empty($students)): ?>
          <p style="color:var(--muted);text-align:center;padding:20px;">No students exist in the system yet.</p>
        <?php else: ?>
          <div style="overflow-x:auto;">
            <table>
              <thead><tr><th>Name</th><th>Email</th><th>Reg No.</th><th>Sport</th><th>Registered On</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($students as $student): ?>
                  <tr>
                    <td style="font-weight:600;color:var(--dark);"><?= htmlspecialchars($student["first_name"] . " " . $student["last_name"]) ?></td>
                    <td><?= htmlspecialchars($student["email"]) ?></td>
                    <td><code><?= htmlspecialchars($student["reg_no"]) ?></code></td>
                    <td><span class="badge"><?= htmlspecialchars($student["sport"]) ?></span></td>
                    <td><?= date('M j, Y', strtotime($student["created_at"])) ?></td>
                    <td>
                      <div class="inline-actions">
                        <a class="link-btn edit-btn" href="admin_dashboard.php?tab=students&edit_student_id=<?= (int) $student["id"] ?>#form-section"><i class="fa-solid fa-pen"></i></a>
                        <form method="post" action="admin_dashboard.php?tab=students" onsubmit="return confirm('Delete this student? Their event registrations will also be removed.');" style="margin:0;">
                          <input type="hidden" name="entity_type" value="student"><input type="hidden" name="action" value="delete"><input type="hidden" name="student_id" value="<?= (int) $student["id"] ?>">
                          <button class="btn danger-btn" type="submit" style="padding:10px 14px;border-radius:8px;"><i class="fa-solid fa-trash"></i></button>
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
    <?php endif; ?>
  </main>
</body>
</html>
