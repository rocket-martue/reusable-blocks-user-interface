<?php
/**
 * Functions
 *
 * @package reusable-blocks-user-interface
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check the slug of a pattern before it is used in a query.
 *
 * An empty slug would not filter WP_Query, so it would return an unrelated pattern.
 * Scalars are accepted because WP_Query accepts them (rbui_get( 123 ) finds the pattern with the slug "123").
 * The slug "0" is a valid slug, so it is compared with '' and empty() is not used.
 *
 * @param mixed $slug The slug of the pattern.
 * @return string The slug as a trimmed string, or '' when it cannot be used.
 */
function rbui_normalize_slug( $slug ) {
	if ( ! is_scalar( $slug ) ) {
		return '';
	}
	$slug = trim( (string) $slug );
	if ( '' === $slug ) {
		return '';
	}
	// WP_Query sanitizes the slug after its emptiness check, so a slug such as "!!!" would filter by an empty name.
	if ( '' === sanitize_title_for_query( $slug ) ) {
		return '';
	}
	return $slug;
}

/**
 * Rbui_get function.
 *
 * Returns the saved content as it is (block comments included). It does not render blocks.
 * To get the rendered HTML, use rbui_render().
 *
 * @param string $slug The slug of the reusable block.
 * @return string $content The content of the block.
 */
function rbui_get( $slug ) {
	if ( '' === rbui_normalize_slug( $slug ) ) {
		return '';
	}
	$content = '';
	$args    = array(
		'post_type' => array( 'wp_block' ),
		'name'      => $slug,
	);
	$query   = new WP_Query( $args );
	if ( $query->have_posts() ) {
		while ( $query->have_posts() ) {
			$query->the_post();
			$content = get_the_content();
		}
	}
	wp_reset_postdata();
	return $content;
}

/**
 * The_rubi_content function.
 *
 * @param string $slug The slug of the reusable block.
 */
function the_rubi_content( $slug ) {
	$content = rbui_get( $slug );
	echo wp_kses_post( $content );
}

/**
 * Render a pattern (reusable block) and return the HTML.
 *
 * Blocks are rendered by core's Pattern block, and shortcodes in the pattern are expanded.
 * Only a published pattern without a password is rendered.
 *
 * @param string $slug The slug of the pattern.
 * @return string The HTML, or '' when the pattern cannot be shown.
 */
function rbui_render( $slug ) {
	// IDs of the patterns being rendered right now. Stops a pattern that reaches itself through a shortcode.
	static $rendering = array();

	if ( '' === rbui_normalize_slug( $slug ) ) {
		return '';
	}
	// The slug is passed as it is; WP_Query sanitizes it.
	$ids = get_posts(
		array(
			'post_type'        => 'wp_block',
			'name'             => $slug,
			'post_status'      => 'publish',
			'has_password'     => false,
			'numberposts'      => 1,
			'fields'           => 'ids',
			'suppress_filters' => false,
		)
	);
	if ( empty( $ids ) ) {
		return '';
	}
	$id = (int) $ids[0];
	if ( in_array( $id, $rendering, true ) ) {
		return '';
	}

	// do_blocks() removes wpautop from the_content and relies on a priority 11 callback to put it back.
	// That callback does not run when this is called after priority 11, so put it back here.
	$wpautop_priority = has_filter( 'the_content', 'wpautop' );

	$rendering[] = $id;
	$html        = do_blocks( sprintf( '<!-- wp:block {"ref":%d} /-->', $id ) );
	if ( false !== $wpautop_priority && false === has_filter( 'the_content', 'wpautop' ) ) {
		add_filter( 'the_content', 'wpautop', $wpautop_priority );
		remove_filter( 'the_content', '_restore_wpautop_hook', $wpautop_priority + 1 );
	}
	$html = do_shortcode( shortcode_unautop( $html ) );
	array_pop( $rendering );

	return $html;
}

/**
 * Render a pattern (reusable block) and display it.
 *
 * @param string $slug The slug of the pattern.
 */
function the_rbui_content( $slug ) {
	echo rbui_render( $slug ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pattern content rendered by core's Pattern block, the same as the widget.
}
