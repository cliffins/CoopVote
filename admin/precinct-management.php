<?php require __DIR__.'/../includes/admin-page.php'; ?>
<!DOCTYPE html>
<html lang="en" data-cv-theme="<?= device_theme() ?>">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CoopVote Precinct Management</title>
  <link rel="stylesheet" href="../assets/css/management.css?v=20261203-shared-alignment">
  <link rel="stylesheet" href="../assets/css/settings-sidebar.css?v=20260915">
  <link rel="stylesheet" href="../assets/css/themes.css?v=20261014-matching-palette">
  <script src="../assets/js/appearance.js?v=20261202-precinct"></script>
  <link rel="stylesheet" href="../assets/css/navigation.css?v=20261019-sidebar-first-paint" />
  <script src="../assets/js/navigation.js?v=20261128-permissions"></script>
  <script src="../assets/js/branding.js?v=20261019-sidebar-stable"></script>
  <script src="../assets/js/settings-sidebar.js?v=20261128-permissions"></script>
  <script src="../assets/js/voter-navigation.js?v=20261019-sidebar-stable"></script>
  <link rel="stylesheet" href="../assets/css/tables.css?v=20260918-scroll-position" />
  <link rel="stylesheet" href="../assets/css/responsive-tables.css?v=20261112-reference-layout" />
  <script src="../assets/js/responsive-tables.js?v=20261112-table-layout" defer></script>
  <link rel="stylesheet" href="../assets/css/compact-ui.css?v=20261113-clean-logo" />
  <link rel="stylesheet" href="../assets/css/typography.css?v=20261130-font-size" />
<link rel="stylesheet" href="../assets/css/precincts.css?v=20261203-alignment"></head>

<body data-management-page="precincts" data-management-role="admin">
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
          <h1 id="heading">Precinct Management</h1>
          <p id="section-label">Management</p>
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
<section class="panel precinct-intro"><div class="section-heading"><div><h2>Organize precinct voting</h2><p class="hint">Assign voters and register the browsers they will use at their precinct.</p></div><span id="mode-badge" class="precinct-badge">Loading</span></div><div class="precinct-toolbar precinct-election-toolbar"><label>Election<select id="election-select"></select></label><button id="refresh" type="button">Refresh</button><button id="policy-toggle" aria-describedby="readiness setup-note" type="button" class="primary" data-cv-permission="manage_elections">Enable precinct voting</button></div><p id="setup-note" class="hint"></p><p id="readiness" class="hint"></p></section>
<nav class="precinct-tabs" aria-label="Precinct sections"><button type="button" data-tab="precincts" aria-pressed="true">Precincts &amp; turnout</button><button type="button" data-tab="voters" data-cv-permission="manage_voters" aria-pressed="false">Assign voters</button><button type="button" data-tab="devices" aria-pressed="false">Voting browsers</button></nav>
<section id="tab-precincts" class="panel"><div class="section-heading"><div><h2>Precincts &amp; turnout</h2><p class="hint">Participation counts only; candidate choices are never shown here.</p></div><button id="add-precinct" type="button" data-cv-permission="manage_elections">Add precinct</button></div><div id="precinct-cards" class="precinct-cards"></div></section>
<section id="tab-voters" class="panel" hidden><h2>Assign voters</h2><p class="hint">Select voters, choose their precinct, then save. Assignments are specific to this election.</p><div class="precinct-toolbar precinct-filter-toolbar"><label>Search voters<input id="voter-search" type="search" placeholder="Name or member ID"></label><label>Assignment<select id="voter-filter"><option value="all">All voters</option><option value="unassigned">Unassigned only</option></select></label></div><div class="table-wrap"><table><thead><tr><th><input id="select-page" type="checkbox" aria-label="Select visible voters"></th><th>Voter</th><th>Member ID</th><th>Precinct</th><th>Participation</th></tr></thead><tbody id="voter-rows"></tbody></table></div><div class="precinct-pagination"><button id="prev" type="button">Previous</button><span id="page-label"></span><button id="next" type="button">Next</button></div><form id="assign-form" class="precinct-toolbar"><label>Assign selected voters to<select id="assign-precinct" required></select></label><button class="primary" id="assign-save" type="submit">Save assignment</button><span id="selected-count" role="status">0 selected</span></form></section>
<section id="tab-devices" class="panel" hidden><h2>Voting browsers</h2><p id="current-device" class="hint"></p><p class="hint">Open this page on the actual precinct computer to register its browser. Registration stays after logout. A new browser profile or cleared cookies requires registration again.</p><form id="register-form" class="precinct-toolbar" data-cv-permission="manage_elections"><label>Precinct<select id="device-precinct" required></select></label><label>Computer label<input id="device-label" maxlength="80" placeholder="Computer 1" required></label><button type="submit" class="primary" id="register-device">Register this browser</button></form><div class="table-wrap"><table><thead><tr><th>Computer</th><th>Precinct</th><th>Status</th><th>Action</th></tr></thead><tbody id="device-rows"></tbody></table></div><p class="hint">Keep registered computers inside the precinct and use an OS kiosk account. Browser registration does not verify physical location.</p></section>
</div></main></div>
<dialog id="precinct-dialog" aria-labelledby="precinct-dialog-title"><form id="precinct-form"><div class="dialog-heading"><div><h2 id="precinct-dialog-title">Add precinct</h2><p class="hint">Enter the precinct name and where voters should go.</p></div></div><input type="hidden" id="precinct-id"><label for="precinct-name">Precinct name<input id="precinct-name" maxlength="80" required placeholder="Precinct 1"></label><label for="precinct-location">Location<input id="precinct-location" maxlength="160" required placeholder="Cooperative hall · Room 1"></label><p class="form-error" id="dialog-error" role="alert"></p><div class="form-actions"><button type="button" id="close-dialog">Cancel</button><button type="submit" class="primary" id="save-precinct">Save precinct</button></div></form></dialog>
<dialog id="precinct-confirm" aria-labelledby="precinct-confirm-title" aria-describedby="precinct-confirm-message"><form id="precinct-confirm-form"><h2 id="precinct-confirm-title">Confirm action</h2><p id="precinct-confirm-message" class="hint"></p><p id="confirm-error" class="form-error" role="alert"></p><div class="form-actions"><button type="button" id="confirm-cancel" autofocus>Cancel</button><button type="submit" class="primary" id="confirm-submit">Confirm</button></div></form></dialog>
<div id="toast" role="status" hidden></div><script src="../assets/js/app.js?v=20261202-precinct"></script><script src="../assets/js/precincts.js?v=20261203-alignment"></script></body></html>