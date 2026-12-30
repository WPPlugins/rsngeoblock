<?php
/**
 * Settings page. Variables from Admin::render().
 *
 * @package RSNGeoBlock
 */

defined( 'ABSPATH' ) || exit;

use RSNGeoBlock\Admin;
use RSNGeoBlock\Log;
use RSNGeoBlock\Settings;

?>
<div class="wrap rsngeoblock">
	<form id="rsngeoblock-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="rsngeoblock_save">
		<?php wp_nonce_field( 'rsngeoblock_save' ); ?>

		<header class="rsngeoblock-head">
			<div>
				<h1>RSNGeoBlock</h1>
				<p class="rsngeoblock-muted"><?php esc_html_e( 'Block or allow visitors by country and IP.', 'rsngeoblock' ); ?></p>
			</div>
			<label class="rsngeoblock-switch rsngeoblock-switch-lg">
				<input type="checkbox" name="enabled" value="1"<?php checked( $s['enabled'] ); ?>>
				<span aria-hidden="true"></span>
				<?php esc_html_e( 'Blocking enabled', 'rsngeoblock' ); ?>
			</label>
		</header>

		<div id="rsngeoblock-toast" class="rsngeoblock-toast" role="status" aria-live="polite"<?php echo $notice ? '' : ' hidden'; ?>>
			<?php if ( $notice ) : ?>
				<div class="<?php echo $notice['ok'] ? 'is-ok' : 'is-error'; ?>"><?php echo esc_html( implode( ' ', $notice['messages'] ) ); ?></div>
			<?php endif; ?>
		</div>

		<?php if ( defined( 'RSNGEOBLOCK_DISABLE' ) && RSNGEOBLOCK_DISABLE ) : ?>
			<div class="rsngeoblock-alert is-error"><?php esc_html_e( 'RSNGEOBLOCK_DISABLE is set in wp-config.php, so blocking is off until you remove it.', 'rsngeoblock' ); ?></div>
		<?php endif; ?>

		<section class="rsngeoblock-stats" aria-label="<?php esc_attr_e( 'Blocked requests', 'rsngeoblock' ); ?>">
			<div><strong><?php echo esc_html( number_format_i18n( Log::count( 24 ) ) ); ?></strong><span><?php esc_html_e( 'Blocked, 24 hours', 'rsngeoblock' ); ?></span></div>
			<div><strong><?php echo esc_html( number_format_i18n( Log::count( 24 * 7 ) ) ); ?></strong><span><?php esc_html_e( 'Blocked, 7 days', 'rsngeoblock' ); ?></span></div>
			<div><strong><?php echo esc_html( number_format_i18n( Log::count( 24 * 30 ) ) ); ?></strong><span><?php esc_html_e( 'Blocked, 30 days', 'rsngeoblock' ); ?></span></div>
			<div><strong class="rsngeoblock-mono"><?php echo esc_html( $my_ip ); ?></strong><span><?php esc_html_e( 'Your IP', 'rsngeoblock' ); ?></span></div>
		</section>

		<nav class="rsngeoblock-nav" aria-label="<?php esc_attr_e( 'Sections', 'rsngeoblock' ); ?>">
			<a href="#rsngeoblock-maxmind">MaxMind</a>
			<a href="#rsngeoblock-countries"><?php esc_html_e( 'Countries', 'rsngeoblock' ); ?></a>
			<a href="#rsngeoblock-ips"><?php esc_html_e( 'IP rules', 'rsngeoblock' ); ?></a>
			<a href="#rsngeoblock-action"><?php esc_html_e( 'Scope & action', 'rsngeoblock' ); ?></a>
			<a href="#rsngeoblock-bypass"><?php esc_html_e( 'Bypass', 'rsngeoblock' ); ?></a>
			<a href="#rsngeoblock-proxy"><?php esc_html_e( 'Visitor IP', 'rsngeoblock' ); ?></a>
			<a href="#rsngeoblock-cache"><?php esc_html_e( 'Cache & Cloudflare', 'rsngeoblock' ); ?></a>
			<a href="#rsngeoblock-hardening"><?php esc_html_e( 'Hardening', 'rsngeoblock' ); ?></a>
			<a href="#rsngeoblock-logs"><?php esc_html_e( 'Logs', 'rsngeoblock' ); ?></a>
		</nav>

		<section id="rsngeoblock-maxmind" class="rsngeoblock-card">
			<h2><?php esc_html_e( 'MaxMind database', 'rsngeoblock' ); ?></h2>
			<p class="rsngeoblock-muted">
				<?php esc_html_e( 'Free GeoLite2 account:', 'rsngeoblock' ); ?>
				<a href="https://www.maxmind.com/en/geolite2/signup" target="_blank" rel="noopener noreferrer">maxmind.com/en/geolite2/signup</a>.
				<?php esc_html_e( 'The database is stored on your server and updated weekly.', 'rsngeoblock' ); ?>
			</p>
			<div class="rsngeoblock-grid">
				<p><label for="rsngeoblock-account"><?php esc_html_e( 'Account ID', 'rsngeoblock' ); ?></label>
					<input id="rsngeoblock-account" name="account_id" type="text" inputmode="numeric" autocomplete="off" data-1p-ignore data-lpignore="true" data-bwignore data-form-type="other" value="<?php echo esc_attr( $s['account_id'] ); ?>"></p>
				<p><label for="rsngeoblock-license"><?php esc_html_e( 'License Key', 'rsngeoblock' ); ?></label>
					<span class="rsngeoblock-inline">
						<input id="rsngeoblock-license" name="license_key" type="password" autocomplete="new-password" data-1p-ignore data-lpignore="true" data-bwignore data-form-type="other" value="<?php echo esc_attr( $s['license_key'] ); ?>">
						<button type="button" class="button" data-reveal="rsngeoblock-license"><?php esc_html_e( 'Show', 'rsngeoblock' ); ?></button>
					</span></p>
				<p><label for="rsngeoblock-edition"><?php esc_html_e( 'Edition', 'rsngeoblock' ); ?></label>
					<select id="rsngeoblock-edition" name="edition">
						<option value="GeoLite2-Country"<?php selected( $s['edition'], 'GeoLite2-Country' ); ?>>GeoLite2 Country (<?php esc_html_e( 'free', 'rsngeoblock' ); ?>)</option>
						<option value="GeoIP2-Country"<?php selected( $s['edition'], 'GeoIP2-Country' ); ?>>GeoIP2 Country (<?php esc_html_e( 'paid', 'rsngeoblock' ); ?>)</option>
					</select></p>
			</div>
			<div class="rsngeoblock-db <?php echo $db['ok'] ? 'is-ok' : 'is-warn'; ?>" id="rsngeoblock-db">
				<span class="rsngeoblock-dot" aria-hidden="true"></span>
				<span data-db-text><?php echo esc_html( $db['text'] ); ?></span>
				<span class="rsngeoblock-error" data-db-error><?php echo esc_html( $db['error'] ); ?></span>
				<button type="button" class="button" id="rsngeoblock-update-db"><?php esc_html_e( 'Update now', 'rsngeoblock' ); ?></button>
			</div>
			<div class="rsngeoblock-test">
				<label for="rsngeoblock-test-ip"><?php esc_html_e( 'Test an IP with the saved rules', 'rsngeoblock' ); ?></label>
				<span class="rsngeoblock-inline">
					<input id="rsngeoblock-test-ip" type="text" placeholder="8.8.8.8" value="<?php echo esc_attr( $my_ip ); ?>">
					<button type="button" class="button" id="rsngeoblock-test-btn"><?php esc_html_e( 'Test', 'rsngeoblock' ); ?></button>
				</span>
				<output id="rsngeoblock-test-out" aria-live="polite"></output>
			</div>
		</section>

		<section id="rsngeoblock-countries" class="rsngeoblock-card">
			<h2><?php esc_html_e( 'Countries', 'rsngeoblock' ); ?></h2>
			<fieldset class="rsngeoblock-seg">
				<legend class="screen-reader-text"><?php esc_html_e( 'Mode', 'rsngeoblock' ); ?></legend>
				<label><input type="radio" name="mode" value="block"<?php checked( 'block' === $s['mode'] ); ?>><span><?php esc_html_e( 'Block selected countries', 'rsngeoblock' ); ?></span></label>
				<label><input type="radio" name="mode" value="allow"<?php checked( 'allow' === $s['mode'] ); ?>><span><?php esc_html_e( 'Allow only selected countries', 'rsngeoblock' ); ?></span></label>
			</fieldset>

			<div class="rsngeoblock-picker" data-picker>
				<div class="rsngeoblock-chips" data-chips aria-live="polite"></div>
				<div class="rsngeoblock-picker-bar">
					<input type="search" data-search placeholder="<?php esc_attr_e( 'Search countries…', 'rsngeoblock' ); ?>" aria-label="<?php esc_attr_e( 'Search countries', 'rsngeoblock' ); ?>">
					<span class="rsngeoblock-muted" data-count></span>
					<button type="button" class="button-link" data-clear><?php esc_html_e( 'Clear all', 'rsngeoblock' ); ?></button>
				</div>
				<div class="rsngeoblock-list" data-list>
					<?php foreach ( Settings::codes() as $rsngeoblock_code ) : ?>
						<label data-code="<?php echo esc_attr( $rsngeoblock_code ); ?>"><input type="checkbox" name="countries[]" value="<?php echo esc_attr( $rsngeoblock_code ); ?>"<?php checked( in_array( $rsngeoblock_code, $s['countries'], true ) ); ?>><span><?php echo esc_html( $rsngeoblock_code ); ?></span></label>
					<?php endforeach; ?>
				</div>
				<p class="rsngeoblock-muted" data-empty hidden></p>
			</div>

			<fieldset class="rsngeoblock-row">
				<legend><?php esc_html_e( 'When the country is unknown', 'rsngeoblock' ); ?></legend>
				<label><input type="radio" name="unknown" value="allow"<?php checked( 'allow' === $s['unknown'] ); ?>> <?php esc_html_e( 'Allow', 'rsngeoblock' ); ?></label>
				<label><input type="radio" name="unknown" value="block"<?php checked( 'block' === $s['unknown'] ); ?>> <?php esc_html_e( 'Block', 'rsngeoblock' ); ?></label>
			</fieldset>
			<p class="rsngeoblock-hint"><?php esc_html_e( 'Blocking the United States also blocks Googlebot and most other search engine crawlers.', 'rsngeoblock' ); ?></p>
		</section>

		<section id="rsngeoblock-ips" class="rsngeoblock-card">
			<h2><?php esc_html_e( 'IP rules', 'rsngeoblock' ); ?></h2>
			<p class="rsngeoblock-muted"><?php esc_html_e( 'One IP or CIDR range per line (IPv4 or IPv6). The allowlist wins over everything, then the blocklist, then country rules.', 'rsngeoblock' ); ?></p>
			<div class="rsngeoblock-grid rsngeoblock-grid-2">
				<p><label for="rsngeoblock-allow"><?php esc_html_e( 'Always allow', 'rsngeoblock' ); ?></label>
					<textarea id="rsngeoblock-allow" name="ip_allow" rows="6" class="rsngeoblock-mono" placeholder="203.0.113.7&#10;2001:db8::/32"><?php echo esc_textarea( implode( "\n", $s['ip_allow'] ) ); ?></textarea>
					<button type="button" class="button" data-add-ip="<?php echo esc_attr( $my_ip ); ?>">
						<?php /* translators: %s: admin IP */ echo esc_html( sprintf( __( 'Add my IP (%s)', 'rsngeoblock' ), $my_ip ) ); ?>
					</button></p>
				<p><label for="rsngeoblock-block"><?php esc_html_e( 'Always block', 'rsngeoblock' ); ?></label>
					<textarea id="rsngeoblock-block" name="ip_block" rows="6" class="rsngeoblock-mono" placeholder="198.51.100.0/24"><?php echo esc_textarea( implode( "\n", $s['ip_block'] ) ); ?></textarea></p>
			</div>
		</section>

		<section id="rsngeoblock-action" class="rsngeoblock-card">
			<h2><?php esc_html_e( 'Scope & action', 'rsngeoblock' ); ?></h2>
			<fieldset class="rsngeoblock-row">
				<legend><?php esc_html_e( 'Block access to', 'rsngeoblock' ); ?></legend>
				<label class="rsngeoblock-switch"><input type="checkbox" name="scope_site" value="1"<?php checked( $s['scope_site'] ); ?>><span aria-hidden="true"></span><?php esc_html_e( 'Whole site (frontend, REST API, XML-RPC)', 'rsngeoblock' ); ?></label>
				<label class="rsngeoblock-switch"><input type="checkbox" name="scope_login" value="1"<?php checked( $s['scope_login'] ); ?>><span aria-hidden="true"></span><?php esc_html_e( 'Login and admin (wp-login.php, wp-admin)', 'rsngeoblock' ); ?></label>
			</fieldset>
			<fieldset class="rsngeoblock-seg">
				<legend class="screen-reader-text"><?php esc_html_e( 'Action', 'rsngeoblock' ); ?></legend>
				<label><input type="radio" name="action_type" value="message" data-action<?php checked( 'message' === $s['action'] ); ?>><span><?php esc_html_e( 'Show block message (403)', 'rsngeoblock' ); ?></span></label>
				<label><input type="radio" name="action_type" value="redirect" data-action<?php checked( 'redirect' === $s['action'] ); ?>><span><?php esc_html_e( 'Redirect to URL', 'rsngeoblock' ); ?></span></label>
			</fieldset>
			<div data-show-for="message">
				<p><label for="rsngeoblock-title"><?php esc_html_e( 'Title', 'rsngeoblock' ); ?></label>
					<input id="rsngeoblock-title" name="message_title" type="text" value="<?php echo esc_attr( $s['message_title'] ); ?>"></p>
				<p><label for="rsngeoblock-message"><?php esc_html_e( 'Message (basic HTML allowed)', 'rsngeoblock' ); ?></label>
					<textarea id="rsngeoblock-message" name="message" rows="4"><?php echo esc_textarea( $s['message'] ); ?></textarea></p>
			</div>
			<p data-show-for="redirect"><label for="rsngeoblock-redirect"><?php esc_html_e( 'Redirect URL', 'rsngeoblock' ); ?></label>
				<input id="rsngeoblock-redirect" name="redirect_url" type="url" placeholder="https://example.com/" value="<?php echo esc_attr( $s['redirect_url'] ); ?>"></p>
		</section>

		<section id="rsngeoblock-bypass" class="rsngeoblock-card">
			<h2><?php esc_html_e( 'Bypass', 'rsngeoblock' ); ?></h2>
			<label class="rsngeoblock-switch"><input type="checkbox" name="allow_logged_in" value="1"<?php checked( $s['allow_logged_in'] ); ?>><span aria-hidden="true"></span><?php esc_html_e( 'Never block logged-in users', 'rsngeoblock' ); ?></label>

			<p><label for="rsngeoblock-bypass-url"><?php esc_html_e( 'Secret bypass URL', 'rsngeoblock' ); ?></label>
				<span class="rsngeoblock-inline">
					<input id="rsngeoblock-bypass-url" type="text" readonly class="rsngeoblock-mono" value="<?php echo esc_attr( $bypass_url ); ?>">
					<button type="button" class="button" data-copy="rsngeoblock-bypass-url"><?php esc_html_e( 'Copy', 'rsngeoblock' ); ?></button>
					<button type="button" class="button" id="rsngeoblock-regen"><?php esc_html_e( 'New URL', 'rsngeoblock' ); ?></button>
				</span>
				<input type="hidden" name="bypass_key" id="rsngeoblock-bypass-key" value="<?php echo esc_attr( $s['bypass_key'] ); ?>">
				<span class="rsngeoblock-hint"><?php esc_html_e( 'Anyone who opens this URL gets a cookie that skips blocking. A new URL logs out existing bypass cookies after you save.', 'rsngeoblock' ); ?></span></p>

			<div class="rsngeoblock-grid">
				<p><label for="rsngeoblock-days"><?php esc_html_e( 'Bypass cookie lifetime (days)', 'rsngeoblock' ); ?></label>
					<input id="rsngeoblock-days" name="bypass_days" type="number" min="1" max="365" value="<?php echo esc_attr( $s['bypass_days'] ); ?>"></p>
				<p><label for="rsngeoblock-from"><?php esc_html_e( 'Bypass redirect: visitor opens this path…', 'rsngeoblock' ); ?></label>
					<input id="rsngeoblock-from" name="bypass_from" type="text" placeholder="/partner-access" value="<?php echo esc_attr( $s['bypass_from'] ); ?>"></p>
				<p><label for="rsngeoblock-to"><?php esc_html_e( '…and is sent here with a bypass cookie', 'rsngeoblock' ); ?></label>
					<input id="rsngeoblock-to" name="bypass_to" type="url" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>" value="<?php echo esc_attr( $s['bypass_to'] ); ?>"></p>
			</div>
		</section>

		<section id="rsngeoblock-proxy" class="rsngeoblock-card">
			<h2><?php esc_html_e( 'Visitor IP detection', 'rsngeoblock' ); ?></h2>
			<div class="rsngeoblock-grid">
				<p><label for="rsngeoblock-src"><?php esc_html_e( 'Read the visitor IP from', 'rsngeoblock' ); ?></label>
					<select id="rsngeoblock-src" name="ip_source">
						<option value="remote_addr"<?php selected( $s['ip_source'], 'remote_addr' ); ?>>REMOTE_ADDR (<?php esc_html_e( 'default, safest', 'rsngeoblock' ); ?>)</option>
						<option value="cf"<?php selected( $s['ip_source'], 'cf' ); ?>>CF-Connecting-IP (Cloudflare)</option>
						<option value="xff"<?php selected( $s['ip_source'], 'xff' ); ?>>X-Forwarded-For</option>
						<option value="xri"<?php selected( $s['ip_source'], 'xri' ); ?>>X-Real-IP</option>
					</select></p>
				<p><label for="rsngeoblock-proxies"><?php esc_html_e( 'Trusted proxy IPs (one per line)', 'rsngeoblock' ); ?></label>
					<textarea id="rsngeoblock-proxies" name="trusted_proxies" rows="3" class="rsngeoblock-mono"><?php echo esc_textarea( implode( "\n", $s['trusted_proxies'] ) ); ?></textarea></p>
			</div>
			<p class="rsngeoblock-hint"><?php esc_html_e( 'Headers are only trusted when the request comes from a trusted proxy (Cloudflare ranges are built in). Otherwise visitors could fake their IP.', 'rsngeoblock' ); ?>
				<?php if ( $on_cf && 'cf' !== $s['ip_source'] ) : ?><strong><?php esc_html_e( 'This site is behind Cloudflare: choose CF-Connecting-IP.', 'rsngeoblock' ); ?></strong><?php endif; ?></p>
		</section>

		<section id="rsngeoblock-cache" class="rsngeoblock-card">
			<h2><?php esc_html_e( 'Cache & Cloudflare', 'rsngeoblock' ); ?></h2>
			<?php if ( $cache ) : ?>
				<?php /* translators: %s: cache plugin name */ ?>
				<div class="rsngeoblock-alert is-warn"><?php echo esc_html( sprintf( __( '%s is active. Cached pages are served before WordPress runs, so turn on cache-safe mode or use the Cloudflare rule below.', 'rsngeoblock' ), $cache ) ); ?></div>
			<?php endif; ?>
			<label class="rsngeoblock-switch"><input type="checkbox" name="cache_safe" value="1"<?php checked( $s['cache_safe'] ); ?>><span aria-hidden="true"></span><?php esc_html_e( 'Cache-safe mode', 'rsngeoblock' ); ?></label>
			<p class="rsngeoblock-hint"><?php esc_html_e( 'Adds a tiny script to every page. It checks the visitor once per browser session through an uncached request and shows the block page if needed. It stops people in browsers, not bots or visitors with JavaScript turned off.', 'rsngeoblock' ); ?></p>

			<h3><?php esc_html_e( 'Cloudflare WAF rule', 'rsngeoblock' ); ?> <span class="rsngeoblock-badge" id="rsngeoblock-cf-state" data-state="<?php echo esc_attr( $cf['state'] ); ?>"></span></h3>
			<p class="rsngeoblock-muted"><?php esc_html_e( 'Blocks at Cloudflare’s edge, cached pages included. In Cloudflare go to Security, WAF, Custom rules, Create rule, Edit expression, paste this, and choose the Block action.', 'rsngeoblock' ); ?></p>
			<textarea id="rsngeoblock-cf" rows="4" readonly class="rsngeoblock-mono"><?php echo esc_textarea( $cf['expr'] ); ?></textarea>
			<p class="rsngeoblock-inline">
				<button type="button" class="button button-secondary" id="rsngeoblock-cf-copy"><?php esc_html_e( 'Copy rule', 'rsngeoblock' ); ?></button>
				<span class="rsngeoblock-muted" id="rsngeoblock-cf-len" data-max="4096"></span>
			</p>
			<p class="rsngeoblock-hint"><?php esc_html_e( 'The Cloudflare rule cannot honour the bypass URL or the logged-in exception. Add your own IP to the allowlist before you use it.', 'rsngeoblock' ); ?></p>
		</section>

		<section id="rsngeoblock-hardening" class="rsngeoblock-card">
			<h2><?php esc_html_e( 'Security hardening', 'rsngeoblock' ); ?></h2>
			<p class="rsngeoblock-muted"><?php esc_html_e( 'These work on their own, even when country blocking is off.', 'rsngeoblock' ); ?></p>
			<?php
			$rsngeoblock_groups = array(
				__( 'Login', 'rsngeoblock' )            => array(
					'h_limit_login'    => array( __( 'Limit login attempts', 'rsngeoblock' ), __( 'Locks an IP out after too many failed logins. IPs on your allowlist are never locked.', 'rsngeoblock' ) ),
					'h_generic_errors' => array( __( 'Generic login errors', 'rsngeoblock' ), __( 'Says "Invalid username or password" instead of revealing which one was wrong.', 'rsngeoblock' ) ),
					'h_xmlrpc'         => array( __( 'Disable XML-RPC', 'rsngeoblock' ), __( 'Blocks xmlrpc.php. Breaks Jetpack and the old WordPress mobile app.', 'rsngeoblock' ) ),
					'h_app_passwords'  => array( __( 'Disable application passwords', 'rsngeoblock' ), __( 'Turns off REST API passwords for external apps.', 'rsngeoblock' ) ),
				),
				__( 'Information & admin', 'rsngeoblock' ) => array(
					'h_user_enum'      => array( __( 'Block user enumeration', 'rsngeoblock' ), __( 'Stops ?author=1 lookups, the REST users list and the users sitemap for logged-out visitors.', 'rsngeoblock' ) ),
					'h_hide_version'   => array( __( 'Hide WordPress version', 'rsngeoblock' ), __( 'Removes the version from the page head and feeds.', 'rsngeoblock' ) ),
					'h_file_editor'    => array( __( 'Disable file editor', 'rsngeoblock' ), __( 'Removes the theme and plugin code editors from wp-admin.', 'rsngeoblock' ) ),
					'h_pingbacks'      => array( __( 'Disable pingbacks and trackbacks', 'rsngeoblock' ), __( 'Stops pingback spam and DDoS reflection.', 'rsngeoblock' ) ),
				),
				__( 'HTTP headers', 'rsngeoblock' )     => array(
					'h_headers'        => array( __( 'Security headers', 'rsngeoblock' ), __( 'X-Frame-Options, X-Content-Type-Options, Referrer-Policy and Permissions-Policy.', 'rsngeoblock' ) ),
					'h_hsts'           => array( __( 'HSTS (HTTPS only)', 'rsngeoblock' ), __( 'Browsers will refuse plain HTTP for one year. Only turn on when HTTPS works on the whole site.', 'rsngeoblock' ) ),
				),
			);
			foreach ( $rsngeoblock_groups as $rsngeoblock_group => $rsngeoblock_items ) :
				?>
				<fieldset class="rsngeoblock-hgroup">
					<legend><?php echo esc_html( $rsngeoblock_group ); ?></legend>
					<?php foreach ( $rsngeoblock_items as $rsngeoblock_key => $rsngeoblock_item ) : ?>
						<div class="rsngeoblock-hitem">
							<label class="rsngeoblock-switch"><input type="checkbox" name="<?php echo esc_attr( $rsngeoblock_key ); ?>" value="1"<?php checked( $s[ $rsngeoblock_key ] ); ?>><span aria-hidden="true"></span><?php echo esc_html( $rsngeoblock_item[0] ); ?></label>
							<span class="rsngeoblock-hint"><?php echo esc_html( $rsngeoblock_item[1] ); ?></span>
							<?php if ( 'h_limit_login' === $rsngeoblock_key ) : ?>
								<span class="rsngeoblock-inline rsngeoblock-hnums">
									<label><?php esc_html_e( 'Failed attempts', 'rsngeoblock' ); ?> <input type="number" name="h_login_max" min="2" max="50" value="<?php echo esc_attr( $s['h_login_max'] ); ?>"></label>
									<label><?php esc_html_e( 'Lockout minutes', 'rsngeoblock' ); ?> <input type="number" name="h_login_minutes" min="1" max="1440" value="<?php echo esc_attr( $s['h_login_minutes'] ); ?>"></label>
								</span>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</fieldset>
			<?php endforeach; ?>
		</section>

		<section id="rsngeoblock-logs" class="rsngeoblock-card">
			<h2><?php esc_html_e( 'Logs', 'rsngeoblock' ); ?></h2>
			<label class="rsngeoblock-switch"><input type="checkbox" name="log_enabled" value="1"<?php checked( $s['log_enabled'] ); ?>><span aria-hidden="true"></span><?php esc_html_e( 'Log blocked requests (kept 180 days)', 'rsngeoblock' ); ?></label>
			<?php $rsngeoblock_top = Log::top_countries(); ?>
			<?php if ( $rsngeoblock_top ) : ?>
				<h3><?php esc_html_e( 'Top blocked countries', 'rsngeoblock' ); ?></h3>
				<ul class="rsngeoblock-top">
					<?php foreach ( $rsngeoblock_top as $rsngeoblock_row ) : ?>
						<li><span data-country="<?php echo esc_attr( $rsngeoblock_row->country ); ?>"><?php echo esc_html( $rsngeoblock_row->country ? $rsngeoblock_row->country : '—' ); ?></span><strong><?php echo esc_html( number_format_i18n( $rsngeoblock_row->hits ) ); ?></strong></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php
			$rsngeoblock_total = Log::total();
			$rsngeoblock_pages = max( 1, (int) ceil( $rsngeoblock_total / 10 ) );
			$rsngeoblock_paged = isset( $_GET['logpage'] ) ? min( $rsngeoblock_pages, max( 1, absint( $_GET['logpage'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification -- read-only paging.
			$rsngeoblock_rows  = Log::recent( 10, ( $rsngeoblock_paged - 1 ) * 10 );
			?>
			<h3><?php esc_html_e( 'Recent blocks', 'rsngeoblock' ); ?>
				<a class="button button-small" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rsngeoblock_export' ), 'rsngeoblock_export' ) ); ?>"><?php esc_html_e( 'Export CSV', 'rsngeoblock' ); ?></a>
				<a class="button button-small rsngeoblock-danger" data-confirm href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rsngeoblock_clear_logs' ), 'rsngeoblock_clear_logs' ) ); ?>"><?php esc_html_e( 'Clear logs', 'rsngeoblock' ); ?></a>
			</h3>
			<?php if ( ! $rsngeoblock_rows ) : ?>
				<p class="rsngeoblock-muted"><?php esc_html_e( 'Nothing blocked yet.', 'rsngeoblock' ); ?></p>
			<?php else : ?>
				<div class="rsngeoblock-table-wrap">
					<table class="widefat striped">
						<thead><tr>
							<th scope="col"><?php esc_html_e( 'Time', 'rsngeoblock' ); ?></th>
							<th scope="col"><?php esc_html_e( 'IP', 'rsngeoblock' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Country', 'rsngeoblock' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Reason', 'rsngeoblock' ); ?></th>
							<th scope="col"><?php esc_html_e( 'URL', 'rsngeoblock' ); ?></th>
						</tr></thead>
						<tbody>
						<?php foreach ( $rsngeoblock_rows as $rsngeoblock_row ) : ?>
							<tr>
								<td><?php echo esc_html( get_date_from_gmt( $rsngeoblock_row->created, 'Y-m-d H:i' ) ); ?></td>
								<td class="rsngeoblock-mono"><?php echo esc_html( $rsngeoblock_row->ip ); ?></td>
								<td data-country="<?php echo esc_attr( $rsngeoblock_row->country ); ?>"><?php echo esc_html( $rsngeoblock_row->country ? $rsngeoblock_row->country : '—' ); ?></td>
								<td><?php echo esc_html( $rsngeoblock_row->reason ); ?></td>
								<td class="rsngeoblock-url"><?php echo esc_html( $rsngeoblock_row->url ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<nav class="rsngeoblock-pager" aria-label="<?php esc_attr_e( 'Log pages', 'rsngeoblock' ); ?>">
					<span class="rsngeoblock-muted">
						<?php /* translators: 1: first row, 2: last row, 3: total rows */ ?>
						<?php echo esc_html( sprintf( __( '%1$s–%2$s of %3$s', 'rsngeoblock' ), number_format_i18n( ( $rsngeoblock_paged - 1 ) * 10 + 1 ), number_format_i18n( ( $rsngeoblock_paged - 1 ) * 10 + count( $rsngeoblock_rows ) ), number_format_i18n( $rsngeoblock_total ) ) ); ?>
					</span>
					<span>
					<?php
					echo wp_kses_post(
						(string) paginate_links(
							array(
								'base'      => admin_url( 'admin.php?page=' . Admin::SLUG . '&logpage=%#%' ) . '#rsngeoblock-logs',
								'format'    => '',
								'current'   => $rsngeoblock_paged,
								'total'     => $rsngeoblock_pages,
								'mid_size'  => 1,
								'prev_text' => '‹',
								'next_text' => '›',
							)
						)
					);
					?>
					</span>
				</nav>
			<?php endif; ?>
		</section>

		<footer class="rsngeoblock-save">
			<button type="submit" class="button button-primary button-hero" id="rsngeoblock-submit"><?php esc_html_e( 'Save changes', 'rsngeoblock' ); ?></button>
			<span class="rsngeoblock-muted"><?php esc_html_e( 'Locked out? Add define( \'RSNGEOBLOCK_DISABLE\', true ); to wp-config.php.', 'rsngeoblock' ); ?></span>
		</footer>
	</form>
</div>
