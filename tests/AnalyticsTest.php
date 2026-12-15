<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use RivianTrackr\Newsletter\Analytics;

final class AnalyticsTest extends TestCase {

	public function test_clean_source_keeps_known_sources(): void {
		foreach ( [ 'page', 'sidebar', 'box', 'invite', 'account', 'welcome', 'signup' ] as $source ) {
			$this->assertSame( $source, Analytics::clean_source( $source ) );
		}
	}

	public function test_clean_source_strips_cookie_unsafe_characters(): void {
		$this->assertSame( 'sidebar', Analytics::clean_source( 'Side bar;=' ) );
		$this->assertSame( 'form', Analytics::clean_source( '' ) );
		$this->assertSame( 'form', Analytics::clean_source( '<>;' ) );
		$this->assertSame( 20, strlen( Analytics::clean_source( str_repeat( 'a', 40 ) ) ) );
	}
}
