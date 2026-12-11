<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers FAQ taxonomies.
 *
 * @package Smart_FAQ_Knowledge_Base
 */
class SFKB_FAQ_Taxonomies {

    /**
     * Register all FAQ taxonomies.
     */
    public static function register() {

        self::register_categories();

        self::register_tags();

    }

    /**
     * Register FAQ categories.
     */
    private static function register_categories() {

        $labels = array(

            'name' => __(
                'FAQ Categories',
                'smart-faq-knowledge-base'
            ),

            'singular_name' => __(
                'FAQ Category',
                'smart-faq-knowledge-base'
            ),

            'search_items' => __(
                'Search Categories',
                'smart-faq-knowledge-base'
            ),

            'all_items' => __(
                'All Categories',
                'smart-faq-knowledge-base'
            ),

            'parent_item' => __(
                'Parent Category',
                'smart-faq-knowledge-base'
            ),

            'parent_item_colon' => __(
                'Parent Category:',
                'smart-faq-knowledge-base'
            ),

            'edit_item' => __(
                'Edit Category',
                'smart-faq-knowledge-base'
            ),

            'update_item' => __(
                'Update Category',
                'smart-faq-knowledge-base'
            ),

            'add_new_item' => __(
                'Add New Category',
                'smart-faq-knowledge-base'
            ),

            'new_item_name' => __(
                'New Category Name',
                'smart-faq-knowledge-base'
            ),

            'menu_name' => __(
                'Categories',
                'smart-faq-knowledge-base'
            ),

        );

        $args = array(

            'labels' => $labels,

            'description' => __(
                'Organize FAQs into categories.',
                'smart-faq-knowledge-base'
            ),

            'public' => true,

            'hierarchical' => true,

            'show_ui' => true,

            'show_admin_column' => false,

            'show_in_rest' => true,

            'query_var' => true,

            'rewrite' => array(
                'slug'       => 'faq-category',
                'with_front' => false,
            ),

            'rest_base' => 'faq-categories',

        );

        register_taxonomy(
            'sfkb_category',
            array( 'sfkb_faq' ),
            $args
        );

    }

    /**
     * Register FAQ tags.
     */
    private static function register_tags() {

        $labels = array(

            'name' => __(
                'FAQ Tags',
                'smart-faq-knowledge-base'
            ),

            'singular_name' => __(
                'FAQ Tag',
                'smart-faq-knowledge-base'
            ),

            'search_items' => __(
                'Search Tags',
                'smart-faq-knowledge-base'
            ),

            'popular_items' => __(
                'Popular Tags',
                'smart-faq-knowledge-base'
            ),

            'all_items' => __(
                'All Tags',
                'smart-faq-knowledge-base'
            ),

            'edit_item' => __(
                'Edit Tag',
                'smart-faq-knowledge-base'
            ),

            'update_item' => __(
                'Update Tag',
                'smart-faq-knowledge-base'
            ),

            'add_new_item' => __(
                'Add New Tag',
                'smart-faq-knowledge-base'
            ),

            'new_item_name' => __(
                'New Tag Name',
                'smart-faq-knowledge-base'
            ),

            'menu_name' => __(
                'Tags',
                'smart-faq-knowledge-base'
            ),

        );

        $args = array(

            'labels' => $labels,

            'description' => __(
                'Add tags to FAQs.',
                'smart-faq-knowledge-base'
            ),

            'public' => true,

            'hierarchical' => false,

            'show_ui' => true,

            'show_admin_column' => false,

            'show_in_rest' => true,

            'query_var' => true,

            'rewrite' => array(
                'slug'       => 'faq-tag',
                'with_front' => false,
            ),

            'rest_base' => 'faq-tags',

        );

        register_taxonomy(
            'sfkb_tag',
            array( 'sfkb_faq' ),
            $args
        );

    }

}
