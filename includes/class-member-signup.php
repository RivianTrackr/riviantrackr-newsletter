<?php
declare(strict_types=1);

namespace RivianTrackr\Newsletter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The newsletter at account signup (riviantrackr-passkeys):
 *
 * - An unticked "Send me RivianTrackr Weekly" box on the join form. Ticking
 *   it subscribes the member once they confirm their address from the
 *   signup email, so the click on that link is the double opt-in.
 * - Members who left it unticked get a one-tap Subscribe on the passkey
 *   setup screen, the first page they see after confirming. Shown once.
 *
 * Does nothing when the passkeys plugin is inactive.
 */
final class MemberSignup {

	public const FIELD        = 'rtnl_optin';
	public const WELCOME_META = 'rtnl_welcome';

	public function __construct( private Settings $settings, private Subscriptions $subscriptions ) {}

	public function register_hooks(): void {
		add_action( 'riviantrackr_passkeys_signup_fields', [ $this, 'checkbox' ], 10, 2 );
		add_action( 'riviantrackr_passkeys_signup_verified', [ $this, 'verified' ], 10, 2 );
		add_action( 'riviantrackr_passkeys_setup_after', [ $this, 'welcome' ], 10, 2 );
	}

	private function ready(): bool {
		return [] === $this->settings->missing_for_signup();
	}

	/**
	 * The checkbox inside the join form. Never ticked by default.
	 *
	 * @param string $id    Form id prefix.
	 * @param bool   $light Light theme (unused).
	 */
	public function checkbox( $id = '', $light = false ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Action signature.
		if ( ! $this->ready() ) {
			return;
		}
		$name = (string) $this->settings->get( 'name' );
		?>
		<label class="rtpk-signup__check">
			<input type="checkbox" name="<?php echo esc_attr( self::FIELD ); ?>" value="1" data-rtpk-extra>
			<span>
				<?php
				/* translators: %s: newsletter name */
				printf( esc_html__( 'Send me %s', 'riviantrackr-newsletter' ), esc_html( $name ) );
				?>
				<span class="rtpk-signup__check-note"><?php esc_html_e( 'The week’s Rivian news in one email every Friday. Unsubscribe any time.', 'riviantrackr-newsletter' ); ?></span>
			</span>
		</label>
		<?php
	}

	/**
	 * The member clicked their signup link: the account exists and the
	 * address is confirmed.
	 *
	 * @param \WP_User            $user New member.
	 * @param array<string,mixed> $row  The pending signup, with `extras`.
	 */
	public function verified( $user, $row = [] ): void {
		if ( ! $user instanceof \WP_User || ! $this->ready() ) {
			return;
		}
		if ( self::opted_in( is_array( $row ) ? $row : [] ) ) {
			$done = $this->subscriptions->subscribe( $user->user_email, 'signup', $user->ID, Subscriptions::client_ip() );
			if ( true === $done ) {
				return;
			}
		}
		update_user_meta( $user->ID, self::WELCOME_META, time() );
	}

	/**
	 * Whether the join form's box was ticked. Pure, for tests.
	 *
	 * @param array<string,mixed> $row Pending signup row.
	 */
	public static function opted_in( array $row ): bool {
		$extras = $row['extras'] ?? [];
		return is_array( $extras ) && '1' === (string) ( $extras[ self::FIELD ] ?? '' );
	}

	/**
	 * One-tap Subscribe under the passkey setup card, for a new member who
	 * didn't tick the box and isn't on the list. Shown once.
	 *
	 * @param \WP_User $user  The member.
	 * @param bool     $light Light theme (unused).
	 */
	public function welcome( $user, $light = false ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Action signature.
		if ( ! $user instanceof \WP_User || '' === (string) get_user_meta( $user->ID, self::WELCOME_META, true ) ) {
			return;
		}
		delete_user_meta( $user->ID, self::WELCOME_META );
		// Only when Brevo says they're not on the list: an error or a
		// subscription from somewhere else means no prompt.
		if ( ! $this->ready() || false !== $this->subscriptions->is_subscribed_cached( $user ) ) {
			return;
		}

		SignupForm::enqueue();
		$name = (string) $this->settings->get( 'name' );
		?>
		<div class="rtnl-signup rtnl-signup--tab rtnl-welcome" data-rtnl-signup>
			<div class="rtnl-welcome__text">
				<p class="rtnl-welcome__title"><?php echo esc_html( $name ); ?></p>
				<p class="rtnl-welcome__desc"><?php esc_html_e( 'The week’s Rivian news and software updates in one email every Friday morning.', 'riviantrackr-newsletter' ); ?></p>
			</div>
			<div class="rtnl-signup__member rtnl-welcome__action" data-rtnl-member data-subscribed="0">
				<button type="button" class="rtnl-btn rtnl-btn--secondary" data-rtnl-toggle data-rtnl-state="0" data-rtnl-source="welcome"><?php esc_html_e( 'Subscribe', 'riviantrackr-newsletter' ); ?></button>
			</div>
			<p class="rtnl-signup__msg" data-rtnl-msg role="status" aria-live="polite" hidden></p>
			<template data-rtnl-text="accepted"><?php esc_html_e( 'You’re subscribed. Look for it on Friday morning.', 'riviantrackr-newsletter' ); ?></template>
		</div>
		<?php
	}
}
