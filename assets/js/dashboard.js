/**
 * Docs Dashboard — dashboard.js
 */
(function ($) {
    'use strict';

    /* ── State ──────────────────────────────────────────────── */
    var state = {
        activeCatId: 0,
        docs:        [],
        editingDocId: null,
        confirmCallback: null,
    };

    /* ── Init ───────────────────────────────────────────────── */
    $(function () {
        loadDocs(0);
        updateAllCount();
        bindCategoryEvents();
        bindDocEvents();
        bindModalEvents();
        bindFilterEvents();
        initSortable();
    });

    /* ═══════════════════════════════════════════════════════════
       TOAST
    ═══════════════════════════════════════════════════════════ */
    function toast(msg, type) {
        var $t = $('#docs-toast');
        $t.removeClass('toast-success toast-error toast-info is-visible')
          .addClass('toast-' + (type || 'info'))
          .text(msg)
          .addClass('is-visible');
        setTimeout(function () { $t.removeClass('is-visible'); }, 3000);
    }

    /* ═══════════════════════════════════════════════════════════
       CATEGORIES
    ═══════════════════════════════════════════════════════════ */
    function bindCategoryEvents() {

        // Select category
        $(document).on('click', '.docs-cat-item', function (e) {
            if ($(e.target).closest('.docs-cat-actions').length) return;
            var catId = parseInt($(this).data('cat-id'), 10);
            selectCategory(catId);
        });

        // Show add form
        $('#btn-add-cat').on('click', function () {
            var $form = $('#add-cat-form');
            $form.toggle();
            if ($form.is(':visible')) $('#new-cat-name').focus();
        });

        // Cancel add
        $('#btn-cancel-cat').on('click', function () {
            $('#add-cat-form').hide();
            $('#new-cat-name').val('');
        });

        // Save new category
        $('#btn-save-cat').on('click', createCategory);
        $('#new-cat-name').on('keydown', function (e) {
            if (e.key === 'Enter') createCategory();
            if (e.key === 'Escape') { $('#add-cat-form').hide(); $(this).val(''); }
        });

        // Delete category
        $(document).on('click', '.btn-delete-cat', function (e) {
            e.stopPropagation();
            var termId = $(this).data('term-id');
            var name   = $(this).closest('.docs-cat-item').find('.docs-cat-name').text();
            showConfirm(
                'Delete "' + name + '"?',
                'All docs in this category will become uncategorized.',
                function () { deleteCategory(termId); }
            );
        });

        // Rename category — click pencil
        $(document).on('click', '.btn-rename-cat', function (e) {
            e.stopPropagation();
            var termId   = $(this).data('term-id');
            var $nameEl  = $(this).closest('.docs-cat-item').find('.docs-cat-name');
            var current  = $nameEl.text();

            var $input = $('<input>')
                .addClass('docs-cat-rename-input')
                .val(current)
                .on('blur keydown', function (ev) {
                    if (ev.type === 'blur' || ev.key === 'Enter') {
                        var newName = $(this).val().trim();
                        if (newName && newName !== current) {
                            renameCategory(termId, newName, $nameEl);
                        } else {
                            $nameEl.show();
                            $(this).remove();
                        }
                    }
                    if (ev.key === 'Escape') {
                        $nameEl.show();
                        $(this).remove();
                    }
                });

            $nameEl.hide().after($input);
            $input.focus().select();
        });
    }

    function selectCategory(catId) {
        state.activeCatId = catId;
        $('.docs-cat-item').removeClass('is-active');
        $('.docs-cat-item[data-cat-id="' + catId + '"]').addClass('is-active');
        var title = catId === 0
            ? 'All Docs'
            : $('.docs-cat-item[data-cat-id="' + catId + '"] .docs-cat-name').text();
        $('#docs-panel-title').text(title);
        $('#docs-filter-input').val('');
        loadDocs(catId);
    }

    function createCategory() {
        var name = $('#new-cat-name').val().trim();
        if (!name) return;

        ajax('docs_dash_create_category', { name: name }, function (data) {
            $('#add-cat-form').hide();
            $('#new-cat-name').val('');
            appendCatToList(data);
            updateAllCount();
            toast('Category created!', 'success');
        });
    }

    function deleteCategory(termId) {
        ajax('docs_dash_delete_category', { term_id: termId }, function () {
            $('.docs-cat-item[data-cat-id="' + termId + '"]').remove();
            if (state.activeCatId === termId) selectCategory(0);
            updateAllCount();
            toast('Category deleted.', 'info');
        });
    }

    function renameCategory(termId, newName, $nameEl) {
        ajax('docs_dash_rename_category', { term_id: termId, name: newName }, function () {
            $nameEl.text(newName).show();
            $nameEl.siblings('.docs-cat-rename-input').remove();
            // Update modal dropdown too
            $('#modal-category option[value="' + termId + '"]').text(newName);
            toast('Category renamed.', 'success');
        }, function () {
            $nameEl.show();
            $nameEl.siblings('.docs-cat-rename-input').remove();
        });
    }

    function appendCatToList(cat) {
        var html = '<li class="docs-cat-item" data-cat-id="' + cat.id + '">' +
            '<span class="docs-cat-name" data-term-id="' + cat.id + '">' + escHtml(cat.name) + '</span>' +
            '<div class="docs-cat-meta">' +
                '<span class="docs-cat-count">0</span>' +
                '<div class="docs-cat-actions">' +
                    '<button class="docs-icon-btn btn-rename-cat" title="Rename" data-term-id="' + cat.id + '">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>' +
                    '</button>' +
                    '<button class="docs-icon-btn btn-delete-cat" title="Delete" data-term-id="' + cat.id + '" data-name="' + escHtml(cat.name) + '">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>' +
                    '</button>' +
                '</div>' +
            '</div>' +
        '</li>';
        $('#cat-list').append(html);

        // Also add to modal select
        $('#modal-category').append('<option value="' + cat.id + '">' + escHtml(cat.name) + '</option>');
    }

    function updateAllCount() {
        ajax('docs_dash_get_docs', { cat_id: 0 }, function (data) {
            $('#all-docs-count').text(data.length);
        });
    }

    /* ═══════════════════════════════════════════════════════════
       DOCS LIST
    ═══════════════════════════════════════════════════════════ */
    function loadDocs(catId) {
        var $list    = $('#docs-list');
        var $loading = $('#docs-list-loading');
        var $empty   = $('#docs-list-empty');
        var $hint    = $('#docs-reorder-hint');

        $list.html('');
        $empty.hide();
        $hint.hide();
        $loading.show();

        ajax('docs_dash_get_docs', { cat_id: catId }, function (data) {
            $loading.hide();
            state.docs = data;

            if (!data.length) {
                $empty.show();
                $('#docs-count-badge').text(0);
                return;
            }

            renderDocList(data);
            $('#docs-count-badge').text(data.length);
            $hint.show();
        });
    }

    function renderDocList(docs) {
        var $list = $('#docs-list');
        $list.html('');
        $.each(docs, function (i, doc) {
            $list.append(buildDocRow(doc, i));
        });
        initSortable();
    }

    function buildDocRow(doc, index) {
        var cats = doc.cats && doc.cats.length
            ? $.map(doc.cats, function (c) { return '<span class="docs-cat-tag">' + escHtml(c) + '</span>'; }).join('')
            : '<span class="docs-cat-tag" style="background:#f3f4f6;color:#9ca3af;">Uncategorized</span>';

        return $(
            '<li class="docs-list-item" data-post-id="' + doc.id + '">' +
                '<span class="docs-drag-handle" title="Drag to reorder">' +
                    '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="5" r="1" fill="currentColor"/><circle cx="9" cy="12" r="1" fill="currentColor"/><circle cx="9" cy="19" r="1" fill="currentColor"/><circle cx="15" cy="5" r="1" fill="currentColor"/><circle cx="15" cy="12" r="1" fill="currentColor"/><circle cx="15" cy="19" r="1" fill="currentColor"/></svg>' +
                '</span>' +
                '<span class="docs-order-num">' + (index + 1) + '</span>' +
                '<span class="docs-list-title" title="' + escHtml(doc.title) + '">' + escHtml(doc.title) + '</span>' +
                '<span class="docs-list-cats">' + cats + '</span>' +
                '<span class="docs-status-badge status-' + doc.status + '">' + (doc.status === 'publish' ? 'Published' : 'Draft') + '</span>' +
                '<div class="docs-list-actions">' +
                    '<button class="docs-icon-btn btn-edit-doc" title="Edit" data-post-id="' + doc.id + '">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>' +
                    '</button>' +
                    '<a class="docs-icon-btn" href="' + escHtml(doc.url) + '" target="_blank" title="View">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>' +
                    '</a>' +
                    '<button class="docs-icon-btn btn-delete-doc" title="Delete" data-post-id="' + doc.id + '" data-title="' + escHtml(doc.title) + '">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>' +
                    '</button>' +
                '</div>' +
            '</li>'
        );
    }

    function bindDocEvents() {
        // Edit
        $(document).on('click', '.btn-edit-doc', function () {
            var postId = parseInt($(this).data('post-id'), 10);
            var doc    = findDoc(postId);
            if (doc) openModal(doc);
        });

        // Delete
        $(document).on('click', '.btn-delete-doc', function () {
            var postId = parseInt($(this).data('post-id'), 10);
            var title  = $(this).data('title');
            showConfirm(
                'Delete "' + title + '"?',
                'This permanently deletes the doc. This action cannot be undone.',
                function () { deleteDoc(postId); }
            );
        });

        // New doc from empty state button
        $(document).on('click', '#btn-empty-new-doc', function () {
            openModal(null);
        });

        // New doc header button
        $('#btn-new-doc').on('click', function () {
            openModal(null);
        });
    }

    function deleteDoc(postId) {
        ajax('docs_dash_delete_doc', { post_id: postId }, function () {
            $('.docs-list-item[data-post-id="' + postId + '"]').fadeOut(200, function () {
                $(this).remove();
                reindexRows();
                var remaining = $('#docs-list .docs-list-item').length;
                $('#docs-count-badge').text(remaining);
                if (!remaining) {
                    $('#docs-list-empty').show();
                    $('#docs-reorder-hint').hide();
                }
            });
            updateAllCount();
            updateCatCount(state.activeCatId);
            toast('Doc deleted.', 'info');
        });
    }

    /* ── Filter ─────────────────────────────────────────────── */
    function bindFilterEvents() {
        var filterTimer;
        $('#docs-filter-input').on('input', function () {
            clearTimeout(filterTimer);
            var keyword = $(this).val().toLowerCase().trim();
            filterTimer = setTimeout(function () {
                $('#docs-list .docs-list-item').each(function () {
                    var title = $(this).find('.docs-list-title').text().toLowerCase();
                    $(this).toggle(keyword === '' || title.indexOf(keyword) > -1);
                });
            }, 200);
        });
    }

    /* ── Drag to Reorder ────────────────────────────────────── */
    function initSortable() {
        $('#docs-list').sortable({
            handle: '.docs-drag-handle',
            placeholder: 'docs-list-item ui-sortable-placeholder',
            axis: 'y',
            tolerance: 'pointer',
            update: function () {
                saveOrder();
                reindexRows();
            }
        });
    }

    function saveOrder() {
        var order = [];
        $('#docs-list .docs-list-item').each(function () {
            order.push($(this).data('post-id'));
        });
        ajax('docs_dash_save_order', { order: order }, function () {
            toast('Order saved!', 'success');
        });
    }

    function reindexRows() {
        $('#docs-list .docs-list-item').each(function (i) {
            $(this).find('.docs-order-num').text(i + 1);
        });
    }

    /* ═══════════════════════════════════════════════════════════
       MODAL
    ═══════════════════════════════════════════════════════════ */
    function bindModalEvents() {
        $('#btn-close-modal, #btn-cancel-modal').on('click', closeModal);
        $('#doc-modal-overlay').on('click', function (e) {
            if ($(e.target).is('#doc-modal-overlay')) closeModal();
        });
        $('#btn-save-doc').on('click', saveDoc);

        // ESC key
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') {
                closeModal();
                closeConfirm();
            }
        });
    }

    function openModal(doc) {
        state.editingDocId = doc ? doc.id : null;

        $('#modal-heading').text(doc ? 'Edit Doc' : 'New Doc');
        $('#modal-post-id').val(doc ? doc.id : '');
        $('#modal-title').val(doc ? doc.title : '');
        $('#modal-order').val(doc ? doc.order : 0);
        $('#modal-status').val(doc ? doc.status : 'publish');

        // Set category
        if (doc && doc.cats && doc.cats.length) {
            // Try to match cat name → find option
            $('#modal-category option').each(function () {
                if (doc.cats.indexOf($(this).text()) > -1) {
                    $('#modal-category').val($(this).val());
                    return false;
                }
            });
        } else if (state.activeCatId > 0) {
            $('#modal-category').val(state.activeCatId);
        } else {
            $('#modal-category').val(0);
        }

        // Set editor content
        var content = doc ? doc.content : '';
        if (typeof tinymce !== 'undefined' && tinymce.get('docs_modal_editor')) {
            tinymce.get('docs_modal_editor').setContent(content);
        } else {
            $('#docs_modal_editor').val(content);
        }

        $('#doc-modal-overlay').fadeIn(150);
        setTimeout(function () { $('#modal-title').focus(); }, 200);
    }

    function closeModal() {
        $('#doc-modal-overlay').fadeOut(150);
        state.editingDocId = null;
    }

    function getEditorContent() {
        if (typeof tinymce !== 'undefined' && tinymce.get('docs_modal_editor')) {
            return tinymce.get('docs_modal_editor').getContent();
        }
        return $('#docs_modal_editor').val();
    }

    function saveDoc() {
        var title   = $('#modal-title').val().trim();
        var catId   = parseInt($('#modal-category').val(), 10);
        var status  = $('#modal-status').val();
        var order   = parseInt($('#modal-order').val(), 10) || 0;
        var content = getEditorContent();
        var postId  = parseInt($('#modal-post-id').val(), 10);

        if (!title) {
            toast('Title is required!', 'error');
            $('#modal-title').focus();
            return;
        }

        var $btn = $('#btn-save-doc').prop('disabled', true).text('Saving…');

        if (postId) {
            // Update
            ajax('docs_dash_update_doc', {
                post_id: postId,
                title:   title,
                content: content,
                cat_id:  catId,
                status:  status,
                order:   order,
            }, function () {
                closeModal();
                toast('Doc updated!', 'success');
                loadDocs(state.activeCatId);
                updateAllCount();
                updateCatCount(catId);
                $btn.prop('disabled', false).html('<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg> Save Doc');
            }, function () {
                $btn.prop('disabled', false).html('<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg> Save Doc');
            });
        } else {
            // Create
            ajax('docs_dash_create_doc', {
                title:   title,
                content: content,
                cat_id:  catId,
                status:  status,
                order:   order,
            }, function (data) {
                closeModal();
                toast('Doc created!', 'success');
                loadDocs(state.activeCatId);
                updateAllCount();
                updateCatCount(catId);
                $btn.prop('disabled', false).html('<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg> Save Doc');
            }, function () {
                $btn.prop('disabled', false).html('<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg> Save Doc');
            });
        }
    }

    /* ═══════════════════════════════════════════════════════════
       CONFIRM DIALOG
    ═══════════════════════════════════════════════════════════ */
    function showConfirm(title, msg, onConfirm) {
        state.confirmCallback = onConfirm;
        $('#confirm-title').text(title);
        $('#confirm-msg').text(msg);
        $('#confirm-overlay').fadeIn(150);

        $('#btn-confirm-ok').off('click').on('click', function () {
            closeConfirm();
            if (typeof state.confirmCallback === 'function') state.confirmCallback();
        });
        $('#btn-confirm-cancel').off('click').on('click', closeConfirm);
        $('#confirm-overlay').off('click').on('click', function (e) {
            if ($(e.target).is('#confirm-overlay')) closeConfirm();
        });
    }

    function closeConfirm() {
        $('#confirm-overlay').fadeOut(150);
        state.confirmCallback = null;
    }

    /* ═══════════════════════════════════════════════════════════
       HELPERS
    ═══════════════════════════════════════════════════════════ */
    function ajax(action, data, success, error) {
        data.action = action;
        data.nonce  = DocsDash.nonce;
        $.ajax({
            url:  DocsDash.ajax_url,
            type: 'POST',
            data: data,
            success: function (res) {
                if (res.success) {
                    if (typeof success === 'function') success(res.data);
                } else {
                    toast(res.data || 'Something went wrong.', 'error');
                    if (typeof error === 'function') error(res.data);
                }
            },
            error: function () {
                toast('Request failed. Please try again.', 'error');
                if (typeof error === 'function') error();
            }
        });
    }

    function findDoc(postId) {
        for (var i = 0; i < state.docs.length; i++) {
            if (state.docs[i].id === postId) return state.docs[i];
        }
        return null;
    }

    function updateCatCount(catId) {
        if (!catId) return;
        ajax('docs_dash_get_docs', { cat_id: catId }, function (data) {
            $('.docs-cat-item[data-cat-id="' + catId + '"] .docs-cat-count').text(data.length);
        });
    }

    function escHtml(str) {
        return $('<div>').text(str || '').html();
    }

})(jQuery);
