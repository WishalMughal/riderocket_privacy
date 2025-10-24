<?php
session_start();

// Authentication check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}

require_once '../web/config.php';

// Initialize variables
$message_count = 0;
$gdpr_count = 0;
$recent_messages = [];
$recent_requests = [];
$success = "";
$error = "";

// Get counts and recent data
try {
    // Contact messages count
    $result = $conn->query("SELECT COUNT(*) as count FROM contact_messages");
    $row = $result->fetch_assoc();
    $message_count = $row['count'];
    
    // GDPR requests count
    $result = $conn->query("SELECT COUNT(*) as count FROM privacy_requests");
    $row = $result->fetch_assoc();
    $gdpr_count = $row['count'];
    
    // Recent messages (last 5)
    $result = $conn->query("SELECT * FROM contact_messages ORDER BY sent_at DESC LIMIT 5");
    $recent_messages = $result->fetch_all(MYSQLI_ASSOC);
    
    // Recent GDPR requests (last 5)
    $result = $conn->query("SELECT * FROM privacy_requests ORDER BY submitted_at DESC LIMIT 5");
    $recent_requests = $result->fetch_all(MYSQLI_ASSOC);
    
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
}

// Handle message deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_message'])) {
    $message_id = intval($_POST['message_id']);
    $stmt = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
    $stmt->bind_param("i", $message_id);
    if ($stmt->execute()) {
        $success = "Message deleted successfully!";
    } else {
        $error = "Failed to delete message: " . $stmt->error;
    }
    $stmt->close();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Handle GDPR request deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_request'])) {
    $request_id = intval($_POST['request_id']);
    $stmt = $conn->prepare("DELETE FROM privacy_requests WHERE id = ?");
    $stmt->bind_param("i", $request_id);
    if ($stmt->execute()) {
        $success = "GDPR request deleted successfully!";
    } else {
        $error = "Failed to delete request: " . $stmt->error;
    }
    $stmt->close();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin_login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Ride Rocket</title>
    <style>
        :root {
            --bg: #0d1117;
            --panel: #161b22;
            --border: #30363d;
            --text: #e6edf3;
            --accent: #00bcd4;
            --success: #22c55e;
            --warning: #f59e0b;
            --error: #ef4444;
            --muted: #8b949e;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
        }
        
        .container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: 250px;
            background: var(--panel);
            border-right: 1px solid var(--border);
            padding: 20px 0;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 20px;
        }
        
        .sidebar-header h2 {
            color: var(--accent);
            font-size: 1.5rem;
        }
        
        .nav-links {
            list-style: none;
            padding: 0 20px;
        }
        
        .nav-links li {
            margin-bottom: 10px;
        }
        
        .nav-links a {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: var(--text);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .nav-links a:hover,
        .nav-links a.active {
            background: rgba(0, 188, 212, 0.1);
            color: var(--accent);
        }
        
        .nav-links .icon {
            margin-right: 10px;
            font-size: 1.2rem;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
        }
        
        .header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
        }
        
        .header h1 {
            color: var(--text);
            font-size: 2rem;
        }
        
        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .logout-btn {
            background: var(--error);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .logout-btn:hover {
            background: #dc2626;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--accent);
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: var(--muted);
            font-size: 0.9rem;
        }
        
        /* Tables */
        .section {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .section-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .section-header h2 {
            color: var(--text);
            font-size: 1.5rem;
        }
        
        .view-all {
            color: var(--accent);
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .view-all:hover {
            text-decoration: underline;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        
        th {
            background: rgba(0, 188, 212, 0.1);
            color: var(--accent);
            font-weight: 600;
        }
        
        tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }
        
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-danger {
            background: var(--error);
            color: white;
        }
        
        .btn-danger:hover {
            background: #dc2626;
        }
        
        .btn-view {
            background: var(--accent);
            color: white;
            margin-right: 5px;
        }
        
        .btn-view:hover {
            background: #0097a7;
        }
        
        /* Alerts */
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid var(--success);
            color: var(--success);
        }
        
        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid var(--error);
            color: var(--error);
        }
        
        /* Status badges */
        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .status-new {
            background: rgba(34, 197, 94, 0.2);
            color: var(--success);
        }
        
        .status-pending {
            background: rgba(245, 158, 11, 0.2);
            color: var(--warning);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                border-right: none;
                border-bottom: 1px solid var(--border);
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            table {
                font-size: 0.9rem;
            }
            
            th, td {
                padding: 8px 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>🚀 Ride Rocket</h2>
                <p style="color: var(--muted); font-size: 0.9rem;">Admin Dashboard</p>
            </div>
            <ul class="nav-links">
                <li><a href="#" class="active"><span class="icon">📊</span> Dashboard</a></li>
                <li><a href="admin_messages.php"><span class="icon">📧</span> Contact Messages</a></li>
                <li><a href="admin_gdpr.php"><span class="icon">🔒</span> GDPR Requests</a></li>
                <li><a href="#"><span class="icon">⚙️</span> Settings</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1>Admin Dashboard</h1>
                <div class="user-menu">
                    <span>Welcome, Admin</span>
                    <a href="?logout=true" class="logout-btn">Logout</a>
                </div>
            </div>

            <!-- Alerts -->
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?= $message_count ?></div>
                    <div class="stat-label">Total Messages</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $gdpr_count ?></div>
                    <div class="stat-label">GDPR Requests</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= count($recent_messages) ?></div>
                    <div class="stat-label">Recent Messages</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= count($recent_requests) ?></div>
                    <div class="stat-label">Recent Requests</div>
                </div>
            </div>

            <!-- Recent Contact Messages -->
            <div class="section">
                <div class="section-header">
                    <h2>Recent Contact Messages</h2>
                    <a href="admin_messages.php" class="view-all">View All →</a>
                </div>
                <?php if (!empty($recent_messages)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Subject</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_messages as $message): ?>
                                <tr>
                                    <td><?= htmlspecialchars($message['name']) ?></td>
                                    <td><?= htmlspecialchars($message['email']) ?></td>
                                    <td><?= htmlspecialchars(substr($message['subject'], 0, 30)) ?>...</td>
                                    <td><?= date('M j, Y', strtotime($message['sent_at'])) ?></td>
                                    <td>
                                        <a href="admin_messages.php?view=<?= $message['id'] ?>" class="btn btn-view">View</a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this message?')">
                                            <input type="hidden" name="message_id" value="<?= $message['id'] ?>">
                                            <button type="submit" name="delete_message" class="btn btn-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color: var(--muted); text-align: center; padding: 20px;">No contact messages found.</p>
                <?php endif; ?>
            </div>

            <!-- Recent GDPR Requests -->
            <div class="section">
                <div class="section-header">
                    <h2>Recent GDPR Requests</h2>
                    <a href="admin_gdpr.php" class="view-all">View All →</a>
                </div>
                <?php if (!empty($recent_requests)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Request Type</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_requests as $request): ?>
                                <tr>
                                    <td><?= htmlspecialchars($request['name']) ?></td>
                                    <td><?= htmlspecialchars($request['email']) ?></td>
                                    <td>
                                        <span class="status-badge status-new">
                                            <?= ucfirst(str_replace('_', ' ', $request['action_type'])) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M j, Y', strtotime($request['submitted_at'])) ?></td>
                                    <td>
                                        <a href="admin_gdpr.php?view=<?= $request['id'] ?>" class="btn btn-view">View</a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this request?')">
                                            <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                            <button type="submit" name="delete_request" class="btn btn-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color: var(--muted); text-align: center; padding: 20px;">No GDPR requests found.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>