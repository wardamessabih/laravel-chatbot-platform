<?php
// API Complet - Montre tous les résultats de la base de données

$host = 'localhost';
$db   = 'chatbot_db';
$user = 'root';
$pass = ''; // Mot de passe MySQL
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

$pdo = new PDO($dsn, $user, $pass, $options);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = rtrim($uri, '/');

echo "=== CHATBOT DATABASE RESULTS ===\n\n";

// 1. Users
echo "=== USERS ===\n";
$stmt = $pdo->query("SELECT id, username, email, full_name, role, is_active, last_login_at FROM users WHERE deleted_at IS NULL");
while ($row = $stmt->fetch()) {
    echo "ID: {$row['id']} | {$row['username']} | {$row['email']} | Role: {$row['role']} | Active: {$row['is_active']}\n";
}
echo "\n";

// 2. Bots
echo "=== BOTS ===\n";
$stmt = $pdo->query("SELECT id, name, slug, description, default_language, is_active, created_at FROM bots WHERE deleted_at IS NULL");
while ($row = $stmt->fetch()) {
    echo "ID: {$row['id']} | {$row['name']} | {$row['slug']} | Lang: {$row['default_language']} | Active: {$row['is_active']}\n";
}
echo "\n";

// 3. Intents
echo "=== INTENTS (Responses) ===\n";
$stmt = $pdo->query("SELECT id, bot_id, name, slug, response_template, priority, is_active FROM intents WHERE deleted_at IS NULL ORDER BY priority DESC");
while ($row = $stmt->fetch()) {
    $response = substr($row['response_template'], 0, 60);
    echo "ID: {$row['id']} | Bot: {$row['bot_id']} | {$row['name']} | Response: {$response}... | Priority: {$row['priority']}\n";
}
echo "\n";

// 4. Chats
echo "=== CHATS ===\n";
$stmt = $pdo->query("SELECT id, bot_id, user_id, session_id, status, channel, started_at, last_message_at FROM chats WHERE deleted_at IS NULL ORDER BY last_message_at DESC LIMIT 20");
while ($row = $stmt->fetch()) {
    echo "ID: {$row['id']} | Bot: {$row['bot_id']} | User: {$row['user_id']} | Status: {$row['status']} | Channel: {$row['channel']} | Last: {$row['last_message_at']}\n";
}
echo "\n";

// 5. Messages
echo "=== MESSAGES ===\n";
$stmt = $pdo->query("SELECT m.id, m.chat_id, m.sender_type, m.content, m.created_at, b.name as bot_name 
FROM messages m 
LEFT JOIN chats c ON m.chat_id = c.id 
LEFT JOIN bots b ON c.bot_id = b.id 
ORDER BY m.created_at DESC LIMIT 30");
while ($row = $stmt->fetch()) {
    $content = substr($row['content'], 0, 50);
    echo "ID: {$row['id']} | Chat: {$row['chat_id']} ({$row['bot_name']}) | From: {$row['sender_type']} | {$content}... | {$row['created_at']}\n";
}

echo "\n=== STATS ===\n";
$stmt = $pdo->query("SELECT (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) as users, (SELECT COUNT(*) FROM bots WHERE deleted_at IS NULL) as bots, (SELECT COUNT(*) FROM chats WHERE deleted_at IS NULL) as chats, (SELECT COUNT(*) FROM messages) as messages");
$row = $stmt->fetch();
echo "Total Users: {$row['users']}\n";
echo "Total Bots: {$row['bots']}\n";
echo "Total Chats: {$row['chats']}\n";
echo "Total Messages: {$row['messages']}\n";