<?php

declare(strict_types=1);

namespace Bring\Api\Exception;

/**
 * Bring answered with a success status but a body this library cannot read,
 * e.g. HTML from a proxy or truncated JSON. The raw body is not embedded in
 * the message (it may echo credentials); the previous exception, if any,
 * holds the parser error.
 */
final class UnexpectedResponseException extends \RuntimeException implements BringException
{
}
