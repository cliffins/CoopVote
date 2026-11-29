<?php
/** NFR19 application disclosure controls. Not protection against a live DB/server operator. */
declare(strict_types=1);

const PRIVACY_MIN_PARTICIPANTS = 5; // Owner-approved minimum; additional publication safeguards still apply.

function privacy_election(int $eid): ?array
{
    $q = db()->prepare('SELECT * FROM elections WHERE election_id=?'); $q->execute([$eid]);
    return $q->fetch() ?: null;
}

function privacy_results_available(int $eid): bool
{
    $e = privacy_election($eid);
    return $e && $e['status'] === 'published' && !empty($e['results_released_at'])
        && election_status($e) === 'Closed' && vt_votes_cast($eid) >= PRIVACY_MIN_PARTICIPANTS;
}

/** Whole-position suppression avoids reconstructing a hidden cell by subtraction. */
function privacy_visible_positions(int $eid): array
{
    if (!privacy_results_available($eid)) return [];
    $ballots = vt_votes_cast($eid);
    $positions=[];
    foreach(storage_vote_tally(db(),$eid) as $r){$id=(int)$r['position_id'];$positions[$id]??=['selections'=>0,'largest'=>0,'choices'=>0];$positions[$id]['selections']+=(int)$r['n'];$positions[$id]['largest']=max($positions[$id]['largest'],(int)$r['n']);$positions[$id]['choices']++;}
    $ids=[];
    foreach($positions as $id=>$row)if($row['selections']>=PRIVACY_MIN_PARTICIPANTS&&$row['largest']<$ballots&&$row['choices']>=2)$ids[]=$id;
    return $ids;
}

function privacy_message(): string
{
    return 'Candidate totals are available only after final release. Small or revealing position results are withheld for voter privacy; stored votes are unchanged.';
}

/** Migration must run under maintenance before the new vote writer is enabled. */
function privacy_assert_vote_schema(PDO $pdo): void
{
    $columns = $pdo->query('SHOW COLUMNS FROM votes')->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
    if (str_contains($columns['vote_id']['Extra'] ?? '', 'auto_increment') || ($columns['cast_date']['Null'] ?? '') !== 'YES') {
        throw new RuntimeException('Voting privacy upgrade is incomplete. Contact the administrator.');
    }
}

/** Random IDs have no casting-order meaning and are never returned to a voter. */
function privacy_vote_id(): int
{
    return random_int(1 << 40, PHP_INT_MAX - 1);
}
