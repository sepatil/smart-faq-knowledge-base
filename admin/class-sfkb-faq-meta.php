<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * FAQ custom metadata and meta boxes.
 *
 * @package Smart_FAQ_Knowledge_Base
 */
class SFKB_FAQ_Meta {

    /**
     * Metadata keys.
     */
    const META_FEATURED = '_sfkb_featured';
    const META_ENABLED  = '_sfkb_enabled';
    const META_PRIORITY = '_sfkb_priority';
    const META_ICON     = '_sfkb_icon';

    /**
     * Constructor.
     */
    public function __construct() {

        // Register the FAQ settings meta box.
        add_action(
            'add_meta_boxes_sfkb_faq',
            array( $this, 'add_meta_box' )
        );

        // Save FAQ metadata.
        add_action(
            'save_post_sfkb_faq',
            array( $this, 'save_meta_box' ),
            10,
            2
        );

        // Register additional admin columns.
        add_filter(
            'manage_sfkb_faq_posts_columns',
            array( $this, 'add_admin_columns' ),
            20
        );

        // Display additional admin column values.
        add_action(
            'manage_sfkb_faq_posts_custom_column',
            array( $this, 'render_admin_columns' ),
            20,
            2
        );

        // Make order column sortable.
        add_filter(
            'manage_edit-sfkb_faq_sortable_columns',
            array( $this, 'register_sortable_columns' )
        );

        // Load admin stylesheet.
        add_action(
            'admin_enqueue_scripts',
            array( $this, 'enqueue_admin_assets' )
        );

        add_action(
            'pre_get_posts',
            array( $this, 'filter_public_faq_queries' )
        );

    }

    /**
     * Register custom metadata.
     *
     * Called during the init action.
     */
    public static function register_meta_fields() {

        $common_args = array(

            'single' => true,

            'show_in_rest' => true,

            'auth_callback' => array(
                __CLASS__,
                'authorize_meta'
            ),

        );

        // Featured FAQ.
        register_post_meta(
            'sfkb_faq',
            self::META_FEATURED,
            array_merge(
                $common_args,
                array(
                    'type'              => 'boolean',
                    'default'           => false,
                    'sanitize_callback' => array(
                        __CLASS__,
                        'sanitize_boolean'
                    ),
                )
            )
        );

        // FAQ visibility.
        register_post_meta(
            'sfkb_faq',
            self::META_ENABLED,
            array_merge(
                $common_args,
                array(
                    'type'              => 'boolean',
                    'default'           => true,
                    'sanitize_callback' => array(
                        __CLASS__,
                        'sanitize_boolean'
                    ),
                )
            )
        );

        // Display priority.
        register_post_meta(
            'sfkb_faq',
            self::META_PRIORITY,
            array_merge(
                $common_args,
                array(
                    'type'              => 'integer',
                    'default'           => 10,
                    'sanitize_callback' => array(
                        __CLASS__,
                        'sanitize_priority'
                    ),
                )
            )
        );

        // FAQ icon.
        register_post_meta(
            'sfkb_faq',
            self::META_ICON,
            array_merge(
                $common_args,
                array(
                    'type'              => 'string',
                    'default'           => 'dashicons-editor-help',
                    'sanitize_callback' => array(
                        __CLASS__,
                        'sanitize_icon'
                    ),
                )
            )
        );

    }

    /**
     * Check metadata permissions.
     *
     * @param bool   $allowed  Existing permission result.
     * @param string $meta_key Metadata key.
     * @param int    $post_id  Post ID.
     * @return bool
     */
    public static function authorize_meta(
        $allowed,
        $meta_key,
        $post_id
    ) {

        return current_user_can(
            'edit_post',
            absint( $post_id )
        );

    }

    /**
     * Sanitize boolean values.
     *
     * @param mixed $value Submitted value.
     * @return bool
     */
    public static function sanitize_boolean( $value ) {

        return filter_var(
            $value,
            FILTER_VALIDATE_BOOLEAN
        );

    }

    /**
     * Sanitize priority.
     *
     * @param mixed $value Submitted priority.
     * @return int
     */
    public static function sanitize_priority( $value ) {

        return min(
            9999,
            max(
                0,
                absint( $value )
            )
        );

    }

    /**
     * Available FAQ icons.
     *
     * @return array
     */
    public static function get_icon_choices() {

        return array(

            'dashicons-editor-help' => __(
                'Help',
                'smart-faq-knowledge-base'
            ),

            'dashicons-info' => __(
                'Information',
                'smart-faq-knowledge-base'
            ),

            'dashicons-lightbulb' => __(
                'Tip',
                'smart-faq-knowledge-base'
            ),

            'dashicons-warning' => __(
                'Warning',
                'smart-faq-knowledge-base'
            ),

            'dashicons-star-filled' => __(
                'Featured',
                'smart-faq-knowledge-base'
            ),

            'dashicons-admin-tools' => __(
                'Tools',
                'smart-faq-knowledge-base'
            ),

        );

    }

    /**
     * Sanitize selected icon.
     *
     * @param string $value Submitted icon.
     * @return string
     */
    public static function sanitize_icon( $value ) {

        $value = sanitize_key( $value );

        $allowed_icons = array_keys(
            self::get_icon_choices()
        );

        if (
            ! in_array(
                $value,
                $allowed_icons,
                true
            )
        ) {

            return 'dashicons-editor-help';

        }

        return $value;

    }

    /**
     * Register FAQ meta box.
     */
    public function add_meta_box() {

        add_meta_box(
            'sfkb_faq_settings',

            __(
                'FAQ Display Settings',
                'smart-faq-knowledge-base'
            ),

            array(
                $this,
                'render_meta_box'
            ),

            'sfkb_faq',

            'side',

            'high'
        );

    }

    /**
     * Render the FAQ settings.
     *
     * @param WP_Post $post Current FAQ post.
     */
    public function render_meta_box( $post ) {

        // Retrieve saved metadata.
        $is_featured = (bool) get_post_meta(
            $post->ID,
            self::META_FEATURED,
            true
        );

        // Keep old FAQs enabled by default.
        $is_enabled = metadata_exists(
            'post',
            $post->ID,
            self::META_ENABLED
        )
            ? (bool) get_post_meta(
                $post->ID,
                self::META_ENABLED,
                true
            )
            : true;

        $priority = metadata_exists(
            'post',
            $post->ID,
            self::META_PRIORITY
        )
            ? (int) get_post_meta(
                $post->ID,
                self::META_PRIORITY,
                true
            )
            : 10;

        $icon = get_post_meta(
            $post->ID,
            self::META_ICON,
            true
        );

        if ( empty( $icon ) ) {
            $icon = 'dashicons-editor-help';
        }

        // Security nonce.
        wp_nonce_field(
            'sfkb_save_faq_meta',
            'sfkb_faq_meta_nonce'
        );

        ?>

        <div class="sfkb-meta-box">

            <!-- Featured FAQ -->
            <div class="sfkb-meta-field">

                <label class="sfkb-meta-label">

                    <input
                        type="checkbox"
                        name="sfkb_featured"
                        value="1"
                        <?php checked( $is_featured, true ); ?>
                    />

                    <strong>
                        <?php esc_html_e(
                            'Featured FAQ',
                            'smart-faq-knowledge-base'
                        ); ?>
                    </strong>

                </label>

                <p class="description">
                    <?php esc_html_e(
                        'Highlight this FAQ in featured sections.',
                        'smart-faq-knowledge-base'
                    ); ?>
                </p>

            </div>

            <hr />

            <!-- FAQ Visibility -->
            <div class="sfkb-meta-field">

                <label class="sfkb-meta-label">

                    <input
                        type="checkbox"
                        name="sfkb_enabled"
                        value="1"
                        <?php checked( $is_enabled, true ); ?>
                    />

                    <strong>
                        <?php esc_html_e(
                            'Show FAQ on frontend',
                            'smart-faq-knowledge-base'
                        ); ?>
                    </strong>

                </label>

                <p class="description">
                    <?php esc_html_e(
                        'Uncheck to hide this FAQ from frontend listings.',
                        'smart-faq-knowledge-base'
                    ); ?>
                </p>

            </div>

            <hr />

            <!-- Display Priority -->
            <div class="sfkb-meta-field">

                <label
                    for="sfkb_priority"
                    class="sfkb-meta-label"
                >
                    <strong>
                        <?php esc_html_e(
                            'Display Priority',
                            'smart-faq-knowledge-base'
                        ); ?>
                    </strong>
                </label>

                <input
                    type="number"
                    id="sfkb_priority"
                    name="sfkb_priority"
                    value="<?php echo esc_attr( $priority ); ?>"
                    min="0"
                    max="9999"
                    step="1"
                    class="widefat"
                />

                <p class="description">
                    <?php esc_html_e(
                        'Lower numbers have higher display priority.',
                        'smart-faq-knowledge-base'
                    ); ?>
                </p>

            </div>

            <hr />

            <!-- FAQ Icon -->
            <div class="sfkb-meta-field">

                <label
                    for="sfkb_icon"
                    class="sfkb-meta-label"
                >
                    <strong>
                        <?php esc_html_e(
                            'FAQ Icon',
                            'smart-faq-knowledge-base'
                        ); ?>
                    </strong>
                </label>

                <select
                    name="sfkb_icon"
                    id="sfkb_icon"
                    class="widefat"
                >

                    <?php foreach (
                        self::get_icon_choices()
                        as $icon_value => $icon_label
                    ) : ?>

                        <option
                            value="<?php echo esc_attr( $icon_value ); ?>"
                            <?php selected(
                                $icon,
                                $icon_value
                            ); ?>
                        >

                            <?php echo esc_html( $icon_label ); ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <p class="description">
                    <?php esc_html_e(
                        'Choose an icon for this FAQ.',
                        'smart-faq-knowledge-base'
                    ); ?>
                </p>

            </div>

        </div>

        <?php

    }

    /**
     * Save FAQ metadata securely.
     *
     * @param int     $post_id Post ID.
     * @param WP_Post $post    Post object.
     */
    public function save_meta_box( $post_id, $post ) {

        // Verify nonce presence.
        if (
            ! isset(
                $_POST['sfkb_faq_meta_nonce']
            )
        ) {
            return;
        }

        // Sanitize nonce.
        $nonce = sanitize_text_field(
            wp_unslash(
                $_POST['sfkb_faq_meta_nonce']
            )
        );

        // Verify nonce.
        if (
            ! wp_verify_nonce(
                $nonce,
                'sfkb_save_faq_meta'
            )
        ) {
            return;
        }

        // Ignore autosaves.
        if (
            defined( 'DOING_AUTOSAVE' ) &&
            DOING_AUTOSAVE
        ) {
            return;
        }

        // Ignore revisions.
        if (
            wp_is_post_autosave( $post_id ) ||
            wp_is_post_revision( $post_id )
        ) {
            return;
        }

        // Confirm post type.
        if (
            ! $post ||
            'sfkb_faq' !== $post->post_type
        ) {
            return;
        }

        // Verify editing permissions.
        if (
            ! current_user_can(
                'edit_post',
                $post_id
            )
        ) {
            return;
        }

        // Save featured status.
        $featured = isset(
            $_POST['sfkb_featured']
        ) ? 1 : 0;

        update_post_meta(
            $post_id,
            self::META_FEATURED,
            $featured
        );

        // Save visibility status.
        $enabled = isset(
            $_POST['sfkb_enabled']
        ) ? 1 : 0;

        update_post_meta(
            $post_id,
            self::META_ENABLED,
            $enabled
        );

        // Save display priority.
        $priority = isset(
            $_POST['sfkb_priority']
        )
            ? self::sanitize_priority(
                wp_unslash( $_POST['sfkb_priority'] )
            )
            : 10;

        update_post_meta(
            $post_id,
            self::META_PRIORITY,
            $priority
        );

        // Save selected FAQ icon.
        $icon = isset(
            $_POST['sfkb_icon']
        )
            ? self::sanitize_icon(
                wp_unslash( $_POST['sfkb_icon'] )
            )
            : 'dashicons-editor-help';

        update_post_meta(
            $post_id,
            self::META_ICON,
            $icon
        );

    }

    /**
     * Add custom FAQ admin columns.
     *
     * @param array $columns Existing columns.
     * @return array
     */
    public function add_admin_columns( $columns ) {

        $columns['sfkb_featured'] = __(
            'Featured',
            'smart-faq-knowledge-base'
        );

        $columns['sfkb_visibility'] = __(
            'Visibility',
            'smart-faq-knowledge-base'
        );

        $columns['sfkb_priority'] = __(
            'Priority',
            'smart-faq-knowledge-base'
        );

        $columns['sfkb_order'] = __(
            'Order',
            'smart-faq-knowledge-base'
        );

        return $columns;

    }

    /**
     * Display custom admin column content.
     *
     * @param string $column  Column name.
     * @param int    $post_id Post ID.
     */
    public function render_admin_columns(
        $column,
        $post_id
    ) {

        switch ( $column ) {

            case 'sfkb_featured':

                $featured = get_post_meta(
                    $post_id,
                    self::META_FEATURED,
                    true
                );

                if ( $featured ) {

                    echo '<span class="sfkb-admin-status sfkb-status-featured">';

                    esc_html_e(
                        'Featured',
                        'smart-faq-knowledge-base'
                    );

                    echo '</span>';

                } else {

                    echo '&mdash;';

                }

                break;

            case 'sfkb_visibility':

                $enabled = metadata_exists(
                    'post',
                    $post_id,
                    self::META_ENABLED
                )
                    ? (bool) get_post_meta(
                        $post_id,
                        self::META_ENABLED,
                        true
                    )
                    : true;

                if ( $enabled ) {

                    echo '<span class="sfkb-admin-status sfkb-status-enabled">';

                    esc_html_e(
                        'Visible',
                        'smart-faq-knowledge-base'
                    );

                    echo '</span>';

                } else {

                    echo '<span class="sfkb-admin-status sfkb-status-hidden">';

                    esc_html_e(
                        'Hidden',
                        'smart-faq-knowledge-base'
                    );

                    echo '</span>';

                }

                break;

            case 'sfkb_priority':

                $priority = metadata_exists(
                    'post',
                    $post_id,
                    self::META_PRIORITY
                )
                    ? (int) get_post_meta(
                        $post_id,
                        self::META_PRIORITY,
                        true
                    )
                    : 10;

                echo esc_html( $priority );

                break;

            case 'sfkb_order':

                $post = get_post( $post_id );

                if ( $post ) {

                    echo esc_html(
                        (string) $post->menu_order
                    );

                }

                break;

        }

    }

    /**
     * Register sortable columns.
     *
     * @param array $columns Existing sortable columns.
     * @return array
     */
    public function register_sortable_columns( $columns ) {

        $columns['sfkb_order'] = 'menu_order';

        return $columns;

    }

    /**
     * Enqueue FAQ admin stylesheet.
     *
     * @param string $hook Current admin page.
     */
    public function enqueue_admin_assets( $hook ) {

        if (
            ! in_array(
                $hook,
                array( 'post.php', 'post-new.php' ),
                true
            )
        ) {
            return;
        }

        $screen = get_current_screen();

        if (
            ! $screen ||
            'sfkb_faq' !== $screen->post_type
        ) {
            return;
        }

        wp_enqueue_style(
            'sfkb-faq-admin',
            SFKB_PLUGIN_URL . 'admin/css/sfkb-admin.css',
            array(),
            SFKB_VERSION
        );

    }


    /**
     * Hide disabled FAQs from public main queries.
     *
     * Includes FAQ archives, single FAQs,
     * category archives and tag archives.
     *
     * @param WP_Query $query Current query.
     */
    public function filter_public_faq_queries( $query ) {

        if (
            is_admin() ||
            ! $query->is_main_query()
        ) {
            return;
        }

        $is_faq_archive = $query->is_post_type_archive(
            'sfkb_faq'
        );

        $is_faq_single = $query->is_singular(
            'sfkb_faq'
        );

        $is_faq_taxonomy = (
            $query->is_tax( 'sfkb_category' ) ||
            $query->is_tax( 'sfkb_tag' )
        );

        if (
            ! $is_faq_archive &&
            ! $is_faq_single &&
            ! $is_faq_taxonomy
        ) {
            return;
        }

        // Preserve existing metadata query conditions.
        $meta_query = $query->get( 'meta_query' );

        if ( ! is_array( $meta_query ) ) {
            $meta_query = array();
        }

        // Include enabled FAQs and old FAQs
        // that have no visibility metadata yet.
        $meta_query[] = array(

            'relation' => 'OR',

            array(
                'key'     => self::META_ENABLED,
                'value'   => '1',
                'compare' => '=',
            ),

            array(
                'key'     => self::META_ENABLED,
                'compare' => 'NOT EXISTS',
            ),

        );

        $query->set(
            'meta_query',
            $meta_query
        );

    }


}
