# Changelog

All notable changes to this package are recorded here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the package uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.3.0] - 2026-12-02

### Added

- `balance->addTestFunds()`: add test funds to your Test balance (`POST /balance/test-funds`). Test keys only; nothing is charged. A Live key throws `PermissionException` (HTTP 403, `E1`). The response is documented as the `TestFundsResult` array shape.

## [0.2.0] - 2026-11-29

### Added

- `offers->get($offerId)`: one Offer by its id (`GET /offers/{offer_id}`), with the same fields as an item of `offers->list()`. An Offer of another account, of the other mode, or a deleted one throws `NotFoundException`.
- Offer analytics: `time_zone`, `by_day` (views and clicks for each day) and `demographics` (views and clicks by age group and gender, with groups of fewer than 5 hidden: `count` is `null` and `hidden` is `true`), documented as the `OfferAnalytics` array shape. The existing fields are unchanged.

### Changed

- The README follows the same layout as the other Agilis Advertising SDKs, with links to the developer hub, the SDKs and the MCP server, and a Live mode section.
- Live changes are described as paid from the balance of the person who owns the API key.
- Composer metadata: description, homepage and keywords.

## [0.1.0] - 2026-11-22

### Added

- A client for every operation of the Agilis Advertising REST API: categories, interests, Offers, Events, event categories, currencies and config, webhook endpoints and webhook events.
- The mode (Test or Live) from the API key, with `environment` filled in from it.
- Multipart uploads from a file path, bytes or a stream.
- Auto-paging for the Offer, Event and webhook event lists.
- Idempotency keys for creating Offers and publishing Events, kept across retries.
- Dry runs, retries with backoff and `Retry-After`, and typed exceptions.
- `webhooks->constructEvent()` to verify webhook signatures.

[Unreleased]: https://github.com/agilisdating/agilis-ads-php/compare/v0.3.0...HEAD
[0.3.0]: https://github.com/agilisdating/agilis-ads-php/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/agilisdating/agilis-ads-php/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/agilisdating/agilis-ads-php/releases/tag/v0.1.0
