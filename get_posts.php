<?php
$dsn = 'mysql:host=localhost;dbname=ai_chat_db;charset=utf8mb4';
$user = "root";
$password = "";

try {
    $pdo = new PDO($dsn, $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die(json_encode(["error" => $e->getMessage()]));
}

// ユーザー投稿
$stmt1 = $pdo->query("SELECT id, name, comment, created_at FROM posts");
// AI投稿
$stmt2 = $pdo->query("SELECT id, ai_name AS name, comment, created_at FROM ai_posts");

// それぞれ配列に
$userPosts = $stmt1->fetchAll(PDO::FETCH_ASSOC);
$aiPosts   = $stmt2->fetchAll(PDO::FETCH_ASSOC);

// 両方をマージして日時順にソート（降順）
$allPosts = array_merge($userPosts, $aiPosts);
usort($allPosts, function($a, $b){
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});

header('Content-Type: application/json; charset=utf-8');
echo json_encode($allPosts, JSON_UNESCAPED_UNICODE);