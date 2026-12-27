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
 * Thrown by SettingsValidator; the message is shown to the merchant.
 */
final class InvalidSetting extends InvalidArgumentException {
}
