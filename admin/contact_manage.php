<?php
session_start();
include '../backend/db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION["user_id"]) || $_SESSION["user_type"] !== "admin") {
    header("Location: ../loginpage.php");
    exit();
}

// Handle message status updates
if (isset($_POST['update_status'])) {
    $message_id = $_POST['message_id'];
    $new_status = $_POST['status'];
    
    $update_stmt = $conn->prepare("UPDATE contact_messages SET status = :status WHERE id = :id");
    $update_stmt->execute([':status' => $new_status, ':id' => $message_id]);
    
    $success_message = "Message status updated successfully!";
}

// Handle message deletion
if (isset($_POST['delete_message'])) {
    $message_id = $_POST['message_id'];
    
    $delete_stmt = $conn->prepare("DELETE FROM contact_messages WHERE id = :id");
    $delete_stmt->execute([':id' => $message_id]);
    
    $success_message = "Message deleted successfully!";
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';

// Build query with filters
$where_conditions = [];
$params = [];

if ($status_filter) {
    $where_conditions[] = "status = :status";
    $params[':status'] = $status_filter;
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Fetch contact messages
$messages_query = "
    SELECT *
    FROM contact_messages
    $where_clause
    ORDER BY created_at DESC
";

$messages_stmt = $conn->prepare($messages_query);
$messages_stmt->execute($params);
$messages = $messages_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get message statistics
$stats_query = "
    SELECT 
        status,
        COUNT(*) as count
    FROM contact_messages 
    GROUP BY status
";
$stats_stmt = $conn->query($stats_query);
$stats = $stats_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages - VisionPlus Admin</title>
    <link href="../dist/output.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">

    <!-- Admin Navbar -->
<?php include('../include/admin_navbar.php'); ?>

    <div class="container mx-auto mt-8 px-4">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Contact Messages</h2>
        </div>

        <!-- Success Message -->
        <?php if (isset($success_message)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?= htmlspecialchars($success_message) ?>
        </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-2">Total Messages</h3>
                <p class="text-3xl font-bold text-blue-600"><?= array_sum($stats) ?></p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-2">Unread</h3>
                <p class="text-3xl font-bold text-red-600"><?= $stats['unread'] ?? 0 ?></p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-700 mb-2">Replied</h3>
                <p class="text-3xl font-bold text-green-600"><?= $stats['replied'] ?? 0 ?></p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white p-6 rounded-lg shadow mb-6">
            <h3 class="text-lg font-semibold mb-4">Filter Messages</h3>
            <form method="GET" class="flex gap-4">
                <select name="status" class="border rounded-lg px-3 py-2">
                    <option value="">All Statuses</option>
                    <option value="unread" <?= $status_filter === 'unread' ? 'selected' : '' ?>>Unread</option>
                    <option value="read" <?= $status_filter === 'read' ? 'selected' : '' ?>>Read</option>
                    <option value="replied" <?= $status_filter === 'replied' ? 'selected' : '' ?>>Replied</option>
                </select>
                
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </form>
        </div>

        <!-- Messages Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact Info</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Message</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($messages as $message): ?>
                        <tr class="hover:bg-gray-50 <?= $message['status'] === 'unread' ? 'bg-yellow-50' : '' ?>">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($message['first_name'] . ' ' . $message['last_name']) ?></div>
                                <div class="text-sm text-gray-500"><?= htmlspecialchars($message['email']) ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900 max-w-xs truncate">
                                    <?= htmlspecialchars(substr($message['message'], 0, 100)) ?><?= strlen($message['message']) > 100 ? '...' : '' ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?= date('M d, Y g:i A', strtotime($message['created_at'])) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <form method="POST" class="inline">
                                    <input type="hidden" name="message_id" value="<?= $message['id'] ?>">
                                    <select name="status" onchange="this.form.submit()" 
                                            class="text-sm border rounded px-2 py-1 <?= 
                                                $message['status'] === 'unread' ? 'bg-red-100 text-red-800' : 
                                                ($message['status'] === 'read' ? 'bg-yellow-100 text-yellow-800' : 
                                                'bg-green-100 text-green-800') ?>">
                                        <option value="unread" <?= $message['status'] === 'unread' ? 'selected' : '' ?>>Unread</option>
                                        <option value="read" <?= $message['status'] === 'read' ? 'selected' : '' ?>>Read</option>
                                        <option value="replied" <?= $message['status'] === 'replied' ? 'selected' : '' ?>>Replied</option>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button onclick="showMessage(<?= $message['id'] ?>, '<?= htmlspecialchars($message['first_name'] . ' ' . $message['last_name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($message['email'], ENT_QUOTES) ?>', '<?= htmlspecialchars($message['message'], ENT_QUOTES) ?>')" 
                                        class="text-blue-600 hover:text-blue-900 mr-3">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                <a href="mailto:<?= htmlspecialchars($message['email']) ?>" 
                                   class="text-green-600 hover:text-green-900 mr-3">
                                    <i class="fas fa-reply"></i> Reply
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this message?')">
                                    <input type="hidden" name="message_id" value="<?= $message['id'] ?>">
                                    <button type="submit" name="delete_message" class="text-red-600 hover:text-red-900">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($messages)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-4 block"></i>
                                No messages found.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Message Details Modal -->
    <div id="messageModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden">
        <div class="flex items-center justify-center min-h-screen">
            <div class="bg-white p-6 rounded-lg shadow-xl max-w-2xl w-full mx-4">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold">Message Details</h3>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div id="modalContent">
                    <!-- Content will be populated by JavaScript -->
                </div>
                <div class="mt-4 flex justify-end space-x-2">
                    <button onclick="closeModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                        Close
                    </button>
                    <button id="replyButton" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        Reply via Email
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showMessage(messageId, name, email, message) {
            const modal = document.getElementById('messageModal');
            const content = document.getElementById('modalContent');
            const replyButton = document.getElementById('replyButton');
            
            content.innerHTML = `
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">From:</label>
                        <p class="text-sm text-gray-900">${name}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Email:</label>
                        <p class="text-sm text-gray-900">${email}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Message:</label>
                        <div class="mt-1 p-3 border border-gray-300 rounded-md bg-gray-50">
                            <p class="text-sm text-gray-900 whitespace-pre-wrap">${message}</p>
                        </div>
                    </div>
                </div>
            `;
            
            replyButton.onclick = function() {
                window.location.href = `mailto:${email}?subject=Re: Your inquiry to VisionPlus`;
            };
            
            modal.classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('messageModal').classList.add('hidden');
        }
    </script>

</body>
</html>