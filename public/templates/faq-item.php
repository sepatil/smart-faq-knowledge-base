
<?php
/**
 * Individual FAQ result template.
 *
 * Expected:
 * $faq
 * $featured
 *
 * @package Smart_FAQ_Knowledge_Base
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! isset( $faq ) || ! $faq instanceof WP_Post ) {
    return;
}

$faq_id = wp_unique_id( 'sfkb-faq-' );

// FAQ question.
$question = get_the_title( $faq );

// Featured status.
$is_featured = (
    ! empty( $featured ) ||
    (bool) get_post_meta(
        $faq->ID,
        '_sfkb_featured',
        true
    )
);

// FAQ icon.
$icon = get_post_meta(
    $faq->ID,
    '_sfkb_icon',
    true
);

if ( class_exists( 'SFKB_FAQ_Meta' ) ) {

    $icon = SFKB_FAQ_Meta::sanitize_icon( $icon );

} else {

    $icon = 'dashicons-editor-help';

}

// FAQ categories.
$terms = get_the_terms(
    $faq->ID,
    'sfkb_category'
);

$category_names = array();

$category_slugs = array();

if (
    ! empty( $terms ) &&
    ! is_wp_error( $terms )
) {

    foreach ( $terms as $term ) {

        $category_names[] = $term->name;

        $category_slugs[] = $term->slug;

    }

}

// Prepare answer.
$answer = apply_filters(
    'the_content',
    $faq->post_content
);

// Searchable content for accessibility
// and optional frontend enhancements.
$search_content = strtolower(

    wp_strip_all_tags(

        $question . ' ' .

        $faq->post_content . ' ' .

        implode( ' ', $category_names )

    )

);

?>

<article

    class="sfkb-faq-item <?php echo $is_featured ? 'is-featured' : ''; ?>"

    data-sfkb-item

    data-faq-id="<?php echo esc_attr( $faq->ID ); ?>"

    data-search="<?php echo esc_attr( $search_content ); ?>"

    data-categories="<?php echo esc_attr( implode( ' ', $category_slugs ) ); ?>"

>

    <h3 class="sfkb-faq-heading">

        <button

            type="button"

            class="sfkb-question"

            id="<?php echo esc_attr( $faq_id ); ?>"

            aria-expanded="true"

            aria-controls="<?php echo esc_attr( $faq_id . '-panel' ); ?>"

        >

            <span

                class="sfkb-question-icon dashicons <?php echo esc_attr( $icon ); ?>"

                aria-hidden="true"

            ></span>

            <span class="sfkb-question-text">

                <?php echo esc_html( $question ); ?>

                <?php if ( $is_featured ) : ?>

                    <span class="sfkb-featured-label">

                        <?php esc_html_e(
                            'Featured',
                            'smart-faq-knowledge-base'
                        ); ?>

                    </span>

                <?php endif; ?>

            </span>

            <span

                class="sfkb-toggle-icon"

                aria-hidden="true"

            ></span>

        </button>

    </h3>

    <div

        id="<?php echo esc_attr( $faq_id . '-panel' ); ?>"

        class="sfkb-answer"

        role="region"

        aria-labelledby="<?php echo esc_attr( $faq_id ); ?>"

    >

        <div class="sfkb-answer-content">

            <?php
            // WordPress-filtered FAQ content.
            echo $answer;
            ?>

            <?php if ( ! empty( $category_names ) ) : ?>

                <div class="sfkb-answer-categories">

                    <span class="sfkb-category-label">

                        <?php esc_html_e(
                            'Categories:',
                            'smart-faq-knowledge-base'
                        ); ?>

                    </span>

                    <?php foreach ( $category_names as $category_name ) : ?>

                        <span class="sfkb-category-tag">

                            <?php echo esc_html( $category_name ); ?>

                        </span>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </div>

</article>
