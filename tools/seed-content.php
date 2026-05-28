<?php
/**
 * Estatein demo content seeder.
 *
 * Usage:
 *   ddev wp eval-file wp-content/themes/estatein/tools/seed-content.php
 *   ddev wp eval-file wp-content/themes/estatein/tools/seed-content.php fresh
 *
 * Idempotent: skips items that already have the `_estatein_seeded` meta flag.
 * Passing the `fresh` positional argument wipes prior seeded items first.
 * (We use a positional `fresh` rather than `--fresh` because `wp eval-file`
 * rejects unknown `--`-prefixed flags before reaching the script.)
 *
 * Note: `wp eval-file` evaluates this file's body in WP-CLI context, so
 * `defined('ABSPATH')`, `WP_CLI`, `WP_CLI::log`, and `$args` are available
 * without a separate bootstrap.
 *
 * @package Estatein
 * @since   0.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	echo 'Run via: ddev wp eval-file ' . __FILE__ . "\n";
	exit( 1 );
}

require_once __DIR__ . '/../inc/cf7-forms.php';

$fresh = in_array( 'fresh', $args ?? array(), true );

if ( $fresh ) {
	estatein_seed_wipe();
}

WP_CLI::log( 'Seeding Estatein demo content…' );

estatein_seed_images();
estatein_seed_taxonomies();
estatein_seed_menus();
estatein_seed_customizer();
estatein_seed_properties();
estatein_seed_testimonials();
estatein_seed_team_members();
estatein_seed_services();
estatein_seed_offices();
estatein_seed_clients();
estatein_seed_faqs();
estatein_seed_pages();
estatein_seed_cf7_forms();

WP_CLI::success( 'Seed complete.' );

/**
 * Wipes every artefact the seeder owns: posts tagged with `_estatein_seeded`,
 * the 6 nav menus (taxonomy terms in `nav_menu`), and the customizer theme
 * mods listed by {@see estatein_seed_customizer_defaults()}.
 *
 * Force-deletes posts (skips trash) so a subsequent `fresh` run starts from a
 * fully clean state. Nav menus are taxonomy terms, not posts, so they need a
 * separate cleanup path; theme mods live in `wp_options` under
 * `theme_mods_{stylesheet}` and need {@see remove_theme_mod()}.
 *
 * @since 0.1.0
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 *
 * @return void
 */
function estatein_seed_wipe(): void {
	global $wpdb;

	$ids = $wpdb->get_col( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_estatein_seeded'" );
	foreach ( $ids as $id ) {
		wp_delete_post( (int) $id, true );
	}
	WP_CLI::log( '  Wiped ' . count( $ids ) . ' previously-seeded items.' );

	// If the static front page was just deleted (or otherwise points at a
	// non-existent post), reset to WP defaults so estatein_seed_pages() can
	// re-establish the static front on the next seed run — its guard requires
	// `show_on_front === 'posts'` to fire.
	$front_id = (int) get_option( 'page_on_front', 0 );
	if ( $front_id > 0 && false === get_post_status( $front_id ) ) {
		update_option( 'show_on_front', 'posts' );
		update_option( 'page_on_front', 0 );
	}

	$wiped_menus = 0;
	foreach ( estatein_seed_menu_locations() as $location ) {
		$existing = wp_get_nav_menu_object( estatein_seed_menu_name( $location ) );
		if ( $existing ) {
			wp_delete_nav_menu( (int) $existing->term_id );
			++$wiped_menus;
		}
	}
	if ( $wiped_menus > 0 ) {
		WP_CLI::log( "  Wiped {$wiped_menus} previously-seeded nav menus." );
	}

	// remove_theme_mod is a no-op when the key is absent, so an unconditional
	// call is correct. Count what was actually removed by checking before.
	$wiped_mods = 0;
	foreach ( array_keys( estatein_seed_customizer_defaults() ) as $key ) {
		if ( false !== get_theme_mod( $key, false ) ) {
			++$wiped_mods;
		}
		remove_theme_mod( $key );
	}
	if ( $wiped_mods > 0 ) {
		WP_CLI::log( "  Wiped {$wiped_mods} previously-seeded theme mods." );
	}
}

/**
 * Derives the human-readable menu name from a location slug.
 *
 * Shared between {@see estatein_seed_menus()} (which uses it to create or
 * look up menus by name) and {@see estatein_seed_wipe()} (which uses it to
 * find menus to delete). Keeping the derivation in one place prevents the
 * two call sites from drifting — a single ucwords / str_replace change here
 * propagates to both.
 *
 * @since 0.1.0
 *
 * @param string $location Location slug, e.g. `footer_menu_1`.
 * @return string Human-readable menu name, e.g. `Footer Menu 1`.
 */
function estatein_seed_menu_name( string $location ): string {
	return ucwords( str_replace( array( '_', '-' ), ' ', $location ) );
}

/**
 * Sideloads sample images from `assets/img/seed/` into the WordPress media library.
 *
 * Each imported attachment is tagged with `_estatein_seed_filename` (the source
 * file's basename) so {@see estatein_seed_image_id()} can look it up later, and
 * `_estatein_seeded` so {@see estatein_seed_wipe()} can find and delete it.
 *
 * Idempotent: skips files that already have an attachment with the matching
 * `_estatein_seed_filename` meta.
 *
 * The sideload happens against a TEMP COPY of each source file so the original
 * in `assets/img/seed/` stays untouched (WordPress's `media_handle_sideload`
 * moves rather than copies the source it's given).
 *
 * @since 0.1.0
 *
 * @return void
 */
function estatein_seed_images(): void {
	// Temporarily allow SVG sideloads — WP's default `image/svg+xml` MIME
	// rejection blocks our service-icon SVGs from landing in the media library.
	// SECURITY: SVGs can carry <script> tags and JS-event attributes (XSS vector).
	// This is safe here because seed-content.php is CLI-only (WP_CLI gate above)
	// and the source files are committed in assets/img/seed/ — not user input.
	// Do NOT extend this to non-CLI flows without routing through enshrined/svg-sanitize.
	$allow_svg_mime  = static function ( array $mimes ): array {
		$mimes['svg']  = 'image/svg+xml';
		$mimes['svgz'] = 'image/svg+xml';
		return $mimes;
	};
	$allow_svg_check = static function ( array $data, string $file, string $filename ): array {
		if ( str_ends_with( strtolower( $filename ), '.svg' ) ) {
			$data['ext']             = 'svg';
			$data['type']            = 'image/svg+xml';
			$data['proper_filename'] = $filename;
		}
		return $data;
	};
	add_filter( 'upload_mimes', $allow_svg_mime );
	add_filter( 'wp_check_filetype_and_ext', $allow_svg_check, 10, 3 );

	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$dir = get_stylesheet_directory() . '/assets/img/seed';
	if ( ! is_dir( $dir ) ) {
		WP_CLI::warning( "Seed image dir not found: {$dir}" );
		return;
	}

	$imported = 0;
	foreach ( glob( $dir . '/*.{jpg,jpeg,png,svg}', GLOB_BRACE ) ?: array() as $file ) {
		$filename = basename( $file );

		// Skip if already imported.
		$existing = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'meta_key'       => '_estatein_seed_filename',
				'meta_value'     => $filename,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		if ( ! empty( $existing ) ) {
			continue;
		}

		// Copy source → temp so sideload's move-semantics don't eat the original.
		$tmp = wp_tempnam( $filename );
		if ( ! $tmp || ! copy( $file, $tmp ) ) {
			WP_CLI::warning( "Couldn't prepare temp copy for {$filename}." );
			continue;
		}

		$aid = media_handle_sideload(
			array(
				'name'     => $filename,
				'tmp_name' => $tmp,
			),
			0
		);

		if ( is_wp_error( $aid ) ) {
			WP_CLI::warning( "Couldn't sideload {$filename}: " . $aid->get_error_message() );
			@unlink( $tmp );
			continue;
		}

		update_post_meta( $aid, '_estatein_seed_filename', $filename );
		update_post_meta( $aid, '_estatein_seeded', 1 );
		++$imported;
	}

	remove_filter( 'upload_mimes',              $allow_svg_mime );
	remove_filter( 'wp_check_filetype_and_ext', $allow_svg_check, 10 );

	WP_CLI::log( "  Seeded images ({$imported} imported)." );
}

/**
 * Looks up an attachment ID by its seed filename.
 *
 * Returns 0 when no match is found, which means later seed functions can
 * safely pass the result to `set_post_thumbnail()` (it silently no-ops on 0).
 *
 * @since 0.1.0
 *
 * @param string $filename Source filename within `assets/img/seed/` (e.g. `property-1.jpg`).
 * @return int Attachment ID, or 0 when not found.
 */
function estatein_seed_image_id( string $filename ): int {
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'meta_key'       => '_estatein_seed_filename',
			'meta_value'     => $filename,
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	return ! empty( $ids ) ? (int) $ids[0] : 0;
}

/**
 * Seeds the property / service / FAQ taxonomies with the demo terms used
 * by the rest of the seed pipeline.
 *
 * Idempotent — `term_exists` skips terms that already exist.
 *
 * @since 0.1.0
 *
 * @return void
 */
function estatein_seed_taxonomies(): void {
	$taxonomies = array(
		'property_location' => array(
			'coastal-escapes'   => 'Coastal Escapes',
			'urban-oasis'       => 'Urban Oasis',
			'countryside-charm' => 'Countryside Charm',
			'mountain-retreats' => 'Mountain Retreats',
		),
		'property_type'     => array(
			'villa'     => 'Villa',
			'apartment' => 'Apartment',
			'cottage'   => 'Cottage',
			'townhouse' => 'Townhouse',
		),
		'service_category'  => array(
			'unlock-value'          => 'Unlock Value',
			'effortless-management' => 'Effortless Management',
			'smart-investments'     => 'Smart Investments',
		),
		'faq_category'      => array(
			'general'             => 'General',
			'property-buying'     => 'Property Buying',
			'selling'             => 'Selling',
			'mortgage'            => 'Mortgage',
			'property-management' => 'Property Management',
		),
	);

	foreach ( $taxonomies as $tax => $terms ) {
		foreach ( $terms as $slug => $name ) {
			if ( term_exists( $slug, $tax ) ) {
				continue;
			}
			wp_insert_term( $name, $tax, array( 'slug' => $slug ) );
		}
	}
	WP_CLI::log( '  Seeded taxonomies.' );
}

/**
 * Creates the 6 demo nav menus and assigns them to their theme locations.
 *
 * Only creates a menu if none with the derived name already exists, and only
 * writes the location assignment when we just created it (preserves any
 * editor-driven changes on subsequent runs).
 *
 * Menu items point at the page paths the seeder will create in stage 20.6
 * (`/about/`, `/properties/`, `/services/`, `/contact/`). They resolve to
 * 404 until that task lands; that's expected.
 *
 * @since 0.1.0
 *
 * @return void
 */
function estatein_seed_menus(): void {
	$locations = (array) get_theme_mod( 'nav_menu_locations', array() );

	foreach ( estatein_seed_menu_definitions() as $location => $items ) {
		$existing = wp_get_nav_menu_object( estatein_seed_menu_name( $location ) );
		if ( $existing ) {
			// Recover the theme-location assignment if the key was removed
			// (e.g. via the Customizer's "— Select —"). An explicit 0 stays
			// untouched — that's a deliberate "unassigned" editor choice.
			if ( ! isset( $locations[ $location ] ) ) {
				$locations[ $location ] = (int) $existing->term_id;
			}
			continue;
		}
		$menu_id = wp_create_nav_menu( estatein_seed_menu_name( $location ) );
		if ( is_wp_error( $menu_id ) ) {
			continue;
		}
		foreach ( $items as list( $title, $url ) ) {
			wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-title'  => $title,
					'menu-item-url'    => $url,
					'menu-item-status' => 'publish',
					'menu-item-type'   => 'custom',
				)
			);
		}
		$locations[ $location ] = $menu_id;
	}

	// update_option (which set_theme_mod calls) already short-circuits on
	// equal values, so an unconditional write is a no-op when $locations
	// hasn't actually changed.
	set_theme_mod( 'nav_menu_locations', $locations );
	WP_CLI::log( '  Seeded nav menus.' );
}

/**
 * Returns the seeded nav menu definitions (location → items map).
 *
 * Single source of truth used by:
 *   - {@see estatein_seed_menus()} for creating menus + items
 *   - {@see estatein_seed_menu_locations()} for the wipe-side location list
 *
 * Each item is `[ title, url ]`. URLs are path-based so the menus survive
 * domain changes between local DDEV and any deployed environment.
 *
 * @since 0.1.0
 *
 * @return array<string,array<int,array{0:string,1:string}>>
 */
function estatein_seed_menu_definitions(): array {
	return array(
		'primary'       => array(
			array( 'Home', '/' ),
			array( 'About Us', '/about/' ),
			array( 'Properties', '/properties/' ),
			array( 'Services', '/services/' ),
		),
		'footer_menu_1' => array(
			array( 'Our Story', '/about/' ),
			array( 'How It Works', '/about/' ),
			array( 'Our Team', '/about/' ),
			array( 'Our Clients', '/about/' ),
		),
		'footer_menu_2' => array(
			array( 'Portfolio', '/properties/' ),
			array( 'Categories', '/properties/' ),
		),
		'footer_menu_3' => array(
			array( 'Valuation Mastery', '/services/' ),
			array( 'Strategic Marketing', '/services/' ),
			array( 'Negotiation Wizardry', '/services/' ),
			array( 'Property Management', '/services/' ),
		),
		'footer_menu_4' => array(
			array( 'Contact Form', '/contact/' ),
			array( 'Our Offices', '/contact/' ),
		),
		'footer_menu_5' => array(
			array( 'Terms of Use', '/' ),
			array( 'Privacy Policy', '/' ),
		),
	);
}

/**
 * Returns just the nav-menu location slugs the seeder owns.
 *
 * Derived from {@see estatein_seed_menu_definitions()} so the wipe and the
 * create paths can't drift on which locations exist. Used by
 * {@see estatein_seed_wipe()} to know which menu terms to delete.
 *
 * @since 0.1.0
 *
 * @return string[]
 */
function estatein_seed_menu_locations(): array {
	return array_keys( estatein_seed_menu_definitions() );
}

/**
 * Writes the theme-mod customizer defaults the design source assumes.
 *
 * Each setting is only written when it's currently unset (sentinel `__none__`
 * trick on `get_theme_mod`) so an editor's prior customisation isn't wiped on
 * re-run.
 *
 * @since 0.1.0
 *
 * @return void
 */
function estatein_seed_customizer(): void {
	foreach ( estatein_seed_customizer_defaults() as $key => $val ) {
		if ( get_theme_mod( $key, '__none__' ) === '__none__' ) {
			set_theme_mod( $key, $val );
		}
	}
	WP_CLI::log( '  Seeded customizer defaults.' );
}

/**
 * Returns the theme-mod customizer defaults the seeder owns.
 *
 * Shared source of truth between {@see estatein_seed_customizer()} (which
 * writes them when unset) and {@see estatein_seed_wipe()} (which removes them
 * on `fresh`).
 *
 * @since 0.1.0
 *
 * @return array<string,string>
 */
function estatein_seed_customizer_defaults(): array {
	return array(
		'estatein_header_cta_label'       => 'Contact Us',
		'estatein_header_cta_url'         => '/contact/',
		'estatein_footer_tagline'         => 'Your trusted partner in finding the perfect property.',
		'estatein_footer_copyright'       => '©2026 Estatein. All Rights Reserved.',
		'estatein_cta_strip_title'        => 'Start Your Real Estate Journey Today',
		'estatein_cta_strip_body'         => 'Your dream property is just a click away. Let us help you find your next home.',
		'estatein_cta_strip_button_label' => 'Explore Properties',
		'estatein_cta_strip_button_url'   => '/properties/',
		'estatein_primary_color'          => '#703BF7',
		'estatein_archive_hero_title'     => 'Find Your Dream Property',
		'estatein_archive_hero_body'      => 'Welcome to Estatein where your dream property awaits.',
		'estatein_archive_discover_title' => 'Discover a World of Possibilities',
		'estatein_archive_form_title'     => "Let's Make It Happen",
	);
}

/**
 * Seeds six demo properties with full meta — basic facts, features, gallery,
 * pricing breakdown, taxonomy assignments, and featured image.
 *
 * Idempotent — looks up existing posts by slug (the post-2.2-deprecated
 * `get_page_by_title()` replacement) before inserting, so a re-run does not
 * create duplicates. Each property's gallery is populated with all six
 * property images (own image first) so the Property Detail gallery component
 * has something meaningful to scroll through.
 *
 * Pricing breakdown keys mirror PropertyMeta::PRICING_CATEGORIES: `additional_fees`,
 * `monthly_costs`, `total_loan`, `monthly_expenses`. Each row is a
 * `{label, amount, description}` triplet matching render_pricing_row()'s shape.
 *
 * @since 0.1.0
 *
 * @return void
 */
function estatein_seed_properties(): void {
	$properties = array(
		array(
			'title'    => 'Seaside Serenity Villa',
			'location' => 'Coastal Escapes • Where Waves Beckon',
			'tax_loc'  => 'coastal-escapes',
			'tax_type' => 'villa',
			'price'    => 1250000,
			'beds'     => 3,
			'baths'    => 2,
			'area'     => 2400,
			'year'     => 2021,
			'features' => array( 'Expansive oceanfront living spaces', 'Gourmet kitchen with island', 'Infinity pool', 'Private beach access' ),
			'image'    => 'property-1.jpg',
		),
		array(
			'title'    => 'Metropolitan Haven',
			'location' => 'Urban Oasis • Life in the Heart of the City',
			'tax_loc'  => 'urban-oasis',
			'tax_type' => 'apartment',
			'price'    => 650000,
			'beds'     => 2,
			'baths'    => 2,
			'area'     => 1100,
			'year'     => 2019,
			'features' => array( 'Floor-to-ceiling windows', 'Smart-home controls', 'Rooftop terrace', 'Concierge service' ),
			'image'    => 'property-2.jpg',
		),
		array(
			'title'    => 'Rustic Retreat Cottage',
			'location' => 'Countryside Charm • Escape to Nature',
			'tax_loc'  => 'countryside-charm',
			'tax_type' => 'cottage',
			'price'    => 380000,
			'beds'     => 2,
			'baths'    => 1,
			'area'     => 950,
			'year'     => 2015,
			'features' => array( 'Wood-burning fireplace', 'Wraparound porch', 'Mountain views', 'Two-acre lot' ),
			'image'    => 'property-3.jpg',
		),
		array(
			'title'    => 'Alpine View Townhouse',
			'location' => 'Mountain Retreats • Modern Comfort',
			'tax_loc'  => 'mountain-retreats',
			'tax_type' => 'townhouse',
			'price'    => 820000,
			'beds'     => 3,
			'baths'    => 3,
			'area'     => 1850,
			'year'     => 2022,
			'features' => array( 'Ski-in/ski-out access', 'Heated garage', 'Open floor plan', 'Hot tub' ),
			'image'    => 'property-4.jpg',
		),
		array(
			'title'    => 'Bayfront Modern Villa',
			'location' => 'Coastal Escapes • Bayfront Living',
			'tax_loc'  => 'coastal-escapes',
			'tax_type' => 'villa',
			'price'    => 2400000,
			'beds'     => 5,
			'baths'    => 4,
			'area'     => 4500,
			'year'     => 2023,
			'features' => array( 'Private dock', 'Home theater', 'Wine cellar', 'Guest suite' ),
			'image'    => 'property-5.jpg',
		),
		array(
			'title'    => 'Downtown Loft',
			'location' => 'Urban Oasis • Industrial Chic',
			'tax_loc'  => 'urban-oasis',
			'tax_type' => 'apartment',
			'price'    => 540000,
			'beds'     => 1,
			'baths'    => 1,
			'area'     => 850,
			'year'     => 2017,
			'features' => array( 'Exposed brick walls', 'High ceilings', 'Bike storage', 'Pet-friendly' ),
			'image'    => 'property-6.jpg',
		),
	);

	// Collect every property image up-front so each property's gallery can
	// include the full set (own image first) for a richer demo gallery.
	$all_property_images = array();
	for ( $i = 1; $i <= 6; $i++ ) {
		$gid = estatein_seed_image_id( "property-{$i}.jpg" );
		if ( $gid ) {
			$all_property_images[] = $gid;
		}
	}

	foreach ( $properties as $p ) {
		// Replacement for the WP-6.2-deprecated get_page_by_title().
		$existing = get_posts(
			array(
				'post_type'      => 'property',
				'name'           => sanitize_title( $p['title'] ),
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		if ( ! empty( $existing ) ) {
			continue;
		}

		$property_id = wp_insert_post(
			array(
				'post_type'    => 'property',
				'post_title'   => $p['title'],
				'post_status'  => 'publish',
				'post_content' => 'A stunning ' . strtolower( $p['title'] ) . ' featuring everything modern buyers seek.',
				'post_excerpt' => 'Curated property in the ' . $p['location'] . '.',
			)
		);
		if ( is_wp_error( $property_id ) || ! $property_id ) {
			continue;
		}

		wp_set_object_terms( $property_id, $p['tax_loc'], 'property_location' );
		wp_set_object_terms( $property_id, $p['tax_type'], 'property_type' );

		update_post_meta( $property_id, 'price',          $p['price'] );
		update_post_meta( $property_id, 'location_label', $p['location'] );
		update_post_meta( $property_id, 'bedrooms',       $p['beds'] );
		update_post_meta( $property_id, 'bathrooms',      $p['baths'] );
		update_post_meta( $property_id, 'area_sqft',      $p['area'] );
		update_post_meta( $property_id, 'build_year',     $p['year'] );
		update_post_meta( $property_id, 'features',       $p['features'] );

		$img_id = estatein_seed_image_id( $p['image'] );
		if ( $img_id ) {
			set_post_thumbnail( $property_id, $img_id );

			// Build gallery: own image first, then the rest in order, de-duped.
			$gallery = array( $img_id );
			foreach ( $all_property_images as $other_id ) {
				if ( $other_id !== $img_id ) {
					$gallery[] = $other_id;
				}
			}
			update_post_meta( $property_id, 'gallery', array_values( array_unique( $gallery ) ) );
		}

		// Pricing breakdown — sample rows per category. Keys match
		// PropertyMeta::PRICING_CATEGORIES; row shape matches render_pricing_row().
		update_post_meta(
			$property_id,
			'pricing_breakdown',
			array(
				'additional_fees'  => array(
					array( 'label' => 'Property Tax',   'amount' => 5000, 'description' => 'Annual property tax estimate.' ),
					array( 'label' => 'Closing Costs',  'amount' => 3000, 'description' => 'Title, escrow, and filing fees.' ),
				),
				'monthly_costs'    => array(
					array( 'label' => 'HOA Dues',       'amount' => 350,  'description' => 'Monthly homeowners association fee.' ),
					array( 'label' => 'Utilities',      'amount' => 220,  'description' => 'Electric, water, internet.' ),
				),
				'total_loan'       => array(
					array( 'label' => 'Principal',      'amount' => (int) ( $p['price'] * 0.8 ), 'description' => '30-year fixed mortgage at 6.5%.' ),
					array( 'label' => 'Down Payment',   'amount' => (int) ( $p['price'] * 0.2 ), 'description' => '20% down.' ),
				),
				'monthly_expenses' => array(
					array( 'label' => 'Insurance',      'amount' => 180,  'description' => 'Home + flood coverage.' ),
				),
			)
		);

		update_post_meta( $property_id, '_estatein_seeded', 1 );
	}

	WP_CLI::log( '  Seeded properties.' );
}

/**
 * Seeds 3 demo testimonials.
 *
 * Idempotent — re-runs skip testimonials already present (slug-based lookup,
 * replacing the WP-6.2-deprecated `get_page_by_title()`).
 *
 * Each testimonial's avatar attachment ID is stored in the `author_avatar`
 * meta (what `templates/parts/testimonial-card.php` actually reads) and is
 * ALSO set as the featured image so the post has a thumbnail in admin lists.
 *
 * @since 0.1.0
 *
 * @return void
 */
function estatein_seed_testimonials(): void {
	$items = array(
		array( 'title' => 'Wade Warren testimonial',    'headline' => 'A trusted partner.',     'quote' => 'Estatein helped us find our dream home in record time. The team is exceptional.', 'rating' => 5, 'name' => 'Wade Warren',    'handle' => '@WadeWarren', 'image' => 'testimonial-1.jpg' ),
		array( 'title' => 'Emelie Thomson testimonial', 'headline' => 'Efficient and reliable!','quote' => 'Top-tier service from listing to close. Highly recommended.',                       'rating' => 5, 'name' => 'Emelie Thomson', 'handle' => '@EmelieT',    'image' => 'testimonial-2.jpg' ),
		array( 'title' => 'Tomas Anderson testimonial', 'headline' => 'Exceptional Service!',   'quote' => 'They understood exactly what we wanted. Smooth, professional, friendly.',           'rating' => 4, 'name' => 'Tomas Anderson', 'handle' => '@TomasA',     'image' => 'testimonial-3.jpg' ),
	);

	foreach ( $items as $i ) {
		$existing = get_posts(
			array(
				'post_type'      => 'testimonial',
				'name'           => sanitize_title( $i['title'] ),
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		if ( ! empty( $existing ) ) {
			continue;
		}

		$tid = wp_insert_post(
			array(
				'post_type'   => 'testimonial',
				'post_title'  => $i['title'],
				'post_status' => 'publish',
			)
		);
		if ( is_wp_error( $tid ) || ! $tid ) {
			continue;
		}

		update_post_meta( $tid, 'headline',      $i['headline'] );
		update_post_meta( $tid, 'quote',         $i['quote'] );
		update_post_meta( $tid, 'rating',        $i['rating'] );
		update_post_meta( $tid, 'author_name',   $i['name'] );
		update_post_meta( $tid, 'author_handle', $i['handle'] );

		$img_id = estatein_seed_image_id( $i['image'] );
		if ( $img_id ) {
			// `author_avatar` is what the testimonial card template reads;
			// the featured image is set too so admin lists show a thumbnail.
			update_post_meta( $tid, 'author_avatar', $img_id );
			set_post_thumbnail( $tid, $img_id );
		}

		update_post_meta( $tid, '_estatein_seeded', 1 );
	}
	WP_CLI::log( '  Seeded testimonials.' );
}

/**
 * Seeds 4 demo team members.
 *
 * Idempotent — re-runs skip team members already present (slug-based lookup,
 * replacing the WP-6.2-deprecated `get_page_by_title()`).
 *
 * Sets `menu_order` so the team grid renders in a stable order.
 *
 * @since 0.1.0
 *
 * @return void
 */
function estatein_seed_team_members(): void {
	// Figma About page (89:5151) reference: Founder / CRE Officer / Head
	// of Property Management / Legal Counsel. Each card shows a Twitter
	// button + "Say Hello 👋" pill; placeholder URLs let the markup
	// render end-to-end out of the box.
	$members = array(
		array( 'name' => 'Max Mitchell',   'role' => 'Founder',                      'image' => 'team-1.jpg', 'twitter' => 'https://twitter.com/maxmitchell',   'email' => 'max@estatein.example' ),
		array( 'name' => 'Sarah Johnson',  'role' => 'Chief Real Estate Officer',    'image' => 'team-2.jpg', 'twitter' => 'https://twitter.com/sarahjohnson',  'email' => 'sarah@estatein.example' ),
		array( 'name' => 'David Brown',    'role' => 'Head of Property Management',  'image' => 'team-3.jpg', 'twitter' => 'https://twitter.com/davidbrown',    'email' => 'david@estatein.example' ),
		array( 'name' => 'Michael Turner', 'role' => 'Legal Counsel',                'image' => 'team-4.jpg', 'twitter' => 'https://twitter.com/michaelturner', 'email' => 'michael@estatein.example' ),
	);

	foreach ( $members as $i => $m ) {
		$existing = get_posts(
			array(
				'post_type'      => 'team_member',
				'name'           => sanitize_title( $m['name'] ),
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		if ( ! empty( $existing ) ) {
			continue;
		}

		$tid = wp_insert_post(
			array(
				'post_type'   => 'team_member',
				'post_title'  => $m['name'],
				'post_status' => 'publish',
				'menu_order'  => $i + 1,
			)
		);
		if ( is_wp_error( $tid ) || ! $tid ) {
			continue;
		}

		update_post_meta( $tid, 'role', $m['role'] );
		if ( ! empty( $m['twitter'] ) ) {
			update_post_meta( $tid, 'social_twitter', $m['twitter'] );
		}
		if ( ! empty( $m['email'] ) ) {
			update_post_meta( $tid, 'contact_email', $m['email'] );
		}

		$img_id = estatein_seed_image_id( $m['image'] );
		if ( $img_id ) {
			set_post_thumbnail( $tid, $img_id );
		}

		update_post_meta( $tid, '_estatein_seeded', 1 );
	}
	WP_CLI::log( '  Seeded team members.' );
}

/**
 * Seeds 12 demo services across the 3 service_category terms.
 *
 * Each service gets a `short_description` meta plus an `icon` attachment
 * (sideloaded from `assets/img/seed/service-icon-N.svg`). Idempotent — re-runs
 * skip services already present (slug-based lookup, replacing the
 * WP-6.2-deprecated `get_page_by_title()`).
 *
 * Meta keys (`short_description`, `icon`) match ServiceMeta's contract.
 *
 * @since 0.1.0
 *
 * @return void
 */
function estatein_seed_services(): void {
	$services = array(
		// unlock-value (4)
		array( 'title' => 'Valuation Mastery',       'cat' => 'unlock-value',          'desc' => 'Accurate market valuations grounded in local data.', 'icon' => 'service-icon-1.svg' ),
		array( 'title' => 'Strategic Marketing',     'cat' => 'unlock-value',          'desc' => 'Targeted campaigns that reach qualified buyers.',    'icon' => 'service-icon-2.svg' ),
		array( 'title' => 'Negotiation Wizardry',    'cat' => 'unlock-value',          'desc' => 'We secure the best terms on every deal.',            'icon' => 'service-icon-3.svg' ),
		array( 'title' => 'Closing Success',         'cat' => 'unlock-value',          'desc' => 'Smooth, transparent closings end to end.',           'icon' => 'service-icon-4.svg' ),

		// effortless-management (4)
		array( 'title' => 'Tenant Harmony',          'cat' => 'effortless-management', 'desc' => 'Vet, place, and support reliable tenants.',          'icon' => 'service-icon-5.svg' ),
		array( 'title' => 'Maintenance Ease',        'cat' => 'effortless-management', 'desc' => '24/7 maintenance handled by our network.',           'icon' => 'service-icon-6.svg' ),
		array( 'title' => 'Financial Peace of Mind', 'cat' => 'effortless-management', 'desc' => 'Rent collection, statements, and reporting.',        'icon' => 'service-icon-7.svg' ),
		array( 'title' => 'Legal Guardian',          'cat' => 'effortless-management', 'desc' => 'Compliance with local rental regulations.',          'icon' => 'service-icon-8.svg' ),

		// smart-investments (4)
		array( 'title' => 'Market Insight',          'cat' => 'smart-investments',     'desc' => 'Data-driven analyses of emerging markets.',          'icon' => 'service-icon-9.svg' ),
		array( 'title' => 'ROI Assessment',          'cat' => 'smart-investments',     'desc' => 'Calculate cash flow and long-term return.',          'icon' => 'service-icon-10.svg' ),
		array( 'title' => 'Customized Strategies',   'cat' => 'smart-investments',     'desc' => 'Tailored plans for your investment goals.',          'icon' => 'service-icon-11.svg' ),
		array( 'title' => 'Diversification Mastery', 'cat' => 'smart-investments',     'desc' => 'Spread risk across asset types and locations.',      'icon' => 'service-icon-12.svg' ),
	);

	foreach ( $services as $s ) {
		$existing = get_posts(
			array(
				'post_type'      => 'service',
				'name'           => sanitize_title( $s['title'] ),
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		if ( ! empty( $existing ) ) {
			continue;
		}

		$service_id = wp_insert_post(
			array(
				'post_type'   => 'service',
				'post_title'  => $s['title'],
				'post_status' => 'publish',
			)
		);
		if ( is_wp_error( $service_id ) || ! $service_id ) {
			continue;
		}

		wp_set_object_terms( $service_id, $s['cat'], 'service_category' );
		update_post_meta( $service_id, 'short_description', $s['desc'] );

		$icon_id = estatein_seed_image_id( $s['icon'] );
		if ( $icon_id ) {
			update_post_meta( $service_id, 'icon', $icon_id );
		}

		update_post_meta( $service_id, '_estatein_seeded', 1 );
	}
	WP_CLI::log( '  Seeded services.' );
}

/**
 * Seeds 2 demo offices with full address/contact metadata.
 *
 * Idempotent — re-runs skip offices already present (slug-based lookup,
 * replacing the WP-6.2-deprecated `get_page_by_title()`). `map_url` is left
 * unset on purpose; the office card renders gracefully without the
 * "Get Directions" button when the value is empty.
 *
 * Meta keys (`address`, `phone`, `email`, `hours`) match OfficeMeta's contract.
 *
 * @since 0.1.0
 *
 * @return void
 */
function estatein_seed_offices(): void {
	$offices = array(
		array( 'name' => 'Estatein Plaza, City Center', 'addr' => "123 Estatein Plaza, City Center\nMetropolis",        'phone' => '+1 (555) 123-4567', 'email' => 'info@estatein.com',     'hours' => 'Mon–Fri 9am–5pm' ),
		array( 'name' => 'Estatein Avenue, Downtown',   'addr' => "456 Estatein Avenue, Downtown District\nMetropolis", 'phone' => '+1 (555) 987-6543', 'email' => 'downtown@estatein.com', 'hours' => 'Mon–Sat 10am–6pm' ),
	);

	foreach ( $offices as $o ) {
		$existing = get_posts(
			array(
				'post_type'      => 'office',
				'name'           => sanitize_title( $o['name'] ),
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		if ( ! empty( $existing ) ) {
			continue;
		}

		$office_id = wp_insert_post(
			array(
				'post_type'   => 'office',
				'post_title'  => $o['name'],
				'post_status' => 'publish',
			)
		);
		if ( is_wp_error( $office_id ) || ! $office_id ) {
			continue;
		}

		update_post_meta( $office_id, 'address', $o['addr'] );
		update_post_meta( $office_id, 'phone',   $o['phone'] );
		update_post_meta( $office_id, 'email',   $o['email'] );
		update_post_meta( $office_id, 'hours',   $o['hours'] );
		update_post_meta( $office_id, '_estatein_seeded', 1 );
	}
	WP_CLI::log( '  Seeded offices.' );
}

/**
 * Seeds 4 demo clients with area / tag / rating / quote / logo metadata.
 *
 * Each client's logo attachment ID is stored in the `logo` meta (what
 * ClientMeta and the client-card template read) and is ALSO set as the
 * featured image so admin lists show a thumbnail.
 *
 * Idempotent — re-runs skip clients already present (slug-based lookup,
 * replacing the WP-6.2-deprecated `get_page_by_title()`).
 *
 * Meta keys (`area_label`, `tag`, `rating`, `quote`, `logo`) match
 * ClientMeta's contract.
 *
 * @since 0.1.0
 *
 * @return void
 */
function estatein_seed_clients(): void {
	// Seeds match the About-page Figma reference (`89:5151`). The new
	// `domain`, `category`, and `website_url` keys back the client-card
	// Domain | Category meta row and the "Visit Website" button.
	$clients = array(
		array(
			'name'    => 'ABC Corporation',
			'area'    => 'Since 2019',
			'tag'     => 'Luxury Home Development',
			'domain'  => 'Commercial Real Estate',
			'category'=> 'Luxury Home Development',
			'website' => 'https://example.com/abc',
			'rating'  => 5,
			'quote'   => "Estatein's expertise in finding the perfect office space for our expanding operations was invaluable. They truly understand our business needs.",
			'image'   => 'client-1.jpg',
		),
		array(
			'name'    => 'GreenTech Enterprises',
			'area'    => 'Since 2018',
			'tag'     => 'Retail Space',
			'domain'  => 'Commercial Real Estate',
			'category'=> 'Retail Space',
			'website' => 'https://example.com/greentech',
			'rating'  => 5,
			'quote'   => "Estatein's ability to identify prime retail locations helped us expand our brand presence. They are a trusted partner in our growth.",
			'image'   => 'client-2.jpg',
		),
		array(
			'name'    => 'Skyline Realty',
			'area'    => 'Since 2020',
			'tag'     => 'Commercial Brokerage',
			'domain'  => 'Commercial Real Estate',
			'category'=> 'Commercial Brokerage',
			'website' => 'https://example.com/skyline',
			'rating'  => 4,
			'quote'   => 'Reliable, knowledgeable, and easy to work with — the partner we needed for a multi-site portfolio.',
			'image'   => 'client-3.jpg',
		),
		array(
			'name'    => 'Harbor Logistics',
			'area'    => 'Since 2017',
			'tag'     => 'Industrial',
			'domain'  => 'Industrial Real Estate',
			'category'=> 'Warehousing & Distribution',
			'website' => 'https://example.com/harbor',
			'rating'  => 5,
			'quote'   => 'Helped us scale into the warehouse we needed — quickly, and on terms that fit our growth curve.',
			'image'   => 'client-4.jpg',
		),
	);

	foreach ( $clients as $c ) {
		$existing = get_posts(
			array(
				'post_type'      => 'client',
				'name'           => sanitize_title( $c['name'] ),
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		if ( ! empty( $existing ) ) {
			continue;
		}

		$client_id = wp_insert_post(
			array(
				'post_type'   => 'client',
				'post_title'  => $c['name'],
				'post_status' => 'publish',
			)
		);
		if ( is_wp_error( $client_id ) || ! $client_id ) {
			continue;
		}

		update_post_meta( $client_id, 'area_label',  $c['area'] );
		update_post_meta( $client_id, 'tag',         $c['tag'] );
		update_post_meta( $client_id, 'domain',      $c['domain'] ?? $c['tag'] );
		update_post_meta( $client_id, 'category',    $c['category'] ?? $c['tag'] );
		update_post_meta( $client_id, 'website_url', $c['website'] ?? '' );
		update_post_meta( $client_id, 'rating',      $c['rating'] );
		update_post_meta( $client_id, 'quote',       $c['quote'] );

		$img_id = estatein_seed_image_id( $c['image'] );
		if ( $img_id ) {
			// `logo` is what ClientMeta and the client-card template read;
			// the featured image is set too so admin lists show a thumbnail.
			update_post_meta( $client_id, 'logo', $img_id );
			set_post_thumbnail( $client_id, $img_id );
		}

		update_post_meta( $client_id, '_estatein_seeded', 1 );
	}
	WP_CLI::log( '  Seeded clients.' );
}

/**
 * Seeds 6 demo FAQs across the 5 seeded `faq_category` terms.
 *
 * Idempotent — re-runs skip FAQs already present (slug-based lookup,
 * replacing the WP-6.2-deprecated `get_page_by_title()`). The FAQ answer
 * lives in `post_content`; the category is assigned via term slug.
 *
 * @since 0.1.0
 *
 * @return void
 */
function estatein_seed_faqs(): void {
	$faqs = array(
		array( 'q' => 'How do I search for properties on Estatein?',                         'a' => 'Use the search bar and filters on the Properties page.',                         'cat' => 'general' ),
		array( 'q' => 'What documents do I need to apply for a property through Estatein?', 'a' => 'Proof of identity, income verification, and credit report.',                     'cat' => 'property-buying' ),
		array( 'q' => 'How can I list my property on Estatein?',                             'a' => 'Get in touch via the Contact form and our team will walk you through listing.', 'cat' => 'selling' ),
		array( 'q' => 'What financing options does Estatein support?',                       'a' => 'Conventional, FHA, VA, and jumbo loans through our preferred lender network.', 'cat' => 'mortgage' ),
		array( 'q' => 'Does Estatein offer property management services?',                   'a' => 'Yes — see the Services page for our property-management packages.',            'cat' => 'property-management' ),
		array( 'q' => 'How do I schedule a property tour?',                                  'a' => 'Click "View Property Details" on any listing and use the inquiry form.',        'cat' => 'property-buying' ),
	);

	foreach ( $faqs as $f ) {
		$existing = get_posts(
			array(
				'post_type'      => 'faq',
				'name'           => sanitize_title( $f['q'] ),
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		if ( ! empty( $existing ) ) {
			continue;
		}

		$fid = wp_insert_post(
			array(
				'post_type'    => 'faq',
				'post_title'   => $f['q'],
				'post_content' => $f['a'],
				'post_status'  => 'publish',
			)
		);
		if ( is_wp_error( $fid ) || ! $fid ) {
			continue;
		}

		wp_set_object_terms( $fid, $f['cat'], 'faq_category' );
		update_post_meta( $fid, '_estatein_seeded', 1 );
	}
	WP_CLI::log( '  Seeded FAQs.' );
}

/**
 * Seeds the 4 demo Pages (Home, About, Services, Contact) with template
 * assignments and the per-template PageMeta arrays the front-end consumes.
 *
 * Idempotency policy (matters for the demo's editor lifecycle):
 *
 * - On FIRST CREATION (the page didn't exist when this run started), the
 *   seeder writes everything: ownership flag, static-front-page assignment
 *   (Home only), featured image, and the full per-template PageMeta payload.
 * - On RE-RUN against an already-seeded page, the seeder only re-asserts
 *   the page template (load-bearing — without it the wrong layout renders)
 *   and FILLS any meta keys missing from the page. Editor tweaks to
 *   existing meta values, the featured image, and the static-front-page
 *   assignment all survive untouched.
 *
 * To re-baseline a page to seeded values (wiping editor edits), run the
 * seeder with the `fresh` argument — `estatein_seed_wipe()` deletes
 * seeder-owned content and resets WP options the seeder owns, then this
 * function re-creates everything from scratch.
 *
 * Slugs are pinned explicitly (home / about / services / contact) so they
 * match the URLs seeded nav menus point at (`/about/`, `/services/`,
 * `/contact/`) — without pinning, "About Us" would derive `about-us`.
 *
 * @since 0.1.0
 *
 * @return void
 */
function estatein_seed_pages(): void {
	$hero_home_id  = estatein_seed_image_id( 'hero-home.jpg' );
	$hero_about_id = estatein_seed_image_id( 'hero-about.jpg' );
	$collage_ids   = array_values(
		array_filter(
			array(
				estatein_seed_image_id( 'contact-collage-1.jpg' ),
				estatein_seed_image_id( 'contact-collage-2.jpg' ),
				estatein_seed_image_id( 'contact-collage-3.jpg' ),
			)
		)
	);

	// Service-icon attachments — reused as `values[]` and `quick_jump_band[]`
	// icons. Plan-verbatim sets `icon => 0`; the real attachment IDs make the
	// icon cells render with content rather than empty placeholders.
	$value_icon_ids = array(
		estatein_seed_image_id( 'service-icon-1.svg' ),
		estatein_seed_image_id( 'service-icon-2.svg' ),
		estatein_seed_image_id( 'service-icon-3.svg' ),
		estatein_seed_image_id( 'service-icon-4.svg' ),
	);
	$qjb_icon_ids   = array(
		estatein_seed_image_id( 'service-icon-5.svg' ),
		estatein_seed_image_id( 'service-icon-6.svg' ),
		estatein_seed_image_id( 'service-icon-7.svg' ),
		estatein_seed_image_id( 'service-icon-8.svg' ),
	);

	$pages = array(
		array(
			'title'    => 'Home',
			'slug'     => 'home',
			'template' => '',
			'is_front' => true,
			'thumb'    => $hero_home_id,
			'meta'     => array(
				'hero_title'                 => 'Discover Your Dream Property with Estatein',
				'hero_body'                  => 'Your journey to finding the perfect property begins here. Explore our listings to find the home that matches your dreams.',
				'hero_cta_label'             => 'Browse Properties',
				'hero_cta_url'               => '/properties/',
				'hero_cta_secondary_label'   => 'Learn More',
				'hero_cta_secondary_url'     => '/about/',
				'hero_stats'                 => array(
					array( 'value' => '200+', 'label' => 'Happy Customers' ),
					array( 'value' => '10k+', 'label' => 'Properties For Clients' ),
					array( 'value' => '16+',  'label' => 'Years of Experience' ),
				),
				'quick_jump_band'            => array(
					array( 'icon' => $qjb_icon_ids[0], 'title' => 'Find Your Dream Home',                  'subtitle' => 'Discover properties matched to your taste and budget.', 'link_url' => '/properties/' ),
					array( 'icon' => $qjb_icon_ids[1], 'title' => 'Unlock Property Value',                 'subtitle' => 'Maximise the value of your real estate assets.',         'link_url' => '/services/' ),
					array( 'icon' => $qjb_icon_ids[2], 'title' => 'Effortless Property Management',       'subtitle' => 'Hands-off management for owners.',                       'link_url' => '/services/' ),
					array( 'icon' => $qjb_icon_ids[3], 'title' => 'Smart Investments, Informed Decisions', 'subtitle' => 'Data-driven guidance for investors.',                    'link_url' => '/about/' ),
				),
				'featured_properties_title'  => 'Featured Properties',
				'testimonials_title'         => 'What Our Clients Say',
				'faq_title'                  => 'Frequently Asked Questions',
			),
		),
		array(
			'title'    => 'About Us',
			'slug'     => 'about',
			'template' => 'page-about.php',
			'is_front' => false,
			'thumb'    => $hero_about_id,
			'meta'     => array(
				'hero_title'         => 'Our Journey',
				'hero_body'          => 'Discover the story behind Estatein — our mission, values, and the people that make it happen.',
				'journey_stats'      => array(
					array( 'value' => '200+', 'label' => 'Happy Customers' ),
					array( 'value' => '10k+', 'label' => 'Properties For Clients' ),
					array( 'value' => '16+',  'label' => 'Years of Experience' ),
				),
				'values_title'       => 'Our Values',
				'values'             => array(
					array( 'icon' => $value_icon_ids[0], 'title' => 'Trust',          'body' => 'We build long-term relationships through honesty.' ),
					array( 'icon' => $value_icon_ids[1], 'title' => 'Excellence',     'body' => 'We hold ourselves to the highest standards.' ),
					array( 'icon' => $value_icon_ids[2], 'title' => 'Client-Centric', 'body' => 'Your goals drive every decision we make.' ),
					array( 'icon' => $value_icon_ids[3], 'title' => 'Our Commitment', 'body' => "We're with you from search to close." ),
				),
				'achievements_title' => 'Our Achievements',
				'achievements'       => array(
					array( 'value' => '3+',   'title' => 'Years of Excellence',  'body' => 'Consistently delivering results.' ),
					array( 'value' => '500+', 'title' => 'Happy Clients',        'body' => 'Repeat and referred customers.' ),
					array( 'value' => '20+',  'title' => 'Industry Recognition', 'body' => 'Awarded by local boards.' ),
				),
				'process_title'      => 'Navigating the Estatein Experience',
				'process_steps'      => array(
					array( 'step_label' => 'Step 01', 'title' => 'Discover Possibilities',   'body' => 'Explore our property portfolio.' ),
					array( 'step_label' => 'Step 02', 'title' => 'Narrow Your Choices',      'body' => 'Filter by what matters.' ),
					array( 'step_label' => 'Step 03', 'title' => 'Personalized Guidance',    'body' => 'Talk to a real human.' ),
					array( 'step_label' => 'Step 04', 'title' => 'See It For Yourself',      'body' => 'Schedule tours that fit you.' ),
					array( 'step_label' => 'Step 05', 'title' => 'Making Informed Decisions','body' => 'Get the data you need.' ),
					array( 'step_label' => 'Step 06', 'title' => 'Getting the Best Deal',    'body' => 'We negotiate hard for you.' ),
				),
				'team_title'         => 'Meet the Estatein Team',
				'clients_title'      => 'Our Valued Clients',
			),
		),
		array(
			'title'    => 'Services',
			'slug'     => 'services',
			'template' => 'page-services.php',
			'is_front' => false,
			'thumb'    => 0,
			'meta'     => array(
				'hero_title'                      => 'Elevate Your Real Estate Experience',
				'hero_body'                       => 'From valuation to closing, we deliver end-to-end real-estate excellence.',
				'cat_unlock_value_title'          => 'Unlock Property Value',
				'cat_effortless_management_title' => 'Effortless Property Management',
				'cat_smart_investments_title'     => 'Smart Investments, Informed Decisions',
			),
		),
		array(
			'title'    => 'Contact',
			'slug'     => 'contact',
			'template' => 'page-contact.php',
			'is_front' => false,
			'thumb'    => 0,
			'meta'     => array(
				'hero_title'      => 'Get In Touch with Estatein',
				'hero_body'       => 'We are here to help — reach us through any of the channels below.',
				'quick_jump_band' => array(
					array( 'icon' => $qjb_icon_ids[0], 'title' => 'Email',     'subtitle' => 'info@estatein.com',  'link_url' => 'mailto:info@estatein.com' ),
					array( 'icon' => $qjb_icon_ids[1], 'title' => 'Phone',     'subtitle' => '+1 (555) 123-4567',  'link_url' => 'tel:+15551234567' ),
					array( 'icon' => $qjb_icon_ids[2], 'title' => 'Live Chat', 'subtitle' => 'Chat with our team', 'link_url' => '#' ),
					array( 'icon' => $qjb_icon_ids[3], 'title' => 'WhatsApp',  'subtitle' => '+1 (555) 123-4567',  'link_url' => 'https://wa.me/15551234567' ),
				),
				'offices_title'   => 'Discover Our Office Locations',
				'gallery_title'   => "Explore Estatein's World",
				// `page-contact.php` gates the gallery-collage section on
				// !empty($gallery_ids), so seeding the IDs ensures the
				// section renders in the demo.
				'gallery_images'  => $collage_ids,
			),
		),
	);

	foreach ( $pages as $p ) {
		// Slug-based lookup — replacement for the WP-6.2-deprecated
		// get_page_by_title(). Pages have stable, pinned slugs.
		$existing = get_page_by_path( $p['slug'], OBJECT, 'page' );
		if ( $existing ) {
			$pid = (int) $existing->ID;
		} else {
			$pid = wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_title'  => $p['title'],
					'post_name'   => $p['slug'],
					'post_status' => 'publish',
				)
			);
			if ( is_wp_error( $pid ) || ! $pid ) {
				continue;
			}
			// First-creation actions: stamp ownership, set the static front
			// (if applicable), seed featured image, write the full meta
			// payload. These NEVER re-fire on subsequent runs — editor changes
			// to any of them survive re-seeds. Use `fresh` to re-baseline.
			update_post_meta( $pid, '_estatein_seeded', 1 );
			if ( ! empty( $p['is_front'] ) ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $pid );
			}
			if ( ! empty( $p['thumb'] ) ) {
				set_post_thumbnail( $pid, (int) $p['thumb'] );
			}
			foreach ( $p['meta'] as $k => $v ) {
				update_post_meta( $pid, $k, $v );
			}
		}

		// Always re-assert the template — without it, the page renders the
		// wrong layout, and there's no editor scenario where they'd want
		// (e.g.) the About page on the default template.
		if ( ! empty( $p['template'] ) ) {
			update_post_meta( $pid, '_wp_page_template', $p['template'] );
		}

		// Fill any meta keys that don't yet exist on the page (uses
		// metadata_exists, which distinguishes "row never written" from
		// "row written with empty string" — editor blanks survive). This
		// is how new meta keys added to the seed payload during ongoing
		// development arrive on existing seeded pages without a `fresh`.
		foreach ( $p['meta'] as $k => $v ) {
			if ( ! metadata_exists( 'post', $pid, $k ) ) {
				update_post_meta( $pid, $k, $v );
			}
		}
	}

	WP_CLI::log( '  Seeded pages.' );
}

/**
 * Imports the 3 demo CF7 forms (inquiry-long, inquiry-short, footer-email)
 * from `inc/cf7-forms.php` into the database as `wpcf7_contact_form` posts.
 *
 * Idempotent — re-runs skip forms whose `post_name` slug is already present.
 *
 * Each definition contains the CF7-internal `_form` body (form-tag markup)
 * and `_mail` template array. CF7 reads these directly via `get_post_meta`
 * so writing them with `update_post_meta` is sufficient — no need to call
 * `wpcf7_save_contact_form` (that helper handles editor saves, not bulk
 * imports).
 *
 * @since 0.1.0
 *
 * @return void
 */
function estatein_seed_cf7_forms(): void {
	if ( ! function_exists( 'estatein_cf7_form_definitions' ) ) {
		WP_CLI::warning( '  inc/cf7-forms.php not loaded — skipping CF7 form seed.' );
		return;
	}

	// CF7's post type is `wpcf7_contact_form` and gets registered on the
	// plugin's `init` hook. If CF7 is inactive, post-type registration
	// hasn't happened and wp_insert_post would reject the insert.
	if ( ! post_type_exists( 'wpcf7_contact_form' ) ) {
		WP_CLI::warning( '  Contact Form 7 not active — skipping form import.' );
		return;
	}

	$imported = 0;
	foreach ( estatein_cf7_form_definitions() as $def ) {
		// Slug-based idempotent lookup (replaces deprecated get_page_by_title).
		$existing = get_page_by_path( $def['post_name'], OBJECT, 'wpcf7_contact_form' );
		if ( $existing ) {
			continue;
		}

		$form_id = wp_insert_post(
			array(
				'post_type'   => $def['post_type'],
				'post_title'  => $def['post_title'],
				'post_name'   => $def['post_name'],
				'post_status' => $def['post_status'],
			)
		);
		if ( is_wp_error( $form_id ) || ! $form_id ) {
			continue;
		}

		update_post_meta( $form_id, '_form', $def['_form'] );
		update_post_meta( $form_id, '_mail', $def['_mail'] );
		update_post_meta( $form_id, '_estatein_seeded', 1 );
		++$imported;
	}

	WP_CLI::log( "  Seeded CF7 forms ({$imported} imported)." );
}
