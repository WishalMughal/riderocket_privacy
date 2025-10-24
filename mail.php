<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php'; // include your MySQL connection

// Initialize variables at the top
$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $name = htmlspecialchars(trim($_POST["name"] ?? ""));
  $email = htmlspecialchars(trim($_POST["email"] ?? ""));
  $subject = htmlspecialchars(trim($_POST["subject"] ?? ""));
  $message = htmlspecialchars(trim($_POST["message"] ?? ""));

  if (!$name || !$email || !$subject || !$message) {
    $error = "⚠️ Please fill in all fields.";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "⚠️ Please enter a valid email address.";
  } else {
    // Insert data into MySQL database
    $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
    if ($stmt) {
      $stmt->bind_param("ssss", $name, $email, $subject, $message);
      if ($stmt->execute()) {
        $success = "✅ Your message has been saved successfully!";
      } else {
        $error = "❌ Failed to save message: " . $stmt->error;
      }
      $stmt->close();
    } else {
      $error = "❌ Database error: " . $conn->error;
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Contact Us | Ride Rocket</title>
  <style>
    :root {
      --bg: #0d1117;
      --panel: #161b22;
      --border: #30363d;
      --text: #e6edf3;
      --accent: #00bcd4;
      --error: #ff5555;
      --success: #22c55e;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Poppins', sans-serif;
      background: var(--bg);
      color: var(--text);
      display: flex;
      flex-direction: column;
      min-height: 100vh;
    }
    header {
      background: linear-gradient(135deg, var(--accent), #2196f3);
      padding: 40px 20px;
      text-align: center;
      color: white;
    }
    header h1 { margin: 0; font-size: 2.5rem; }
    main {
      flex: 1;
      display: flex;
      justify-content: center;
      align-items: flex-start;
      padding: 40px 20px;
    }
    .form-container {
      background: var(--panel);
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 0 15px rgba(0,0,0,0.4);
      max-width: 600px;
      width: 100%;
      border: 1px solid var(--border);
    }
    h2 { text-align: center; margin-bottom: 20px; }
    form {
      display: flex;
      flex-direction: column;
      gap: 15px;
    }
    input, textarea {
      padding: 12px;
      border-radius: 8px;
      border: 1px solid var(--border);
      background: #0b121b;
      color: var(--text);
      font-size: 1rem;
    }
    input:focus, textarea:focus {
      outline: 2px solid var(--accent);
      border-color: var(--accent);
    }
    button {
      background: linear-gradient(135deg, var(--accent), #2196f3);
      border: none;
      color: white;
      padding: 12px;
      border-radius: 8px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.3s ease;
    }
    button:hover {
      background: linear-gradient(135deg, #2196f3, var(--accent));
    }
    .msg {
      text-align: center;
      padding: 12px;
      border-radius: 8px;
      margin-bottom: 15px;
    }
    .success { background: rgba(34,197,94,0.15); border: 1px solid var(--success); color: var(--success); }
    .error { background: rgba(255,85,85,0.15); border: 1px solid var(--error); color: var(--error); }
    footer {
      text-align: center;
      padding: 20px;
      color: #8b949e;
      border-top: 1px solid var(--border);
    }
    .back-btn {
      display: inline-block;
      margin-top: 20px;
      text-align: center;
      color: var(--accent);
      text-decoration: none;
      font-weight: 600;
    }
    .back-btn:hover { text-decoration: underline; }
  </style>
</head>
<body>
  <header>
    <h1>Contact Ride Rocket</h1>
    <p>We'd love to hear from you! Fill out the form below to contact us.</p>
  </header>

  <main>
    <div class="form-container">
      <h2>Send us a message</h2>

      <?php if (!empty($success)): ?>
        <div class="msg success"><?= htmlspecialchars($success) ?></div>
      <?php elseif (!empty($error)): ?>
        <div class="msg error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form id="contactForm" method="POST" onsubmit="return validateForm()">
        <input type="text" name="name" id="name" placeholder="Your Full Name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" />
        <input type="email" name="email" id="email" placeholder="Your Email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" />
        <input type="text" name="subject" id="subject" placeholder="Subject" value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>" />
        <textarea name="message" id="message" placeholder="Your Message" rows="5"><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
        <button type="submit">Send Message</button>
      </form>

      <a href="index.php" class="back-btn">← Back to Privacy Policy</a>
    </div>
  </main>

  <footer>
    © 2025 Ride Rocket • All rights reserved • 
    <a href="mailto:riderocket873@gmail.com" style="color:var(--accent)">riderocket873@gmail.com</a>
  </footer>

  <script>
    function validateForm() {
      const name = document.getElementById('name').value.trim();
      const email = document.getElementById('email').value.trim();
      const subject = document.getElementById('subject').value.trim();
      const message = document.getElementById('message').value.trim();
      const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/; // Fixed regex - removed double backslashes

      if (!name || !email || !subject || !message) {
        alert('⚠️ Please fill in all fields.');
        return false;
      }
      if (!emailPattern.test(email)) {
        alert('⚠️ Please enter a valid email address.');
        return false;
      }
      return true;
    }
  </script>
</body>
</html>