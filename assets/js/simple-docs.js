/**
 * Simple Documentation — docs.js
 */
(function ($) {
    'use strict';

    var searchTimer;

    $(document).ready(function () {

        // ── Accordion ─────────────────────────────────────────

        $(document).on('click', '.docs-nav-group-title', function () {
            var $group = $(this).closest('.docs-nav-group');
            $group.toggleClass('is-open');
        });

        // ── Load Doc via AJAX ──────────────────────────────────

        $(document).on('click', '.docs-nav-link', function (e) {
            e.preventDefault();

            var $link   = $(this);
            var postId  = $link.data('post-id');

            if ($link.hasClass('is-active')) return;

            // Active state
            $('.docs-nav-link').removeClass('is-active');
            $link.addClass('is-active');

            // Open parent group if closed
            var $group = $link.closest('.docs-nav-group');
            if (!$group.hasClass('is-open')) {
                $group.addClass('is-open');
            }

            // Show loading
            $('#docs-loading').show();
            $('#docs-content-title, #docs-content-body').css('opacity', 0.4);

            $.ajax({
                url:  DocsPlugin.ajax_url,
                type: 'POST',
                data: {
                    action:  'docs_load_post',
                    post_id: postId,
                    nonce:   DocsPlugin.nonce,
                },
                success: function (res) {
                    if (res.success) {
                        var d = res.data;
                        $('#docs-content-title').html(escapeHtml(d.title));
                        $('#docs-content-body').html(d.content);

                        // Update browser URL without reload
                        if (window.history && window.history.pushState) {
                            window.history.pushState({ postId: postId }, d.title, d.url);
                        }

                        // Scroll content panel to top
                        $('.docs-content-panel').scrollTop(0);
                    }
                },
                complete: function () {
                    $('#docs-loading').hide();
                    $('#docs-content-title, #docs-content-body').css('opacity', 1);
                }
            });
        });

        // ── Search ─────────────────────────────────────────────

        $('#docs-search-input').on('input', function () {
            clearTimeout(searchTimer);
            var keyword = $(this).val().trim();
            var $results = $('#docs-search-results');

            if (keyword.length < 2) {
                $results.html('').removeClass('is-open');
                return;
            }

            searchTimer = setTimeout(function () {
                $.ajax({
                    url:  DocsPlugin.ajax_url,
                    type: 'POST',
                    data: {
                        action:  'docs_search',
                        keyword: keyword,
                        nonce:   DocsPlugin.nonce,
                    },
                    success: function (res) {
                        $results.html('').removeClass('is-open');
                        if (res.success && res.data.length > 0) {
                            res.data.forEach(function (item) {
                                var $a = $('<a>')
                                    .addClass('docs-search-result-item')
                                    .attr('href', '#')
                                    .text(item.title)
                                    .data('post-id', item.id)
                                    .on('click', function (e) {
                                        e.preventDefault();
                                        $results.html('').removeClass('is-open');
                                        $('#docs-search-input').val('');

                                        // Find & click matching nav link
                                        var $navLink = $('.docs-nav-link[data-post-id="' + item.id + '"]');
                                        if ($navLink.length) {
                                            $navLink.trigger('click');
                                        }
                                    });
                                $results.append($a);
                            });
                            $results.addClass('is-open');
                        } else {
                            $results.html('<div class="docs-search-no-results">No results found.</div>').addClass('is-open');
                        }
                    }
                });
            }, 300);
        });

        // Close search dropdown on outside click
        $(document).on('click', function (e) {
            if (!$(e.target).closest('.docs-search-wrap').length) {
                $('#docs-search-results').html('').removeClass('is-open');
            }
        });

        // ── Browser back/forward ───────────────────────────────

        $(window).on('popstate', function (e) {
            var state = e.originalEvent.state;
            if (state && state.postId) {
                var $link = $('.docs-nav-link[data-post-id="' + state.postId + '"]');
                if ($link.length) $link.trigger('click');
            }
        });

        // ── Helpers ────────────────────────────────────────────

        function escapeHtml(str) {
            return $('<div>').text(str).html();
        }

    });

})(jQuery);
