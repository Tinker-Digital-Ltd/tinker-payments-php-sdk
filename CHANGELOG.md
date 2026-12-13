# Changelog

## 0.6.0

### Added

- `DisputeEventData::$amountExponent`.
- `InitiatePaymentRequest` accepts a `null` gateway and omits it.

### Changed

- Query responses without `channel` no longer throw; `QueryData::$channel` and `CallbackData::$channel` are nullable.
- The bundled cURL client times out after 30 seconds.
