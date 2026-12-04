<?php

declare(strict_types=1);

/*
 * This file is part of the BringApi package.
 *
 * (c) Martin Madsen <crakter@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Crakter\BringApi\Clients\Tracking;

use Crakter\BringApi\Clients\Base;
use Crakter\BringApi\Clients\ClientsInterface;
use Crakter\BringApi\DefaultData\ClientUrls;
use Crakter\BringApi\DefaultData\HttpMethods;
use Crakter\BringApi\Exception\ApiEntityNotCorrectException;
use Crakter\BringApi\Exception\BringClientException;

/**
 * BringApi TrackingEndpoint
 *
 * A Client to send request to the Bring Tracking API
 * (GET https://api.bring.com/tracking/api/v2/tracking.{json|xml}).
 * Requires an Authorization module (Mybring API key and login).
 *
 * Quick setup: <code>$tracking = new TrackingEndpoint($trackingEntity, $authorization);</code>
 *
 * @author Martin Madsen <crakter@gmail.com>
 */
class TrackingEndpoint extends Base implements ClientsInterface
{
    /**
     * @var string $clientUrl    The clients url
     */
    protected string $clientUrl = ClientUrls::TRACKING_LOGGED_IN;

    /**
     * @var string $alternativeAuthorizedUrl    The alternative clients url if logged in
     */
    protected string $alternativeAuthorizedUrl = ClientUrls::TRACKING_LOGGED_IN;

    /**
     * @var string $httpMethod  The Method for HTTP
     */
    protected string $httpMethod = HttpMethods::GET;

    /**
     * Gets the last position of the goods, only for tracking number - not for reference as it can have multiple outputs.
     * Returns an empty array when the package has no events yet.
     *
     * @throws BringClientException when Bring answered with an error entry (e.g. 404 "No shipments found")
     * @example
     * @see Base::toArray()
     */
    public function getLastPosition(): array
    {
        $consignment = $this->toArray()['consignmentSet'][0] ?? null;
        if (!is_array($consignment)) {
            throw new BringClientException('Tracking response contains no consignment.');
        }
        // Bring reports lookup failures in-band, with HTTP 200:
        // {"consignmentSet":[{"error":{"code":404,"message":"No shipments found"}}]}
        if (isset($consignment['error']) && is_array($consignment['error'])) {
            throw new BringClientException(sprintf(
                'Bring Tracking API error %s: %s',
                (string) ($consignment['error']['code'] ?? ''),
                (string) ($consignment['error']['message'] ?? 'unknown error'),
            ));
        }
        $event = $consignment['packageSet'][0]['eventSet'][0] ?? [];

        // No events registered yet.
        return is_array($event) ? $event : [];
    }

    /**
     * {@inheritdoc}
     *
     * Bring rejects unauthenticated Tracking API requests since 13 May 2024
     * ("Tracking API - Deprecation of Unauthenticated requests"), so fail
     * fast with a clear message instead of sending a request that can only
     * come back as HTTP 401.
     *
     * @throws BringClientException when no API key / Mybring login is set
     */
    public function send()
    {
        if ($this->authorizationModule === null || !$this->authorizationModule->hasAuthorization()) {
            throw new BringClientException(
                'The Bring Tracking API requires authentication since 13 May 2024. '
                . 'Pass an Authorization module with your Mybring API key and login (client id) to TrackingEndpoint.',
            );
        }

        return parent::send();
    }

    /**
     * {@inheritdoc}
     */
    public function processClientUrlVariables(): ClientsInterface
    {
        $this->setClientUrlVariables($this->getEndPoint());

        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public function checkErrors(): ClientsInterface
    {
        $this->toArray();

        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public function processEntity(): ClientsInterface
    {
        try {
            $this->getApiEntity();
        } catch (\Throwable) {
            throw new ApiEntityNotCorrectException('Api Entity needs to be set.');
        }
        $this->setOptionsQuery($this->apiEntity->toArray());

        return $this;
    }
}
