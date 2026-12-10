<?php require __DIR__ . '/../includes/voter-page.php'; header('Permissions-Policy: display-capture=()'); header('Referrer-Policy: no-referrer'); ?>
<!DOCTYPE html>
<html lang="en" data-cv-theme="<?= device_theme() ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-content" />
  <title>CoopVote Receipts</title>
  <link rel="stylesheet" href="../assets/css/receipts.css?v=20260913" />
  <link rel="stylesheet" href="../assets/css/responsive.css?v=20261019-mobile-layout" />
  <style>
    @media print { body { display:none !important; } }
    body.cv-private-screen #receipt-list { visibility:hidden; }
    #receipt-print-dialog { position:fixed; inset:0; margin:auto; width:min(820px,calc(100% - 24px)); height:min(850px,calc(100dvh - 24px)); max-height:calc(100dvh - 24px); padding:0; border:1px solid var(--border); border-radius:14px; background:var(--navy2); color:var(--white); }
    #receipt-print-dialog[open] { display:flex; flex-direction:column; }
    #receipt-print-dialog::backdrop { background:#0009; backdrop-filter:blur(3px); }
    .receipt-print-heading { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:14px 18px; border-bottom:1px solid var(--border); }
    .receipt-print-heading h2 { font-size:1rem; margin:0; }
    #receipt-print-frame { flex:1; width:100%; min-height:0; border:0; background:#edf0f4; }
    #receipt-print-loading { padding:12px 18px; font-size:.85rem; }

  </style>
  <script src="../assets/js/viewport.js?v=20260911-layout1" defer></script>
  <link rel="stylesheet" href="../assets/css/themes.css?v=20260915">
  <script src="../assets/js/appearance.js?v=20261202-precinct"></script>
  <link rel="stylesheet" href="../assets/css/navigation.css?v=20261019-sidebar-first-paint" />
  <script src="../assets/js/navigation.js?v=20261128-permissions"></script>
  <script src="../assets/js/branding.js?v=20261019-sidebar-stable"></script>
  <script src="../assets/js/voter-navigation.js?v=20261019-sidebar-stable"></script>
  <link rel="stylesheet" href="../assets/css/tables.css?v=20260918-scroll-position" />
  <link rel="stylesheet" href="../assets/css/compact-ui.css?v=20261113-clean-logo" />
  <link rel="stylesheet" href="../assets/css/typography.css?v=20261130-font-size" />
</head>
<body>
  <div class="overlay" id="overlay" onclick="closeSidebar()"></div>
  <div class="toast-wrap" id="toast-wrap"></div>

  <div class="app">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-logo">
        <div class="logo-mark"><svg viewBox="0 0 24 24">
            <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5" />
          </svg></div>
        <div class="logo-text">Coop<span>Vote</span></div>
      </div>

      <div class="sidebar-section">Member</div>
      <a class="nav-item" href="dashboard.php">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="3" width="7" height="7" />
          <rect x="14" y="3" width="7" height="7" />
          <rect x="3" y="14" width="7" height="7" />
          <rect x="14" y="14" width="7" height="7" />
        </svg>
        Dashboard
      </a>
      <a class="nav-item" href="profile.php">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
          <circle cx="12" cy="7" r="4" />
        </svg>
        My Profile
      </a>

      <div class="sidebar-section">Election</div>
      <a class="nav-item" href="election.php" id="nav-election">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="4" width="18" height="18" rx="2" />
          <line x1="16" y1="2" x2="16" y2="6" />
          <line x1="8" y1="2" x2="8" y2="6" />
          <line x1="3" y1="10" x2="21" y2="10" />
        </svg>
        Active Election
      </a>
      <a class="nav-item" href="candidates.php">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
          <circle cx="9" cy="7" r="4" />
          <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
          <path d="M16 3.13a4 4 0 0 1 0 7.75" />
        </svg>
        View Candidates
      </a>
      <a class="nav-item" href="ballot.php" id="nav-ballot">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <polyline points="9 11 12 14 22 4" />
          <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
        </svg>
        Cast My Vote
      </a>

      <div class="sidebar-section">Results</div>
      <a class="nav-item" href="results.php">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="18" y1="20" x2="18" y2="10" />
          <line x1="12" y1="20" x2="12" y2="4" />
          <line x1="6" y1="20" x2="6" y2="14" />
        </svg>
        Election Results
      </a>

      <a class="nav-item active" href="receipts.php" aria-current="page"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 7h6M9 11h6M9 15h3" /></svg>My Vote Receipts</a>

      <div class="sidebar-footer">
        <div class="member-card">
          <div class="member-avatar" id="sidebar-avatar">?</div>
          <div class="member-info">
            <div class="member-name" id="sidebar-name">—</div>
            <div class="member-id" id="sidebar-id">—</div>
          </div>
        </div>
      </div>
    </aside>
    <script>CoopVoteNavigation.bootstrap(<?= $sidebarBootstrap ?>);</script>

    <!-- MAIN -->
    <div class="main">
      <header class="header">
        <button aria-label="Open the menu" class="hamburger" onclick="toggleSidebar()">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="3" y1="6" x2="21" y2="6" />
            <line x1="3" y1="12" x2="21" y2="12" />
            <line x1="3" y1="18" x2="21" y2="18" />
          </svg>
        </button>
        <div class="header-title">
          <h1>My Vote Receipts</h1>
          <p>Your voting confirmations, saved in one place</p>
        </div>
        <div class="header-actions">
          <button class="hbtn" title="Notifications">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
              <path d="M13.73 21a2 2 0 0 1-3.46 0" />
            </svg>
          </button>
          <button class="hbtn" onclick="CoopVote.logout()"
            style="border:1px solid rgba(224,92,92,.2);color:var(--danger)" title="Logout">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
              <polyline points="16 17 21 12 16 7" />
              <line x1="21" y1="12" x2="9" y2="12" />
            </svg>
          </button>
        </div>
      </header>

      
      <main class="content">
        <div class="receipt-intro">
          <p>View your receipt code and print your submitted ballot when its details are available. Printed copies contain your receipt code and choices, without your name or member ID.</p>
          <button type="button" class="receipt-button" id="refresh-receipts">Refresh</button>
        </div>
        <p class="receipt-status" id="receipt-status" role="status">Loading your receipts…</p>
        <div class="receipt-list" id="receipt-list" aria-busy="true"></div>
      </main>
    </div>
  </div>
  <dialog id="receipt-print-dialog" aria-labelledby="receipt-print-title">
    <div class="receipt-print-heading"><h2 id="receipt-print-title">Print my ballot</h2><button type="button" class="receipt-button" id="close-receipt-print" autofocus>Close</button></div>
    <p id="receipt-print-loading" role="status">Loading ballot…</p>
    <iframe id="receipt-print-frame" title="Ballot print form" referrerpolicy="no-referrer" src="about:blank"></iframe>
  </dialog>
  <script src="../assets/js/app.js?v=20261202-precinct"></script>
  <script src="../assets/js/receipts.js?v=20261201-remove-admin-print"></script>
</body>
</html>
