<?php
// emotion/lonely_tick.php
date_default_timezone_set('Asia/Tokyo');

$pdo = new PDO(
    "mysql:host=localhost;dbname=ai_chat_db;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// 30秒以上経ってたら lonely +1
$stmt = $pdo->prepare("
    UPDATE ai_state
    SET emotion_lonely = LEAST(emotion_lonely + 1, 100),
        updated_at = NOW()
    WHERE id = 1
      AND emotion_paused = 0
      AND (updated_at IS NULL OR updated_at < NOW() - INTERVAL 30 SECOND)
");
$stmt->execute();

// 既読無視判定
$stmt = $pdo->query("SELECT last_ai_talk_at, last_user_reply_at FROM ai_state WHERE id = 1");
$state = $stmt->fetch(PDO::FETCH_ASSOC);

if ($state['last_ai_talk_at'] && (
    !$state['last_user_reply_at']
    || strtotime($state['last_user_reply_at']) < strtotime($state['last_ai_talk_at'])
)) {
    // 1分以上無視されたら lonely +5
    if (strtotime($state['last_ai_talk_at']) < time() - 60) {
        $pdo->exec("
            UPDATE ai_state
            SET emotion_lonely = LEAST(emotion_lonely + 5, 100)
            WHERE id = 1
        ");
    }
}

$stmt = $pdo->query("
    SELECT COUNT(*) FROM posts
    WHERE created_at > NOW() - INTERVAL 5 MINUTE
");
$count = (int)$stmt->fetchColumn();

if ($count <= 2) {
    $pdo->exec("
        UPDATE ai_state
        SET emotion_lonely = LEAST(emotion_lonely + 3, 100)
        WHERE id = 1
    ");
}