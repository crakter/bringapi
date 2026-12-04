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

/**
 * BringApi SignatureTracking
 *
 * A Client to fetch the recipient signature image linked from a tracking
 * response (eventSet[].recipientSignature.linkToImage). Requires an
 * Authorization module; only the sender or recipient can see signatures.
 *
 * Quick setup: <code>$signatureTracking = new SignatureTracking();</code>
 *
 * @author Martin Madsen <crakter@gmail.com>
 */
class SignatureTracking extends Base implements ClientsInterface
{
    /**
     * @var string $clientUrl    The clients url
     */
    protected string $clientUrl = ClientUrls::TRACKING_SIGNATURE;

    /**
     * @var string $httpMethod  The Method for HTTP
     */
    protected string $httpMethod = HttpMethods::GET;

    /**
     * @var string $signatureLink   The link to the signature
     */
    protected string $signatureLink;

    /**
     * Gets the SignatureLink for clientUrl
     * @example api/parcel-hub/signature?consignmentItemNumber=TESTPACKAGEDELIVERED&imageName=imageName
     */
    public function getSignatureLink(): string
    {
        return $this->signatureLink;
    }

    /**
     * Sets the signatureLink for clientUrl
     * @example api/parcel-hub/signature?consignmentItemNumber=TESTPACKAGEDELIVERED&imageName=imageName
     * @return ClientsInterface All clients must implement ClientsInterface
     */
    public function setSignatureLink(string $signatureLink): ClientsInterface
    {
        $this->signatureLink = $signatureLink;

        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public function processClientUrlVariables(): ClientsInterface
    {
        $this->setClientUrlVariables($this->getSignatureLink());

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
        return $this;
    }
}
