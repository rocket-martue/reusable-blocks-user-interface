<?php
/**
 * Widget
 *
 * @package reusable-blocks-user-interface
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rbui_Widget
 *
 * Handles the display of a pattern (reusable block) in a widget.
 */
class Rbui_Widget extends WP_Widget {

	/**
	 * IDs of the patterns being displayed right now.
	 *
	 * Used to stop a pattern that contains this widget, pointing at itself, from looping forever.
	 *
	 * @var int[]
	 */
	private static $rendering = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'rbui-widget',
			__( 'Patterns', 'reusable-blocks-user-interface' ),
			array(
				'description'           => __( 'Displays a pattern.', 'reusable-blocks-user-interface' ),
				'show_instance_in_rest' => true,
			)
		);
	}

	/**
	 * Turn a saved pattern ID into a positive integer.
	 *
	 * Accepts integers and strings made only of digits ("5"). Anything else becomes 0.
	 * absint() is not used because absint( "-5" ) and absint( "5abc" ) both return 5.
	 *
	 * @param mixed $value The value to convert.
	 * @return int The ID, or 0 when the value is not a valid ID.
	 */
	private static function normalize_id( $value ) {
		if ( is_int( $value ) ) {
			return $value > 0 ? $value : 0;
		}
		if ( is_string( $value ) && ctype_digit( $value ) ) {
			return (int) $value;
		}
		return 0;
	}

	/**
	 * Get the pattern to display.
	 *
	 * @param mixed $block_id The saved ID of the pattern.
	 * @return WP_Post|null The pattern, or null when it must not be displayed.
	 */
	private function get_pattern( $block_id ) {
		$id = self::normalize_id( $block_id );
		if ( 0 === $id ) {
			// get_post( 0 ) returns the post being displayed, so stop here.
			return null;
		}
		$pattern = get_post( $id );
		if ( ! $pattern instanceof WP_Post ) {
			return null;
		}
		if ( 'wp_block' !== $pattern->post_type ) {
			return null;
		}
		if ( 'publish' !== $pattern->post_status ) {
			return null;
		}
		if ( '' !== $pattern->post_password ) {
			return null;
		}
		return $pattern;
	}

	/**
	 * Display the widget content.
	 *
	 * @param array $args     Widget arguments.
	 * @param array $instance Widget instance settings.
	 */
	public function widget( $args, $instance ) {
		$pattern = $this->get_pattern( isset( $instance['block_id'] ) ? $instance['block_id'] : 0 );
		if ( null === $pattern ) {
			return;
		}
		// The same pattern is already being displayed: stop to avoid an endless loop.
		if ( in_array( $pattern->ID, self::$rendering, true ) ) {
			return;
		}

		$title = ( isset( $instance['title'] ) && is_string( $instance['title'] ) ) ? $instance['title'] : '';
		/** This filter is documented in wp-includes/widgets/class-wp-widget-text.php */
		$title = apply_filters( 'widget_title', $title, $instance, $this->id_base );

		// The wrapper markup is defined by the theme in register_sidebar(), the same as core widgets.
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup set by the theme.
		if ( ! empty( $title ) ) {
			echo $args['before_title'] . $title . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme markup and the widget_title filter result, tags are removed when saved.
		}
		self::$rendering[] = $pattern->ID;
		$content           = apply_filters( 'the_content', $pattern->post_content );
		array_pop( self::$rendering );
		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pattern content passed through the_content, the same as the core Pattern block.
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup set by the theme.
	}

	/**
	 * Display the widget settings form.
	 *
	 * @param array $instance Current settings.
	 */
	public function form( $instance ) {
		$title    = ( isset( $instance['title'] ) && is_string( $instance['title'] ) ) ? $instance['title'] : '';
		$saved_id = self::normalize_id( isset( $instance['block_id'] ) ? $instance['block_id'] : 0 );
		$patterns = get_posts(
			array(
				'post_type'        => 'wp_block',
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'has_password'     => false,
				'suppress_filters' => false,
			)
		);
		$listed   = wp_list_pluck( $patterns, 'ID' );
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Optional widget title', 'reusable-blocks-user-interface' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<?php if ( empty( $patterns ) && 0 === $saved_id ) : ?>
			<p><?php esc_html_e( 'No patterns yet.', 'reusable-blocks-user-interface' ); ?></p>
		<?php else : ?>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'block_id' ) ); ?>"><?php esc_html_e( 'Select Pattern', 'reusable-blocks-user-interface' ); ?></label>
				<select name="<?php echo esc_attr( $this->get_field_name( 'block_id' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'block_id' ) ); ?>">
					<option value="" <?php selected( 0, $saved_id ); ?>><?php echo esc_html__( '— Select —', 'reusable-blocks-user-interface' ); ?></option>
					<?php foreach ( $patterns as $pattern ) : ?>
						<option value="<?php echo esc_attr( $pattern->ID ); ?>" <?php selected( $saved_id, $pattern->ID ); ?>>
							<?php
							// Translators: %s is the ID of the pattern.
							echo esc_html( get_the_title( $pattern ) . ' - ' . sprintf( __( 'ID: %s', 'reusable-blocks-user-interface' ), $pattern->ID ) );
							?>
						</option>
					<?php endforeach; ?>
					<?php if ( 0 !== $saved_id && ! in_array( $saved_id, $listed, true ) ) : ?>
						<option value="<?php echo esc_attr( $saved_id ); ?>" selected="selected">
							<?php
							// Translators: %s is the ID of the pattern.
							echo esc_html( sprintf( __( 'ID: %s', 'reusable-blocks-user-interface' ), $saved_id ) );
							?>
						</option>
					<?php endif; ?>
				</select>
			</p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Update the widget settings.
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Previous settings.
	 * @return array Updated settings.
	 */
	public function update( $new_instance, $old_instance ) {
		$instance          = array();
		$instance['title'] = isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '';
		if ( array_key_exists( 'block_id', $new_instance ) ) {
			$instance['block_id'] = self::normalize_id( $new_instance['block_id'] );
		} elseif ( array_key_exists( 'block_id', $old_instance ) ) {
			// The form did not send the select, so keep the saved pattern.
			$instance['block_id'] = self::normalize_id( $old_instance['block_id'] );
		} else {
			$instance['block_id'] = 0;
		}
		return $instance;
	}
}
