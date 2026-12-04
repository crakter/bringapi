# Bring API PHP

[![CI](https://github.com/crakter/bringapi/actions/workflows/ci.yml/badge.svg)](https://github.com/crakter/bringapi/actions/workflows/ci.yml)

A PHP client library for [Bring's developer APIs](https://developer.bring.com/api/):
Shipping Guide, Booking, Pickup, Customer Info, Tracking, Event Cast, Reports,
Invoice, Documents, Postal Code, Address, Pickup Point, Modify Delivery, and
Order Management (REST).

Used in production by a large Norwegian wholesaler.

## Install

```sh
composer require crakter/bringapi
```

## Requirements

- PHP **8.2** or newer
- A PSR-18 HTTP client (Guzzle 7 is the suggested default)
- `simplexml` extension (built-in on most distributions)
- `phpoffice/phpspreadsheet` *only* if you decode XLS reports through the
  deprecated v3 (`Crakter\BringApi\*`) Reports client; v4 returns the raw
  report bytes

## Supported APIs

| API | Coverage | Bring docs |
|-----|----------|------------|
| Shipping Guide (v2) | price, delivery time, products, environmental data | [link](https://developer.bring.com/api/shipping-guide_2/) |
| Booking | book, customs information, error codes | [link](https://developer.bring.com/api/booking/) |
| Pickup | create, modify, cancel, pickup options | [link](https://developer.bring.com/api/pickup/) |
| Customer Info | customer numbers and their services | [link](https://developer.bring.com/api/customerinfo/) |
| Tracking | track, signature image | [link](https://developer.bring.com/api/tracking/) |
| Event Cast | tracking-number and customer-number webhooks, test, callback parsing | [link](https://developer.bring.com/api/event-cast/) |
| Reports | list, generate, status, download (XML / XLSX / CSV-ZIP) | [link](https://developer.bring.com/api/reports/) |
| Invoice | list invoices, invoice PDF | [link](https://developer.bring.com/api/invoice/) |
| Documents | search and fetch customs documents (JSON / PDF) | [link](https://developer.bring.com/api/documents/) |
| Postal Code | lookup, list, suggestions, mailbox-delivery dates | [link](https://developer.bring.com/api/postal-code/) |
| Address | address search, suggestions, street / house-number lookup, validation (Norway only) | [link](https://developer.bring.com/api/address/) |
| Pickup Point | all / by id / by postal code / by location / default, with search filters (NO/SE/DK/FI) | [link](https://developer.bring.com/api/pickup-point/) |
| Modify Delivery | allowed modifications, stop, change address (+ price, current address, city lookup), change COD, update contact details, contact data, history (NO/SE/DK only) | [link](https://developer.bring.com/api/modify-delivery/) |
| Order Management (REST) | get order, packaging list | [link](https://developer.bring.com/api/order-management/) |

`$bring->address()` covers both the Postal Code API and the Address API.
The legacy `$bring->postalCode()` lookup is deprecated in favour of
`$bring->address()->postalCode()`.

Not covered: the Customs, Bulksplit, Shipment and Warehousing APIs.

The SOAP variant of Order Management is intentionally out of scope.

## Quick start

```php
use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\PickupPoint\PickupPointSearchOptions;
use Bring\Api\Enum\Country;

$bring = ApiClient::withCredentials(new Credentials(
    uid: 'me@example.com',
    apiKey: getenv('BRING_API_KEY'),
    clientUrl: 'https://example.com',
));

// Postal code lookup ($result->postalCodes holds every city of the code)
$result = $bring->address()->postalCode(Country::NO, '0150');
echo $result->city; // "OSLO"

// Pickup points near an address (Bring recommends sending the street)
$near = $bring->pickupPoint()->byPostalCode(Country::NO, '0150', new PickupPointSearchOptions(
    street: 'Biskop Gunnerus\' gate',
    streetNumber: '14',
));
foreach ($near->pickupPoints as $pp) {
    echo "{$pp->name} — {$pp->address}\n";
}

// Tracking ("No shipments found" throws BringApiException with status 404)
$tracking = $bring->tracking()->track('TESTPACKAGEATPICKUPPOINT');
echo $tracking->latestEvent()?->description;
```

## Test mode

Bring honours `X-Bring-Test-Indicator` on the Booking and Pickup APIs only.
Toggle it at the facade:

```php
$bring = ApiClient::withCredentials($creds)->withTestMode(true);
// Booking and pickup requests now carry X-Bring-Test-Indicator: true
```

Every other API ignores the indicator, so the header is not sent there:
a call to e.g. Modify Delivery acts on the real shipment even in test mode.
On the Pickup API only `pickup()->create()` carries it; `modify()` and
`cancel()` act on real pickups.

Bring stops reading the old `testIndicator` field of the request body on
12 October 2026 (BOOK-INPUT-030), so neither v4 nor the deprecated v3
`setTestIndicator(true)` sends it any more: both send the header.

## Booking a shipment

```php
use Bring\Api\Dto\{Address, Contact, Dimensions, Package};
use Bring\Api\Endpoint\Booking\{BookingProduct, BookingRequest, Consignment};
use Bring\Api\Enum\{Country, Product};

$request = BookingRequest::create('PARCELS_NORWAY-10001234567', new Consignment(
    product: new BookingProduct(Product::HOME_DELIVERY_PARCEL),
    sender: new Address(
        name: 'Acme AS', addressLine: 'Sandakerveien 24c', addressLine2: null,
        postalCode: '0473', city: 'Oslo', countryCode: Country::NO,
        contact: new Contact(name: 'Pickup Person', phoneNumber: '+4712345678'),
    ),
    recipient: new Address(
        name: 'John Doe', addressLine: 'Storgata 1', addressLine2: null,
        postalCode: '5003', city: 'Bergen', countryCode: Country::NO,
    ),
    packages: [new Package(
        weightInKg: 2.5,
        dimensions: new Dimensions(lengthInCm: 30, widthInCm: 20, heightInCm: 15),
    )],
));

$resp = $bring->booking()->book($request);
foreach ($resp->consignments as $c) {
    echo $c->isSuccessful()
        ? "Consignment {$c->consignmentNumber()}, label {$c->labelUrl}\n"
        : "Rejected: {$c->errors[0]->code}\n";
}
```

Bring books one consignment per request; a request with more is rejected
before it is sent. `shippingDateTime` defaults to now. The product code is
picked for the route (`Product::codeFor()`): `HOME_DELIVERY_PARCEL` is
`5600` inside Norway and `0349` across a border.

## Shipping Guide

Name at least one product. Pass `customerNumber:` to get your agreement
price: `$p->priceWithVat` is then the net price, and `$p->listPrice` /
`$p->netPrice` hold both. A service Bring can't price comes back with
`$p->errors` and HTTP 200, not an exception.

## Credentials and logging

`Credentials` wraps the API key behind `#[\SensitiveParameter]` (PHP 8.2+
scrubs it from stack traces) and masks it in `print_r` / `var_dump` output —
debug dumps only show a SHA-256 fingerprint.

Pass any PSR-3 logger to `ApiClient::withCredentials()` and it is automatically
wrapped in a `RedactingLogger` that strips `X-Mybring-*` headers and the raw
API key from every log line:

```php
$bring = ApiClient::withCredentials($creds, logger: $monolog);
```

`BringApiException` never embeds the raw response body in `getMessage()` —
Bring occasionally echoes credentials in error envelopes. Callers that want
the response body can call `BringApiException::getResponse()` explicitly.

## Error handling

```php
use Bring\Api\Exception\{BringApiException, BringTransportException, BringException};

try {
    $bring->shippingGuide()->price($request);
} catch (BringApiException $e) {
    // Bring returned 4xx/5xx — parsed error codes in $e->getErrors()
    error_log("Bring rejected request (HTTP {$e->getStatusCode()})");
    foreach ($e->getErrors() as $err) {
        error_log("  {$err->code}: {$err->message}");
    }
} catch (BringTransportException $e) {
    // PSR-18 network failure (DNS, TLS, timeout); $e->getPrevious() has the cause
} catch (BringException $e) {
    // Catch-all for anything this library throws
}
```

## v3 → v4 migration

See [UPGRADE-4.0.md](UPGRADE-4.0.md) for the full mapping. v3 classes
(`Crakter\BringApi\*`) still ship and still work — they are marked
`@deprecated` and will be removed in 5.0.

## Examples

Set credentials in your environment first:

```sh
export BRING_UID="me@example.com"
export BRING_API_KEY="1234abc-abcd-1234-5678-abcd1234abcd"
export BRING_CUSTOMER_NUMBER="PARCELS_NORWAY-10001123123"
```

Then run any example from the project root:

```sh
php examples/v4_PostalCode.php 0150
php examples/v4_PickupPoint.php 0150
php examples/v4_Tracking.php TESTPACKAGEATPICKUPPOINT
php examples/v4_ShippingGuidePrice.php 0150 5003
php examples/v4_BookAndPickup.php   # uses test mode, no labels generated
php examples/v4_Reports.php
php examples/v4_EventCast.php
```

## Development

```sh
composer install
composer qa                                     # full gate: cs + phpstan + psalm + phpunit
composer test                                   # all tests (legacy + v4)
composer test-coverage                          # coverage in coverage/ + coverage.xml
composer phpstan                                # PHPStan level 8 on v4
composer psalm                                  # Psalm errorLevel 4 on v4
composer cs                                     # php-cs-fixer dry run
composer docs                                   # build API docs into docs/build
```

## API documentation

Generated with [phpDocumentor 3](https://phpdoc.org/) (the abandoned Sami
generator was dropped in 4.0). `bin/build-docs` downloads the official
phar into `tools/phpdoc.phar` on first run — we deliberately do NOT
require phpDocumentor through Composer because its transitive dependency
tree conflicts with most application stacks.

```sh
composer docs              # build into docs/build
composer docs-clean        # wipe + rebuild
bin/build-docs --force     # any extra phpdoc flags pass through
```

Open `docs/build/index.html` in a browser, or let CI publish it:
`.github/workflows/docs.yml` builds on every push to `master`/`main` and
deploys to GitHub Pages (enable Pages in repo settings → Pages → Source =
GitHub Actions to activate). Every workflow run also uploads the rendered
docs as an artifact named `api-docs`.

## Project documents

- [CHANGELOG.md](CHANGELOG.md) — release history (Keep a Changelog format)
- [UPGRADE-4.0.md](UPGRADE-4.0.md) — v3 → v4 migration guide
- [SECURITY.md](SECURITY.md) — vulnerability reporting
- [CONTRIBUTING.md](CONTRIBUTING.md) — coding standards and PR process

## License

MIT
