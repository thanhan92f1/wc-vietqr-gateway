<?php
/**
 * Tests for transfer content rendering.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WcVietQr\VietQr\Payload;
use WcVietQr\VietQr\TransferContent;

/**
 * @covers \WcVietQr\VietQr\TransferContent
 */
final class TransferContentTest extends TestCase {

	public function test_default_template(): void {
		$this->assertSame( 'DH1042', TransferContent::render( TransferContent::DEFAULT_TEMPLATE, '1042', 1042 ) );
	}

	public function test_both_placeholders(): void {
		$this->assertSame( 'Shop A 2024 77', TransferContent::render( 'Shop A {order_number} {order_id}', '2024', 77 ) );
	}

	public function test_template_text_is_transliterated(): void {
		$this->assertSame( 'Thanh toan don 15', TransferContent::render( 'Thanh toán đơn {order_number}', '15', 15 ) );
	}

	public function test_order_number_prefixes_are_reduced_to_letters_and_digits(): void {
		$this->assertSame( 'DHWC20241042', TransferContent::render( 'DH{order_number}', '#WC-2024/1042', 9 ) );
	}

	public function test_too_long_content_falls_back_to_the_order_number(): void {
		$this->assertSame( 'ABCDEFGHIJKLMNOPQRS', TransferContent::render( 'Payment for {order_number}', 'ABCDEFGHIJKLMNOPQRS', 1 ) );
	}

	public function test_extremely_long_order_numbers_are_truncated(): void {
		$content = TransferContent::render( '{order_number}', str_repeat( '7', 40 ), 1 );

		$this->assertSame( str_repeat( '7', 25 ), $content );
	}

	public function test_empty_result_falls_back_to_the_order_id(): void {
		$this->assertSame( '31', TransferContent::render( '{order_number}', '###', 31 ) );
	}

	public function test_result_is_always_a_valid_purpose(): void {
		$inputs = array( 'Đơn #1', "tab\there", '   ', 'Ελληνικά 5', str_repeat( 'Ạ', 30 ) );
		foreach ( $inputs as $order_number ) {
			$content = TransferContent::render( 'DH {order_number}', $order_number, 123 );

			$this->assertMatchesRegularExpression( '/^[A-Za-z0-9]+( [A-Za-z0-9]+)*$/D', $content );
			$this->assertLessThanOrEqual( 25, strlen( $content ) );
			// Must be accepted by the payload encoder as ID 62-08.
			$this->assertSame( $content, ( new Payload( '970436', '1', 1, $content ) )->purpose );
		}
	}

	public function test_transliterates_every_vietnamese_letter(): void {
		$lower = 'àáảãạăằắẳẵặâầấẩẫậđèéẻẽẹêềếểễệìíỉĩịòóỏõọôồốổỗộơờớởỡợùúủũụưừứửữựỳýỷỹỵ';
		$upper = mb_strtoupper( $lower, 'UTF-8' );

		$expected = str_repeat( 'a', 17 ) . 'd' . str_repeat( 'e', 11 ) . str_repeat( 'i', 5 ) . str_repeat( 'o', 17 ) . str_repeat( 'u', 11 ) . str_repeat( 'y', 5 );

		$this->assertSame( $expected, TransferContent::transliterate( $lower ) );
		$this->assertSame( strtoupper( $expected ), TransferContent::transliterate( $upper ) );
	}

	public function test_decomposed_diacritics_are_removed(): void {
		// "Việt" typed as V, i, e + combining circumflex + combining dot below, t.
		$this->assertSame( 'Viet', TransferContent::transliterate( "Vie\u{0302}\u{0323}t" ) );
	}

	public function test_sanitize_collapses_whitespace_and_strips_symbols(): void {
		$this->assertSame( 'Don hang 12', TransferContent::sanitize( "  Đơn  hàng:\t#12!  " ) );
	}
}
