<?php
/**
 * FAQ search results template.
 *
 * Expected:
 * $regular_query
 * $featured_posts
 * $show_featured
 * $featured_only
 * $groups
 *
 * @package Smart_FAQ_Knowledge_Base
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$has_featured = (
    $show_featured &&
    ! $featured_only &&
    ! empty( $featured_posts )
);

$has_regular = ! empty( $groups );

?>

<div class="sfkb-results-content">

    <!-- Featured FAQs -->
    <?php if ( $has_featured ) : ?>

        <section class="sfkb-featured-section">

            <div class="sfkb-section-heading">

                <span
                    class="sfkb-section-icon dashicons dashicons-star-filled"
                    aria-hidden="true"
                ></span>

                <h3>

                    <?php esc_html_e(
                        'Featured Questions',
                        'smart-faq-knowledge-base'
                    ); ?>

                </h3>

            </div>

            <div class="sfkb-faq-list">

                <?php foreach ( $featured_posts as $faq ) : ?>

                    <?php
                    $featured = true;

                    include SFKB_PLUGIN_PATH .
                        'public/templates/faq-item.php';
                    ?>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>


    <!-- Regular FAQ results -->
    <?php if ( $has_regular ) : ?>

        <div class="sfkb-content">

            <?php foreach ( $groups as $group ) : ?>

                <section class="sfkb-faq-group">

                    <?php if ( ! empty( $group['title'] ) ) : ?>

                        <div class="sfkb-section-heading">

                            <h3>

                                <?php echo esc_html(
                                    $group['title']
                                ); ?>

                            </h3>

                        </div>

                    <?php endif; ?>

                    <div class="sfkb-faq-list">

                        <?php foreach ( $group['posts'] as $faq ) : ?>

                            <?php
                            $featured = false;

                            include SFKB_PLUGIN_PATH .
                                'public/templates/faq-item.php';
                            ?>

                        <?php endforeach; ?>

                    </div>

                </section>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <!-- Empty results -->
    <?php if ( ! $has_featured && ! $has_regular ) : ?>

        <div class="sfkb-empty-state">

            <span
                class="dashicons dashicons-search"
                aria-hidden="true"
            ></span>

            <h3>

                <?php esc_html_e(
                    'No matching questions found',
                    'smart-faq-knowledge-base'
                ); ?>

            </h3>

            <p>

                <?php esc_html_e(
                    'Try another search term or choose a different category.',
                    'smart-faq-knowledge-base'
                ); ?>

            </p>

        </div>

    <?php endif; ?>

</div>
