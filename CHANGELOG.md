# Changelog

All notable changes to `crakter/bringapi` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

Checked against Bring's API documentation as of December 2026.

### Added
- **Pickup API**: `$bring->pickup()->create()`, `modify()`, `cancel()` and
  `options()` (`https://api.bring.com/pickup/api/...`).
- **Customer Info API**: `$bring->customerInfo()->customers()`, with each
  customer's country code and products.
- **Event Cast**: `$bring->eventCast()` registers, lists, gets, deletes and
  tests tracking-number webhooks (one or a batch of up to 100) and
  customer-number webhooks (also lists all accessible ones and renews them).
  `WebhookReceiver` parses a callback from a PSR-7 request or a raw body
  into `WebhookEvent`s and checks the shared secret in constant time
  (`WebhookVerificationException`). Example: `examples/v4_EventCast.php`.
- **Invoice API**: `$bring->invoice()->listInvoices()` (typed `InvoiceList`
  / `Invoice`) and `downloadPdf()`.
- **Documents API**: `$bring->documents()->search()` and `fetch()`
  (`DocumentContent`, JSON or PDF).
- **Address API**: `$bring->address()->addresses()`,
  `addressSuggestions()`, `addressById()`, `streetOrPlaceSuggestions()`,
  `street()`, `streetNumbers()` and `validate()` (structured `AddressQuery`
  or a one-line address).
- **Postal Code API**: `$bring->address()->postalCodes()` with
  `PostalCodeFilter` and paging (`Navigation`); `fromDate` / `lookAheadDays`
  on `mailboxDeliveryDates()`; `PostalCodeLookupResponse::$postalCodes`,
  `first()` and `cities()` with `PostalCodeDetails` (municipality,
  coordinates, Dutch variations); `PostalCodeType`.
- **Pickup Point**: `PickupPointSearchOptions` (street, street number,
  opening hours, free text, type, capabilities, number of responses) for
  `byPostalCode()` / `byLocation()`; `defaultByPostalCode()`;
  `requestCountryCode` on `all()` / `byId()`; `PickupPointListResponse::$attribution`;
  the documented `PickupPoint` fields (weekly `$openingHours`,
  `openingHoursOn()`, type, distance, `MaxParcelDimensions`, capabilities,
  map links, ...) with `Capability`, `PickupPointType` and
  `OpeningHoursSearchType`.
- **Booking**: `BookingRequest::create($customerNumber, Consignment)`;
  `BookingApi::errorTypes()` (`GET /booking/api/errors`);
  `options.label.generation` (`LabelGeneration`); typed customs information
  (`CustomsInformation`, `CustomsDeclaration`, `NatureOfCargo`, importer and
  exporter parties, `Address::$vatNumber` / `$declarationNumber`);
  `BookingAdditionalService` for services with extra attributes
  (`cashOnDelivery()`); raw string product and service codes; product
  `whoPaysInvoice`, `incotermRule`, `messageForRecipient`; consignment
  `pickupPoint`, `returnTo`, `consignor`, `consignee`, `returnProduct`,
  `generateQrCodes`, `consolidatedShipmentId` and the customer-specified
  delivery / dispatch times; package `volumeInDm3`, `packageType`,
  `numberOfItems`, `containerId`, `isStackable`, `numberOfPallets`,
  `loadMeters`, `consolidatedPalletId`; up-front checks of Bring's maximum
  field lengths.
- **Booking response**: links, return links, labels, dates and times,
  booked packages, return consignment number, product-specific data,
  correlation id and per-consignment errors;
  `BookedConsignment::consignmentNumber()`, `trackingUrl()`, `isSuccessful()`.
- **Shipping Guide**: `Product::codeFor(Country $from, Country $to)`;
  `Product` cases for the whole service portfolio; every value-added service
  in `AdditionalService` with `shippingGuideCode()` / `bookingCode()`;
  `PriceRequest` alternative delivery dates, estimated delivery time,
  environmental data, rewards, `customerNumber`, address line, city, pickup
  point(s), dangerous goods and the package volume / pallet / load-meter
  fields; `ProductPrice` list and net price, customer number, shipping
  weight, production code, errors, warnings, expected delivery, GUI
  information, environmental data and estimated delivery times.
- **Tracking**: `track()` takes an optional `Language` and `$extraInfo`;
  `TrackingEventStatus` and `TrackedEvent::eventStatus()`; new
  `TrackedEvent`, `TrackedPackage` and `TrackingResponse` fields
  (`errors()`, `hasErrors()`, `isErrorOnly()`).
- **Modify Delivery**: `allowedModifications()`, `changeAddressPrice()`,
  `currentRecipientAddress()`, `city()`, `changeCashOnDelivery()`,
  `modificationsHistory()`, `contactData()`.
- **Order Management**: order items, dates and times, order line sets,
  parties and error fields on `OrderResponse`; status and error fields on
  `PackagingListResponse`.
- **Reports**: `ReportFormat::XLSX` / `CSV`; `compress` on `download()`;
  `ReportStatusResponse` `xmlUrl` / `xlsUrl` / `csvUrl`, `isFailed()`,
  `isPending()`, `urlFor()`; optional `Language` on generate / status /
  download; `Reports\ReportType`. Example: `examples/v4_Reports.php`.
- `RequiresClientUrl` marks endpoints that need `X-Bring-Client-URL`; a
  request without it fails before it is sent.
- `UnexpectedResponseException` for 2xx answers that are not the JSON the
  endpoint expects; `BringApiException` reads every error envelope Bring
  uses (field and unique id on `BringApiError`).
- `AcceptType::XLSX`, `ZIP`, `PDF`, `TEXT`, `IMAGE`, `ANY`.
- `.claude/hooks/session-start.sh` installs the composer dependencies in
  Claude Code cloud sessions.
- Legacy v3: `StatusOfReport::isFailed()` / `getCsvUrl()`, CSV return
  types, `Products::BUSINESS_GROUPAGE` / `BUSINESS_PARTLOAD`.

### Changed
- `X-Bring-Test-Indicator` is sent to the Booking and Pickup APIs only;
  every other API ignores it, so test mode never hid a real change there.
  The `testIndicator` body field is no longer sent (Bring ignores it from
  12 October 2026, BOOK-INPUT-030); the legacy v3 `setTestIndicator(true)`
  sends the header too.
- `RetryClient` retries POST and PATCH only on 429 and 503, which Bring
  answers before it acts; a 5xx or a timeout could follow a stored booking.
  `retryUnsafeMethods: true` restores the old behaviour.
- `ApiClient::async()` keeps the retry policy.
- Bookings post to `/booking/api/create`; the product code follows the
  sender's and recipient's countries (`HOME_DELIVERY_PARCEL` is `5600` in
  Norway, `0349` across a border); a request with more than one
  consignment throws (BOOK-INPUT-005); `Consignment::$shippingDateTime`
  defaults to now and is always sent; `Package::$weightInKg` takes floats.
- The deprecated `BookingApi::pickup()` and `customers()` call the Pickup
  API and the Customer Info API; a legacy `PickupRequest` now needs a
  contact e-mail and phone number.
- `AdditionalService` values are Bring's service codes
  (`EVARSLING->value` is `'2084'`; `AdditionalService::from('EVARSLING')`
  no longer works). `PriceRequest` needs at least one product; package
  measurements are no longer cast to int; `ProductPrice` prices are the
  net price when Bring returns one.
- Tracking calls `https://api.bring.com/tracking/api/v2/tracking.json`. A
  2xx answer holding only errors ("No shipments found") throws
  `BringApiException` with the error's status (404). Signatures are fetched
  from `https://api.bring.com/tracking/` and absolute signature links must
  point to a Bring host over https.
- Modify Delivery uses the documented URLs and request bodies
  (`StopShipmentRequest`, `ChangeAddressRequest`, `UpdateContactRequest`).
- `AddressApi::suggestions()` sends the documented `q` (`$prefix` is now
  `$query`, with `$page` and `$limit`); `SuggestionsResponse::$matches` is a
  `list<PostalCodeDetails>`.
- Pickup point URLs no longer use the deprecated `.json` suffix.
- `ReportsApi::download()` defaults to XML; `ReportFormat::XLS` fetches
  `.xlsx`.
- `Contact::$mobileNumber` is sent as `phoneNumber`.
- Legacy v3: booking, customers, tracking and signature URLs follow the
  current APIs; `StatusOfReport::getResultReportId()` returns the bare id.

### Deprecated
- `Product::shippingGuideCode()`, `legacyNumericCode()` and
  `bookingProductId()` (including the `shippingGuideCode()` added below in
  this release): use `codeFor()`.
- Retired products and services, e.g. `Product::EXPRESS_NORDIC_0900`
  (use `BUSINESS_PARCEL_EXPRESS`), `CARGO_GROUPAGE` (use
  `BUSINESS_GROUPAGE`) and `AdditionalService::INSURANCE`; each says what
  replaces it.
- `BookingApi::pickup()`, `PickupRequest`, `PickupEndpoint`,
  `PickupResponse`: use `$bring->pickup()->create()`.
- `BookingApi::customers()`, `Booking\CustomersEndpoint`,
  `Booking\CustomersResponse`: use `$bring->customerInfo()->customers()`.
- `BookingRequest::$schemaVersion`, `BookedConsignment::$pdfUrl`,
  `BookingProduct::$customsDeclaration`, `Contact::$mobileNumber`.
- `PostalCodeEndpoint` / `PostalCodeResponse`: use
  `$bring->address()->postalCode()`.
- `PickupPoint::$openingHoursToday`: use `$openingHours` /
  `openingHoursOn()`.
- `ReportFormat::JSON` / `HTML` / `XLS`, `ReportStatusResponse::$downloadUrl`,
  `ReportsApi::listInvoiceNumbers()`: use `$bring->invoice()->listInvoices()`.
- `ModifyDeliveryResponse::$modificationId` (Bring never returns it).

### Fixed
- Cross-border prices and bookings used the domestic-Norway product codes.
- Value-added services were sent as words instead of Bring's codes.
- `BookedConsignment::$labelUrl` was always null and the pickup
  confirmation number was never read.
- The postal code lookup always returned an empty city; postal code
  suggestions sent `postal_code` instead of `q`.
- `PickupPointApi::byId()` always returned null, and pickup point
  coordinates were always null.
- The legacy postal code lookup reported "Ugyldig postnummer" as the city.
- `TrackedEvent::$signatureLink` was always null; tracking error entries
  became empty consignments.
- Modify Delivery called URLs that do not exist and reported every call as
  OK.
- `OrderResponse` order number and status were always null;
  `PackagingListResponse` reported a FAILED list as accepted.
- `GenerateReportResponse::$reportId` was always null; date report
  parameters were dropped; a FAILED report looked pending.
- Legacy v3: test orders were sent as real orders once Bring stops reading
  the body flag; `setPickupIsReadyAtTime()` used the month as minutes; PHP
  8.2 dynamic-property deprecations.

### Added
- `ReportsApi::listInvoiceNumbers()` and `ListInvoiceNumbersEndpoint`
  now accept `fromDate` / `toDate` (`\DateTimeInterface`) plus
  `onlyWithSpecification` / `onlyProcessed` boolean filters. Without a
  date range, Bring returns the entire archive — which can be hundreds
  of MB on large accounts. Dates are emitted in Bring's documented
  `dd.mm.yyyy` wire format (not ISO 8601). The constructor rejects an
  inverted range with `InvalidArgumentException`.
- `TrackedEvent::$signatureLink` — the relative path Bring returns when a
  delivery signature is available (e.g.
  `api/signatur.png?kollinummer=…&dateTimeIso=…`).
- `TrackingApi::signatureUrl(string)` — returns the full signature URL
  without performing an HTTP request, for embedding in an already-
  authenticated UI via `<img src="…">`.

### Fixed
- The Shipping Guide endpoints (`ProductsEndpoint`, `PriceEndpoint`,
  `DeliveryTimeEndpoint`) now `POST` the documented JSON request to
  `https://api.bring.com/shippingguide/api/v2/products` instead of the
  undocumented `GET /shippingguide/v2/products[/price|/expectedDelivery]`.
  The GET form priced a multi-package request as one package however the
  packages were written — repeated `weightInGrams` keys and the indexed
  `weightInGrams0`, `weightInGrams1`, … below alike — so a quote for 1, 2 or
  20 packages came back the same. The POST body lists every package in
  `consignments[0].packages` (new `PriceRequest::toJsonBody()`). The price
  endpoint always asks for prices and the delivery-time endpoint for lead
  times; `clientId` and `pid` have no field in the POST body and are no longer
  sent; a Finnish `language` is left out (the body takes NO/SV/DA/EN).
- `ProductPrice::fromArray()` reads the POST answer's amounts, which are
  plain strings under `price.listPrice.priceWith(out)AdditionalServices` with
  the currency in `currencyCode`; it read none of them before. The older flat
  `{"value": …}` shape still parses.
- (Superseded by the POST change above.) `PriceRequest::toQuery()` now gives
  every package its own indexed query parameters (`weightInGrams0`, `length0`,
  …, `weightInGrams1`, …) when a request carries more than one package. The previous shape repeated the bare
  key (`weightInGrams=1200&weightInGrams=800`), which Shipping Guide v2
  collapses to a single value — so a 2-, 3- or 20-package request was priced
  as one package and every quote came back identical regardless of package
  count. A single-package request keeps the unsuffixed names it always used.
- `PriceRequest::toQuery()` now serialises the `product` query parameter
  as Bring's numeric service code (via the new `Product::shippingGuideCode()`)
  instead of the v2 string name. Shipping Guide v2 prices by numeric code,
  so sending `EXPRESS_NORDIC_0900` (and the other string names) returned an
  empty product list — i.e. "no price". Products without a confirmed numeric
  code fall back to the string value, unchanged. The `EXPRESS_NORDIC_0900`
  case maps to `4850` (Business Parcel Express / "Pakke til bedrift ekspress"),
  the everyday express parcel — not Bring's separate "Express Nordic 09:00"
  courier product (`0335`).

### Deprecated
- `PriceRequest::toQuery()` — nothing in the library sends it any more; use
  `toJsonBody()`.

### Added
- `Product::shippingGuideCode(): ?string` — the numeric service code the
  Shipping Guide v2 endpoints expect, string-typed (leading-zero safe).

### Changed
- `TrackingApi::signature(string)` and `SignatureEndpoint::__construct`
  now expect the **signature-link path** (the value Bring returns on
  each `TrackedEvent`), not a raw tracking id. The previous behaviour
  built `https://www.mybring.com/tracking/{trackingId}`, which returns
  the HTML tracking page — not PNG bytes. Matches v3
  `SignatureTracking::setSignatureLink()` semantics, which always
  expected this path.

### Fixed
- `GenerateReportEndpoint` now issues a **GET** with the report-type filters as
  query parameters, not a POST with a JSON body. Bring's
  `/reports/api/generate/{customer}/{reportType}` route only accepts GET (the
  sibling `generate` / `generate/{customer}` list routes are GET too), so the
  v4 POST was rejected with `405 Method Not Allowed` and an empty body —
  surfacing as `Bring API returned HTTP 405 (-: HTTP 405 (empty error body))`.
  Restores v3 `GenerateReport` behaviour.
- `RetryClient` no longer burns retry attempts on permanent 4xx failures
  when wrapped around a Guzzle client with the default `http_errors=true`
  setting. A `BadResponseException` whose response is not in the retry
  status set is now rethrown immediately instead of being treated as a
  generic transport error and retried up to `maxAttempts` times.
- `RetryClient` now rewinds seekable request bodies between attempts.
  Without this, retried POSTs (booking, pickup, modify-delivery) sent an
  empty body on attempt 2+ because the inner client had already read the
  stream to EOF.
- `Transport` unwraps Guzzle's `BadResponseException` (raised when a
  caller supplies a Guzzle client with the default `http_errors=true`)
  into a `BringApiException` carrying the real response, instead of
  mislabeling it as a transport failure.
- `CustomersEndpoint`, `StatusEndpoint`, `GenerateReportEndpoint`,
  `ListAvailableCustomersEndpoint`, `ListAvailableReportsForCustomerEndpoint`,
  and `ListInvoiceNumbersEndpoint` no longer accept a `$format`
  parameter that they couldn't honour: each one extends
  `AbstractJsonEndpoint`, so a non-JSON format would have triggered a
  guaranteed `JsonException` at runtime. The URL is now hardcoded to
  `.json`. `ReportsApi::download()` retains the format param — it
  returns raw bytes and is the only Reports method where the format is
  meaningful.

## [4.0.0-beta1] - 2026-05-27

First public preview of the v4 typed rewrite. **Breaking changes against
3.x** — see [UPGRADE-4.0.md](UPGRADE-4.0.md) for the full migration guide
(and the `rector-v4-migration.php` ruleset that automates most of it).

### Added
- New typed `Bring\Api\*` namespace with PSR-18/PSR-17/PSR-3 transport,
  request/response DTOs, and PHP 8.1 enums.
- New endpoint surfaces: Pickup Point API (NO/SE/DK/FI), Address API
  (per-country postal-code lookup, suggestions, mailbox-delivery dates),
  Modify Delivery API (stop/change-address/update-contact), Order
  Management API (REST).
- `Bring\Api\Auth\Credentials` — immutable value object that wraps the
  API key behind `#[\SensitiveParameter]` and masks it in `print_r` /
  `var_dump` via `__debugInfo()`.
- `Bring\Api\Logging\RedactingLogger` — PSR-3 decorator that strips
  Mybring auth headers and the literal API key from any logged context.
- `Bring\Api\Http\RetryClient` — PSR-18 decorator with exponential
  backoff + jitter, honours `Retry-After`, configurable status set.
- `Bring\Api\Http\AsyncTransport` and `ApiClient::async()` — concurrent
  fan-out via Guzzle promises, including `all()` / `settleAll()` helpers.
- `ApiClient::withTestMode()` toggle that injects `X-Bring-Test-Indicator`.
- `rector-v4-migration.php` — Rector ruleset for downstream applications.
- phpDocumentor 3 build pipeline (`composer docs`, GitHub Pages workflow).
- GitHub Actions CI matrix (PHP 8.2/8.3/8.4, lowest+highest deps),
  PHPStan level 8, Psalm errorLevel 4, Codecov coverage reporting.

### Changed
- HTTP headers normalised to Bring's documented casing:
  `X-Mybring-API-Uid`, `X-Mybring-API-Key`, `X-Bring-Client-URL`,
  `X-Bring-Test-Indicator`.
- Tracking API moved to `https://tracking.bring.com/api/v2/tracking.json`
  (the path Bring has required since May 2024).
- XLS report decoding migrated from the abandoned `phpoffice/phpexcel`
  to `phpoffice/phpspreadsheet` (PHPExcel still detected as a fallback).
- `BringApiException::getMessage()` no longer embeds the raw response
  body; the full PSR-7 response remains reachable via `getResponse()`.
- Header redaction: error messages and logger output no longer contain
  the literal API key.

### Deprecated
- The entire `Crakter\BringApi\*` namespace — classes still ship and
  still work but are marked `@deprecated` and slated for removal in 5.0.

### Fixed (v3 in-place, also reaches v3 callers)
- `Base::send()` no longer calls `$e->getResponse()->getBody(true)`
  (the boolean argument was removed in Guzzle 7).
- `Base::toJson()` XLS path no longer uses a hardcoded `/tmp` and no
  longer falls through with an undefined `$header` on the first row.
- `ApiEntityBase::toArray()` stopped marking every public property
  `NOT_NULL` on every call (used to break optional fields).
- `ApiEntityBase::checkValues()` no longer references `$checked` before
  it is initialised; validation errors now report the concrete subclass
  via `static::class`.
- `Authorization::get()` no longer crashes on the missing-value branch
  (the required `use Crakter\BringApi\Exception\ValueNotSetException`
  import was missing).
- `SimpleXMLElement::addChild()` calls now `htmlspecialchars`-escape
  values to prevent XML injection from untrusted input.
- `setReturnXml()` sets both `Accept` and `Content-type` (the other
  `setReturn*()` helpers already did).
- `AllowedServices` data key `FLEX_DELIVERY` renamed to `flexDelivery`
  to match surrounding camelCase keys and the test expectations.

### Removed
- `.travis.yml` (Travis CI free OSS is gone), `.php_cs` (php-cs-fixer
  removed `Config::create()`), Sami documentation generator (abandoned,
  no PHP 8 support).

[Unreleased]: https://github.com/crakter/bringapi/compare/v4.0.0-beta1...HEAD
[4.0.0-beta1]: https://github.com/crakter/bringapi/releases/tag/v4.0.0-beta1
