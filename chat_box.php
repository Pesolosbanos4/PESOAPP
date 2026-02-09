<?php
session_start();
include('db.php');

// Identify sender and receiver
if (isset($_SESSION['client_username'])) { 
    $sender = $_SESSION['client_username']; 
    $receiver_table = "workers"; 
    $sender_table = "clients"; 
    $sender_type = "client"; 
    $receiver_type = "worker"; 
    $account_type = "worker"; 
} elseif (isset($_SESSION['worker_username'])) { 
    $sender = $_SESSION['worker_username']; 
    $receiver_table = "clients"; 
    $sender_table = "workers"; 
    $sender_type = "worker"; 
    $receiver_type = "client"; 
    $account_type = "client"; 
} else { 
    echo "<script>alert('Unauthorized access. Please log in.'); window.location='login.php';</script>"; 
    exit(); 
}

// Get receiver ID from query - NOW USING ID INSTEAD OF USERNAME
$receiver_id = isset($_GET['receiver']) ? intval($_GET['receiver']) : 0;

if ($receiver_id <= 0) {
    $redirect = ($sender_type == 'worker') ? 'chat_client.php' : 'chat_worker.php';
    echo "<script>alert('Invalid receiver.'); window.location='$redirect';</script>";
    exit();
}

// Fetch receiver info by ID - THIS ENSURES EXACT MATCH
if ($receiver_table === "workers") {
    $receiver_query = "SELECT id, username as name FROM $receiver_table WHERE id = ?";
} else {
    $receiver_query = "SELECT id, full_name as name FROM $receiver_table WHERE id = ?";
}

$stmt = $conn->prepare($receiver_query);
$stmt->bind_param("i", $receiver_id);  // "i" for integer ID
$stmt->execute();
$receiver_result = $stmt->get_result();

if ($receiver_result->num_rows === 0) {
    $redirect = ($sender_type == 'worker') ? 'chat_client.php' : 'chat_worker.php';
    echo "<script>alert('Receiver not found.'); window.location='$redirect';</script>";
    exit();
} else {
    $receiver_data = $receiver_result->fetch_assoc();
    $receiver_name = htmlspecialchars($receiver_data['name']);
}

// Get sender ID from sender table
$sender_query = "SELECT id FROM $sender_table WHERE username = ?";
$stmt = $conn->prepare($sender_query);
$stmt->bind_param("s", $sender);
$stmt->execute();
$sender_result = $stmt->get_result();

if ($sender_result->num_rows === 0) {
    echo "<script>alert('Sender not found. Please log in again.'); window.location='login.php';</script>";
    exit();
}

$sender_data = $sender_result->fetch_assoc();
$sender_id = $sender_data['id'];

// Handle message submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($_POST['message'])) { 
    $message = mysqli_real_escape_string($conn, $_POST['message']); 

    $sql = "INSERT INTO chat_messages 
            (sender_id, receiver_id, message, account_type, sender_type, receiver_type, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())"; 

    $stmt = $conn->prepare($sql); 
    $stmt->bind_param("iissss", $sender_id, $receiver_id, $message, $account_type, $sender_type, $receiver_type); 
    $stmt->execute(); 
}

// Fetch chat messages - USING EXACT IDs
$chat_sql = "SELECT * FROM chat_messages 
             WHERE (sender_id = ? AND receiver_id = ? AND sender_type = ? AND receiver_type = ?)
                OR (sender_id = ? AND receiver_id = ? AND sender_type = ? AND receiver_type = ?)
             ORDER BY created_at ASC"; 

$stmt = $conn->prepare($chat_sql);
$stmt->bind_param("iissiiss", 
    $sender_id, $receiver_id, $sender_type, $receiver_type, 
    $receiver_id, $sender_id, $receiver_type, $sender_type
);
$stmt->execute();
$chat_result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with <?php echo $receiver_name; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f0f4f8;
            height: 100vh;
            overflow: hidden;
        }

        .chat-container {
            max-width: 800px;
            margin: 0 auto;
            height: 100vh;
            background-color: white;
            display: flex;
            flex-direction: column;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }

        .chat-header {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            padding: 1rem 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .back-btn {
            background: none;
            border: none;
            color: white;
            font-size: 1.25rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 50%;
            transition: background-color 0.3s;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .back-btn:hover {
            background-color: rgba(255, 255, 255, 0.2);
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #60a5fa, #3b82f6);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.25rem;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .user-info {
            flex: 1;
        }

        .user-info h3 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .user-status {
            font-size: 0.875rem;
            opacity: 0.9;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .user-status::before {
            content: '';
            width: 8px;
            height: 8px;
            background-color: #22c55e;
            border-radius: 50%;
            display: inline-block;
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1.5rem;
            background: linear-gradient(to bottom, #f8fafc 0%, #ffffff 100%);
            scroll-behavior: smooth;
        }

        .chat-messages::-webkit-scrollbar {
            width: 8px;
        }

        .chat-messages::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        .chat-messages::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        .message-group {
            margin-bottom: 1rem;
            display: flex;
        }

        .message-group.sent {
            justify-content: flex-end;
        }

        .message-group.received {
            justify-content: flex-start;
        }

        .message {
            max-width: 70%;
            padding: 0.875rem 1.125rem;
            border-radius: 1rem;
            line-height: 1.5;
            word-wrap: break-word;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
            animation: messageSlideIn 0.3s ease;
        }

        @keyframes messageSlideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message.sent {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            border-bottom-right-radius: 0.25rem;
        }

        .message.received {
            background-color: #e2e8f0;
            color: #1e293b;
            border-bottom-left-radius: 0.25rem;
        }

        .input-container {
            padding: 1rem 1.25rem;
            background-color: white;
            border-top: 1px solid #e2e8f0;
        }

        .input-container form {
            display: flex;
            width: 100%;
            align-items: flex-end;
            gap: 0.75rem;
        }

        .message-input {
            flex: 1;
            padding: 0.875rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 1.5rem;
            font-size: 0.95rem;
            font-family: inherit;
            resize: none;
            min-height: 45px;
            max-height: 100px;
            transition: border-color 0.3s;
            line-height: 1.5;
        }

        .message-input:focus {
            outline: none;
            border-color: #2563eb;
        }

        .send-btn {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            transition: all 0.3s;
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.3);
            flex-shrink: 0;
        }

        .send-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.4);
        }

        .send-btn:active {
            transform: scale(0.95);
        }

        .send-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        /* Mobile responsive */
        @media (max-width: 768px) {
            .chat-container {
                max-width: 100%;
                border-radius: 0;
            }

            .chat-header {
                padding: 1rem;
            }

            .chat-messages {
                padding: 1rem;
            }

            .message {
                max-width: 85%;
            }

            .input-container {
                padding: 0.75rem;
            }
        }

        @media (max-width: 480px) {
            .user-info h3 {
                font-size: 1rem;
            }

            .user-status {
                font-size: 0.8rem;
            }

            .message {
                font-size: 0.95rem;
                padding: 0.75rem 1rem;
            }

            .message-input {
                font-size: 0.9rem;
                padding: 0.75rem 0.875rem;
            }
        }

        /* Empty state */
        .empty-chat {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #64748b;
            text-align: center;
            padding: 2rem;
        }

        .empty-chat i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .empty-chat p {
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }

        .empty-chat small {
            font-size: 0.9rem;
            opacity: 0.7;
        }
    </style>
</head>
<body>
    <div class="chat-container">
        <!-- Header -->
        <div class="chat-header">
            <button class="back-btn" onclick="window.location='<?php echo ($sender_type == 'worker') ? 'chat_client.php' : 'chat_worker.php'; ?>'">
                <i class="fas fa-arrow-left"></i>
            </button>
            <div class="user-avatar">
                <?php echo strtoupper(substr($receiver_name, 0, 1)); ?>
            </div>
            <div class="user-info">
                <h3><?php echo $receiver_name; ?></h3>
                <div class="user-status">Active now</div>
            </div>
        </div>

        <!-- Messages -->
        <div class="chat-messages" id="chatMessages">
            <?php if ($chat_result->num_rows > 0): ?>
                <?php while ($chat = $chat_result->fetch_assoc()): ?>
                    <div class="message-group <?php echo ($chat['sender_id'] == $sender_id && $chat['sender_type'] == $sender_type) ? 'sent' : 'received'; ?>">
                        <div class="message <?php echo ($chat['sender_id'] == $sender_id && $chat['sender_type'] == $sender_type) ? 'sent' : 'received'; ?>">
                            <?php echo nl2br(htmlspecialchars($chat['message'])); ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-chat">
                    <i class="fas fa-comments"></i>
                    <p>No messages yet</p>
                    <small>Start the conversation by sending a message</small>
                </div>
            <?php endif; ?>
        </div>

        <!-- Input -->
        <div class="input-container">
            <form method="POST" id="messageForm">
                <textarea 
                    name="message" 
                    class="message-input" 
                    placeholder="Type a message..." 
                    required
                    rows="1"
                    id="messageInput"
                ></textarea>
                <button type="submit" class="send-btn" id="sendBtn">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </div>

    <script>
        // Auto-resize textarea
        const messageInput = document.getElementById('messageInput');
        const chatMessages = document.getElementById('chatMessages');
        const messageForm = document.getElementById('messageForm');
        const sendBtn = document.getElementById('sendBtn');

        // Auto-resize textarea based on content
        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 100) + 'px';
        });

        // Submit form on Enter (but allow Shift+Enter for new lines)
        messageInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                if (this.value.trim()) {
                    messageForm.submit();
                }
            }
        });

        // Auto-scroll to bottom
        function scrollToBottom() {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Scroll to bottom on page load
        window.addEventListener('load', scrollToBottom);

        // Handle form submission with loading state
        messageForm.addEventListener('submit', function() {
            sendBtn.disabled = true;
            sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        });

        // Handle visibility change to scroll to bottom when tab becomes active
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                setTimeout(scrollToBottom, 100);
            }
        });

        // Touch-friendly improvements for mobile
        if ('ontouchstart' in window) {
            // Add touch feedback
            document.querySelectorAll('.send-btn, .back-btn').forEach(btn => {
                btn.addEventListener('touchstart', function() {
                    this.style.opacity = '0.7';
                });
                
                btn.addEventListener('touchend', function() {
                    this.style.opacity = '1';
                });
            });
        }
    </script>
</body>
</html>

<?php $conn->close(); ?>