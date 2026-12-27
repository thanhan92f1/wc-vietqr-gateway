<?php
/**
 * Tests for the bank list.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WcVietQr\Banks;

/**
 * @covers \WcVietQr\Banks
 */
final class BanksTest extends TestCase {

	public function test_every_entry_is_well_formed_and_unique(): void {
		$banks = Banks::all();
		$this->assertGreaterThan( 40, count( $banks ) );

		$bins = array();
		foreach ( $banks as $bank ) {
			$this->assertMatchesRegularExpression( '/^[0-9]{6}$/D', $bank['bin'] );
			$this->assertNotSame( '', trim( $bank['short_name'] ) );
			$this->assertNotSame( '', trim( $bank['name'] ) );
			$this->assertTrue( mb_check_encoding( $bank['name'], 'UTF-8' ) );
			$this->assertArrayNotHasKey( $bank['bin'], $bins, "duplicate BIN {$bank['bin']}" );
			$bins[ $bank['bin'] ] = true;
		}
	}

	/**
	 * Spot checks against BINs printed on the banks' own VietQR codes.
	 *
	 * @dataProvider well_known
	 *
	 * @param string $bin        BIN.
	 * @param string $short_name Expected short name.
	 */
	public function test_well_known_banks( string $bin, string $short_name ): void {
		$bank = Banks::find( $bin );

		$this->assertNotNull( $bank );
		$this->assertSame( $short_name, $bank['short_name'] );
	}

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function well_known(): array {
		return array(
			'Vietcombank' => array( '970436', 'Vietcombank' ),
			'VietinBank'  => array( '970415', 'VietinBank' ),
			'BIDV'        => array( '970418', 'BIDV' ),
			'Agribank'    => array( '970405', 'Agribank' ),
			'Techcombank' => array( '970407', 'Techcombank' ),
			'ACB'         => array( '970416', 'ACB' ),
			'MBBank'      => array( '970422', 'MBBank' ),
		);
	}

	public function test_unknown_bin(): void {
		$this->assertNull( Banks::find( '000000' ) );
	}
}
