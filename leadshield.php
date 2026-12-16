<?php
/**
 * Plugin Name:       LeadShield – AI Anti-Spam & Fake Lead Blocker for WordPress Forms (No CAPTCHA)
 * Plugin URI:        https://leadshield.ai/docs#wordpress
 * Description:       Blocks spam, bots and fake leads on your forms in real time, with no CAPTCHA, and on Pro reads each message with AI. Works with Contact Form 7, WPForms, Gravity Forms, Elementor, Ninja Forms, Formidable Forms, WooCommerce and any other form. Free plan available.
 * Version:           1.0.4
 * Requires at least: 5.6
 * Requires PHP:      7.2
 * Author:            LeadShield.ai
 * Author URI:        https://leadshield.ai
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       leadshield
 *
 * @package LeadShield
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Never allow direct file access.
}

define( 'LEADSHIELD_VERSION', '1.0.4' );
define( 'LEADSHIELD_OPTION_KEY', 'leadshield_api_key' );
define( 'LEADSHIELD_OPTION_BADGE', 'leadshield_show_badge' );
define( 'LEADSHIELD_OPTION_SELECTOR', 'leadshield_form_selector' );
define( 'LEADSHIELD_OPTION_BLOCK_SUSPICIOUS', 'leadshield_block_suspicious' );
define( 'LEADSHIELD_OPTION_EXIT_RESCUE', 'leadshield_exit_rescue' );

// Checks submissions on the server too, so bots that post straight to a form
// without running the page's script are caught (since 1.0.3).
require_once __DIR__ . '/server-check.php';

/**
 * Enqueue the LeadShield script on the front end.
 *
 * The script is served from leadshield.ai so detection improvements reach every
 * site immediately without a plugin update. It loads asynchronously and is
 * fail-open: if it cannot be reached, forms submit normally.
 */
function leadshield_enqueue_script() {
	$api_key = trim( (string) get_option( LEADSHIELD_OPTION_KEY, '' ) );
	if ( '' === $api_key ) {
		return; // Nothing to do until the site owner saves a key.
	}

	wp_enqueue_script(
		'leadshield',
		'https://leadshield.ai/js/shield.js',
		array(),
		LEADSHIELD_VERSION,
		array(
			'in_footer' => true,    // As in the manual install instructions.
			'strategy'  => 'async', // WordPress 6.3+; older versions load it in the footer.
		)
	);

	// WordPress has no first-class API for arbitrary attributes on an enqueued
	// script, so add them via the loader tag filter.
	add_filter( 'script_loader_tag', 'leadshield_add_script_attributes', 10, 3 );
}
add_action( 'wp_enqueue_scripts', 'leadshield_enqueue_script' );

/**
 * Add the data-* attributes shield.js reads to configure itself.
 *
 * @param string $tag    The <script> tag.
 * @param string $handle Script handle.
 * @param string $src    Script source URL.
 * @return string
 */
function leadshield_add_script_attributes( $tag, $handle, $src ) {
	if ( 'leadshield' !== $handle ) {
		return $tag;
	}

	$attributes = sprintf( ' data-api-key="%s"', esc_attr( trim( (string) get_option( LEADSHIELD_OPTION_KEY, '' ) ) ) );

	// Tells the script it was loaded by this plugin: on WordPress the
	// "Protected by LeadShield" credit is opt-in (WordPress.org guideline 10),
	// so it follows the setting below and nothing else.
	$attributes .= ' data-platform="wordpress"';
	if ( get_option( LEADSHIELD_OPTION_BADGE, '' ) ) {
		$attributes .= ' data-badge="true"';
	}
	if ( ! get_option( LEADSHIELD_OPTION_BLOCK_SUSPICIOUS, '1' ) ) {
		$attributes .= ' data-block-suspicious="false"';
	}
	// Exit Rescue runs only in the visitor's browser and sends nothing, so it is
	// switched on here rather than fetched from the LeadShield dashboard.
	if ( get_option( LEADSHIELD_OPTION_EXIT_RESCUE, '' ) ) {
		$attributes .= ' data-exit-rescue="true"';
	}
	$selector = trim( (string) get_option( LEADSHIELD_OPTION_SELECTOR, '' ) );
	if ( '' !== $selector ) {
		$attributes .= sprintf( ' data-form-selector="%s"', esc_attr( $selector ) );
	}

	return str_replace( ' src=', $attributes . ' src=', $tag );
}

/**
 * Register the settings page under Settings.
 */
function leadshield_add_settings_page() {
	add_options_page(
		__( 'LeadShield', 'leadshield' ),
		__( 'LeadShield', 'leadshield' ),
		'manage_options',
		'leadshield',
		'leadshield_render_settings_page'
	);
}
add_action( 'admin_menu', 'leadshield_add_settings_page' );

/**
 * Register settings with sanitisation callbacks.
 */
function leadshield_register_settings() {
	register_setting(
		'leadshield_settings',
		LEADSHIELD_OPTION_KEY,
		array(
			'type'              => 'string',
			'sanitize_callback' => 'leadshield_sanitize_api_key',
			'default'           => '',
		)
	);
	register_setting(
		'leadshield_settings',
		LEADSHIELD_OPTION_BADGE,
		array(
			'type'              => 'boolean',
			'sanitize_callback' => 'leadshield_sanitize_checkbox',
			'default'           => false, // Off until the site owner opts in.
		)
	);
	register_setting(
		'leadshield_settings',
		LEADSHIELD_OPTION_BLOCK_SUSPICIOUS,
		array(
			'type'              => 'boolean',
			'sanitize_callback' => 'leadshield_sanitize_checkbox',
			'default'           => true,
		)
	);
	register_setting(
		'leadshield_settings',
		LEADSHIELD_OPTION_SERVER_CHECK,
		array(
			'type'              => 'boolean',
			'sanitize_callback' => 'leadshield_sanitize_checkbox',
			'default'           => true,
		)
	);
	register_setting(
		'leadshield_settings',
		LEADSHIELD_OPTION_EXIT_RESCUE,
		array(
			'type'              => 'boolean',
			'sanitize_callback' => 'leadshield_sanitize_checkbox',
			'default'           => false, // Off until the site owner opts in.
		)
	);
	register_setting(
		'leadshield_settings',
		LEADSHIELD_OPTION_SELECTOR,
		array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => '',
		)
	);
}
add_action( 'admin_init', 'leadshield_register_settings' );

/**
 * API keys are issued as ls_ followed by 32 alphanumerics.
 *
 * @param string $value Raw input.
 * @return string
 */
function leadshield_sanitize_api_key( $value ) {
	$value = sanitize_text_field( (string) $value );
	$value = trim( $value );
	if ( '' === $value ) {
		return '';
	}
	if ( ! preg_match( '/^ls_[A-Za-z0-9]{20,64}$/', $value ) ) {
		add_settings_error(
			LEADSHIELD_OPTION_KEY,
			'leadshield_bad_key',
			__( 'That does not look like a LeadShield API key. Keys start with "ls_" — copy yours from your dashboard.', 'leadshield' ),
			'error'
		);
		return (string) get_option( LEADSHIELD_OPTION_KEY, '' );
	}
	return $value;
}

/**
 * @param mixed $value Raw checkbox value.
 * @return bool
 */
function leadshield_sanitize_checkbox( $value ) {
	return (bool) $value;
}

/**
 * Render the settings screen.
 */
function leadshield_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$api_key   = trim( (string) get_option( LEADSHIELD_OPTION_KEY, '' ) );
	$is_active = '' !== $api_key;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'LeadShield', 'leadshield' ); ?></h1>

		<?php
		// Form Check (free, on leadshield.ai) reads one public page and never submits
		// it. Only this site's address goes in the link, and only if the owner clicks.
		$leadshield_scan_url = add_query_arg(
			array(
				'url'          => rawurlencode( home_url( '/' ) ),
				'utm_source'   => 'wordpress',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'form-check',
			),
			'https://leadshield.ai/tools/form-check'
		);
		?>
		<?php if ( $is_active ) : ?>
			<div class="notice notice-success inline" style="margin:16px 0;padding:10px 12px;">
				<p style="margin:0;">
					<strong><?php esc_html_e( 'Protection is active.', 'leadshield' ); ?></strong>
					<?php esc_html_e( 'Every form on your site is now screened in real time. Test it by submitting one of your own forms with test@mailinator.com — it should be blocked, and appear in your dashboard within seconds.', 'leadshield' ); ?>
				</p>
				<p style="margin:8px 0 0;">
					<?php
					printf(
						/* translators: %s: link to Form Check */
						esc_html__( 'To see what your forms show from outside, %s: LeadShield should be listed. It reads the page and never submits a form.', 'leadshield' ),
						'<a href="' . esc_url( $leadshield_scan_url ) . '" target="_blank" rel="noopener">' . esc_html__( 'scan a page with Form Check', 'leadshield' ) . '</a>'
					);
					?>
				</p>
			</div>
		<?php else : ?>
			<div class="notice notice-warning inline" style="margin:16px 0;padding:10px 12px;">
				<p style="margin:0;">
					<strong><?php esc_html_e( 'Almost there — add your API key below.', 'leadshield' ); ?></strong><br>
					<?php
					printf(
						/* translators: %s: signup URL */
						esc_html__( 'Do not have one yet? Create a free account at %s — no credit card. Every account starts with 14 days of Pro, then stays free at 100 leads a month.', 'leadshield' ),
						'<a href="https://leadshield.ai/signup?utm_source=wordpress&amp;utm_medium=plugin&amp;utm_campaign=wp-directory" target="_blank" rel="noopener">leadshield.ai</a>'
					);
					?>
				</p>
				<p style="margin:8px 0 0;">
					<?php
					printf(
						/* translators: %s: link to Form Check */
						esc_html__( 'Not sure your forms need it? %s, free: it shows which spam protection the page shows from outside, and never submits a form.', 'leadshield' ),
						'<a href="' . esc_url( $leadshield_scan_url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Scan your contact page with Form Check', 'leadshield' ) . '</a>'
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<form action="options.php" method="post">
			<?php
			// No settings_errors() here: WordPress already prints them on every
			// page under Settings, so calling it again shows each error twice.
			settings_fields( 'leadshield_settings' );
			?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="leadshield_api_key"><?php esc_html_e( 'API key', 'leadshield' ); ?></label>
					</th>
					<td>
						<input name="<?php echo esc_attr( LEADSHIELD_OPTION_KEY ); ?>"
						       id="leadshield_api_key" type="text" class="regular-text code"
						       value="<?php echo esc_attr( $api_key ); ?>"
						       placeholder="ls_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx" />
						<p class="description">
							<?php esc_html_e( 'Copy this from the "API key" card in your LeadShield dashboard.', 'leadshield' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Blocking', 'leadshield' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( LEADSHIELD_OPTION_BLOCK_SUSPICIOUS ); ?>"
							       value="1" <?php checked( get_option( LEADSHIELD_OPTION_BLOCK_SUSPICIOUS, '1' ) ); ?> />
							<?php esc_html_e( 'Block borderline "suspicious" submissions as well as outright junk', 'leadshield' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Untick to block only high-confidence junk (score 70+) and let borderline leads through, flagged in your dashboard.', 'leadshield' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Server check', 'leadshield' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( LEADSHIELD_OPTION_SERVER_CHECK ); ?>"
							       value="1" <?php checked( get_option( LEADSHIELD_OPTION_SERVER_CHECK, '1' ) ); ?> />
							<?php esc_html_e( 'Also check submissions on this server (recommended)', 'leadshield' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Catches bots that post straight to your forms without running the page, which the browser check alone can\'t see. Covers Contact Form 7, WPForms, Gravity Forms, Elementor Pro, Ninja Forms, Formidable Forms and WooCommerce registration. A submission the browser already checked isn\'t checked or counted again. Off while "Limit to specific forms" below is set.', 'leadshield' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Badge', 'leadshield' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( LEADSHIELD_OPTION_BADGE ); ?>"
							       value="1" <?php checked( get_option( LEADSHIELD_OPTION_BADGE, '' ) ); ?> />
							<?php esc_html_e( 'Show a small "Protected by LeadShield" credit under protected forms', 'leadshield' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Optional and off by default. Switch it on to show visitors their details are being screened.', 'leadshield' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Exit Rescue', 'leadshield' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( LEADSHIELD_OPTION_EXIT_RESCUE ); ?>"
							       value="1" <?php checked( get_option( LEADSHIELD_OPTION_EXIT_RESCUE, '' ) ); ?> />
							<?php esc_html_e( 'Remind visitors who start a form and go to leave without sending it', 'leadshield' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Optional and off by default. Shows one short note that the form has not been sent, at most once per page, and never stops anyone leaving. It runs only in the browser: nothing a visitor types is sent anywhere or stored unless they submit the form.', 'leadshield' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="leadshield_form_selector"><?php esc_html_e( 'Limit to specific forms', 'leadshield' ); ?></label>
					</th>
					<td>
						<input name="<?php echo esc_attr( LEADSHIELD_OPTION_SELECTOR ); ?>"
						       id="leadshield_form_selector" type="text" class="regular-text code"
						       value="<?php echo esc_attr( get_option( LEADSHIELD_OPTION_SELECTOR, '' ) ); ?>"
						       placeholder="<?php esc_attr_e( 'leave blank to protect every form', 'leadshield' ); ?>" />
						<p class="description">
							<?php esc_html_e( 'Optional CSS selector, e.g. .wpcf7-form — useful on WooCommerce if you want to leave checkout untouched.', 'leadshield' ); ?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<hr>
		<h2><?php esc_html_e( 'How it works', 'leadshield' ); ?></h2>
		<p style="max-width:720px;">
			<?php esc_html_e( 'Every submission is scored 0-100 in real time: email syntax, disposable-domain and live mail-server checks, typo rescue, hidden honeypot, fill-time and interaction signals, IP reputation and phone validation. Paid plans add device fingerprinting and AI analysis of the message text, which catches machine-written spam that reads like a real person.', 'leadshield' ); ?>
		</p>
		<p style="max-width:720px;">
			<strong><?php esc_html_e( 'Fail-open by design:', 'leadshield' ); ?></strong>
			<?php esc_html_e( 'if LeadShield is ever slow or unreachable, your forms submit normally. An outage on our side can never cost you a real lead.', 'leadshield' ); ?>
		</p>
		<p>
			<a href="https://leadshield.ai/docs#wordpress" target="_blank" rel="noopener"><?php esc_html_e( 'Documentation', 'leadshield' ); ?></a> &nbsp;·&nbsp;
			<a href="https://leadshield.ai/portal" target="_blank" rel="noopener"><?php esc_html_e( 'Your dashboard', 'leadshield' ); ?></a> &nbsp;·&nbsp;
			<a href="https://leadshield.ai/audit" target="_blank" rel="noopener"><?php esc_html_e( 'Free audit of an existing list', 'leadshield' ); ?></a>
		</p>
	</div>
	<?php
}

/**
 * "Settings" link on the Plugins screen.
 *
 * @param array $links Existing action links.
 * @return array
 */
function leadshield_action_links( $links ) {
	$settings = sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'options-general.php?page=leadshield' ) ),
		esc_html__( 'Settings', 'leadshield' )
	);
	array_unshift( $links, $settings );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'leadshield_action_links' );

/**
 * Nudge the admin to finish setup while no key is saved.
 */
function leadshield_setup_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	// Only where it is relevant (WordPress.org guideline 11): the Dashboard and
	// the Plugins screen, never the settings page itself or every admin page.
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) {
		return;
	}
	if ( '' !== trim( (string) get_option( LEADSHIELD_OPTION_KEY, '' ) ) ) {
		return;
	}
	printf(
		'<div class="notice notice-info is-dismissible"><p>%s <a href="%s">%s</a></p></div>',
		esc_html__( 'LeadShield is installed but not yet protecting your forms — it needs your API key.', 'leadshield' ),
		esc_url( admin_url( 'options-general.php?page=leadshield' ) ),
		esc_html__( 'Add it now', 'leadshield' )
	);
}
add_action( 'admin_notices', 'leadshield_setup_notice' );
