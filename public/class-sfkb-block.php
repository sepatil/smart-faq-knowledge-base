<?php
/**
 * Smart FAQ Gutenberg block.
 *
 * @package Smart_FAQ_Knowledge_Base
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers and renders the Gutenberg block.
 */
class SFKB_FAQ_Block {

    /**
     * Block name.
     */
    const BLOCK_NAME = 'smart-faq-knowledge-base/faqs';

    /**
     * Constructor.
     */
    public function __construct() {

        add_action(
            'init',
            array( $this, 'register_block' ),
            20
        );
        add_action(
            'enqueue_block_editor_assets',
            array( $this, 'enqueue_editor_preview_styles' )
        );

    }

    /**
     * Register the Gutenberg block.
     */
    public function register_block() {

        if (
            ! function_exists( 'register_block_type' )
        ) {
            return;
        }

        $block_path = SFKB_PLUGIN_PATH .
            'build/faq-block';

        // Ensure production assets exist.
        if (
            ! file_exists(
                $block_path . '/block.json'
            )
        ) {

            add_action(
                'admin_notices',
                array( $this, 'build_assets_notice' )
            );

            return;

        }

        register_block_type(

            $block_path,

            array(

                'render_callback' => array(
                    $this,
                    'render_block'
                ),

            )

        );

    }


    /**
     * Load frontend FAQ styles inside Gutenberg editor.
     */
    public function enqueue_editor_preview_styles() {

        wp_enqueue_style( 'dashicons' );

        wp_enqueue_style(
            'sfkb-faq-editor-preview',
            SFKB_PLUGIN_URL . 'public/css/sfkb-public.css',
            array( 'dashicons' ),
            SFKB_VERSION
        );

    }

    /**
     * Display an admin notice when block assets
     * have not yet been built.
     */
    public function build_assets_notice() {

        if (
            ! current_user_can( 'manage_options' )
        ) {
            return;
        }

        ?>

        <div class="notice notice-warning">

            <p>

                <strong>
                    <?php esc_html_e(
                        'Smart FAQ Knowledge Base:',
                        'smart-faq-knowledge-base'
                    ); ?>
                </strong>

                <?php esc_html_e(
                    'Gutenberg block files are missing. Run npm install and npm run build inside the plugin directory.',
                    'smart-faq-knowledge-base'
                ); ?>

            </p>

        </div>

        <?php

    }

    /**
     * Render dynamic Gutenberg block.
     *
     * @param array  $attributes Block attributes.
     * @param string $content    Saved block content.
     * @param WP_Block $block    Block instance.
     *
     * @return string
     */
    public function render_block(
        $attributes,
        $content,
        $block
    ) {

        /*
         * Get existing frontend instance.
         */
        $public = SFKB_Public::get_instance();

        if (
            ! $public ||
            ! class_exists( 'SFKB_FAQ_Query' )
        ) {

            return '';

        }

        /*
         * Sanitize and normalize block attributes.
         */
        $title = isset( $attributes['title'] )
            ? sanitize_text_field( $attributes['title'] )
            : __(
                'Frequently Asked Questions',
                'smart-faq-knowledge-base'
            );

        $description = isset( $attributes['description'] )
            ? sanitize_textarea_field( $attributes['description'] )
            : '';

        $category = isset( $attributes['category'] )
            ? sanitize_title( $attributes['category'] )
            : '';

        $per_page = isset( $attributes['perPage'] )
            ? absint( $attributes['perPage'] )
            : 10;

        $per_page = max(
            1,
            min( 50, $per_page )
        );

        /*
         * Normalize boolean options.
         */
        $show_search = ! empty(
            $attributes['showSearch']
        );

        $show_categories = ! empty(
            $attributes['showCategories']
        );

        $show_featured = ! empty(
            $attributes['showFeatured']
        );

        $featured_only = ! empty(
            $attributes['featuredOnly']
        );

        $group_by_category = ! empty(
            $attributes['groupByCategory']
        );

        $single_open = ! empty(
            $attributes['singleOpen']
        );

        // Featured-only mode does not need
        // a separate featured section.
        if ( $featured_only ) {

            $show_featured = false;

        }

        /*
         * Validate ordering.
         */
        $allowed_orderby = array(
            'priority',
            'date',
            'title',
            'menu_order',
        );

        $orderby = isset( $attributes['orderby'] )
            ? sanitize_key( $attributes['orderby'] )
            : 'priority';

        if (
            ! in_array(
                $orderby,
                $allowed_orderby,
                true
            )
        ) {

            $orderby = 'priority';

        }

        $order = isset( $attributes['order'] )
            ? strtoupper(
                sanitize_text_field( $attributes['order'] )
            )
            : 'ASC';

        if (
            ! in_array(
                $order,
                array( 'ASC', 'DESC' ),
                true
            )
        ) {

            $order = 'ASC';

        }

        /*
         * Build shortcode-compatible attributes.
         */
        $shortcode_attributes = array(

            'title' => $title,

            'description' => $description,

            'category' => $category,

            'per_page' => $per_page,

            'featured_only' => $featured_only
                ? 'true'
                : 'false',

            'show_featured' => $show_featured
                ? 'true'
                : 'false',

            'show_search' => $show_search
                ? 'true'
                : 'false',

            'show_categories' => $show_categories
                ? 'true'
                : 'false',

            'group_by_category' => $group_by_category
                ? 'true'
                : 'false',

            'single_open' => $single_open
                ? 'true'
                : 'false',

            'orderby' => $orderby,

            'order' => $order,

        );

        /*
         * Generate FAQ frontend output.
         *
         * Reuses Stage 5 rendering and AJAX.
         */
        $faq_output = $public->render_shortcode(
            $shortcode_attributes
        );

        /*
         * Validate accent color.
         */
        $accent_color = isset(
            $attributes['accentColor']
        )
            ? sanitize_hex_color(
                $attributes['accentColor']
            )
            : '#176b78';

        if ( ! $accent_color ) {

            $accent_color = '#176b78';

        }

        /*
         * Validate heading size.
         */
        $font_sizes = array(

            'small' => '28px',

            'medium' => '36px',

            'large' => '44px',

        );

        $font_choice = isset(
            $attributes['titleFontSize']
        )
            ? sanitize_key(
                $attributes['titleFontSize']
            )
            : 'medium';

        if (
            ! isset( $font_sizes[ $font_choice ] )
        ) {

            $font_choice = 'medium';

        }

        $heading_size = $font_sizes[ $font_choice ];

        /*
         * Add block-specific CSS properties.
         */
        $custom_style = sprintf(

            '--sfkb-block-accent:%1$s;--sfkb-block-title-size:%2$s;',

            $accent_color,

            $heading_size

        );

        /*
         * WordPress wrapper attributes.
         *
         * Automatically handles block alignment,
         * spacing and anchor support.
         */
        $wrapper_attributes = get_block_wrapper_attributes(

            array(

                'class' => 'sfkb-block-wrapper',

                'style' => $custom_style,

            )

        );

        return sprintf(

            '<div %1$s>%2$s</div>',

            $wrapper_attributes,

            $faq_output

        );

    }

}
