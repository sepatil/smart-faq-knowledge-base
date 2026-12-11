<?php
/**
 * FAQ AJAX handlers.
 *
 * @package Smart_FAQ_Knowledge_Base
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SFKB_Ajax {

    /**
     * Constructor.
     */
    public function __construct() {

        add_action(
            'wp_ajax_sfkb_search_faqs',
            array( $this, 'search_faqs' )
        );

        add_action(
            'wp_ajax_nopriv_sfkb_search_faqs',
            array( $this, 'search_faqs' )
        );

    }

    /**
     * Convert incoming value to boolean.
     *
     * @param mixed $value Input value.
     * @return bool
     */
    private function to_boolean( $value ) {

        return filter_var(
            $value,
            FILTER_VALIDATE_BOOLEAN
        );

    }

    /**
     * Handle FAQ search requests.
     */
    public function search_faqs() {

        /*
         * Verify AJAX nonce.
         *
         * This endpoint only reads public FAQs.
         * The nonce is not used as an authorization mechanism.
         */
        $nonce_valid = check_ajax_referer(
            'sfkb_public_ajax',
            'nonce',
            false
        );

        if ( false === $nonce_valid ) {

            wp_send_json_error(
                array(
                    'message' => __(
                        'Your request could not be verified. Refresh the page and try again.',
                        'smart-faq-knowledge-base'
                    ),
                ),
                403
            );

        }

        /*
         * Read and sanitize search input.
         */
        $search = '';

        if (
            isset( $_POST['search'] ) &&
            is_string( $_POST['search'] )
        ) {

            $search = sanitize_text_field(
                wp_unslash( $_POST['search'] )
            );

        }

        if ( function_exists( 'mb_substr' ) ) {

            $search = mb_substr( $search, 0, 100 );

        } else {

            $search = substr( $search, 0, 100 );

        }

        /*
         * Read selected category.
         */
        $category = '';

        if (
            isset( $_POST['category'] ) &&
            is_string( $_POST['category'] )
        ) {

            $category = sanitize_title(
                wp_unslash( $_POST['category'] )
            );

        }

        if ( 'all' === $category ) {
            $category = '';
        }

        /*
         * Read shortcode base categories.
         */
        $base_categories = array();

        if (
            isset( $_POST['base_categories'] ) &&
            is_string( $_POST['base_categories'] )
        ) {

            $raw_categories = sanitize_text_field(
                wp_unslash( $_POST['base_categories'] )
            );

            $base_categories = array_filter(
                array_map(
                    'sanitize_title',
                    explode( ',', $raw_categories )
                )
            );

        }

        /*
         * Pagination values.
         */
        $page = isset( $_POST['page'] )
            ? absint( $_POST['page'] )
            : 1;

        $page = max( 1, $page );

        $per_page = isset( $_POST['per_page'] )
            ? absint( $_POST['per_page'] )
            : 10;

        $per_page = max(
            1,
            min( 50, $per_page )
        );

        /*
         * Display settings.
         */
        $featured_only = isset( $_POST['featured_only'] )
            ? $this->to_boolean( $_POST['featured_only'] )
            : false;

        $show_featured = isset( $_POST['show_featured'] )
            ? $this->to_boolean( $_POST['show_featured'] )
            : true;

        $group_by_category = isset( $_POST['group_by_category'] )
            ? $this->to_boolean( $_POST['group_by_category'] )
            : false;

        /*
         * Ordering.
         */
        $orderby = isset( $_POST['orderby'] )
            ? sanitize_key(
                wp_unslash( $_POST['orderby'] )
            )
            : 'priority';

        $allowed_orderby = array(
            'priority',
            'date',
            'title',
            'menu_order',
        );

        if (
            ! in_array(
                $orderby,
                $allowed_orderby,
                true
            )
        ) {

            $orderby = 'priority';

        }

        $order = isset( $_POST['order'] )
            ? strtoupper(
                sanitize_text_field(
                    wp_unslash( $_POST['order'] )
                )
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
         * Common query parameters.
         */
        $query_params = array(

            'search' => $search,

            'category' => $category,

            'base_categories' => $base_categories,

            'orderby' => $orderby,

            'order' => $order,

        );

        $featured_posts = array();

        $featured_ids = array();

        /*
         * Retrieve featured FAQs separately.
         */
        if (
            $show_featured &&
            ! $featured_only
        ) {

            $featured_params = array_merge(
                $query_params,
                array(

                    'page' => 1,

                    'per_page' => 6,

                    'featured_only' => true,

                )
            );

            $featured_query = SFKB_FAQ_Query::get_faqs(
                $featured_params
            );

            $featured_posts = $featured_query->posts;

            foreach ( $featured_posts as $featured_post ) {

                $featured_ids[] = $featured_post->ID;

            }

        }

        /*
         * Retrieve regular FAQ results.
         */
        $regular_params = array_merge(
            $query_params,
            array(

                'page' => $page,

                'per_page' => $per_page,

                'featured_only' => $featured_only,

                'exclude_ids' => $featured_ids,

            )
        );

        $regular_query = SFKB_FAQ_Query::get_faqs(
            $regular_params
        );

        /*
         * Build result HTML using the same renderer
         * used by the initial shortcode display.
         */
        $results_html = SFKB_Public::render_results_markup(

            $regular_query,

            $featured_posts,

            $show_featured,

            $featured_only,

            $group_by_category

        );

        /*
         * Generate pagination HTML.
         */
        $pagination_html = SFKB_Public::render_pagination(
            $regular_query
        );

        /*
         * Calculate total results.
         */
        $total_found = count( $featured_posts ) +
            (int) $regular_query->found_posts;

        $result_count = sprintf(

            _n(
                '%s question found',
                '%s questions found',
                $total_found,
                'smart-faq-knowledge-base'
            ),

            number_format_i18n( $total_found )

        );

        /*
         * Send JSON response.
         */
        wp_send_json_success(
            array(

                'results_html' => $results_html,

                'pagination_html' => $pagination_html,

                'result_count' => $result_count,

                'total_found' => $total_found,

                'current_page' => $page,

                'max_pages' => (int) $regular_query->max_num_pages,

            )
        );

    }

}
