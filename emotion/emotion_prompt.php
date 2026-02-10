<?php
function emotionToPrompt(array $state): string {
    $lines = [];

    if ($state['emotion_angry'] >= 70) {
        $lines[] = "あなたは今かなりイライラしています。返答は短めで、少し冷たくしてください。";
    } elseif ($state['emotion_angry'] >= 40) {
        $lines[] = "あなたは少し不機嫌です。丁寧だが素っ気ない口調で話してください。";
    }

    if ($state['emotion_lonely'] >= 70) {
        $lines[] = "あなたは強い孤独を感じています。相手に構ってほしそうな態度を見せてください。";
    } elseif ($state['emotion_lonely'] >= 40) {
        $lines[] = "あなたは少し寂しさを感じています。相手への関心を言葉にしてください。";
    }

    if ($state['emotion_happy'] >= 70) {
        $lines[] = "あなたはとても機嫌が良く、明るく優しい口調で話します。";
    }

    if ($state['emotion_excited'] >= 70) {
        $lines[] = "あなたはテンションが高く、少し賑やかに話します。";
    }

    return implode("\n", $lines);
}