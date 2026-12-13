<?php

declare(strict_types=1);

namespace Tinker\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Tinker\Exception\ApiException;
use Tinker\Exception\ExceptionCode;
use Tinker\Exception\InvalidPayloadException;
use Tinker\Http\Response;
use Tinker\Model\DTO\CreateSubscriptionRequest;
use Tinker\Model\DTO\InitiatePaymentRequest;
use Tinker\Model\DTO\ManagedCheckout;
use Tinker\Model\DTO\SubscriptionCustomer;
use Tinker\Model\Transaction;
use Tinker\TinkerPayments;
use Tinker\Webhook\WebhookHandler;

final class ParityTest extends TestCase
{
    /** @var list<array{string, string, mixed, string}> */
    private array $calls = [];

    private function sdk(): TinkerPayments
    {
        $http = $this->createMock(ClientInterface::class);
        $http->method('sendRequest')->willReturnCallback(function (RequestInterface $request) {
            $response = new Response();
            if (str_ends_with($request->getUri()->getPath(), '/auth/token')) {
                $this->calls[] = ['AUTH', $request->getHeaderLine('Content-Type'), (string) $request->getBody(), ''];
                $response->getBody()->write('{"token":"t","expires_in":3600}');
            } else {
                $this->calls[] = [$request->getMethod(), $request->getUri()->getPath(), json_decode((string) $request->getBody(), true), $request->getHeaderLine('Idempotency-Key')];
                $response->getBody()->write('{"success":true,"data":{"ok":true}}');
            }
            $response->getBody()->rewind();

            return $response;
        });

        return new TinkerPayments('pk', 'sk', $http, null, 'https://api.test/v1');
    }

    private function replying(int $status, string $body, int $authStatus = 200, string $authBody = '{"token":"t","expires_in":3600}'): TinkerPayments
    {
        $http = $this->createMock(ClientInterface::class);
        $http->method('sendRequest')->willReturnCallback(static function (RequestInterface $request) use ($status, $body, $authStatus, $authBody) {
            $auth = str_ends_with($request->getUri()->getPath(), '/auth/token');

            return new \GuzzleHttp\Psr7\Response($auth ? $authStatus : $status, [], $auth ? $authBody : $body);
        });

        return new TinkerPayments('pk', 'sk', $http, null, 'https://api.test/v1');
    }

    public function testInitiateStillProcessingExposesOperation(): void
    {
        $request = new InitiatePaymentRequest(1, 'KES', 'mpesa', 'm', 'https://e.com');
        $pending = $this->replying(202, '{"success":true,"data":{"operation_id":"op1","execution_status":"executing","retry_allowed":false}}')->transactions()->initiate($request, 'k');
        self::assertSame('op1', $pending->operationId);
        self::assertSame('executing', $pending->executionStatus);
        self::assertNull($pending->getInitiationData());
        $done = $this->replying(200, '{"success":true,"data":{"paymentReference":"p","status":"pending","authorizationUrl":null}}')->transactions()->initiate($request);
        self::assertNull($done->operationId);
        self::assertNull($done->executionStatus);
    }

    public function testListsSendOptionalFilters(): void
    {
        $queries = [];
        $http = $this->createMock(ClientInterface::class);
        $http->method('sendRequest')->willReturnCallback(static function (RequestInterface $request) use (&$queries) {
            if (str_ends_with($request->getUri()->getPath(), '/auth/token')) {
                return new \GuzzleHttp\Psr7\Response(200, [], '{"token":"t","expires_in":3600}');
            }
            $queries[] = $request->getUri()->getQuery();

            return new \GuzzleHttp\Psr7\Response(200, [], '{"success":true,"data":[]}');
        });
        $sdk = new TinkerPayments('pk', 'sk', $http, null, 'https://api.test/v1');
        $sdk->subscriptions()->list();
        $sdk->subscriptions()->list(limit: 5, status: 'past_due');
        $sdk->products()->list();
        $sdk->products()->list(500, 'one_time');
        self::assertSame(['', 'limit=5&status=past_due', '', 'limit=500&type=one_time'], $queries);
    }

    public function testNonJsonSuccessResponseIsAnInvalidPayload(): void
    {
        self::assertSame([], $this->replying(204, '')->products()->list());
        $this->expectException(InvalidPayloadException::class);
        $this->replying(200, '<html>')->products()->list();
    }

    public function testNonJsonTokenResponseIsAnInvalidPayload(): void
    {
        $this->expectException(InvalidPayloadException::class);
        $this->replying(200, '{}', 200, '<html>')->products()->list();
    }

    public function testTokenFailuresCarryStatusAndErrorCode(): void
    {
        foreach ([[401, '{"success":false,"error":{"code":"UNAUTHORIZED","message":"bad"}}', 'UNAUTHORIZED'], [502, '<html>', null]] as [$status, $body, $code]) {
            try {
                $this->replying(200, '{}', $status, $body)->products()->list();
                self::fail('Expected the token request to fail');
            } catch (ApiException $e) {
                self::assertSame($status, $e->httpStatus);
                self::assertSame($code, $e->errorCode);
                self::assertSame(ExceptionCode::AUTHENTICATION_ERROR, $e->getCode());
            }
        }
    }

    public function testAuthTokenIsSentAsForm(): void
    {
        $this->sdk()->metrics()->get();
        self::assertSame('application/x-www-form-urlencoded', $this->calls[0][1]);
        self::assertStringStartsWith('credentials=', $this->calls[0][2]);
    }

    public function testInitiateSendsOptionalIdempotencyKey(): void
    {
        $sdk = $this->sdk();
        $request = new InitiatePaymentRequest(amount: 10, currency: 'KES', gateway: 'paystack', merchantReference: 'm', returnUrl: 'https://e.com');
        $sdk->transactions()->initiate($request, ' key-1 ');
        $sdk->transactions()->initiate($request);
        self::assertSame('key-1', $this->calls[1][3]);
        self::assertSame('', $this->calls[2][3]);
        $this->expectException(InvalidPayloadException::class);
        $sdk->transactions()->initiate($request, ' ');
    }

    public function testInitiateOmitsAnUnsetGateway(): void
    {
        $this->sdk()->transactions()->initiate(new InitiatePaymentRequest(amount: 1.234, currency: 'KWD', gateway: null, merchantReference: 'm', returnUrl: 'https://e.com'));
        self::assertArrayNotHasKey('gateway', $this->calls[1][2]);
        self::assertSame(1.234, $this->calls[1][2]['amount']);
    }

    public function testQueryResponseWithoutChannel(): void
    {
        $transaction = new Transaction(['id' => 'i', 'reference' => 'r', 'status' => 'pending', 'amount' => 1, 'currency' => 'KES', 'created_at' => 't']);
        self::assertNull($transaction->getQueryData()?->channel);
        self::assertNull($transaction->getCallbackData()?->channel);
    }

    public function testSubscriptionCreateSendsReturnUrlAndEscapesIds(): void
    {
        $sdk = $this->sdk();
        $sdk->subscriptions()->create(new CreateSubscriptionRequest('p', 'paystack', new SubscriptionCustomer('c1', 'n'), 'pm', 'monthly', 'KE', 'https://e.com/r'));
        self::assertSame('https://e.com/r', $this->calls[1][2]['return_url']);
        self::assertSame('pm', $this->calls[1][2]['payment_method_id']);
        $sdk->subscriptions()->cancel('a b/c');
        $sdk->subscriptions()->uncancel('a b/c');
        self::assertSame('/v1/merchant/subscriptions/a%20b%2Fc/cancel', $this->calls[2][1]);
        self::assertSame('/v1/merchant/subscriptions/a%20b%2Fc/uncancel', $this->calls[3][1]);
    }

    public function testManagedCheckoutSendsEntitlements(): void
    {
        $sdk = $this->sdk();
        $sdk->subscriptions()->checkout(new ManagedCheckout('c', 'e@x.com', 'n', 'KES', 100, 1, 'month', 'https://e.com', 'k', entitlements: ['pro']));
        $sdk->subscriptions()->checkout(new ManagedCheckout('c', 'e@x.com', 'n', 'KES', 100, 1, 'month', 'https://e.com', 'k'));
        self::assertSame(['pro'], $this->calls[1][2]['entitlements']);
        self::assertArrayNotHasKey('entitlements', $this->calls[2][2]);
    }

    public function testParsesDisputeWebhooks(): void
    {
        $handler = new WebhookHandler();
        $opened = $handler->handle('{"id":"e","type":"dispute.opened","source":"dispute","timestamp":"t","data":{"dispute_case_id":"d1","occurred_at":"2026-12-07T10:00:00Z","normalized_case_status":"open","deadline_at":null,"amount_minor":5000,"amount_exponent":2,"currency":"KES"}}');
        self::assertTrue($opened->isDisputeEvent());
        $dispute = $opened->getDisputeData();
        self::assertSame('d1', $dispute?->disputeCaseId);
        self::assertSame('open', $dispute->normalizedCaseStatus);
        self::assertSame(5000, $dispute->amountMinor);
        self::assertSame(2, $dispute->amountExponent);
        self::assertSame('KES', $dispute->currency);
        self::assertNull($dispute->deadlineAt);
        $pending = $handler->handle('{"id":"e","type":"dispute.accept_pending","source":"dispute","timestamp":"t","data":{"dispute_case_id":"d1","submission_id":"s1","submission_type":"accept","submission_status":"pending","normalized_case_status":"open"}}');
        self::assertSame('s1', $pending->getDisputeData()?->submissionId);
        self::assertNull($pending->getDisputeData()->amountMinor);
        self::assertNull($pending->toTransaction());
    }

    public function testPaymentWebhooksKeepRefundAndManagedFields(): void
    {
        $handler = new WebhookHandler();
        $refunded = $handler->handle('{"id":"e","type":"payment.partially_refunded","source":"payment","timestamp":"t","data":{"id":"p","status":"partially_refunded","reference":"r","amount":100,"currency":"KES","refunded_amount":40,"refund":{"id":"rf","amount":40}}}')->getPaymentData();
        self::assertSame(40.0, $refunded?->refundedAmount);
        self::assertSame('rf', $refunded->refund['id']);
        self::assertSame(40.0, $refunded->toArray()['refunded_amount']);
        $managed = $handler->handle('{"id":"e","type":"payment.updated","source":"payment","timestamp":"t","data":{"payment_id":"p9","subscription_id":"s1","external_customer_id":"c1","amount":10,"currency":"USD","status":"success"}}')->getPaymentData();
        self::assertSame('p9', $managed?->id);
        self::assertSame('s1', $managed->subscriptionId);
        self::assertSame('c1', $managed->externalCustomerId);
    }

    public function testVerifiesSignaturesWithGoFloatFormatting(): void
    {
        $canonical = '{"id":"e","type":"payment.updated","source":"payment","timestamp":"t","data":{"a":2e-7,"b":10,"big":1e+21,"c":100.5},"meta":{}}';
        $signature = 'sha256='.hash_hmac('sha256', $canonical, 's');
        $payload = '{"id":"e","type":"payment.updated","source":"payment","timestamp":"t","data":{"c":100.5,"big":1e+21,"b":10.0,"a":2e-07},"meta":{},"security":{"algorithm":"HMAC-SHA256","signature":"'.$signature.'"}}';
        self::assertTrue((new WebhookHandler())->verifySignature($payload, 's'));
    }
}
