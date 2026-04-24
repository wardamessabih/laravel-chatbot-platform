<?php
$response = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['message'])) {
    $host = 'localhost';
    $db   = 'chatbot_db';
    $user = 'root';
    $pass = ''; 

    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->exec("SET NAMES 'utf8mb4'");

    $sessionId = $_COOKIE['chat_session'] ?? bin2hex(random_bytes(16));
    setcookie('chat_session', $sessionId, time()+86400*30);

    $message = $_POST['message'];
    $botId = 1;
    
    // Chercher intent
    $stmt = $pdo->prepare("SELECT id, name, response_template, training_phrases FROM intents WHERE bot_id = ? AND is_active = 1 AND deleted_at IS NULL ORDER BY priority DESC");
    $stmt->execute([$botId]);
    
    $reply = null;
    $intentName = '';
    $messageLower = mb_strtolower($message);
    
    while ($row = $stmt->fetch()) {
        $phrases = json_decode($row['training_phrases'], true);
        foreach ($phrases as $phrase) {
            if (mb_stripos($messageLower, mb_strtolower($phrase)) !== false) {
                $reply = $row['response_template'];
                $intentName = $row['name'];
                break 2;
            }
        }
    }
    
    if (!$reply) {
        $stmt = $pdo->prepare("SELECT response_template FROM intents WHERE bot_id = ? AND slug = 'fallback'");
        $stmt->execute([$botId]);
        $fallback = $stmt->fetch();
        $reply = $fallback ? $fallback['response_template'] : 'أعتذر، لم أفهم.';
    }
    
    // Sauvegarder chat et messages
    $stmt = $pdo->prepare("SELECT id FROM chats WHERE session_id = ?");
    $stmt->execute([$sessionId]);
    $chat = $stmt->fetch();
    
    if (!$chat) {
        $stmt = $pdo->prepare("INSERT INTO chats (bot_id, session_id, status, channel, started_at, last_message_at) VALUES (?, ?, 'active', 'web', NOW(), NOW())");
        $stmt->execute([$botId, $sessionId]);
        $chatId = $pdo->lastInsertId();
    } else {
        $chatId = $chat['id'];
    }
    
    // Message user
    $stmt = $pdo->prepare("INSERT INTO messages (chat_id, sender_type, message_type, content, created_at) VALUES (?, 'user', 'text', ?, NOW())");
    $stmt->execute([$chatId, $message]);
    
    // Message bot
    $stmt = $pdo->prepare("INSERT INTO messages (chat_id, sender_type, message_type, content, created_at) VALUES (?, 'bot', 'text', ?, NOW())");
    $stmt->execute([$chatId, $reply]);
    
    // Update chat
    $stmt = $pdo->prepare("UPDATE chats SET last_message_at = NOW() WHERE id = ?");
    $stmt->execute([$chatId]);
    
    $response = $reply;
}

// Charger historique
$messages = [];
$sessionId = $_COOKIE['chat_session'] ?? '';

if (!empty($sessionId)) {
    $host = 'localhost';
    $db   = 'chatbot_db';
    $user = 'root';
    $pass = ''; 

    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->exec("SET NAMES 'utf8mb4'");
    
    $stmt = $pdo->prepare("SELECT id FROM chats WHERE session_id = ?");
    $stmt->execute([$sessionId]);
    $chat = $stmt->fetch();
    
    if ($chat) {
        $stmt = $pdo->prepare("SELECT sender_type, content, created_at FROM messages WHERE chat_id = ? ORDER BY created_at ASC");
        $stmt->execute([$chat['id']]);
        $messages = $stmt->fetchAll();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>محادثة مع بوت الدعم</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', Tahoma, sans-serif; }
        .chat-container { max-width: 700px; margin: 30px auto; background: white; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); overflow: hidden; }
        .chat-header { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 20px; text-align: center; }
        .chat-messages { height: 500px; overflow-y: auto; padding: 20px; background: #fff; }
        .message { margin-bottom: 15px; display: flex; }
        .message.user { justify-content: flex-end; }
        .message.bot { justify-content: flex-start; }
        .message .bubble { max-width: 70%; padding: 12px 18px; border-radius: 18px; font-size: 15px; line-height: 1.5; }
        .message.user .bubble { background: #667eea; color: white; border-bottom-right-radius: 4px; }
        .message.bot .bubble { background: #e9ecef; color: #333; border-bottom-left-radius: 4px; }
        .message .time { font-size: 11px; color: #999; margin-top: 5px; text-align: <?=$sender_type == 'user' ? 'left' : 'right'?>
        .chat-input { padding: 20px; background: #fafafa; border-top: 1px solid #eee; }
        .quick-replies { padding: 10px 20px; background: #f8f9fa; display: flex; gap: 8px; flex-wrap: wrap; }
        .quick-btn { padding: 6px 14px; font-size: 13px; }
    </style>
</head>
<body>
    <div class="chat-container">
        <div class="chat-header">
            <h4 class="mb-1"><i class="fas fa-robot"></i> بوت الدعم</h4>
            <small>مساعدك الذكي</small>
        </div>
        
        <div class="chat-messages" id="chatMessages">
            <?php if (empty($messages)): ?>
            <div class="message bot">
                <div class="bubble">👋 أهلاً بك!<br>كيف يمكنني مساعدتك اليوم؟</div>
            </div>
            <?php else: ?>
                <?php foreach ($messages as $msg): ?>
                <div class="message <?=$msg['sender_type']?>">
                    <div class="bubble"><?=nl2br(htmlspecialchars($msg['content']))?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <?php if ($response): ?>
            <div class="message bot">
                <div class="bubble"><?=nl2br(htmlspecialchars($response))?></div>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="quick-replies">
            <button class="btn btn-outline-primary btn-sm quick-btn" onclick="send('مرحبا')">مرحبا</button>
            <button class="btn btn-outline-primary btn-sm quick-btn" onclick="send('شكرا')">شكرا</button>
            <button class="btn btn-outline-warning btn-sm quick-btn" onclick="send('عندي مشكلة')">عندي مشكلة</button>
            <button class="btn btn-outline-secondary btn-sm quick-btn" onclick="send('من أنت؟')">من أنت؟</button>
            <button class="btn btn-outline-info btn-sm quick-btn" onclick="send('ما هي خدماتك؟')">خدماتك؟</button>
            <button class="btn btn-outline-danger btn-sm quick-btn" onclick="send('مع السلامة')">وداعا</button>
        </div>
        
        <div class="chat-input">
            <form method="POST">
                <div class="input-group">
                    <input type="text" class="form-control form-control-lg" name="message" placeholder="اكتب رسالتك هنا..." autofocus required>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function send(text) {
            document.querySelector('input[name="message"]').value = text;
            document.querySelector('form').submit();
        }
        
        // Auto scroll
        document.getElementById('chatMessages').scrollTop = document.getElementById('chatMessages').scrollHeight;
    </script>
</body>
</html>