<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: signin.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'] ?? 'User';

// Handle message sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $receiver_name = trim($_POST['receiver_name'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if ($receiver_name && $subject && $message) {
        try {
            // Find the user by full name
            $stmt = $pdo->prepare("SELECT id FROM users WHERE full_name = ? AND id != ?");
            $stmt->execute([$receiver_name, $user_id]);
            $receiver = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($receiver) {
                $receiver_id = $receiver['id'];
                $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user_id, $receiver_id, $subject, $message]);
                $success_message = "Message sent successfully!";
            } else {
                $error_message = "User not found. Please check the recipient's full name.";
            }
        } catch (PDOException $e) {
            $error_message = "Error sending message: " . $e->getMessage();
        }
    } else {
        $error_message = "Please fill in all fields.";
    }
}

// Get user's messages
try {
    $stmt = $pdo->prepare("
        SELECT 
            m.*,
            s.full_name as sender_name,
            s.profile_image as sender_image,
            r.full_name as receiver_name,
            r.profile_image as receiver_image
        FROM messages m
        JOIN users s ON m.sender_id = s.id
        JOIN users r ON m.receiver_id = r.id
        WHERE m.sender_id = ? OR m.receiver_id = ?
        ORDER BY m.created_at DESC
    ");
    $stmt->execute([$user_id, $user_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $messages = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - DWU e-Learning</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        .messages-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .messages-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #3498db;
        }
        
        .messages-header h1 {
            color: #2c3e50;
            margin: 0;
        }
        
        .send-message-btn {
            background: #3498db;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .send-message-btn:hover {
            background: #2980b9;
        }
        
        .message-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            display: none;
        }
        
        .message-form.active {
            display: block;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .form-group select,
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .form-group textarea {
            height: 100px;
            resize: vertical;
        }
        
        .message-input-container {
            position: relative;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background: white;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .message-input-container textarea {
            width: 100%;
            border: none;
            border-radius: 8px;
            padding: 12px 60px 12px 16px;
            resize: none;
            min-height: 60px;
            max-height: 120px;
            font-size: 14px;
            line-height: 1.5;
            outline: none;
            box-sizing: border-box;
        }
        
        .message-input-container textarea::placeholder {
            color: #999;
        }
        
        .message-input-actions {
            position: absolute;
            top: 8px;
            right: 8px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .message-emoji-btn,
        .message-send-btn {
            background: none;
            border: none;
            padding: 8px;
            cursor: pointer;
            border-radius: 4px;
            transition: all 0.2s ease;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        
        .message-emoji-btn {
            color: #333;
            opacity: 1;
        }
        
        .message-emoji-btn:hover {
            background: #e9ecef;
            color: #000;
        }
        
        .message-send-btn {
            color: #0056b3;
            opacity: 1;
        }
        
        .message-send-btn:hover {
            background: #0056b3;
            color: white;
            transform: scale(1.05);
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2980b9;
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .messages-list {
            display: grid;
            gap: 15px;
        }
        
        .message-item {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            transition: box-shadow 0.3s;
        }
        
        .message-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .message-item.unread {
            border-left: 4px solid #3498db;
            background: #e3f2fd;
        }
        
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .message-sender {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .message-time {
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .message-subject {
            font-weight: 600;
            color: #34495e;
            margin-bottom: 8px;
        }
        
        .message-content {
            color: #555;
            line-height: 1.5;
        }
        
        .message-direction {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 8px;
        }
        
        .alert {
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #7f8c8d;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <?php include 'header_staff_dashboard.php'; ?>
    
    <div class="messages-container">
        <div class="messages-header">
            <h1><i class="fas fa-comments"></i> Messages</h1>
            <button class="send-message-btn" onclick="toggleMessageForm()">
                <i class="fas fa-plus"></i> Send New Message
            </button>
        </div>
        
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>
        
        <!-- Message Form -->
        <div class="message-form" id="messageForm">
            <form method="POST">
                <div class="form-group">
                    <label for="receiver_name">To:</label>
                    <input type="text" name="receiver_name" id="receiver_name" placeholder="Enter recipient's full name..." required>
                </div>
                
                <div class="form-group">
                    <label for="subject">Subject:</label>
                    <input type="text" name="subject" id="subject" required>
                </div>
                
                <div class="form-group">
                    <label for="message">Message:</label>
                    <div class="message-input-container">
                        <textarea name="message" id="message" placeholder="Write a message..." required></textarea>
                                                 <div class="message-input-actions">
                             <button type="button" class="message-emoji-btn" onclick="toggleEmojiPicker()">
                                 😊
                             </button>
                             <button type="submit" name="send_message" class="message-send-btn">
                                 <i class="fas fa-paper-plane"></i>
                             </button>
                         </div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="toggleMessageForm()">Cancel</button>
                </div>
            </form>
        </div>
        
        <!-- Messages List -->
        <div class="messages-list">
            <?php if (empty($messages)): ?>
                <div class="empty-state">
                    <i class="fas fa-comments"></i>
                    <p>No messages yet. Start a conversation!</p>
                </div>
            <?php else: ?>
                <?php foreach ($messages as $message): ?>
                    <div class="message-item <?= ($message['receiver_id'] == $user_id && !$message['is_read']) ? 'unread' : '' ?>">
                        <div class="message-header">
                            <div class="message-sender">
                                <?php if ($message['sender_id'] == $user_id): ?>
                                    To: <?= htmlspecialchars($message['receiver_name']) ?>
                                <?php else: ?>
                                    From: <?= htmlspecialchars($message['sender_name']) ?>
                                <?php endif; ?>
                            </div>
                            <div class="message-time">
                                <?= date('M j, Y g:i A', strtotime($message['created_at'])) ?>
                            </div>
                        </div>
                        
                        <div class="message-subject"><?= htmlspecialchars($message['subject']) ?></div>
                        <div class="message-content"><?= nl2br(htmlspecialchars($message['message'])) ?></div>
                        
                        <div class="message-direction">
                            <?php if ($message['sender_id'] == $user_id): ?>
                                <i class="fas fa-arrow-right"></i> Sent
                            <?php else: ?>
                                <i class="fas fa-arrow-left"></i> Received
                                <?php if (!$message['is_read']): ?>
                                    <span style="color: #3498db;">(Unread)</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function toggleMessageForm() {
            const form = document.getElementById('messageForm');
            form.classList.toggle('active');
        }
        
        function toggleEmojiPicker() {
            // Simple emoji picker - you can enhance this with a proper emoji library
            const emojis = ['😊', '😂', '❤️', '👍', '🎉', '🔥', '💯', '😎', '🤔', '👏'];
            const messageInput = document.getElementById('message');
            const currentValue = messageInput.value;
            const cursorPos = messageInput.selectionStart;
            
            // For now, just insert a random emoji at cursor position
            const randomEmoji = emojis[Math.floor(Math.random() * emojis.length)];
            const newValue = currentValue.slice(0, cursorPos) + randomEmoji + currentValue.slice(cursorPos);
            messageInput.value = newValue;
            
            // Set cursor position after the emoji
            messageInput.setSelectionRange(cursorPos + randomEmoji.length, cursorPos + randomEmoji.length);
            messageInput.focus();
        }
        
        // Mark messages as read when clicked
        document.querySelectorAll('.message-item.unread').forEach(item => {
            item.addEventListener('click', function() {
                if (this.classList.contains('unread')) {
                    this.classList.remove('unread');
                }
            });
        });
    </script>
</body>
</html>
