<?php
// ==============================
// ai_talk_first.php
// AIが寂しくなったら先に話しかける
// ==============================

session_start();
date_default_timezone_set('Asia/Tokyo');
ini_set('display_errors', 1);
error_reporting(E_ALL);

// ===== DB接続（直書き版）=====
$pdo = new PDO(
    "mysql:host=localhost;dbname=ai_chat_db;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// ===== 感情取得 =====
$stmt = $pdo->prepare("SELECT * FROM ai_state WHERE id = 1");
$stmt->execute();
$aiState = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$aiState) {
    exit;
}

// ===== 発話条件 =====
$lonely = (int)$aiState['emotion_lonely'];
$lastTalk = $aiState['last_ai_talk_at'];

$canTalk = false;

if ($lonely >= 60) {
    if ($lastTalk === null) {
        $canTalk = true;
    } else {
        if (strtotime($lastTalk) < time() - 60) {
            $canTalk = true;
        }
    }
}

if (!$canTalk) {
    exit;
}

// ===== 話しかける内容（仮）=====
$messages = [
    "ねえ、今ちょっと時間ある？",
    "なんとなく話したくなっちゃってさ",
    "最近どう？",
    "少しだけでも話せたら嬉しいな"
];

$aiReply = $messages[array_rand($messages)];
$aiName = 'AI友達';

// ===== DB保存 =====
$stmt = $pdo->prepare(
    "INSERT INTO posts (name, comment, created_at)
     VALUES (:name, :comment, NOW())"
);
$stmt->execute([
    ':name' => $aiName,
    ':comment' => $aiReply
]);

// ===== 状態更新 =====
$stmt = $pdo->prepare(
    "UPDATE ai_state
     SET last_ai_talk_at = NOW(),
         emotion_lonely = GREATEST(emotion_lonely - 30, 0)
     WHERE id = 1"
);
$stmt->execute();

echo "AI_TALKED";