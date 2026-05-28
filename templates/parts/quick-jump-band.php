<?php
/**
 * Quick-jump band — 4-up row of icon cards sitting below the hero.
 *
 * The first 4 items optionally fall back to the canonical homepage icon set
 * (qjb-find-home, qjb-unlock-value, qjb-management, qjb-investments) when
 * the editor hasn't picked an icon attachment for the row — this lets a
 * blank-data install render the Figma reference straight out of the box.
 *
 * Each item renders as an `<a>` if `link_url` is set, otherwise as a `<div>`.
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     @type array $items List of `[ icon: int, icon_slug: string, title: string, link_url: string ]`.
 * }
 */

defined( 'ABSPATH' ) || exit;

$items = (array) ( $args['items'] ?? [] );

$items = array_values(
    array_filter(
        $items,
        static fn( $i ) => is_array( $i ) && ! empty( $i['title'] )
    )
);
if ( empty( $items ) ) {
    return;
}

// Default icon slugs for the first 4 rows when the editor leaves icon empty.
$default_slugs = [ 'qjb-find-home', 'qjb-unlock-value', 'qjb-management', 'qjb-investments' ];
?>
<div class="quick-jump-band">
    <?php foreach ( $items as $i => $item ) :
        $icon_id   = (int)    ( $item['icon']      ?? 0 );
        $icon_slug = (string) ( $item['icon_slug'] ?? '' );
        $title     = (string) ( $item['title']     ?? '' );
        $link_url  = (string) ( $item['link_url']  ?? '' );

        if ( $icon_slug === '' && $icon_id === 0 ) {
            $icon_slug = $default_slugs[ $i ] ?? '';
        }

        $tag = $link_url !== '' ? 'a' : 'div';
        ?>
        <<?php echo $tag; ?> class="qjb-card"<?php if ( $link_url !== '' ) : ?> href="<?php echo esc_url( $link_url ); ?>"<?php endif; ?>>
            <span class="qjb-card__rings" aria-hidden="true">
                <span class="qjb-card__rings-inner">
                    <span class="qjb-card__icon">
                        <?php
                        if ( $icon_id ) {
                            echo wp_get_attachment_image( $icon_id, 'thumbnail', false, [ 'alt' => '' ] );
                        } elseif ( $icon_slug !== '' ) {
                            echo estatein_inline_svg( $icon_slug ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        }
                        ?>
                    </span>
                </span>
            </span>
            <h3 class="qjb-card__label"><?php echo esc_html( $title ); ?></h3>
            <span class="qjb-card__arrow" aria-hidden="true">
                <?php echo estatein_inline_svg( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </span>
        </<?php echo $tag; ?>>
    <?php endforeach; ?>
</div>
