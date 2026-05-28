<?php
/**
 * One-off backfill — populates new client post-meta keys
 * (`domain`, `category`, `website_url`, plus refreshed `area_label`
 * and `quote`) onto already-seeded client posts so the About page
 * renders against the Figma copy without a full `fresh` re-seed.
 *
 * Run once via:
 *   ddev wp eval-file wp-content/themes/estatein/tools/backfill-client-meta.php
 *
 * Safe to re-run — idempotent (overwrites the keys with the canonical
 * values).
 */

defined( 'ABSPATH' ) || exit;

$canonical = [
	'ABC Corporation' => [
		'area_label'  => 'Since 2019',
		'domain'      => 'Commercial Real Estate',
		'category'    => 'Luxury Home Development',
		'website_url' => 'https://example.com/abc',
		'quote'       => "Estatein's expertise in finding the perfect office space for our expanding operations was invaluable. They truly understand our business needs.",
	],
	'GreenTech Enterprises' => [
		'area_label'  => 'Since 2018',
		'domain'      => 'Commercial Real Estate',
		'category'    => 'Retail Space',
		'website_url' => 'https://example.com/greentech',
		'quote'       => "Estatein's ability to identify prime retail locations helped us expand our brand presence. They are a trusted partner in our growth.",
	],
	'Skyline Realty' => [
		'area_label'  => 'Since 2020',
		'domain'      => 'Commercial Real Estate',
		'category'    => 'Commercial Brokerage',
		'website_url' => 'https://example.com/skyline',
		'quote'       => 'Reliable, knowledgeable, and easy to work with — the partner we needed for a multi-site portfolio.',
	],
	'Harbor Logistics' => [
		'area_label'  => 'Since 2017',
		'domain'      => 'Industrial Real Estate',
		'category'    => 'Warehousing & Distribution',
		'website_url' => 'https://example.com/harbor',
		'quote'       => 'Helped us scale into the warehouse we needed — quickly, and on terms that fit our growth curve.',
	],
];

foreach ( $canonical as $name => $meta ) {
	$posts = get_posts( [
		'post_type'      => 'client',
		'title'          => $name,
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'post_status'    => 'any',
		'no_found_rows'  => true,
	] );
	if ( empty( $posts ) ) {
		echo "  - skip (not found): {$name}" . PHP_EOL;
		continue;
	}
	$id = (int) $posts[0];
	foreach ( $meta as $key => $value ) {
		update_post_meta( $id, $key, $value );
	}
	echo "  ✓ backfilled: {$name} (#{$id})" . PHP_EOL;
}

// Team member backfill — adds canonical Twitter URLs + contact emails to
// the seeded team posts so the About page renders the per-card Twitter
// button and the "Say Hello" mailto: link.
$team_canonical = [
	'Max Mitchell'   => [ 'role' => 'Founder',                     'social_twitter' => 'https://twitter.com/maxmitchell',   'contact_email' => 'max@estatein.example' ],
	'Sarah Johnson'  => [ 'role' => 'Chief Real Estate Officer',   'social_twitter' => 'https://twitter.com/sarahjohnson',  'contact_email' => 'sarah@estatein.example' ],
	'David Brown'    => [ 'role' => 'Head of Property Management', 'social_twitter' => 'https://twitter.com/davidbrown',    'contact_email' => 'david@estatein.example' ],
	'Michael Turner' => [ 'role' => 'Legal Counsel',                'social_twitter' => 'https://twitter.com/michaelturner', 'contact_email' => 'michael@estatein.example' ],
];

foreach ( $team_canonical as $name => $meta ) {
	$posts = get_posts( [
		'post_type'      => 'team_member',
		'title'          => $name,
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'post_status'    => 'any',
		'no_found_rows'  => true,
	] );
	if ( empty( $posts ) ) {
		echo "  - skip team (not found): {$name}" . PHP_EOL;
		continue;
	}
	$id = (int) $posts[0];
	foreach ( $meta as $key => $value ) {
		update_post_meta( $id, $key, $value );
	}
	echo "  ✓ backfilled team: {$name} (#{$id})" . PHP_EOL;
}
