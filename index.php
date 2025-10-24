<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php'; // ✅ Connect to database

$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['privacy_action'])) {
  $name  = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $type  = trim($_POST['privacy_action'] ?? '');
  $msg   = trim($_POST['message'] ?? '');

  // Debug: Check what data we're receiving
  error_log("GDPR Request Data: Name=$name, Email=$email, Type=$type");

  if (filter_var($email, FILTER_VALIDATE_EMAIL) && $type) {
    // Insert GDPR request into database
    $stmt = $conn->prepare("INSERT INTO privacy_requests (name, email, action_type, message) VALUES (?, ?, ?, ?)");
    if ($stmt) {
      $stmt->bind_param("ssss", $name, $email, $type, $msg);
      if ($stmt->execute()) {
        $flash = '✅ Your GDPR request has been saved successfully. We will contact you shortly.';
        error_log("GDPR request saved successfully for: $email");
      } else {
        $error_msg = '❌ Database error: Unable to save your request. (' . $stmt->error . ')';
        $flash = $error_msg;
        error_log($error_msg);
      }
      $stmt->close();
    } else {
      $error_msg = '❌ Query preparation failed: ' . $conn->error;
      $flash = $error_msg;
      error_log($error_msg);
    }
  } else {
    $flash = '⚠️ Please provide a valid email and choose a request type.';
    error_log("GDPR request validation failed: Email=$email, Type=$type");
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Privacy Policy • Ride Rocket</title>
  <meta name="description" content="Privacy Policy (Datenschutzerklärung) for Ride Rocket — how we collect, use, and protect your data and your rights under GDPR." />
  <style>
    :root {
      --bg:#0b0f14; --panel:#111821; --muted:#99a3ad; --text:#e8eef5; 
      --brand:#00bcd4; --accent:#7cffb2; --ring: rgba(0,209,255,0.35);
    }
    * { box-sizing:border-box; }
    html,body { height:100%; }
    body {
      margin:0; 
      font-family:ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Inter, "Helvetica Neue", Arial;
      background:linear-gradient(180deg,#0a0e14, #0d1420 40%, #0a0f18);
      color:var(--text);
    }
    a { color:var(--brand); text-decoration:none; }
    a:hover { text-decoration:underline; }

    .container { max-width:1100px; margin:0 auto; padding:24px; }
    .hero { padding:56px 0 24px; text-align:center; }
    .badge {
      display:inline-flex;align-items:center;gap:8px;
      border:1px solid #213040;border-radius:999px;
      padding:6px 12px;color:var(--muted);font-size:12px;
    }
    .title { font-size:42px;line-height:1.1;margin:12px 0 6px; }
    .subtitle { color:var(--muted);margin:0 auto 18px;max-width:760px; }
    .btn {
      display:inline-block;
      background:linear-gradient(135deg, var(--brand), #2196f3);
      color:#fff; padding:12px 20px;
      border-radius:10px; font-weight:600;
      transition:background 0.3s ease; cursor:pointer;
    }
    .btn:hover { background:linear-gradient(135deg,#2196f3, var(--brand)); }

    .grid { display:grid;grid-template-columns:1.1fr 0.9fr;gap:24px; }
    @media (max-width:980px){ .grid{grid-template-columns:1fr;} }

    .card {
      background:linear-gradient(180deg,#0f1621,#0c121b);
      border:1px solid #1c2a3a;
      border-radius:16px;
      padding:20px;
      box-shadow:0 10px 30px rgba(0,0,0,0.35);
    }
    .card h2 { margin:0 0 10px; font-size:20px; }
    .muted { color:var(--muted); }

    details.policy {
      border:1px solid #1c2a3a; border-radius:14px;
      padding:14px 16px;
      background:linear-gradient(180deg,#0e1520,#0b111a);
      margin:14px 0;
    }
    summary { cursor:pointer; list-style:none; font-weight:600; }
    summary::-webkit-details-marker { display:none; }
    details[open] { outline:2px solid var(--ring); }

    form .row { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
    @media (max-width:720px){ form .row{grid-template-columns:1fr;} }
    label { display:block; font-size:14px; color:var(--muted); margin:8px 0 6px; }
    input, select, textarea {
      width:100%; background:#0b121b; border:1px solid #1e2a39;
      color:var(--text); border-radius:10px; padding:10px 12px;
    }
    textarea { min-height:100px; }
    .flash {
      background:linear-gradient(180deg,#132134,#0c1625);
      border:1px solid #1f3350;
      padding:12px 14px; border-radius:12px;
      margin:12px 0;
    }

    .footer { margin:40px 0 80px; text-align:center; color:var(--muted); }
  </style>
</head>
<body>
  <div class="container">
    <header class="hero">
      <div class="badge">GDPR / DSGVO Compliant</div>
      <h1 class="title">Privacy Policy (Datenschutzerklärung)</h1>
      <p class="subtitle">Learn how Ride Rocket collects, uses, and protects your data responsibly in compliance with GDPR.</p>

      <!-- ✅ Mail Us Button -->
      <div style="margin-top:20px;">
        <a href="mail.php" class="btn">✉️ Mail Us</a>
      </div>
    </header>

    <?php if (!empty($flash)): ?>
      <div class="flash" role="status"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>

    <main class="grid" id="policyRoot">
      <section class="card">
        <h2>Policy Overview</h2>
        <details class="policy" open>
          <summary>1) Controller (Verantwortlicher)</summary>
          <p><strong>Ride Rocket</strong><br>
          Ansprechpartner: Naeem Anwar<br>
          Meyenburger Tor 24, 16928 Pritzwalk, Deutschland<br>
          Tel.: (0152) 23187763 — Email: <a href="mailto:riderocket873@gmail.com">riderocket873@gmail.com</a></p>
        </details>
        <details class="policy">
          <summary>2) Data Collection & Purpose</summary>
          <p>We collect personal data necessary for our operations, communication, and service improvements.</p>
        </details>
        <details class="policy">
          <summary>3) Cookies</summary>
          <p>Our website uses cookies to provide functionality and enhance your experience. You can disable cookies in your browser.</p>
        </details>
        <details class="policy">
          <summary>4) Rights of Users</summary>
          <ul>
            <li>Access, correction, and deletion of your data</li>
            <li>Objection to processing</li>
            <li>Data portability and consent withdrawal</li>
          </ul>
        </details>
      </section>

      <aside class="card">
        <h2>Submit a GDPR Request</h2>
        <form method="post" action="#policyRoot">
          <div class="row">
            <div>
              <label for="name">Full name</label>
              <input id="name" name="name" type="text" placeholder="Jane Doe" />
            </div>
            <div>
              <label for="email">Email</label>
              <input id="email" name="email" type="email" placeholder="you@example.com" required />
            </div>
          </div>
          <label for="privacy_action">Request type</label>
          <select id="privacy_action" name="privacy_action" required>
            <option value="">Select…</option>
            <option value="access">Access my data</option>
            <option value="rectification">Rectify my data</option>
            <option value="erasure">Erase my data</option>
            <option value="restriction">Restrict processing</option>
            <option value="portability">Data portability</option>
            <option value="objection">Object to processing</option>
            <option value="withdrawal">Withdraw consent</option>
          </select>
          <label for="message">Details (optional)</label>
          <textarea id="message" name="message" placeholder="Provide any relevant details…"></textarea>
          <button class="btn" type="submit">Submit Request</button>
        </form>
      </aside>
    </main>

    <footer class="footer">
      <p>Last updated: <time datetime="2025-10-24">24 Oct 2025</time></p>
      <p>
        Have more questions? <a href="mail.php" class="btn">✉️ Contact via Mail</a>
      </p>
      <p>
        © 2025 Ride Rocket — All rights reserved. | 
        Email: <a href="mailto:riderocket873@gmail.com">riderocket873@gmail.com</a>
      </p>
    </footer>
  </div>
</body>
</html>
