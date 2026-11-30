<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @noinspection PhpUnused
 * @noinspection HtmlUnknownTarget
 */
class Dicha_Skroutz_Feed_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @var string $plugin_name
	 */
	private string $plugin_name;

	/**
	 * The current version of this plugin.
	 *
	 * @var string $version
	 */
	private string $version;


	/**
	 * Initialize the class and set its properties.
	 *
	 * @param string $plugin_name The name of this plugin.
	 * @param string $version     The version of this plugin.
	 */
	public function __construct( string $plugin_name, string $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}


	/**
	 *****************************
	 ***** MENU AND SETTINGS *****
	 *****************************
	 */

	/**
	 * Register top-level menu page if not created already by other DC plugin.
	 */
	public function create_dc_toplevel_menu(): void {

		if ( empty ( $GLOBALS['admin_page_hooks']['digital_challenge_plugins'] ) ) {
			add_menu_page(
				'Digital Challenge',
				'Digital Challenge',
				'manage_options',
				'digital_challenge_plugins',
				[ $this, 'digital_challenge_plugin_settings' ],
				'data:image/svg+xml;base64,PHN2ZyBpZD0iZGNfbG9nb19zdmciIGRhdGEtbmFtZT0iZGNfbG9nb19zdmciIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyIgd2lkdGg9IjQwMCIgaGVpZ2h0PSI0MDAiIGZpbGwtcnVsZT0iZXZlbm9kZCI+PHBhdGggZmlsbD0iI2E3YWFhZCIgZD0iTTIwNy40IDQuNjQ5Yy0zOS41MDMgNC4wMTMtNzAuNTI5IDE3LjQyMy0xMDQuMjk1IDQ1LjA3Ni0xLjcwMiAxLjM5NS0xMS4xNTIgOC4yMjktMjEgMTUuMTg3TDQ4LjYgODguNjA1bC0yNS4zNzUgMTcuOTE4QzkuNzE3IDExNi4wMjYgOS4wOTQgMTE2LjY4IDEwLjY1OSAxMTkuNzJjLjM2Mi43MDQgNy4wODggMTAuMzcgMTQuOTQ2IDIxLjQ4QzQzLjA0NyAxNjUuODU5IDQxLjQ0OSAxNjMuMDEyIDQxLjIgMTY5Yy0uMzk0IDkuNDU5LS4yIDMwLjMzMi4zMjEgMzQuNkM1MC4yNzcgMjc1LjI1MyA5OS4wNSAzMzEuOTgxIDE2Ny40IDM1MC4wMDdjMi42NC42OTYgNS41MiAxLjY4MyA2LjQgMi4xOTQgMS45MjMgMS4xMTUgMS4xMjQuMDUxIDE4LjQzMyAyNC41NTEgMTQuMTU4IDIwLjA0MSAxNS4wMjkgMjEuMTIgMTYuNyAyMC43MDEuNTE2LS4xMyAxMy43MDItOS4yNjYgMjkuMzAyLTIwLjMwM2w2Ni4xNjUtNDYuMzM5YzU3LjkzOC0zNS4wMiA4OS4yODEtODcuNDI3IDg5LjM1Ny0xNDkuNDExLjA0Ni0zNy44NTYtOC44NjUtNjguNTk0LTI4LjI5Ny05Ny42LTMxLjMzNC00Ni43NzMtNjguNzY2LTcwLjMxNS0xMjQuNDM4LTc4LjI2Mi01LjM5NS0uNzctMjguNzIxLTEuMzg3LTMzLjYyMi0uODg5bTIxIDIyLjE2MWMxNy41MjkgMS4yMTMgNDMuNjk4IDcuNjgyIDQ4LjEgMTEuODg4IDEuODEgMS43MyAxLjYyMiAyLjQwOS03LjE1MSAyNS44NTMtMTEuMTI4IDI5LjczNC05LjU5NSAyNy40NTYtMTYuOTc5IDI1LjIzNS0zMy4wMzItOS45MzktNjAuMzQ3LTYuNTctODYuMDgyIDEwLjYxNy00MC42MjkgMjcuMTM0LTUzLjYzOCA3My45NzEtMzIuNTE4IDExNy4wODEgMjguMTI3IDU3LjQxMyA4OC41MzcgNzUuMTA2IDEzOC42MyA0MC42MDEgMjYuNzA2LTE4LjM5NSAzOS42My00Mi4zMyA0Mi4xNDItNzguMDQ1LjY0My05LjEzNC41NzctOS4wMzcgNi4zMzUtOS4zOSA4Ljc2Mi0uNTM4IDQ3LjMzNy0uNzE4IDQ4LjQxNy0uMjI2IDIuMDA4LjkxNiAyLjMwNiAyLjMyIDIuMzA2IDEwLjg4IDAgNTIuODY3LTI3Ljk4NCA5OS41MjQtNzcuNzEgMTI5LjU2My0zNy4wNTMgMjIuMzgzLTg0Ljc5MiAyOC41MDktMTI1LjY5IDE2LjEyOS0zNC4wNzktMTAuMzE2LTYwLjAyMS0yOS44ODUtODAuODYzLTYwLjk5Ni0yOC41NzEtNDIuNjQ4LTMyLjIzMi05Ni44NDMtOS44NDktMTQ1LjggMjYuMjY4LTU3LjQ1NCA5MS4wMzktOTcuNTM2IDE1MC45MTItOTMuMzltLTEuNDU0IDgxLjAyOWMzMy45NTQgNS4zNzEgNjUuMDg0IDQ2LjMxOSA2MS44ODMgODEuNC0yLjE1IDIzLjU1OS0xMy4zMTkgNDEuMDczLTM0LjEzMiA1My41MjMtNi45NTMgNC4xNTktMTYuNTIgOC4wMzgtMTkuODI1IDguMDM4LTIuODA0IDAtLjM4NCAzLjE1NS0zMy4yODctNDMuNGwtMzcuOTA4LTUzLjZjLTguNDk5LTEyLjAwOS04LjQwNC0xMS4zODktMi44MjItMTguNDU1IDExLjMxNS0xNC4zMjUgMjkuNDMzLTI1LjIwNSA0NS44MzktMjcuNTI1IDguMDAxLTEuMTMxIDEzLjAxLTEuMTI2IDIwLjI1Mi4wMTkiLz48L3N2Zz4=',
				20
			);
		}

		add_submenu_page( 'digital_challenge_plugins', esc_html__( 'Skroutz/BestPrice XML', 'xml-feed-for-skroutz-for-woocommerce' ), esc_html__( 'Skroutz/BestPrice XML', 'xml-feed-for-skroutz-for-woocommerce' ), 'manage_options', DICHA_SKROUTZ_FEED_SLUG, [
			$this,
			'digital_challenge_plugin_settings'
		] );
	}


	/**
	 * Creates main page and tab menu <ul>. Also provides a hook for other plugins to hook their own tab <li>.
	 */
	public function digital_challenge_plugin_settings(): void {

		if ( ! current_user_can( 'manage_options' ) ) return;

		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<?php $this->print_notices(); ?>
		</div>
		<div class="settings-tabs">
			<ul class="subsubsub">
				<li class="dc-plugin-tab">
					<?php if ( isset( $_GET['page'] ) && $_GET['page'] === 'digital_challenge_plugins' ) : ?>
						<span class="active"><?php esc_html_e( 'Plugin\'s Homepage', 'xml-feed-for-skroutz-for-woocommerce' ); ?></span>
					<?php else : ?>
						<a href="admin.php?page=digital_challenge_plugins"><?php esc_html_e( 'Plugin\'s Homepage', 'xml-feed-for-skroutz-for-woocommerce' ); ?></a>
					<?php endif; ?>
				</li>
				<?php do_action( 'digital_challenge_plugin_settings_tabs' ); ?>
			</ul>
		</div>
		<div class="clear"></div>
		<div class="render-settings">
			<?php do_action( 'digital_challenge_plugin_settings' ); ?>
		</div>
		<?php
	}


	/**
	 * Creates the tab menu item which contains the plugin's settings.
	 */
	public function create_plugin_settings_tab(): void {
		?>
		<li class="dc-plugin-tab">
			<?php if ( isset( $_GET['page'] ) && $_GET['page'] === DICHA_SKROUTZ_FEED_SLUG ) : ?>
				| <span class="active">Skroutz/BestPrice XML</span>
			<?php else : ?>
				| <a href="admin.php?page=<?php echo esc_attr( $this->plugin_name ); ?>">Skroutz/BestPrice XML</a>
			<?php endif; ?>
		</li>
		<?php
	}


	/**
	 * Displays an external link to see all Digital Challenge plugins, if no plugin tab is selected.
	 */
	function dc_render_settings_homepage(): void {
		?>
		<a href="https://www.dicha.gr/plugins/" target="_blank" title="Digital Challenge Plugins"><?php esc_html_e( 'See all Digital Challenge plugins', 'xml-feed-for-skroutz-for-woocommerce' ); ?></a>
		<?php
	}


	/**
	 * Creates settings sections and fields.
	 * Registers settings.
	 */
	function register_plugin_settings(): void {

		$data_fields     = new Dicha_Skroutz_Feed_Settings_Fields();
		$schedule_fields = new Dicha_Skroutz_Feed_Schedule_Fields();

		add_settings_section(
			'dicha_skroutz_feed_cron_section',
			__( 'Feed generation schedule', 'xml-feed-for-skroutz-for-woocommerce' ),
			[ $schedule_fields, 'print_cron_settings_info' ],
			'dicha_skroutz_feed_settings'
		);

		add_settings_section(
			'dicha_skroutz_feed_settings_section',
			__( 'Settings for Plugin Skroutz/Best Price XML', 'xml-feed-for-skroutz-for-woocommerce' ),
			[ $data_fields, 'print_skroutz_settings_info' ],
			'dicha_skroutz_feed_settings'
		);

		add_settings_section(
			'dicha_skroutz_feed_logs_section',
			__( 'Log settings', 'xml-feed-for-skroutz-for-woocommerce' ),
			[ $schedule_fields, 'print_logs_settings_info' ],
			'dicha_skroutz_feed_settings'
		);

		add_settings_section(
			'dicha_skroutz_feed_monitor_section',
			__( 'Feed generation monitor', 'xml-feed-for-skroutz-for-woocommerce' ),
			[ $schedule_fields, 'print_monitor_settings_info' ],
			'dicha_skroutz_feed_settings'
		);

		$settings = [
			[
				'dicha_skroutz_feed_cron' => [
					__( 'WP Cron Schedule', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_cron_section'
				]
			],
			[
				'dicha_skroutz_feed_manufacturer' => [
					__( 'Manufacturer', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_feed_color' => [
					__( 'Color', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_feed_size' => [
					__( 'Sizes for Variations', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_feed_size_default_one_size' => [
					__( 'Default size if missing', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_feed_availability' => [
					__( 'Default Availability', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_feed_include_backorders' => [
					__( 'Include products on backorder', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_feed_title_attributes' => [
					__( 'Attributes in Product name', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_feed_description' => [
					__( 'Description to display', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_feed_global_markup' => [
					__( 'Global Price Increase (%)', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_feed_enable_ean_field' => [
					__( 'EAN/Barcode field', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_incl_excl_mode_categories' => [
					'',
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_incl_excl_mode_tags' => [
					'',
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_feed_filter_categories' => [
					__( 'Product categories filter', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_feed_filter_tags' => [
					__( 'Product tags filter', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_feed_shipping_cost' => [
					__( 'Fixed Shipping Cost', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_feed_free_shipping' => [
					__( 'Free Shipping over', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_settings_section'
				]
			],
			[
				'dicha_skroutz_feed_log_level' => [
					__( 'Log level', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_logs_section'
				]
			],
			[
				'dicha_skroutz_feed_monitor_enabled' => [
					__( 'Enable Generation Monitor', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_monitor_section'
				]
			],
			[
				'dicha_skroutz_feed_monitor_email' => [
					__( 'Email Address to Notify', 'xml-feed-for-skroutz-for-woocommerce' ),
					'dicha_skroutz_feed_monitor_section'
				]
			],
		];

		$schedule_keys = [
			'dicha_skroutz_feed_cron',
			'dicha_skroutz_feed_log_level',
			'dicha_skroutz_feed_monitor_enabled',
			'dicha_skroutz_feed_monitor_email',
		];

		// don't add labels for these, they will be added manually
		$no_input_label_for_these = [
			'dicha_skroutz_feed_cron',
			'dicha_skroutz_feed_enable_ean_field',
			'dicha_skroutz_feed_description',
			'dicha_skroutz_feed_size_default_one_size',
			'dicha_skroutz_feed_include_backorders',
			'dicha_skroutz_feed_monitor_enabled'
		];

		foreach ( $settings as $setting ) {

			foreach ( $setting as $key => $item ) {

				if ( ! empty( $item[0] ) ) {
					add_settings_field(
						$key,
						$item[0],
						[ in_array( $key, $schedule_keys, true ) ? $schedule_fields : $data_fields, $key . '_callback' ],
						'dicha_skroutz_feed_settings',
						$item[1],
						[
							'class' => $key,
							'label_for' => ! in_array( $key, $no_input_label_for_these ) ? $key : ''
						]
					);
				}

				register_setting(
					'dicha_skroutz_feed_option_group',
					$key,
					[
						'sanitize_callback' => [ $this, 'sanitize_own_settings' ]
					]
				);
			}
		}
	}


	/**
	 * Sanitizes our own settings.
	 *
	 * @param mixed $value The raw option value.
	 *
	 * @return mixed The sanitized option value.
	 */
	function sanitize_own_settings( $value ) {

		if ( is_array( $value ) ) {
			$value = array_map( 'sanitize_text_field', $value );
		}
		else {
			$value = sanitize_text_field( $value );
		}

		return $value;
	}


	/**
	 * Prints the Settings form and XML Feed Tools.
	 */
	function render_plugin_settings(): void {

		// todo maybe create an options migrator

		$last_run = Dicha_Skroutz_Feed_Monitor::get_last_run_display_time();

		?>
		<div class="wrap <?php echo esc_attr( $this->plugin_name ); ?>-settings">
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="dicha-skroutz-feed-tools-wrapper">
				<h2><?php esc_html_e( 'XML Feed Tools', 'xml-feed-for-skroutz-for-woocommerce' ); ?></h2>
				<p><?php esc_html_e( 'Last XML feed generated at:', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
					<strong><?php echo esc_html( $last_run ?: __( 'Never', 'xml-feed-for-skroutz-for-woocommerce' ) ); ?></strong>
				</p>
				<p><?php esc_html_e( 'Submit the following URL to Skroutz or BestPrice:', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
					<br>
					<code><?php echo esc_url( Dicha_Skroutz_Feed_Paths::get_default_xml_file_url() ); ?></code>
				</p>
				<p class="submit">
					<?php if ( $last_run ) : ?>
						<a href="<?php echo esc_url( Dicha_Skroutz_Feed_Paths::get_default_xml_file_url() ); ?>" target="_blank" class="button button-primary">
							<?php esc_html_e( 'View XML feed', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
						</a>
					<?php endif; ?>
					<input type="submit" name="submit" id="submit" class="button button-primary"
					       value="<?php echo esc_html( $last_run ? __( 'Update XML feed', 'xml-feed-for-skroutz-for-woocommerce' ) : __( 'Create XML feed', 'xml-feed-for-skroutz-for-woocommerce' ) ); ?>">
				</p>
				<input type="hidden" name="action" value="dicha_skroutz_feed_create_feed">
				<?php wp_nonce_field( 'dicha_skroutz_feed_create_feed' ); ?>
			</form>
			<div class="dicha-skroutz-feed-documentation-wrapper">
				<h2><?php esc_html_e( 'Setup Guide & Documentation', 'xml-feed-for-skroutz-for-woocommerce' ); ?></h2>
				<p>
					<a href="https://doc.clickup.com/2582906/p/h/2eubu-58615/d0b94a4b2c5331e/2eubu-58675" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Setup Guide for Users/Shop managers', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
					</a>
					<br>
					<a href="https://doc.clickup.com/2582906/p/h/2eubu-58615/d0b94a4b2c5331e/2eubu-58695" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Documentation for Developers', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
					</a>
				</p>
				<hr>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php
				// This prints out all hidden setting fields
				settings_fields( 'dicha_skroutz_feed_option_group' );
				do_settings_sections( 'dicha_skroutz_feed_settings' );
				submit_button();
				?>
				<input type="hidden" name="action" value="save_settings">
			</form>
		</div>
		<?php
	}


	/**
	 * Saves the plugin's Settings.
	 */
	function save_settings(): void {

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'dicha_skroutz_feed_option_group-options' ) ) return;
		if ( ! current_user_can( 'manage_options' ) ) return;

		update_option( 'dicha_skroutz_feed_manufacturer', ! empty( $_POST['dicha_skroutz_feed_manufacturer'] ) ? wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_manufacturer'] ) ) : [], false );
		update_option( 'dicha_skroutz_feed_color', ! empty( $_POST['dicha_skroutz_feed_color'] ) ? wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_color'] ) ) : [], false );
		update_option( 'dicha_skroutz_feed_size', ! empty( $_POST['dicha_skroutz_feed_size'] ) ? wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_size'] ) ) : [], false );
		update_option( 'dicha_skroutz_feed_size_default_one_size', wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_size_default_one_size'] ?? '' ) ), false );
		update_option( 'dicha_skroutz_feed_availability', wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_availability'] ?? '' ) ), false );
		update_option( 'dicha_skroutz_feed_include_backorders', wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_include_backorders'] ?? '' ) ), false );
		update_option( 'dicha_skroutz_feed_title_attributes', ! empty( $_POST['dicha_skroutz_feed_title_attributes'] ) ? wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_title_attributes'] ) ) : [], false );
		update_option( 'dicha_skroutz_feed_description', wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_description'] ?? '' ) ), false );
		update_option( 'dicha_skroutz_feed_global_markup', wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_global_markup'] ?? '' ) ), false );
		update_option( 'dicha_skroutz_feed_enable_ean_field', wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_enable_ean_field'] ?? '' ) ), false );
		update_option( 'dicha_skroutz_feed_filter_categories', ! empty( $_POST['dicha_skroutz_feed_filter_categories'] ) ? wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_filter_categories'] ) ) : [], false );
		update_option( 'dicha_skroutz_feed_filter_tags', ! empty( $_POST['dicha_skroutz_feed_filter_tags'] ) ? wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_filter_tags'] ) ) : [], false );
		update_option( 'dicha_skroutz_incl_excl_mode_categories', wc_clean( wp_unslash( $_POST['dicha_skroutz_incl_excl_mode_categories'] ?? '' ) ), false );
		update_option( 'dicha_skroutz_incl_excl_mode_tags', wc_clean( wp_unslash( $_POST['dicha_skroutz_incl_excl_mode_tags'] ?? '' ) ), false );
		update_option( 'dicha_skroutz_feed_shipping_cost', wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_shipping_cost'] ?? '' ) ), false );
		update_option( 'dicha_skroutz_feed_free_shipping', wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_free_shipping'] ?? '' ) ), false );
		update_option( 'dicha_skroutz_feed_log_level', wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_log_level'] ?? '' ) ), false );
		update_option( 'dicha_skroutz_feed_monitor_enabled', wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_monitor_enabled'] ?? '' ) ), false );
		update_option( 'dicha_skroutz_feed_monitor_email', sanitize_email( wp_unslash( $_POST['dicha_skroutz_feed_monitor_email'] ?? '' ) ), false );


		// Cron options and handling
		$cron_post = isset( $_POST['dicha_skroutz_feed_cron'] ) && is_array( $_POST['dicha_skroutz_feed_cron'] ) ? wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_cron'] ) ) : [];
		$cron_hour = $cron_post['h'] ?? '';
		$cron_hour = is_numeric( $cron_hour ) && $cron_hour > 0 && $cron_hour <= 24 ? (int) $cron_hour : '';

		$cron_min  = $cron_post['m'] ?? '';
		$cron_min  = is_numeric( $cron_min ) && $cron_min >= 0 && $cron_min < 60 ? (int) $cron_min : 0;

		// Maybe set cron and then update setting
		$new_cron_options = [
			'h' => $cron_hour,
			'm' => $cron_min
		];

		update_option( 'dicha_skroutz_feed_cron', $new_cron_options, false );

		Dicha_Skroutz_Feed_Monitor::maybe_set_generation_cron( $new_cron_options );
		Dicha_Skroutz_Feed_Monitor::maybe_set_monitor_cron( wc_string_to_bool( wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_monitor_enabled'] ?? '' ) ) ) );

		// redirect with success update notice
		wp_safe_redirect( admin_url( 'admin.php?page=' . DICHA_SKROUTZ_FEED_SLUG . '&updated=1' ) );
		exit;
	}


	/**
	 * Prints a notice in the settings page about the outcome of the manual XML generation process.
	 *
	 * @return void
	 */
	function print_notices(): void {

		if ( isset( $_GET['updated'] ) && '1' === $_GET['updated'] ) : ?>
			<div class="updated">
				<p><?php esc_html_e( 'Changes have been saved.', 'xml-feed-for-skroutz-for-woocommerce' ); ?></p>
			</div>
		<?php endif; ?>
		<?php if ( isset( $_GET['feed_success'] ) ) : ?>
			<?php if ( '1' === $_GET['feed_success'] ) : ?>
				<div class="notice notice-success">
					<p><?php esc_html_e( 'XML feed was generated successfully!', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
						<a href="<?php echo esc_url( Dicha_Skroutz_Feed_Paths::get_default_xml_file_url() ); ?>"
						   target="_blank"><?php esc_html_e( 'View XML', 'xml-feed-for-skroutz-for-woocommerce' ); ?></a>
					</p>
				</div>
			<?php elseif ( '2' === $_GET['feed_success'] ) : ?>
				<div class="notice notice-warning">
					<p><?php esc_html_e( 'A feed generation is already running. Please try again in a few minutes.', 'xml-feed-for-skroutz-for-woocommerce' ); ?></p>
				</div>
			<?php else : ?>
				<div class="notice notice-error">
					<p><?php esc_html_e( 'XML feed generation failed. Enable and then check plugin logs for more details.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
					</p>
				</div>
			<?php endif; ?>
		<?php endif;
	}



	/**
	 ****************
	 ***** MISC *****
	 ****************
	 */

	/**
	 * Add Settings link in plugin page.
	 *
	 * @param array  $actions     The actions array.
	 * @param string $plugin_file Path to the plugin file relative to the 'plugins' directory.
	 *
	 * @return array The actions array.
	 */
	public function add_plugin_action_links( array $actions, string $plugin_file ): array {

		if ( $plugin_file === DICHA_SKROUTZ_FEED_BASE_FILE ) {

			$settings_link = [
				'settings' => sprintf( '<a href="%1$s">%2$s</a>',
					esc_url( admin_url( 'admin.php?page=' . DICHA_SKROUTZ_FEED_SLUG ) ),
					esc_html__( 'Settings', 'xml-feed-for-skroutz-for-woocommerce' )
				)
			];

			$actions = array_merge( $settings_link, $actions );
		}

		return $actions;
	}



	/**
	 ***************************
	 ***** ASSETS ENQUEUES *****
	 ***************************
	 */

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @param string $hook The current admin page
	 */
	public function enqueue_styles( string $hook ): void {
		global $typenow;

		$assets_version         = Dicha_Skroutz_Feed::get_assets_version( $this->version );
		$is_settings_page       = 'digital-challenge__page_' . DICHA_SKROUTZ_FEED_SLUG === $hook || 'digital-challenge_page_' . DICHA_SKROUTZ_FEED_SLUG === $hook;
		$is_products_admin_list = 'edit.php' === $hook && 'product' === $typenow;
		$is_product_edit_page   = ( 'post-new.php' === $hook || 'post.php' === $hook ) && 'product' === $typenow;

		if ( $is_products_admin_list ) {

			wp_enqueue_style( 'dc-skroutz-product-list', DICHA_SKROUTZ_FEED_PLUGIN_URL . 'admin/css/dc-skroutz-feed-product-list.css', [], $assets_version );
		}
		elseif ( $is_settings_page ) {

			wp_enqueue_style( 'select2', WC()->plugin_url() . '/assets/css/select2.css', [], WC()->version );
			wp_enqueue_style( 'dc-skroutz-admin-settings', DICHA_SKROUTZ_FEED_PLUGIN_URL . 'admin/css/dc-skroutz-feed-admin.css', [], $assets_version );
		}
		elseif ( $is_product_edit_page ) {

			wp_enqueue_style( 'dc-skroutz-product-edit', DICHA_SKROUTZ_FEED_PLUGIN_URL . 'admin/css/dc-skroutz-feed-product-edit.css', [], $assets_version );
		}
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @param string $hook The current admin page
	 */
	public function enqueue_scripts( string $hook ): void {
		global $typenow;

		$assets_version         = Dicha_Skroutz_Feed::get_assets_version( $this->version );
		$is_settings_page       = 'digital-challenge__page_' . DICHA_SKROUTZ_FEED_SLUG === $hook || 'digital-challenge_page_' . DICHA_SKROUTZ_FEED_SLUG === $hook;
		$is_products_admin_list = 'edit.php' === $hook && 'product' === $typenow;

		if ( $is_settings_page ) {

			wp_enqueue_script( 'dc-skroutz-admin-settings', DICHA_SKROUTZ_FEED_PLUGIN_URL . 'admin/js/dc-skroutz-feed-admin.js', [ 'jquery', 'selectWoo' ], $assets_version, [ 'strategy' => 'defer' ] );
		}
		elseif ( $is_products_admin_list ) {

			wp_enqueue_script( 'dc-skroutz-quick-edit', DICHA_SKROUTZ_FEED_PLUGIN_URL . 'admin/js/dc-skroutz-feed-quick-bulk-edit.js', [ 'jquery' ], $assets_version, [ 'strategy' => 'defer' ] );
		}
	}
}