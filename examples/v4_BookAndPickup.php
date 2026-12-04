<?php

declare(strict_types=1);

/*
 * Bring API v4 — Book a shipment + order a pickup (TEST mode)
 *
 * Always runs with Bring's X-Bring-Test-Indicator header; no real labels
 * or pickups are created.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Dto\Address;
use Bring\Api\Dto\Contact;
use Bring\Api\Dto\Dimensions;
use Bring\Api\Dto\Package;
use Bring\Api\Endpoint\Booking\BookingProduct;
use Bring\Api\Endpoint\Booking\BookingRequest;
use Bring\Api\Endpoint\Booking\Consignment;
use Bring\Api\Endpoint\Pickup\PickupAddress;
use Bring\Api\Endpoint\Pickup\PickupApi;
use Bring\Api\Endpoint\Pickup\PickupDetails;
use Bring\Api\Endpoint\Pickup\PickupOrderRequest;
use Bring\Api\Endpoint\Pickup\PickupPackages;
use Bring\Api\Endpoint\Pickup\PickupService;
use Bring\Api\Enum\Country;
use Bring\Api\Enum\Product;
use Bring\Api\Exception\BringException;

$bring = ApiClient::withCredentials(new Credentials(
    uid: getenv('BRING_UID') ?: 'me@example.com',
    apiKey: getenv('BRING_API_KEY') ?: 'demo-key',
    clientUrl: 'https://example.com',
))->withTestMode(true);

$customerNumber = getenv('BRING_CUSTOMER_NUMBER') ?: 'PARCELS_NORWAY-10001234567';

// Dummy phone numbers / e-mail addresses from https://developer.bring.com/api/testing/.
$sender = new Address(
    name: 'Acme AS',
    addressLine: 'Sandakerveien 24c',
    addressLine2: null,
    postalCode: '0473',
    city: 'Oslo',
    countryCode: Country::NO,
    contact: new Contact(name: 'Pickup Person', email: 'pickup@example.com', phoneNumber: '+4712345678'),
);

$recipient = new Address(
    name: 'John Doe',
    addressLine: 'Storgata 1',
    addressLine2: null,
    postalCode: '5003',
    city: 'Bergen',
    countryCode: Country::NO,
    contact: new Contact(name: 'John Doe', email: 'john@example.com', phoneNumber: '+4791234567'),
);

// Bring books exactly one consignment per request.
$booking = BookingRequest::create($customerNumber, new Consignment(
    product: new BookingProduct(Product::BUSINESS_PARCEL),
    sender: $sender,
    recipient: $recipient,
    packages: [
        new Package(
            weightInKg: 2.5,
            dimensions: new Dimensions(lengthInCm: 30, widthInCm: 20, heightInCm: 15),
            goodsDescription: 'Test parcel',
        ),
    ],
    shippingDateTime: new DateTimeImmutable('+1 day 09:00'),
));

try {
    $resp = $bring->booking()->book($booking);
    foreach ($resp->consignments as $c) {
        if (!$c->isSuccessful()) {
            foreach ($c->errors as $error) {
                fprintf(STDERR, "Booking error %s: %s\n", $error->code, $error->message());
            }
            continue;
        }
        printf("Booked consignment %s\n", $c->consignmentNumber() ?? '(no number)');
        printf("  label:    %s\n", $c->labelUrl ?? '(none)');
        printf("  tracking: %s\n", $c->trackingUrl() ?? '(none)');
    }

    $pickup = new PickupApi($bring->transport());
    $order = $pickup->create(new PickupOrderRequest(
        service: PickupService::PARCEL,
        countryCode: Country::NO,
        customerNumber: $customerNumber,
        companyName: $sender->name,
        pickupAddress: new PickupAddress(
            street: $sender->addressLine,
            postalCode: $sender->postalCode,
            city: $sender->city,
            email: 'pickup@example.com',
            phoneNumber: '+4712345678',
            contactName: 'Pickup Person',
        ),
        pickupDate: new DateTimeImmutable('+1 day'),
        pickupDetails: new PickupDetails(packages: new PickupPackages(count: 1, weightInGrams: 2500)),
    ));
    printf("Pickup %s: %s\n", $order->packageNumber ?? '(no number)', $order->status ?? '(no status)');
} catch (BringException $e) {
    fprintf(STDERR, "Bring error: %s\n", $e->getMessage());
    exit(1);
}
