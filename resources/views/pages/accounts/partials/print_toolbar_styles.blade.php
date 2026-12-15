@include('layouts.partials.hover_light')
@include('layouts.partials.portal_gloss')
<style>
    /* Floating Screen Action Bar */
    .no-print-bar {
      --portal-ink: #172554;
      --portal-edge: #d1d9ed;
      --portal-mint: #def5ee;
      --portal-mint-ink: #0f6656;
      --portal-lavender: #eae5ff;
      --portal-lavender-ink: #4930a3;
      --portal-control-height: 44px;
      --portal-control-gap: 8px;
      width: 210mm;
      max-width: calc(100vw - 32px);
      box-sizing: border-box;
      display: block;
      background:
        var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat,
        linear-gradient(125deg, rgb(45 212 191 / .13), rgb(167 139 250 / .18)), #fff;
      color: var(--portal-ink);
      border: 1px solid var(--portal-edge);
      padding: clamp(10px, 2vw, 16px);
      border-radius: 14px;
      font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      box-shadow: 0 4px 14px rgba(0,0,0,0.3);
      position: sticky;
      top: 10px;
      z-index: 9999;
      transition: border-color .2s ease, box-shadow .2s ease;
    }
    .portal-summary {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 6px 12px;
      list-style: none;
      cursor: pointer;
    }
    .portal-summary::-webkit-details-marker { display: none; }
    .portal-summary:focus-visible { outline: 2px solid #6554c0; outline-offset: 4px; border-radius: 6px; }
    .portal-toggle {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 5px 9px;
      border: 1px solid #c6b8ef;
      border-radius: 7px;
      background: var(--portal-lavender);
      color: var(--portal-lavender-ink);
      font-size: 12px;
      font-weight: 700;
    }
    .portal-summary:hover .portal-toggle { background: #dfd6ff; }
    .no-print-bar[open] .portal-show-tools, .no-print-bar:not([open]) .portal-hide-tools { display: none; }
    .portal-chevron {
      width: .45rem;
      height: .45rem;
      border-right: 2px solid currentColor;
      border-bottom: 2px solid currentColor;
      transform: rotate(45deg);
    }
    .no-print-bar[open] .portal-chevron { transform: rotate(225deg); }
    .no-print-bar .action-links { margin-top: 10px; }
    .bar-row-bottom {
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      gap: 10px;
      margin-top: 12px;
      padding-top: 10px;
      border-top: 1px solid var(--portal-edge);
      font-size: 12px;
    }
    .bar-group { display: grid; grid-template-columns: 66px minmax(0, 1fr); align-items: center; gap: 6px var(--portal-control-gap); }
    .bar-section-label {
      white-space: nowrap;
      font-weight: 600;
      color: #475569;
      font-size: 11.5px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .no-print-bar .brand-info {
      font-size: 13px;
      min-width: 0;
      line-height: 1.4;
      overflow-wrap: anywhere;
    }
    .no-print-bar .brand-name { color: var(--portal-lavender-ink); }
    .format-switcher-group {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(min(100%, 150px), 1fr));
      min-width: 0;
      max-width: 100%;
      border: 1px solid var(--portal-edge);
      background: rgb(255 255 255 / .55);
      padding: 4px;
      border-radius: 9px;
      gap: var(--portal-control-gap);
    }
    .doc-switch-btn {
      background: transparent;
      color: var(--portal-ink);
      border: 1px solid transparent;
      padding: 6px 12px;
      border-radius: 7px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      line-height: 1.2;
      text-decoration: none;
    }
    .doc-switch-btn:hover {
      color: var(--portal-mint-ink);
      background: var(--portal-mint);
    }
    .doc-switch-btn.active {
      background: var(--portal-lavender);
      color: var(--portal-lavender-ink);
      border-color: #c6b8ef;
    }
    .action-links {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(min(100%, 158px), 1fr));
      gap: var(--portal-control-gap);
    }
    .action-btn {
      background: linear-gradient(135deg, #2949a2, #3730a3);
      color: #fff;
      border: 1px solid #3949a2;
      padding: 7px 14px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      line-height: 1.2;
    }
    .no-print-bar :is(.action-btn, .doc-switch-btn) {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      min-width: 0;
      height: var(--portal-control-height);
      padding: 5px 9px;
      font-family: inherit;
      text-align: center;
    }
    .no-print-bar .action-btn[hidden] { display: none; }
    .no-print-bar :is(.action-btn, .doc-switch-btn) > i { flex: 0 0 1.15em; text-align: center; }
    .no-print-bar .bank-controls { grid-template-columns: minmax(0, 220px) auto; justify-content: start; }
    #bankActionBtn span { max-width: 170px; overflow: hidden; text-overflow: ellipsis; }
    #toolbarBankSelect {
      min-width: 0;
      width: 100%;
      height: var(--portal-control-height);
      padding: 4px 8px;
      border: 1px solid var(--portal-edge);
      border-radius: 7px;
      background: #fff;
      color: var(--portal-ink);
      font: 600 12px system-ui, sans-serif;
      cursor: pointer;
    }
    #bankActionBtn, .no-print-bar .bank-cards-btn {
      background: var(--portal-mint);
      border-color: #a9ded2;
      color: var(--portal-mint-ink);
    }
    .action-btn:hover {
      background: #283c92;
      color: #fff;
    }
    .action-btn.secondary {
      background: #fff;
      border-color: var(--portal-edge);
      color: var(--portal-ink);
    }
    .action-btn.secondary:hover {
      background: var(--portal-lavender);
      color: var(--portal-lavender-ink);
    }
    .no-print-bar :is(.action-btn, .doc-switch-btn, select):focus-visible {
      outline: 2px solid #6554c0;
      outline-offset: 2px;
    }
    @media (hover: hover) {
      .no-print-bar:hover { border-color: #b6afe7; box-shadow: 0 12px 28px -9px rgb(95 79 177 / .65); }
    }
    @media screen and (prefers-reduced-motion: no-preference) {
      .no-print-bar { transition: border-color .2s ease, box-shadow .2s ease; }
      .no-print-bar:hover { --hover-light-from: var(--hover-light-start), center; background-position: var(--hover-light-end), center; animation: hover-light-enter var(--hover-light-motion); }
      .no-print-bar :is(.action-btn, .doc-switch-btn) {
        position: relative;
        transition: translate .2s ease, background-color .2s ease, box-shadow .2s ease;
      }
      .no-print-bar :is(.action-btn, .doc-switch-btn)::before {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: inherit;
        background: var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat;
        pointer-events: none;
      }
      .no-print-bar :is(.action-btn, .doc-switch-btn):is(:hover, :focus-visible) { translate: 0 -2px; }
      .no-print-bar :is(.action-btn, .doc-switch-btn):is(:hover, :focus-visible)::before { background-position: var(--hover-light-end); animation: hover-light-enter var(--hover-light-motion); }
    }
    @media screen and (max-width: 575px) {
      .no-print-bar .bar-group { grid-template-columns: minmax(0, 1fr); }
    }
    .no-print-bar .action-btn:disabled { translate: none; }
    .no-print-bar .action-btn:disabled::before { content: none; }
    @media print { .no-print-bar { display: none !important; } }
</style>
