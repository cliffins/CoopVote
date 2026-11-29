<?php require __DIR__ . '/../includes/voter-page.php'; header('Permissions-Policy: display-capture=()'); header('Referrer-Policy: no-referrer'); ?>
<!DOCTYPE html>
<html lang="en" data-cv-theme="<?= device_theme() ?>">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-content" />
  <title>CoopVote — Cast My Vote</title>
  <style>
    *,
    *::before,
    *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0
    }

    :root {
      --navy: #0b1931;
      --navy2: #0f2040;
      --navy3: #162a52;
      --navy4: #1e3566;
      --gold: #c9a84c;
      --gold2: #e8c96a;
      --white: #ffffff;
      --muted: #7a8ba0;
      --muted2: #a8b8cc;
      --border: rgba(255, 255, 255, .08);
      --danger: #e05c5c;
      --success: #4caf82;
      --warn: #e0a030;
      --info: #4a9fd4;
      --sidebar-w: 260px;
      --header-h: 64px;
      --radius: 14px;
    }

    html,
    body {
      height: 100%;
      font-family: 'DM Sans', sans-serif;
      background: var(--navy);
      color: var(--white);
      overflow: hidden
    }

    ::-webkit-scrollbar {
      width: 5px;
      height: 5px
    }

    ::-webkit-scrollbar-track {
      background: transparent
    }

    ::-webkit-scrollbar-thumb {
      background: rgba(255, 255, 255, .12);
      border-radius: 99px
    }

    .app {
      display: flex;
      height: 100vh;
      overflow: hidden
    }

    @keyframes fadeUp {
      from {
        opacity: 0;
        transform: translateY(18px)
      }

      to {
        opacity: 1;
        transform: translateY(0)
      }
    }

    @keyframes shimmer {

      0%,
      100% {
        left: -70%
      }

      50% {
        left: 140%
      }
    }

    @keyframes pulseGreen {

      0%,
      100% {
        box-shadow: 0 0 0 0 rgba(76, 175, 130, .4)
      }

      50% {
        box-shadow: 0 0 0 6px rgba(76, 175, 130, 0)
      }
    }

    @keyframes pulseGold {

      0%,
      100% {
        box-shadow: 0 0 0 0 rgba(201, 168, 76, .4)
      }

      50% {
        box-shadow: 0 0 0 6px rgba(201, 168, 76, 0)
      }
    }

    @keyframes checkPop {
      0% {
        transform: scale(0) rotate(-10deg)
      }

      70% {
        transform: scale(1.15) rotate(3deg)
      }

      100% {
        transform: scale(1) rotate(0deg)
      }
    }

    @keyframes confettiFall {
      0% {
        transform: translateY(-20px) rotate(0deg);
        opacity: 1
      }

      100% {
        transform: translateY(120px) rotate(360deg);
        opacity: 0
      }
    }

    @keyframes spin {
      to {
        transform: rotate(360deg)
      }
    }

    @keyframes successScale {
      0% {
        transform: scale(.6) rotate(-5deg);
        opacity: 0
      }

      60% {
        transform: scale(1.1) rotate(2deg);
        opacity: 1
      }

      100% {
        transform: scale(1) rotate(0deg);
        opacity: 1
      }
    }

    /* ── SIDEBAR ── */
    .sidebar {
      width: var(--sidebar-w);
      flex-shrink: 0;
      background: var(--navy2);
      border-right: 1px solid var(--border);
      display: flex;
      flex-direction: column;
      overflow-y: auto;
      overflow-x: hidden;
      transition: transform .3s cubic-bezier(.22, 1, .36, 1);
      z-index: 200
    }

    .sidebar-logo {
      padding: 28px 22px 22px;
      display: flex;
      align-items: center;
      gap: 12px;
      border-bottom: 1px solid var(--border);
      flex-shrink: 0
    }

    .logo-mark {
      width: 40px;
      height: 40px;
      border-radius: 11px;
      flex-shrink: 0;
      background: linear-gradient(135deg, var(--gold), var(--gold2));
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 4px 16px rgba(201, 168, 76, .3);
      position: relative;
      overflow: hidden
    }

    .logo-mark::after {
      content: '';
      position: absolute;
      top: 0;
      left: -70%;
      width: 40%;
      height: 100%;
      background: rgba(255, 255, 255, .3);
      transform: skewX(-20deg);
      animation: shimmer 4s ease-in-out infinite
    }

    .logo-mark svg {
      width: 20px;
      height: 20px;
      fill: var(--navy)
    }

    .logo-text {
      font-family: 'Playfair Display', serif;
      font-size: 1.25rem;
      font-weight: 800;
      letter-spacing: .3px
    }

    .logo-text span {
      color: var(--gold)
    }

    .sidebar-section {
      padding: 20px 14px 8px;
      font-size: .68rem;
      font-weight: 700;
      letter-spacing: 1.8px;
      text-transform: uppercase;
      color: var(--muted);
      flex-shrink: 0
    }

    .nav-item {
      display: flex;
      align-items: center;
      gap: 11px;
      padding: 11px 14px;
      margin: 2px 8px;
      border-radius: 10px;
      cursor: pointer;
      font-size: .875rem;
      font-weight: 500;
      color: var(--muted2);
      transition: all .2s;
      position: relative;
      white-space: nowrap;
      text-decoration: none;
      overflow: hidden
    }

    .nav-item:hover {
      background: rgba(255, 255, 255, .06);
      color: var(--white)
    }

    .nav-item.active {
      background: rgba(201, 168, 76, .14);
      color: var(--gold);
      font-weight: 600
    }

    .nav-item.active::before {
      content: '';
      position: absolute;
      left: 0;
      top: 20%;
      bottom: 20%;
      width: 3px;
      border-radius: 0 3px 3px 0;
      background: var(--gold)
    }

    .nav-item svg {
      width: 17px;
      height: 17px;
      flex-shrink: 0;
      opacity: .7
    }

    .nav-item.active svg {
      opacity: 1
    }

    .nav-badge {
      margin-left: auto;
      font-size: .68rem;
      font-weight: 700;
      padding: 2px 7px;
      border-radius: 99px;
      color: var(--navy)
    }

    .nav-badge.green {
      background: var(--success);
      animation: pulseGreen 2s ease-in-out infinite
    }

    .nav-badge.gold {
      background: var(--gold);
      animation: pulseGold 2s ease-in-out infinite
    }

    .sidebar-footer {
      margin-top: auto;
      padding: 16px 14px;
      border-top: 1px solid var(--border);
      flex-shrink: 0
    }

    .member-card {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 12px;
      border-radius: 10px;
      background: rgba(255, 255, 255, .05);
      cursor: pointer;
      transition: background .2s
    }

    .member-card:hover {
      background: rgba(255, 255, 255, .09)
    }

    .member-avatar {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--navy4), var(--navy3));
      border: 2px solid var(--gold);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: .78rem;
      font-weight: 700;
      color: var(--gold);
      flex-shrink: 0
    }

    .member-info {
      flex: 1;
      overflow: hidden
    }

    .member-name {
      font-size: .82rem;
      font-weight: 600;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis
    }

    .member-id {
      font-size: .7rem;
      color: var(--muted);
      margin-top: 1px;
      font-family: monospace
    }

    .logout-btn {
      background: none;
      border: none;
      cursor: pointer;
      color: var(--muted);
      padding: 4px;
      border-radius: 6px;
      transition: color .2s;
      flex-shrink: 0
    }

    .logout-btn:hover {
      color: var(--danger)
    }

    /* ── MAIN ── */
    .main {
      flex: 1;
      display: flex;
      flex-direction: column;
      overflow: hidden;
      min-width: 0
    }

    .header {
      height: var(--header-h);
      flex-shrink: 0;
      background: rgba(11, 25, 49, .85);
      backdrop-filter: blur(20px);
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      padding: 0 28px;
      gap: 16px;
      z-index: 100
    }

    .hamburger {
      display: none;
      background: none;
      border: none;
      cursor: pointer;
      color: var(--muted2);
      padding: 6px;
      border-radius: 8px;
      transition: color .2s, background .2s
    }

    .hamburger:hover {
      color: var(--white);
      background: rgba(255, 255, 255, .07)
    }

    .header-title {
      flex: 1
    }

    .header-title h1 {
      font-family: 'Playfair Display', serif;
      font-size: 1.15rem;
      font-weight: 700
    }

    .header-title p {
      font-size: .75rem;
      color: var(--muted);
      margin-top: 1px
    }

    .header-actions {
      display: flex;
      align-items: center;
      gap: 10px
    }

    .hbtn {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 38px;
      height: 38px;
      border-radius: 10px;
      border: none;
      background: rgba(255, 255, 255, .06);
      color: var(--muted2);
      cursor: pointer;
      transition: all .2s
    }

    .hbtn:hover {
      background: rgba(255, 255, 255, .12);
      color: var(--white)
    }

    .hbtn svg {
      width: 18px;
      height: 18px
    }

    /* ── CONTENT ── */
    .content {
      flex: 1;
      overflow-y: auto;
      padding: 28px;
      display: flex;
      flex-direction: column;
      gap: 20px
    }

    /* ── EMPTY / BLOCKED STATES ── */
    .page-state {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 14px;
      text-align: center;
      color: var(--muted);
      padding: 72px 20px;
      background: var(--navy2);
      border: 1px solid var(--border);
      border-radius: 20px;
      animation: fadeUp .5s cubic-bezier(.22, 1, .36, 1) both;
      flex: 1
    }

    .page-state svg {
      width: 52px;
      height: 52px;
      opacity: .25
    }

    .page-state h2 {
      font-family: 'Playfair Display', serif;
      font-size: 1.2rem;
      font-weight: 700;
      color: var(--muted2)
    }

    .page-state p {
      font-size: .84rem;
      line-height: 1.7;
      max-width: 360px
    }

    .page-state a,
    .page-state button {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 10px 20px;
      border-radius: 10px;
      font-family: 'DM Sans', sans-serif;
      font-size: .85rem;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      margin-top: 4px;
      transition: all .2s;
      border: none
    }

    .page-state .btn-primary {
      background: linear-gradient(135deg, var(--gold), var(--gold2));
      color: var(--navy);
      box-shadow: 0 4px 16px rgba(201, 168, 76, .25)
    }

    .page-state .btn-primary:hover {
      filter: brightness(1.08)
    }

    .page-state .btn-ghost {
      background: rgba(255, 255, 255, .06);
      color: var(--muted2);
      border: 1px solid var(--border) !important
    }

    .page-state .btn-ghost:hover {
      border-color: var(--gold) !important;
      color: var(--gold)
    }

    /* ── PROGRESS STEPPER ── */
    .stepper {
      display: flex;
      align-items: center;
      gap: 0;
      background: var(--navy2);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 16px 24px;
      animation: fadeUp .5s cubic-bezier(.22, 1, .36, 1) both;
      overflow-x: auto
    }

    .step {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-shrink: 0
    }

    .step-num {
      width: 28px;
      height: 28px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: .75rem;
      font-weight: 700;
      flex-shrink: 0;
      transition: all .3s
    }

    .step-num.done {
      background: var(--success);
      color: #fff
    }

    .step-num.active {
      background: var(--gold);
      color: var(--navy)
    }

    .step-num.upcoming {
      background: rgba(255, 255, 255, .08);
      color: var(--muted);
      border: 1px solid var(--border)
    }

    .step-label {
      font-size: .78rem;
      font-weight: 600;
      white-space: nowrap;
      transition: color .3s
    }

    .step-label.done {
      color: var(--success)
    }

    .step-label.active {
      color: var(--gold)
    }

    .step-label.upcoming {
      color: var(--muted)
    }

    .step-line {
      flex: 1;
      min-width: 20px;
      height: 1px;
      background: var(--border);
      margin: 0 8px;
      flex-shrink: 0
    }

    .step-line.done {
      background: var(--success)
    }

    /* ── BALLOT LAYOUT ── */
    .ballot-wrap {
      display: grid;
      grid-template-columns: 1fr 280px;
      gap: 16px;
      animation: fadeUp .5s .08s cubic-bezier(.22, 1, .36, 1) both
    }

    /* ── POSITION SECTION ── */
    .pos-section {
      background: var(--navy2);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      overflow: hidden;
      margin-bottom: 16px
    }

    .pos-section:last-child {
      margin-bottom: 0
    }

    .pos-head {
      padding: 16px 20px;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      gap: 12px
    }

    .pos-color-bar {
      width: 4px;
      height: 36px;
      border-radius: 99px;
      flex-shrink: 0
    }

    .pos-head-info {
      flex: 1
    }

    .pos-head-title {
      font-size: .95rem;
      font-weight: 700
    }

    .pos-head-sub {
      font-size: .74rem;
      color: var(--muted);
      margin-top: 2px
    }

    .pos-required {
      font-size: .7rem;
      font-weight: 700;
      padding: 3px 8px;
      border-radius: 6px;
      background: rgba(224, 160, 48, .12);
      color: var(--warn);
      border: 1px solid rgba(224, 160, 48, .2);
      white-space: nowrap
    }

    /* A position nobody is standing for: not required, and said plainly. */
    .pos-optional {
      font-size: .7rem;
      font-weight: 700;
      padding: 3px 8px;
      border-radius: 6px;
      background: rgba(255, 255, 255, .06);
      color: var(--muted);
      border: 1px solid var(--border);
      white-space: nowrap
    }

    .no-cands {
      padding: 18px 16px;
      font-size: .83rem;
      line-height: 1.6;
      color: var(--muted);
      text-align: center;
      border: 1px dashed var(--border);
      border-radius: 10px;
      background: rgba(255, 255, 255, .02)
    }

    .pos-selected-badge {
      font-size: .7rem;
      font-weight: 700;
      padding: 3px 8px;
      border-radius: 6px;
      background: rgba(76, 175, 130, .12);
      color: var(--success);
      border: 1px solid rgba(76, 175, 130, .2);
      white-space: nowrap
    }

    /* candidate choices */
    .cand-choices {
      display: flex;
      flex-direction: column;
      gap: 0
    }

    .cand-choice {
      width: 100%;
      border: 0;
      background: transparent;
      color: inherit;
      font: inherit;
      text-align: left;
      display: flex;
      align-items: center;
      gap: 14px;
      padding: 14px 20px;
      border-bottom: 1px solid rgba(255, 255, 255, .04);
      cursor: pointer;
      transition: background .18s;
      position: relative;
      user-select: none
    }

    .cand-choice:last-child {
      border-bottom: none
    }

    .cand-choice:hover {
      background: rgba(255, 255, 255, .04)
    }

    .cand-choice.selected {
      background: rgba(201, 168, 76, .06)
    }

    .cand-radio {
      width: 20px;
      height: 20px;
      border-radius: 50%;
      border: 2px solid var(--border);
      flex-shrink: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all .2s
    }

    .cand-choice.selected .cand-radio {
      border-color: var(--gold);
      background: var(--gold)
    }

    .cand-radio-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: var(--navy);
      opacity: 0;
      transition: opacity .18s
    }

    .cand-choice.selected .cand-radio-dot {
      opacity: 1
    }

    .choice-av {
      width: 42px;
      height: 42px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: .8rem;
      font-weight: 700;
      flex-shrink: 0;
      overflow: hidden
    }

    .choice-av img {
      width: 100%;
      height: 100%;
      object-fit: cover
    }

    .choice-info {
      flex: 1;
      min-width: 0
    }

    .choice-name {
      font-size: .9rem;
      font-weight: 600;
      margin-bottom: 2px
    }

    .choice-occ {
      font-size: .74rem;
      color: var(--muted)
    }

    .choice-selected-icon {
      width: 22px;
      height: 22px;
      border-radius: 50%;
      background: var(--gold);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      opacity: 0;
      transform: scale(0);
      transition: all .25s
    }

    .cand-choice.selected .choice-selected-icon {
      opacity: 1;
      transform: scale(1);
      animation: checkPop .3s cubic-bezier(.22, 1, .36, 1) both
    }

    .choice-selected-icon svg {
      width: 12px;
      height: 12px;
      color: var(--navy)
    }

    /* ── REVIEW PANEL ── */
    .review-panel {
      background: var(--navy2);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      overflow: hidden;
      position: sticky;
      top: 0
    }

    .review-head {
      padding: 15px 18px;
      border-bottom: 1px solid var(--border)
    }

    .review-title {
      font-size: .88rem;
      font-weight: 700
    }

    .review-sub {
      font-size: .72rem;
      color: var(--muted);
      margin-top: 2px
    }

    .review-list {
      padding: 8px 0
    }

    .review-row {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 9px 16px;
      border-bottom: 1px solid rgba(255, 255, 255, .04)
    }

    .review-row:last-child {
      border-bottom: none
    }

    .review-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      flex-shrink: 0
    }

    .review-pos {
      font-size: .72rem;
      color: var(--muted);
      flex: 1;
      min-width: 0;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis
    }

    .review-sel {
      font-size: .76rem;
      font-weight: 600;
      white-space: nowrap;
      color: var(--muted2);
      max-width: 110px;
      overflow: hidden;
      text-overflow: ellipsis
    }

    .review-sel.empty {
      color: rgba(255, 255, 255, .2);
      font-style: italic;
      font-weight: 400
    }

    .review-foot {
      padding: 14px 16px;
      border-top: 1px solid var(--border)
    }

    .review-progress {
      margin-bottom: 10px
    }

    .review-prog-label {
      display: flex;
      justify-content: space-between;
      font-size: .72rem;
      margin-bottom: 5px
    }

    .review-prog-label span:first-child {
      color: var(--muted)
    }

    .review-prog-label span:last-child {
      color: var(--gold);
      font-weight: 600
    }

    .review-track {
      height: 5px;
      border-radius: 99px;
      background: rgba(255, 255, 255, .07);
      overflow: hidden
    }

    .review-fill {
      height: 100%;
      border-radius: 99px;
      background: linear-gradient(90deg, var(--gold), var(--gold2));
      transition: width .4s cubic-bezier(.22, 1, .36, 1)
    }

    .btn-submit {
      width: 100%;
      padding: 12px;
      border: none;
      border-radius: 10px;
      background: linear-gradient(135deg, var(--gold), var(--gold2));
      color: var(--navy);
      font-family: 'DM Sans', sans-serif;
      font-size: .9rem;
      font-weight: 700;
      cursor: pointer;
      transition: all .2s;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 7px;
      box-shadow: 0 4px 16px rgba(201, 168, 76, .3)
    }

    .btn-submit:hover:not(:disabled) {
      filter: brightness(1.08);
      transform: translateY(-1px)
    }

    .btn-submit:disabled {
      opacity: .45;
      cursor: not-allowed;
      transform: none;
      filter: none
    }

    .btn-submit svg {
      width: 16px;
      height: 16px
    }

    .submit-note {
      font-size: .7rem;
      color: var(--muted);
      text-align: center;
      margin-top: 8px;
      line-height: 1.5
    }

    /* ── CONFIRMATION MODAL ── */
    .modal-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, .7);
      backdrop-filter: blur(8px);
      z-index: 500;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 16px;
      opacity: 0;
      pointer-events: none;
      transition: opacity .25s
    }

    .modal-backdrop.show {
      opacity: 1;
      pointer-events: all
    }

    .modal {
      background: var(--navy2);
      border: 1px solid var(--border);
      border-radius: 20px;
      width: 100%;
      max-width: 480px;
      box-shadow: 0 32px 80px rgba(0, 0, 0, .65);
      transform: translateY(24px) scale(.97);
      transition: transform .3s cubic-bezier(.22, 1, .36, 1), opacity .25s;
      opacity: 0;
      overflow: hidden
    }

    .modal-backdrop.show .modal {
      transform: translateY(0) scale(1);
      opacity: 1
    }

    .modal-head {
      padding: 20px 24px 16px;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between
    }

    .modal-title {
      font-family: 'Playfair Display', serif;
      font-size: 1rem;
      font-weight: 700
    }

    .modal-close {
      width: 28px;
      height: 28px;
      border-radius: 8px;
      border: none;
      background: rgba(255, 255, 255, .07);
      color: var(--muted2);
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all .2s
    }

    .modal-close:hover {
      background: rgba(224, 92, 92, .2);
      color: var(--danger)
    }

    .modal-body {
      padding: 20px 24px
    }

    .confirm-list {
      display: flex;
      flex-direction: column;
      gap: 10px;
      margin-bottom: 18px
    }

    .confirm-row {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 11px 14px;
      background: rgba(255, 255, 255, .04);
      border-radius: 10px;
      border: 1px solid var(--border)
    }

    .confirm-av {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: .72rem;
      font-weight: 700;
      flex-shrink: 0
    }

    .confirm-info {
      flex: 1;
      min-width: 0
    }

    .confirm-name {
      font-size: .86rem;
      font-weight: 600;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis
    }

    .confirm-pos {
      font-size: .72rem;
      margin-top: 2px
    }

    .warning-box {
      background: rgba(224, 160, 48, .08);
      border: 1px solid rgba(224, 160, 48, .2);
      border-radius: 10px;
      padding: 12px 14px;
      display: flex;
      gap: 10px;
      margin-bottom: 14px
    }

    .warning-box svg {
      width: 16px;
      height: 16px;
      color: var(--warn);
      flex-shrink: 0;
      margin-top: 1px
    }

    .warning-box p {
      font-size: .78rem;
      color: rgba(224, 160, 48, .85);
      line-height: 1.55
    }

    .modal-foot {
      padding: 14px 24px 20px;
      display: flex;
      gap: 10px;
      border-top: 1px solid var(--border)
    }

    .btn-cancel {
      background: rgba(255, 255, 255, .06);
      color: var(--muted2);
      border: 1px solid var(--border);
      padding: 10px 18px;
      border-radius: 10px;
      font-family: 'DM Sans', sans-serif;
      font-size: .85rem;
      font-weight: 600;
      cursor: pointer;
      transition: all .2s;
      flex: 1
    }

    .btn-cancel:hover {
      background: rgba(255, 255, 255, .1)
    }

    .btn-confirm {
      background: linear-gradient(135deg, var(--gold), var(--gold2));
      color: var(--navy);
      padding: 10px 18px;
      border-radius: 10px;
      font-family: 'DM Sans', sans-serif;
      font-size: .85rem;
      font-weight: 700;
      cursor: pointer;
      transition: all .2s;
      border: none;
      flex: 2;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 7px;
      box-shadow: 0 4px 14px rgba(201, 168, 76, .25)
    }

    .btn-confirm:hover:not(:disabled) {
      filter: brightness(1.08)
    }

    .btn-confirm:disabled {
      opacity: .6;
      cursor: not-allowed
    }

    .btn-confirm svg {
      width: 14px;
      height: 14px
    }

    .spinner {
      width: 14px;
      height: 14px;
      border: 2px solid rgba(0, 0, 0, .2);
      border-top-color: var(--navy);
      border-radius: 50%;
      animation: spin .7s linear infinite
    }

    /* ── SUCCESS SCREEN ── */
    .success-screen {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 0;
      text-align: center;
      padding: 48px 32px;
      background: var(--navy2);
      border: 1px solid rgba(76, 175, 130, .2);
      border-radius: 20px;
      animation: fadeUp .5s cubic-bezier(.22, 1, .36, 1) both;
      position: relative;
      overflow: hidden
    }

    .success-screen::before {
      content: '';
      position: absolute;
      top: -60px;
      left: 50%;
      transform: translateX(-50%);
      width: 240px;
      height: 240px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(76, 175, 130, .12), transparent 70%);
      pointer-events: none
    }

    .success-icon {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      background: rgba(76, 175, 130, .15);
      border: 2px solid rgba(76, 175, 130, .3);
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 22px;
      animation: successScale .5s .1s cubic-bezier(.22, 1, .36, 1) both
    }

    .success-icon svg {
      width: 36px;
      height: 36px;
      color: var(--success)
    }

    .success-title {
      font-family: 'Playfair Display', serif;
      font-size: 1.6rem;
      font-weight: 800;
      margin-bottom: 10px;
      color: var(--success)
    }

    .success-msg {
      font-size: .88rem;
      color: var(--muted2);
      line-height: 1.75;
      max-width: 380px;
      margin-bottom: 24px
    }

    .success-receipt {
      background: rgba(255, 255, 255, .04);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 14px 20px;
      width: 100%;
      max-width: 360px;
      margin-bottom: 26px;
      text-align: left
    }

    .receipt-row {
      display: flex;
      justify-content: space-between;
      font-size: .8rem;
      padding: 5px 0;
      border-bottom: 1px solid rgba(255, 255, 255, .04)
    }

    .receipt-row:last-child {
      border-bottom: none
    }

    .receipt-label {
      color: var(--muted)
    }

    .receipt-val {
      font-weight: 600;
      color: var(--muted2);
      text-align: right
    }

    .receipt-val.green {
      color: var(--success)
    }

    .success-actions {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      justify-content: center
    }

    .success-actions a,
    .success-actions button {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 11px 22px;
      border-radius: 11px;
      font-family: 'DM Sans', sans-serif;
      font-size: .86rem;
      font-weight: 600;
      cursor: pointer;
      transition: all .2s;
      text-decoration: none;
      border: none
    }

    .btn-dash {
      background: linear-gradient(135deg, var(--gold), var(--gold2));
      color: var(--navy);
      box-shadow: 0 4px 14px rgba(201, 168, 76, .25)
    }

    .btn-dash:hover {
      filter: brightness(1.08)
    }

    .btn-results {
      background: rgba(255, 255, 255, .07);
      color: var(--muted2);
      border: 1px solid var(--border) !important
    }

    .btn-results:hover {
      border-color: var(--gold) !important;
      color: var(--gold)
    }

    /* confetti */
    .confetti-wrap {
      position: absolute;
      inset: 0;
      pointer-events: none;
      overflow: hidden
    }

    .confetti-piece {
      position: absolute;
      width: 8px;
      height: 8px;
      top: 0;
      animation: confettiFall 1.8s ease-in both
    }

    /* ── OVERLAY ── */
    .overlay {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, .6);
      z-index: 150;
      backdrop-filter: blur(4px)
    }

    /* ── RESPONSIVE ── */
    @media(max-width:900px) {
      .ballot-wrap {
        grid-template-columns: 1fr
      }
    }

    @media(max-width:768px) {
      .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        bottom: 0;
        transform: translateX(-100%);
        box-shadow: 8px 0 40px rgba(0, 0, 0, .5)
      }

      .sidebar.open {
        transform: translateX(0)
      }

      .overlay {
        display: block;
        pointer-events: none;
        opacity: 0;
        transition: opacity .3s
      }

      .overlay.show {
        pointer-events: all;
        opacity: 1
      }

      .hamburger {
        display: flex
      }

      .content {
        padding: 16px
      }

      .header {
        padding: 0 16px
      }

      .stepper {
        padding: 14px 16px
      }

      .step-label {
        display: none
      }
    }

    @media(max-width:480px) {
      .success-screen {
        padding: 36px 20px
      }

      .success-title {
        font-size: 1.3rem
      }
    }

    /* ── Layout fix ──────────────────────────────────────────
       .content is a flex column, and flex items shrink by default.
       Once the page grew taller than the viewport every section was
       squashed, and any card with overflow:hidden clipped its own
       text (the welcome hero showed the name but hid the meta line).
       Sections keep their natural height; .content already scrolls. */
    .content>* {
      flex-shrink: 0;
    }

    /* ── Empty-state action icons ────────────────────────────
       The illustration rule above (.page-empty svg and friends) also
       matches the icon inside the empty state's button, and a rule
       beats the svg's own width/height attributes. Keep those icons
       button-sized so the call to action matches every other button. */
    .page-empty a svg,
    .page-empty button svg,
    .empty-section a svg,
    .empty-section button svg,
    .page-state a svg,
    .page-state button svg,
    .hero-empty a svg,
    .hero-empty button svg {
      width: 14px;
      height: 14px;
      opacity: 1;
    }
  </style>
  <link rel="stylesheet" href="../assets/css/responsive.css?v=20261019-mobile-layout" />
  <link rel="stylesheet" href="../assets/css/ballot-layout.css?v=20261123-drawer" />
  <script src="../assets/js/viewport.js?v=20260911-layout1" defer></script>
  <link rel="stylesheet" href="../assets/css/themes.css?v=20260915">
  <script src="../assets/js/appearance.js?v=20261128-permissions"></script>
  <link rel="stylesheet" href="../assets/css/navigation.css?v=20261019-sidebar-first-paint" />
  <script src="../assets/js/navigation.js?v=20261128-permissions"></script>
  <script src="../assets/js/branding.js?v=20261019-sidebar-stable"></script>
  <script src="../assets/js/voter-navigation.js?v=20261019-sidebar-stable"></script>
  <link rel="stylesheet" href="../assets/css/tables.css?v=20260918-scroll-position" />
  <link rel="stylesheet" href="../assets/css/compact-ui.css?v=20261113-clean-logo" />
  <link rel="stylesheet" href="../assets/css/typography.css?v=20261123-dm-sans" />
<style>@media print { body { display:none !important; } }
body.cv-private-screen #main-content { visibility:hidden; }</style>
<script>
// Mitigation only: operating-system screenshots and external cameras remain possible.
document.addEventListener('keydown', e => { if ((e.ctrlKey || e.metaKey) && ['p','s'].includes(e.key.toLowerCase())) e.preventDefault(); });
document.addEventListener('visibilitychange', () => document.body.classList.toggle('cv-private-screen', document.hidden));
window.addEventListener('pageshow', e => { if(e.persisted) location.reload(); });
</script></head>

<body class="cv-ballot-page">
  <div class="overlay" id="overlay" onclick="closeSidebar()"></div>

  <!-- CONFIRM VOTE MODAL -->
  <div class="modal-backdrop" id="confirm-modal">
    <div class="modal">
      <div class="modal-head">
        <div class="modal-title">Confirm Your Ballot</div>
        <button aria-label="Close" class="modal-close" onclick="closeModal()">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="18" y1="6" x2="6" y2="18" />
            <line x1="6" y1="6" x2="18" y2="18" />
          </svg>
        </button>
      </div>
      <div class="modal-body">
        <div class="warning-box">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
            <line x1="12" y1="9" x2="12" y2="13" />
            <line x1="12" y1="17" x2="12.01" y2="17" />
          </svg>
          <p>Once submitted, your vote <strong>cannot be changed or retracted</strong>. Please review your choices
            carefully before confirming.</p>
        </div>
        <div class="confirm-list" id="confirm-list"></div>
      </div>
      <div class="modal-foot">
        <button class="btn-cancel" onclick="closeModal()">Go Back</button>
        <button class="btn-confirm" id="confirm-btn" onclick="submitVote()">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="20 6 9 17 4 12" />
          </svg>
          Submit My Vote
        </button>
      </div>
    </div>
  </div>

  <div class="app">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar" inert aria-hidden="true">
      <div class="sidebar-logo">
        <div class="logo-mark"><svg viewBox="0 0 24 24">
            <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5" />
          </svg></div>
        <div class="logo-text">Coop<span>Vote</span></div>
        <button type="button" class="ballot-menu-close" onclick="closeSidebar()" aria-label="Close the menu" title="Close the menu">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 6 12 12M6 18 18 6" /></svg>
        </button>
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
      <a class="nav-item active" href="ballot.php">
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

      <a class="nav-item" href="receipts.php">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 7h6M9 11h6M9 15h3" /></svg>
        My Vote Receipts
      </a>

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
        <button type="button" aria-label="Open the menu" aria-controls="sidebar" aria-expanded="false" class="hamburger" onclick="toggleSidebar()">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <line x1="3" y1="6" x2="21" y2="6" />
            <line x1="3" y1="12" x2="21" y2="12" />
            <line x1="3" y1="18" x2="21" y2="18" />
          </svg>
        </button>
        <div class="header-title">
          <h1>Cast My Vote</h1>
          <p id="header-sub">Select one candidate per position</p>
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

      <div class="content" id="main-content">
        <!-- populated by renderPage() -->
      </div>
    </div>
  </div>

  <script src="../assets/js/validation.js?v=20260911-required2"></script>
  <script src="../assets/js/app.js?v=20261128-permissions"></script>
  <script>
    /* ─────────────────────────────────────────
       STATE
    ───────────────────────────────────────── */
    let ballotData = null;
    let selections = {};   // { positionName: candidateId | null (explicit abstention) }
    let memberData = null;
    let submitting = false;

    const POS_COLORS = ['#c9a84c', '#4a9fd4', '#4caf82', '#9b7fd4', '#e0a030', '#e05c5c'];
    const AV = [
      { bg: '#1e2d5a', fg: '#7ca4e8' }, { bg: '#1a3a2e', fg: '#5dc99a' },
      { bg: '#3a1e1e', fg: '#e87c7c' }, { bg: '#3a2e10', fg: '#d4a84c' },
      { bg: '#2a1e3a', fg: '#b07cd4' }, { bg: '#1a2e3a', fg: '#5cb8d4' },
    ];
    const POS_ORDER = ['President', 'Vice President', 'Secretary', 'Treasurer', 'Auditor', 'Director'];

    /* ─────────────────────────────────────────
       SIDEBAR
    ───────────────────────────────────────── */
    function setSidebarOpen(open) {
      const sidebar = document.getElementById('sidebar');
      const menu = document.querySelector('.hamburger');
      sidebar.classList.toggle('open', open);
      sidebar.inert = !open;
      sidebar.setAttribute('aria-hidden', String(!open));
      document.getElementById('overlay').classList.toggle('show', open);
      menu.setAttribute('aria-expanded', String(open));
      menu.setAttribute('aria-label', open ? 'Close the menu' : 'Open the menu');
      if (open) sidebar.querySelector('a[href]')?.focus();
      else menu.focus();
    }
    function toggleSidebar() { setSidebarOpen(!document.getElementById('sidebar').classList.contains('open')); }
    function closeSidebar() { setSidebarOpen(false); }
    window.addEventListener('keydown', event => {
      if (event.key === 'Escape' && document.getElementById('sidebar').classList.contains('open')) closeSidebar();
    });

    /* ─────────────────────────────────────────
       HELPERS
    ───────────────────────────────────────── */
    function initials(first, last) { return ((first?.[0] || '') + (last?.[0] || '')).toUpperCase() || '?' }
    function avStyle(id) { return AV[(id || 0) % AV.length] }
    function posColor(pos) {
      const known = ['President', 'Vice President', 'Secretary', 'Treasurer', 'Auditor', 'Director'];
      const idx = known.indexOf(pos);
      return POS_COLORS[idx >= 0 ? idx : Math.abs((pos || '').split('').reduce((a, c) => a + c.charCodeAt(0), 0)) % POS_COLORS.length];
    }
    function sortPositions(positions) {
      return [...positions].sort((a, b) => {
        const ia = POS_ORDER.indexOf(a.name), ib = POS_ORDER.indexOf(b.name);
        if (ia === -1 && ib === -1) return a.name.localeCompare(b.name);
        if (ia === -1) return 1; if (ib === -1) return -1;
        return ia - ib;
      });
    }

    /* ─────────────────────────────────────────
       LOAD BALLOT DATA
       ─────────────────────────────────────────
       Replace with real API:
       fetch('/api/voter/ballot')
         .then(r => r.json())
         .then(data => initBallot(data))
         .catch(() => initBallot(null));
    
       Expected shape:
       {
         member: { name, memberId, hasVoted },
         election: null | {
           id, title, startDate, endDate, active
         },
         positions: [
           {
             name,
             candidates: [
               { id, first, last, occ, photoUrl }
             ]
           }
         ]
       }
    ───────────────────────────────────────── */
    function loadBallot() {
      CoopVote.api('voter/ballot')
        .then(data => initBallot(data))
        .catch(err => {
          initBallot(null);
          CoopVote.toast(err.message || 'Could not load data from the server.', 'error');
        });
    }

    function initBallot(data) {
      ballotData = data;
      memberData = data?.member || null;
      selections = {};

      /* sidebar */
      const name = memberData?.name || '—';
      const mid = memberData?.memberId || '—';
      const init = (name.split(' ').map(w => w[0]).join('').substring(0, 2) || '?').toUpperCase();
      if (CoopVote.user) CoopVote.applyIdentity(CoopVote.user);
      const sn = document.getElementById('sidebar-name'); if (sn) sn.textContent = name;
      const si = document.getElementById('sidebar-id'); if (si) si.textContent = mid;

      renderPage();
    }

    /* ─────────────────────────────────────────
       RENDER PAGE
    ───────────────────────────────────────── */
    function renderPage() {
      const c = document.getElementById('main-content');
      const election = ballotData?.election || null;
      const positions = ballotData?.positions || [];
      const hasVoted = memberData?.hasVoted || false;

      /* no election */
      if (!election) {
        c.innerHTML = `<div class="page-state">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
      <h2>No Active Election</h2>
      <p>There is no election currently open for voting. You will be notified when voting begins.</p>
      <a href="dashboard.php" class="btn-ghost">← Back to Dashboard</a>
    </div>`;
        return;
      }

      /* already voted */
      if (hasVoted) {
        renderAlreadyVoted(election);
        return;
      }

      /* no positions */
      if (positions.length === 0) {
        c.innerHTML = `<div class="page-state">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      <h2>Ballot Not Ready</h2>
      <p>Positions and candidates have not been configured yet. Please check back later.</p>
      <a href="dashboard.php" class="btn-ghost">← Back to Dashboard</a>
    </div>`;
        return;
      }

      /* update header subtitle */
      const hs = document.getElementById('header-sub');
      if (hs) hs.textContent = election.title;

      /* sorted positions */
      const sorted = sortPositions(positions);

      /* progress stepper */
      const stepperHTML = `<div class="stepper" id="stepper">
    ${sorted.map((p, i) => `
      ${i > 0 ? '<div class="step-line" id="sl-' + i + '"></div>' : ''}
      <div class="step">
        <div class="step-num ${i === 0 ? 'active' : 'upcoming'}" id="sn-${i}">${i + 1}</div>
        <div class="step-label ${i === 0 ? 'active' : 'upcoming'}" id="sl-label-${i}">${esc(p.name)}</div>
      </div>`).join('')}
  </div>`;

      /* ballot sections */
      const sectionsHTML = sorted.map((pos, pi) => {
        const col = posColor(pos.name);
        const hasCands = (pos.candidates || []).length > 0;
        const candsHTML = (pos.candidates || []).map(c => {
          const { bg, fg } = avStyle(c.id || 0);
          const avHTML = c.photoUrl
            ? `<div class="choice-av" style="background:${bg}"><img src="${esc(c.photoUrl)}" alt="${esc(c.first)}"/></div>`
            : `<div class="choice-av" style="background:${bg};color:${fg}">${initials(c.first, c.last)}</div>`;
          return `<button type="button" class="cand-choice" aria-pressed="false" id="choice-${pi}-${c.id}" onclick="selectCandidate(this.dataset.pos,${c.id},${pi})" data-pos="${esc(pos.name)}">
        <div class="cand-radio"><div class="cand-radio-dot"></div></div>
        ${avHTML}
        <div class="choice-info">
          <div class="choice-name">${esc(c.first)} ${esc(c.last)}</div>
          <div class="choice-occ">${esc(c.occ || '—')}</div>
        </div>
        <div class="choice-selected-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
      </button>`;
        }).join('');

        return `<div class="pos-section" id="pos-section-${pi}">
      <div class="pos-head">
        <div class="pos-color-bar" style="background:${col}"></div>
        <div class="pos-head-info">
          <div class="pos-head-title" style="color:${col}">${esc(pos.name)}</div>
          <div class="pos-head-sub">${hasCands ? `${(pos.candidates || []).length} candidate${(pos.candidates || []).length !== 1 ? 's' : ''} · Select one or abstain` : 'No candidates standing'}</div>
        </div>
        <div id="pos-badge-${pi}" class="${hasCands ? 'pos-required' : 'pos-optional'}">${hasCands ? 'Required' : 'No candidates'}</div>
      </div>
      ${hasCands
            ? `<div class="cand-choices">${candsHTML}
              <button type="button" class="cand-choice" id="choice-${pi}-null" aria-pressed="false" onclick="selectCandidate(this.dataset.pos,null,${pi})" data-pos="${esc(pos.name)}">
                <div class="cand-radio"><div class="cand-radio-dot"></div></div>
                <div class="choice-info"><div class="choice-name">Abstain</div><div class="choice-occ">I choose not to vote for any candidate in this position.</div></div>
              </button>
            </div>`
            : `<div class="cand-choices"><div class="no-cands">
             Nobody is standing for this position, so there is nothing to choose.
             It will be left blank on your ballot.
           </div></div>`}
    </div>`;
      }).join('');

      /* review panel */
      const reviewRowsHTML = sorted.map((p, i) => {
        const col = posColor(p.name);
        /* Positions with nobody standing would sit on "Not selected" for ever,
           so show why they are blank instead of implying work left to do. */
        const empty = (p.candidates || []).length === 0;
        return `<div class="review-row">
      <div class="review-dot" style="background:${col}"></div>
      <div class="review-pos">${esc(p.name)}</div>
      <div class="review-sel empty" id="rv-${i}">${empty ? 'No candidates' : 'Not selected'}</div>
    </div>`;
      }).join('');

      c.innerHTML = `
    ${stepperHTML}
    <div class="ballot-wrap">
      <div id="ballot-sections" role="region" aria-label="Candidates by position" tabindex="0">${sectionsHTML}</div>
      <div class="review-panel">
        <div class="review-head">
          <div class="review-heading">
            <div>
              <div class="review-title">Your Selections</div>
              <div class="review-sub" id="rv-sub" aria-live="polite">0 of ${votablePositions(sorted).length} positions selected</div>
            </div>
            <button class="review-toggle" type="button" aria-expanded="false" aria-controls="review-list" onclick="toggleReview(this)">Show selections</button>
          </div>
        </div>
        <div class="review-list" id="review-list" role="region" aria-label="Selected candidates" tabindex="0">${reviewRowsHTML}</div>
        <div class="review-foot">
          <div class="review-progress">
            <div class="review-prog-label">
              <span>Progress</span>
              <span id="rv-pct">0%</span>
            </div>
            <div class="review-track"><div class="review-fill" id="rv-fill" style="width:0%"></div></div>
          </div>
          <button class="btn-submit" id="btn-submit" onclick="openConfirm()" disabled>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
            Submit My Vote
          </button>
          <div class="submit-note">Choose a candidate or abstain for each of the ${votablePositions(sorted).length} positions to enable submission.</div>
        </div>
      </div>
    </div>`;
    }

    function toggleReview(button) {
      const panel = button.closest('.review-panel');
      if (!panel) return;
      const expanded = button.getAttribute('aria-expanded') !== 'true';
      panel.classList.toggle('review-expanded', expanded);
      button.setAttribute('aria-expanded', String(expanded));
      button.textContent = expanded ? 'Hide selections' : 'Show selections';
    }

    /* ─────────────────────────────────────────
       ALREADY VOTED SCREEN
    ───────────────────────────────────────── */
    function renderAlreadyVoted(election) {
      const c = document.getElementById('main-content');
      c.innerHTML = `<div class="page-state">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><polyline points="20 6 9 17 4 12"/></svg>
    <h2 style="color:var(--success)">Vote Already Submitted</h2>
    <p>You have already cast your vote for <strong>${esc(election.title || 'this election')}</strong>. Your vote has been securely recorded and cannot be changed.</p>
    <p>Please wait for the admin to publish the election results.</p>
    <a href="receipts.php" class="btn-primary">View My Receipt</a>
    <a href="dashboard.php" class="btn-ghost" style="border:1px solid var(--border)">Back to Dashboard</a>
  </div>`;
    }

    /* ─────────────────────────────────────────
       SELECT CANDIDATE
    ───────────────────────────────────────── */
    function selectCandidate(posName, candId, posIdx) {
      const positions = sortPositions(ballotData?.positions || []);
      const pos = positions[posIdx];
      if (!pos || pos.name !== posName || (candId !== null && !pos.candidates?.some(c => c.id === candId))) return;

      /* deselect previous in same position */
      const prev = selections[posName];
      if (prev !== undefined) {
        const prevEl = document.getElementById(`choice-${posIdx}-${prev}`);
        if (prevEl) { prevEl.classList.remove('selected'); prevEl.setAttribute('aria-pressed', 'false'); }
      }

      /* select new */
      selections[posName] = candId;
      const el = document.getElementById(`choice-${posIdx}-${candId}`);
      if (el) { el.classList.add('selected'); el.setAttribute('aria-pressed', 'true'); }

      /* update pos badge */
      const badge = document.getElementById(`pos-badge-${posIdx}`);
      const cand = pos.candidates?.find(c => c.id === candId);
      if (badge) {
        badge.textContent = cand ? `✓ ${cand.first} ${cand.last.split(' ')[0]}` : '✓ Abstain';
        badge.className = 'pos-selected-badge';
      }

      /* update review panel */
      const rvEl = document.getElementById(`rv-${posIdx}`);
      if (rvEl) {
        rvEl.textContent = cand ? `${cand.first} ${cand.last}` : 'Abstain';
        rvEl.className = 'review-sel';
      }

      /* update stepper */
      updateStepper(posIdx, positions.length);
      updateProgress(positions);
    }

    function updateStepper(activeIdx, total) {
      for (let i = 0; i < total; i++) {
        const sn = document.getElementById(`sn-${i}`);
        const sl = document.getElementById(`sl-label-${i}`);
        const positions = sortPositions(ballotData?.positions || []);
        const pos = positions[i];
        /* A position with nobody standing counts as settled — there is no
           choice to make, so it must not sit unfinished forever. */
        const noChoice = (pos?.candidates || []).length === 0;
        const isDone = noChoice || selections[pos?.name] !== undefined;
        const isActive = i === activeIdx;
        if (sn) { sn.className = 'step-num ' + (isDone ? 'done' : isActive ? 'active' : 'upcoming') }
        if (sl) { sl.className = 'step-label ' + (isDone ? 'done' : isActive ? 'active' : 'upcoming') }
        if (i > 0) {
          const line = document.getElementById(`sl-${i}`);
          if (line) { line.className = 'step-line ' + (isDone ? 'done' : '') }
        }
      }
    }

    /* Positions a member can actually vote on. One with no candidates offers
       nothing to choose, so requiring it would make the ballot unsubmittable. */
    function votablePositions(positions) {
      return (positions || []).filter(p => (p.candidates || []).length > 0);
    }

    function updateProgress(positions) {
      const total = votablePositions(positions).length;
      const selected = Object.keys(selections).length;
      const pct = total > 0 ? Math.round((selected / total) * 100) : 0;

      const rvSub = document.getElementById('rv-sub');
      if (rvSub) rvSub.textContent = `${selected} of ${total} position${total !== 1 ? 's' : ''} selected`;

      const rvPct = document.getElementById('rv-pct');
      if (rvPct) rvPct.textContent = pct + '%';

      const rvFill = document.getElementById('rv-fill');
      if (rvFill) rvFill.style.width = pct + '%';

      const btn = document.getElementById('btn-submit');
      if (btn) btn.disabled = total === 0 || selected < total;
    }

    /* ─────────────────────────────────────────
       CONFIRM MODAL
    ───────────────────────────────────────── */
    function openConfirm() {
      const positions = sortPositions(ballotData?.positions || []);
      const total = votablePositions(positions).length;
      if (total === 0 || Object.keys(selections).length < total) return;

      /* build confirm list */
      const list = document.getElementById('confirm-list');
      if (list) {
        list.innerHTML = positions.map(pos => {
          const col = posColor(pos.name);
          const candId = selections[pos.name];
          if (candId === null) return `<div class="confirm-row">
            <div class="confirm-info"><div class="confirm-name">Abstain</div>
            <div class="confirm-pos" style="color:${col};font-size:.72rem;font-weight:600">${esc(pos.name)}</div></div>
          </div>`;
          const cand = pos.candidates?.find(c => c.id === candId);
          if (!cand) return '';
          const { bg, fg } = avStyle(cand.id || 0);
          const avHTML = cand.photoUrl
            ? `<img src="${esc(cand.photoUrl)}" style="width:100%;height:100%;object-fit:cover;border-radius:50%"/>`
            : initials(cand.first, cand.last);
          return `<div class="confirm-row">
        <div class="confirm-av" style="background:${bg};color:${fg};font-family:'Playfair Display',serif;font-size:.8rem;font-weight:700">${avHTML}</div>
        <div class="confirm-info">
          <div class="confirm-name">${esc(cand.first)} ${esc(cand.last)}</div>
          <div class="confirm-pos" style="color:${col};font-size:.72rem;font-weight:600">${esc(pos.name)}</div>
        </div>
      </div>`;
        }).join('');
      }

      document.getElementById('confirm-modal').classList.add('show');
    }

    function closeModal() {
      if (!submitting) document.getElementById('confirm-modal').classList.remove('show');
    }

    /* ─────────────────────────────────────────
       SUBMIT VOTE
    ───────────────────────────────────────── */
    function submitVote() {
      if (submitting) return;
      submitting = true;

      const btn = document.getElementById('confirm-btn');
      if (btn) { btn.disabled = true; btn.innerHTML = '<div class="spinner"></div> Submitting…' }

      CoopVote.api('voter/vote', {
        method: 'POST',
        body: {
          electionId: ballotData.election.id,
          votes: votablePositions(ballotData.positions).map(pos => ({
            positionId: pos.id,
            position: pos.name,
            candidateId: selections[pos.name],
            abstain: selections[pos.name] === null
          }))
        }
      })
        .then(result => {
          submitting = false;
          CoopVoteVoterNavigation.voted(ballotData.election.id);
          document.getElementById('confirm-modal').classList.remove('show');
          renderSuccess(result.receiptCode, result.printingAvailable);
        })
        .catch(err => {
          submitting = false;
          document.getElementById('confirm-modal').classList.remove('show');

          /* Already voted — reload so the page shows the correct state. */
          if (err.code === 'ALREADY_VOTED') {
            CoopVote.toast(err.message, 'warn');
            setTimeout(() => window.location.reload(), 1500);
            return;
          }

          CoopVote.toast(err.message || 'Your vote could not be submitted. Please try again.', 'error');
          if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><polyline points="20 6 9 17 4 12"/></svg> Submit My Vote';
          }
        });
    }

    /* ─────────────────────────────────────────
       SUCCESS SCREEN
    ───────────────────────────────────────── */
    function renderSuccess(receiptCode, printingAvailable) {
      selections = {};
      document.getElementById('confirm-list')?.replaceChildren();
      if (printingAvailable) {
        const title = ballotData?.election?.title || 'the election';
        ballotData = null;
        document.getElementById('main-content').innerHTML = `<div class="success-screen"><div class="success-title">Vote recorded</div>
          <p class="success-msg">Your electronic vote in ${esc(title)} has been recorded. Keep this receipt code until your paper ballot has been verified and deposited.</p>
          <div class="success-receipt"><span class="receipt-label">Receipt Code</span><p style="font-size:1.15rem;overflow-wrap:anywhere;letter-spacing:.08em">${esc(receiptCode)}</p></div>
          <p class="success-msg">Use the supervised printing station. Only you should inspect the printed selections. This receipt does not show your choices. It is also available in My Receipt; authorized officers can use it to check printing status.</p>
          <a href="receipts.php" class="btn-dash">My Vote Receipts</a></div>`;
        return;
      }
      const c = document.getElementById('main-content');
      const election = ballotData?.election;
      const now = new Date();

      /* confetti pieces */
      const confettiColors = ['#c9a84c', '#e8c96a', '#4caf82', '#7be8b4', '#4a9fd4', '#9b7fd4'];
      const confettiHTML = Array.from({ length: 18 }, (_, i) => {
        const col = confettiColors[i % confettiColors.length];
        const left = 5 + Math.random() * 90;
        const delay = Math.random() * 1.2;
        const size = 5 + Math.random() * 6;
        return `<div class="confetti-piece" style="left:${left}%;width:${size}px;height:${size}px;background:${col};border-radius:${Math.random() > .5 ? '50%' : '2px'};animation-delay:${delay}s;animation-duration:${1.4 + Math.random() * .8}s"></div>`;
      }).join('');

      c.innerHTML = `<div class="success-screen">
    <div class="confetti-wrap">${confettiHTML}</div>
    <div class="success-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
    </div>
    <div class="success-title">Vote Submitted!</div>
    <div class="success-msg">
      Thank you for participating in <strong>${esc(election?.title || 'the election')}</strong>.<br/>
      Your vote has been securely recorded and verified.<br/>
      Please wait for the admin to publish the election results.
    </div>
    <div class="success-receipt">
      <div class="receipt-row">
        <span class="receipt-label">Receipt Code</span>
        <span class="receipt-val" style="font-family:monospace;font-size:.78rem">${receiptCode}</span>
      </div>
      <div class="receipt-row">
        <span class="receipt-label">Voter</span>
        <span class="receipt-val">${esc(memberData?.name || '—')}</span>
      </div>
      <div class="receipt-row">
        <span class="receipt-label">Member ID</span>
        <span class="receipt-val" style="font-family:monospace">${esc(memberData?.memberId || '—')}</span>
      </div>
      <div class="receipt-row">
        <span class="receipt-label">Submitted At</span>
        <span class="receipt-val" style="font-size:.76rem">${now.toLocaleString()}</span>
      </div>
      <div class="receipt-row">
        <span class="receipt-label">Status</span>
        <span class="receipt-val green">✓ Verified</span>
      </div>
    </div>
    <div class="success-actions">
      <a href="dashboard.php" class="btn-dash">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
        Go to Dashboard
      </a>
      <a href="receipts.php" class="btn-results" style="border:1px solid var(--border)">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
        View My Receipt
      </a>
    </div>
  </div>`;
    }

    /* ─────────────────────────────────────────
       INIT
    ───────────────────────────────────────── */
    window.addEventListener('DOMContentLoaded', () => {
      CoopVote.guard('member').then(loadBallot);
      /*
       * When your backend is ready, replace loadBallot() with:
       * fetch('/api/voter/ballot')
       *   .then(r => r.json())
       *   .then(data => initBallot(data))
       *   .catch(() => initBallot(null));
       */
    });
  </script>
</body>

</html>
