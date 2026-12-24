<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title') | Store Billing</title>
  <style>
    :root {
      --ink: #1e2a3a;
      --muted: #64748b;
      --line: #cbd5e1;
      --bg: #f4f6f9;
      --panel: #fff;
      --accent: #2f6fb5;
      --go: #1b7f3b;
      --warn-bg: #fff8e1;
      --warn: #b45309;
      --err: #b91c1c;
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      background: var(--bg);
      color: var(--ink);
      font: 15px/1.45 system-ui, -apple-system, "Segoe UI", sans-serif;
    }

    header {
      background: var(--ink);
      color: #fff;
      padding: 14px 24px;
      font-weight: 600;
    }

    main {
      max-width: 1040px;
      margin: 24px auto;
      padding: 0 16px;
      display: grid;
      grid-template-columns: 1fr 280px;
      gap: 24px;
      align-items: start;
    }

    @media (max-width:820px) {
      main {
        grid-template-columns: 1fr;
      }
    }

    h2 {
      font-size: 15px;
      margin: 20px 0 8px;
    }

    h2:first-child {
      margin-top: 0;
    }

    label {
      display: block;
      font-size: 13px;
      color: var(--muted);
      margin-bottom: 4px;
    }

    input,
    select {
      width: 100%;
      padding: 9px 10px;
      border: 1px solid var(--line);
      border-radius: 4px;
      font: inherit;
      background: #fff;
    }

    input:focus,
    select:focus,
    button:focus-visible {
      outline: 2px solid var(--accent);
      outline-offset: 1px;
    }

    .row2 {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: var(--panel);
      border: 1px solid var(--line);
    }

    th,
    td {
      padding: 8px 10px;
      text-align: left;
      border-bottom: 1px solid var(--line);
    }

    th {
      background: #e2e8f0;
      font-size: 13px;
    }

    td.num,
    th.num {
      text-align: right;
      font-variant-numeric: tabular-nums;
    }

    td input {
      width: 70px;
    }

    button {
      cursor: pointer;
      border: 0;
      border-radius: 4px;
      padding: 9px 16px;
      font: inherit;
      font-weight: 600;
      color: #fff;
      background: var(--accent);
    }

    button.go {
      background: var(--go);
    }

    button.link {
      background: none;
      color: var(--err);
      padding: 2px 6px;
    }

    button:disabled {
      opacity: .55;
      cursor: not-allowed;
    }

    .panel {
      background: var(--panel);
      border: 1px solid var(--line);
      border-radius: 4px;
      padding: 14px;
    }

    .totals div {
      display: flex;
      justify-content: space-between;
      padding: 3px 0;
      font-variant-numeric: tabular-nums;
    }

    .totals .grand {
      font-weight: 700;
      border-top: 1px dashed var(--line);
      margin-top: 6px;
      padding-top: 8px;
    }

    dialog {
      width: min(420px, 92vw);
      border: 0;
      border-radius: 12px;
      padding: 24px;
      color: var(--ink);
      box-shadow: 0 16px 60px #14253a40;
    }

    dialog::backdrop {
      background: #101c30a6;
    }

    dialog h2 {
      font-size: 19px;
    }

    dialog p {
      color: var(--muted);
    }

    dialog .actions {
      justify-content: flex-end;
      margin-top: 22px;
    }

    .error {
      color: var(--err);
      margin: 8px 0;
      white-space: pre-line;
    }

    .bill {
      margin-top: 20px;
      border: 1px solid var(--go);
    }

    .muted {
      color: var(--muted);
      font-size: 13px;
    }

    .actions {
      display: flex;
      gap: 12px;
      align-items: flex-start;
      margin-top: 12px;
    }

    header {
      padding: 0 16px;
    }

    .bar,
    nav,
    .filters {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
    }

    .bar {
      max-width: 1008px;
      margin: auto;
      justify-content: space-between;
      padding: 12px 0;
    }

    nav {
      gap: 4px;
    }

    a {
      text-decoration: none;
      transition: background-color .15s, border-color .15s, color .15s;
    }

    a:focus-visible {
      outline: 3px solid var(--accent);
      outline-offset: 3px;
    }

    nav a:focus-visible {
      outline-color: #93c5fd;
    }

    nav a {
      padding: 8px 12px;
      color: #dae5f3;
      border-radius: 6px;
      font-size: 14px;
    }

    nav a:not([aria-current]):hover {
      background: #31435b;
    }

    nav [aria-current] {
      color: var(--ink);
      background: white;
    }

    main.report {
      display: block;
    }

    h1 {
      font-size: 24px;
    }

    .filters {
      align-items: end;
      margin-bottom: 18px;
    }

    .filters label {
      margin: 0;
    }

    .filters input {
      margin-top: 4px;
      font-size: 15px;
    }

    .scroll {
      overflow-x: auto;
    }

    main a {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      min-height: 40px;
      padding: 8px 14px;
      border: 1px solid #b8cfe9;
      border-radius: 6px;
      background: #f3f8ff;
      color: #23578e;
      font-weight: 600;
    }

    main a:hover {
      background: #e2efff;
      border-color: var(--accent);
    }

    main a:active {
      background: #cfe4ff;
    }

    main a.download {
      background: var(--go);
      border-color: var(--go);
      color: white;
    }

    main a.download:hover {
      background: #14642f;
    }

    main a.download::before {
      content: "";
      width: 16px;
      height: 16px;
      background: currentColor;
      mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5'/%3E%3C/svg%3E") center / contain no-repeat;
    }

    aside a {
      width: 100%;
    }

    .filters a {
      color: #43546a;
      background: white;
      border-color: var(--line);
    }

    .filters a:hover {
      background: #edf2f7;
      border-color: var(--muted);
    }

    .pager a[rel="prev"]::before {
      content: "←";
    }

    .pager a[rel="next"]::after,
    .forward::after {
      content: "→";
    }

    .pager a[rel="next"] {
      margin-left: auto;
    }

    .panel+.panel {
      margin-top: 14px;
    }

    .pager {
      display: flex;
      flex-wrap: wrap;
      gap: 16px;
      margin: 16px 0;
    }

    @media(max-width:600px) {
      nav {
        width: 100%;
        display: grid;
        grid-template-columns: 1fr 1fr;
      }

      main {
        grid-template-columns: minmax(0, 1fr);
      }

      .actions {
        flex-wrap: wrap;
      }

      .totals {
        min-width: 0 !important;
        width: 100%;
      }

      td select {
        min-width: 145px;
      }
    }

    .print-only,
    #notes:empty {
      display: none;
    }

    #notes {
      font-size: 14px;
    }

    #exact {
      margin-top: 10px;
      background: var(--ink);
      font-size: 13px;
    }

    #receipt,
    article {
      overflow-wrap: anywhere;
    }

    input[readonly] {
      background: var(--bg);
    }

    .actions {
      flex-wrap: wrap;
    }

    @media(max-width:600px) {
      .row2 {
        grid-template-columns: 1fr;
      }

      .actions button,
      main a {
        min-height: 44px;
      }

      .checkout-lines,
      .checkout-lines tbody {
        display: block;
      }

      .checkout-lines thead {
        position: absolute;
        clip-path: inset(100%);
      }

      .checkout-lines tr {
        display: grid;
        grid-template-columns: 78px minmax(0, 1fr) minmax(0, 1fr);
        gap: 10px;
        padding: 12px;
        border-bottom: 1px solid var(--line);
      }

      .checkout-lines td {
        padding: 0;
        border: 0;
        overflow-wrap: anywhere;
      }

      .checkout-lines td:first-child {
        grid-column: 1/-1;
      }

      .checkout-lines td:last-child {
        grid-column: 1/-1;
        text-align: right;
      }

      .checkout-lines td::before {
        display: block;
        color: var(--muted);
        font-size: 13px;
        margin-bottom: 4px;
      }

      .checkout-lines td:nth-child(2)::before {
        content: "Qty";
      }

      .checkout-lines td:nth-child(3)::before {
        content: "Unit price";
      }

      .checkout-lines td:nth-child(4)::before {
        content: "Line total";
      }

      .checkout-lines button.link {
        padding: 8px;
      }
    }

    @media screen {
      header {
        position: sticky;
        top: 0;
        z-index: 50;
        box-shadow: 0 2px 6px #14253a20;
      }

      html {
        scroll-padding-top: calc(var(--header-height, 64px) + 12px);
      }
    }

    @media print {
      body {
        background: white;
        color: black;
      }

      body:has(#receipt .bill) :is(header, aside, #toasts, main > div > :not(#receipt), #receipt .actions),
      body:has(.printing) :is(header, #toasts, main > :not(.printing), .printing .actions) {
        display: none;
      }

      main {
        display: block;
        margin: 0;
        padding: 0;
      }

      .printing .print-only {
        display: block;
      }

      .bill,
      .printing {
        border: 0;
        padding: 0;
      }
    }
  </style>
</head>

<body>
  <header>
    <div class="bar">
      <strong>Store Billing</strong>
      <nav aria-label="Main">
        @foreach (['billing' => 'New Order', 'history' => 'Order History', 'products' => 'Products', 'low-stock' => 'Low Stock'] as $route => $label)
          <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
      </nav>
    </div>
  </header>
  <script>
    new ResizeObserver(([entry]) => {
      document.documentElement.style.setProperty('--header-height', entry.target.offsetHeight + 'px');
    }).observe(document.querySelector('header'));
  </script>
  @include('toasts')
  @yield('content')
</body>

</html>
