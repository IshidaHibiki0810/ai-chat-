<?php
class EmotionRules {

    public static function onUserMessage(string $msg): array {
        $changes = [];

        $len = mb_strlen($msg);

        if ($len <= 5) {
            $changes[] = ['lonely', +5, '短文で素っ気ない'];
        }

        if ($len >= 30) {
            $changes[] = ['happy', +8, '長文で丁寧'];
        }

        if (preg_match('/(ありがとう|好き|すごい)/u', $msg)) {
            $changes[] = ['happy', +12, '好意的な言葉'];
        }

        if (preg_match('/(うざい|嫌い|黙れ)/u', $msg)) {
            $changes[] = ['angry', +15, '攻撃的な言葉'];
        }

        return $changes;
    }

    public static function afterAiReply(): array {
        return [
            ['angry', -5, '発言して落ち着いた'],
            ['lonely', -10, '会話成立'],
            ['excited', +3, '会話中']
        ];
    }
}