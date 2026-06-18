<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/db.php';

$isLoggedIn = isset($_SESSION["user_id"]);
$studentName = $isLoggedIn ? ($_SESSION["first_name"] ?? "Student") : "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $message = trim($_POST["message"] ?? "");

    if ($name !== "" && $email !== "" && $subject !== "" && $message !== "") {
        try {
            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $subject, $message]);
            $_SESSION["flash_success"] = "Thank you for your query. Our team will get back to you shortly.";
            header("Location: contact.php");
            exit;
        } catch (PDOException $e) {
            $_SESSION["flash_error"] = "Something went wrong. Please try again later.";
        }
    } else {
        $_SESSION["flash_error"] = "Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contact Us - LPU Sports Management</title>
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
      align-items: center;
      font-family: inherit;
      cursor: pointer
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

    .contact-hero {
      padding: 60px 0 40px;
      text-align: center;
      background: linear-gradient(120deg, rgba(246, 130, 34, .92) 0%, rgba(195, 95, 24, .9) 52%, rgba(36, 33, 35, .96) 100%), url("https://images.unsplash.com/photo-1526676037777-05a232554f77?auto=format&fit=crop&w=1700&q=80") center/cover no-repeat;
      color: var(--white);
    }

    .contact-hero h1 {
      font-size: 2.5rem;
      margin-bottom: 10px;
    }

    .contact-hero p {
      color: #dbe9ff;
      font-size: 1.1rem;
    }

    .contact-wrapper {
      display: grid;
      grid-template-columns: 1fr 1.5fr;
      gap: 40px;
      padding: 60px 0;
    }

    .contact-details {
      background: var(--white);
      border: 1px solid var(--card);
      border-radius: 14px;
      padding: 30px;
      box-shadow: 0 6px 20px rgba(2, 30, 84, .06);
    }

    .contact-details h3 {
      font-size: 1.4rem;
      margin-bottom: 20px;
      color: var(--primary-dark);
    }

    .info-item {
      display: flex;
      gap: 15px;
      margin-bottom: 20px;
    }

    .info-item i {
      font-size: 1.3rem;
      color: var(--primary);
      margin-top: 4px;
    }

    .info-item div h4 {
      font-size: 1.05rem;
      margin-bottom: 4px;
    }

    .info-item div p {
      color: var(--muted);
      font-size: 0.95rem;
    }

    .contact-form {
      background: var(--white);
      border: 1px solid var(--card);
      border-radius: 14px;
      padding: 30px;
      box-shadow: 0 6px 20px rgba(2, 30, 84, .06);
    }

    .contact-form h3 {
      font-size: 1.4rem;
      margin-bottom: 20px;
    }

    .form-group {
      margin-bottom: 15px;
    }

    .form-group label {
      display: block;
      margin-bottom: 6px;
      font-weight: 600;
      font-size: 0.95rem;
    }

    .form-control {
      width: 100%;
      padding: 12px;
      border: 1px solid #dbe5f4;
      border-radius: 8px;
      font-family: inherit;
      font-size: 0.95rem;
      background: #fdfdfd;
      transition: all 0.2s;
    }

    .form-control:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(246, 130, 34, .15);
    }

    textarea.form-control {
      resize: vertical;
      min-height: 120px;
    }

    footer {
      margin-top: 8px;
      background: #0b1220;
      color: #cbd5e1;
      padding: 24px 0;
      text-align: center;
      font-size: .92rem
    }

    .error { background: #ffe9e9; border: 1px solid #ffb8b8; color: #8f1b1b; padding: 10px; border-radius: 8px; margin-bottom: 15px; }
    .ok { background: #e8f7e8; border: 1px solid #9dd8a9; color: #0c5f28; padding: 10px; border-radius: 8px; margin-bottom: 15px; }

    @media (max-width: 800px) {
      .contact-wrapper {
        grid-template-columns: 1fr;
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
          <li><a href="#"><i class="fa-solid fa-calendar-days"></i> Events</a></li>
          <li><a href="contact.php"><i class="fa-solid fa-phone"></i> Contact</a></li>
        </ul>
      </nav>
      <div class="auth-actions">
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
    <section class="contact-hero">
      <div class="container">
        <h1>Contact Us</h1>
        <p>We'd love to hear from you. Get in touch with the LPU Sports Management team.</p>
      </div>
    </section>

    <section class="container contact-wrapper">
      <div class="contact-details">
        <h3>Get In Touch</h3>
        <p style="margin-bottom: 25px; color: var(--muted)">If you have any questions or queries regarding tournaments,
          registrations or schedule, please contact us using the details below or via the form.</p>

        <div class="info-item">
          <i class="fa-solid fa-location-dot"></i>
          <div>
            <h4>Location</h4>
            <p>Lovely Professional University<br>Jalandhar - Delhi G.T. Road<br>Phagwara, Punjab 144411</p>
          </div>
        </div>

        <div class="info-item">
          <i class="fa-solid fa-envelope"></i>
          <div>
            <h4>Email</h4>
            <p>shaikhasif@gmail.com<br>lpu.sports@lpu.co.in</p>
          </div>
        </div>

        <div class="info-item">
          <i class="fa-solid fa-phone-volume"></i>
          <div>
            <h4>Call Us</h4>
            <p>+91-6306336396<br>Mon - Sat, 9:00 AM to 5:00 PM</p>
          </div>
        </div>
      </div>

      <div class="contact-form">
        <h3>Send us a Message</h3>
        <?php if (!empty($_SESSION["flash_error"])): ?><div class="error"><?= htmlspecialchars($_SESSION["flash_error"]) ?></div><?php unset($_SESSION["flash_error"]); endif; ?>
        <?php if (!empty($_SESSION["flash_success"])): ?><div class="ok"><?= htmlspecialchars($_SESSION["flash_success"]) ?></div><?php unset($_SESSION["flash_success"]); endif; ?>
        <form action="contact.php" method="POST">
          <div class="form-group">
            <label for="name">Your Name</label>
            <input type="text" id="name" name="name" class="form-control" placeholder="John Doe" required>
          </div>
          <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" class="form-control" placeholder="john@example.com" required>
          </div>
          <div class="form-group">
            <label for="subject">Subject</label>
            <input type="text" id="subject" name="subject" class="form-control"
              placeholder="Query regarding upcoming tournament" required>
          </div>
          <div class="form-group">
            <label for="message">Message</label>
            <textarea id="message" name="message" class="form-control" placeholder="Write your message here..."
              required></textarea>
          </div>
          <button type="submit" class="btn btn-register"
            style="width: 100%; justify-content: center; padding: 12px; font-size: 1rem;"><i
              class="fa-solid fa-paper-plane"></i> Submit Message</button>
        </form>
      </div>
    </section>
  </main>
  <footer>
    <div class="container">&copy; 2026 LPU Sports Management | Built for student athletes, coaches, and event
      coordinators.</div>
  </footer>
</body>

</html>