<?php
/**
 * Central FAQ query handler.
 *
 * @package Smart_FAQ_Knowledge_Base
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SFKB_FAQ_Query {

    /**
     * Retrieve FAQ records.
     *
     * @param array $params Query configuration.
     * @return WP_Query
     */
    public static function get_faqs( $params = array() ) {

        global $wpdb;

        $params = wp_parse_args(
            $params,
            array(
                'search'         => '',
                'category'       => '',
                'base_categories'=> array(),
                'page'           => 1,
                'per_page'       => 10,
                'featured_only'  => false,
                'exclude_ids'    => array(),
                'orderby'        => 'priority',
                'order'          => 'ASC',
            )
        );

        // Sanitize search.
        $search = sanitize_text_field(
            $params['search']
        );

        // Limit search length.
        if ( function_exists( 'mb_substr' ) ) {

            $search = mb_substr( $search, 0, 100 );

        } else {

            $search = substr( $search, 0, 100 );

        }

        // Sanitize category.
        $category = sanitize_title(
            $params['category']
        );

        // Sanitize base categories.
        $base_categories = array_filter(
            array_map(
                'sanitize_title',
                (array) $params['base_categories']
            )
        );

        // Sanitize pagination.
        $page = max(
            1,
            absint( $params['page'] )
        );

        $per_page = max(
            1,
            min(
                50,
                absint( $params['per_page'] )
            )
        );

        // Sanitize sorting.
        $allowed_orderby = array(
            'priority',
            'date',
            'title',
            'menu_order',
        );

        $orderby = sanitize_key(
            $params['orderby']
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

        $order = strtoupper(
            sanitize_text_field(
                $params['order']
            )
        );

        if (
            ! in_array(
                $order,
                array( 'ASC', 'DESC' ),
                true
            )
        ) {

            $order = 'ASC';

        }

        // Base query.
        $args = array(

            'post_type' => 'sfkb_faq',

            'post_status' => 'publish',

            'posts_per_page' => $per_page,

            'paged' => $page,

            'ignore_sticky_posts' => true,

            'has_password' => false,

            'no_found_rows' => false,

            'update_post_meta_cache' => true,

            'update_post_term_cache' => true,

        );

        /*
         * Visibility filtering.
         *
         * Include enabled FAQs and older records
         * that do not have visibility metadata.
         */
        $meta_query = array(

            'relation' => 'AND',

            array(

                'relation' => 'OR',

                array(
                    'key'     => '_sfkb_enabled',
                    'value'   => '1',
                    'compare' => '=',
                ),

                array(
                    'key'     => '_sfkb_enabled',
                    'compare' => 'NOT EXISTS',
                ),

            ),

        );

        // Featured-only query.
        if ( ! empty( $params['featured_only'] ) ) {

            $meta_query[] = array(

                'key'     => '_sfkb_featured',
                'value'   => '1',
                'compare' => '=',

            );

        }

        $args['meta_query'] = $meta_query;

        /*
         * Category filtering.
         *
         * A selected category overrides the base
         * shortcode category restriction.
         */
        $selected_categories = $category
            ? array( $category )
            : $base_categories;

        if ( ! empty( $selected_categories ) ) {

            $args['tax_query'] = array(

                array(

                    'taxonomy' => 'sfkb_category',

                    'field' => 'slug',

                    'terms' => $selected_categories,

                    'operator' => 'IN',

                ),

            );

        }

        // Search titles, answers and excerpts.
        if ( '' !== $search ) {

            $args['s'] = $search;

        }

        // Exclude already displayed records.
        $exclude_ids = array_filter(
            array_map(
                'absint',
                (array) $params['exclude_ids']
            )
        );

        if ( ! empty( $exclude_ids ) ) {

            $args['post__not_in'] = $exclude_ids;

        }

        // Sorting.
        if ( 'priority' === $orderby ) {

            $args['orderby'] = 'none';

        } elseif ( 'menu_order' === $orderby ) {

            $args['orderby'] = array(
                'menu_order' => $order,
                'title'      => 'ASC',
            );

        } else {

            $args['orderby'] = $orderby;

            $args['order'] = $order;

        }

        // Create a query instance.
        $faq_query = new WP_Query();

        /*
         * Extend WordPress search to include
         * FAQ category and tag names.
         */
        $search_filter = null;

        if ( '' !== $search ) {

            $search_filter = function(
                $search_sql,
                $current_query
            ) use (
                $faq_query,
                $search,
                $wpdb
            ) {

                if ( $current_query !== $faq_query ) {

                    return $search_sql;

                }

                if ( empty( $search_sql ) ) {

                    return $search_sql;

                }

                // Remove the initial SQL AND.
                $existing_search = preg_replace(
                    '/^\s*AND\s*/i',
                    '',
                    trim( $search_sql )
                );

                // Build taxonomy matching conditions.
                $words = preg_split(
                    '/\s+/',
                    $search
                );

                $term_conditions = array();

                foreach ( array_slice( $words, 0, 8 ) as $word ) {

                    if ( '' === $word ) {
                        continue;
                    }

                    $like = '%' . $wpdb->esc_like( $word ) . '%';

                    $term_conditions[] = $wpdb->prepare(
                        'sfkb_terms.name LIKE %s',
                        $like
                    );

                }

                if ( empty( $term_conditions ) ) {

                    return $search_sql;

                }

                $taxonomy_search = "
                    EXISTS (

                        SELECT 1

                        FROM {$wpdb->term_relationships} AS sfkb_rel

                        INNER JOIN {$wpdb->term_taxonomy} AS sfkb_tax
                            ON sfkb_rel.term_taxonomy_id = sfkb_tax.term_taxonomy_id

                        INNER JOIN {$wpdb->terms} AS sfkb_terms
                            ON sfkb_tax.term_id = sfkb_terms.term_id

                        WHERE
                            sfkb_rel.object_id = {$wpdb->posts}.ID

                            AND sfkb_tax.taxonomy IN (
                                'sfkb_category',
                                'sfkb_tag'
                            )

                            AND (
                                " . implode( ' OR ', $term_conditions ) . "
                            )

                    )
                ";

                return ' AND ((' .
                    $existing_search .
                    ') OR ' .
                    $taxonomy_search .
                    ')';

            };

            add_filter(
                'posts_search',
                $search_filter,
                10,
                2
            );

        }

        /*
         * Custom priority sorting.
         *
         * FAQs without a saved priority receive
         * a default priority of 10.
         */
        $orderby_filter = null;

        if ( 'priority' === $orderby ) {

            $orderby_filter = function(
                $sql_orderby,
                $current_query
            ) use (
                $faq_query,
                $wpdb,
                $order
            ) {

                if ( $current_query !== $faq_query ) {

                    return $sql_orderby;

                }

                $priority_sql = $wpdb->prepare(

                    "(SELECT CAST(meta_value AS UNSIGNED)

                    FROM {$wpdb->postmeta} AS sfkb_priority

                    WHERE
                        sfkb_priority.post_id = {$wpdb->posts}.ID

                        AND sfkb_priority.meta_key = %s

                    LIMIT 1)",

                    '_sfkb_priority'

                );

                return sprintf(

                    'COALESCE(%1$s, 10) %2$s,
                    %3$s.menu_order ASC,
                    %3$s.post_title ASC',

                    $priority_sql,

                    $order,

                    $wpdb->posts

                );

            };

            add_filter(
                'posts_orderby',
                $orderby_filter,
                10,
                2
            );

        }

        // Execute the query.
        $faq_query->query( $args );

        // Remove temporary filters.
        if ( $search_filter ) {

            remove_filter(
                'posts_search',
                $search_filter,
                10
            );

        }

        if ( $orderby_filter ) {

            remove_filter(
                'posts_orderby',
                $orderby_filter,
                10
            );

        }

        return $faq_query;

    }

}
