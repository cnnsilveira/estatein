<?php
/**
 * Client card — About page "Our Valued Clients" grid item.
 *
 * Figma layout: 50px-padded bordered card with 8px outer ring.
 *   - Head: "Since YYYY" (grey 18) + brand name (semibold 30) on the left,
 *     "Visit Website" ghost button on the right.
 *   - Meta row: Domain | Category, each with a small grey icon + label
 *     above a 20px white value, divided by a vertical separator.
 *   - Quote block: bordered inner panel with "What They Said 🤗" label
 *     above the testimonial copy.
 *
 * Maps existing post-meta keys to Figma slots:
 *   - `area_label`  → "Since 2019"
 *   - `domain`      → Domain value (new key, falls back to `tag`)
 *   - `category`    → Category value (new key, falls back to `tag`)
 *   - `website_url` → "Visit Website" link target
 *   - `quote`       → testimonial copy
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     @type WP_Post $post Client post object.
 * }
 */

defined( 'ABSPATH' ) || exit;

$post = $args['post'] ?? null;
if ( ! $post instanceof WP_Post ) {
    return;
}

$since       = (string) get_post_meta( $post->ID, 'area_label',  true );
$tag         = (string) get_post_meta( $post->ID, 'tag',         true );
$domain      = (string) get_post_meta( $post->ID, 'domain',      true );
$category    = (string) get_post_meta( $post->ID, 'category',    true );
$website_url = (string) get_post_meta( $post->ID, 'website_url', true );
$quote       = (string) get_post_meta( $post->ID, 'quote',       true );

// When the editor hasn't supplied the new fields, fall back to the legacy
// `tag` for whichever column is missing so existing seeds still render.
if ( $domain   === '' ) { $domain   = $tag; }
if ( $category === '' ) { $category = $tag; }

$title = (string) get_the_title( $post );

$domain_svg   = estatein_inline_svg( 'client-domain' );
$category_svg = estatein_inline_svg( 'client-category' );
?>
<article class="client-card">
    <header class="client-card__head">
        <div class="client-card__heading">
            <?php if ( $since !== '' ) : ?>
                <p class="client-card__since"><?php echo esc_html( $since ); ?></p>
            <?php endif; ?>
            <?php if ( $title !== '' ) : ?>
                <h3 class="client-card__name"><?php echo esc_html( $title ); ?></h3>
            <?php endif; ?>
        </div>
        <a class="client-card__visit" href="<?php echo esc_url( $website_url !== '' ? $website_url : '#' ); ?>"<?php echo $website_url !== '' ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
            <?php echo esc_html__( 'Visit Website', 'estatein' ); ?>
        </a>
    </header>

    <?php if ( $domain !== '' || $category !== '' ) : ?>
        <div class="client-card__meta">
            <?php if ( $domain !== '' ) : ?>
                <div class="client-card__field">
                    <div class="client-card__field-label">
                        <span class="client-card__field-icon" aria-hidden="true"><?php echo $domain_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                        <span><?php echo esc_html__( 'Domain', 'estatein' ); ?></span>
                    </div>
                    <p class="client-card__field-value"><?php echo esc_html( $domain ); ?></p>
                </div>
            <?php endif; ?>
            <?php if ( $domain !== '' && $category !== '' ) : ?>
                <span class="client-card__divider" aria-hidden="true"></span>
            <?php endif; ?>
            <?php if ( $category !== '' ) : ?>
                <div class="client-card__field">
                    <div class="client-card__field-label">
                        <span class="client-card__field-icon" aria-hidden="true"><?php echo $category_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                        <span><?php echo esc_html__( 'Category', 'estatein' ); ?></span>
                    </div>
                    <p class="client-card__field-value"><?php echo esc_html( $category ); ?></p>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ( $quote !== '' ) : ?>
        <div class="client-card__quote">
            <p class="client-card__quote-label">
                <?php echo esc_html__( 'What They Said', 'estatein' ); ?> <span aria-hidden="true">🤗</span>
            </p>
            <blockquote class="client-card__quote-body"><?php echo esc_html( $quote ); ?></blockquote>
        </div>
    <?php endif; ?>
</article>
