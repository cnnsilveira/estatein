<?php
/**
 * Custom Walker for the primary nav.
 *
 * Outputs flat, single-level BEM-styled menu items. Sub-menus are
 * intentionally ignored — the primary nav is hard-capped at depth 1 by
 * the `wp_nav_menu` call in `templates/parts/header-nav.php`, so this
 * walker doesn't need to render `<ul>` wrappers.
 *
 * @package Estatein
 * @since   0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\Nav;

use Walker_Nav_Menu;

/**
 * Walker that emits `<li class="primary-menu__item"><a class="primary-menu__link" ...>`
 * with `aria-current="page"` on the active item.
 *
 * @since 0.1.0
 */
final class WalkerPrimary extends Walker_Nav_Menu {

    /**
     * No sub-menu wrapper — depth is capped at 1.
     *
     * @since 0.1.0
     *
     * @param string $output Passed by reference; unused here.
     * @param int    $depth  Menu depth (ignored).
     * @param mixed  $args   Menu args (ignored).
     * @return void
     */
    public function start_lvl( &$output, $depth = 0, $args = null ) {
        // No-op.
    }

    /**
     * No sub-menu closer — depth is capped at 1.
     *
     * @since 0.1.0
     *
     * @param string $output Passed by reference; unused here.
     * @param int    $depth  Menu depth (ignored).
     * @param mixed  $args   Menu args (ignored).
     * @return void
     */
    public function end_lvl( &$output, $depth = 0, $args = null ) {
        // No-op.
    }

    /**
     * Emits the full `<li><a>...</a></li>` for a single menu item.
     *
     * Marks the active item with both the `primary-menu__item--current`
     * BEM modifier (for styling) and `aria-current="page"` (for assistive
     * tech). `current-menu-item` is applied by WP to whichever menu item
     * matches the current request regardless of object type — the older
     * `current_page_item` class is redundant once `current-menu-item`
     * is checked.
     *
     * @since 0.1.0
     *
     * @param string $output            Passed by reference; appended to.
     * @param object $data_object       Menu item object (WP_Post-like).
     * @param int    $depth             Menu depth (unused — flat menu).
     * @param mixed  $args              wp_nav_menu args (unused).
     * @param int    $current_object_id Current object id (unused).
     * @return void
     */
    public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
        $item    = $data_object;
        $classes = [ 'primary-menu__item' ];

        if ( in_array( 'current-menu-item', (array) $item->classes, true ) ) {
            $classes[] = 'primary-menu__item--current';
            $aria      = ' aria-current="page"';
        } else {
            $aria = '';
        }

        $url   = ! empty( $item->url ) ? esc_url( $item->url ) : '#';
        $title = esc_html( $item->title );

        $output .= sprintf(
            '<li class="%s"><a class="primary-menu__link" href="%s"%s>%s</a></li>',
            esc_attr( implode( ' ', $classes ) ),
            $url,
            $aria,
            $title
        );
    }

    /**
     * `start_el` emits the complete `<li>...</li>` — nothing to close.
     *
     * @since 0.1.0
     *
     * @param string $output      Passed by reference; unused here.
     * @param object $data_object Menu item object (ignored).
     * @param int    $depth       Menu depth (ignored).
     * @param mixed  $args        wp_nav_menu args (ignored).
     * @return void
     */
    public function end_el( &$output, $data_object, $depth = 0, $args = null ) {
        // No-op.
    }
}
