<?php
/** Retired admin printing: compatibility for pages loaded before removal. No database access. */
declare(strict_types=1);
function bp_enabled(): bool { return false; }
function bp_enqueue(PDO $pdo, int $electionId, array $paper, string $receipt): bool { return false; }
function bp_receipt_status(PDO $pdo, int $electionId, string $receipt): array {
    return ['label'=>'Removed','message'=>'Administrator ballot printing is no longer available.'];
}
