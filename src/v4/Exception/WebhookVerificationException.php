<?php

declare(strict_types=1);

namespace Bring\Api\Exception;

/**
 * A request to your Event Cast webhook URL did not carry the secret header
 * you registered the webhook with; treat it as not coming from Bring.
 */
final class WebhookVerificationException extends \RuntimeException implements BringException
{
}
