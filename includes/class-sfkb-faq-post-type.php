<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers the FAQ Custom Post Type.
 *
 * @package Smart_FAQ_Knowledge_Base
 */
class SFKB_FAQ_Post_Type {

    /**
     * Register FAQ post type.
     */
    public static function register() {

        $labels = array(

            'name'                  => _x(
                'FAQs',
                'Post type general name',
                'smart-faq-knowledge-base'
            ),

            'singular_name'         => _x(
                'FAQ',
                'Post type singular name',
                'smart-faq-knowledge-base'
            ),

            'menu_name'             => __(
                'FAQs',
                'smart-faq-knowledge-base'
            ),

            'name_admin_bar'        => __(
                'FAQ',
                'smart-faq-knowledge-base'
            ),

            'add_new'               => __(
                'Add New',
                'smart-faq-knowledge-base'
            ),

            'add_new_item'          => __(
                'Add New FAQ',
                'smart-faq-knowledge-base'
            ),

            'new_item'              => __(
                'New FAQ',
                'smart-faq-knowledge-base'
            ),

            'edit_item'             => __(
                'Edit FAQ',
                'smart-faq-knowledge-base'
            ),

            'view_item'             => __(
                'View FAQ',
                'smart-faq-knowledge-base'
            ),

            'all_items'             => __(
                'All FAQs',
                'smart-faq-knowledge-base'
            ),

            'search_items'          => __(
                'Search FAQs',
                'smart-faq-knowledge-base'
            ),

            'not_found'             => __(
                'No FAQs found.',
                'smart-faq-knowledge-base'
            ),

            'not_found_in_trash'    => __(
                'No FAQs found in Trash.',
                'smart-faq-knowledge-base'
            ),

            'featured_image'        => __(
                'FAQ Image',
                'smart-faq-knowledge-base'
            ),

            'set_featured_image'    => __(
                'Set FAQ image',
                'smart-faq-knowledge-base'
            ),

            'remove_featured_image' => __(
                'Remove FAQ image',
                'smart-faq-knowledge-base'
            ),

        );

        $args = array(

            'labels' => $labels,

            'description' => __(
                'Manage frequently asked questions.',
                'smart-faq-knowledge-base'
            ),

            // Frontend visibility.
            'public' => true,

            'publicly_queryable' => true,

            'exclude_from_search' => false,

            // Admin visibility.
            'show_ui' => true,

            'show_in_menu' => true,

            'show_in_nav_menus' => true,

            // REST API and Gutenberg support.
            'show_in_rest' => true,

            'rest_base' => 'faqs',

            // URL configuration.
            'query_var' => true,

            'has_archive' => 'faqs',

            'rewrite' => array(
                'slug'       => 'faqs',
                'with_front' => false,
            ),

            // Permissions.
            'capability_type' => 'post',

            'map_meta_cap' => true,

            // Post type configuration.
            'hierarchical' => false,

            'menu_icon' => 'dashicons-editor-help',

            // Supported features.
            'supports' => array(
                'title',
                'editor',
                'excerpt',
                'revisions',
                'page-attributes',
                'custom-fields',
            ),

            // Associated taxonomies.
            'taxonomies' => array(
                'sfkb_category',
                'sfkb_tag',
            ),

        );

        register_post_type(
            'sfkb_faq',
            $args
        );

    }

}
