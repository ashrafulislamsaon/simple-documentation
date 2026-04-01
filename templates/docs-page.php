<?php
/**
 * Template: Docs Page
 * Used by [docs_page] shortcode
 */

$grouped = docs_get_grouped();

// Determine which post to show on page load
$initial_post_id = 0;
$initial_title   = '';
$initial_content = '';

if ( ! empty( $grouped ) ) {
    foreach ( $grouped as $group ) {
        if ( ! empty( $group['posts'] ) ) {
            $first             = $group['posts'][0];
            $initial_post_id   = $first->ID;
            $initial_title     = get_the_title( $first );
            $initial_content   = apply_filters( 'the_content', $first->post_content );
            break;
        }
    }
}
?>
<div class="docs-plugin-wrap" id="docs-plugin-wrap">

    <!-- ── Sidebar ──────────────────────────────────────── -->
    <div class="docs-sidebar" id="docs-sidebar">

        <!-- Search -->
        <div class="docs-search-wrap">
            <span class="docs-search-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
            </span>
            <input
                type="text"
                id="docs-search-input"
                class="docs-search-input"
                placeholder="Search Topic"
                autocomplete="off"
            />
            <div class="docs-search-results" id="docs-search-results"></div>
        </div>

        <!-- Accordion Menu -->
        <nav class="docs-nav" id="docs-nav">
            <?php if ( ! empty( $grouped ) ) : ?>
                <?php foreach ( $grouped as $index => $group ) : ?>
                    <?php
                    $cat        = $group['category'];
                    $posts      = $group['posts'];
                    $is_open    = ( $index === 0 ); // First category open by default
                    // Check if initial post is in this group
                    foreach ( $posts as $p ) {
                        if ( $p->ID === $initial_post_id ) { $is_open = true; break; }
                    }
                    ?>
                    <div class="docs-nav-group <?php echo $is_open ? 'is-open' : ''; ?>" data-group="<?php echo esc_attr( $cat->term_id ); ?>">
                        <button class="docs-nav-group-title" type="button">
                            <span><?php echo esc_html( $cat->name ); ?></span>
                            <svg class="docs-chevron" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="6 9 12 15 18 9"/>
                            </svg>
                        </button>
                        <ul class="docs-nav-items">
                            <?php foreach ( $posts as $post ) : ?>
                                <li class="docs-nav-item">
                                    <a
                                        href="<?php echo esc_url( get_permalink( $post->ID ) ); ?>"
                                        class="docs-nav-link <?php echo ( $post->ID === $initial_post_id ) ? 'is-active' : ''; ?>"
                                        data-post-id="<?php echo esc_attr( $post->ID ); ?>"
                                    >
                                        <span class="docs-nav-dot"></span>
                                        <?php echo esc_html( get_the_title( $post ) ); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            <?php else : ?>
                <p class="docs-empty">No documentation found. <a href="<?php echo admin_url('post-new.php?post_type=docs'); ?>">Add your first doc</a>.</p>
            <?php endif; ?>
        </nav>
    </div>

    <!-- ── Content Panel ─────────────────────────────────── -->
    <div class="docs-content-panel" id="docs-content-panel">
        <div class="docs-content-inner" id="docs-content-inner">
            <?php if ( $initial_post_id ) : ?>
                <h1 class="docs-content-title" id="docs-content-title"><?php echo esc_html( $initial_title ); ?></h1>
                <div class="docs-content-body" id="docs-content-body">
                    <?php echo $initial_content; ?>
                </div>
            <?php else : ?>
                <div class="docs-content-placeholder">
                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
                    </svg>
                    <p>Select a topic from the sidebar to get started.</p>
                </div>
            <?php endif; ?>

            <!-- Loading overlay -->
            <div class="docs-loading" id="docs-loading" style="display:none;">
                <div class="docs-spinner"></div>
            </div>
        </div>
    </div>

</div><!-- .docs-plugin-wrap -->
