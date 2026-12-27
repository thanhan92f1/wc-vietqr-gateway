<?php
/**
 * Exception for rejected gateway settings.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\VietQr;

use InvalidArgumentException;

/**
 * Thrown by SettingsValidator. The code (one of the constants) lets the
 * gateway show a translated message; the English message is the fallback.
 */
final class InvalidSetting extends InvalidArgumentException {

	public const BIN                   = 1;
	public const ACCOUNT_NUMBER_EMPTY  = 2;
	public const ACCOUNT_NUMBER_FORMAT = 3;
	public const ACCOUNT_NAME_EMPTY    = 4;
	public const ACCOUNT_NAME_LENGTH   = 5;
	public const TEMPLATE_PLACEHOLDER  = 6;
	public const TEMPLATE_CHARACTERS   = 7;
	public const TEMPLATE_LENGTH       = 8;
}
