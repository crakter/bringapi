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

namespace Crakter\BringApi\Clients\ShippingGuide;

use Crakter\BringApi\Clients\Base;
use Crakter\BringApi\Clients\ClientsInterface;
use Crakter\BringApi\DefaultData\ClientUrls;
use Crakter\BringApi\DefaultData\HttpMethods;
use Crakter\BringApi\Exception\ApiEntityNotCorrectException;
use Crakter\BringApi\Exception\BringClientException;

/**
 * BringApi ShipmentDeliveryTime
 *
 * A Client to send request to the (legacy) Bring Shipping Guide GET endpoints
 *
 * Quick setup: <code>$shipmentDeliveryTime = new ShipmentDeliveryTime();</code>
 *
 * @author Martin Madsen <crakter@gmail.com>
 * @deprecated The GET endpoint it uses is no longer documented by Bring; only
 *             POST https://api.bring.com/shippingguide/api/v2/products is.
 *             Use Bring\Api\ApiClient::shippingGuide() (ShippingGuideApi).
 */
class ShipmentDeliveryTime extends Base implements ClientsInterface
{
    /**
     * @var string $clientUrl    The clients url
     */
    protected string $clientUrl = ClientUrls::SHIPPINGGUIDE_SHIPMENT_DELIVERY_TIME;

    /**
     * @var string $httpMethod  The Method for HTTP
     */
    protected string $httpMethod = HttpMethods::GET;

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
        $checkIfNotError = $this->isJson($this->toJson());

        if ($checkIfNotError === false) {
            throw new BringClientException($this->toJson());
        }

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
