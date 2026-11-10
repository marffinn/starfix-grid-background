<?php
/**
 * Plugin Name: Starfix Grid Background
 * Description: Adds a configurable CSS grid-paper background to the site, inspired by Simey’s CSS Gradient Grid Paper demo.
 * Version: 1.0.0
 * Author: Starfix
 * License: GPL-2.0-or-later
 * Text Domain: starfix-grid-background
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Starfix_Grid_Background {
	const OPTION = 'starfix_grid_background_options';
	const VERSION = '1.0.0';

	private static $defaults = array(
		'enabled' => 1,
		'gap'     => 12,
		'hue'     => 210,
		'opacity' => 25,
		'border'  => 16,
		'theme'   => 'light',
	);

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ), 99 );
	}

	private function options() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::$defaults );
	}

	public function admin_menu() {
		add_options_page(
			__( 'Grid Background', 'starfix-grid-background' ),
			__( 'Grid Background', 'starfix-grid-background' ),
			'manage_options',
			'starfix-grid-background',
			array( $this, 'settings_page' )
		);
	}

	public function register_settings() {
		register_setting(
			'starfix_grid_background_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_options' ),
				'default'           => self::$defaults,
			)
		);
	}

	public function sanitize_options( $input ) {
		$input = is_array( $input ) ? $input : array();
		$theme = isset( $input['theme'] ) ? sanitize_key( $input['theme'] ) : 'auto';

		return array(
			'enabled' => ! empty( $input['enabled'] ) ? 1 : 0,
			'gap'     => isset( $input['gap'] ) ? min( 30, max( 4, absint( $input['gap'] ) ) ) : self::$defaults['gap'],
			'hue'     => isset( $input['hue'] ) ? min( 360, max( 0, absint( $input['hue'] ) ) ) : self::$defaults['hue'],
			'opacity' => isset( $input['opacity'] ) ? min( 100, max( 0, absint( $input['opacity'] ) ) ) : self::$defaults['opacity'],
			'border'  => isset( $input['border'] ) ? min( 60, max( 0, absint( $input['border'] ) ) ) : self::$defaults['border'],
			'theme'   => in_array( $theme, array( 'auto', 'light', 'dark' ), true ) ? $theme : 'auto',
		);
	}

	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$options = $this->options();
		?>
		<div class="wrap sfgb-admin">
			<h1><?php esc_html_e( 'Grid Background', 'starfix-grid-background' ); ?></h1>
			<p><?php esc_html_e( 'Configure the CSS grid-paper effect across your website. Changes apply to the front end only.', 'starfix-grid-background' ); ?></p>
			<h2 class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Plugin settings tabs', 'starfix-grid-background' ); ?>">
				<span class="nav-tab nav-tab-active"><?php esc_html_e( 'Appearance settings', 'starfix-grid-background' ); ?></span>
			</h2>
			<form method="post" action="options.php">
				<?php settings_fields( 'starfix_grid_background_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Effect status', 'starfix-grid-background' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enabled]" value="1" <?php checked( $options['enabled'], 1 ); ?>> <?php esc_html_e( 'Enable grid background', 'starfix-grid-background' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="sfgb-gap"><?php esc_html_e( 'Grid spacing', 'starfix-grid-background' ); ?></label></th>
						<td><input id="sfgb-gap" type="number" min="4" max="30" step="1" name="<?php echo esc_attr( self::OPTION ); ?>[gap]" value="<?php echo esc_attr( $options['gap'] ); ?>" class="small-text"> px <p class="description"><?php esc_html_e( 'Distance between the fine grid lines (4–30 px).', 'starfix-grid-background' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="sfgb-hue"><?php esc_html_e( 'Grid hue', 'starfix-grid-background' ); ?></label></th>
						<td><input id="sfgb-hue" type="number" min="0" max="360" step="1" name="<?php echo esc_attr( self::OPTION ); ?>[hue]" value="<?php echo esc_attr( $options['hue'] ); ?>" class="small-text"> <p class="description"><?php esc_html_e( 'Color hue from 0 to 360. For a cool blue/steel tone, try 200–220.', 'starfix-grid-background' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="sfgb-opacity"><?php esc_html_e( 'Line opacity', 'starfix-grid-background' ); ?></label></th>
						<td><input id="sfgb-opacity" type="range" min="0" max="100" step="1" name="<?php echo esc_attr( self::OPTION ); ?>[opacity]" value="<?php echo esc_attr( $options['opacity'] ); ?>" oninput="document.getElementById('sfgb-opacity-value').textContent=this.value+'%'"> <strong id="sfgb-opacity-value"><?php echo esc_html( $options['opacity'] ); ?>%</strong><p class="description"><?php esc_html_e( 'Controls the visibility of all grid lines and cross details.', 'starfix-grid-background' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="sfgb-border"><?php esc_html_e( 'Edge inset', 'starfix-grid-background' ); ?></label></th>
						<td><input id="sfgb-border" type="number" min="0" max="60" step="1" name="<?php echo esc_attr( self::OPTION ); ?>[border]" value="<?php echo esc_attr( $options['border'] ); ?>" class="small-text"> px <p class="description"><?php esc_html_e( 'Inset around the grid pattern, matching the original demo’s paper edge.', 'starfix-grid-background' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Color scheme', 'starfix-grid-background' ); ?></th>
						<td>
							<select name="<?php echo esc_attr( self::OPTION ); ?>[theme]">
								<option value="auto" <?php selected( $options['theme'], 'auto' ); ?>><?php esc_html_e( 'Automatic (device preference)', 'starfix-grid-background' ); ?></option>
								<option value="light" <?php selected( $options['theme'], 'light' ); ?>><?php esc_html_e( 'Always light', 'starfix-grid-background' ); ?></option>
								<option value="dark" <?php selected( $options['theme'], 'dark' ); ?>><?php esc_html_e( 'Always dark', 'starfix-grid-background' ); ?></option>
							</select>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save settings', 'starfix-grid-background' ) ); ?>
			</form>
			<hr>
			<p><strong><?php esc_html_e( 'Tip:', 'starfix-grid-background' ); ?></strong> <?php esc_html_e( 'If your theme paints opaque backgrounds on individual sections, the grid will be visible only where those sections are transparent.', 'starfix-grid-background' ); ?></p>
		</div>
		<?php
	}

	public function enqueue_frontend() {
		$options = $this->options();
		if ( empty( $options['enabled'] ) ) {
			return;
		}

		wp_enqueue_style(
			'starfix-grid-background',
			plugin_dir_url( __FILE__ ) . 'assets/grid-background.css',
			array(),
			self::VERSION
		);

		$gap     = (int) $options['gap'];
		$hue     = (int) $options['hue'];
		$opacity = (int) $options['opacity'] / 100;
		$border  = (int) $options['border'];
		$theme   = $options['theme'];

		$css = ':root{--sfgb-gap:' . $gap . 'px;--sfgb-hue:' . $hue . ';--sfgb-opacity:' . $opacity . ';--sfgb-border:' . $border . 'px;}';
		if ( 'light' === $theme ) {
			$css .= ':root{color-scheme:light;}';
		} elseif ( 'dark' === $theme ) {
			$css .= ':root{color-scheme:dark;}';
		} else {
			$css .= ':root{color-scheme:light dark;}';
		}

		wp_add_inline_style( 'starfix-grid-background', $css );
	}
}

new Starfix_Grid_Background();
