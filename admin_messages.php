<?php
session_start();

// Authentication check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}

require_once '../web/config.php';

// Initialize variables
$messages = [];
$success = "";
$error = "";
$message_details = null;

// Get all messages
try {
    $result = $conn->query("SELECT * FROM contact_messages ORDER BY sent_at DESC");
    $messages = $result->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
}

// Handle view single message
if (isset($_GET['view'])) {
    $message_id = intval($_GET['view']);
    $stmt = $conn->prepare("SELECT * FROM contact_messages WHERE id = ?");
    $stmt->bind_param("i", $message_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $message_details = $result->fetch_assoc();
    $stmt->close();
}

// Handle message deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_message'])) {
    $message_id = intval($_POST['message_id']);
    $stmt = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
    $stmt->bind_param("i", $message_id);
    if ($stmt->execute()) {
        $success = "Message deleted successfully!";
        // Refresh the page to update the list
        header("Location: admin_messages.php");
        exit();
    } else {
        $error = "Failed to delete message: " . $stmt->error;
    }
    $stmt->close();
}

// Handle bulk delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete'])) {
    $selected_messages = $_POST['selected_messages'] ?? [];
    if (!empty($selected_messages)) {
        $placeholders = implode(',', array_fill(0, count($selected_messages), '?'));
        $stmt = $conn->prepare("DELETE FROM contact_messages WHERE id IN ($placeholders)");
        
        // Bind parameters
        $types = str_repeat('i', count($selected_messages));
        $stmt->bind_param($types, ...$selected_messages);
        
        if ($stmt->execute()) {
            $success = count($selected_messages) . " message(s) deleted successfully!";
            header("Location: admin_messages.php");
            exit();
        } else {
            $error = "Failed to delete messages: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "No messages selected for deletion.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages | Ride Rocket Admin</title>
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
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
        }
        
        .header h1 {
            color: var(--text);
            font-size: 2rem;
        }
        
        .header-actions {
            display: flex;
            gap: 15px;
            align-items: center;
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
        
        /* Table */
        .table-container {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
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
        
        .checkbox-cell {
            width: 40px;
            text-align: center;
        }
        
        /* Buttons */
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            transition: all 0.3s ease;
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
        
        .btn-secondary {
            background: var(--muted);
            color: white;
        }
        
        .btn-secondary:hover {
            background: #6b7280;
        }
        
        /* Bulk Actions */
        .bulk-actions {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        /* Modal */
        .modal {
            display: <?= $message_details ? 'block' : 'none' ?>;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
        }
        
        .modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 30px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
        }
        
        .modal-close {
            background: none;
            border: none;
            color: var(--muted);
            font-size: 1.5rem;
            cursor: pointer;
        }
        
        .modal-close:hover {
            color: var(--error);
        }
        
        .message-detail {
            margin-bottom: 15px;
        }
        
        .message-detail label {
            font-weight: 600;
            color: var(--accent);
            display: block;
            margin-bottom: 5px;
        }
        
        .message-content {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
            white-space: pre-wrap;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--muted);
        }
        
        .empty-state .icon {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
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
            
            .header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .header-actions {
                width: 100%;
                justify-content: space-between;
            }
            
            table {
                font-size: 0.9rem;
            }
            
            th, td {
                padding: 8px 10px;
            }
            
            .modal-content {
                width: 95%;
                padding: 20px;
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
                <li><a href="admindashboard.php"><span class="icon">📊</span> Dashboard</a></li>
                <li><a href="#" class="active"><span class="icon">📧</span> Contact Messages</a></li>
                <li><a href="admin_gdpr.php"><span class="icon">🔒</span> GDPR Requests</a></li>
                <li><a href="#"><span class="icon">⚙️</span> Settings</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1>Contact Messages</h1>
                <div class="header-actions">
                    <div class="user-menu">
                        <span>Welcome, Admin</span>
                        <a href="admindashboard.php?logout=true" class="logout-btn">Logout</a>
                    </div>
                </div>
            </div>

            <!-- Alerts -->
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- Bulk Actions -->
            <?php if (!empty($messages)): ?>
            <form method="POST" class="bulk-actions" onsubmit="return confirm('Delete selected messages?')">
                <input type="checkbox" id="select-all" onchange="toggleSelectAll(this)">
                <label for="select-all" style="color: var(--muted);">Select All</label>
                <button type="submit" name="bulk_delete" class="btn btn-danger">Delete Selected</button>
                <span style="color: var(--muted); font-size: 0.9rem;">
                    <?= count($messages) ?> message(s) total
                </span>
            </form>
            <?php endif; ?>

            <!-- Messages Table -->
            <div class="table-container">
                <?php if (!empty($messages)): ?>
                    <form method="POST" id="messages-form">
                        <table>
                            <thead>
                                <tr>
                                    <th class="checkbox-cell">
                                        <input type="checkbox" id="select-all-header" onchange="toggleSelectAll(this)">
                                    </th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Subject</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($messages as $message): ?>
                                    <tr>
                                        <td class="checkbox-cell">
                                            <input type="checkbox" name="selected_messages[]" value="<?= $message['id'] ?>" class="message-checkbox">
                                        </td>
                                        <td><?= htmlspecialchars($message['name']) ?></td>
                                        <td><?= htmlspecialchars($message['email']) ?></td>
                                        <td><?= htmlspecialchars(substr($message['subject'], 0, 50)) ?><?= strlen($message['subject']) > 50 ? '...' : '' ?></td>
                                        <td><?= date('M j, Y g:i A', strtotime($message['sent_at'])) ?></td>
                                        <td>
                                            <a href="?view=<?= $message['id'] ?>" class="btn btn-view">View</a>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this message?')">
                                                <input type="hidden" name="message_id" value="<?= $message['id'] ?>">
                                                <button type="submit" name="delete_message" class="btn btn-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </form>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="icon">📭</div>
                        <h3>No Messages Yet</h3>
                        <p>Contact messages will appear here when users submit the contact form.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Message Detail Modal -->
    <?php if ($message_details): ?>
    <div class="modal" id="messageModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Message Details</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            
            <div class="message-detail">
                <label>Name:</label>
                <div><?= htmlspecialchars($message_details['name']) ?></div>
            </div>
            
            <div class="message-detail">
                <label>Email:</label>
                <div>
                    <a href="mailto:<?= htmlspecialchars($message_details['email']) ?>">
                        <?= htmlspecialchars($message_details['email']) ?>
                    </a>
                </div>
            </div>
            
            <div class="message-detail">
                <label>Subject:</label>
                <div><?= htmlspecialchars($message_details['subject']) ?></div>
            </div>
            
            <div class="message-detail">
                <label>Date Sent:</label>
                <div><?= date('F j, Y \a\t g:i A', strtotime($message_details['sent_at'])) ?></div>
            </div>
            
            <div class="message-detail">
                <label>Message:</label>
                <div class="message-content"><?= htmlspecialchars($message_details['message']) ?></div>
            </div>
            
            <div style="margin-top: 25px; display: flex; gap: 10px;">
                <a href="mailto:<?= htmlspecialchars($message_details['email']) ?>" class="btn btn-view">Reply via Email</a>
                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this message?')">
                    <input type="hidden" name="message_id" value="<?= $message_details['id'] ?>">
                    <button type="submit" name="delete_message" class="btn btn-danger">Delete Message</button>
                </form>
                <button class="btn btn-secondary" onclick="closeModal()">Close</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
        // Select all functionality
        function toggleSelectAll(source) {
            const checkboxes = document.querySelectorAll('.message-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = source.checked;
            });
        }

        // Modal functionality
        function closeModal() {
            window.location.href = 'admin_messages.php';
        }

        // Close modal on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });

        // Close modal when clicking outside
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                closeModal();
            }
        });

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