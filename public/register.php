<?php
$host = 'localhost';
$db   = 'chatbot_db';
$user = 'root';
$pass = ''; 

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->exec("SET NAMES 'utf8mb4'");
    
    $username = 'testuser';
    $email = 'test@chatbot.com';
    $password = password_hash('test123', PASSWORD_BCRYPT);
    $fullName = 'مستخدم اختبار';
    $role = 'user';
    
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$username, $email, $password, $fullName, $role]);
    
    echo "<h2>تم إنشاء حساب جديد!</h2>";
    echo "<p><strong>اسم المستخدم:</strong> testuser</p>";
    echo "<p><strong>كلمة المرور:</strong> test123</p>";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate') !== false) {
        echo "<h2>الحساب موجود بالفعل!</h2>";
        echo "<p><strong>اسم المستخدم:</strong> testuser</p>";
        echo "<p><strong>كلمة المرور:</strong> test123</p>";
    } else {
        echo "خطأ: " . $e->getMessage();
    }
}