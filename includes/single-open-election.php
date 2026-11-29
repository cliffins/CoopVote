<?php
declare(strict_types=1);

/** The caller holds governance_lock and the target election lock before opening.
 * Reserve the entire requested voting interval, including legacy scheduled elections.
 * Drafts, postponed elections and ended elections do not occupy the voting slot.
 */
function election_open_conflict(PDO $pdo, int $electionId, string $end, bool $lock = false): ?array
{
    $query = $pdo->prepare("SELECT election_id, start_datetime, end_datetime FROM elections
        WHERE election_id <> ? AND status = 'published'
          AND end_datetime > NOW() AND start_datetime < ?
        ORDER BY start_datetime, election_id LIMIT 1" . ($lock ? ' FOR UPDATE' : ''));
    $query->execute([$electionId, $end]);
    $other = $query->fetch();
    return $other ?: null;
}
function election_open_conflict_message(): string
{
    return 'Only one election can be open at a time. Another open or scheduled election overlaps this voting period. Close the current election through the approval process, wait for it to end, or revise the conflicting schedule before opening this election.';
}
