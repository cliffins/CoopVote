<?php
/** Only this signed-in voter may retrieve the encrypted copy of their submitted ballot. */
declare(strict_types=1);
require_once __DIR__.'/../includes/role-page.php';
require_page_role('voter');
require_once __DIR__.'/../includes/voter-ballot-copy.php';
header('Cache-Control: no-store, private, max-age=0');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: SAMEORIGIN');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; font-src 'self'; script-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'self'");
header('Permissions-Policy: display-capture=()');
if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);header('Allow: GET');exit;}
$embedded=($_GET['embedded']??'')==='1';$copy=null;$message='';
    $id=filter_var($_GET['ballot']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    try{$copy=$id?voter_copy_read(db(),(int)current_user()['user_id'],$id):null;}
    catch(Throwable $error){http_response_code(409);$message='This ballot copy could not be verified. Please contact an election officer.';}
    if(!$message && !$copy){http_response_code(404);$message='Ballot not found.';}
    elseif(!$message && !empty($copy['unavailable'])){http_response_code(409);$message='Ballot details unavailable. This vote was recorded before printable choices were saved. Your recorded vote is unchanged.';}
$esc=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>CoopVote Ballot</title><link rel="stylesheet" href="../assets/css/typography.css?v=20261130-font-size"><link rel="stylesheet" href="../assets/css/voter-print.css?v=20261202-presentable"><script src="../assets/js/voter-print.js?v=20261201-actual-receipt-dialog" defer></script></head>
<body>
<div class="print-tools"><?php if(!$embedded): ?><a href="receipts.php">Back to My Vote Receipts</a><?php endif; ?><?php if(!$message): ?><button type="button" id="print-ballot">Print ballot</button><?php endif; ?><p>Browser printing can create multiple copies or save a PDF. Printing does not submit another vote. Turn off “Headers and footers” in the print dialog to omit browser-added text.</p></div>
<?php if($message): ?><main class="print-error"><h1>Ballot unavailable</h1><p><?= $esc($message) ?></p></main>
<?php else: ?><main class="paper" aria-label="Printable submitted ballot">
<header class="ballot-header"><p class="ballot-brand">CoopVote</p><p class="ballot-eyebrow">Cooperative election</p><h1>Submitted Ballot</h1><p class="ballot-subtitle">A copy of your recorded selections</p></header>
<div class="receipt"><span>Receipt code</span><strong><?= $esc($copy['receiptCode']) ?></strong><p>Keep this code for your records.</p></div>
<div class="selections-heading"><h2>Recorded selections</h2><span>Position / selected candidate</span></div>
<?php foreach($copy['choices'] as $choice): ?><section class="choice"><h3><?= $esc($choice['position']) ?></h3><p><span class="selection-mark" aria-hidden="true"></span><span><?= $esc($choice['choice']) ?></span></p></section><?php endforeach; ?>
<footer class="ballot-footer"><p>Recorded electronically through CoopVote</p><p>Printing this copy does not cast another vote.</p></footer>
</main><?php endif; ?>
</body></html>
