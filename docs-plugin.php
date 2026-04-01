<?php
/**
 * Plugin Name: Docs Documentation Plugin
 * Description: A beautiful documentation plugin with custom post type, categories, and a clean two-panel layout.
 * Version: 2.0.0
 * Author: Your Name
 * Text Domain: docs-plugin
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'DOCS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DOCS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// ─── Register Post Type & Taxonomy ───────────────────────────────────────────

add_action( 'init', 'docs_register_post_type' );
function docs_register_post_type() {

    // Post Type: Docs
    register_post_type( 'docs', [
        'labels' => [
            'name'               => __( 'Docs', 'docs-plugin' ),
            'singular_name'      => __( 'Doc', 'docs-plugin' ),
            'add_new'            => __( 'Add New Doc', 'docs-plugin' ),
            'add_new_item'       => __( 'Add New Doc', 'docs-plugin' ),
            'edit_item'          => __( 'Edit Doc', 'docs-plugin' ),
            'new_item'           => __( 'New Doc', 'docs-plugin' ),
            'view_item'          => __( 'View Doc', 'docs-plugin' ),
            'search_items'       => __( 'Search Docs', 'docs-plugin' ),
            'not_found'          => __( 'No docs found', 'docs-plugin' ),
            'not_found_in_trash' => __( 'No docs found in Trash', 'docs-plugin' ),
            'menu_name'          => __( 'Documentation', 'docs-plugin' ),
        ],
        'public'            => true,
        'has_archive'       => true,
        'show_in_menu'      => true,
        'menu_icon'         => 'dashicons-book-alt',
        'menu_position'     => 5,
        'supports'          => [ 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ],
        'rewrite'           => [ 'slug' => 'docs', 'with_front' => false ],
        'show_in_rest'      => true,
    ] );

    // Taxonomy: Doc Category
    register_taxonomy( 'doc_category', 'docs', [
        'labels' => [
            'name'              => __( 'Doc Categories', 'docs-plugin' ),
            'singular_name'     => __( 'Doc Category', 'docs-plugin' ),
            'search_items'      => __( 'Search Categories', 'docs-plugin' ),
            'all_items'         => __( 'All Categories', 'docs-plugin' ),
            'parent_item'       => __( 'Parent Category', 'docs-plugin' ),
            'parent_item_colon' => __( 'Parent Category:', 'docs-plugin' ),
            'edit_item'         => __( 'Edit Category', 'docs-plugin' ),
            'update_item'       => __( 'Update Category', 'docs-plugin' ),
            'add_new_item'      => __( 'Add New Category', 'docs-plugin' ),
            'new_item_name'     => __( 'New Category Name', 'docs-plugin' ),
            'menu_name'         => __( 'Categories', 'docs-plugin' ),
        ],
        'hierarchical'      => true,
        'show_in_menu'      => true,
        'show_in_rest'      => true,
        'show_admin_column' => true,
        'rewrite'           => [ 'slug' => 'doc-category' ],
    ] );
}

// ─── Flush Rewrite Rules on Activation ───────────────────────────────────────

register_activation_hook( __FILE__, 'docs_flush_rewrite' );
function docs_flush_rewrite() {
    docs_register_post_type();
    flush_rewrite_rules();
}

// ─── Shortcode [docs_page] ────────────────────────────────────────────────────

add_shortcode( 'docs_page', 'docs_render_page' );
function docs_render_page( $atts ) {
    ob_start();
    include DOCS_PLUGIN_DIR . 'templates/docs-page.php';
    return ob_get_clean();
}

// ─── Enqueue Assets ──────────────────────────────────────────────────────────

add_action( 'wp_enqueue_scripts', 'docs_enqueue_assets' );
function docs_enqueue_assets() {
    wp_enqueue_style(
        'docs-plugin-style',
        DOCS_PLUGIN_URL . 'assets/css/docs.css',
        [],
        '1.0.0'
    );
    wp_enqueue_script(
        'docs-plugin-script',
        DOCS_PLUGIN_URL . 'assets/js/docs.js',
        [ 'jquery' ],
        '1.0.0',
        true
    );
    wp_localize_script( 'docs-plugin-script', 'DocsPlugin', [
        'ajax_url' => admin_url( 'admin-ajax.php' ),
        'nonce'    => wp_create_nonce( 'docs_nonce' ),
    ] );
}

// ─── AJAX: Load Doc Content ───────────────────────────────────────────────────

add_action( 'wp_ajax_docs_load_post',        'docs_ajax_load_post' );
add_action( 'wp_ajax_nopriv_docs_load_post', 'docs_ajax_load_post' );
function docs_ajax_load_post() {
    check_ajax_referer( 'docs_nonce', 'nonce' );
    $post_id = intval( $_POST['post_id'] );
    $post    = get_post( $post_id );
    if ( ! $post || $post->post_type !== 'docs' ) {
        wp_send_json_error( 'Invalid post' );
    }
    setup_postdata( $GLOBALS['post'] = $post );
    wp_send_json_success( [
        'title'   => get_the_title( $post ),
        'content' => apply_filters( 'the_content', $post->post_content ),
        'url'     => get_permalink( $post ),
    ] );
    wp_reset_postdata();
}

// ─── AJAX: Search Docs ────────────────────────────────────────────────────────

add_action( 'wp_ajax_docs_search',        'docs_ajax_search' );
add_action( 'wp_ajax_nopriv_docs_search', 'docs_ajax_search' );
function docs_ajax_search() {
    check_ajax_referer( 'docs_nonce', 'nonce' );
    $keyword = sanitize_text_field( $_POST['keyword'] );
    $query   = new WP_Query( [
        's'              => $keyword,
        'post_type'      => 'docs',
        'posts_per_page' => 10,
        'post_status'    => 'publish',
    ] );
    $results = [];
    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            $results[] = [
                'id'    => get_the_ID(),
                'title' => get_the_title(),
            ];
        }
        wp_reset_postdata();
    }
    wp_send_json_success( $results );
}

// ─── Admin: Ordering meta box ─────────────────────────────────────────────────

add_action( 'add_meta_boxes', 'docs_add_order_meta_box' );
function docs_add_order_meta_box() {
    add_meta_box(
        'docs_order',
        __( 'Doc Order', 'docs-plugin' ),
        'docs_order_meta_box_html',
        'docs',
        'side',
        'default'
    );
}
function docs_order_meta_box_html( $post ) {
    $order = get_post_meta( $post->ID, '_docs_order', true );
    wp_nonce_field( 'docs_order_nonce', 'docs_order_nonce_field' );
    echo '<label for="docs_order">' . __( 'Order (lower = first)', 'docs-plugin' ) . '</label>';
    echo '<input type="number" id="docs_order" name="docs_order" value="' . esc_attr( $order ?: 0 ) . '" style="width:100%;margin-top:5px">';
}
add_action( 'save_post_docs', 'docs_save_order_meta' );
function docs_save_order_meta( $post_id ) {
    if ( ! isset( $_POST['docs_order_nonce_field'] ) ) return;
    if ( ! wp_verify_nonce( $_POST['docs_order_nonce_field'], 'docs_order_nonce' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    update_post_meta( $post_id, '_docs_order', intval( $_POST['docs_order'] ) );
}

// ═══════════════════════════════════════════════════════════════════════════════
// DASHBOARD
// ═══════════════════════════════════════════════════════════════════════════════

// ─── Admin Menu ───────────────────────────────────────────────────────────────

add_action( 'admin_menu', 'docs_admin_menu' );
function docs_admin_menu() {
    add_submenu_page(
        'edit.php?post_type=docs',
        __( 'Docs Dashboard', 'docs-plugin' ),
        __( '📋 Dashboard', 'docs-plugin' ),
        'edit_posts',
        'docs-dashboard',
        'docs_dashboard_page'
    );
}

// ─── Admin Assets ─────────────────────────────────────────────────────────────

add_action( 'admin_enqueue_scripts', 'docs_admin_assets' );
function docs_admin_assets( $hook ) {
    if ( strpos( $hook, 'docs-dashboard' ) === false ) return;

    // jQuery UI sortable (already bundled with WP)
    wp_enqueue_script( 'jquery-ui-sortable' );

    wp_enqueue_style(
        'docs-dashboard-style',
        DOCS_PLUGIN_URL . 'assets/css/dashboard.css',
        [],
        '2.0.0'
    );
    wp_enqueue_script(
        'docs-dashboard-script',
        DOCS_PLUGIN_URL . 'assets/js/dashboard.js',
        [ 'jquery', 'jquery-ui-sortable' ],
        '2.0.0',
        true
    );

    // Load WP editor assets
    wp_enqueue_editor();
    wp_enqueue_media();

    wp_localize_script( 'docs-dashboard-script', 'DocsDash', [
        'ajax_url' => admin_url( 'admin-ajax.php' ),
        'nonce'    => wp_create_nonce( 'docs_dash_nonce' ),
    ] );
}

// ─── Dashboard Page HTML ──────────────────────────────────────────────────────

function docs_dashboard_page() {
    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_die( __( 'You do not have permission to view this page.', 'docs-plugin' ) );
    }
    include DOCS_PLUGIN_DIR . 'templates/dashboard.php';
}

// ─── AJAX: Get all categories ─────────────────────────────────────────────────

add_action( 'wp_ajax_docs_dash_get_categories', 'docs_dash_get_categories' );
function docs_dash_get_categories() {
    check_ajax_referer( 'docs_dash_nonce', 'nonce' );
    if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( 'Permission denied' );

    $terms = get_terms( [
        'taxonomy'   => 'doc_category',
        'hide_empty' => false,
        'orderby'    => 'name',
        'order'      => 'ASC',
    ] );

    $data = [];
    foreach ( $terms as $term ) {
        $data[] = [
            'id'    => $term->term_id,
            'name'  => $term->name,
            'slug'  => $term->slug,
            'count' => $term->count,
        ];
    }
    wp_send_json_success( $data );
}

// ─── AJAX: Create category ────────────────────────────────────────────────────

add_action( 'wp_ajax_docs_dash_create_category', 'docs_dash_create_category' );
function docs_dash_create_category() {
    check_ajax_referer( 'docs_dash_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_categories' ) ) wp_send_json_error( 'Permission denied' );

    $name = sanitize_text_field( $_POST['name'] );
    if ( empty( $name ) ) wp_send_json_error( 'Category name is required' );

    $result = wp_insert_term( $name, 'doc_category' );
    if ( is_wp_error( $result ) ) wp_send_json_error( $result->get_error_message() );

    $term = get_term( $result['term_id'], 'doc_category' );
    wp_send_json_success( [
        'id'    => $term->term_id,
        'name'  => $term->name,
        'slug'  => $term->slug,
        'count' => 0,
    ] );
}

// ─── AJAX: Delete category ────────────────────────────────────────────────────

add_action( 'wp_ajax_docs_dash_delete_category', 'docs_dash_delete_category' );
function docs_dash_delete_category() {
    check_ajax_referer( 'docs_dash_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_categories' ) ) wp_send_json_error( 'Permission denied' );

    $term_id = intval( $_POST['term_id'] );
    $result  = wp_delete_term( $term_id, 'doc_category' );
    if ( is_wp_error( $result ) ) wp_send_json_error( $result->get_error_message() );
    wp_send_json_success();
}

// ─── AJAX: Rename category ────────────────────────────────────────────────────

add_action( 'wp_ajax_docs_dash_rename_category', 'docs_dash_rename_category' );
function docs_dash_rename_category() {
    check_ajax_referer( 'docs_dash_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_categories' ) ) wp_send_json_error( 'Permission denied' );

    $term_id = intval( $_POST['term_id'] );
    $name    = sanitize_text_field( $_POST['name'] );
    if ( empty( $name ) ) wp_send_json_error( 'Name is required' );

    $result = wp_update_term( $term_id, 'doc_category', [ 'name' => $name ] );
    if ( is_wp_error( $result ) ) wp_send_json_error( $result->get_error_message() );
    wp_send_json_success();
}

// ─── AJAX: Get docs by category ───────────────────────────────────────────────

add_action( 'wp_ajax_docs_dash_get_docs', 'docs_dash_get_docs' );
function docs_dash_get_docs() {
    check_ajax_referer( 'docs_dash_nonce', 'nonce' );
    if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( 'Permission denied' );

    $cat_id = intval( $_POST['cat_id'] );
    $args   = [
        'post_type'      => 'docs',
        'posts_per_page' => -1,
        'post_status'    => [ 'publish', 'draft' ],
        'meta_key'       => '_docs_order',
        'orderby'        => 'meta_value_num',
        'order'          => 'ASC',
    ];

    if ( $cat_id > 0 ) {
        $args['tax_query'] = [ [
            'taxonomy' => 'doc_category',
            'field'    => 'term_id',
            'terms'    => $cat_id,
        ] ];
    }

    $posts = get_posts( $args );
    $data  = [];
    foreach ( $posts as $post ) {
        $cats = wp_get_post_terms( $post->ID, 'doc_category', [ 'fields' => 'names' ] );
        $data[] = [
            'id'      => $post->ID,
            'title'   => $post->post_title,
            'status'  => $post->post_status,
            'order'   => (int) get_post_meta( $post->ID, '_docs_order', true ),
            'cats'    => $cats,
            'url'     => get_permalink( $post->ID ),
            'content' => $post->post_content,
        ];
    }
    wp_send_json_success( $data );
}

// ─── AJAX: Create doc ─────────────────────────────────────────────────────────

add_action( 'wp_ajax_docs_dash_create_doc', 'docs_dash_create_doc' );
function docs_dash_create_doc() {
    check_ajax_referer( 'docs_dash_nonce', 'nonce' );
    if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( 'Permission denied' );

    $title   = sanitize_text_field( $_POST['title'] );
    $content = wp_kses_post( $_POST['content'] );
    $cat_id  = intval( $_POST['cat_id'] );
    $status  = ( $_POST['status'] === 'draft' ) ? 'draft' : 'publish';
    $order   = intval( $_POST['order'] );

    if ( empty( $title ) ) wp_send_json_error( 'Title is required' );

    $post_id = wp_insert_post( [
        'post_title'   => $title,
        'post_content' => $content,
        'post_status'  => $status,
        'post_type'    => 'docs',
    ] );

    if ( is_wp_error( $post_id ) ) wp_send_json_error( $post_id->get_error_message() );

    if ( $cat_id > 0 ) {
        wp_set_post_terms( $post_id, [ $cat_id ], 'doc_category' );
    }
    update_post_meta( $post_id, '_docs_order', $order );

    $cats = wp_get_post_terms( $post_id, 'doc_category', [ 'fields' => 'names' ] );
    wp_send_json_success( [
        'id'      => $post_id,
        'title'   => $title,
        'status'  => $status,
        'order'   => $order,
        'cats'    => $cats,
        'url'     => get_permalink( $post_id ),
        'content' => $content,
    ] );
}

// ─── AJAX: Update doc ─────────────────────────────────────────────────────────

add_action( 'wp_ajax_docs_dash_update_doc', 'docs_dash_update_doc' );
function docs_dash_update_doc() {
    check_ajax_referer( 'docs_dash_nonce', 'nonce' );
    if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( 'Permission denied' );

    $post_id = intval( $_POST['post_id'] );
    $title   = sanitize_text_field( $_POST['title'] );
    $content = wp_kses_post( $_POST['content'] );
    $cat_id  = intval( $_POST['cat_id'] );
    $status  = ( $_POST['status'] === 'draft' ) ? 'draft' : 'publish';
    $order   = intval( $_POST['order'] );

    if ( ! $post_id || empty( $title ) ) wp_send_json_error( 'Invalid data' );

    $result = wp_update_post( [
        'ID'           => $post_id,
        'post_title'   => $title,
        'post_content' => $content,
        'post_status'  => $status,
    ] );

    if ( is_wp_error( $result ) ) wp_send_json_error( $result->get_error_message() );

    if ( $cat_id > 0 ) {
        wp_set_post_terms( $post_id, [ $cat_id ], 'doc_category' );
    }
    update_post_meta( $post_id, '_docs_order', $order );

    wp_send_json_success();
}

// ─── AJAX: Delete doc ─────────────────────────────────────────────────────────

add_action( 'wp_ajax_docs_dash_delete_doc', 'docs_dash_delete_doc' );
function docs_dash_delete_doc() {
    check_ajax_referer( 'docs_dash_nonce', 'nonce' );
    if ( ! current_user_can( 'delete_posts' ) ) wp_send_json_error( 'Permission denied' );

    $post_id = intval( $_POST['post_id'] );
    $result  = wp_delete_post( $post_id, true ); // true = bypass trash
    if ( ! $result ) wp_send_json_error( 'Could not delete doc' );
    wp_send_json_success();
}

// ─── AJAX: Save sort order ────────────────────────────────────────────────────

add_action( 'wp_ajax_docs_dash_save_order', 'docs_dash_save_order' );
function docs_dash_save_order() {
    check_ajax_referer( 'docs_dash_nonce', 'nonce' );
    if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( 'Permission denied' );

    $order = $_POST['order']; // array of post IDs in new order
    if ( ! is_array( $order ) ) wp_send_json_error( 'Invalid order data' );

    foreach ( $order as $index => $post_id ) {
        update_post_meta( intval( $post_id ), '_docs_order', $index );
    }
    wp_send_json_success();
}

// ═══════════════════════════════════════════════════════════════════════════════
// HELPER
// ═══════════════════════════════════════════════════════════════════════════════

// ─── Helper: Get all docs grouped by category ─────────────────────────────────

function docs_get_grouped() {
    $categories = get_terms( [
        'taxonomy'   => 'doc_category',
        'hide_empty' => false,
        'orderby'    => 'term_order',
        'order'      => 'ASC',
    ] );

    $grouped = [];
    foreach ( $categories as $cat ) {
        $posts = get_posts( [
            'post_type'      => 'docs',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'tax_query'      => [ [
                'taxonomy' => 'doc_category',
                'field'    => 'term_id',
                'terms'    => $cat->term_id,
            ] ],
            'meta_key'       => '_docs_order',
            'orderby'        => 'meta_value_num',
            'order'          => 'ASC',
        ] );
        $grouped[] = [
            'category' => $cat,
            'posts'    => $posts,
        ];
    }
    return $grouped;
}
