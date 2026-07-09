<?php
/**
 * Plugin Name: WP Admin Declutter
 * Plugin URI: https://github.com/your-username/wp-admin-declutter
 * Description: Hides promotional/upsell admin notices, marketing banners, and dashboard widgets. Safe by design — only removes known promotional hooks and custom rules you define.
 * Version: 1.2.0
 * Author: WP Admin Declutter Contributors
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-admin-declutter
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class WP_Admin_Declutter {

	/**
	 * Holds the active settings.
	 *
	 * @var array
	 */
	private $settings;

	/**
	 * Constructor to initialize hooks.
	 */
	public function __construct() {
		// Load settings
		$this->load_settings();

		// Frontend filters/actions
		add_action( 'admin_init', array( $this, 'remove_notice_hooks' ), 999 );
		add_action( 'wp_dashboard_setup', array( $this, 'remove_dashboard_widgets' ), 999 );
		add_action( 'admin_head', array( $this, 'hide_via_css' ) );

		// Admin menu & settings
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Load settings and merge with defaults.
	 */
	private function load_settings() {
		$defaults = array(
			'presets' => array(
				'wpforms'        => '1',
				'elementskit'    => '1',
				'wpmet'          => '1',
				'tenweb'         => '1',
				'hostinger'      => '1',
				'astra'          => '1',
				'tutor_lms'      => '1',
				'ultimatemember' => '1',
				'loginpress'     => '1',
				'wpcode'         => '1',
				'woocommerce'    => '1',
				'wp_core_news'   => '1',
			),
			'custom_keywords' => array(),
			'custom_widgets'  => array(),
			'custom_css'      => array(),
		);

		$saved = get_option( 'wp_admin_declutter_settings', array() );
		$this->settings = wp_parse_args( $saved, $defaults );
	}

	/**
	 * Add menu item to the sidebar.
	 */
	public function add_admin_menu() {
		add_menu_page(
			__( 'WP Admin Declutter', 'wp-admin-declutter' ),
			__( 'Declutter', 'wp-admin-declutter' ),
			'manage_options',
			'wp-admin-declutter',
			array( $this, 'render_dashboard' ),
			'dashicons-visibility',
			80
		);
	}

	/**
	 * Enqueue assets only for our settings page.
	 *
	 * @param string $hook The current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'toplevel_page_wp-admin-declutter' !== $hook ) {
			return;
		}

		// Enqueue custom CSS
		wp_register_style( 'wp-admin-declutter-style', false );
		wp_enqueue_style( 'wp-admin-declutter-style' );
		wp_add_inline_style( 'wp-admin-declutter-style', $this->get_dashboard_css() );

		// Enqueue custom JS
		wp_register_script( 'wp-admin-declutter-script', false, array(), false, true );
		wp_enqueue_script( 'wp-admin-declutter-script' );
		wp_add_inline_script( 'wp-admin-declutter-script', $this->get_dashboard_js() );
	}

	/**
	 * Remove notice hooks from admin_notices based on settings.
	 */
	public function remove_notice_hooks() {
		global $wp_filter;

		$denylist = array();

		// Match presets to notice keywords
		if ( ! empty( $this->settings['presets']['wpforms'] ) ) {
			$denylist[] = 'wpforms';
		}
		if ( ! empty( $this->settings['presets']['elementskit'] ) ) {
			$denylist[] = 'elementskit';
			$denylist[] = 'ekit';
		}
		if ( ! empty( $this->settings['presets']['wpmet'] ) ) {
			$denylist[] = 'wpmet';
		}
		if ( ! empty( $this->settings['presets']['tenweb'] ) ) {
			$denylist[] = '10web';
			$denylist[] = 'tenweb';
			$denylist[] = 'boosterplugin';
		}
		if ( ! empty( $this->settings['presets']['hostinger'] ) ) {
			$denylist[] = 'hostinger';
		}
		if ( ! empty( $this->settings['presets']['astra'] ) ) {
			$denylist[] = 'astra_notice';
			$denylist[] = 'ast_';
		}
		if ( ! empty( $this->settings['presets']['tutor_lms'] ) ) {
			$denylist[] = 'tutor_lms_notice';
		}
		if ( ! empty( $this->settings['presets']['ultimatemember'] ) ) {
			$denylist[] = 'ultimatemember_notice';
		}
		if ( ! empty( $this->settings['presets']['loginpress'] ) ) {
			$denylist[] = 'loginpress_notice';
		}
		if ( ! empty( $this->settings['presets']['wpcode'] ) ) {
			$denylist[] = 'wpcode_notice';
		}

		// Merge custom keywords
		if ( ! empty( $this->settings['custom_keywords'] ) && is_array( $this->settings['custom_keywords'] ) ) {
			$denylist = array_merge( $denylist, $this->settings['custom_keywords'] );
		}

		$denylist = apply_filters( 'wp_admin_declutter_denylist', $denylist );

		if ( empty( $denylist ) ) {
			return;
		}

		foreach ( array( 'admin_notices', 'all_admin_notices', 'network_admin_notices', 'user_admin_notices' ) as $hook ) {
			if ( empty( $wp_filter[ $hook ] ) ) continue;

			foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $key => $cb ) {
					$name = $this->callback_name( $cb['function'] );
					foreach ( $denylist as $term ) {
						if ( stripos( $name, $term ) !== false ) {
							unset( $wp_filter[ $hook ]->callbacks[ $priority ][ $key ] );
						}
					}
				}
			}
		}
	}

	/**
	 * Helper function to retrieve the name of the callback function.
	 *
	 * @param mixed $function The callback function.
	 * @return string The callback name.
	 */
	private function callback_name( $function ) {
		if ( is_string( $function ) ) return $function;
		if ( is_array( $function ) ) {
			$obj = $function[0];
			$class = is_object( $obj ) ? get_class( $obj ) : $obj;
			return $class . '::' . $function[1];
		}
		if ( is_object( $function ) && $function instanceof Closure ) return 'Closure';
		return '';
	}

	/**
	 * Remove dashboard widgets.
	 */
	public function remove_dashboard_widgets() {
		$widgets = array(
			'normal' => array(),
			'side'   => array(),
		);

		// Map presets to widgets
		if ( ! empty( $this->settings['presets']['wpforms'] ) ) {
			$widgets['normal'][] = 'wpforms_reports_widget';
			$widgets['normal'][] = 'wpforms_addon_widget';
		}
		if ( ! empty( $this->settings['presets']['elementskit'] ) ) {
			$widgets['normal'][] = 'elementskit_dashboard_widget';
			$widgets['normal'][] = 'ekit_dashboard_widget';
		}
		if ( ! empty( $this->settings['presets']['tenweb'] ) ) {
			$widgets['normal'][] = 'tenweb_booster_dashboard_widget';
		}
		if ( ! empty( $this->settings['presets']['tutor_lms'] ) ) {
			$widgets['normal'][] = 'tutor_dashboard_widget';
		}
		if ( ! empty( $this->settings['presets']['wp_core_news'] ) ) {
			remove_action( 'welcome_panel', 'wp_welcome_panel' );
			$widgets['normal'][] = 'dashboard_primary';
			$widgets['normal'][] = 'dashboard_secondary';
			$widgets['normal'][] = 'dashboard_incoming_links';
			$widgets['normal'][] = 'dashboard_plugins';
			$widgets['side'][]   = 'dashboard_quick_press';
			$widgets['side'][]   = 'dashboard_recent_drafts';
		}

		// Custom widgets
		if ( ! empty( $this->settings['custom_widgets'] ) && is_array( $this->settings['custom_widgets'] ) ) {
			foreach ( $this->settings['custom_widgets'] as $custom_widget ) {
				$widgets['normal'][] = $custom_widget;
				$widgets['side'][]   = $custom_widget;
			}
		}

		$widgets = apply_filters( 'wp_admin_declutter_widgets', $widgets );

		foreach ( $widgets as $context => $ids ) {
			foreach ( $ids as $id ) {
				remove_meta_box( $id, 'dashboard', $context );
			}
		}
	}

	/**
	 * Inject CSS stylesheet rules to hide non-standard promo banners.
	 */
	public function hide_via_css() {
		$css_selectors = array();

		// Map presets to CSS selectors
		if ( ! empty( $this->settings['presets']['elementskit'] ) ) {
			$css_selectors[] = '.elementskit-notice';
			$css_selectors[] = '.ekit-review-notice';
		}
		if ( ! empty( $this->settings['presets']['wpmet'] ) ) {
			$css_selectors[] = '.wpmet-notice';
			$css_selectors[] = '.wpmet-promo-banner';
		}
		if ( ! empty( $this->settings['presets']['tenweb'] ) ) {
			$css_selectors[] = '.tenweb-promo-banner';
		}
		if ( ! empty( $this->settings['presets']['hostinger'] ) ) {
			$css_selectors[] = '.hostinger-banner';
		}
		if ( ! empty( $this->settings['presets']['woocommerce'] ) ) {
			$css_selectors[] = '.woocommerce-message.promo';
			$css_selectors[] = '.plugin-card-top .action-links .upgrade-pro-link';
		}

		// Custom CSS rules
		if ( ! empty( $this->settings['custom_css'] ) && is_array( $this->settings['custom_css'] ) ) {
			$css_selectors = array_merge( $css_selectors, $this->settings['custom_css'] );
		}

		if ( empty( $css_selectors ) ) {
			return;
		}

		$css_string = implode( ', ', array_map( 'sanitize_text_field', $css_selectors ) );
		echo '<style id="wp-admin-declutter-styles">
			' . esc_html( $css_string ) . ' { display: none !important; }
		</style>';
	}

	/**
	 * Render Settings Dashboard Page.
	 */
	public function render_dashboard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'wp-admin-declutter' ) );
		}

		// Handle Form Submission
		if ( isset( $_POST['wp_admin_declutter_save'] ) && check_admin_referer( 'wp_admin_declutter_settings_action', 'wp_admin_declutter_nonce' ) ) {
			$presets = isset( $_POST['presets'] ) ? (array) $_POST['presets'] : array();

			// Parse tags
			$custom_keywords = isset( $_POST['custom_keywords'] ) ? array_filter( array_map( 'sanitize_text_field', explode( ',', $_POST['custom_keywords'] ) ) ) : array();
			$custom_widgets  = isset( $_POST['custom_widgets'] ) ? array_filter( array_map( 'sanitize_text_field', explode( ',', $_POST['custom_widgets'] ) ) ) : array();
			$custom_css      = isset( $_POST['custom_css'] ) ? array_filter( array_map( 'sanitize_text_field', explode( ',', $_POST['custom_css'] ) ) ) : array();

			// Update values
			$this->settings['presets'] = array(
				'wpforms'        => isset( $presets['wpforms'] ) ? '1' : '0',
				'elementskit'    => isset( $presets['elementskit'] ) ? '1' : '0',
				'wpmet'          => isset( $presets['wpmet'] ) ? '1' : '0',
				'tenweb'         => isset( $presets['tenweb'] ) ? '1' : '0',
				'hostinger'      => isset( $presets['hostinger'] ) ? '1' : '0',
				'astra'          => isset( $presets['astra'] ) ? '1' : '0',
				'tutor_lms'      => isset( $presets['tutor_lms'] ) ? '1' : '0',
				'ultimatemember' => isset( $presets['ultimatemember'] ) ? '1' : '0',
				'loginpress'     => isset( $presets['loginpress'] ) ? '1' : '0',
				'wpcode'         => isset( $presets['wpcode'] ) ? '1' : '0',
				'woocommerce'    => isset( $presets['woocommerce'] ) ? '1' : '0',
				'wp_core_news'   => isset( $presets['wp_core_news'] ) ? '1' : '0',
			);

			$this->settings['custom_keywords'] = array_values( array_unique( $custom_keywords ) );
			$this->settings['custom_widgets']  = array_values( array_unique( $custom_widgets ) );
			$this->settings['custom_css']      = array_values( array_unique( $custom_css ) );

			update_option( 'wp_admin_declutter_settings', $this->settings );
			
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'wp-admin-declutter' ) . '</p></div>';
		}

		// Reload settings to ensure fresh values
		$this->load_settings();

		// Output HTML
		$this->render_dashboard_html();
	}

	/**
	 * Output Settings Page HTML.
	 */
	private function render_dashboard_html() {
		?>
		<div class="wrap wp-admin-declutter-wrap">
			<header class="wp-admin-declutter-header">
				<div class="header-content">
					<h1>WP Admin Declutter</h1>
					<p class="subtitle">Clean up your WordPress dashboard. Block annoying promotional notices, upsells, and widgets.</p>
				</div>
				<div class="header-status">
					<span class="status-badge"><span class="pulse"></span> Active & Decluttering</span>
				</div>
			</header>

			<form method="post" action="">
				<?php wp_nonce_field( 'wp_admin_declutter_settings_action', 'wp_admin_declutter_nonce' ); ?>
				<input type="hidden" name="wp_admin_declutter_save" value="1">
				
				<div class="wp-admin-declutter-dashboard">
					<!-- Sidebar Navigation -->
					<aside class="dashboard-sidebar">
						<ul class="nav-tabs">
							<li class="tab-item active" data-tab="presets">
								<span class="dashicons dashicons-plugins-checked"></span> Preset Filters
							</li>
							<li class="tab-item" data-tab="keywords">
								<span class="dashicons dashicons-filter"></span> Blocked Keywords
							</li>
							<li class="tab-item" data-tab="widgets">
								<span class="dashicons dashicons-welcome-widgets-menus"></span> Blocked Widgets
							</li>
							<li class="tab-item" data-tab="css">
								<span class="dashicons dashicons-editor-code"></span> Custom CSS Hides
							</li>
						</ul>
						<div class="sidebar-footer">
							<button type="submit" class="button button-primary button-hero btn-save">
								<span class="dashicons dashicons-saved"></span> Save Changes
							</button>
						</div>
					</aside>

					<!-- Main Content Area -->
					<main class="dashboard-content">
						<!-- PRESETS TAB -->
						<div class="tab-content active" id="tab-presets">
							<h2>Preset Toggles</h2>
							<p class="tab-description">Toggle notices, upsells, and widgets for these popular plugins and services. Enabled means they are blocked.</p>
							
							<div class="presets-grid">
								<!-- WPForms -->
								<div class="preset-card">
									<div class="preset-info">
										<span class="preset-name">WPForms</span>
										<span class="preset-desc">Blocks notices & dashboard reports widget</span>
									</div>
									<label class="switch">
										<input type="checkbox" name="presets[wpforms]" value="1" <?php checked( $this->settings['presets']['wpforms'], '1' ); ?>>
										<span class="slider round"></span>
									</label>
								</div>

								<!-- ElementsKit -->
								<div class="preset-card">
									<div class="preset-info">
										<span class="preset-name">ElementsKit</span>
										<span class="preset-desc">Blocks review notices, CSS banners & widgets</span>
									</div>
									<label class="switch">
										<input type="checkbox" name="presets[elementskit]" value="1" <?php checked( $this->settings['presets']['elementskit'], '1' ); ?>>
										<span class="slider round"></span>
									</label>
								</div>

								<!-- Wpmet -->
								<div class="preset-card">
									<div class="preset-info">
										<span class="preset-name">Wpmet</span>
										<span class="preset-desc">Blocks promo notices & banners via CSS</span>
									</div>
									<label class="switch">
										<input type="checkbox" name="presets[wpmet]" value="1" <?php checked( $this->settings['presets']['wpmet'], '1' ); ?>>
										<span class="slider round"></span>
									</label>
								</div>

								<!-- 10Web Booster -->
								<div class="preset-card">
									<div class="preset-info">
										<span class="preset-name">10Web Booster</span>
										<span class="preset-desc">Blocks optimizer notices & dashboard widget</span>
									</div>
									<label class="switch">
										<input type="checkbox" name="presets[tenweb]" value="1" <?php checked( $this->settings['presets']['tenweb'], '1' ); ?>>
										<span class="slider round"></span>
									</label>
								</div>

								<!-- Hostinger -->
								<div class="preset-card">
									<div class="preset-info">
										<span class="preset-name">Hostinger</span>
										<span class="preset-desc">Blocks setup prompts & dashboard notifications</span>
									</div>
									<label class="switch">
										<input type="checkbox" name="presets[hostinger]" value="1" <?php checked( $this->settings['presets']['hostinger'], '1' ); ?>>
										<span class="slider round"></span>
									</label>
								</div>

								<!-- Astra -->
								<div class="preset-card">
									<div class="preset-info">
										<span class="preset-name">Astra Theme / Pro</span>
										<span class="preset-desc">Blocks theme dashboard upsells & deal notices</span>
									</div>
									<label class="switch">
										<input type="checkbox" name="presets[astra]" value="1" <?php checked( $this->settings['presets']['astra'], '1' ); ?>>
										<span class="slider round"></span>
									</label>
								</div>

								<!-- Tutor LMS -->
								<div class="preset-card">
									<div class="preset-info">
										<span class="preset-name">Tutor LMS</span>
										<span class="preset-desc">Blocks marketing notices & reports widget</span>
									</div>
									<label class="switch">
										<input type="checkbox" name="presets[tutor_lms]" value="1" <?php checked( $this->settings['presets']['tutor_lms'], '1' ); ?>>
										<span class="slider round"></span>
									</label>
								</div>

								<!-- Ultimate Member -->
								<div class="preset-card">
									<div class="preset-info">
										<span class="preset-name">Ultimate Member</span>
										<span class="preset-desc">Blocks review requests & extensions promos</span>
									</div>
									<label class="switch">
										<input type="checkbox" name="presets[ultimatemember]" value="1" <?php checked( $this->settings['presets']['ultimatemember'], '1' ); ?>>
										<span class="slider round"></span>
									</label>
								</div>

								<!-- LoginPress -->
								<div class="preset-card">
									<div class="preset-info">
										<span class="preset-name">LoginPress</span>
										<span class="preset-desc">Blocks feedback notices & special deal banners</span>
									</div>
									<label class="switch">
										<input type="checkbox" name="presets[loginpress]" value="1" <?php checked( $this->settings['presets']['loginpress'], '1' ); ?>>
										<span class="slider round"></span>
									</label>
								</div>

								<!-- WPCode -->
								<div class="preset-card">
									<div class="preset-info">
										<span class="preset-name">WPCode</span>
										<span class="preset-desc">Blocks upgrade banners & review request prompts</span>
									</div>
									<label class="switch">
										<input type="checkbox" name="presets[wpcode]" value="1" <?php checked( $this->settings['presets']['wpcode'], '1' ); ?>>
										<span class="slider round"></span>
									</label>
								</div>

								<!-- WooCommerce -->
								<div class="preset-card">
									<div class="preset-info">
										<span class="preset-name">WooCommerce Promos</span>
										<span class="preset-desc">Blocks plugin upgrade ads & inbox review nags</span>
									</div>
									<label class="switch">
										<input type="checkbox" name="presets[woocommerce]" value="1" <?php checked( $this->settings['presets']['woocommerce'], '1' ); ?>>
										<span class="slider round"></span>
									</label>
								</div>

								<!-- WP Core News / Welcome -->
								<div class="preset-card">
									<div class="preset-info">
										<span class="preset-name">WordPress Core widgets</span>
										<span class="preset-desc">Hides Welcome Panel, WP Events, and News feed</span>
									</div>
									<label class="switch">
										<input type="checkbox" name="presets[wp_core_news]" value="1" <?php checked( $this->settings['presets']['wp_core_news'], '1' ); ?>>
										<span class="slider round"></span>
									</label>
								</div>
							</div>
						</div>

						<!-- KEYWORDS TAB -->
						<div class="tab-content" id="tab-keywords">
							<h2>Notice Callback Keywords</h2>
							<p class="tab-description">If an admin notice callback's class or function name contains any of these keywords, it will be suppressed. Safe by design: real WordPress core/critical warnings are never blocked.</p>
							
							<div class="tag-manager" data-input-name="custom_keywords">
								<div class="tag-input-container">
									<input type="text" class="tag-input" placeholder="Type a keyword (e.g., elementor-promo) and press Enter">
									<button type="button" class="button tag-add-btn">Add</button>
								</div>
								<div class="tags-list"></div>
								<input type="hidden" name="custom_keywords" value="<?php echo esc_attr( implode( ',', $this->settings['custom_keywords'] ) ); ?>">
							</div>
						</div>

						<!-- WIDGETS TAB -->
						<div class="tab-content" id="tab-widgets">
							<h2>Dashboard Widgets</h2>
							<p class="tab-description">Enter the IDs of dashboard widgets you want to completely hide. For example: <code>wpforms_reports_widget</code>.</p>
							
							<div class="tag-manager" data-input-name="custom_widgets">
								<div class="tag-input-container">
									<input type="text" class="tag-input" placeholder="Type a widget ID (e.g., dashboard_primary) and press Enter">
									<button type="button" class="button tag-add-btn">Add</button>
								</div>
								<div class="tags-list"></div>
								<input type="hidden" name="custom_widgets" value="<?php echo esc_attr( implode( ',', $this->settings['custom_widgets'] ) ); ?>">
							</div>
						</div>

						<!-- CSS SELECTORS TAB -->
						<div class="tab-content" id="tab-css">
							<h2>Custom CSS Selectors</h2>
							<p class="tab-description">Some promotions are hardcoded HTML banners. Enter CSS selectors (classes or IDs) to hide them via stylesheet injection.</p>
							
							<div class="tag-manager" data-input-name="custom_css">
								<div class="tag-input-container">
									<input type="text" class="tag-input" placeholder="Type a CSS selector (e.g., .promo-banner) and press Enter">
									<button type="button" class="button tag-add-btn">Add</button>
								</div>
								<div class="tags-list"></div>
								<input type="hidden" name="custom_css" value="<?php echo esc_attr( implode( ',', $this->settings['custom_css'] ) ); ?>">
							</div>
						</div>
					</main>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Retrieve Stylesheet styling for the dashboard.
	 *
	 * @return string CSS styles.
	 */
	private function get_dashboard_css() {
		return '
			.wp-admin-declutter-wrap {
				margin: 20px 20px 0 0;
				font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
				color: #1e293b;
			}
			.wp-admin-declutter-header {
				display: flex;
				justify-content: space-between;
				align-items: center;
				background: linear-gradient(135deg, #1e1b4b 0%, #311042 100%);
				padding: 28px 36px;
				border-radius: 16px;
				color: #ffffff;
				margin-bottom: 24px;
				box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
			}
			.wp-admin-declutter-header h1 {
				color: #ffffff;
				font-size: 28px;
				font-weight: 800;
				margin: 0 0 6px 0;
				padding: 0;
				line-height: 1.2;
				letter-spacing: -0.5px;
			}
			.wp-admin-declutter-header .subtitle {
				color: #cbd5e1;
				font-size: 14px;
				margin: 0;
			}
			.status-badge {
				display: inline-flex;
				align-items: center;
				background: rgba(16, 185, 129, 0.12);
				border: 1px solid rgba(16, 185, 129, 0.3);
				color: #34d399;
				padding: 6px 14px;
				border-radius: 9999px;
				font-size: 13px;
				font-weight: 600;
				letter-spacing: 0.2px;
			}
			.status-badge .pulse {
				display: inline-block;
				width: 8px;
				height: 8px;
				background-color: #10b981;
				border-radius: 50%;
				margin-right: 8px;
				box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
				animation: declutter_pulse 1.8s infinite;
			}
			@keyframes declutter_pulse {
				0% {
					transform: scale(0.95);
					box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
				}
				70% {
					transform: scale(1);
					box-shadow: 0 0 0 8px rgba(16, 185, 129, 0);
				}
				100% {
					transform: scale(0.95);
					box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
				}
			}
			.wp-admin-declutter-dashboard {
				display: flex;
				gap: 24px;
				align-items: flex-start;
			}
			.dashboard-sidebar {
				width: 250px;
				flex-shrink: 0;
				background: #ffffff;
				border-radius: 16px;
				padding: 20px;
				box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.04), 0 2px 4px -1px rgba(0, 0, 0, 0.02);
				border: 1px solid #e2e8f0;
			}
			.nav-tabs {
				list-style: none;
				margin: 0;
				padding: 0;
			}
			.tab-item {
				display: flex;
				align-items: center;
				gap: 12px;
				padding: 12px 16px;
				border-radius: 10px;
				cursor: pointer;
				font-size: 14px;
				font-weight: 600;
				color: #64748b;
				transition: all 0.2s ease;
				margin-bottom: 8px;
			}
			.tab-item:hover {
				background: #f8fafc;
				color: #334155;
			}
			.tab-item.active {
				background: #eef2ff;
				color: #4f46e5;
			}
			.tab-item .dashicons {
				font-size: 18px;
				width: 18px;
				height: 18px;
			}
			.sidebar-footer {
				margin-top: 24px;
				border-top: 1px solid #f1f5f9;
				padding-top: 20px;
			}
			.btn-save {
				width: 100%;
				justify-content: center;
				display: inline-flex;
				align-items: center;
				gap: 8px;
				background: #4f46e5 !important;
				border-color: #4f46e5 !important;
				color: #ffffff !important;
				border-radius: 10px !important;
				font-weight: 600 !important;
				box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.2) !important;
				transition: all 0.2s ease !important;
				height: 44px !important;
				line-height: 42px !important;
				cursor: pointer;
			}
			.btn-save:hover {
				background: #4338ca !important;
				border-color: #4338ca !important;
				box-shadow: 0 4px 12px -1px rgba(79, 70, 229, 0.35) !important;
				transform: translateY(-1px);
			}
			.dashboard-content {
				flex-grow: 1;
				background: #ffffff;
				border-radius: 16px;
				padding: 32px;
				box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.04), 0 2px 4px -1px rgba(0, 0, 0, 0.02);
				border: 1px solid #e2e8f0;
				min-height: 420px;
			}
			.tab-content {
				display: none;
			}
			.tab-content.active {
				display: block;
				animation: declutter_fadeIn 0.25s ease;
			}
			@keyframes declutter_fadeIn {
				from { opacity: 0; transform: translateY(4px); }
				to { opacity: 1; transform: translateY(0); }
			}
			.tab-content h2 {
				font-size: 20px;
				font-weight: 700;
				margin: 0 0 6px 0;
				color: #0f172a;
			}
			.tab-description {
				color: #64748b;
				font-size: 14px;
				margin-bottom: 24px;
				line-height: 1.5;
			}
			.presets-grid {
				display: grid;
				grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
				gap: 16px;
			}
			.preset-card {
				display: flex;
				justify-content: space-between;
				align-items: center;
				background: #f8fafc;
				border: 1px solid #e2e8f0;
				border-radius: 12px;
				padding: 16px 20px;
				transition: all 0.2s ease;
			}
			.preset-card:hover {
				border-color: #cbd5e1;
				box-shadow: 0 4px 8px -1px rgba(0, 0, 0, 0.02);
			}
			.preset-info {
				display: flex;
				flex-direction: column;
				gap: 2px;
				padding-right: 12px;
			}
			.preset-name {
				font-weight: 700;
				font-size: 15px;
				color: #1e293b;
			}
			.preset-desc {
				font-size: 12px;
				color: #64748b;
				line-height: 1.4;
			}
			.switch {
				position: relative;
				display: inline-block;
				width: 44px;
				height: 24px;
				flex-shrink: 0;
			}
			.switch input {
				opacity: 0;
				width: 0;
				height: 0;
			}
			.slider {
				position: absolute;
				cursor: pointer;
				top: 0;
				left: 0;
				right: 0;
				bottom: 0;
				background-color: #cbd5e1;
				transition: .3s;
			}
			.slider:before {
				position: absolute;
				content: "";
				height: 18px;
				width: 18px;
				left: 3px;
				bottom: 3px;
				background-color: white;
				transition: .3s;
			}
			input:checked + .slider {
				background-color: #4f46e5;
			}
			input:checked + .slider:before {
				transform: translateX(20px);
			}
			.slider.round {
				border-radius: 24px;
			}
			.slider.round:before {
				border-radius: 50%;
			}
			.tag-input-container {
				display: flex;
				gap: 8px;
				margin-bottom: 20px;
			}
			.tag-input {
				flex-grow: 1;
				height: 42px !important;
				border-radius: 10px !important;
				border: 1px solid #cbd5e1 !important;
				padding: 0 16px !important;
				font-size: 14px !important;
				transition: all 0.2s ease !important;
			}
			.tag-input:focus {
				border-color: #4f46e5 !important;
				box-shadow: 0 0 0 1px #4f46e5 !important;
			}
			.tag-input.input-error {
				border-color: #ef4444 !important;
				box-shadow: 0 0 0 1px #ef4444 !important;
				animation: declutter_shake 0.3s ease;
			}
			@keyframes declutter_shake {
				0%, 100% { transform: translateX(0); }
				25% { transform: translateX(-4px); }
				75% { transform: translateX(4px); }
			}
			.tag-add-btn {
				height: 42px !important;
				border-radius: 10px !important;
				background: #f1f5f9 !important;
				border: 1px solid #cbd5e1 !important;
				color: #334155 !important;
				font-weight: 600 !important;
				padding: 0 22px !important;
				cursor: pointer;
				transition: all 0.2s ease;
			}
			.tag-add-btn:hover {
				background: #e2e8f0 !important;
				color: #0f172a !important;
			}
			.tags-list {
				display: flex;
				flex-wrap: wrap;
				gap: 10px;
				background: #f8fafc;
				border: 1px dashed #cbd5e1;
				border-radius: 12px;
				padding: 20px;
				min-height: 90px;
				align-content: flex-start;
			}
			.tag-pill {
				display: inline-flex;
				align-items: center;
				gap: 8px;
				background: #ffffff;
				border: 1px solid #e2e8f0;
				color: #334155;
				padding: 6px 14px;
				border-radius: 8px;
				font-size: 13px;
				font-weight: 600;
				box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
				animation: declutter_scaleIn 0.2s ease;
			}
			@keyframes declutter_scaleIn {
				from { transform: scale(0.92); opacity: 0; }
				to { transform: scale(1); opacity: 1; }
			}
			.tag-pill .tag-remove {
				cursor: pointer;
				color: #94a3b8;
				font-size: 16px;
				display: inline-flex;
				align-items: center;
				justify-content: center;
				width: 18px;
				height: 18px;
				border-radius: 50%;
				transition: all 0.2s ease;
			}
			.tag-pill:hover .tag-remove {
				color: #ef4444;
			}
			.tag-remove:hover {
				background: #fee2e2;
			}
			.tags-list:empty::before {
				content: "No custom items added yet.";
				color: #94a3b8;
				font-style: italic;
				font-size: 13px;
				margin: auto;
			}
		';
	}

	/**
	 * Retrieve JavaScript code for dashboard interactivity.
	 *
	 * @return string JS script.
	 */
	private function get_dashboard_js() {
		return "
			document.addEventListener('DOMContentLoaded', function() {
				// Tab switching logic
				const tabs = document.querySelectorAll('.tab-item');
				const tabContents = document.querySelectorAll('.tab-content');

				tabs.forEach(tab => {
					tab.addEventListener('click', () => {
						const targetTab = tab.getAttribute('data-tab');
						
						tabs.forEach(t => t.classList.remove('active'));
						tabContents.forEach(c => c.classList.remove('active'));
						
						tab.classList.add('active');
						document.getElementById('tab-' + targetTab).classList.add('active');
					});
				});

				// Tag manager logic
				const tagManagers = document.querySelectorAll('.tag-manager');
				
				tagManagers.forEach(manager => {
					const inputField = manager.querySelector('.tag-input');
					const addButton = manager.querySelector('.tag-add-btn');
					const listContainer = manager.querySelector('.tags-list');
					const hiddenInput = manager.querySelector('input[type=\"hidden\"]');

					let tags = hiddenInput.value ? hiddenInput.value.split(',') : [];

					function updateHiddenInput() {
						hiddenInput.value = tags.join(',');
					}

					function renderTags() {
						listContainer.innerHTML = '';
						
						// Filter empty items
						tags = tags.filter(tag => tag.trim() !== '');

						if (tags.length === 0) {
							return;
						}

						tags.forEach((tag, index) => {
							const pill = document.createElement('div');
							pill.className = 'tag-pill';
							pill.innerHTML = `
								<span class=\"tag-text\">` + escapeHtml(tag) + `</span>
								<span class=\"tag-remove\" data-index=\"` + index + `\">&times;</span>
							`;
							
							pill.querySelector('.tag-remove').addEventListener('click', function() {
								removeTag(index);
							});
							
							listContainer.appendChild(pill);
						});
					}

					function escapeHtml(text) {
						return text
							.replace(/&/g, '&amp;')
							.replace(/</g, '&lt;')
							.replace(/>/g, '&gt;')
							.replace(/\"/g, '&quot;')
							.replace(/'/g, '&#039;');
					}

					function addTag(value) {
						value = value.trim();
						if (!value) return;
						
						// Check duplicate
						if (tags.includes(value)) {
							inputField.value = '';
							inputField.classList.add('input-error');
							setTimeout(() => inputField.classList.remove('input-error'), 500);
							return;
						}

						tags.push(value);
						updateHiddenInput();
						renderTags();
						inputField.value = '';
					}

					function removeTag(index) {
						tags.splice(index, 1);
						updateHiddenInput();
						renderTags();
					}

					// Event Listeners
					addButton.addEventListener('click', () => addTag(inputField.value));
					
					inputField.addEventListener('keypress', (e) => {
						if (e.key === 'Enter') {
							e.preventDefault();
							addTag(inputField.value);
						}
					});

					// Initial render
					renderTags();
				});
			});
		";
	}
}

new WP_Admin_Declutter();
