<?php
session_start();

// Authentication check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}

require_once '../web/config.php';

// Initialize variables
$requests = [];
$success = "";
$error = "";
$request_details = null;

// Get all GDPR requests
try {
    $result = $conn->query("SELECT * FROM privacy_requests ORDER BY submitted_at DESC");
    $requests = $result->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
}

// Handle view single request
if (isset($_GET['view'])) {
    $request_id = intval($_GET['view']);
    $stmt = $conn->prepare("SELECT * FROM privacy_requests WHERE id = ?");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $request_details = $result->fetch_assoc();
    $stmt->close();
}

// Handle request deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_request'])) {
    $request_id = intval($_POST['request_id']);
    $stmt = $conn->prepare("DELETE FROM privacy_requests WHERE id = ?");
    $stmt->bind_param("i", $request_id);
    if ($stmt->execute()) {
        $success = "GDPR request deleted successfully!";
        // Refresh the page to update the list
        header("Location: admin_gdpr.php");
        exit();
    } else {
        $error = "Failed to delete request: " . $stmt->error;
    }
    $stmt->close();
}

// Handle bulk delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete'])) {
    $selected_requests = $_POST['selected_requests'] ?? [];
    if (!empty($selected_requests)) {
        $placeholders = implode(',', array_fill(0, count($selected_requests), '?'));
        $stmt = $conn->prepare("DELETE FROM privacy_requests WHERE id IN ($placeholders)");
        
        // Bind parameters
        $types = str_repeat('i', count($selected_requests));
        $stmt->bind_param($types, ...$selected_requests);
        
        if ($stmt->execute()) {
            $success = count($selected_requests) . " request(s) deleted successfully!";
            header("Location: admin_gdpr.php");
            exit();
        } else {
            $error = "Failed to delete requests: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "No requests selected for deletion.";
    }
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $request_id = intval($_POST['request_id']);
    $status = $_POST['status'];
    $admin_notes = $_POST['admin_notes'] ?? '';
    
    $stmt = $conn->prepare("UPDATE privacy_requests SET status = ?, admin_notes = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("ssi", $status, $admin_notes, $request_id);
    if ($stmt->execute()) {
        $success = "Request status updated successfully!";
        header("Location: admin_gdpr.php");
        exit();
    } else {
        $error = "Failed to update status: " . $stmt->error;
    }
    $stmt->close();
}

// Get request type counts for stats
$type_counts = [];
if (!empty($requests)) {
    foreach ($requests as $request) {
        $type = $request['action_type'];
        if (!isset($type_counts[$type])) {
            $type_counts[$type] = 0;
        }
        $type_counts[$type]++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GDPR Requests | Ride Rocket Admin</title>
    <style>
        :root {
            --bg: #0f172a;
            --panel: #1e293b;
            --border: #334155;
            --text: #f1f5f9;
            --accent: #3b82f6;
            --accent-light: #60a5fa;
            --success: #10b981;
            --warning: #f59e0b;
            --error: #ef4444;
            --muted: #94a3b8;
            --purple: #8b5cf6;
            --pink: #ec4899;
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
            background: linear-gradient(180deg, var(--panel), #1a2438);
            border-right: 1px solid var(--border);
            padding: 20px 0;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 20px;
        }
        
        .sidebar-header h2 {
            background: linear(135deg, var(--accent), var(--purple));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 1.5rem;
        }
        
        .nav-links {
            list-style: none;
            padding: 0 20px;
        }
        
        .nav-links li {
            margin-bottom: 8px;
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
            background: linear-gradient(135deg, var(--accent), var(--purple));
            color: white;
            transform: translateX(5px);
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
            background: var(--bg);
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
            background: linear-gradient(135deg, var(--accent), var(--purple));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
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
            background: linear-gradient(135deg, var(--error), #dc2626);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, var(--panel), #1a2438);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: var(--accent);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.15);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            background: linear-gradient(135deg, var(--accent), var(--purple));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--muted);
            font-size: 0.8rem;
        }
        
        /* Alerts */
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid;
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border-left-color: var(--success);
            color: var(--success);
        }
        
        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border-left-color: var(--error);
            color: var(--error);
        }
        
        /* Table */
        .table-container {
            background: linear-gradient(135deg, var(--panel), #1a2438);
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
            background: rgba(59, 130, 246, 0.1);
            color: var(--accent);
            font-weight: 600;
        }
        
        tr:hover {
            background: rgba(59, 130, 246, 0.05);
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
            font-weight: 500;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--error), #dc2626);
            color: white;
        }
        
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        
        .btn-view {
            background: linear-gradient(135deg, var(--accent), var(--accent-light));
            color: white;
            margin-right: 5px;
        }
        
        .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        
        .btn-secondary {
            background: var(--muted);
            color: white;
        }
        
        .btn-secondary:hover {
            background: #6b7280;
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success), #34d399);
            color: white;
        }
        
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }
        
        .btn-warning {
            background: linear-gradient(135deg, var(--warning), #fbbf24);
            color: white;
        }
        
        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
        }
        
        /* Status badges */
        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-new {
            background: rgba(16, 185, 129, 0.2);
            color: var(--success);
            border: 1px solid var(--success);
        }
        
        .status-in-progress {
            background: rgba(245, 158, 11, 0.2);
            color: var(--warning);
            border: 1px solid var(--warning);
        }
        
        .status-completed {
            background: rgba(59, 130, 246, 0.2);
            color: var(--accent);
            border: 1px solid var(--accent);
        }
        
        .status-cancelled {
            background: rgba(239, 68, 68, 0.2);
            color: var(--error);
            border: 1px solid var(--error);
        }
        
        /* Request type badges */
        .type-badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.7rem;
            background: rgba(139, 92, 246, 0.2);
            color: var(--purple);
            border: 1px solid var(--purple);
            display: inline-block;
        }
        
        /* Bulk Actions */
        .bulk-actions {
            background: linear-gradient(135deg, var(--panel), #1a2438);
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
            display: <?= $request_details ? 'block' : 'none' ?>;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.9);
            z-index: 1000;
        }
        
        .modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: linear-gradient(135deg, var(--panel), #1a2438);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 30px;
            width: 90%;
            max-width: 700px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
        }
        
        .modal-header h2 {
            background: linear-gradient(135deg, var(--accent), var(--purple));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .modal-close {
            background: none;
            border: none;
            color: var(--muted);
            font-size: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .modal-close:hover {
            color: var(--error);
            transform: scale(1.1);
        }
        
        .request-detail {
            margin-bottom: 15px;
        }
        
        .request-detail label {
            font-weight: 600;
            color: var(--accent);
            display: block;
            margin-bottom: 5px;
        }
        
        .request-detail div {
            color: var(--text);
        }
        
        /* Mail link - WHITE color */
        .mail-link {
            color: #ffffff !important;
            text-decoration: none;
            font-weight: 500;
        }
        
        .mail-link:hover {
            color: var(--accent-light) !important;
            text-decoration: underline;
        }
        
        .message-content {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
            white-space: pre-wrap;
            color: var(--text);
        }
        
        /* Status Form */
        .status-form {
            background: rgba(0, 0, 0, 0.2);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: var(--text);
        }
        
        select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: rgba(15, 23, 42, 0.5);
            color: var(--text);
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        select:focus, textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        textarea {
            min-height: 80px;
            resize: vertical;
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
            
            .stats-grid {
                grid-template-columns: 1fr 1fr;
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
                <li><a href="admin_messages.php"><span class="icon">📧</span> Contact Messages</a></li>
                <li><a href="#" class="active"><span class="icon">🔒</span> GDPR Requests</a></li>
                <li><a href="#"><span class="icon">⚙️</span> Settings</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <h1>GDPR Requests</h1>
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

            <!-- Request Type Stats -->
            <?php if (!empty($type_counts)): ?>
            <div class="stats-grid">
                <?php foreach ($type_counts as $type => $count): ?>
                    <div class="stat-card">
                        <div class="stat-number"><?= $count ?></div>
                        <div class="stat-label"><?= ucfirst(str_replace('_', ' ', $type)) ?></div>
                    </div>
                <?php endforeach; ?>
                <div class="stat-card">
                    <div class="stat-number"><?= count($requests) ?></div>
                    <div class="stat-label">Total Requests</div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Bulk Actions -->
            <?php if (!empty($requests)): ?>
            <form method="POST" class="bulk-actions" onsubmit="return confirm('Delete selected requests?')">
                <input type="checkbox" id="select-all" onchange="toggleSelectAll(this)">
                <label for="select-all" style="color: var(--muted);">Select All</label>
                <button type="submit" name="bulk_delete" class="btn btn-danger">Delete Selected</button>
                <span style="color: var(--muted); font-size: 0.9rem;">
                    <?= count($requests) ?> request(s) total
                </span>
            </form>
            <?php endif; ?>

            <!-- Requests Table -->
            <div class="table-container">
                <?php if (!empty($requests)): ?>
                    <form method="POST" id="requests-form">
                        <table>
                            <thead>
                                <tr>
                                    <th class="checkbox-cell">
                                        <input type="checkbox" id="select-all-header" onchange="toggleSelectAll(this)">
                                    </th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Request Type</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($requests as $request): ?>
                                    <tr>
                                        <td class="checkbox-cell">
                                            <input type="checkbox" name="selected_requests[]" value="<?= $request['id'] ?>" class="request-checkbox">
                                        </td>
                                        <td><?= htmlspecialchars($request['name']) ?></td>
                                        <td>
                                            <a href="mailto:<?= htmlspecialchars($request['email']) ?>" class="mail-link">
                                                <?= htmlspecialchars($request['email']) ?>
                                            </a>
                                        </td>
                                        <td>
                                            <span class="type-badge">
                                                <?= ucfirst(str_replace('_', ' ', $request['action_type'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                            $status = $request['status'] ?? 'new';
                                            $status_class = 'status-' . str_replace(' ', '-', $status);
                                            ?>
                                            <span class="status-badge <?= $status_class ?>">
                                                <?= ucfirst($status) ?>
                                            </span>
                                        </td>
                                        <td><?= date('M j, Y', strtotime($request['submitted_at'])) ?></td>
                                        <td>
                                            <a href="?view=<?= $request['id'] ?>" class="btn btn-view">View</a>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this request?')">
                                                <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                                <button type="submit" name="delete_request" class="btn btn-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </form>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="icon">🔒</div>
                        <h3>No GDPR Requests Yet</h3>
                        <p>GDPR requests will appear here when users submit privacy requests.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Request Detail Modal -->
    <?php if ($request_details): ?>
    <div class="modal" id="requestModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>GDPR Request Details</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            
            <div class="request-detail">
                <label>Name:</label>
                <div><?= htmlspecialchars($request_details['name']) ?></div>
            </div>
            
            <div class="request-detail">
                <label>Email:</label>
                <div>
                    <a href="mailto:<?= htmlspecialchars($request_details['email']) ?>" class="mail-link">
                        <?= htmlspecialchars($request_details['email']) ?>
                    </a>
                </div>
            </div>
            
            <div class="request-detail">
                <label>Request Type:</label>
                <div>
                    <span class="type-badge">
                        <?= ucfirst(str_replace('_', ' ', $request_details['action_type'])) ?>
                    </span>
                </div>
            </div>
            
            <div class="request-detail">
                <label>Date Submitted:</label>
                <div><?= date('F j, Y \a\t g:i A', strtotime($request_details['submitted_at'])) ?></div>
            </div>
            
            <?php if (!empty($request_details['message'])): ?>
            <div class="request-detail">
                <label>User Message:</label>
                <div class="message-content"><?= htmlspecialchars($request_details['message']) ?></div>
            </div>
            <?php endif; ?>
            
            <!-- Status Update Form -->
            <form method="POST" class="status-form">
                <input type="hidden" name="request_id" value="<?= $request_details['id'] ?>">
                
                <div class="form-group">
                    <label for="status">Update Status:</label>
                    <select id="status" name="status" required>
                        <option value="new" <?= ($request_details['status'] ?? 'new') === 'new' ? 'selected' : '' ?>>New</option>
                        <option value="in-progress" <?= ($request_details['status'] ?? '') === 'in-progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="completed" <?= ($request_details['status'] ?? '') === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="cancelled" <?= ($request_details['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="admin_notes">Admin Notes:</label>
                    <textarea id="admin_notes" name="admin_notes" placeholder="Add any notes about this request..."><?= htmlspecialchars($request_details['admin_notes'] ?? '') ?></textarea>
                </div>
                
                <div style="display: flex; gap: 10px;">
                    <button type="submit" name="update_status" class="btn btn-success">Update Status</button>
                    <a href="mailto:<?= htmlspecialchars($request_details['email']) ?>" class="btn btn-view">Contact User</a>
                    <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this request?')">
                        <input type="hidden" name="request_id" value="<?= $request_details['id'] ?>">
                        <button type="submit" name="delete_request" class="btn btn-danger">Delete</button>
                    </form>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Close</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        // Select all functionality
        function toggleSelectAll(source) {
            const checkboxes = document.querySelectorAll('.request-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = source.checked;
            });
        }

        // Modal functionality
        function closeModal() {
            window.location.href = 'admin_gdpr.php';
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