<?php
session_start();

// セッション削除
session_destroy();

// DB接続
$pdo = new PDO(
    "mysql:host=localhost;dbname=ai_chat_db;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// 投稿履歴削除
$pdo->exec("TRUNCATE TABLE posts");

// indexへ戻す
header("Location: index.php");
exit;