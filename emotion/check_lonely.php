<?php
$pdo = new PDO(
    "mysql:host=localhost;dbname=ai_chat_db;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$stmt = $pdo->query("
    SELECT emotion_lonely, last_interaction_at
    FROM ai_state
    WHERE id = 1
");
$state = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$state || !$state['last_interaction_at']) {
    exit;
}

$diff = time() - strtotime($state['last_interaction_at']);

// 30秒以上放置されたら lonely +5
if ($diff >= 30) {
    $pdo->prepare("
        UPDATE ai_state
        SET emotion_lonely = LEAST(emotion_lonely + 5, 100),
            last_interaction_at = NOW()
        WHERE id = 1
    ")->execute();
}