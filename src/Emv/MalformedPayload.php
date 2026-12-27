<?php
/**
 * Exception for payloads that cannot be encoded or decoded.
 *
 * @package WcVietQr
 */

declare(strict_types=1);

namespace WcVietQr\Emv;

use InvalidArgumentException;

/**
 * Thrown when a data object or a payload breaks the EMVCo/VietQR rules.
 */
final class MalformedPayload extends InvalidArgumentException {
}
