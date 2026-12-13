# Changelog

## 0.6.0 - 2026-12-13

- Require `psr/http-factory`, which was missing.
- Dispute `amountExponent`.
- Initiate `gateway` may be `null`; `operationId` and `executionStatus` while an initiation is processing.
- `ApiException::$errorDetails`; token failures carry `httpStatus` and `errorCode`.
- Initiate sends `product_id`, `external_customer_id`, `presented_offering_id`.
- A non-JSON success response throws `InvalidPayloadException`.
- Query responses without `channel` no longer throw.
- The bundled cURL client times out after 30 seconds.
- Promotional grants without a duration or end time send `lifetime: true`; the API no longer accepts an empty body.
- Subscription lists take `limit` and `status`; product lists take `limit` and `type`.
