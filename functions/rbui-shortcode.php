<?php
/**
 * Shortcode
 *
 * @package reusable-blocks-user-interface
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add shortcode.
 *
 * @param array $atts User defined attributes in shortcode tag.
 * @return string
 */
function rbui_shortcode( $atts ) {
	$args = shortcode_atts(
		array(
			'slug' => '',
		),
		$atts
	);
	$slug = $args['slug'];
	// Show nothing when the slug is empty (an empty slug would not filter the query).
	if ( ! is_string( $slug ) || '' === trim( $slug ) ) {
		return '';
	}
	ob_start();
	$args  = array(
		'post_type' => array( 'wp_block' ),
		'name'      => $slug,
	);
	$query = new WP_Query( $args );
	if ( $query->have_posts() ) {
		while ( $query->have_posts() ) {
			$query->the_post();
			the_content();
		}
	}
	wp_reset_postdata();
	$html = ob_get_contents();
	ob_end_clean();
	return $html;
}
add_shortcode( 'rbui', 'rbui_shortcode' );
