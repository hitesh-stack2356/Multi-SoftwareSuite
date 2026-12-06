<style>
    :root { --ink: #172638; --muted: #556579; --line: #dce5ec; --brand: #00685d; --surface: #f2f6f8; }
    * { box-sizing: border-box; }
    body { margin: 0; font: 15px/1.55 system-ui, sans-serif; color: var(--ink); background: var(--surface); }
    [hidden] { display: none !important; }
    a { text-decoration: none; }
    h1, h2, p { margin-top: 0; }
    h1 { font-size: clamp(2rem, 4vw, 2.8rem); letter-spacing: -.05em; font-weight: 750; margin-bottom: 4px; }
    h2 { font-size: 1.16rem; font-weight: 700; margin-bottom: 0; }
    .muted, small { color: var(--muted); }
    small { display: block; font-size: .81rem; }
    .shell { display: grid; grid-template-columns: 232px minmax(0, 1fr); min-height: 100vh; }
    .sidebar { background: #211738; padding: 25px 16px; }
    .brand { display: flex; align-items: center; gap: 10px; color: #fff; font-weight: 750; letter-spacing: -.02em; }
    .brand-icon { width: 36px; height: 36px; display: grid; place-items: center; border-radius: 10px; color: #10293a; background: #94f0d2; }
    .sidebar nav { display: grid; gap: 6px; margin-top: 38px; }
    .sidebar nav a { color: #d8e6ec; padding: 10px 12px; border-radius: 8px; }
    .sidebar nav a:hover, .sidebar nav [aria-current] { background: #493477; color: #fff; }
    .topbar, .account, .page-heading, .panel-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
    .topbar { background: #fff; border-bottom: 1px solid var(--line); padding: 13px clamp(16px, 3vw, 38px); overflow-wrap: anywhere; }
    .account { text-align: right; }
    .account button { white-space: nowrap; }
    .content { padding: 30px clamp(16px, 3vw, 38px); max-width: 1500px; margin: auto; }
    .page-heading { margin-bottom: 22px; }
    .page-heading p { margin-bottom: 0; }
    .stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-bottom: 22px; }
    .metric, .panel { background: #fff; border: 1px solid var(--line); border-radius: 14px; box-shadow: 0 3px 12px #10293a08; }
    .metric { padding: 16px 19px; margin-bottom: 0; }
    .metric span { display: block; color: #212034; font-weight: 650; }
    .metric strong { font-size: 1.85rem; letter-spacing: -.04em; }
    .dashboard-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(255px, 310px); gap: 18px; align-items: start; }
    .full-width { grid-template-columns: 1fr; }
    .panel-header, .form-panel { padding: 18px; }
    .form-panel { scroll-margin-top: 16px; }
    .form-panel p { margin: 6px 0 18px; }
    .directory { border-collapse: collapse; width: 100%; text-align: left; }
    .directory th, .directory td { padding: 12px 16px; border-top: 1px solid var(--line); overflow-wrap: anywhere; }
    .directory th { background: #f5f8fa; font-size: .82rem; }
    .directory tbody tr:hover { background: #f7fbfa; }
    .count { display: inline-block; padding: 1px 9px; border-radius: 999px; background: #e0f2ee; color: #045c53; font-weight: 700; }
    label { display: block; font-weight: 650; margin-bottom: 14px; }
    input, select { width: 100%; display: block; font: inherit; color: var(--ink); margin-top: 5px; background: white; border: 1px solid #aebdca; border-radius: 8px; padding: 9px 11px; }
    label small { margin-top: 5px; font-weight: 400; }
    .search, .search input { margin: 0; }
    input[type="search"] {
        padding-inline-start: 38px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23566378' stroke-width='2' stroke-linecap='round'%3E%3Ccircle cx='10.5' cy='10.5' r='6.5'/%3E%3Cpath d='m16 16 4 4'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: left 12px center;
        background-size: 18px;
    }
    .panel-header .search { width: min(100%, 520px); }
    @media (min-width: 768px) {
        .row > .search-column { flex-grow: 2.5; }
    }
    .button { display: inline-block; background: var(--brand); color: #fff; border: 1px solid transparent; border-radius: 8px; padding: 8px 14px; font: inherit; font-weight: 650; cursor: pointer; }
    .button:hover { color: #fff; background: #005449; }
    .button.secondary { color: var(--ink); background: white; border-color: #b6c4cf; }
    .button.secondary:hover { background: var(--surface); }
    :focus-visible { outline: 3px solid #466ee0; outline-offset: 2px; }
    .syndash-workspace { min-height: 100vh; background: #f6f6f6; }
    .syndash-workspace { font-family: "Roboto", Arial, sans-serif; font-size: 15px; }
    .syndash-workspace :is(button, input, select, textarea, table) { font-family: inherit; }
    .syndash-workspace :is(h1, h2, h3, h4, h5, h6) { font-family: inherit; }
    .syndash-workspace h1 { font-size: clamp(1.55rem, 2.5vw, 2.15rem); font-weight: 700; letter-spacing: -.025em; }
    .syndash-workspace .school-page-content { width:100%; max-width:none; }
    .syndash-workspace:has(.school-page-content) .page-wrapper { margin-inline:0; }
    .syndash-workspace .workspace-tab-bar .school-shortcuts { display:flex; flex-flow:row nowrap; width:100%; min-width:0; justify-content:flex-start; overflow-x:auto; overflow-y:hidden; white-space:nowrap; scrollbar-width:thin; }
    .syndash-workspace .workspace-tab-bar .school-shortcuts a { flex:0 0 auto; white-space:nowrap; }
    .syndash-workspace .workspace-tab-bar .school-shortcuts .tab-indicator { display:none; }
    .school-page-content [aria-label="Record filters"] .row > .col-md { min-width:165px; }
    .school-student-table td { vertical-align:middle; }
    .school-student-table .school-student-summary { min-width:190px; }
    .school-page-content .record-detail-card { max-width:none; }

    .syndash-workspace .directory { font-size: .94rem; }
    .syndash-workspace .page-wrapper { padding-inline: 0; }
    .syndash-workspace:has(.syndash-modules) .page-wrapper { margin-top: 70px; }
    .syndash-workspace:has(.syndash-modules):not(.syndash-sidebar-open) .nav-container { visibility: hidden; }
    .syndash-workspace #business-form, .syndash-workspace #lead-form, .syndash-workspace #add-record { scroll-margin-top: 145px; }
    .syndash-workspace .syndash-toolbar { display:grid; grid-template-columns:minmax(0, 3fr) minmax(0, 4fr) minmax(0, 3fr); align-items:center; height:70px; line-height:normal; }
    .syndash-workspace .syndash-toolbar > .sidebar-header { grid-column:1; width:min(100%, 260px); min-width:0; border:0; }
    .workspace-product-name { flex:none; color:#6335b4; font-size:.88rem; font-weight:400; letter-spacing:.04em; white-space:nowrap; }
    .syndash-workspace .syndash-toolbar > .right-topbar { grid-column:3; grid-row:1; display:flex; justify-content:flex-end; align-items:center; min-width:0; }
    .workspace-brand-link { display:flex; align-items:center; min-width:0; }
    .syndash-workspace .logo-icon-2 { object-fit: contain; }
    .syndash-workspace .sidebar-header .logo-icon-2 { width:56px; height:56px; margin-left:10px; }
    .syndash-workspace .company-logo-name { margin-inline-start:10px; font-size:1rem; font-weight:500; text-transform:capitalize; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .company-header-center { grid-column:2; grid-row:1; min-width:0; text-align:center; }
    .company-header-name { display:block; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-weight:600; }
    .right-topbar > .company-header-name { margin-inline-end:10px; }
    .company-marquee-header { min-width:0; display:flex; align-items:center; gap:4px; white-space:nowrap; }
    .company-marquee-viewport { flex:1; min-width:0; overflow:hidden; container-type:inline-size; }
    .company-marquee-track { display:block; width:max-content; animation:company-marquee-scroll 24s linear infinite; }
    .company-marquee-track span { display:block; width:max-content; min-width:0; padding:0; font-size:1rem; font-weight:500; white-space:nowrap; }
    @keyframes company-marquee-scroll { from { transform:translateX(100cqw); } to { transform:translateX(-100%); } }
    @media (prefers-reduced-motion: reduce) { .company-marquee-track { animation:none; transform:none; } .company-marquee-track span { width:100%; overflow:hidden; text-overflow:ellipsis; text-align:center; } }
    .workspace-profile { position: relative; line-height: 1.4; color: #25354b; }
    .workspace-profile summary { display: flex; align-items: center; gap: 12px; border-inline-start: 1px solid #d9e2ee; padding: 6px 10px 6px 16px; cursor: pointer; list-style: none; }
    .profile-role { text-align: right; max-width: 145px; overflow-wrap: anywhere; }
    .profile-role small { font-weight: 400; }
    .workspace-profile summary::-webkit-details-marker { display: none; }
    .workspace-profile[open] summary, .workspace-profile summary:hover { border-color: #9e8ac4; background: #f8f5fd; }
    .profile-avatar { display: grid; place-items: center; flex: 0 0 32px; height: 32px; border-radius: 50%; background: #eee7fa; color: #6335a1; }
    .profile-popover { position: absolute; z-index: 2; top: calc(100% + 8px); right: 0; width: 190px; border: 1px solid #dbe3ed; border-radius: 14px; background: #fff; box-shadow: 0 14px 34px #182a4426; overflow: hidden; }
    .profile-menu-item { display: flex; align-items: center; gap: 10px; width: 100%; padding: 11px 15px; border: 0; background: #fff; color: #25354b; font: inherit; text-align: left; }
    .profile-popover form { margin: 0; border-top: 1px solid #e3eaf2; }
    .profile-menu-item:hover, .profile-menu-item:focus-visible { background: #f8f5fd; color: #6335a1; }
    .password-input { position: relative; }
    .password-input input { padding-inline-end: 50px; }
    .password-toggle { position: absolute; inset: 1px 1px 1px auto; display: grid; place-items: center; width: 44px; border: 0; border-radius: 7px; background: transparent; color: #52657d; }
    .password-toggle:hover { background: #f2f6fa; color: #6335a1; }
    .profile-overview { flex-direction: row; align-items: center; gap: 18px; overflow-wrap: anywhere; }
    .profile-overview .profile-avatar { flex-basis: 72px; height: 72px; }
    .profile-overview .workspace-icon { width: 34px; height: 34px; }
    .syndash-modules { flex-wrap: nowrap; overflow-x: auto; }
    .syndash-modules .nav-link { flex: 0 0 auto; white-space: nowrap; }
    .syndash-modules .nav-link { padding: 10px 22px; color: var(--tab-color); font-weight: 650; }
    .syndash-modules .nav-link.active { background: var(--tab-color); border-color: var(--tab-color); color: #fff; }
    .module-shortcuts { display: flex; gap: 6px; overflow-x: auto; padding: 2px 2px 8px; }
    .module-shortcuts a { flex: 0 0 auto; border-color: var(--module-color); }
    .module-shortcuts a.btn-outline-primary { color: var(--module-color); background: white; }
    .module-shortcuts a.btn-primary, .module-shortcuts a:hover { background: var(--module-color); color: #fff; }
    .syndash-workspace .animated-tab-nav { position: relative; gap: 6px; padding: 5px 6px 9px; border: 1px solid #d9e2ee; border-radius: 12px; background: #fff; }
    .syndash-workspace .animated-tab-nav a { display: inline-flex; align-items: center; gap: 7px; margin: 0; border: 1px solid transparent; border-radius: 8px; }
    .workspace-icon { display: inline-block; width: 1.2rem; height: 1.2rem; flex: none; vertical-align: middle; }
    .toggle-btn .workspace-icon, .home-tile-icon .workspace-icon { width: 1.4rem; height: 1.4rem; }
    .syndash-workspace .animated-tab-nav a:hover { border-color: #bdcde2; }
    .syndash-workspace .animated-tab-nav a[aria-current="page"] { --active-color: var(--tab-color, var(--module-color)); color: var(--active-color); border-color: color-mix(in srgb, var(--active-color) 28%, white); background: color-mix(in srgb, var(--active-color) 9%, white); }
    .tab-indicator { position: absolute; pointer-events: none; left: 0; top: calc(100% - 5px); height: 3px; width: var(--indicator-width); transform: translateX(var(--indicator-left)); border-radius: 999px; background: var(--indicator-color); transition: transform 180ms ease, width 180ms ease, background-color 180ms ease; }
    .workspace-tab-bar { position: sticky; top: 70px; z-index: 12; display: grid; gap: 4px; margin: 0 -24px 12px; padding: 0 24px 5px; background: #f2f6fa; border-bottom: 1px solid #d9e2ee; }
    .workspace-tab-bar::before { content: ""; height: 3px; border-radius: 8px; background: linear-gradient(90deg, #643cb1, #326aa6 38%, #0d8a83 70%, #ba477f); }
    .workspace-tab-bar .animated-tab-nav { margin: 0; }
    .workspace-tab-bar > .animated-tab-nav { width: 100%; }
    .workspace-tab-bar .syndash-modules .nav-link { padding-block: 7px; }
    .syndash-workspace .page-content:has(> .workspace-tab-bar) { padding-top: 0; }
    @media (min-width: 1600px) {
        .workspace-tab-bar .syndash-modules { justify-content: flex-start; overflow-x: auto; overflow-y: hidden; }
        .workspace-tab-bar .syndash-modules .nav-link { flex: 0 0 auto; justify-content: center; padding-inline: 12px; }
        .workspace-tab-bar .module-shortcuts { justify-content: flex-start; overflow-x: auto; overflow-y: hidden; }
        .workspace-tab-bar .module-shortcuts a { flex: 0 0 auto; justify-content: center; padding-inline: 10px; white-space: nowrap; }
    }
    @media (min-width: 1600px) {
        .syndash-workspace .workspace-tab-bar .school-shortcuts { justify-content:flex-start; overflow-x:auto; overflow-y:hidden; }
        .syndash-workspace .workspace-tab-bar .school-shortcuts a { flex:0 0 auto; }
    }
    .syndash-workspace .page-content > :is(.page-heading, h1) { position: sticky; top: calc(70px + var(--workspace-tabs-height, 0px)); z-index: 11; padding: 10px 0; background: #f6f6f6; border-bottom: 1px solid #d9e2ee; }
    .syndash-workspace:has(.school-page-content) .workspace-tab-bar { position: static; }
    .syndash-workspace:has(.school-page-content) .page-content > :is(.page-heading, h1) { position: static; top: auto; z-index: auto; }
    .syndash-workspace:has(.school-page-content) .workspace-tab-bar .school-shortcuts { display:flex; flex-wrap:nowrap!important; flex-flow:row nowrap!important; min-width:0; width:100%; overflow-x:auto!important; overflow-y:hidden; white-space:nowrap; }
    .syndash-workspace:has(.school-page-content) .workspace-tab-bar .school-shortcuts a { flex:0 0 auto!important; width:max-content; white-space:nowrap; }
    .syndash-workspace.setup-screen .page-content > :is(.page-heading, h1) { position: static; top: auto; z-index: auto; }
    @media (prefers-reduced-motion: reduce) { .tab-indicator { transition: none; } }
    .module-group h2 { color: var(--module-color); }
    .module-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 155px), 1fr)); gap: 12px; }
    .home-module-tiles { grid-template-columns: repeat(6, minmax(0, 1fr)); }
    .workspace-home { background: #f2f6fa; }
    .home-intro { display: flex; align-items: end; justify-content: space-between; gap: 20px; padding: clamp(20px, 3.5vw, 48px); margin-bottom: 22px; border-radius: 18px; color: #fff; background: radial-gradient(ellipse at right top, #065f6e, transparent 70%), linear-gradient(110deg, #172f61, #174b94); }
    .home-intro h1 { color: #fff; overflow-wrap: anywhere; }
    .home-intro p { margin: 4px 0 0; color: #d4e2f2; }
    .home-intro label { margin: 0; width: min(100%, 560px); }
    .home-intro input { border-color: #c8d7e7; font-weight: 400; }
    .home-quick { margin-bottom: 22px; }
    .setup-dashboard-summary, .setup-activity-list { padding: 14px 18px; margin-bottom: 16px; }
    .setup-summary-list { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:0 22px; }
    .setup-summary-row, .setup-activity-row { display:flex; align-items:center; gap:12px; min-height:42px; padding:8px 4px; border-bottom:1px solid #e9e4f1; color:#293348; }
    .setup-summary-row:last-child, .setup-activity-row:last-child { border-bottom:0; }
    .setup-summary-row strong, .setup-activity-row strong { margin-left:auto; font-weight:500; }
    .setup-activity-list h2 { font-size:1.05rem; font-weight:500; margin:0 0 6px; }
    a.setup-activity-row:hover { color:#6335b4; }
    .home-quick h2 { margin-bottom: 10px; }
    .home-quick-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .home-quick-link { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 12px; padding: 15px; border: 1px solid #dbe3ed; border-radius: 12px; background: #fff; color: #25354b; }
    .home-quick-icon { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 10px; color: var(--module-color); background: color-mix(in srgb, var(--module-color) 12%, white); }
    .home-quick-link:hover { border-color: var(--module-color); color: var(--module-color); }
    .home-quick-arrow { display: grid; place-items: center; width: 30px; height: 30px; border-radius: 50%; color: var(--module-color); background: color-mix(in srgb, var(--module-color) 10%, white); }
    .home-quick-arrow .workspace-icon { width: 15px; height: 15px; }
    .home-directory { display: grid; gap: 14px; }
    .home-module { border: 1px solid #dbe3ed; border-radius: 14px; background: #fff; overflow: hidden; }
    .home-module-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; border-inline-start: 4px solid var(--module-color); background: color-mix(in srgb, var(--module-color) 7%, white); }
    .home-module-header h2, .home-module-header a { color: var(--module-color); }
    .home-module-header h2 { display: flex; align-items: center; gap: 8px; }
    .home-module-header a { font-size: .85rem; font-weight: 650; }
    .home-module-header a:hover { text-decoration: underline; }
    .home-module-chart { padding: 14px 16px 4px; border-bottom: 1px solid #edf0f5; }
    .home-module-chart-heading { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin-bottom: 10px; color: #25354b; }
    .home-module-chart-heading span { color: #64748b; font-size: .82rem; }
    .home-module-chart-rows { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 5px 22px; }
    .home-module-chart-row { display: grid; grid-template-columns: minmax(100px, .8fr) minmax(70px, 2fr) 32px; align-items: center; gap: 10px; min-width: 0; padding: 5px 2px; border-radius: 6px; color: #42536b; font-size: .83rem; }
    .home-module-chart-row:hover, .home-module-chart-row:focus-visible { color: var(--module-color); background: color-mix(in srgb, var(--module-color) 5%, white); }
    .home-module-chart-label { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .home-module-chart-row > strong { color: #25354b; text-align: right; font-size: .82rem; }
    .home-module-chart-track { display: block; height: 9px; overflow: hidden; border-radius: 99px; background: #edf1f7; }
    .home-module-chart-track > span { display: block; height: 100%; min-width: 0; border-radius: inherit; background: var(--module-color); }
    .home-module-tiles { padding: 16px; gap: 12px; }
    .home-module-tiles .module-tile { display: grid; place-content: center; justify-items: center; gap: 9px; min-height: 100px; text-align: center; background: #fff; color: #25354b; border-color: #d9e2ed; border-radius: 12px; font-size: .9rem; font-weight: 600; overflow-wrap: anywhere; }
    .home-module-tiles .module-tile-dashboard { background: color-mix(in srgb, var(--module-color) 7%, white); color: var(--module-color); border-color: color-mix(in srgb, var(--module-color) 28%, white); }
    .home-module-tiles .module-tile:hover, .home-module-tiles .module-tile:focus-visible { border-color: var(--module-color); background: color-mix(in srgb, var(--module-color) 5%, white); color: var(--module-color); box-shadow: 0 3px 12px #17263814; }
    .home-tile-icon { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 10px; color: var(--module-color); background: color-mix(in srgb, var(--module-color) 11%, white); }
    .module-tile-dashboard .home-tile-icon { color: #fff; background: var(--module-color); }
    @media (max-width: 760px) {
        .home-intro { flex-direction: column; align-items: stretch; }
        .setup-summary-list { grid-template-columns:1fr; }
        .home-quick-grid { grid-template-columns: 1fr; }
        .home-module-chart-rows { grid-template-columns: 1fr; }
    }
    .module-group h2 { border-inline-start: 3px solid var(--module-color); padding-inline-start: 9px; }
    @media (max-width: 1100px) { .home-module-tiles { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    @media (max-width: 760px) { .home-module-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .module-tile { min-height: 80px; display: grid; align-content: center; gap: 4px; padding: 10px; text-align: center; color: var(--module-color); border: 1px solid #c8d0d9; border-radius: 8px; }
    .module-tile:hover, .module-tile:focus-visible { background: #f5f5fb; color: var(--module-color); border-color: currentColor; }
    .module-tile span { font-size: 1.3rem; line-height: 1; }
    .record-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 20px; }
    .record-fields textarea { min-height: 85px; }
    .module-editor-fields { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .module-editor-wide { grid-column: 1 / -1; }
    .enrolment-detail-actions { display:flex; align-items:center; flex-wrap:wrap; gap:10px; margin-top:22px; padding-top:18px; border-top:1px solid #e5dcef; }
    .enrolment-detail-actions .btn { min-height:40px; display:inline-flex; align-items:center; justify-content:center; }
    .record-action-icon { display: inline-grid; place-items: center; width: 34px; height: 34px; padding: 0; font-size: 1.15rem; line-height: 1; }
    .hrms-summary h2 .workspace-icon { color: #0b6776; }
    .hrms-summary .directory { border: 1px solid #dce5ed; }
    .hrms-summary .directory thead th, .hrms-summary .directory tfoot { background: #edf3f5; }
    .hrms-summary .directory tbody th { background: white; font-weight: 550; }
    .hrms-summary .directory tfoot td { font-weight: 700; }
    .hrms-summary .directory :is(th, td) + :is(th, td) { border-inline-start: 1px solid #dce5ed; }
    .record-status { display: inline-block; padding: 3px 9px; border-radius: 999px; font-weight: 650; white-space: nowrap; }
    .status-color-picker { width: 56px; height: 36px; padding: 4px; }
    .guide-document { max-width: 86ch; line-height: 1.65; }
    .export-dialog { width: min(640px, calc(100% - 32px)); max-height: calc(100% - 32px); border: 1px solid var(--line); border-radius: 15px; padding: 24px; color: var(--ink); }
    .export-dialog::backdrop { background: rgb(22 37 57 / 40%); }
    .export-form { max-width: 640px; }
    .guide-section { padding: 24px 0; border-top: 1px solid var(--line); scroll-margin-top: calc(150px + var(--workspace-tabs-height, 0px)); }
    .guide-section h2 { color: var(--guide-color, var(--ink)); }
    .guide-section h3 { font-size: 1rem; margin: 20px 0 6px; }
    .guide-section dd { margin: 2px 0 12px; }
    .guide-steps { padding-inline-start: 1.5rem; }
    .guide-steps li { margin-bottom: .65rem; padding-inline-start: .25rem; }
    .enrolment-directory td, .enrolment-directory th { padding: 9px 12px; }
    .enrolment-directory td:last-child { white-space: nowrap; }
    .certificate-style-preview { display: grid; place-items: center; width: min(100%, 265px); aspect-ratio: 1.5; padding: 14px; border: 4px double #aa7932; background: #fffdf7; color: #172747; text-align: center; font: 700 1.1rem Georgia, serif; }
    .certificate-style-preview[data-certificate-preview="wave"] { border: 1px solid #aa7329; border-radius: 16px 0; background: linear-gradient(149deg, #15366a 12%, #aa7329 12% 14%, #fff 14% 86%, #aa7329 86% 88%, #15366a 88%); color: #15366a; }
    .certificate-style-preview[data-certificate-preview="portrait"] { max-width: 150px; aspect-ratio: .75; background: #f9f6ed; border-color: #243f38; color: #243f38; }
    .certificate-style-preview[data-certificate-preview="academy"] { border: 2px solid #3175b3; border-top: 12px solid #163864; background: #f9fcff; color: #163864; }
    .certificate-style-preview[data-certificate-preview="emerald"] { border: 9px solid #154d3b; outline: 1px solid #b58a36; outline-offset: -13px; background: #f9fcf7; color: #154d3b; }
    .certificate-style-preview[data-certificate-preview="minimal"] { border: 0; border-block: 2px solid #a04d32; background: #fffaf6; color: #292d3a; }
    .certificate-style-preview[data-certificate-preview="award_medal"] { border-color: #c89b32; background: linear-gradient(145deg, #fffdf7, #f6e8c2); color: #815b12; }
    .certificate-style-preview[data-certificate-preview="iso_9001"] { border-color: #d1aa4c; background: linear-gradient(120deg, #fff, #f4f0e4); color: #283550; }
    .certificate-style-preview[data-certificate-preview="navy_achievement"] { border-color: #aa7329; background: linear-gradient(145deg, #eaf0f7 0 30%, #15366a 30% 38%, #fff 38%); color: #15366a; }
    .certificate-style-preview[data-certificate-preview="sports_award"] { border-color: #b38b39; background: linear-gradient(135deg, #f5f1e3, #fff); color: #172747; }
    .certificate-style-preview[data-certificate-preview="employee_award"] { border-color: #a94b3e; background: linear-gradient(135deg, #fffaf5, #f1e5e5); color: #542b36; }
    .certificate-style-preview[data-certificate-preview="excellence_navy"] { border-color: #edb72f; background: linear-gradient(140deg, #203854 0 15%, #edb72f 15% 21%, #fff 21% 80%, #edb72f 80% 85%, #203854 85%); color: #203854; }
    @media (prefers-reduced-motion: no-preference) {
        .guide-section { animation: guide-enter 180ms ease-out; }
        @keyframes guide-enter {
            from { opacity: 0; transform: translateY(5px); }
            to { opacity: 1; transform: translateY(0); }
        }
    }
    .record-status.status-active, .record-status-select:has(option[value="active"]:checked), .record-status-select option[value="active"] { background: #e7efff; color: #214a8f; }
    .record-status.status-inactive, .record-status-select:has(option[value="inactive"]:checked), .record-status-select option[value="inactive"] { background: #fff0cf; color: #795000; }
    .record-status.status-completed, .record-status-select:has(option[value="completed"]:checked), .record-status-select option[value="completed"] { background: #dcf4e7; color: #126141; }
    .record-status.status-cancelled, .record-status-select:has(option[value="cancelled"]:checked), .record-status-select option[value="cancelled"] { background: #ffe4e6; color: #9c263b; }
    .record-status.status-pending, .record-status-select:has(option[data-tone="pending"]:checked) { background: #fff0cf; color: #795000; }
    .record-status.status-partial, .record-status-select:has(option[data-tone="partial"]:checked) { background: #e7efff; color: #214a8f; }
    .record-status.status-completed, .record-status-select:has(option[data-tone="completed"]:checked) { background: #dcf4e7; color: #126141; }
    .record-status-select:has(option[data-tone="neutral"]:checked), .record-status.status-neutral { background: #edf0f4; color: #475569; }
    .record-status.status-cancelled, .record-status-select:has(option[data-tone="cancelled"]:checked) { background: #ffe4e6; color: #9c263b; }
    /* Common list look: same light header, black text, and thin lines across module lists. */
    .syndash-workspace .page-content .table-responsive:has(> .directory) { border:1px solid #e1e7f0; border-radius:12px; background:#fff; }
    .syndash-workspace .page-content table.directory thead th { background:#f5f5fa; color:#43516b; border-top:0; border-bottom:2px solid #293347; font-size:.75rem; font-weight:650; letter-spacing:.035em; text-transform:uppercase; }
    .syndash-workspace .page-content table.directory tbody td,
    .syndash-workspace .page-content table.directory tbody th { color:#24324b; border-color:#e1e7f0; vertical-align:middle; }
    .syndash-workspace .page-content table.directory tbody tr:first-child > * { border-top:0; }
    .syndash-workspace .page-content table.directory tbody tr:hover { background:#faf9fd; }
    .syndash-workspace .page-content .record-view-tabs { display:flex; flex-wrap:wrap; width:fit-content; max-width:100%; gap:4px; padding:4px; border:1px solid #e4ddee; border-radius:10px; background:#f8f6fc; }
    .syndash-workspace .page-content .record-view-tabs .btn { padding:7px 13px; border-color:transparent; border-radius:7px; font-size:.88rem; }
    .syndash-workspace .page-content .record-view-tabs .btn-outline-secondary { color:#514364; }
    .syndash-workspace .page-content .record-view-tabs .btn-outline-secondary:hover { background:#ede4f9; }
    .syndash-workspace .page-content :is(.module-editor-fields, .business-editor, .settings-form) :is(input:not([type="checkbox"], [type="radio"], [type="color"]), select, textarea) { border-color:#d5ddea; border-radius:8px; }
    .syndash-workspace .page-content :is(.module-editor-fields, .business-editor, .settings-form) :is(input, select, textarea):focus-visible { outline:2px solid #673ab7; outline-offset:2px; }
    .syndash-workspace .page-content .record-action-icon { min-width: 2.35rem; min-height: 2.35rem; display: inline-grid; place-items: center; border-radius: .55rem; }
    .syndash-workspace .page-content .record-list-actions { display:flex; align-items:center; flex-wrap:nowrap; gap:5px; width:max-content; min-width:max-content; }
    .syndash-workspace .page-content .record-list-actions form { display:inline-flex; align-items:center; gap:5px; margin:0; }
    .syndash-workspace .page-content .record-list-actions .record-action-icon { width:34px; min-width:34px; height:34px; min-height:34px; padding:0; }
    .syndash-workspace .page-content table.directory td:last-child { white-space:nowrap; }
    /* Hinglish: common payment/EMI status colors, taaki har screen par same meaning rahe. */
    .record-status.status-paid { background: #dcf4e7; color: #126141; }
    .record-status.status-partial { background: #e7efff; color: #214a8f; }
    .record-status.status-overdue { background: #ffe4e6; color: #9c263b; }
    /* Hinglish: receipt ke WhatsApp/Mail buttons me icon, padding aur spacing common rakhi hai. */
    .receipt-action-buttons { display: inline-flex; align-items: center; gap: .45rem; flex-wrap: wrap; }
    .receipt-action { display: inline-flex; align-items: center; gap: .35rem; padding: .45rem .7rem; white-space: nowrap; }
    .receipt-action[disabled] { opacity: .58; cursor: not-allowed; }
    /* Hinglish: fee form ke input aur dropdown ki height/padding bilkul same rakhi hai. */
    .fee-detail-grid input, .fee-detail-grid select, .fee-detail-grid textarea { box-sizing: border-box; min-height: 44px; padding: .65rem .8rem; }
    .client-service-field { min-width: 0; margin-bottom: 14px; }
    .client-service-menu { position: relative; border: 1px solid #aabbd0; border-radius: 8px; background: #fff; }
    .client-service-menu summary { padding: 9px 11px; cursor: pointer; overflow-wrap: anywhere; }
    .client-service-options { position: absolute; z-index: 5; inset: calc(100% + 5px) 0 auto; max-height: 215px; overflow-y: auto; padding: 6px 10px; border: 1px solid #d9e2ed; border-radius: 8px; background: #fff; box-shadow: 0 8px 20px #17263824; }
    .client-service-options label { display: flex; align-items: center; gap: 8px; margin: 0; padding: 6px 0; }
    .client-service-options input { width: auto; margin: 0; }
    @media (max-width: 1000px) { .module-editor-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 680px) { .record-fields { grid-template-columns: 1fr; } }
    .syndash-menu-group { position: relative; }
    .syndash-menu-group summary { list-style: none; display: flex; align-items: center; gap: 10px; padding: 10px 15px; color: #5f5f5f; cursor: pointer; }
    .syndash-menu-group summary::-webkit-details-marker { display: none; }
    .syndash-menu-group summary .parent-icon { font-size: 24px; line-height: 1; }
    .syndash-workspace .metismenu a[aria-current], .syndash-menu-group[data-active] > summary { background: #673ab7; color: #fff; }
    .syndash-workspace .metismenu a[aria-current] .parent-icon, .syndash-menu-group[data-active] summary .parent-icon { color: inherit; }
    .syndash-workspace .metismenu a:hover { color: #fff; }
    .syndash-workspace .topbar-nav .metismenu > li > a { flex: 1; white-space: nowrap; }
    .syndash-overlay { display: none; }
    .syndash-workspace.syndash-sidebar-open .nav-container { display: block; visibility: visible; top: 0; left: 0; right: auto; width: min(280px, 85vw); height: 100dvh; overflow: auto; z-index: 21; padding: 0 12px 16px; }
    .syndash-sidebar-open .mobile-topbar-header { display: flex; position: sticky; top: 0; align-items: center; min-height: 70px; background: white; z-index: 1; }
    .syndash-sidebar-open .metismenu { flex-direction: column; }
    .syndash-sidebar-open .syndash-overlay { display: block; position: fixed; inset: 0; z-index: 20; border: 0; background: #17263866; }
    @media (min-width: 1281px) {
        .syndash-workspace:not(.syndash-sidebar-open) .syndash-menu-group > ul { position: absolute; z-index: 2; top: 100%; min-width: 100%; width: max-content; background: #fff; box-shadow: 0 .5rem 1rem #0002; }
    }
    @media (max-width: 1280px) { .syndash-workspace:not(.syndash-sidebar-open) .nav-container { visibility: hidden; } }
    @media (max-width: 680px) {
        .syndash-workspace .syndash-toolbar { grid-template-columns:minmax(0,1fr) auto; grid-template-rows:42px auto; height:auto; min-height:62px; gap:0 4px; padding:4px 8px; }
        .syndash-workspace .syndash-toolbar > .sidebar-header { grid-column:1; grid-row:1; width:auto; }
        .syndash-workspace .syndash-toolbar > .right-topbar { grid-column:2; grid-row:1; }
        .syndash-workspace .syndash-toolbar > .company-header-center { display:block; grid-column:1/-1; grid-row:2; width:100%; padding-inline:4px; text-align:center; }
        .syndash-workspace .syndash-toolbar .logo-icon-2 { flex:none; width:34px; height:34px; margin-inline-start:0; }
        .syndash-workspace .company-logo-name { margin-inline-start:4px; font-size:.75rem; }
        .company-marquee-header { width:100%; min-height:22px; }
        .company-marquee-viewport { width:100%; }
        .company-marquee-track span { padding-inline:24px; font-size:.8rem; }
        .company-header-name { font-size:.75rem; }
        .right-topbar > .company-header-name { margin-inline-end:3px; }
        .syndash-workspace .syndash-company, .workspace-profile .profile-role small { display:none; }
        .workspace-profile { min-width:0; }
        .workspace-profile summary { gap:4px; padding:4px; }
        .workspace-profile .profile-role { min-width:0; font-size:.75rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .syndash-workspace .page-content { padding: 16px; }
        .syndash-workspace .page-content:has(> .workspace-tab-bar) { padding-top: 0; }
        .workspace-tab-bar { margin-inline: -16px; padding-inline: 16px; }
        .syndash-workspace .syndash-toolbar .logo-text { display: none; }
        .syndash-modules .nav-link { padding-inline: 9px; }
        .workspace-tab-bar .syndash-modules, .workspace-tab-bar .module-shortcuts { justify-content:flex-start; overflow-x:auto; overflow-y:hidden; }
        .workspace-tab-bar .syndash-modules .nav-link, .workspace-tab-bar .module-shortcuts a { flex:0 0 auto; }
    }
    .syndash-workspace .page-wrapper { background: #f7f5fc; }
    .syndash-workspace .page-content > :is(.page-heading, h1) { background: #f7f5fc; border-color: #e7def5; }
    .syndash-workspace .workspace-tab-bar { border-radius: 1rem; }
    .syndash-workspace .page-content .card { border-color: #e9e1f5; }
    .empty { padding: 14px 16px; margin: 0; color: var(--muted); }
    .auth-layout { width: min(calc(100% - 40px), 1100px); min-height: min(670px, 85vh); margin: clamp(20px, 6vh, 72px) auto; display: grid; grid-template-columns: minmax(0, 1.08fr) minmax(0, .92fr); border-radius: 22px; overflow: hidden; box-shadow: 0 18px 55px rgb(35 26 62 / 14%); }
    .auth-intro { padding: clamp(28px, 5vw, 64px); display: grid; place-items: center; background: radial-gradient(ellipse at 30% 20%, #7951b8, #38235b 75%); }
    .login-art { width: min(100%, 430px); border-radius: 18px; }
    .auth-form { display: grid; place-items: center; background: white; padding: clamp(24px, 5vw, 64px); }
    .login-brand { display:flex; align-items:center; justify-content:center; gap:10px; margin-bottom:18px; }
    .login-brand img { display:block; width:44px; height:44px; object-fit:contain; }
    .login-brand span { font-size:1.35rem; font-weight:650; overflow-wrap:anywhere; }
    .login-preview-note { display:flex; justify-content:space-between; gap:12px; align-items:center; margin-bottom:16px; padding:10px 12px; border:1px solid #ded5ef; border-radius:9px; background:#f8f5fd; color:#4b3b68; }
    .login-preview-note span { display:block; }
    .login-preview-note a { white-space:nowrap; }
    .login-brand { display:flex; align-items:center; justify-content:center; gap:10px; margin-bottom:18px; }
    .login-brand img { display:block; width:44px; height:44px; object-fit:contain; }
    .login-brand span { font-size:1.35rem; font-weight:650; overflow-wrap:anywhere; }
    .form-width { width: min(100%, 440px); }
    .form-width h1 { font-size: clamp(1.6rem, 3vw, 2.15rem); margin-bottom: 10px; }
    @media (max-width: 1050px) { .dashboard-grid { grid-template-columns: 1fr; } }
    @media (max-width: 720px) {
        .shell, .auth-layout { grid-template-columns: 1fr; }
        .auth-layout { min-height: auto; }
        .auth-intro { display: none; }
        .sidebar { padding: 14px 16px; }
        .sidebar nav { display: flex; margin-top: 12px; flex-wrap: wrap; }
        .stats { gap: 8px; }
        .metric { padding: 10px; }
        .topbar, .page-heading, .panel-header { flex-wrap: wrap; }
        .account { text-align: left; flex-wrap: wrap; }
    }
    /* Text ko halka rakhte hain, jisse page ka data zyada aasani se padha ja sake. */
    .syndash-workspace { container-name: workspace; container-type: inline-size; }
    .syndash-workspace .page-content h1 { font-weight: 550; }
    .syndash-workspace .page-content > .page-heading { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:14px; min-height:64px; margin-bottom:16px; padding:10px 0; border-bottom:1px solid #e7def5; }
    .syndash-workspace .page-content > .page-heading h1,
    .syndash-workspace .page-content > h1 { margin:0; color:var(--ink); font-size:clamp(1.65rem, 2.2vw, 2.1rem); font-weight:500; letter-spacing:-.025em; }
    .syndash-workspace .page-content > .page-heading p { margin:3px 0 0; font-size:.9rem; }
    .syndash-workspace .page-content h2,
    .syndash-workspace .page-content h3,
    .syndash-workspace .page-content .card-header,
    .syndash-workspace .home-module-tiles .module-tile,
    .syndash-workspace .home-module-header a { font-weight: 450; }
    .syndash-workspace .syndash-modules .nav-link,
    .syndash-workspace .module-shortcuts a { font-weight: 400; }
    .syndash-workspace .page-content .directory thead th { font-weight: 550; }
    .workspace-profile .profile-popover { width: 258px; }
    .workspace-view-controls { padding: 12px 14px 4px; border-top: 1px solid #e3eaf2; }
    .workspace-view-controls label { margin: 0 0 3px; color: #526176; font-size: .82rem; font-weight: 500; }
    .workspace-view-controls select { margin: 0 0 11px; padding: 7px 9px; font-size: .9rem; }
    .workspace-profile .profile-popover form { border-top: 1px solid #e3eaf2; }
    .workspace-crm .workspace-tab-bar .module-shortcuts a { border-color: #ec1768; color: #087d1b; }
    .workspace-crm .workspace-tab-bar .module-shortcuts a[aria-current="page"] { background: #f21e6b; color: #fff; border-color: #f21e6b; }
    .workspace-crm .workspace-tab-bar .module-shortcuts a:hover { background: #f21e6b; color: #fff; }
    .workspace-crm .workspace-tab-bar::before { background: linear-gradient(90deg, #ec1768, #f48b18 45%, #ec1768); }
    /* Laptop, tablet ya phone ka preview width account menu se badla ja sakta hai. */
    body[data-screen-size="laptop"] .syndash-workspace { width: min(1366px, 100%); margin-inline: auto; transform: translateZ(0); box-shadow: 0 0 0 1px #cbd5e1, 0 12px 35px #182a441c; }
    body[data-screen-size="tablet"] .syndash-workspace { width: min(820px, 100%); margin-inline: auto; transform: translateZ(0); box-shadow: 0 0 0 1px #cbd5e1, 0 12px 35px #182a441c; }
    body[data-screen-size="mobile"] .syndash-workspace { width: min(390px, 100%); min-height: 100vh; margin-inline: auto; transform: translateZ(0); box-shadow: 0 0 0 1px #cbd5e1, 0 12px 35px #182a441c; }
    body:is([data-screen-size="laptop"], [data-screen-size="tablet"], [data-screen-size="mobile"]) .syndash-workspace .top-header { position: sticky; top: 0; left: auto; right: auto; }
    body:is([data-screen-size="laptop"], [data-screen-size="tablet"], [data-screen-size="mobile"]) .syndash-workspace:has(.syndash-modules) .page-wrapper { margin-top: 0; }
    body[data-screen-size="laptop"], body[data-screen-size="tablet"], body[data-screen-size="mobile"] { background: #d7dbe2; }
    @container workspace (max-width: 900px) {
        .workspace-tab-bar { margin-inline: -16px; padding-inline: 16px; }
        .workspace-tab-bar .syndash-modules, .workspace-tab-bar .module-shortcuts { justify-content: flex-start; overflow-x: auto; }
        .workspace-tab-bar .syndash-modules .nav-link, .workspace-tab-bar .module-shortcuts a { flex: 0 0 auto; }
        .home-module-tiles { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .page-content .row > .col-lg-3 { flex: 0 0 50%; max-width: 50%; }
    }
    @container workspace (max-width: 640px) {
        .page-content { padding: 12px; }
        .workspace-metrics { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; margin-inline:0; }
        .workspace-metrics > [class*="col-"] { width:auto; max-width:100%; flex:none; padding:0; }
        .workspace-metrics .card { height:100%; }
        .syndash-toolbar { grid-template-columns: minmax(0, 1fr) auto; grid-template-rows: 42px auto; height: auto; min-height: 62px; gap: 0 4px; padding-block: 4px; }
        .syndash-toolbar > .sidebar-header { grid-column: 1; grid-row: 1; width: auto; }
        .syndash-toolbar > .company-header-center { display: block; grid-column: 1 / -1; grid-row: 2; width: 100%; padding-inline: 4px; text-align: center; }
        .syndash-toolbar > .right-topbar { grid-column: 2; grid-row: 1; }
        .syndash-toolbar .sidebar-header .logo-icon-2 { width: 34px; height: 34px; margin-inline-start: 0; }
        .company-marquee-header { width: 100%; min-height: 22px; }
        .company-marquee-viewport { width: 100%; }
        .company-marquee-track span { padding-inline: 32px; font-size: .82rem; }
        .workspace-profile { min-width: 0; }
        .workspace-profile summary { gap: 5px; padding: 4px 6px; }
        .workspace-profile .profile-role { min-width: 0; max-width: 88px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .workspace-profile .profile-role small { display: none !important; }
        .profile-avatar { flex-basis: 30px; height: 30px; }
        .workspace-tab-bar { top: 88px; margin-inline: -12px; padding-inline: 12px; }
        .workspace-tab-bar .animated-tab-nav { min-height: 44px; overflow-x: auto; overflow-y: hidden; flex-wrap: nowrap; justify-content: flex-start; gap: 4px; }
        .workspace-tab-bar .syndash-modules .nav-link { flex: 0 0 auto; min-height: 34px; padding: 5px 10px; font-size: .9rem; }
        .workspace-tab-bar .module-shortcuts a { flex: 0 0 auto; min-height: 32px; padding: 5px 9px; font-size: .82rem; }
        .page-heading { align-items: flex-start; flex-direction: column; }
        .page-heading > :last-child { max-width: 100%; }
        .home-quick-grid, .home-module-chart-rows { grid-template-columns: 1fr; }
        .home-module-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .record-fields, .module-editor-fields { grid-template-columns: 1fr; }
        .page-content .row > [class*="col-md"], .page-content .row > [class*="col-lg"] { flex: 0 0 100%; max-width: 100%; }
        .workspace-crm .page-heading form { width: 100%; flex-wrap: wrap; }
        .workspace-crm .page-heading form label { flex: 1; }
        .workspace-view-controls { padding-inline: 10px; }
    }
    @container workspace (max-width: 420px) {
        .home-module-tiles { grid-template-columns: 1fr; }
        .crm-metrics .row > [class*="col-"] { flex: 0 0 100%; max-width: 100%; }
        .profile-role { max-width: 105px; }
    }
    /* Dark theme account ke chune hue mode par sabhi workspace pages par lagta hai. */
    body[data-theme="dark"] .syndash-workspace { --ink:#e7edf7; --muted:#a8b4c7; --line:#374357; color:#e7edf7; background:#111827; }
    body[data-theme="dark"] .syndash-workspace .page-wrapper,
    body[data-theme="dark"] .syndash-workspace .page-content,
    body[data-theme="dark"] .syndash-workspace .page-content > :is(.page-heading, h1),
    body[data-theme="dark"] .syndash-workspace.workspace-home { color:#e7edf7; background:#111827; }
    body[data-theme="dark"] .syndash-workspace .top-header,
    body[data-theme="dark"] .syndash-workspace .syndash-toolbar,
    body[data-theme="dark"] .syndash-workspace .workspace-tab-bar,
    body[data-theme="dark"] .syndash-workspace .animated-tab-nav,
    body[data-theme="dark"] .syndash-workspace .card,
    body[data-theme="dark"] .syndash-workspace .card-header,
    body[data-theme="dark"] .syndash-workspace .card-body,
    body[data-theme="dark"] .syndash-workspace .home-quick-link,
    body[data-theme="dark"] .syndash-workspace .home-module,
    body[data-theme="dark"] .syndash-workspace .module-tile { color:#e7edf7; background:#1b2636; border-color:#374357; }
    body[data-theme="dark"] .syndash-workspace .nav-container { background:#151e2c; }
    body[data-theme="dark"] .syndash-workspace .module-shortcuts a.btn-outline-primary,
    body[data-theme="dark"] .syndash-workspace .btn-outline-primary,
    body[data-theme="dark"] .syndash-workspace .btn-outline-secondary { color:#d8c5ff; border-color:#7956b7; background:#1b2636; }
    body[data-theme="dark"] .syndash-workspace .directory th,
    body[data-theme="dark"] .syndash-workspace .directory thead th { color:#d8e2f1; background:#263347; border-color:#45536a; }
    body[data-theme="dark"] .syndash-workspace .directory td,
    body[data-theme="dark"] .syndash-workspace .directory tbody th { color:#e7edf7; background:#1b2636; border-color:#374357; }
    body[data-theme="dark"] .syndash-workspace .directory tbody tr:hover td { background:#243248; }
    body[data-theme="dark"] .syndash-workspace input,
    body[data-theme="dark"] .syndash-workspace select,
    body[data-theme="dark"] .syndash-workspace textarea { color:#e7edf7; background:#111827; border-color:#4a5a72; }
    body[data-theme="dark"] .syndash-workspace input::placeholder,
    body[data-theme="dark"] .syndash-workspace textarea::placeholder { color:#95a2b6; }
    body[data-theme="dark"] .syndash-workspace .workspace-profile { color:#e7edf7; }
    body[data-theme="dark"] .syndash-workspace .profile-popover,
    body[data-theme="dark"] .syndash-workspace .profile-menu-item,
    body[data-theme="dark"] .syndash-workspace .workspace-view-controls { color:#e7edf7; background:#1b2636; border-color:#374357; }
    body[data-theme="dark"] .syndash-workspace .workspace-view-controls label,
    body[data-theme="dark"] .syndash-workspace .muted { color:#a8b4c7; }
    body[data-theme="dark"] .syndash-workspace .home-intro { background:linear-gradient(110deg,#162949,#174b72); }
    body[data-theme="dark"] .syndash-workspace .home-module-header,
    body[data-theme="dark"] .syndash-workspace .home-module-chart { background:#202c3f; border-color:#374357; }
    body[data-theme="dark"] .syndash-workspace .home-module-chart-row,
    body[data-theme="dark"] .syndash-workspace .home-module-chart-row > strong { color:#d4deec; }
    body[data-theme="dark"] .syndash-workspace.workspace-crm .crm-calendar td:last-child,
    body[data-theme="dark"] .syndash-workspace.workspace-crm .crm-calendar th:last-child { color:#fff; background:#252a2e; }
    body[data-screen-size="laptop"][data-theme="dark"],
    body[data-screen-size="tablet"][data-theme="dark"],
    body[data-screen-size="mobile"][data-theme="dark"] { background:#090d14; }
</style>
