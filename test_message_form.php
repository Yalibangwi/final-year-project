<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit();
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$user_role = $_SESSION['user_role'];

// Get all users for the dropdown
$stmt = $pdo->prepare("SELECT id, full_name, role FROM users WHERE id != ? ORDER BY full_name");
$stmt->execute([$user_id]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Message Form</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        h1 {
            color: #2c3e50;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .form-group select,
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .message-input-container {
            position: relative;
            display: flex;
            align-items: flex-end;
            border: 1px solid #ddd;
            border-radius: 4px;
            background: white;
        }
        
        .message-input-container textarea {
            flex: 1;
            border: none;
            border-radius: 4px 0 0 4px;
            padding: 10px;
            resize: none;
            min-height: 60px;
            max-height: 120px;
            font-family: inherit;
        }
        
        .message-input-actions {
            display: flex;
            flex-direction: column;
            gap: 5px;
            padding: 5px;
            background: #f8f9fa;
            border-left: 1px solid #ddd;
        }
        
        .message-emoji-btn,
        .message-send-btn {
            background: none;
            border: none;
            padding: 8px;
            cursor: pointer;
            border-radius: 4px;
            transition: background 0.3s;
            color: #6c757d;
        }
        
        .message-emoji-btn:hover,
        .message-send-btn:hover {
            background: #e9ecef;
            color: #3498db;
        }
        
        .message-send-btn {
            color: #3498db;
        }
        
        .message-send-btn:hover {
            background: #3498db;
            color: white;
        }
        
        .form-actions {
            margin-top: 20px;
            text-align: right;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📧 Test Message Form</h1>
        
        <?php if (isset($_POST['send_message'])): ?>
            <div class="success-message">
                ✅ Message form submitted successfully!<br>
                To: <?= htmlspecialchars($_POST['receiver_id']) ?><br>
                Subject: <?= htmlspecialchars($_POST['subject']) ?><br>
                Message: <?= htmlspecialchars($_POST['message']) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="receiver_id">To:</label>
                <select name="receiver_id" id="receiver_id" required>
                    <option value="">Select recipient...</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= $user['id'] ?>">
                            <?= htmlspecialchars($user['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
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
                            <i class="far fa-smile"></i>
                        </button>
                        <button type="submit" name="send_message" class="message-send-btn">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="clearForm()">Clear Form</button>
            </div>
        </form>
    </div>
    
    <script>
        function toggleEmojiPicker() {
            const emojis = ['😊', '😂', '❤️', '👍', '🎉', '🔥', '💯', '😎', '🤔', '👏'];
            const messageInput = document.getElementById('message');
            const currentValue = messageInput.value;
            const cursorPos = messageInput.selectionStart;
            
            // Insert a random emoji at cursor position
            const randomEmoji = emojis[Math.floor(Math.random() * emojis.length)];
            const newValue = currentValue.slice(0, cursorPos) + randomEmoji + currentValue.slice(cursorPos);
            messageInput.value = newValue;
            
            // Set cursor position after the emoji
            messageInput.setSelectionRange(cursorPos + randomEmoji.length, cursorPos + randomEmoji.length);
            messageInput.focus();
        }
        
        function clearForm() {
            document.getElementById('receiver_id').value = '';
            document.getElementById('subject').value = '';
            document.getElementById('message').value = '';
        }
        
        // Auto-resize textarea
        document.getElementById('message').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });
    </script>
</body>
</html>
