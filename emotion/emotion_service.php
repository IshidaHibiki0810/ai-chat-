<?php
require_once __DIR__.'/emotion_repository.php';
require_once __DIR__.'/emotion_rules.php';

class EmotionService {
    private EmotionRepository $repo;

    public function __construct(PDO $pdo) {
        $this->repo = new EmotionRepository($pdo);
    }

    public function handleUserMessage(string $msg): void {
        foreach (EmotionRules::onUserMessage($msg) as [$emotion, $delta, $reason]) {
            $this->repo->update($emotion, $delta);
            $this->repo->log($emotion, $delta, $reason);
        }
    }

    public function handleAiReply(): void {
        foreach (EmotionRules::afterAiReply() as [$emotion, $delta, $reason]) {
            $this->repo->update($emotion, $delta);
            $this->repo->log($emotion, $delta, $reason);
        }
    }
}