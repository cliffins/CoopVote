<?php
require __DIR__.'/../includes/admin-page.php';
require_once __DIR__.'/../includes/ballot-printing.php';
header('Referrer-Policy: no-referrer');
$printingOfficer=current_user()??[];
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
?>
<!DOCTYPE html>
<html lang="en" data-cv-theme="<?= device_theme() ?>">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CoopVote Ballot Printing Management</title>
  <link rel="stylesheet" href="../assets/css/management.css?v=20261119-fr03">
  <link rel="stylesheet" href="../assets/css/settings-sidebar.css?v=20260915">
  <link rel="stylesheet" href="../assets/css/themes.css?v=20261014-matching-palette">
  <script src="../assets/js/appearance.js?v=20261128-permissions"></script>
  <link rel="stylesheet" href="../assets/css/navigation.css?v=20261019-sidebar-first-paint" />
  <script src="../assets/js/navigation.js?v=20261128-permissions"></script>
  <script src="../assets/js/branding.js?v=20261019-sidebar-stable"></script>
  <script src="../assets/js/settings-sidebar.js?v=20261128-permissions"></script>
  <script src="../assets/js/voter-navigation.js?v=20261019-sidebar-stable"></script>
  <link rel="stylesheet" href="../assets/css/tables.css?v=20260918-scroll-position" />
  <link rel="stylesheet" href="../assets/css/responsive-tables.css?v=20261112-reference-layout" />
  <script src="../assets/js/responsive-tables.js?v=20261112-table-layout" defer></script>
  <link rel="stylesheet" href="../assets/css/compact-ui.css?v=20261113-clean-logo" />
  <link rel="stylesheet" href="../assets/css/typography.css?v=20261123-dm-sans" />
<style>
.printing-panel form {display:grid;gap:12px}.printing-panel form>button{justify-self:start}
.printing-panel details{margin-top:14px}.printing-panel details>form{margin-top:14px}
.printing-panel summary{cursor:pointer}.printing-panel hr{width:100%;border:0;border-top:1px solid var(--border)}
#print-recovery label:has(input[type=checkbox]){display:flex;gap:10px;align-items:center}
#print-recovery input[type=checkbox]{width:18px;min-height:18px;height:18px;flex:none}
.printing-panel pre:empty{display:none}
</style></head>

<body data-management-page="printing" data-management-role="admin">
  <div class="settings-shell">
    <aside class="sidebar" id="sidebar" data-shared-sidebar aria-label="Main navigation"></aside>
    <script>CoopVoteNavigation.bootstrap(<?= $sidebarBootstrap ?>);</script>
    <button class="sidebar-overlay" id="sidebar-overlay" type="button" aria-label="Close menu" hidden></button>
    <main id="main" tabindex="-1">
      <header class="page-heading"><button class="hamburger hbtn" id="menu-toggle" type="button" aria-label="Open menu"
          aria-controls="sidebar" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="2">
            <path d="M3 6h18M3 12h18M3 18h18" />
          </svg></button>
        <div class="heading-text">
          <h1 id="heading">Ballot Printing Management</h1>
          <p id="section-label">Election Operations</p>
        </div>
        <div class="header-actions"><button class="hbtn" type="button" title="Notifications" aria-label="Notifications"><svg
              viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
              <path d="M13.73 21a2 2 0 0 1-3.46 0" />
            </svg></button><button class="hbtn logout-button" type="button" id="logout" title="Logout"
            aria-label="Log out"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
              <polyline points="16 17 21 12 16 7" />
              <line x1="21" y1="12" x2="9" y2="12" />
            </svg></button></div>
      </header>
      <div class="module-content">
        <p id="page-error" role="alert" hidden></p>

<section class="panel printing-panel" style="padding:24px;max-width:900px">
<h2>Anonymous ballot printing</h2>
<?php if (getenv('COOPVOTE_ENV')==='test'): ?><p role="note"><strong>SIMULATION — synthetic records. No physical printing is verified.</strong></p><?php endif; ?>
<p class="hint">Search the vote receipt code. Ballot choices and voter identities are not displayed here.</p>
<?php if (!bp_enabled()): ?>
<p role="status">Printing is disabled. Complete printer setup and acceptance testing before enabling this feature.</p>
<?php elseif (!bp_explicit($printingOfficer, 'print_ballots') && !bp_explicit($printingOfficer, 'approve_print_replacement')): ?>
<p role="status">An explicit printing responsibility must be assigned to your officer account.</p>
<?php else: ?>
<form id="print-lookup" autocomplete="off"><label>Vote receipt code<input name="code" required maxlength="40" autocomplete="off" spellcheck="false" style="width:100%"></label><button class="primary" type="submit">Search</button></form>
<div id="print-job" hidden>
<p id="print-status" role="status"></p>
<div class="form-actions"><button data-cv-permission="print_ballots" id="authorize-print" type="button" class="primary" disabled>Print Ballot</button><button data-cv-permission="print_ballots" id="deposit-print" type="button">Confirm ballot deposited</button><button id="refresh-print" type="button">Refresh status</button></div>
<details data-cv-permission="approve_print_replacement"><summary>Replacement after physical inspection</summary>
<p>Never retry an uncertain job. Two distinct authorized officers must inspect and approve the same accounting record. Stop and isolate the printer first.</p>
<form id="print-recovery">
<label>Original ballot accounting<select name="accounting"><option value="NO_OUTPUT_CONFIRMED">Inspection confirms no paper was produced</option><option value="ORIGINAL_RECOVERED_VOID">Original recovered and marked VOID</option></select></label>
<label>Inspection record reference<input name="evidenceRef" required pattern="[A-Za-z0-9_-]{4,80}" maxlength="80" placeholder="Inspection record ID; no voter details"></label>
<label><input type="checkbox" name="printerIsolated" required> Printer isolated and pending output checked</label>
<label><input type="checkbox" name="spoolCleared" required> Spool cancelled, cleared and restart prevented</label>
<button type="submit">Record my recovery approval</button></form></details>
<details><summary>Printing audit</summary><button type="button" id="view-print-audit">Review verified audit</button><pre id="print-audit" style="white-space:pre-wrap;overflow-wrap:anywhere"></pre></details>
</div>
<?php endif; ?>
<p id="printing-message" role="status" aria-live="polite"></p>
</section></div></main></div>
<script src="../assets/js/app.js?v=20261128-permissions"></script>
<script src="../assets/js/ballot-printing.js?v=20261129-no-reconciliation"></script>
</body></html>
