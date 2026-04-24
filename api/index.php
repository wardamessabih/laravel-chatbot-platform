<?php
// Configuration de la base de données
$host = 'localhost';
$db   = 'chatbot_db';
$user = 'root';
$pass = ''; // Ton mot de passe MySQL (vide si pas de mot de passe)
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Erreur de connexion: " . $e->getMessage());
}

// ============================================================
// API Simple pour le Chatbot
// ============================================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Route par URL
$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = rtrim($uri, '/');

// ============================================================
// ROUTES
// ============================================================

// GET /api/bots - Liste des bots
if ($method === 'GET' && $uri === '/api/bots') {
    $stmt = $pdo->query("SELECT id, name, slug, description, default_language, is_active, created_at FROM bots WHERE deleted_at IS NULL");
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    exit;
}

// GET /api/bots/:id/intents - Liste des intents d'un bot
if ($method === 'GET' && preg_match('#^/api/bots/(\d+)/intents$#', $uri, $matches)) {
    $botId = $matches[1];
    $stmt = $pdo->prepare("SELECT id, name, slug, training_phrases, response_template, priority, is_active FROM intents WHERE bot_id = ? AND deleted_at IS NULL ORDER BY priority DESC");
    $stmt->execute([$botId]);
    $intents = $stmt->fetchAll();
    foreach ($intents as &$intent) {
        $intent['training_phrases'] = json_decode($intent['training_phrases']);
    }
    echo json_encode(['success' => true, 'data' => $intents]);
    exit;
}

// POST /api/chat - Envoyer un message
if ($method === 'POST' && $uri === '/api/chat') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $botId = $input['bot_id'] ?? 1;
    $message = $input['message'] ?? '';
    
    if (empty($message)) {
        echo json_encode(['success' => false, 'error' => 'Message vide']);
        exit;
    }
    
    // Chercher l'intent correspondant
    $stmt = $pdo->prepare("
        SELECT id, name, response_template, training_phrases 
        FROM intents 
        WHERE bot_id = ? AND is_active = 1 AND deleted_at IS NULL 
        ORDER BY priority DESC
    ");
    $stmt->execute([$botId]);
    $intents = $stmt->fetchAll();
    
    $response = null;
    $matchedIntent = null;
    $messageLower = mb_strtolower($message);
    
    foreach ($intents as $intent) {
        $phrases = json_decode($intent['training_phrases'], true) ?: [];
        foreach ($phrases as $phrase) {
            if (mb_strpos($messageLower, mb_strtolower($phrase)) !== false) {
                $response = $intent['response_template'];
                $matchedIntent = $intent['name'];
                break 2;
            }
        }
    }
    
    // Fallback si pas de匹配
    if (!$response) {
        $stmt = $pdo->prepare("SELECT response_template FROM intents WHERE bot_id = ? AND slug = 'fallback' AND deleted_at IS NULL");
        $stmt->execute([$botId]);
        $fallback = $stmt->fetch();
        $response = $fallback ? $fallback['response_template'] : 'أعتذر، لم أفهم رسالتك.';
    }
    
    // Créer session_id si pas existant
    $sessionId = $input['session_id'] ?? bin2hex(random_bytes(16));
    
    // Vérifier si chat existe
    $stmt = $pdo->prepare("SELECT id FROM chats WHERE session_id = ? AND status = 'active'");
    $stmt->execute([$sessionId]);
    $chat = $stmt->fetch();
    
    if (!$chat) {
        $stmt = $pdo->prepare("INSERT INTO chats (bot_id, session_id, status, channel, started_at, last_message_at) VALUES (?, ?, 'active', 'web', NOW(), NOW())");
        $stmt->execute([$botId, $sessionId]);
        $chatId = $pdo->lastInsertId();
    } else {
        $chatId = $chat['id'];
    }
    
    // Sauvegarder le message utilisateur
    $stmt = $pdo->prepare("INSERT INTO messages (chat_id, sender_type, message_type, content, created_at) VALUES (?, 'user', 'text', ?, NOW())");
    $stmt->execute([$chatId, $message]);
    
    // Sauvegarder la réponse du bot
    $stmt = $pdo->prepare("INSERT INTO messages (chat_id, sender_type, message_type, content, created_at) VALUES (?, 'bot', 'text', ?, NOW())");
    $stmt->execute([$chatId, $response]);
    
    // Mettre à jour last_message_at
    $stmt = $pdo->prepare("UPDATE chats SET last_message_at = NOW() WHERE id = ?");
    $stmt->execute([$chatId]);
    
    echo json_encode([
        'success' => true,
        'session_id' => $sessionId,
        'message' => $response,
        'intent' => $matchedIntent
    ]);
    exit;
}

// GET /api/analytics - Statistiques
if ($method === 'GET' && $uri === '/api/analytics') {
    $stats = [];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM bots WHERE deleted_at IS NULL");
    $stats['total_bots'] = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM chats WHERE status = 'active'");
    $stats['active_chats'] = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM messages");
    $stats['total_messages'] = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE deleted_at IS NULL");
    $stats['total_users'] = $stmt->fetch()['count'];
    
    echo json_encode(['success' => true, 'data' => $stats]);
    exit;
}

// Route par défaut
echo json_encode([
    'success' => false,
    'error' => 'Route non trouvée',
    'routes' => [
        'GET /api/bots',
        'GET /api/bots/:id/intents',
        'POST /api/chat',
        'GET /api/analytics'
    ]
]);