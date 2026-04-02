<?php
/**
 * Template: Docs Dashboard
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$docs_categories = get_terms( [
    'taxonomy'   => 'doc_category',
    'hide_empty' => false,
    'orderby'    => 'name',
    'order'      => 'ASC',
] );
?>
<div class="docs-dash-wrap" id="docs-dash-wrap">

    <!-- ── Header ─────────────────────────────────────────── -->
    <div class="docs-dash-header">
        <div class="docs-dash-header-left">
            <div class="docs-dash-logo">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            </div>
            <div>
                <h1 class="docs-dash-title">Docs Dashboard</h1>
                <p class="docs-dash-subtitle">Manage your documentation structure</p>
            </div>
        </div>
        <button class="docs-btn docs-btn-primary" id="btn-new-doc">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            New Doc
        </button>
    </div>

    <!-- ── Toast ──────────────────────────────────────────── -->
    <div class="docs-toast" id="docs-toast"></div>

    <!-- ── Main Grid ──────────────────────────────────────── -->
    <div class="docs-dash-grid">

        <!-- Left: Categories Panel -->
        <div class="docs-dash-panel" id="panel-categories">
            <div class="docs-panel-head">
                <h2>Categories</h2>
                <button class="docs-btn docs-btn-sm docs-btn-ghost" id="btn-add-cat" title="Add Category">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Add
                </button>
            </div>

            <!-- Add category inline form -->
            <div class="docs-inline-form" id="add-cat-form" style="display:none;">
                <input type="text" id="new-cat-name" class="docs-input" placeholder="Category name…" />
                <div class="docs-inline-form-actions">
                    <button class="docs-btn docs-btn-primary docs-btn-sm" id="btn-save-cat">Save</button>
                    <button class="docs-btn docs-btn-ghost docs-btn-sm" id="btn-cancel-cat">Cancel</button>
                </div>
            </div>

            <!-- Category list -->
            <ul class="docs-cat-list" id="cat-list">
                <li class="docs-cat-item <?php echo empty( $docs_categories ) ? '' : 'is-active'; ?>" data-cat-id="0">
                    <span class="docs-cat-name">All Docs</span>
                    <span class="docs-cat-count" id="all-docs-count">—</span>
                </li>
                <?php if ( ! empty( $docs_categories ) && ! is_wp_error( $docs_categories ) ) : ?>
                    <?php foreach ( $docs_categories as $cat ) : ?>
                        <li class="docs-cat-item" data-cat-id="<?php echo esc_attr( $cat->term_id ); ?>">
                            <span class="docs-cat-name" data-term-id="<?php echo esc_attr( $cat->term_id ); ?>"><?php echo esc_html( $cat->name ); ?></span>
                            <div class="docs-cat-meta">
                                <span class="docs-cat-count"><?php echo esc_html( $cat->count ); ?></span>
                                <div class="docs-cat-actions">
                                    <button class="docs-icon-btn btn-rename-cat" title="Rename" data-term-id="<?php echo esc_attr( $cat->term_id ); ?>">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    </button>
                                    <button class="docs-icon-btn btn-delete-cat" title="Delete" data-term-id="<?php echo esc_attr( $cat->term_id ); ?>" data-name="<?php echo esc_attr( $cat->name ); ?>">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                                    </button>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>

        <!-- Right: Docs Panel -->
        <div class="docs-dash-panel docs-dash-panel-main" id="panel-docs">
            <div class="docs-panel-head">
                <div class="docs-panel-head-left">
                    <h2 id="docs-panel-title">All Docs</h2>
                    <span class="docs-doc-count-badge" id="docs-count-badge">0</span>
                </div>
                <div class="docs-panel-head-right">
                    <div class="docs-search-bar">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" id="docs-filter-input" class="docs-input docs-input-sm" placeholder="Filter docs…" />
                    </div>
                </div>
            </div>

            <!-- Docs drag-to-reorder list -->
            <div class="docs-list-wrap" id="docs-list-wrap">
                <div class="docs-list-loading" id="docs-list-loading">
                    <div class="docs-list-spinner"></div>
                    <span>Loading docs…</span>
                </div>
                <ul class="docs-list" id="docs-list"></ul>
                <div class="docs-list-empty" id="docs-list-empty" style="display:none;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    <p>No docs in this category yet.</p>
                    <button class="docs-btn docs-btn-primary docs-btn-sm" id="btn-empty-new-doc">Create First Doc</button>
                </div>
            </div>

            <div class="docs-reorder-hint" id="docs-reorder-hint" style="display:none;">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                Drag rows to reorder. Changes save automatically.
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════
         Doc Editor Modal
    ═══════════════════════════════════════════════════════ -->
    <div class="docs-modal-overlay" id="doc-modal-overlay" style="display:none;">
        <div class="docs-modal" id="doc-modal">
            <div class="docs-modal-header">
                <h2 class="docs-modal-title" id="modal-heading">New Doc</h2>
                <button class="docs-modal-close" id="btn-close-modal" type="button">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <div class="docs-modal-body">
                <input type="hidden" id="modal-post-id" value="" />

                <!-- Row 1: Title + Category -->
                <div class="docs-form-row">
                    <div class="docs-form-group docs-form-group-grow">
                        <label class="docs-label" for="modal-title">Title <span class="req">*</span></label>
                        <input type="text" id="modal-title" class="docs-input" placeholder="e.g. System Requirement" />
                    </div>
                    <div class="docs-form-group">
                        <label class="docs-label" for="modal-category">Category</label>
                        <select id="modal-category" class="docs-select">
                            <option value="0">— Uncategorized —</option>
                            <?php if ( ! empty( $docs_categories ) && ! is_wp_error( $docs_categories ) ) : ?>
                                <?php foreach ( $docs_categories as $cat ) : ?>
                                    <option value="<?php echo esc_attr( $cat->term_id ); ?>"><?php echo esc_html( $cat->name ); ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="docs-form-group docs-form-group-narrow">
                        <label class="docs-label" for="modal-status">Status</label>
                        <select id="modal-status" class="docs-select">
                            <option value="publish">Published</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                    <div class="docs-form-group docs-form-group-narrow">
                        <label class="docs-label" for="modal-order">Order</label>
                        <input type="number" id="modal-order" class="docs-input" value="0" min="0" />
                    </div>
                </div>

                <!-- Editor -->
                <div class="docs-form-group docs-editor-wrap">
                    <label class="docs-label">Content</label>
                    <div id="docs-editor-container">
                        <?php
                        wp_editor( '', 'docs_modal_editor', [
                            'textarea_name' => 'docs_modal_editor',
                            'textarea_rows' => 18,
                            'media_buttons' => true,
                            'teeny'         => false,
                            'quicktags'     => true,
                        ] );
                        ?>
                    </div>
                </div>
            </div>

            <div class="docs-modal-footer">
                <button class="docs-btn docs-btn-ghost" id="btn-cancel-modal" type="button">Cancel</button>
                <button class="docs-btn docs-btn-primary" id="btn-save-doc" type="button">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    Save Doc
                </button>
            </div>
        </div>
    </div>

    <!-- Confirm Delete Modal -->
    <div class="docs-modal-overlay docs-confirm-overlay" id="confirm-overlay" style="display:none;">
        <div class="docs-confirm-box">
            <div class="docs-confirm-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
            </div>
            <h3 id="confirm-title">Delete Doc?</h3>
            <p id="confirm-msg">This action cannot be undone.</p>
            <div class="docs-confirm-actions">
                <button class="docs-btn docs-btn-ghost" id="btn-confirm-cancel">Cancel</button>
                <button class="docs-btn docs-btn-danger" id="btn-confirm-ok">Delete</button>
            </div>
        </div>
    </div>

</div><!-- .docs-dash-wrap -->
