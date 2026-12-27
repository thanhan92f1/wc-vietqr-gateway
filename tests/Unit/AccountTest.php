<?php
/**
 * Tests for the account value object.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WcVietQr\Account;

/**
 * @covers \WcVietQr\Account
 */
final class AccountTest extends TestCase {

	public function test_from_complete_settings(): void {
		$account = Account::from_settings(
			array(
				'bank_bin'       => '970436',
				'account_number' => '0011 0012 34567',
				'account_name'   => ' NGUYEN VAN A ',
			)
		);

		$this->assertNotNull( $account );
		$this->assertSame( '970436', $account->bin );
		$this->assertSame( '0011001234567', $account->number );
		$this->assertSame( 'NGUYEN VAN A', $account->name );
		$this->assertSame( 'Vietcombank', $account->bank_name() );
	}

	/**
	 * @dataProvider incomplete
	 *
	 * @param array<string, mixed> $settings Settings.
	 */
	public function test_incomplete_settings_give_no_account( array $settings ): void {
		$this->assertNull( Account::from_settings( $settings ) );
	}

	/**
	 * @return array<string, array{0: array<string, mixed>}>
	 */
	public static function incomplete(): array {
		$complete = array(
			'bank_bin'       => '970436',
			'account_number' => '0011001234567',
			'account_name'   => 'NGUYEN VAN A',
		);

		return array(
			'nothing'           => array( array() ),
			'no bank'           => array( array_merge( $complete, array( 'bank_bin' => '' ) ) ),
			'no account number' => array( array_merge( $complete, array( 'account_number' => '' ) ) ),
			'no holder'         => array( array_merge( $complete, array( 'account_name' => '' ) ) ),
			'array value'       => array( array_merge( $complete, array( 'account_number' => array( '1' ) ) ) ),
		);
	}

	public function test_unknown_bank_is_shown_by_bin(): void {
		$this->assertSame( '123456', ( new Account( '123456', '1', 'A' ) )->bank_name() );
	}
}
