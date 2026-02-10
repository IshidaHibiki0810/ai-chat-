<?php
class EmotionRepository {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function update(string $emotion, int $delta): void {
        $sql = "
            UPDATE ai_state
            SET emotion_$emotion = LEAST(100, GREATEST(0, emotion_$emotion + :delta)),
                updated_at = NOW()
            WHERE id = 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':delta' => $delta]);
    }

    public function log(string $emotion, int $delta, string $reason): void {
        $stmt = $this->pdo->prepare("
            INSERT INTO ai_emotion_log (emotion_type, delta, reason)
            VALUES (:emotion, :delta, :reason)
        ");
        $stmt->execute([
            ':emotion' => $emotion,
            ':delta' => $delta,
            ':reason' => $reason
        ]);
    }

    public function getState(): array {
        return $this->pdo->query("SELECT * FROM ai_state WHERE id = 1")
                         ->fetch(PDO::FETCH_ASSOC);
    }
}