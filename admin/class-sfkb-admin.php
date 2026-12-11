<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * FAQ Admin functionality.
 *
 * @package Smart_FAQ_Knowledge_Base
 */
class SFKB_Admin {

    /**
     * Constructor.
     */
    public function __construct() {

        // Load admin assets.
        add_action(
            'admin_enqueue_scripts',
            array( $this, 'enqueue_admin_assets' )
        );

        // Customize FAQ table columns.
        add_filter(
            'manage_sfkb_faq_posts_columns',
            array( $this, 'set_faq_columns' )
        );

        // Display custom column content.
        add_action(
            'manage_sfkb_faq_posts_custom_column',
            array( $this, 'render_faq_columns' ),
            10,
            2
        );

        // Add category filter.
        add_action(
            'restrict_manage_posts',
            array( $this, 'render_category_filter' ),
            10,
            2
        );

        // Filter FAQ admin query.
        add_action(
            'pre_get_posts',
            array( $this, 'filter_faq_admin_query' )
        );

        // Make columns sortable.
        add_filter(
            'manage_edit-sfkb_faq_sortable_columns',
            array( $this, 'sortable_columns' )
        );

    }

    /**
     * Enqueue admin assets.
     */
    public function enqueue_admin_assets( $hook ) {

        // Admin styling and JavaScript will be added later.

    }

    /**
     * Customize FAQ list columns.
     *
     * @param array $columns Existing columns.
     * @return array
     */
    public function set_faq_columns( $columns ) {

        return array(

            'cb' => isset( $columns['cb'] )
                ? $columns['cb']
                : '',

            'title' => __(
                'Question',
                'smart-faq-knowledge-base'
            ),

            'sfkb_category' => __(
                'Categories',
                'smart-faq-knowledge-base'
            ),

            'sfkb_tag' => __(
                'Tags',
                'smart-faq-knowledge-base'
            ),

            'date' => __(
                'Date',
                'smart-faq-knowledge-base'
            ),

        );

    }

    /**
     * Render FAQ custom columns.
     *
     * @param string $column  Column name.
     * @param int    $post_id FAQ post ID.
     */
    public function render_faq_columns( $column, $post_id ) {

        if ( 'sfkb_category' === $column ) {

            $this->render_term_links(
                $post_id,
                'sfkb_category'
            );

        }

        if ( 'sfkb_tag' === $column ) {

            $this->render_term_links(
                $post_id,
                'sfkb_tag'
            );

        }

    }

    /**
     * Render taxonomy term links.
     *
     * @param int    $post_id  Post ID.
     * @param string $taxonomy Taxonomy name.
     */
    private function render_term_links( $post_id, $taxonomy ) {

        $terms = get_the_terms(
            $post_id,
            $taxonomy
        );

        if (
            empty( $terms ) ||
            is_wp_error( $terms )
        ) {

            echo '&mdash;';

            return;

        }

        $term_links = array();

        foreach ( $terms as $term ) {

            $edit_link = get_edit_term_link(
                $term->term_id,
                $taxonomy,
                'sfkb_faq'
            );

            if ( $edit_link ) {

                $term_links[] = sprintf(
                    '<a href="%1$s">%2$s</a>',
                    esc_url( $edit_link ),
                    esc_html( $term->name )
                );

            } else {

                $term_links[] = esc_html( $term->name );

            }

        }

        echo implode( ', ', $term_links );

    }

    /**
     * Display category dropdown filter.
     *
     * @param string $post_type Current post type.
     * @param string $which     Position of dropdown.
     */
    public function render_category_filter(
        $post_type,
        $which
    ) {

        if (
            'sfkb_faq' !== $post_type ||
            'top' !== $which
        ) {
            return;
        }

        $raw_selected = '';

        if (
            isset( $_GET['sfkb_category'] ) &&
            is_scalar( $_GET['sfkb_category'] )
        ) {

            $raw_selected = sanitize_text_field(
                wp_unslash( $_GET['sfkb_category'] )
            );

        }

        $selected = max(
            0,
            (int) $raw_selected
        );

        wp_dropdown_categories(
            array(

                'show_option_all' => __(
                    'All FAQ Categories',
                    'smart-faq-knowledge-base'
                ),

                'taxonomy' => 'sfkb_category',

                'name' => 'sfkb_category',

                'orderby' => 'name',

                'selected' => $selected,

                'hierarchical' => true,

                'show_count' => false,

                'hide_empty' => false,

                'value_field' => 'term_id',

            )
        );

    }

    /**
     * Filter FAQ listing by category.
     *
     * @param WP_Query $query Current query.
     */
    public function filter_faq_admin_query( $query ) {

        if (
            ! is_admin() ||
            ! $query->is_main_query()
        ) {
            return;
        }

        if ( 'sfkb_faq' !== $query->get( 'post_type' ) ) {
            return;
        }

        if (
            ! isset( $_GET['sfkb_category'] ) ||
            ! is_scalar( $_GET['sfkb_category'] )
        ) {
            return;
        }

        $term_id = (int) sanitize_text_field(
            wp_unslash( $_GET['sfkb_category'] )
        );

        if ( $term_id <= 0 ) {
            return;
        }

        $query->set(
            'tax_query',
            array(
                array(
                    'taxonomy'         => 'sfkb_category',
                    'field'            => 'term_id',
                    'terms'            => array( $term_id ),
                    'include_children' => true,
                ),
            )
        );

    }

    /**
     * Define sortable columns.
     *
     * @param array $columns Existing sortable columns.
     * @return array
     */
    public function sortable_columns( $columns ) {

        $columns['title'] = 'title';

        $columns['date'] = 'date';

        return $columns;

    }

}
