<?php require_once __DIR__ . '/_bootstrap.php'; ?>
<?php include "../template/sidebar.php"; ?>
<?php include ('../template/toastMess.php') ?>
<?php
    require_once '../model/m_pagebuilder.php';
    require_once '../helper/block_renderer.php';
    $m = new M_pagebuilder();
    $allPages = $m->getAllPages();
    $currentPage = $_GET['page'] ?? 'homepage';
    $page = $m->getPage($currentPage);
    $pageStatus = $page ? ($page['status'] ?? 'draft') : 'draft';
?>

<?php include('../template/head.php'); ?>

<!-- Restore Bootstrap for Admin (head.php now uses Tailwind globally) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
<style>
    /* Admin-only overrides to keep admin UI readable under the global dark theme */
    body { background: #f8f9fa; color: #212529; }
    .builder-wrapper { margin-left: 250px; }
    .builder-header, .builder-left, .preview-container { background: #fff; color: #212529; }
    .form-control { border-radius: 4px; }
    .btn { font-size: 13px; }
</style>

<!-- Quill Rich Text Editor -->
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>

<style>
    .builder-wrapper {
        display: flex;
        flex-direction: column;
        height: calc(100vh - 1px);
        min-height: 600px;
        margin-left: 250px;
    }
    
    .builder-header {
        background: white;
        border-bottom: 1px solid #ddd;
        padding: 15px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        gap: 15px;
    }
    
    .builder-header h4 {
        margin: 0;
        font-size: 16px;
        font-weight: bold;
    }
    
    .page-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .status-indicator {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
    }
    
    .status-draft { background: #fff3cd; color: #856404; }
    .status-published { background: #d4edda; color: #155724; }
    .status-private { background: #f8d7da; color: #721c24; }
    
    .builder-actions {
        display: flex;
        gap: 10px;
    }
    
    .builder-container {
        display: flex;
        flex: 1;
        overflow: hidden;
        gap: 0;
    }
    
    .builder-left {
        flex: 0 0 40%;
        border-right: 1px solid #ddd;
        background: white;
        overflow-y: auto;
        padding: 20px;
    }
    
    .builder-right {
        flex: 1;
        background: #f5f5f5;
        overflow-y: auto;
        padding: 20px;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    
    .preview-container {
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        width: 100%;
        max-width: 1100px;
    }
    
    .preview-inner {
        position: relative;
        width: 100%;
        overflow: auto;
    }

    .preview-canvas {
        display: flex;
        gap: 15px;
        padding: 20px;
        min-height: 400px;
        margin: 0 auto;
        transition: width 0.2s ease;
    }

    #livePreview[data-preview-viewport="tablet"] .preview-canvas {
        width: 768px;
        max-width: 100%;
    }

    #livePreview[data-preview-viewport="mobile"] .preview-canvas {
        width: 375px;
        max-width: 100%;
    }

    #livePreview[data-preview-viewport="mobile"] .preview-canvas > div:first-child,
    #livePreview[data-preview-viewport="mobile"] .preview-canvas > div:last-child {
        display: none;
    }

    #livePreview[data-preview-viewport="mobile"] .preview-canvas > div:nth-child(2) {
        flex: 1 1 100% !important;
    }

    .preview-toolbar {
        display: flex;
        justify-content: flex-end;
        gap: 6px;
        width: 100%;
        max-width: 1100px;
        margin-bottom: 10px;
    }

    .preview-toolbar button[aria-pressed="true"] {
        background: #0d6efd;
        border-color: #0d6efd;
        color: #fff;
    }

    .save-status {
        align-self: center;
        color: #198754;
        font-size: 12px;
        white-space: nowrap;
    }

    .save-status[data-state="saving"] { color: #0d6efd; }
    .save-status[data-state="error"] { color: #dc3545; }

    .block-reorder-controls {
        display: flex;
        gap: 3px;
    }

    .block-reorder-controls button {
        padding: 2px 6px;
        line-height: 1.2;
    }

    .block-reorder-controls button:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .preview-block-wrapper:focus-within .block-controls {
        opacity: 1;
    }
    
    .preview-block-wrapper {
        position: relative;
        padding: 2px;
    }
    
    .preview-block-wrapper:hover .block-controls {
        opacity: 1;
    }
    
    .block-controls {
        position: absolute;
        right: 10px;
        top: 10px;
        display: flex;
        gap: 5px;
        opacity: 0;
        transition: opacity 0.2s;
        background: white;
        padding: 5px;
        border-radius: 4px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        z-index: 10;
    }
    
    .block-controls button {
        padding: 4px 8px;
        font-size: 11px;
        border: 1px solid #ddd;
        background: white;
        border-radius: 3px;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .block-controls button:hover {
        background: #f0f0f0;
        border-color: #007bff;
    }
    
    .block-controls .delete-btn:hover {
        background: #f8d7da;
        border-color: #dc3545;
    }
    
    .section-title {
        font-size: 14px;
        font-weight: bold;
        color: #333;
        margin-top: 20px;
        margin-bottom: 12px;
        padding-bottom: 8px;
        border-bottom: 2px solid #007bff;
    }
    
    .block-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .block-list-item {
        background: #f9f9f9;
        border: 1px solid #e0e0e0;
        border-radius: 4px;
        padding: 10px;
        margin-bottom: 8px;
        cursor: grab;
        transition: all 0.2s;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 13px;
    }
    
    .block-list-item:active {
        cursor: grabbing;
    }
    
    .block-list-item.dragging {
        opacity: 0.5;
        background: #e7f1ff;
    }
    
    .block-list-item:hover {
        background: #e7f1ff;
        border-color: #007bff;
        box-shadow: 0 2px 4px rgba(0,123,255,0.2);
    }
    
    .block-list-item-info {
        flex: 1;
    }

    .block-drag-handle {
        color: #64748b;
        cursor: grab;
        font-weight: bold;
        padding: 0 5px;
        user-select: none;
    }
    
    .block-list-badge {
        display: inline-block;
        background: #007bff;
        color: white;
        padding: 2px 6px;
        border-radius: 3px;
        font-size: 10px;
        font-weight: bold;
        margin-right: 6px;
    }
    
    .add-blocks-menu {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 6px;
        margin-top: 12px;
    }
    
    .add-block-btn {
        padding: 8px;
        border: 1px solid #ddd;
        background: #fafafa;
        border-radius: 4px;
        cursor: pointer;
        font-size: 11px;
        text-align: center;
        transition: all 0.2s;
    }
    
    .add-block-btn:hover {
        background: #e7f1ff;
        border-color: #007bff;
    }

    .pattern-library {
        margin-top: 16px;
        padding: 14px;
        background: #fff;
        border: 1px solid #e0e0e0;
        border-radius: 6px;
    }

    .pattern-card {
        display: flex;
        width: 100%;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-top: 8px;
        padding: 10px 12px;
        text-align: left;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        background: #f8fafc;
        color: #1e293b;
        cursor: pointer;
        transition: border-color 0.2s, background 0.2s, transform 0.2s;
    }

    .pattern-card:hover {
        border-color: #0d6efd;
        background: #eff6ff;
        transform: translateY(-1px);
    }

    .pattern-card:focus-visible {
        outline: 3px solid rgba(13, 110, 253, 0.3);
        outline-offset: 2px;
    }

    .pattern-card-copy {
        display: flex;
        flex-direction: column;
        gap: 3px;
    }

    .pattern-card-copy small {
        color: #64748b;
        font-size: 11px;
    }

    .pattern-card-action {
        flex: 0 0 auto;
        color: #0d6efd;
        font-size: 11px;
        font-weight: 600;
    }
    
    .form-section {
        background: #f0f0f0;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 12px;
        margin-top: 12px;
    }
    
    .form-section h6 {
        margin: 0 0 10px 0;
        font-size: 12px;
        font-weight: bold;
    }
    
    .form-section input, .form-section textarea, .form-section select {
        margin-bottom: 8px;
        font-size: 12px;
    }
    
    .form-section img {
        max-width: 100%;
        height: auto;
        border-radius: 4px;
        margin-top: 10px;
    }
    
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #999;
    }
    
    /* Quill Editor */
    .ql-container { font-size: 14px; }
    .ql-editor { min-height: 250px; }
    .ql-toolbar { border: 1px solid #ddd; border-bottom: none; border-radius: 4px 4px 0 0; }
    .ql-container { border: 1px solid #ddd; border-radius: 0 0 4px 4px; }
    
    /* Gallery Styles */
    .gallery-preview { background: #f9f9f9; }
    .gallery-preview img { object-fit: contain; max-height: 300px; max-width: 100%; }

    @media (max-width: 1100px) {
        .builder-header { flex-wrap: wrap; }
        .builder-actions { flex-wrap: wrap; }
        .builder-left { flex-basis: 45%; }
    }

    @media (max-width: 800px) {
        .builder-wrapper { margin-left: 70px; }
        .builder-header { align-items: flex-start; }
        .builder-container { flex-direction: column; overflow: auto; }
        .builder-left { flex: 0 0 auto; width: 100%; overflow: visible; }
        .builder-right { min-height: 500px; }
    }
</style>

<style>
    .pb-editor {
        --pb-ink: #172033;
        --pb-muted: #657187;
        --pb-border: #e3e8f0;
        --pb-accent: #5b61e8;
        --pb-accent-soft: #eef0ff;
        --pb-surface: #fff;
        margin-left: 70px;
        height: 100vh;
        min-height: 600px;
        color: var(--pb-ink);
        background: #f3f5f9;
        overflow: hidden;
    }

    .pb-editor .builder-header {
        position: relative;
        z-index: 2;
        min-height: 70px;
        padding: 10px 18px;
        gap: 16px;
        background: var(--pb-surface);
        border-bottom: 1px solid var(--pb-border);
        box-shadow: 0 2px 8px rgba(27, 39, 67, .04);
    }

    .pb-header-page { min-width: 180px; }
    .pb-header-page h4 { margin: 0; font-size: 15px; font-weight: 700; }
    .pb-header-page .pb-page-kicker { color: var(--pb-muted); font-size: 10px; letter-spacing: .08em; text-transform: uppercase; }
    .pb-editor .page-info { gap: 10px; }
    .pb-editor .status-indicator { padding: 4px 9px; font-size: 9px; letter-spacing: .03em; }
    .pb-editor .builder-actions { align-items: center; gap: 8px; }
    .pb-editor .builder-actions .btn { border-radius: 8px; font-size: 12px; }
    .pb-editor .builder-actions .form-select { width: 170px !important; min-height: 34px; border-color: var(--pb-border); border-radius: 8px; }
    .pb-editor .save-status { padding: 6px 9px; border-radius: 999px; background: #eef8f1; font-weight: 600; }
    .pb-editor .save-status[data-state="saving"] { background: #eef4ff; }
    .pb-editor .save-status[data-state="error"] { background: #fff0ef; }

    .pb-workspace {
        display: grid !important;
        grid-template-columns: 264px minmax(0, 1fr) 310px;
        flex: 1 1 auto;
        min-height: 0;
        overflow: hidden;
        background: #f3f5f9 !important;
    }

    .pb-sidebar, .pb-inspector {
        min-width: 0;
        min-height: 0;
        overflow-y: auto;
        background: var(--pb-surface);
    }
    .pb-sidebar { border-right: 1px solid var(--pb-border); }
    .pb-inspector { border-left: 1px solid var(--pb-border); }
    .pb-sidebar-nav {
        position: sticky;
        top: 0;
        z-index: 1;
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        padding: 8px;
        gap: 4px;
        border-bottom: 1px solid var(--pb-border);
        background: #fff;
    }
    .pb-tab {
        min-height: 38px;
        padding: 7px 4px;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: var(--pb-muted);
        font-size: 11px;
        font-weight: 600;
    }
    .pb-tab:hover { background: #f5f6fa; color: var(--pb-ink); }
    .pb-tab[aria-selected="true"] { background: var(--pb-accent-soft); color: var(--pb-accent); }
    .pb-sidebar-panel { display: none; padding: 14px 12px 20px; }
    .pb-sidebar-panel.is-active { display: block; }
    .pb-panel-heading { margin: 0 0 4px; font-size: 13px; font-weight: 700; }
    .pb-panel-description { margin: 0 0 14px; color: var(--pb-muted); font-size: 11px; line-height: 1.5; }
    .pb-layer-section { margin: 0 0 12px; padding: 10px; border: 1px solid var(--pb-border); border-radius: 11px; background: #fff; }
    .pb-layer-heading { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; color: #34415b; font-size: 10px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
    .pb-layer-count { color: var(--pb-muted); font-weight: 500; letter-spacing: 0; }
    .pb-editor .block-list-item {
        min-height: 42px;
        margin-bottom: 5px;
        padding: 6px;
        border-color: #edf0f5;
        border-radius: 8px;
        background: #fafbfe;
        font-size: 11px;
    }
    .pb-editor .block-list-item.is-selected { border-color: var(--pb-accent); background: var(--pb-accent-soft); }
    .pb-editor .block-list-item-info { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pb-editor .block-list-badge { background: #edf0ff; color: #4a50cf; }
    .pb-editor .block-reorder-controls { gap: 2px; }
    .pb-editor .block-reorder-controls button { padding: 2px 5px; border-radius: 6px; }
    .pb-editor .block-drag-handle { padding: 0 3px; }
    .pb-empty-layer { padding: 10px 4px; color: #8a94a6; font-size: 11px; text-align: center; }
    .pb-quick-add { display: grid; grid-template-columns: 1fr 1fr; gap: 5px; margin-top: 8px; }
    .pb-quick-add .add-block-btn { padding: 6px; border-color: #e7eaf1; border-radius: 7px; color: #4d5870; font-size: 10px; }
    .pb-insert-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 7px; }
    .pb-insert-button {
        display: flex;
        min-height: 72px;
        flex-direction: column;
        align-items: flex-start;
        justify-content: space-between;
        padding: 10px;
        border: 1px solid var(--pb-border);
        border-radius: 10px;
        background: #fff;
        color: #33415c;
        cursor: pointer;
        font-size: 11px;
        text-align: left;
        transition: border-color .15s, background .15s, transform .15s;
    }
    .pb-insert-button[draggable="true"] { cursor: grab; }
    .pb-insert-button[draggable="true"]:active { cursor: grabbing; }
    .pb-insert-button:hover { transform: translateY(-1px); border-color: #aeb3fa; background: #fafaff; }
    .pb-insert-icon { color: var(--pb-accent); font-size: 17px; }
    .pb-insert-button span { color: #33415c; font-weight: 600; }
    .pb-insert-button small { color: var(--pb-muted); font-size: 9px; }
    .pb-insert-button[hidden] { display: none; }
    .pb-library-search { position: relative; display: flex; align-items: center; gap: 8px; margin-bottom: 9px; padding: 0 9px; border: 1px solid var(--pb-border); border-radius: 9px; background: #fff; color: #8892a4; }
    .pb-library-search input { width: 100%; min-width: 0; height: 38px; border: 0; outline: 0; background: transparent; color: var(--pb-ink); font-size: 11px; }
    .pb-library-search input:focus { box-shadow: none; }
    .pb-library-search kbd { flex: 0 0 auto; padding: 2px 4px; border: 1px solid var(--pb-border); border-radius: 4px; background: #f7f8fb; color: var(--pb-muted); font-size: 9px; }
    .pb-filter-chips { display: flex; flex-wrap: wrap; gap: 5px; margin-bottom: 10px; }
    .pb-filter-chip { padding: 5px 8px; border: 1px solid var(--pb-border); border-radius: 999px; background: #fff; color: var(--pb-muted); font-size: 9px; }
    .pb-filter-chip[aria-pressed="true"] { border-color: #c8cafb; background: var(--pb-accent-soft); color: var(--pb-accent); font-weight: 700; }
    .pb-library-empty { margin: 14px 0 0; color: var(--pb-muted); font-size: 11px; text-align: center; }
    .pb-pattern-note { margin: 0 0 12px; color: var(--pb-muted); font-size: 11px; line-height: 1.5; }
    .pb-editor .pattern-library { margin: 0; padding: 0; border: 0; background: transparent; }
    .pb-editor .pattern-card { margin-top: 8px; padding: 12px; border-radius: 10px; }
    .pb-editor .pattern-card-copy strong { font-size: 12px; }

    .pb-stage {
        display: flex;
        min-width: 0;
        min-height: 0;
        flex-direction: column;
        align-items: stretch;
        overflow: auto;
        padding: 16px 18px 24px;
        background: #f3f5f9;
    }
    .pb-stage-toolbar {
        display: flex;
        min-height: 42px;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        width: 100%;
        max-width: 1240px;
        margin: 0 auto 12px;
    }
    .pb-stage-label { color: var(--pb-muted); font-size: 11px; font-weight: 600; }
    .pb-editor .preview-toolbar { width: auto; max-width: none; margin: 0; padding: 3px; border: 1px solid var(--pb-border); border-radius: 9px; background: #fff; }
    .pb-editor .preview-toolbar button { min-width: 72px; border: 0; border-radius: 6px; color: #5d687d; font-size: 11px; }
    .pb-editor .preview-toolbar button[aria-pressed="true"] { background: var(--pb-accent); color: #fff; }
    .pb-editor .preview-container { width: 100%; max-width: 1240px; margin: 0 auto; border: 1px solid #e5e9f1; border-radius: 12px; box-shadow: 0 10px 30px rgba(29, 42, 70, .08); }
    .pb-editor .preview-inner { min-height: 480px; border-radius: 12px; }
    .pb-editor .preview-canvas { gap: 16px; padding: 18px; min-height: 480px; }
    .pb-preview-column--side { flex: 0 0 22%; border-color: #edf0f5 !important; }
    .pb-preview-column--center { flex: 1 1 0; min-width: 0; }
    .pb-preview-column-label { color: #98a1b1; font-size: 9px; font-weight: 700; letter-spacing: .08em; }
    .pb-preview-column.is-drop-target { outline: 2px dashed var(--pb-accent); outline-offset: -6px; border-radius: 9px; background: #f5f5ff; }
    .pb-editor .preview-block-wrapper { margin-bottom: 12px !important; border: 1px solid transparent; border-radius: 9px; }
    .pb-editor .preview-block-wrapper.is-selected { border-color: var(--pb-accent); box-shadow: 0 0 0 3px rgba(91, 97, 232, .12); }
    .pb-editor .block-controls { top: 6px; right: 6px; padding: 3px; border: 1px solid var(--pb-border); border-radius: 7px; box-shadow: 0 3px 12px rgba(18, 30, 55, .1); }
    .pb-editor .block-controls button { min-width: 28px; min-height: 27px; border-radius: 5px; }

    .pb-inspector-heading { position: sticky; top: 0; z-index: 1; display: flex; align-items: center; justify-content: space-between; padding: 16px; border-bottom: 1px solid var(--pb-border); background: #fff; }
    .pb-inspector-title { margin: 0; font-size: 13px; font-weight: 700; }
    .pb-inspector-subtitle { margin-top: 3px; color: var(--pb-muted); font-size: 10px; }
    .pb-inspector-close { display: none; border: 0; background: transparent; color: var(--pb-muted); font-size: 18px; }
    .pb-inspector-empty { display: flex; min-height: 240px; flex-direction: column; align-items: center; justify-content: center; padding: 24px; color: var(--pb-muted); text-align: center; }
    .pb-inspector-empty i { margin-bottom: 12px; color: #a7adbd; font-size: 25px; }
    .pb-inspector-empty strong { margin-bottom: 5px; color: #35415a; font-size: 12px; }
    .pb-inspector-empty p { max-width: 210px; margin: 0; font-size: 11px; line-height: 1.5; }
    #blockEditForm { padding: 12px; }
    .pb-editor #blockEditForm .form-section { margin: 0; padding: 14px; border: 0; border-radius: 0; background: transparent; }
    .pb-editor #blockEditForm .form-section h6 { color: #35415a; font-size: 12px; }
    .pb-editor #blockEditForm .form-control,
    .pb-editor #blockEditForm .form-select { min-height: 36px; border-color: #dfe4ed; border-radius: 7px; font-size: 12px; }
    .pb-editor #blockEditForm textarea.form-control { min-height: auto; }
    .pb-editor #blockEditForm .btn { border-radius: 7px; }

    @media (max-width: 1180px) {
        .pb-workspace { grid-template-columns: 238px minmax(0, 1fr) 285px; }
    }
    @media (max-width: 1020px) {
        .pb-workspace { grid-template-columns: 238px minmax(0, 1fr); }
        .pb-inspector { display: none; }
        .pb-inspector.is-open { position: fixed; top: 70px; right: 0; bottom: 0; z-index: 10; display: block; width: 340px; max-width: calc(100vw - 20px); box-shadow: -12px 0 32px rgba(21, 33, 56, .18); }
        .pb-inspector-close { display: inline-block; }
    }
    @media (max-width: 680px) {
        .pb-editor { height: auto; min-height: 100vh; overflow: visible; }
        .pb-editor .builder-header { align-items: flex-start; flex-wrap: wrap; padding: 10px 12px; }
        .pb-editor .builder-actions { flex-wrap: wrap; }
        .pb-editor .builder-actions .form-select { width: 145px !important; }
        .pb-workspace { grid-template-columns: minmax(0, 1fr); overflow: visible; }
        .pb-sidebar { max-height: 390px; border-right: 0; border-bottom: 1px solid var(--pb-border); }
        .pb-stage { min-height: 500px; padding: 12px 8px 20px; }
        .pb-stage-toolbar { padding: 0 4px; }
        .pb-editor .preview-canvas { padding: 12px; }
        .pb-inspector.is-open { top: 0; width: 100%; max-width: none; }
        .pb-inspector-close { position: fixed; top: 8px; right: 12px; z-index: 12; }
    }
</style>

<div class="builder-wrapper pb-editor" id="mainContent">
    <header class="builder-header">
        <div class="page-info pb-header-page">
            <div>
                <div class="pb-page-kicker">Page editor</div>
                <h4><i class="fas fa-wand-magic-sparkles me-1"></i><?= htmlspecialchars($page['title'] ?? 'Page', ENT_QUOTES, 'UTF-8') ?></h4>
            </div>
            <span class="status-indicator status-<?= htmlspecialchars($pageStatus, ENT_QUOTES, 'UTF-8') ?>">
                <?= $pageStatus === 'published' ? '✓ Công khai' : ($pageStatus === 'private' ? '🔒 Riêng tư' : '📝 Nháp') ?>
            </span>
        </div>
        <div class="builder-actions">
            <a href="pages.php" class="btn btn-outline-secondary btn-sm" title="Quản lý trang">
                <i class="fas fa-list"></i><span class="d-none d-md-inline"> Quản lý trang</span>
            </a>
            <div class="btn-group" role="group" aria-label="Lịch sử chỉnh sửa">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="undoBtn" onclick="undoAction()" disabled title="Hoàn tác (Ctrl+Z)" aria-label="Hoàn tác">
                    <i class="fas fa-undo"></i>
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="redoBtn" onclick="redoAction()" disabled title="Làm lại (Ctrl+Shift+Z)" aria-label="Làm lại">
                    <i class="fas fa-redo"></i>
                </button>
            </div>
            <select class="form-select form-select-sm" aria-label="Chuyển trang" onchange="changePage(this.value)">
                <option value="">Chuyển trang...</option>
                <?php foreach ($allPages as $slug => $p): ?>
                    <option value="<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>" <?= $slug === $currentPage ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span id="saveStatus" class="save-status" role="status" aria-live="polite">Đã lưu</span>
        </div>
    </header>

    <div class="builder-container pb-workspace">
        <aside class="pb-sidebar" aria-label="Công cụ Page Builder">
            <nav class="pb-sidebar-nav" role="tablist" aria-label="Chế độ chỉnh sửa">
                <button type="button" class="pb-tab" role="tab" data-editor-panel="layers" aria-controls="panel-layers" aria-selected="true"><i class="fas fa-layer-group"></i><br>Lớp</button>
                <button type="button" class="pb-tab" role="tab" data-editor-panel="insert" aria-controls="panel-insert" aria-selected="false"><i class="fas fa-plus"></i><br>Thêm</button>
                <button type="button" class="pb-tab" role="tab" data-editor-panel="patterns" aria-controls="panel-patterns" aria-selected="false"><i class="fas fa-shapes"></i><br>Mẫu</button>
            </nav>

            <section class="pb-sidebar-panel is-active" id="panel-layers" role="tabpanel" data-panel-content="layers">
                <h5 class="pb-panel-heading">Cấu trúc trang</h5>
                <p class="pb-panel-description">Kéo để sắp xếp; chọn block để mở cài đặt.</p>
                <?php
                $sections = ['left' => 'Thanh bên trái', 'center' => 'Nội dung chính', 'right' => 'Thanh bên phải'];
                foreach ($sections as $section => $label):
                    $sectionBlocks = $m->getBlocksBySection($currentPage, $section);
                ?>
                    <section class="pb-layer-section" aria-label="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="pb-layer-heading">
                            <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="pb-layer-count"><?= count($sectionBlocks) ?> block</span>
                        </div>
                        <?php if (count($sectionBlocks) > 0): ?>
                            <ul class="block-list" id="sortableBlocks-<?= $section ?>">
                                <?php foreach ($sectionBlocks as $blockIndex => $block): ?>
                                    <li class="block-list-item" data-id="<?= htmlspecialchars($block['id'], ENT_QUOTES, 'UTF-8') ?>" data-section="<?= $section ?>">
                                        <span class="block-drag-handle" aria-hidden="true" title="Kéo để sắp xếp">⠿</span>
                                        <div class="block-list-item-info">
                                            <span class="block-list-badge"><?= htmlspecialchars($block['type'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <span><?= htmlspecialchars(substr($block['data']['title'] ?? $block['data']['description'] ?? 'Block', 0, 20), ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <div class="block-reorder-controls">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" aria-label="Di chuyển block lên" title="Di chuyển lên" onclick="moveBlock(this, -1)" <?= $blockIndex === 0 ? 'disabled' : '' ?>>↑</button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" aria-label="Di chuyển block xuống" title="Di chuyển xuống" onclick="moveBlock(this, 1)" <?= $blockIndex === count($sectionBlocks) - 1 ? 'disabled' : '' ?>>↓</button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" aria-label="Nhân bản block" title="Nhân bản block" onclick="duplicateBlock('<?= htmlspecialchars($block['id'], ENT_QUOTES, 'UTF-8') ?>')"><i class="far fa-copy"></i></button>
                                            <button type="button" class="btn btn-sm btn-outline-primary" aria-label="Chỉnh sửa block" title="Chỉnh sửa block" onclick="selectBlock('<?= htmlspecialchars($block['id'], ENT_QUOTES, 'UTF-8') ?>')"><i class="fas fa-pen"></i></button>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="pb-empty-layer">Chưa có block</div>
                            <ul class="block-list" id="sortableBlocks-<?= $section ?>"></ul>
                        <?php endif; ?>
                        <div class="pb-quick-add">
                            <button type="button" class="add-block-btn" onclick="addBlockType('text', '<?= $section ?>')">＋ Văn bản</button>
                            <button type="button" class="add-block-btn" onclick="addBlockType('vouchers', '<?= $section ?>')">＋ Voucher</button>
                        </div>
                    </section>
                <?php endforeach; ?>
            </section>

            <section class="pb-sidebar-panel" id="panel-insert" role="tabpanel" data-panel-content="insert" hidden>
                <h5 class="pb-panel-heading">Thư viện block</h5>
                <p class="pb-panel-description">Tìm block, nhấp để thêm nhanh hoặc kéo thả trực tiếp vào bản xem trước.</p>
                <label class="pb-library-search">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input type="search" id="blockSearch" placeholder="Tìm block..." aria-label="Tìm block trong thư viện">
                    <kbd>Ctrl K</kbd>
                </label>
                <div class="pb-filter-chips" role="group" aria-label="Lọc block theo nhóm">
                    <button type="button" class="pb-filter-chip" data-block-filter="all" aria-pressed="true">Tất cả</button>
                    <button type="button" class="pb-filter-chip" data-block-filter="layout" aria-pressed="false">Bố cục</button>
                    <button type="button" class="pb-filter-chip" data-block-filter="commerce" aria-pressed="false">Thương mại</button>
                    <button type="button" class="pb-filter-chip" data-block-filter="content" aria-pressed="false">Nội dung</button>
                    <button type="button" class="pb-filter-chip" data-block-filter="media" aria-pressed="false">Media</button>
                </div>
                <div class="pb-insert-grid">
                    <button type="button" class="pb-insert-button" draggable="true" data-block-search-item data-block-type="hero" data-category="layout" data-search="hero section trang chủ bố cục" onclick="addBlockType('hero', 'center')"><i class="pb-insert-icon fas fa-bullseye"></i><span>Hero section</span><small>Tiêu đề + CTA</small></button>
                    <button type="button" class="pb-insert-button" draggable="true" data-block-search-item data-block-type="banner" data-category="layout" data-search="banner hình ảnh bố cục" onclick="addBlockType('banner', 'center')"><i class="pb-insert-icon far fa-image"></i><span>Banner</span><small>Ảnh nổi bật</small></button>
                    <button type="button" class="pb-insert-button" draggable="true" data-block-search-item data-block-type="featured_products" data-category="commerce" data-search="sản phẩm nổi bật product commerce" onclick="addBlockType('featured_products', 'center')"><i class="pb-insert-icon fas fa-star"></i><span>Sản phẩm</span><small>Danh sách nổi bật</small></button>
                    <button type="button" class="pb-insert-button" draggable="true" data-block-search-item data-block-type="vouchers" data-category="commerce" data-search="voucher mã giảm giá khuyến mãi" onclick="addBlockType('vouchers', 'center')"><i class="pb-insert-icon fas fa-ticket-alt"></i><span>Voucher</span><small>Ưu đãi cửa hàng</small></button>
                    <button type="button" class="pb-insert-button" draggable="true" data-block-search-item data-block-type="announcement" data-category="content" data-search="thông báo announcement khuyến mãi" onclick="addBlockType('announcement', 'center')"><i class="pb-insert-icon fas fa-bullhorn"></i><span>Thông báo</span><small>Dải thông tin</small></button>
                    <button type="button" class="pb-insert-button" draggable="true" data-block-search-item data-block-type="contact" data-category="content" data-search="liên hệ email contact" onclick="addBlockType('contact', 'center')"><i class="pb-insert-icon far fa-envelope"></i><span>Liên hệ</span><small>Thông tin cửa hàng</small></button>
                    <button type="button" class="pb-insert-button" draggable="true" data-block-search-item data-block-type="testimonials" data-category="content" data-search="nhận xét testimonials đánh giá" onclick="addBlockType('testimonials', 'center')"><i class="pb-insert-icon fas fa-quote-right"></i><span>Nhận xét</span><small>Đánh giá khách hàng</small></button>
                    <button type="button" class="pb-insert-button" draggable="true" data-block-search-item data-block-type="text" data-category="content" data-search="văn bản text nội dung" onclick="addBlockType('text', 'center')"><i class="pb-insert-icon fas fa-align-left"></i><span>Văn bản</span><small>Nội dung đơn giản</small></button>
                    <button type="button" class="pb-insert-button" draggable="true" data-block-search-item data-block-type="richtext" data-category="content" data-search="rich text html trình soạn thảo" onclick="addBlockType('richtext', 'center')"><i class="pb-insert-icon fas fa-edit"></i><span>Rich text</span><small>Định dạng nâng cao</small></button>
                    <button type="button" class="pb-insert-button" draggable="true" data-block-search-item data-block-type="html" data-category="content" data-search="html mã code tùy chỉnh" onclick="addBlockType('html', 'center')"><i class="pb-insert-icon fas fa-code"></i><span>HTML</span><small>Mã tùy chỉnh</small></button>
                    <button type="button" class="pb-insert-button" draggable="true" data-block-search-item data-block-type="gallery" data-category="media" data-search="gallery thư viện ảnh hình ảnh" onclick="addBlockType('gallery', 'center')"><i class="pb-insert-icon fas fa-images"></i><span>Thư viện ảnh</span><small>Ảnh theo lưới</small></button>
                </div>
                <p id="blockSearchEmpty" class="pb-library-empty" hidden>Không tìm thấy block phù hợp. Hãy thử từ khóa khác.</p>
            </section>

            <section class="pb-sidebar-panel" id="panel-patterns" role="tabpanel" data-panel-content="patterns" aria-labelledby="patternLibraryTitle" hidden>
                <h5 id="patternLibraryTitle" class="pb-panel-heading">Bố cục mẫu</h5>
                <p class="pb-pattern-note">Chèn nhanh một bố cục hoàn chỉnh, sau đó tùy chỉnh nội dung từng block.</p>
                <section class="pattern-library">
                    <button type="button" class="pattern-card" onclick="addBlockPattern('storefront')">
                        <span class="pattern-card-copy"><strong>Trang bán hàng</strong><small>Hero + sản phẩm nổi bật · 2 block</small></span>
                        <span class="pattern-card-action">Chèn →</span>
                    </button>
                    <button type="button" class="pattern-card" onclick="addBlockPattern('promotion')">
                        <span class="pattern-card-copy"><strong>Trang khuyến mãi</strong><small>Thông báo ưu đãi + sản phẩm · 2 block</small></span>
                        <span class="pattern-card-action">Chèn →</span>
                    </button>
                    <button type="button" class="pattern-card" onclick="addBlockPattern('about')">
                        <span class="pattern-card-copy"><strong>Trang giới thiệu</strong><small>Hero + nội dung câu chuyện · 2 block</small></span>
                        <span class="pattern-card-action">Chèn →</span>
                    </button>
                </section>
            </section>
        </aside>

        <main class="builder-right pb-stage" aria-label="Bản xem trước trực tiếp">
            <div class="pb-stage-toolbar">
                <span class="pb-stage-label"><i class="fas fa-eye me-1"></i> Xem trước trực tiếp</span>
                <div class="preview-toolbar" role="group" aria-label="Kích thước bản xem trước">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-viewport="desktop" aria-pressed="true" onclick="setPreviewViewport('desktop')"><i class="fas fa-desktop me-1"></i>Desktop</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-viewport="tablet" aria-pressed="false" onclick="setPreviewViewport('tablet')"><i class="fas fa-tablet-alt me-1"></i>Tablet</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-viewport="mobile" aria-pressed="false" onclick="setPreviewViewport('mobile')"><i class="fas fa-mobile-alt me-1"></i>Mobile</button>
                </div>
            </div>
            <div class="preview-container">
                <div class="preview-inner" id="livePreview" data-preview-viewport="desktop">
                    <div class="preview-canvas">
                        <div class="pb-preview-column pb-preview-column--side" data-section="left">
                            <span class="pb-preview-column-label">THANH BÊN TRÁI</span>
                            <div id="preview-left" style="margin-top: 10px;">
                                <?php $leftBlocks = $m->getBlocksBySection($currentPage, 'left'); ?>
                                <?php foreach ($leftBlocks as $block): ?>
                                    <div class="preview-block-wrapper" data-block-id="<?= htmlspecialchars($block['id'], ENT_QUOTES, 'UTF-8') ?>">
                                        <div class="block-controls">
                                            <button type="button" aria-label="Chỉnh sửa block" title="Chỉnh sửa block" onclick="selectBlock('<?= htmlspecialchars($block['id'], ENT_QUOTES, 'UTF-8') ?>')">✎</button>
                                            <button type="button" aria-label="Nhân bản block" title="Nhân bản block" onclick="duplicateBlock('<?= htmlspecialchars($block['id'], ENT_QUOTES, 'UTF-8') ?>')"><i class="far fa-copy"></i></button>
                                            <button type="button" class="delete-btn" aria-label="Xóa block" title="Xóa block" onclick="deleteBlock('<?= htmlspecialchars($block['id'], ENT_QUOTES, 'UTF-8') ?>')">🗑</button>
                                        </div>
                                        <?= renderBlock($block, ['preview' => true]) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="pb-preview-column pb-preview-column--center" data-section="center">
                            <span class="pb-preview-column-label">NỘI DUNG CHÍNH</span>
                            <div id="preview-center" style="margin-top: 10px;">
                                <?php $centerBlocks = $m->getBlocksBySection($currentPage, 'center'); ?>
                                <?php foreach ($centerBlocks as $block): ?>
                                    <div class="preview-block-wrapper" data-block-id="<?= htmlspecialchars($block['id'], ENT_QUOTES, 'UTF-8') ?>">
                                        <div class="block-controls">
                                            <button type="button" aria-label="Chỉnh sửa block" title="Chỉnh sửa block" onclick="selectBlock('<?= htmlspecialchars($block['id'], ENT_QUOTES, 'UTF-8') ?>')">✎</button>
                                            <button type="button" aria-label="Nhân bản block" title="Nhân bản block" onclick="duplicateBlock('<?= htmlspecialchars($block['id'], ENT_QUOTES, 'UTF-8') ?>')"><i class="far fa-copy"></i></button>
                                            <button type="button" class="delete-btn" aria-label="Xóa block" title="Xóa block" onclick="deleteBlock('<?= htmlspecialchars($block['id'], ENT_QUOTES, 'UTF-8') ?>')">🗑</button>
                                        </div>
                                        <?= renderBlock($block, ['preview' => true]) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="pb-preview-column pb-preview-column--side" data-section="right">
                            <span class="pb-preview-column-label">THANH BÊN PHẢI</span>
                            <div id="preview-right" style="margin-top: 10px;">
                                <?php $rightBlocks = $m->getBlocksBySection($currentPage, 'right'); ?>
                                <?php foreach ($rightBlocks as $block): ?>
                                    <div class="preview-block-wrapper" data-block-id="<?= htmlspecialchars($block['id'], ENT_QUOTES, 'UTF-8') ?>">
                                        <div class="block-controls">
                                            <button type="button" aria-label="Chỉnh sửa block" title="Chỉnh sửa block" onclick="selectBlock('<?= htmlspecialchars($block['id'], ENT_QUOTES, 'UTF-8') ?>')">✎</button>
                                            <button type="button" aria-label="Nhân bản block" title="Nhân bản block" onclick="duplicateBlock('<?= htmlspecialchars($block['id'], ENT_QUOTES, 'UTF-8') ?>')"><i class="far fa-copy"></i></button>
                                            <button type="button" class="delete-btn" aria-label="Xóa block" title="Xóa block" onclick="deleteBlock('<?= htmlspecialchars($block['id'], ENT_QUOTES, 'UTF-8') ?>')">🗑</button>
                                        </div>
                                        <?= renderBlock($block, ['preview' => true]) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <aside class="pb-inspector" id="blockInspector" aria-label="Cài đặt block">
            <div class="pb-inspector-heading">
                <div>
                    <h5 class="pb-inspector-title" id="inspectorTitle">Cài đặt block</h5>
                    <div class="pb-inspector-subtitle" id="inspectorSubtitle">Chưa chọn block</div>
                </div>
                <button type="button" class="pb-inspector-close" aria-label="Đóng cài đặt" onclick="document.getElementById('blockInspector').classList.remove('is-open')">×</button>
            </div>
            <div class="pb-inspector-empty" id="inspectorEmpty">
                <i class="fas fa-sliders-h"></i>
                <strong>Chọn một block để bắt đầu</strong>
                <p>Chọn block trên bản xem trước hoặc trong cấu trúc trang để chỉnh sửa cài đặt.</p>
            </div>
            <div id="blockEditForm"></div>
        </aside>
    </div>
</div>

<?php include('../template/script_footer.php'); ?>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>

<script>
const pageSlug = <?= json_encode($currentPage, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const pageBuilderApiUrl = new URL('../controller/c_pagebuilder.php', window.location.href).href;
let blockSelectionRequest = 0;
let selectedBlockId = null;

document.addEventListener('DOMContentLoaded', function() {
    const editorTabs = Array.from(document.querySelectorAll('[data-editor-panel]'));
    editorTabs.forEach((button, index) => {
        button.addEventListener('click', () => activateEditorPanel(button.dataset.editorPanel));
        button.addEventListener('keydown', event => {
            let nextIndex = index;
            if (event.key === 'ArrowRight') nextIndex = (index + 1) % editorTabs.length;
            if (event.key === 'ArrowLeft') nextIndex = (index - 1 + editorTabs.length) % editorTabs.length;
            if (event.key === 'Home') nextIndex = 0;
            if (event.key === 'End') nextIndex = editorTabs.length - 1;
            if (nextIndex === index) return;

            event.preventDefault();
            activateEditorPanel(editorTabs[nextIndex].dataset.editorPanel);
            editorTabs[nextIndex].focus();
        });
    });
    activateEditorPanel('layers');

    const blockSearch = document.getElementById('blockSearch');
    if (blockSearch) {
        blockSearch.addEventListener('input', filterBlockLibrary);
    }
    document.querySelectorAll('[data-block-filter]').forEach(button => {
        button.addEventListener('click', () => {
            document.querySelectorAll('[data-block-filter]').forEach(filter => {
                filter.setAttribute('aria-pressed', String(filter === button));
            });
            filterBlockLibrary();
        });
    });
    document.querySelectorAll('[data-block-search-item]').forEach(block => {
        block.addEventListener('dragstart', event => {
            event.dataTransfer.setData('application/x-page-builder-block', block.dataset.blockType);
            event.dataTransfer.effectAllowed = 'copy';
        });
    });
    document.querySelectorAll('.pb-preview-column[data-section]').forEach(column => {
        column.addEventListener('dragover', event => {
            const isBuilderBlock = Array.from(event.dataTransfer.types).includes('application/x-page-builder-block');
            if (!isBuilderBlock) return;
            event.preventDefault();
            event.dataTransfer.dropEffect = 'copy';
            column.classList.add('is-drop-target');
        });
        column.addEventListener('dragleave', event => {
            if (!column.contains(event.relatedTarget)) {
                column.classList.remove('is-drop-target');
            }
        });
        column.addEventListener('drop', event => {
            const blockType = event.dataTransfer.getData('application/x-page-builder-block');
            if (!blockType) return;
            event.preventDefault();
            column.classList.remove('is-drop-target');
            addBlockType(blockType, column.dataset.section);
        });
    });

    // Initialize sortable for each section
    ['left', 'center', 'right'].forEach(section => {
        const el = document.getElementById(`sortableBlocks-${section}`);
        if (el && window.Sortable) {
            Sortable.create(el, {
                animation: 150,
                handle: '.block-drag-handle',
                ghostClass: 'dragging',
                onEnd: () => saveBlockOrder()
            });
        }
    });
    updateHistoryButtons();

    const blockToSelect = sessionStorage.getItem('pageBuilderBlockToSelect');
    if (blockToSelect) {
        sessionStorage.removeItem('pageBuilderBlockToSelect');
        selectBlock(blockToSelect);
    }

    const notice = sessionStorage.getItem('pageBuilderNotice');
    if (notice) {
        sessionStorage.removeItem('pageBuilderNotice');
        try {
            const message = JSON.parse(notice);
            toast(message);
        } catch (error) {
            console.error('Unable to restore Page Builder notification', error);
        }
    }
});

function activateEditorPanel(panelName) {
    document.querySelectorAll('[data-editor-panel]').forEach(button => {
        const isActive = button.dataset.editorPanel === panelName;
        button.setAttribute('aria-selected', String(isActive));
        button.tabIndex = isActive ? 0 : -1;
    });
    document.querySelectorAll('[data-panel-content]').forEach(panel => {
        const isActive = panel.dataset.panelContent === panelName;
        panel.classList.toggle('is-active', isActive);
        panel.hidden = !isActive;
    });
}

function filterBlockLibrary() {
    const searchInput = document.getElementById('blockSearch');
    if (!searchInput) return;

    const query = searchInput.value.trim().toLocaleLowerCase('vi');
    const activeFilter = document.querySelector('[data-block-filter][aria-pressed="true"]');
    const category = activeFilter ? activeFilter.dataset.blockFilter : 'all';
    let visibleCount = 0;

    document.querySelectorAll('[data-block-search-item]').forEach(block => {
        const matchesQuery = block.dataset.search.toLocaleLowerCase('vi').includes(query);
        const matchesCategory = category === 'all' || block.dataset.category === category;
        block.hidden = !(matchesQuery && matchesCategory);
        if (!block.hidden) visibleCount++;
    });

    document.getElementById('blockSearchEmpty').hidden = visibleCount > 0;
}

function setSaveStatus(message, state = 'saved') {
    const status = document.getElementById('saveStatus');
    if (!status) return;
    status.textContent = message;
    status.dataset.state = state;
}

async function requestBuilder(action, values = {}, isMutation = false) {
    const body = new URLSearchParams();
    body.set('action', action);
    body.set('pageSlug', pageSlug);
    Object.entries(values).forEach(([key, value]) => {
        body.set(key, value !== null && typeof value === 'object' ? JSON.stringify(value) : String(value));
    });

    if (isMutation) setSaveStatus('Đang lưu…', 'saving');
    const response = await fetch(pageBuilderApiUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
        body: body.toString()
    });

    let data;
    try {
        data = await response.json();
    } catch (error) {
        if (isMutation) setSaveStatus('Không lưu được', 'error');
        throw new Error('Máy chủ trả về dữ liệu không hợp lệ');
    }

    if (!response.ok || !data.success) {
        if (isMutation) setSaveStatus('Không lưu được', 'error');
        throw new Error(data.message || `Yêu cầu thất bại (${response.status})`);
    }

    if (isMutation) setSaveStatus('Đã lưu', 'saved');
    return data;
}

async function uploadBuilderImage(formData) {
    formData.set('action', 'uploadImage');
    formData.set('pageSlug', pageSlug);
    const response = await fetch(pageBuilderApiUrl, { method: 'POST', body: formData });
    let data;
    try {
        data = await response.json();
    } catch (error) {
        throw new Error('Máy chủ trả về dữ liệu không hợp lệ');
    }
    if (!response.ok || !data.success) {
        throw new Error(data.message || `Tải ảnh thất bại (${response.status})`);
    }
    return data;
}

function showBuilderError(error, action) {
    setSaveStatus('Không lưu được', 'error');
    toast({
        title: 'Không thể hoàn tất',
        message: `${action}: ${error.message || 'Lỗi kết nối'}`,
        type: 'error'
    });
}

function setPreviewViewport(viewport) {
    const preview = document.getElementById('livePreview');
    if (!preview) return;
    preview.dataset.previewViewport = viewport;
    document.querySelectorAll('.preview-toolbar [data-viewport]').forEach(button => {
        button.setAttribute('aria-pressed', String(button.dataset.viewport === viewport));
    });
}

function moveBlock(button, direction) {
    const item = button.closest('.block-list-item');
    if (!item) return;
    const target = direction < 0 ? item.previousElementSibling : item.nextElementSibling;
    if (!target) return;
    if (direction < 0) {
        item.parentNode.insertBefore(item, target);
    } else {
        item.parentNode.insertBefore(target, item);
    }
    saveBlockOrder();
}

async function saveBlockOrder() {
    const allBlocks = [];
    ['left', 'center', 'right'].forEach(section => {
        const items = document.querySelectorAll(`#sortableBlocks-${section} .block-list-item`);
        items.forEach((item, idx) => {
            allBlocks.push({
                id: item.dataset.id,
                section: section,
                order: idx + 1
            });
        });
    });
    
    if (allBlocks.length === 0) return;

    try {
        const data = await requestBuilder('reorderBlocks', {blockOrder: allBlocks}, true);
        refreshPreview({
            title: data.historySaved ? 'Đã lưu' : 'Cảnh báo',
            message: data.historySaved ? 'Thứ tự block đã được cập nhật' : 'Thứ tự đã lưu nhưng không lưu được lịch sử hoàn tác',
            type: data.historySaved ? 'success' : 'warning'
        });
    } catch (error) {
        showBuilderError(error, 'Sắp xếp block');
        setTimeout(() => location.reload(), 1200);
    }
}

function changePage(slug) {
    if (slug) {
        window.location.href = `?${new URLSearchParams({page: slug})}`;
    }
}

function selectBlock(blockId) {
    selectedBlockId = blockId;
    const selectionRequest = ++blockSelectionRequest;
    document.querySelectorAll('.block-list-item, .preview-block-wrapper').forEach(item => {
        const isSelected = item.dataset.id === blockId || item.dataset.blockId === blockId;
        item.classList.toggle('is-selected', isSelected);
    });
    const inspector = document.getElementById('blockInspector');
    const inspectorEmpty = document.getElementById('inspectorEmpty');
    const inspectorTitle = document.getElementById('inspectorTitle');
    const inspectorSubtitle = document.getElementById('inspectorSubtitle');
    inspector.classList.add('is-open');
    inspectorEmpty.hidden = true;
    inspectorTitle.textContent = 'Đang tải cài đặt…';
    inspectorSubtitle.textContent = 'Vui lòng đợi';

    requestBuilder('getBlocks', {}, false)
    .then(data => {
        if (selectionRequest !== blockSelectionRequest) return;
        const block = Array.isArray(data.blocks) ? data.blocks.find(b => b.id === blockId) : null;
        if (!block) {
            throw new Error('Không tìm thấy block');
        }
        
        let form = '<div class="form-section"><h6>Sửa: ' + block.type + '</h6>';
        const blockData = block.data;
        const section = block.section || 'center';
        const sectionLabels = {left: 'Thanh bên trái', center: 'Nội dung chính', right: 'Thanh bên phải'};
        inspectorTitle.textContent = 'Cài đặt: ' + block.type;
        inspectorSubtitle.textContent = sectionLabels[section] || sectionLabels.center;
        
        switch(block.type) {
            case 'banner':
                form += `
                    <input type="text" class="form-control block-field mb-2" name="title" value="${esc(blockData.title)}" placeholder="Tiêu đề">
                    <input type="text" class="form-control block-field mb-2" name="subtitle" value="${esc(blockData.subtitle)}" placeholder="Mô tả">
                    <input type="text" class="form-control block-field mb-2" name="buttonText" value="${esc(blockData.buttonText)}" placeholder="Text nút">
                    
                    <label style="font-size: 11px; font-weight: bold; display: block; margin-bottom: 6px;">Ảnh nền:</label>
                    <div class="input-group mb-2" style="gap: 5px;">
                        <input type="text" class="form-control block-field" name="backgroundImage" value="${esc(blockData.backgroundImage)}" placeholder="URL hoặc chọn">
                        <button class="btn btn-outline-primary btn-sm" type="button" onclick="openImageUpload('${blockId}', 'backgroundImage')">Chọn ảnh</button>
                    </div>
                    ${blockData.backgroundImage ? `<img src="${esc(blockData.backgroundImage)}" style="max-width: 100%; border-radius: 4px;">` : ''}
                    
                    <button class="btn btn-success w-100 btn-sm mt-2" onclick="saveBlock('${blockId}')">Lưu</button>
                `;
                break;
            case 'featured_products':
                form += `
                    <input type="text" class="form-control block-field mb-2" name="title" value="${esc(blockData.title)}" placeholder="Tiêu đề">
                    <textarea class="form-control block-field" name="description" placeholder="Mô tả" rows="2">${esc(blockData.description)}</textarea>
                    <button class="btn btn-success w-100 btn-sm mt-2" onclick="saveBlock('${blockId}')">Lưu</button>
                `;
                break;
            case 'announcement':
                form += `
                    <div class="form-check mb-2">
                        <input type="checkbox" class="form-check-input block-field" name="enabled" ${blockData.enabled ? 'checked' : ''}>
                        <label class="form-check-label">Kích hoạt</label>
                    </div>
                    <textarea class="form-control block-field mb-2" name="message" placeholder="Nội dung" rows="2">${esc(blockData.message)}</textarea>
                    <select class="form-select block-field mb-2" name="type">
                        <option ${blockData.type === 'info' ? 'selected' : ''}>info</option>
                        <option ${blockData.type === 'success' ? 'selected' : ''}>success</option>
                        <option ${blockData.type === 'warning' ? 'selected' : ''}>warning</option>
                        <option ${blockData.type === 'danger' ? 'selected' : ''}>danger</option>
                    </select>
                    <button class="btn btn-success w-100 btn-sm" onclick="saveBlock('${blockId}')">Lưu</button>
                `;
                break;
            case 'text':
            case 'html':
                form += `
                    <textarea class="form-control block-field" name="content" placeholder="Nội dung" rows="4">${esc(blockData.content)}</textarea>
                    <button class="btn btn-success w-100 btn-sm mt-2" onclick="saveBlock('${blockId}')">Lưu</button>
                `;
                break;
            case 'hero':
                form += `
                    <input type="text" class="form-control block-field mb-2" name="title" value="${esc(blockData.title)}" placeholder="Tiêu đề chính">
                    <textarea class="form-control block-field mb-2" name="subtitle" placeholder="Tiêu đề phụ" rows="2">${esc(blockData.subtitle)}</textarea>
                    <input type="text" class="form-control block-field mb-2" name="buttonText" value="${esc(blockData.buttonText)}" placeholder="Text nút">
                    <input type="text" class="form-control block-field mb-2" name="buttonLink" value="${esc(blockData.buttonLink)}" placeholder="Link">
                    <label style="font-size: 11px; font-weight: bold; display: block; margin-bottom: 6px;">Ảnh nền:</label>
                    <div class="input-group mb-2" style="gap: 5px;">
                        <input type="text" class="form-control block-field" name="backgroundImage" value="${esc(blockData.backgroundImage)}" placeholder="URL">
                        <button class="btn btn-outline-primary btn-sm" type="button" onclick="openImageUpload('${blockId}', 'backgroundImage')">Chọn</button>
                    </div>
                    ${blockData.backgroundImage ? `<img src="${esc(blockData.backgroundImage)}" style="max-width: 100%;">` : ''}
                    <button class="btn btn-success w-100 btn-sm mt-2" onclick="saveBlock('${blockId}')">Lưu</button>
                `;
                break;
            case 'contact':
                form += `
                    <input type="text" class="form-control block-field mb-2" name="title" value="${esc(blockData.title)}" placeholder="Tiêu đề">
                    <textarea class="form-control block-field mb-2" name="description" placeholder="Mô tả" rows="2">${esc(blockData.description)}</textarea>
                    <input type="email" class="form-control block-field mb-2" name="email" value="${esc(blockData.email)}" placeholder="Email để nhận liên hệ">
                    <input type="text" class="form-control block-field mb-2" name="phone" value="${esc(blockData.phone)}" placeholder="Số điện thoại">
                    <input type="text" class="form-control block-field mb-2" name="address" value="${esc(blockData.address)}" placeholder="Địa chỉ">
                    <button class="btn btn-success w-100 btn-sm mt-2" onclick="saveBlock('${blockId}')">Lưu</button>
                `;
                break;
            case 'testimonials':
                form += `
                    <input type="text" class="form-control block-field mb-2" name="title" value="${esc(blockData.title)}" placeholder="Tiêu đề">
                    <textarea class="form-control block-field mb-2" name="content" placeholder="Nội dung nhận xét, cách nhau bởi dòng mới" rows="4">${esc(blockData.content)}</textarea>
                    <button class="btn btn-success w-100 btn-sm mt-2" onclick="saveBlock('${blockId}')">Lưu</button>
                `;
                break;
            case 'richtext':
                form += `
                    <div id="richTextEditor-${blockId}" class="form-section" style="height: 300px; margin-bottom: 10px;"></div>
                    <input type="hidden" class="block-field" name="content">
                    <button class="btn btn-success w-100 btn-sm mt-2" onclick="saveRichTextBlock('${blockId}')">Lưu</button>
                `;
                setTimeout(() => {
                    if (!window.Quill) {
                        showBuilderError(new Error('Không tải được trình soạn thảo Rich Text'), 'Mở block');
                        return;
                    }
                    const quill = new Quill(`#richTextEditor-${blockId}`, {
                        theme: 'snow',
                        modules: {
                            toolbar: [
                                [{ 'header': [1, 2, 3, false] }],
                                ['bold', 'italic', 'underline', 'strike'],
                                ['blockquote', 'code-block'],
                                [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                                ['link', 'image'],
                                ['clean']
                            ]
                        }
                    });
                    quill.root.innerHTML = blockData.content || '';
                    window[`quillEditor_${blockId}`] = quill;
                }, 100);
                break;
            case 'gallery':
                form += `
                    <div class="form-section">
                        <h6>Cài đặt</h6>
                        <label style="font-size: 11px; font-weight: bold; display: block; margin-bottom: 6px;">Số cột</label>
                        <select class="form-select form-select-sm block-field mb-3" name="columns">
                            <option value="1" ${blockData.columns === 1 ? 'selected' : ''}>1 cột</option>
                            <option value="2" ${blockData.columns === 2 ? 'selected' : ''}>2 cột</option>
                            <option value="3" ${blockData.columns === 3 ? 'selected' : ''}>3 cột</option>
                        </select>
                        
                        <h6>Hình ảnh</h6>
                        <div id="galleryImages-${blockId}" class="mb-3"></div>
                        <button type="button" class="btn btn-outline-primary btn-sm w-100 mb-2" onclick="addGalleryImage('${blockId}')">
                            <i class="fas fa-plus"></i> Thêm hình ảnh
                        </button>
                    </div>
                    <button class="btn btn-success w-100 btn-sm mt-2" onclick="saveGalleryBlock('${blockId}')">Lưu</button>
                `;
                setTimeout(() => renderGalleryImages('${blockId}', blockData.images || []), 100);
                break;
        }
        
        form += '</div>';
        document.getElementById('blockEditForm').innerHTML = form;
        const firstField = document.querySelector('#blockEditForm .block-field');
        if (firstField) firstField.focus({preventScroll: true});
    })
    .catch(error => {
        if (selectionRequest === blockSelectionRequest) {
            inspectorEmpty.hidden = false;
            inspectorTitle.textContent = 'Cài đặt block';
            inspectorSubtitle.textContent = 'Không thể tải block';
            showBuilderError(error, 'Tải block');
        }
    });
}

function saveBlock(blockId) {
    const fields = document.querySelectorAll('#blockEditForm .block-field');
    const data = {};
    fields.forEach(f => {
        data[f.name] = f.type === 'checkbox' ? f.checked : f.value;
    });
    
    requestBuilder('updateBlock', {blockId, data}, true)
        .then(data => refreshPreview({
            title: data.historySaved ? 'Đã lưu' : 'Cảnh báo',
            message: data.historySaved ? 'Block đã được cập nhật' : 'Block đã lưu nhưng không lưu được lịch sử hoàn tác',
            type: data.historySaved ? 'success' : 'warning'
        }))
        .catch(error => showBuilderError(error, 'Lưu block'));
}

function addBlockType(type, section = 'center') {
    const defaults = {
        banner: {title: 'Banner', subtitle: '', buttonText: 'Mua ngay', backgroundImage: ''},
        featured_products: {title: 'Sản phẩm nổi bật', description: ''},
        announcement: {message: '', type: 'info', enabled: true},
        vouchers: {title: 'Vouchers', description: ''},
        text: {content: 'Nội dung ở đây'},
        html: {content: '<p>HTML code</p>'},
        hero: {title: 'Chào mừng', subtitle: 'Mô tả ngắn gọn', buttonText: 'Bắt đầu', buttonLink: '#', backgroundImage: ''},
        contact: {title: 'Liên hệ với chúng tôi', description: 'Chúng tôi rất sẵn lòng nghe từ bạn', email: '', phone: '', address: ''},
        testimonials: {title: 'Nhận xét từ khách hàng', content: 'Nhận xét 1\nNhận xét 2\nNhận xét 3'},
        richtext: {content: '<p>Nhập nội dung của bạn ở đây</p>'},
        gallery: {columns: 3, images: []}
    };
    
    if (!defaults[type]) {
        toast({title: 'Lỗi', message: 'Loại block không được hỗ trợ', type: 'error'});
        return;
    }

    requestBuilder('addBlock', {type, section, data: defaults[type]}, true)
        .then(data => refreshPreview({
            title: data.historySaved ? 'Đã thêm' : 'Cảnh báo',
            message: data.historySaved ? 'Block mới đã được thêm' : 'Block đã thêm nhưng không lưu được lịch sử hoàn tác',
            type: data.historySaved ? 'success' : 'warning'
        }))
        .catch(error => showBuilderError(error, 'Thêm block'));
}

function addBlockPattern(pattern) {
    const existingCenterBlocks = document.querySelectorAll('#sortableBlocks-center .block-list-item').length;
    if (existingCenterBlocks > 0 && !confirm('Bố cục mẫu sẽ được thêm vào cuối khu vực giữa. Tiếp tục chèn?')) {
        return;
    }

    requestBuilder('addBlockPattern', {pattern}, true)
        .then(data => refreshPreview({
            title: data.historySaved ? 'Đã chèn bố cục' : 'Cảnh báo',
            message: data.historySaved
                ? `${data.blockCount} block đã được thêm; có thể hoàn tác bằng nút Undo`
                : `${data.blockCount} block đã thêm nhưng không lưu được lịch sử hoàn tác`,
            type: data.historySaved ? 'success' : 'warning'
        }))
        .catch(error => showBuilderError(error, 'Chèn bố cục mẫu'));
}

function deleteBlock(blockId) {
    if (!confirm('Xóa block này?')) return;
    requestBuilder('deleteBlock', {blockId}, true)
        .then(data => refreshPreview({
            title: data.historySaved ? 'Đã xóa' : 'Cảnh báo',
            message: data.historySaved ? 'Block đã được xóa' : 'Block đã xóa nhưng không lưu được lịch sử hoàn tác',
            type: data.historySaved ? 'success' : 'warning'
        }))
        .catch(error => showBuilderError(error, 'Xóa block'));
}

function duplicateBlock(blockId) {
    requestBuilder('duplicateBlock', {blockId}, true)
        .then(data => {
            sessionStorage.setItem('pageBuilderBlockToSelect', data.blockId);
            refreshPreview({
                title: data.historySaved ? 'Đã nhân bản' : 'Cảnh báo',
                message: data.historySaved
                    ? 'Bản sao đã được đặt ngay sau block gốc'
                    : 'Block đã được nhân bản nhưng không lưu được lịch sử hoàn tác',
                type: data.historySaved ? 'success' : 'warning'
            });
        })
        .catch(error => showBuilderError(error, 'Nhân bản block'));
}

function refreshPreview(notice) {
    if (notice) {
        sessionStorage.setItem('pageBuilderNotice', JSON.stringify(notice));
    }
    setTimeout(() => location.reload(), 500);
}

function openImageUpload(blockId, fieldName) {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/*';
    input.onchange = (e) => uploadImage(e, blockId, fieldName);
    input.click();
}

function uploadImage(event, blockId, fieldName) {
    const file = event.target.files[0];
    if (!file) return;
    
    if (file.size > 5 * 1024 * 1024) {
        toast({title: 'Lỗi', message: 'File quá lớn (max 5MB)', type: 'error'});
        return;
    }
    
    const formData = new FormData();
    formData.append('image', file);
    
    toast({title: 'Đang tải', message: 'Vui lòng chờ...', type: 'info'});
    
    uploadBuilderImage(formData)
    .then(data => {
            const targetInput = document.querySelector(`#blockEditForm [name="${fieldName}"]`) || document.querySelector(`[name="${fieldName}"]`);
            if (targetInput) targetInput.value = data.imageUrl;
            const img = document.querySelector('#blockEditForm .form-section img') || document.querySelector('.form-section img');
            if (img) {
                img.src = data.imageUrl;
            }
            toast({title: 'Thành công', message: 'Tải ảnh thành công', type: 'success'});
        })
    .catch(error => showBuilderError(error, 'Tải ảnh'));
}

function esc(text) {
    const div = document.createElement('div');
    div.textContent = text === null || text === undefined ? '' : String(text);
    return div.innerHTML;
}

// ===== RICH TEXT BLOCK =====
function saveRichTextBlock(blockId) {
    const quill = window[`quillEditor_${blockId}`];
    if (!quill) {
        toast({title: 'Lỗi', message: 'Editor chưa sẵn sàng', type: 'error'});
        return;
    }
    
    const content = quill.root.innerHTML;
    const data = { content };
    
    requestBuilder('updateBlock', {blockId, data}, true)
        .then(result => refreshPreview({
            title: result.historySaved ? 'Đã lưu' : 'Cảnh báo',
            message: result.historySaved ? 'Nội dung Rich Text đã được cập nhật' : 'Nội dung đã lưu nhưng không lưu được lịch sử hoàn tác',
            type: result.historySaved ? 'success' : 'warning'
        }))
        .catch(error => showBuilderError(error, 'Lưu Rich Text'));
}

// ===== GALLERY BLOCK =====
function addGalleryImage(blockId) {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/*';
    input.onchange = (e) => uploadGalleryImage(e, blockId);
    input.click();
}

function uploadGalleryImage(event, blockId) {
    const file = event.target.files[0];
    if (!file) return;

    if (file.size > 5 * 1024 * 1024) {
        toast({title: 'Lỗi', message: 'File quá lớn (max 5MB)', type: 'error'});
        return;
    }

    const formData = new FormData();
    formData.append('image', file);
    
    uploadBuilderImage(formData)
    .then(data => {
        if (!window[`galleryImages_${blockId}`]) {
            window[`galleryImages_${blockId}`] = [];
        }
        window[`galleryImages_${blockId}`].push({ url: data.imageUrl, caption: '' });
        renderGalleryImages(blockId, window[`galleryImages_${blockId}`]);
    })
    .catch(error => showBuilderError(error, 'Tải ảnh thư viện'));
}

function renderGalleryImages(blockId, images) {
    images = Array.isArray(images) ? images : [];
    window[`galleryImages_${blockId}`] = images;
    let html = '';
    images.forEach((img, idx) => {
        html += `
            <div class="gallery-preview" style="border: 1px solid #ddd; padding: 10px; border-radius: 4px; margin-bottom: 10px;">
                <div style="width: 100%; min-height: 250px; background: #fff; display: flex; align-items: center; justify-content: center; margin-bottom: 8px; border-radius: 3px; overflow: auto;">
                    <img src="${esc(img.url)}" style="max-width: 100%; max-height: 250px; object-fit: contain;">
                </div>
                <input type="text" class="form-control form-control-sm mb-2" value="${esc(img.caption)}" placeholder="Chú thích" onchange="updateGalleryCaption('${blockId}', ${idx}, this.value)">
                <button type="button" class="btn btn-sm btn-danger w-100" onclick="removeGalleryImage('${blockId}', ${idx})">Xóa</button>
            </div>
        `;
    });
    const container = document.getElementById(`galleryImages-${blockId}`);
    if (container) {
        container.innerHTML = html || '<p class="text-muted small">Chưa có hình ảnh</p>';
    }
}

function updateGalleryCaption(blockId, index, caption) {
    const images = window[`galleryImages_${blockId}`];
    if (images && images[index]) images[index].caption = caption;
}

function removeGalleryImage(blockId, index) {
    const images = window[`galleryImages_${blockId}`];
    if (!images || !images[index]) return;
    images.splice(index, 1);
    renderGalleryImages(blockId, images);
}

function saveGalleryBlock(blockId) {
    const columnsEl = document.querySelector('#blockEditForm [name="columns"]') || document.querySelector('[name="columns"]');
    const columns = columnsEl ? parseInt(columnsEl.value || 1, 10) : 1;
    const images = window[`galleryImages_${blockId}`] || [];
    
    const data = { columns, images };
    
    requestBuilder('updateBlock', {blockId, data}, true)
        .then(result => refreshPreview({
            title: result.historySaved ? 'Đã lưu' : 'Cảnh báo',
            message: result.historySaved ? 'Thư viện ảnh đã được cập nhật' : 'Thư viện đã lưu nhưng không lưu được lịch sử hoàn tác',
            type: result.historySaved ? 'success' : 'warning'
        }))
        .catch(error => showBuilderError(error, 'Lưu thư viện ảnh'));
}

// ===== UNDO/REDO =====
function undoAction() {
    requestBuilder('undo', {}, true)
        .then(() => refreshPreview({title: 'Hoàn tác', message: 'Đã hoàn tác thay đổi', type: 'success'}))
        .catch(error => showBuilderError(error, 'Hoàn tác'));
}

function redoAction() {
    requestBuilder('redo', {}, true)
        .then(() => refreshPreview({title: 'Làm lại', message: 'Đã làm lại thay đổi', type: 'success'}))
        .catch(error => showBuilderError(error, 'Làm lại'));
}

function updateHistoryButtons() {
    requestBuilder('getHistoryState', {}, false)
    .then(d => {
        if (d.state) {
            document.getElementById('undoBtn').disabled = !d.state.canUndo;
            document.getElementById('redoBtn').disabled = !d.state.canRedo;
        }
    })
    .catch(error => showBuilderError(error, 'Tải trạng thái hoàn tác'));
}

document.addEventListener('keydown', function(event) {
    const key = event.key.toLowerCase();
    const modifierPressed = event.ctrlKey || event.metaKey;

    if (modifierPressed && key === 'k') {
        event.preventDefault();
        activateEditorPanel('insert');
        const searchInput = document.getElementById('blockSearch');
        if (searchInput) searchInput.focus();
        return;
    }

    const target = event.target;
    if (target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) return;
    if (!modifierPressed) return;

    if (key === 'd' && selectedBlockId && !event.repeat) {
        event.preventDefault();
        duplicateBlock(selectedBlockId);
        return;
    }
    if (key === 'y' || (key === 'z' && event.shiftKey)) {
        event.preventDefault();
        redoAction();
        return;
    }
    if (key !== 'z') return;

    event.preventDefault();
    undoAction();
});
</script>

