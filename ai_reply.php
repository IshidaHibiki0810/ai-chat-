<?php
session_start();
header('Content-Type: application/json');
date_default_timezone_set('Asia/Tokyo');

ini_set('display_errors', 1);    // 開発中だけ ON
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');  // 任意のパス

require_once __DIR__ . '/emotion/emotion_service.php';

try {
    // =====================
    // DB接続
    // =====================
    $pdo = new PDO(
        "mysql:host=localhost;dbname=ai_chat_db;charset=utf8mb4",
        "root", "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // =====================
    // ユーザー入力取得
    // =====================
    $userMessage = trim($_POST['comment'] ?? '');
    if (!$userMessage) {
        echo json_encode(['status'=>'error','message'=>'コメントなし']);
        exit;
    }

    // =====================
    // 感情ステータス更新（ユーザー発言）
    // =====================
    $emotionService = new EmotionService($pdo);
    $emotionService->handleUserMessage($userMessage);

    // =====================
    // OpenAI API
    // =====================
    $apiKey = $_SERVER['OPENAI_API_KEY'] ?? 'あなたのAPIキー';
    if (!$apiKey) {
        echo json_encode(['status'=>'error','message'=>'APIキー未設定']);
        exit;
    }

    $userName = $_SESSION['user_name'] ?? 'あなた';
    $systemText = empty($_SESSION['user_name'])
        ? "あなたはLINE風の親しい友達です。"
        : "あなたはLINE風の親しい友達です。ユーザーの名前は「{$userName}」です。";

    $data = [
        "model" => "gpt-4o-mini",
        "messages" => [
            ["role"=>"system","content"=>$systemText],
            ["role"=>"user","content"=>$userMessage]
        ]
    ];

    $ch = curl_init("https://api.openai.com/v1/chat/completions");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Authorization: Bearer {$apiKey}"
        ],
        CURLOPT_POSTFIELDS => json_encode($data)
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response,true);
    $aiReply = $result['choices'][0]['message']['content'] ?? 'AIからの返信が取得できませんでした。';

    // =====================
    // 感情ステータス更新（AI返答後）
    // =====================
    $emotionService->handleAiReply();

    // =====================
    // VoiceVox 音声生成
    // =====================
    function generateVoice($text, $speaker = 1) {
        $dir = __DIR__ . "/voice";
        if (!is_dir($dir)) mkdir($dir, 0777, true);

        $fileName = "voice_" . time() . ".wav";
        $wavPath = "$dir/$fileName";
        $baseUrl = "http://127.0.0.1:50021";

        // audio_query
        $queryUrl = $baseUrl . "/audio_query?" . http_build_query(['text'=>$text,'speaker'=>$speaker]);
        $ch = curl_init($queryUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        $audioQueryJson = curl_exec($ch);
        $httpCode = curl_getinfo($ch,CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode !== 200) throw new Exception("audio_query 失敗: HTTP $httpCode");

        // synthesis
        $ch = curl_init($baseUrl . "/synthesis?speaker=$speaker");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER,['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $audioQueryJson);
        $wavData = curl_exec($ch);
        $httpCode = curl_getinfo($ch,CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode !== 200 || !$wavData) throw new Exception("synthesis 失敗: HTTP $httpCode");

        file_put_contents($wavPath, $wavData);
        return $fileName;
    }

    $voiceFile = generateVoice($aiReply);

    // =====================
    // DB保存
    // =====================
    $stmt = $pdo->prepare("
        INSERT INTO ai_posts (ai_name, comment, voice_file, created_at)
        VALUES (:ai_name,:comment,:voice_file,NOW())
    ");
    $stmt->execute([
        ':ai_name'=>'AI友達',
        ':comment'=>$aiReply,
        ':voice_file'=>"voice/$voiceFile"
    ]);

    // =====================
    // JSON返却
    // =====================
    echo json_encode([
        'status'=>'AI_REPLY_OK',
        'comment'=>$aiReply,
        'voiceFile'=>"voice/$voiceFile"
    ]);

} catch (Exception $e) {
    // 例外が出ても必ずJSONで返す
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}

exit; // 余計なHTML出力防止