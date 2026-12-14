<?php
declare(strict_types=1);

namespace RivianTrackr\Newsletter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts the newsletter on the passkeys plugin's account page
 * ([riviantrackr_account]): a switch on its Notifications tab (passkeys
 * 1.16.0 and later, riviantrackr_passkeys_notifications filter), or a
 * Newsletter tab on older versions (riviantrackr_passkeys_account_tabs).
 * Does nothing when that plugin is inactive.
 */
final class AccountTab {

	public function __construct( private Settings $settings, private SignupForm $form, private Subscriptions $subscriptions ) {}

	public function register_hooks(): void {
		add_filter( 'riviantrackr_passkeys_account_tabs', [ $this, 'add_tab' ], 20, 2 );
		add_filter( 'riviantrackr_passkeys_notifications', [ $this, 'add_notification' ], 10, 2 );
	}

	/**
	 * Whether the passkeys plugin has a Notifications tab.
	 */
	public static function has_notifications_tab(): bool {
		return class_exists( '\\RivianTrackr\\Passkeys\\Notifications' );
	}

	/**
	 * The RivianTrackr Weekly switch on the Notifications tab.
	 *
	 * @param array<int,array<string,mixed>> $items Notification items.
	 * @param \WP_User|null                  $user  The member.
	 * @return array<int,array<string,mixed>>
	 */
	public function add_notification( $items, $user = null ): array {
		$items = is_array( $items ) ? $items : [];
		if ( ! $user instanceof \WP_User || (int) $this->settings->get( 'list_id' ) <= 0 ) {
			return $items;
		}
		$status  = $this->subscriptions->is_subscribed( $user->user_email );
		$items[] = [
			'id'    => 'newsletter',
			'label' => (string) $this->settings->get( 'name' ),
			'desc'  => __( 'The week’s news, software updates and stories, every Friday morning.', 'riviantrackr-newsletter' ),
			'on'    => true === $status,
			'error' => is_wp_error( $status ) ? __( 'We couldn’t check your subscription right now. Please try again later.', 'riviantrackr-newsletter' ) : '',
			'set'   => [ $this, 'set' ],
			'order' => 10,
		];
		return $items;
	}

	/**
	 * Subscribe or unsubscribe a member from the Notifications tab.
	 */
	public function set( int $user_id, bool $on ): bool|\WP_Error {
		$user = get_user_by( 'id', $user_id );
		if ( ! $user instanceof \WP_User ) {
			return new \WP_Error( 'rtnl_user', __( 'Sign in first.', 'riviantrackr-newsletter' ), [ 'status' => 403 ] );
		}
		$ip = Subscriptions::client_ip();
		return $on
			? $this->subscriptions->subscribe( $user->user_email, 'account', $user->ID, $ip )
			: $this->subscriptions->unsubscribe( $user->user_email, 'account', $user->ID, $ip );
	}

	/**
	 * @param array<int,array<string,mixed>> $tabs Tabs in display order.
	 * @param \WP_User|null                  $user The member.
	 * @return array<int,array<string,mixed>>
	 */
	public function add_tab( $tabs, $user = null ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Filter signature.
		$tabs = is_array( $tabs ) ? $tabs : [];
		if ( (int) $this->settings->get( 'list_id' ) <= 0 || self::has_notifications_tab() ) {
			return $tabs;
		}
		$tab = [
			'id'     => 'newsletter',
			'label'  => __( 'Newsletter', 'riviantrackr-newsletter' ),
			'icon'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>',
			'render' => [ $this, 'render' ],
		];
		return self::insert_before( $tabs, $tab, 'data' );
	}

	/**
	 * Put the tab before `$before` (Your data), or at the end.
	 *
	 * @param array<int,array<string,mixed>> $tabs Tabs.
	 * @param array<string,mixed>            $tab  New tab.
	 * @return array<int,array<string,mixed>>
	 */
	public static function insert_before( array $tabs, array $tab, string $before ): array {
		foreach ( array_values( $tabs ) as $i => $existing ) {
			if ( ( $existing['id'] ?? '' ) === $before ) {
				array_splice( $tabs, $i, 0, [ $tab ] );
				return array_values( $tabs );
			}
		}
		$tabs[] = $tab;
		return array_values( $tabs );
	}

	/**
	 * @param \WP_User            $user    The member.
	 * @param array<string,mixed> $context Account page context.
	 */
	public function render( \WP_User $user, array $context = [] ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Tab renderer signature.
		SignupForm::enqueue();
		$name = (string) $this->settings->get( 'name' );
		ob_start();
		?>
		<h3 class="rtpk-account__title"><?php esc_html_e( 'Newsletter', 'riviantrackr-newsletter' ); ?></h3>
		<p class="rtpk-account__desc">
			<?php
			/* translators: %s: newsletter name */
			printf( esc_html__( '%s lands every Friday morning with the week’s news, software updates and our latest stories.', 'riviantrackr-newsletter' ), esc_html( $name ) );
			?>
		</p>
		<div class="rtpk-account__block rtpk-account__card rtnl-signup rtnl-signup--tab" data-rtnl-signup>
			<?php echo $this->form->member_panel( $user ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
			<p class="rtnl-signup__msg" data-rtnl-msg role="status" aria-live="polite" hidden></p>
			<template data-rtnl-text="accepted"><?php esc_html_e( 'You’re subscribed. Look for it on Friday morning.', 'riviantrackr-newsletter' ); ?></template>
			<template data-rtnl-text="unsubscribed"><?php esc_html_e( 'You’re unsubscribed. No more Friday emails.', 'riviantrackr-newsletter' ); ?></template>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
