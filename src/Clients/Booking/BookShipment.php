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

namespace Crakter\BringApi\Clients\Booking;

use Crakter\BringApi\Clients\Base;
use Crakter\BringApi\Clients\ClientsInterface;
use Crakter\BringApi\DefaultData\ClientUrls;
use Crakter\BringApi\DefaultData\HttpMethods;
use Crakter\BringApi\Exception\ApiEntityNotCorrectException;
use Crakter\BringApi\Exception\BringClientException;

/**
 * BringApi BookShipment
 *
 * A Client to send request to Bring API book shipment endpoint
 *
 * Quick setup: <code>$bookShipment = new BookShipment();</code>
 *
 * @author Martin Madsen <crakter@gmail.com>
 */
class BookShipment extends Base implements ClientsInterface
{
    /**
     * @var string $clientUrl    The clients url
     */
    protected string $clientUrl = ClientUrls::BOOKING_BOOK_SHIPMENTS;

    /**
     * @var string $httpMethod  The Method for HTTP
     */
    protected string $httpMethod = HttpMethods::POST;

    /**
     * {@inheritdoc}
     */
    public function processClientUrlVariables(): ClientsInterface
    {
        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public function checkErrors(): ClientsInterface
    {
        $checkIfNotError = $this->isJson($this->toJson());

        if ($checkIfNotError === false) {
            throw new BringClientException($this->toJson());
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     * @throws ApiEntityNotCorrectException
     */
    public function processEntity(): ClientsInterface
    {
        try {
            $this->getApiEntity();
        } catch (\Throwable) {
            throw new ApiEntityNotCorrectException('Api Entity needs to be set.');
        }
        // The body flag is no longer honoured by Bring; send the header instead.
        $this->setOptionsJson($this->moveTestIndicatorToHeader($this->getApiEntity()->toArray()));

        return $this;
    }
}
