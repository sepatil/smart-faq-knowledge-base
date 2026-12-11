
<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Frontend FAQ functionality.
 *
 * @package Smart_FAQ_Knowledge_Base
 */
class SFKB_Public {

    /**
     * Shortcode name.
     */
    const SHORTCODE = 'sfkb_faqs';
    /**
     * Public class instance.
     *
     * @var SFKB_Public|null
     */
    private static $instance = null;

    /**
     * Prevent duplicate asset configuration.
     *
     * @var bool
     */
    private static $assets_enqueued = false;

    /**
     * Constructor.
     */
    public function __construct() {

        self::$instance = $this;

        add_shortcode(
            self::SHORTCODE,
            array( $this, 'render_shortcode' )
        );

        add_action(
            'wp_enqueue_scripts',
            array( $this, 'maybe_enqueue_public_assets' )
        );

    }

    /**
     * Get the existing public class instance.
     *
     * @return SFKB_Public|null
     */
    public static function get_instance() {

        return self::$instance;

    }


    /**
     * Enqueue assets early when the shortcode is in page content.
     */
    public function maybe_enqueue_public_assets() {

        if ( ! is_singular() ) {
            return;
        }

        $post = get_post();

        if (
            $post &&
            has_shortcode(
                $post->post_content,
                self::SHORTCODE
            )
        ) {

            $this->enqueue_public_assets();

        }

    }

    /**
     * Enqueue frontend assets.
     */
    public function enqueue_public_assets() {

        if ( self::$assets_enqueued ) {
            return;
        }

        // Load Dashicons.
        wp_enqueue_style( 'dashicons' );

        // Frontend stylesheet.
        wp_enqueue_style(
            'sfkb-faq-public',
            SFKB_PLUGIN_URL . 'public/css/sfkb-public.css',
            array( 'dashicons' ),
            SFKB_VERSION
        );

        // Frontend JavaScript.
        wp_enqueue_script(
            'sfkb-faq-public',
            SFKB_PLUGIN_URL . 'public/js/sfkb-public.js',
            array(),
            SFKB_VERSION,
            true
        );

        // AJAX configuration.
        $ajax_config = array(

            'ajaxUrl' => admin_url(
                'admin-ajax.php'
            ),

            'nonce' => wp_create_nonce(
                'sfkb_public_ajax'
            ),

            'action' => 'sfkb_search_faqs',

        );

        wp_add_inline_script(
            'sfkb-faq-public',

            'window.SFKB_Ajax = ' .
                wp_json_encode( $ajax_config ) .
                ';',

            'before'
        );

        // Translatable strings.
        wp_localize_script(
            'sfkb-faq-public',
            'SFKB_L10n',
            array(

                'loading' => __(
                    'Loading questions...',
                    'smart-faq-knowledge-base'
                ),

                'error' => __(
                    'Unable to load FAQs. Please try again.',
                    'smart-faq-knowledge-base'
                ),

            )
        );

        self::$assets_enqueued = true;

    }

    /**
     * Convert shortcode value to boolean.
     *
     * @param mixed $value Input.
     * @return bool
     */
    private function to_boolean( $value ) {

        return filter_var(
            $value,
            FILTER_VALIDATE_BOOLEAN
        );

    }

    /**
     * Render FAQ shortcode.
     *
     * @param array $atts Shortcode attributes.
     * @return string
     */
    public function render_shortcode( $atts ) {

        // Enqueue assets.
        $this->enqueue_public_assets();

        // Read plugin settings.
        $settings = get_option(
            'sfkb_settings',
            array()
        );

        $default_per_page = isset(
            $settings['items_per_page']
        )
            ? absint( $settings['items_per_page'] )
            : 10;

        if ( $default_per_page < 1 ) {
            $default_per_page = 10;
        }

        // Shortcode defaults.
        $atts = shortcode_atts(

            array(

                'title' => __(
                    'Frequently Asked Questions',
                    'smart-faq-knowledge-base'
                ),

                'description' => __(
                    'Find answers to common questions.',
                    'smart-faq-knowledge-base'
                ),

                'category' => '',

                'per_page' => $default_per_page,

                'featured_only' => 'false',

                'show_featured' => 'true',

                'show_search' => 'true',

                'show_categories' => 'true',

                'group_by_category' => 'false',

                'single_open' => 'true',

                'orderby' => 'priority',

                'order' => 'ASC',

            ),

            $atts,

            self::SHORTCODE

        );

        // General settings.
        $title = sanitize_text_field(
            $atts['title']
        );

        $description = sanitize_text_field(
            $atts['description']
        );

        // Number of FAQs per page.
        $per_page = max(
            1,
            min(
                50,
                absint( $atts['per_page'] )
            )
        );

        // Display options.
        $featured_only = $this->to_boolean(
            $atts['featured_only']
        );

        $show_featured = $this->to_boolean(
            $atts['show_featured']
        );

        $show_search = $this->to_boolean(
            $atts['show_search']
        );

        $show_categories = $this->to_boolean(
            $atts['show_categories']
        );

        $group_by_category = $this->to_boolean(
            $atts['group_by_category']
        );

        $single_open = $this->to_boolean(
            $atts['single_open']
        );

        // Validate sorting.
        $allowed_orderby = array(
            'priority',
            'date',
            'title',
            'menu_order',
        );

        $orderby = sanitize_key(
            $atts['orderby']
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
            sanitize_text_field( $atts['order'] )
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

        // Sanitize base category restrictions.
        $category_slugs = array_filter(
            array_map(
                'sanitize_title',
                explode( ',', $atts['category'] )
            )
        );

        // Featured-only mode uses the main results list.
        if ( $featured_only ) {

            $show_featured = false;

        }

        // Retrieve categories for filter buttons.
        $categories = array();

        if ( $show_categories ) {

            $term_args = array(

                'taxonomy' => 'sfkb_category',

                'hide_empty' => true,

                'orderby' => 'name',

                'order' => 'ASC',

            );

            if ( ! empty( $category_slugs ) ) {

                $term_args['slug'] = $category_slugs;

            }

            $categories = get_terms(
                $term_args
            );

            if ( is_wp_error( $categories ) ) {

                $categories = array();

            }

        }

        // Unique shortcode instance.
        $instance_id = wp_unique_id(
            'sfkb-instance-'
        );

        // Common query settings.
        $query_params = array(

            'search' => '',

            'category' => '',

            'base_categories' => $category_slugs,

            'orderby' => $orderby,

            'order' => $order,

        );

        /*
         * Retrieve featured FAQs.
         */
        $featured_posts = array();

        $featured_ids = array();

        if ( $show_featured ) {

            $featured_query = SFKB_FAQ_Query::get_faqs(

                array_merge(
                    $query_params,
                    array(

                        'page' => 1,

                        'per_page' => 6,

                        'featured_only' => true,

                    )
                )

            );

            $featured_posts = $featured_query->posts;

            foreach ( $featured_posts as $featured_post ) {

                $featured_ids[] = $featured_post->ID;

            }

        }

        /*
         * Retrieve initial FAQ results.
         */
        $regular_query = SFKB_FAQ_Query::get_faqs(

            array_merge(
                $query_params,
                array(

                    'page' => 1,

                    'per_page' => $per_page,

                    'featured_only' => $featured_only,

                    'exclude_ids' => $featured_ids,

                )
            )

        );

        // Initial results HTML.
        $results_html = self::render_results_markup(

            $regular_query,

            $featured_posts,

            $show_featured,

            $featured_only,

            $group_by_category

        );

        // Initial pagination.
        $pagination_html = self::render_pagination(
            $regular_query
        );

        // Total FAQ count.
        $total_found = count( $featured_posts ) +
            (int) $regular_query->found_posts;

        $result_count_text = sprintf(

            _n(
                '%s question found',
                '%s questions found',
                $total_found,
                'smart-faq-knowledge-base'
            ),

            number_format_i18n( $total_found )

        );

        // Template variables.
        ob_start();

        require SFKB_PLUGIN_PATH .
            'public/templates/faq-list.php';

        return ob_get_clean();

    }

    /**
     * Render FAQ result markup.
     *
     * Used by the initial shortcode and AJAX.
     *
     * @param WP_Query $regular_query Regular FAQs.
     * @param array    $featured_posts Featured posts.
     * @param bool     $show_featured Show featured section.
     * @param bool     $featured_only Featured-only mode.
     * @param bool     $group_by_category Group results.
     * @return string
     */
    public static function render_results_markup(

        $regular_query,

        $featured_posts = array(),

        $show_featured = true,

        $featured_only = false,

        $group_by_category = false

    ) {

        $groups = self::build_faq_groups(
            $regular_query->posts,
            $group_by_category
        );

        ob_start();

        require SFKB_PLUGIN_PATH .
            'public/templates/faq-results.php';

        return ob_get_clean();

    }

    /**
     * Group FAQs by category.
     *
     * Each FAQ appears only once. Where an FAQ has
     * several categories, its first returned term
     * determines its display group.
     *
     * @param array $posts FAQ posts.
     * @param bool  $group_by_category Grouping option.
     * @return array
     */
    public static function build_faq_groups(
        $posts,
        $group_by_category
    ) {

        if ( empty( $posts ) ) {

            return array();

        }

        if ( ! $group_by_category ) {

            return array(

                array(
                    'title' => '',
                    'posts' => $posts,
                ),

            );

        }

        $groups = array();

        foreach ( $posts as $post ) {

            $terms = get_the_terms(
                $post->ID,
                'sfkb_category'
            );

            if (
                empty( $terms ) ||
                is_wp_error( $terms )
            ) {

                $group_key = 'uncategorized';

                $group_title = __(
                    'General Questions',
                    'smart-faq-knowledge-base'
                );

            } else {

                $term = reset( $terms );

                $group_key = (string) $term->term_id;

                $group_title = $term->name;

            }

            if ( ! isset( $groups[ $group_key ] ) ) {

                $groups[ $group_key ] = array(

                    'title' => $group_title,

                    'posts' => array(),

                );

            }

            $groups[ $group_key ]['posts'][] = $post;

        }

        return array_values( $groups );

    }

    /**
     * Generate AJAX-compatible pagination.
     *
     * @param WP_Query $query FAQ query.
     * @return string
     */
    public static function render_pagination( $query ) {

        $current_page = max(
            1,
            absint( $query->get( 'paged' ) )
        );

        $max_pages = (int) $query->max_num_pages;

        if ( $max_pages <= 1 ) {

            return '';

        }

        // Determine which page numbers to display.
        if ( $max_pages <= 7 ) {

            $pages = range( 1, $max_pages );

        } elseif ( $current_page <= 4 ) {

            $pages = array( 1, 2, 3, 4, 5, '...', $max_pages );

        } elseif ( $current_page >= $max_pages - 3 ) {

            $pages = array(
                1,
                '...',
                $max_pages - 4,
                $max_pages - 3,
                $max_pages - 2,
                $max_pages - 1,
                $max_pages,
            );

        } else {

            $pages = array(
                1,
                '...',
                $current_page - 1,
                $current_page,
                $current_page + 1,
                '...',
                $max_pages,
            );

        }

        ob_start();

        ?>

        <nav
            class="sfkb-pagination"
            aria-label="<?php esc_attr_e(
                'FAQ pagination',
                'smart-faq-knowledge-base'
            ); ?>"
        >

            <button
                type="button"

                class="sfkb-page-button sfkb-page-previous"

                data-sfkb-page="<?php echo esc_attr( $current_page - 1 ); ?>"

                <?php disabled( $current_page <= 1 ); ?>
            >

                <?php esc_html_e(
                    'Previous',
                    'smart-faq-knowledge-base'
                ); ?>

            </button>

            <div class="sfkb-page-numbers">

                <?php foreach ( $pages as $page_number ) : ?>

                    <?php if ( '...' === $page_number ) : ?>

                        <span class="sfkb-pagination-ellipsis">…</span>

                    <?php else : ?>

                        <button
                            type="button"

                            class="sfkb-page-button <?php echo $current_page === $page_number ? 'is-active' : ''; ?>"

                            data-sfkb-page="<?php echo esc_attr( $page_number ); ?>"

                            <?php disabled( $current_page === $page_number ); ?>

                            <?php if ( $current_page === $page_number ) : ?>

                                aria-current="page"

                            <?php endif; ?>
                        >

                            <?php echo esc_html( $page_number ); ?>

                        </button>

                    <?php endif; ?>

                <?php endforeach; ?>

            </div>

            <button
                type="button"

                class="sfkb-page-button sfkb-page-next"

                data-sfkb-page="<?php echo esc_attr( $current_page + 1 ); ?>"

                <?php disabled( $current_page >= $max_pages ); ?>
            >

                <?php esc_html_e(
                    'Next',
                    'smart-faq-knowledge-base'
                ); ?>

            </button>

        </nav>

        <?php

        return ob_get_clean();

    }

}
