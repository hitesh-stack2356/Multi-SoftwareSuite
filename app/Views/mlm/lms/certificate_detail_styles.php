<style>
    .syndash-workspace .page-content .record-detail-heading {
        background: linear-gradient(110deg, #57309f, #7137c5 54%, #9250d6);
        color: white;
        padding: 1.5rem clamp(1rem, 3vw, 2.5rem);
        border-radius: 1rem;
    }
    .record-detail-heading h1, .record-detail-heading p { color: white; }
    .record-detail-heading p { margin: .25rem 0 0; }
    .record-detail-heading .btn { color: white; border-color: #ffffffa0; }
    .syndash-workspace .page-content > .page-heading.fee-detail-heading {
        position: static;
        background: transparent;
    }
    .syndash-workspace .record-detail-card { border: 1px solid #ede6fb; box-shadow: 0 8px 24px #42267814; }
    .syndash-workspace .page-content > .page-heading.certificate-page-heading { position:static; top:auto; z-index:auto; display:flex; align-items:center; gap:1rem; margin-top:0; margin-bottom:.75rem; padding:.75rem 1.1rem; border:1px solid #e4d9f2; border-radius:1rem; background:#fff; color:#111827; box-shadow:0 5px 18px #4226780d; }
    .syndash-workspace .page-content:has(.certificate-generate-card) > .workspace-tab-bar { margin-bottom:0; padding-bottom:0; }
    .certificate-page-heading .certificate-heading-icon { display:grid; place-items:center; width:3.5rem; height:3.5rem; border-radius:.75rem; background:#f3e7ff; color:#7200a6; }
    .certificate-heading-icon svg { width:2.2rem; height:2.2rem; }
    .certificate-page-heading h1 { margin:0; color:#111827; font-size:1.65rem; }
    .certificate-page-heading p { margin:.15rem 0 0; color:#111827; font-size:.92rem; }
    .certificate-breadcrumb { display:flex; align-items:center; gap:.4rem; margin-top:.15rem; color:#111827; font-size:.92rem; }
    .certificate-breadcrumb a { color:#65008c; }
    .certificate-breadcrumb a:hover, .certificate-breadcrumb a:focus-visible { text-decoration:underline; }
    .certificate-breadcrumb [aria-current="page"] { color:#111827; }
    .certificate-page-heading .btn { white-space:nowrap; }
    .certificate-generate-card { display:grid; gap:1rem; border:1px solid #e7def2; box-shadow:0 8px 24px #462b7610; }
    .certificate-form-section { overflow:hidden; border:1px solid #e4d9f2; border-radius:.8rem; background:#fff; }
    .certificate-form-section > h2 { display:flex; align-items:center; gap:.6rem; margin:0; padding:.65rem .9rem; background:#f2e3fa; color:#111827; font-size:1.02rem; font-weight:750; }
    .certificate-form-section > h2 svg { width:1.4rem; height:1.4rem; }
    .certificate-form-section > p { margin:.8rem 1rem 0; }
    .certificate-form-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.75rem .9rem; padding:.9rem; }
    .certificate-form-grid > label { display:grid; gap:.35rem; min-width:0; margin:0; color:#111827; font-weight:700; white-space:nowrap; }
    .certificate-form-grid > label > small { white-space:normal; overflow-wrap:anywhere; }
    .certificate-form-grid input,.certificate-form-grid select { width:100%; min-width:0; min-height:2.7rem; border:1px solid #cbd5e1; border-radius:.55rem; padding:.5rem .65rem; background:#fff; color:#111827; font:inherit; font-weight:500; }
    .certificate-form-grid input[readonly] { background:#f7f6fa; color:#111827; }
    .certificate-form-grid small { color:#68768d; font-size:.82rem; font-weight:400; }
    .certificate-settings-grid { grid-template-columns:repeat(2,minmax(0,1fr)); align-items:start; }
    .certificate-photo-setting { display:grid; align-content:start; gap:.35rem; min-width:0; padding-top:.1rem; }
    .certificate-photo-switch { display:flex; align-items:center; gap:.65rem; margin:0 0 .55rem; color:#111827; font-weight:700; cursor:pointer; }
    .certificate-form-grid .certificate-photo-switch input[type="checkbox"] { appearance:none; position:relative; flex:none; width:2.6rem; height:1.45rem; min-height:1.45rem; margin:0; padding:0; border:1px solid #aeb7c5; border-radius:999px; background:#dfe3e9; cursor:pointer; }
    .certificate-form-grid .certificate-photo-switch input[type="checkbox"]::after { content:""; position:absolute; top:2px; left:2px; width:1.15rem; height:1.15rem; border-radius:50%; background:#fff; box-shadow:0 1px 3px #1113; transition:transform .15s ease; }
    .certificate-form-grid .certificate-photo-switch input[type="checkbox"]:checked { border-color:#6536b5; background:#6536b5; }
    .certificate-form-grid .certificate-photo-switch input[type="checkbox"]:checked::after { transform:translateX(1.15rem); }
    .certificate-photo-setting small { color:#4b5563; font-size:.82rem; }
    .certificate-photo-upload { display:grid; gap:.35rem; max-width:420px; margin:0; color:#111827; font-weight:650; }
    .certificate-form-grid .certificate-photo-upload input[type="file"] { min-height:2.6rem; padding:.4rem; border:1px solid #cbd5e1; color:#111827; font-weight:400; }
    .certificate-photo-upload small { font-weight:400; }
    .certificate-form-actions { display:flex; justify-content:flex-start; gap:.65rem; padding:.2rem 0 .25rem; }
    .certificate-form-student-photo { display:grid; align-content:center; justify-items:center; gap:.35rem; min-height:7rem; }
    .certificate-form-student-photo img { width:5.5rem; height:5.5rem; border:1px solid #d5dbe5; border-radius:50%; object-fit:cover; }
    .certificate-form-student-photo.is-empty { color:#586579; }
    .certificate-form-student-photo.is-empty svg { width:3.3rem; height:3.3rem; padding:.6rem; border-radius:50%; background:#f1e7fa; color:#7400a5; }
    .certificate-student-photo-preview img { width:5rem; height:5rem; border:1px solid #d5dbe5; border-radius:50%; object-fit:cover; }
    .certificate-admission-picker { display:grid; grid-template-columns:minmax(260px,1fr) auto; align-items:end; gap:1rem; max-width:980px; }
    .certificate-admission-picker label { display:grid; gap:.4rem; margin:0; color:#222d40; font-weight:700; }
    .certificate-admission-picker select { min-height:3rem; border:1px solid #d6d8e4; border-radius:.65rem; padding:.65rem .8rem; background:#fff; color:#253148; font:inherit; }
    .certificate-admission-picker p { grid-column:1/-1; margin:0; }
    .certificate-summary { display:grid; grid-template-columns:auto minmax(0,1fr) auto; align-items:center; gap:1rem; margin:-.25rem 0 1.25rem; padding:0 0 1rem; border-bottom:1px solid #e4d9f2; }
    .certificate-student-avatar { display:grid; place-items:center; width:5rem; height:5rem; border-radius:50%; background:#f5eaff; color:#7900a9; }
    .certificate-student-avatar svg { width:2.4rem; height:2.4rem; }
    .certificate-student-avatar img { width:100%; height:100%; border-radius:50%; object-fit:cover; }
    .certificate-generate-card .muted { color:#111827; }
    .certificate-student-copy h2 { margin:0; color:#182438; font-size:1.45rem; }
    .certificate-student-copy p { margin:.2rem 0 0; color:#53627a; }
    .certificate-summary-actions { display:flex; justify-content:flex-end; gap:.65rem; flex-wrap:wrap; }
    .certificate-summary-actions .btn { display:inline-flex; align-items:center; gap:.5rem; }
    .certificate-information { overflow:hidden; margin:0 0 1.25rem; border:1px solid #e4d9f2; border-radius:.85rem; background:#fff; }
    .certificate-information-heading { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:.55rem 1rem; background:#f2e3fa; }
    .certificate-information-heading > h3 { display:flex; align-items:center; gap:.55rem; margin:0; color:#770092; font-size:1rem; font-weight:750; }
    .certificate-information-heading > h3 svg { width:1.3rem; height:1.3rem; }
    .certificate-status-form { display:flex; align-items:center; gap:.5rem; }
    .certificate-status-form select { min-width:9rem; max-width:15rem; padding:.3rem .55rem; border:1px solid #d9c5eb; border-radius:.45rem; background:#fff; color:#342247; }
    .certificate-information-grid { display:grid; grid-template-columns:1fr 1.35fr; padding:.3rem 1rem .55rem; }
    .certificate-information-grid dl { margin:0; padding:.1rem .9rem .1rem 0; }
    .certificate-information-grid dl + dl { padding: .1rem 0 .1rem 1rem; border-left:1px solid #d8d1e4; }
    .certificate-information-row { display:grid; grid-template-columns:minmax(190px,1fr) minmax(0,1fr); align-items:center; min-height:2.85rem; gap:.75rem; border-bottom:1px solid #e7e2ed; }
    .certificate-information-row:last-child { border-bottom:0; }
    .certificate-information-row dt { display:flex; align-items:center; gap:.65rem; margin:0; color:#202a3b; font-weight:700; }
    .certificate-information-row dt span { display:inline-flex; color:#720092; }
    .certificate-information-row svg { width:1.25rem; height:1.25rem; }
    .certificate-information-row dd { margin:0; color:#1e293b; overflow-wrap:anywhere; }
    .certificate-status-pill { display:inline-block; padding:.2rem .75rem; border-radius:2rem; background:#f3e7ff; color:#71008c; font-weight:700; }
    .certificate-related-heading { display:flex; align-items:center; gap:.6rem; margin:0 0 .7rem; padding:.55rem .85rem; border-radius:.65rem; background:#f2e3fa; color:#750092; }
    .certificate-related-heading > span { display:inline-flex; }
    .certificate-related-heading svg { width:1.4rem; height:1.4rem; }
    .certificate-related-heading h3 { margin:0; font-size:1rem; font-weight:750; }
    .certificate-theme-sample { display: grid; gap: .35rem; margin-top: .65rem; padding: .5rem; border: 1px solid #e3d8f4; border-radius: .75rem; background: #fbf9ff; color: #5b269d; font-weight: 600; }
    .certificate-theme-sample.is-empty { display: none; }
    .certificate-theme-sample img { display: block; width: 100%; max-width: 280px; max-height: 150px; object-fit: contain; border-radius: .45rem; background: #fff; }
    .certificate-theme-sample > span { font-size: .82rem; }
    .record-detail-fields > :is(label, div) { min-width: 0; overflow-wrap: anywhere; }
    .record-detail-fields dd { margin: .35rem 0 0; font-weight: 700; }
    .fee-detail-grid { display: grid; gap: 1rem 1.25rem; }
    .fee-detail-grid > label { min-width: 0; margin-bottom: 0; }
    .syndash-workspace table.receipt-directory { width: 100%; min-width: 0; }
    .receipt-directory td { white-space: normal; overflow-wrap: anywhere; }
    .fee-detail-grid :is(input, textarea) { background: #fff; border: 1px solid #d5dde7; }
    @media (max-width: 620px) {
        .fee-detail-grid { grid-template-columns: minmax(0, 1fr); }
    }
    .certificate-related-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:.8rem; margin-bottom:1rem; }
    .certificate-related-grid > section { min-width:0; border:1px solid #e1d8ed; border-radius:.85rem; padding:.75rem 1rem; background:#fff; }
    .certificate-related-grid > section:last-child { grid-column:1 / -1; }
    .certificate-related-card h4 { display:flex; align-items:center; gap:.6rem; margin:0 0 .55rem; color:#202a3b; font-size:1rem; font-weight:750; }
    .certificate-related-card h4 svg { width:1.35rem; height:1.35rem; color:#8300b0; }
    .certificate-related-card p { margin:.25rem 0 0 2rem; color:#53627a; }
    .certificate-related-list { display:grid; gap:0; margin:0; padding:0 0 0 2rem; list-style:none; }
    .certificate-related-list li { display:flex; align-items:center; justify-content:space-between; gap:.75rem; min-width:0; padding:.55rem 0; border-top:1px solid #ece7f2; }
    .certificate-related-list li:first-child { border-top:0; }
    .certificate-related-copy { display:grid; gap:.25rem; min-width:0; }
    .certificate-related-title { color:#65008c; font-weight:500; overflow-wrap:anywhere; }
    .certificate-related-meta { display:flex; align-items:center; flex-wrap:wrap; gap:.35rem .8rem; color:#53627a; font-size:.88rem; }
    .certificate-related-status { display:inline-flex; align-items:center; width:max-content; padding:.15rem .5rem; border-radius:999px; font-size:.78rem; line-height:1.3; }
    .certificate-related-status.is-paid { color:#17623b; background:#e2f5e7; }
    .certificate-related-status.is-pending { color:#914019; background:#fff0df; }
    .certificate-related-action { flex:0 0 auto; padding:.3rem .65rem; border:1px solid #d7c5e6; border-radius:.45rem; color:#65008c; font-size:.84rem; }
    .certificate-related-action:hover, .certificate-related-action:focus-visible { color:#fff; border-color:#65008c; background:#65008c; }
    @media (max-width: 620px) {
        .syndash-workspace .page-content > .page-heading.certificate-page-heading { align-items:flex-start; flex-wrap:wrap; }
        .certificate-page-heading .btn { margin-left:0!important; }
        .certificate-summary { grid-template-columns:auto minmax(0,1fr); }
        .certificate-summary-actions { grid-column:1 / -1; justify-content:flex-start; }
        .certificate-form-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
        .certificate-information-grid { grid-template-columns:1fr; }
        .certificate-information-heading { align-items:flex-start; flex-direction:column; }
        .certificate-information-grid dl, .certificate-information-grid dl + dl { padding:.1rem 0; border-left:0; }
        .certificate-information-grid dl + dl { border-top:1px solid #d8d1e4; }
        .certificate-information-row { grid-template-columns:minmax(145px,1fr) minmax(0,1fr); }
        .certificate-related-grid { grid-template-columns:1fr; }
        .certificate-related-grid > section:last-child { grid-column:auto; }
        .certificate-related-list { padding-left:0; }
        .certificate-form-grid { grid-template-columns:1fr; }
        .certificate-settings-grid { grid-template-columns:1fr; }
        .certificate-admission-picker { grid-template-columns:1fr; }
    }
    @media (min-width: 621px) and (max-width: 820px) {
        .certificate-settings-grid { grid-template-columns:1fr; }
    }
</style>
