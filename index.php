<?php
session_start();
date_default_timezone_set('Asia/Tokyo');
ini_set('display_errors', 1);
error_reporting(E_ALL);

$error = "";
$posts = [];
$nameValue = $_POST["name"] ?? "";
$commentValue = $_POST["comment"] ?? "";

// ===============================
// DB接続
// ===============================
$dsn = "mysql:host=localhost;dbname=ai_chat_db;charset=utf8mb4";
$user = "root";
$password = "";

try {
    $pdo = new PDO($dsn, $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("DB接続エラー: " . $e->getMessage());
}

// ===============================
// Ajax/POST送信時
// ===============================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = $_SESSION['user_name'] ?? 'ユーザー';
    $comment = trim($_POST["comment"] ?? "");

    if (!empty($_POST['name'])) {
        $_SESSION['user_name'] = trim($_POST['name']);
    }

    if ($comment === "") {
        $error = "コメントを入力してください";
    } elseif (mb_strlen($comment) > 50) {
        $error = "コメントは50文字以内で入力してください";
    } else {
        $stmt = $pdo->prepare("INSERT INTO posts (name, comment, created_at) VALUES (:name, :comment, :created_at)");
        $stmt->execute([
            ":name" => $name,
            ":comment" => $comment,
            ":created_at" => date("Y-m-d H:i:s")
        ]);
        $pdo->exec("UPDATE ai_state SET last_user_reply_at = NOW() WHERE id = 1");

        // Ajax対応:JSONで返す
        if(!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            echo json_encode(["status" => "ok"]);
            exit;
        } else {
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
    }
}

// ===============================
// 投稿一覧取得
// ===============================
$stmt = $pdo->query("SELECT * FROM posts ORDER BY id DESC");
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AIチャット</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<h1>AIチャット</h1>

<form action="reset.php" method="post" style="margin-top:20px;">
    <button type="submit">会話をリセット</button>
</form>

<form id="chat-form" method="post">
    <br>
    <div>
        コメント：<br>
        <textarea name="comment" id="comment" rows="4" cols="40"><?= htmlspecialchars($commentValue, ENT_QUOTES, 'UTF-8') ?></textarea>
    </div>
    <br>
    <button type="submit">投稿</button>
</form>

<?php if($error): ?>
<p class="error"><?= $error ?></p>
<?php endif; ?>

<hr>
<h2>投稿一覧</h2>

<div id="ai-typing" class="post ai" style="display:none;">
    <strong>AI友達</strong>
    <p>入力中...</p>
</div>

<div id="posts-container">
    <!-- Ajaxで投稿がここに入る -->
</div>

<audio id="aiVoice" controls style="display:block; margin-top:10px;"></audio>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const postsContainer = document.querySelector('#posts-container');
    const form = document.getElementById('chat-form');
    const aiTyping = document.getElementById('ai-typing');
    const audio = document.getElementById('aiVoice');

    function fetchPosts() {
        fetch('get_posts.php')
            .then(res => res.json())
            .then(data => {
                postsContainer.innerHTML = '';
                data.forEach(post => {
                    const div = document.createElement('div');
                    div.className = 'post';
                    div.classList.add(post.name === "AI友達" ? 'ai' : 'user');
                    div.innerHTML = `
                        <strong>${escapeHtml(post.name)}</strong>
                        <small>(${post.created_at})</small>
                        <p>${escapeHtml(post.comment).replace(/\n/g,'<br>')}</p>
                    `;
                    postsContainer.appendChild(div);
                });
            });
    }

    function escapeHtml(text) {
        return text
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(form);
            const comment = document.getElementById('comment').value;

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(() => {
                form.reset();
                fetchPosts();
                aiTyping.style.display = 'block';

                setTimeout(() => {
                    const aiData = new FormData();
                    aiData.append('name', 'AI友達');
                    aiData.append('comment', comment);

                    // <-- ここで ai_reply.php を呼び出す
                    fetch('ai_reply.php', {
                        method: 'POST',
                        body: aiData
                    })
                    .then(res => res.text()) // まず生データ確認
                    .then(text => {
                        console.log('RAW RESPONSE:', text);
                        try {
                            const data = JSON.parse(text);
                            console.log('JSON PARSED:', data);

                            aiTyping.style.display = 'none';
                            fetchPosts();

                            // 音声再生
                            audio.src = data.voiceFile;
                            audio.load();
                            audio.play().catch(err => console.error(err));
                        } catch(e) {
                            console.error('JSON parse error:', e, text);
                        }
                    });
                }, 1500);
            });
        });
    }

    fetchPosts();
    setInterval(fetchPosts, 1000);

    // AIが寂しかったら自分から話す
    setInterval(() => fetch('emotion/ai_talk_first.php').then(() => fetchPosts()), 15000);
    setInterval(() => fetch('emotion/lonely_tick.php'), 30000);
});
</script>
</body>
</html>