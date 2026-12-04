<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint;

/**
 * Marks an endpoint that Bring rejects without the X-Bring-Client-URL header
 * (Booking answers 400 "Client URL must be set"). The transports fail fast
 * with a clear message instead of sending such a request without it.
 */
interface RequiresClientUrl
{
}
