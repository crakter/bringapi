<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * Shared base of the Event Cast endpoints. Bring's OpenAPI document gives
 * the server as http://api.bring.com; the library always uses https.
 *
 * @template TResponse
 * @extends AbstractJsonEndpoint<TResponse>
 */
abstract class AbstractEventCastEndpoint extends AbstractJsonEndpoint
{
    public const BASE_URL = 'https://api.bring.com';

    abstract protected function path(): string;

    #[\Override]
    protected function baseUri(): string
    {
        return self::BASE_URL . $this->path();
    }

    /** A webhook subscription id, checked and encoded for use in a path. */
    protected static function idSegment(string $id): string
    {
        if (trim($id) === '') {
            throw new InvalidArgumentException('Event Cast: webhookSubscriptionId must not be empty.');
        }

        return rawurlencode($id);
    }
}
