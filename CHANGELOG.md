# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed

- `Payment` DTO now matches the current Whop payments schema. It previously
  **required** a flat integer `amount` field that no longer exists in the API,
  causing `payments->get()` and `->refund()` to throw `MissingArgumentsException`
  on every real response.

### Changed (breaking)

- `Payment` no longer exposes `amount`. It now exposes the actual nullable
  monetary fields `total`, `subtotal`, `usdTotal`, and `refundedAmount` (all
  `?float`).
- `Payment::$applicationFee` is now read from the `application_fee` **object**
  (`application_fee.amount`), falling back to a flat numeric `application_fee`
  and then `application_fee_amount`. Its type changed from `?int` to `?float`.
- `Payment::$subStatus` is now read from `substatus` (the current field name),
  falling back to the legacy `sub_status`.
- `RefundResponse::$amount` changed from `?int` to `?float`, so fractional
  refund amounts (the API returns `number`) are no longer silently coerced to
  `null` by an int-only type guard.

## [0.0.1] - 2026-05-15

Initial release — a framework-agnostic PHP SDK for the Whop API, extracted from the
Matchable backend.

### Added

- `WhopApiClient` facade exposing the full Whop API across 57 resource groups as
  `public readonly` properties (PHP namespace `Matchable\Whop`).
- PSR-based transport: a PSR-18 client plus PSR-17 factories (auto-discovered via
  `php-http/discovery`), with no framework dependency. All HTTP I/O flows through a
  single `HttpTransport` chokepoint.
- Typed response DTOs for companies, checkouts, payments, refunds, voids, account
  links and webhooks; other endpoints return the decoded response array.
- A granular exception hierarchy under the `WhopException` base — `WhopApiException`
  (HTTP 4xx/5xx, carries status code and response body), `TransportException`,
  `SerializationException`, `MissingArgumentsException`, and
  `WebhookVerificationException` — so consumers can catch all SDK failures or a
  specific subtype.
- `WebhookVerifier` for Standard Webhooks signature verification, supporting both
  `whsec_` (production) and `ws_` (sandbox) secret formats, with raw-input and PSR-7
  request overloads.
- Full quality toolchain: PHPStan at `level: max`, PHP-CS-Fixer, Infection mutation
  testing, a comprehensive PHPUnit suite, and a GitHub Actions CI workflow.
