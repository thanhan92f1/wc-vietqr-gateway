<?php
/**
 * Tests for settings validation.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WcVietQr\VietQr\InvalidSetting;
use WcVietQr\VietQr\SettingsValidator;
use WcVietQr\VietQr\TransferContent;

/**
 * @covers \WcVietQr\VietQr\SettingsValidator
 */
final class SettingsValidatorTest extends TestCase {

	public function test_bin(): void {
		$this->assertSame( '970436', SettingsValidator::bin( ' 970436 ' ) );
	}

	/**
	 * @dataProvider invalid_bins
	 *
	 * @param string $bin Invalid BIN.
	 */
	public function test_bin_rejects( string $bin ): void {
		$this->expectException( InvalidSetting::class );
		$this->expectExceptionCode( InvalidSetting::BIN );
		SettingsValidator::bin( $bin );
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function invalid_bins(): array {
		return array(
			'empty'   => array( '' ),
			'short'   => array( '97043' ),
			'long'    => array( '9704361' ),
			'letters' => array( 'VCB' ),
		);
	}

	/**
	 * @dataProvider account_numbers
	 *
	 * @param string $typed    What the merchant typed.
	 * @param string $expected Normalised value.
	 */
	public function test_account_number_normalisation( string $typed, string $expected ): void {
		$this->assertSame( $expected, SettingsValidator::account_number( $typed ) );
	}

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function account_numbers(): array {
		return array(
			'plain'        => array( '0011001234567', '0011001234567' ),
			'spaces'       => array( ' 0011 0012 34567 ', '0011001234567' ),
			'dashes, dots' => array( '0011-001.234-567', '0011001234567' ),
			'alias'        => array( 'SHOPNAME88', 'SHOPNAME88' ),
		);
	}

	/**
	 * @dataProvider invalid_account_numbers
	 *
	 * @param string $account Invalid account number.
	 */
	public function test_account_number_rejects( string $account ): void {
		$this->expectException( InvalidSetting::class );
		SettingsValidator::account_number( $account );
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function invalid_account_numbers(): array {
		return array(
			'empty'      => array( '   ' ),
			'too long'   => array( str_repeat( '1', 20 ) ),
			'symbols'    => array( '0011/0012' ),
			'diacritics' => array( 'TÀIKHOẢN' ),
		);
	}

	public function test_account_name_keeps_diacritics_and_collapses_spaces(): void {
		$this->assertSame( 'NGUYỄN VĂN A', SettingsValidator::account_name( "  NGUYỄN   VĂN\tA " ) );
	}

	public function test_account_name_is_required(): void {
		$this->expectException( InvalidSetting::class );
		SettingsValidator::account_name( " \n " );
	}

	public function test_account_name_length_limit(): void {
		$this->assertSame( str_repeat( 'Ă', 100 ), SettingsValidator::account_name( str_repeat( 'Ă', 100 ) ) );

		$this->expectException( InvalidSetting::class );
		SettingsValidator::account_name( str_repeat( 'Ă', 101 ) );
	}

	public function test_empty_template_means_the_default(): void {
		$this->assertSame( TransferContent::DEFAULT_TEMPLATE, SettingsValidator::transfer_template( '  ' ) );
	}

	/**
	 * @dataProvider valid_templates
	 *
	 * @param string $template Template as typed.
	 * @param string $expected Stored template.
	 */
	public function test_valid_templates( string $template, string $expected ): void {
		$this->assertSame( $expected, SettingsValidator::transfer_template( $template ) );
	}

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function valid_templates(): array {
		return array(
			'default'          => array( 'DH{order_number}', 'DH{order_number}' ),
			'order id'         => array( 'Order {order_id}', 'Order {order_id}' ),
			'vietnamese'       => array( 'Thanh toán {order_number}', 'Thanh toán {order_number}' ),
			'collapsed spaces' => array( ' DH   {order_number} ', 'DH {order_number}' ),
			'exactly 25 chars' => array( 'ABCDEFGHIJKLMNO{order_id}', 'ABCDEFGHIJKLMNO{order_id}' ),
		);
	}

	/**
	 * @dataProvider invalid_templates
	 *
	 * @param string $template Invalid template.
	 */
	public function test_invalid_templates( string $template ): void {
		$this->expectException( InvalidSetting::class );
		SettingsValidator::transfer_template( $template );
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function invalid_templates(): array {
		return array(
			'no placeholder'    => array( 'Payment' ),
			'misspelled'        => array( 'DH{order}' ),
			'punctuation'       => array( 'DH-{order_number}' ),
			'hash sign'         => array( '#{order_number}' ),
			'26 chars at worst' => array( 'ABCDEFGHIJKLMNOP{order_id}' ),
			'two placeholders'  => array( 'Shop payment {order_number} {order_id}' ),
		);
	}
}
