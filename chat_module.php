<?php
require_once 'includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$current_user_id = $_SESSION["user"] ?? 0;

// Fetch Krishi Kendra list with unread message count
$kendra_list = [];
$sql = "SELECT k.id, k.name, 
        (SELECT COUNT(*) FROM messages WHERE sender_id = k.id AND receiver_id = ? AND is_read = 0) AS unread_count
        FROM krishikendra k
        WHERE k.id != ?
        ORDER BY unread_count DESC, name ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $current_user_id, $current_user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $kendra_list[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Chat</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin-bottom: 100px;
        }
        button.chat-toggle {
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 10px 20px;
            background-color: #40916c;
            color: white;
            font-size: 16px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            z-index: 9999;
        }
        .chat-footer {
            background: #e1f5e1;
            padding: 10px 20px;
            border-top: 2px solid #ccc;
        }
        .kendra-list {
            display: flex;
            overflow-x: auto;
            gap: 10px;
            padding-top: 10px;
        }
        .kendra-item {
            background: #2d6a4f;
            color: white;
            padding: 10px 15px;
            border-radius: 6px;
            white-space: nowrap;
            cursor: pointer;
            position: relative;
            flex-shrink: 0;
        }
        .kendra-item:hover {
            background: #1b4332;
        }
        .unread-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: red;
            color: white;
            font-size: 12px;
            padding: 2px 6px;
            border-radius: 50%;
        }
        .chat-box {
            position: fixed;
            bottom: 70px;
            right: 20px;
            width: 300px;
            height: 400px;
            background: white;
            border: 1px solid #ccc;
            border-radius: 10px;
            display: none;
            flex-direction: column;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            z-index: 1000;
        }
        .chat-header {
            background: #2d6a4f;
            color: white;
            padding: 10px;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .chat-header button {
            background: none;
            border: none;
            font-size: 20px;
            color: white;
            cursor: pointer;
        }
        .chat-messages {
            flex: 1;
            padding: 10px;
            overflow-y: auto;
            font-size: 14px;
        }
        .chat-input {
            display: flex;
            border-top: 1px solid #ccc;
        }
        .chat-input input {
            flex: 1;
            padding: 10px;
            border: none;
        }
        .chat-input button {
            background: #2d6a4f;
            color: white;
            border: none;
            padding: 10px 15px;
        }

        @media (max-width: 480px) {
            .chat-box {
                width: 95%;
                right: 2.5%;
            }
            .kendra-list {
                flex-wrap: wrap;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>

<!-- Open Chat Button -->
<button class="chat-toggle" onclick="toggleKendraChat()">💬 Chat</button>

<!-- Chat Module: Hidden by default -->
<div id="kendraChatModule" style="display: none;">
    <div class="chat-footer">
        <div class="kendra-list">
            <?php foreach ($kendra_list as $k): ?>
                <div class="kendra-item" data-id="<?= $k['id'] ?>" data-name="<?= htmlspecialchars($k['name']) ?>">
                    <?= htmlspecialchars($k['name']) ?>
                    <?php if ($k['unread_count'] > 0): ?>
                        <span class="unread-badge"><?= $k['unread_count'] ?></span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Chat Box -->
    <div class="chat-box" id="chatBox">
        <div class="chat-header">
            <span id="chatTitle">Chat</span>
            <button onclick="closeChat()">✖</button>
        </div>
        <div class="chat-messages" id="chatMessages"></div>
        <div class="chat-input">
            <input type="text" id="chatInput" placeholder="Type your message..." />
            <button onclick="sendMessage()">Send</button>
        </div>
    </div>
</div>

<!-- JS -->
<script>
    let currentChatId = 0;

    function toggleKendraChat() {
        const module = document.getElementById('kendraChatModule');
        module.style.display = (module.style.display === 'none' || module.style.display === '') ? 'block' : 'none';
    }

    function closeChat() {
        document.getElementById('chatBox').style.display = 'none';
        currentChatId = 0;
    }

    document.querySelectorAll('.kendra-item').forEach(item => {
        item.addEventListener('click', function () {
            currentChatId = this.dataset.id;
            const name = this.dataset.name;
            document.getElementById('chatTitle').innerText = `Chat with ${name}`;
            document.getElementById('chatBox').style.display = 'flex';
            loadMessages();
        });
    });

    function loadMessages() {
        fetch(`load_messages.php?receiver_id=${currentChatId}`)
            .then(res => res.text())
            .then(html => {
                document.getElementById('chatMessages').innerHTML = html;
                document.getElementById('chatMessages').scrollTop = 9999;
            });
    }

    function sendMessage() {
        const msg = document.getElementById('chatInput').value;
        if (!msg.trim()) return;
        fetch('send_message.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `receiver_id=${currentChatId}&message=${encodeURIComponent(msg)}`
        }).then(() => {
            document.getElementById('chatInput').value = '';
            loadMessages();
        });
    }

    // Optional auto-refresh
    setInterval(() => {
        if (currentChatId !== 0) {
            loadMessages();
        }
    }, 5000);
</script>

</body>
</html>
