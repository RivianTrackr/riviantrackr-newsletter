<?php
declare(strict_types=1);

namespace RivianTrackr\Newsletter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends a `newsletter_signup` event to Google Analytics when someone
 * subscribes.
 *
 * Every subscription runs on the subscriber's own request (signup form
 * confirm link, invite link, account switch, join form, welcome prompt),
 * so Subscriptions::subscribe() leaves a short-lived cookie naming where it
 * came from. A small footer script on every front-end page reads it, sends
 * the event through Site Kit's `gtag` and clears it. Cached pages work
 * because the cookie is read in the browser. Pages that already show the
 * signup box send it at once through `window.rtnlGaFlush`; the rest send it
 * on the next page view (the join form, for example, confirms on
 * wp-login.php, where Site Kit doesn't load).
 */
final class Analytics {

	public const COOKIE = 'rtnl_ga';
	public const EVENT  = 'newsletter_signup';

	public function register_hooks(): void {
		add_action( 'wp_footer', [ $this, 'script' ], 100 );
	}

	/**
	 * Source as stored in the cookie: lowercase letters, digits, - and _,
	 * at most 20 characters, `form` when nothing is left.
	 */
	public static function clean_source( string $source ): string {
		$clean = substr( (string) preg_replace( '/[^a-z0-9_-]/', '', strtolower( $source ) ), 0, 20 );
		return '' === $clean ? 'form' : $clean;
	}

	/**
	 * Leave the cookie for this visitor's next page.
	 */
	public static function queue( string $source ): void {
		if ( headers_sent() ) {
			return;
		}
		setcookie(
			self::COOKIE,
			self::clean_source( $source ),
			[
				'expires'  => time() + DAY_IN_SECONDS,
				'path'     => '/',
				'secure'   => is_ssl(),
				'httponly' => false,
				'samesite' => 'Lax',
			]
		);
	}

	public function script(): void {
		if ( is_admin() ) {
			return;
		}
		$js = "(function(){function f(){var m=document.cookie.match(/(?:^|; )" . self::COOKIE . "=([^;]*)/);if(!m){return;}document.cookie='" . self::COOKIE . "=; Max-Age=0; path=/; SameSite=Lax'+(location.protocol==='https:'?'; Secure':'');if(typeof window.gtag==='function'){window.gtag('event','" . self::EVENT . "',{method:decodeURIComponent(m[1])});}}window.rtnlGaFlush=f;f();})();";
		echo "<script>" . $js . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed string built from class constants.
	}
}
