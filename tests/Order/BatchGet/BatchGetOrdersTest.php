<?php

declare(strict_types=1);

namespace Tests\Order\BatchGet;

use DateTimeImmutable;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Imdhemy\GooglePlay\Exception\UnexpectedResponseException;
use Imdhemy\GooglePlay\Order\BatchGet\BatchGetOrders;
use Imdhemy\GooglePlay\Order\BatchGet\BatchGetOrdersRequest;
use Imdhemy\GooglePlay\Order\BatchGet\BatchGetOrdersResponse;
use Imdhemy\GooglePlay\Order\Model\LineItem;
use Imdhemy\GooglePlay\Order\Model\OneTimePurchaseDetails;
use Imdhemy\GooglePlay\Order\Model\Order;
use Imdhemy\GooglePlay\Order\Model\OrderHistory;
use Imdhemy\GooglePlay\Order\Model\OrderState;
use Imdhemy\GooglePlay\Order\Model\ProcessedEvent;
use Imdhemy\GooglePlay\Order\Model\RefundEvent;
use Imdhemy\GooglePlay\Order\Model\RefundReason;
use Imdhemy\GooglePlay\Order\Model\SubscriptionDetails;
use Imdhemy\GooglePlay\ValueObjects\Money;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class BatchGetOrdersTest extends TestCase
{
    #[Test]
    public function it_sends_each_order_id_as_a_repeated_query_parameter(): void
    {
        $history = [];
        $client = $this->mockClient($this->faker->batchGetOrdersResponse(), $history);
        $sut = new BatchGetOrders(client: $client, normalizer: $this->normalizer);

        $sut->execute(new BatchGetOrdersRequest(
            packageName: 'com.example.app',
            orderIds: ['GPA.1111-2222-3333-44444', 'GPA.5555-6666-7777-88888'],
        ));

        $this->assertClientSentRequest(
            history: $history,
            request: new Request(
                method: 'GET',
                uri: 'https://androidpublisher.googleapis.com/androidpublisher/v3/applications/com.example.app/orders:batchGet?orderIds=GPA.1111-2222-3333-44444&orderIds=GPA.5555-6666-7777-88888',
            ),
        );
    }

    #[Test]
    public function it_returns_every_order_and_keeps_the_unmodified_response_body(): void
    {
        $client = $this->mockClient($this->faker->batchGetOrdersResponse());
        $sut = new BatchGetOrders(client: $client, normalizer: $this->normalizer);

        $response = $sut->execute(new BatchGetOrdersRequest(
            packageName: 'com.example.app',
            orderIds: ['GPA.1111-2222-3333-44444', 'GPA.5555-6666-7777-88888'],
        ));

        $this->assertEquals(
            new BatchGetOrdersResponse(
                orders: [
                    new Order(
                        orderId: 'GPA.1111-2222-3333-44444',
                        purchaseToken: 'coins-purchase-token',
                        state: OrderState::PROCESSED,
                        createTime: new DateTimeImmutable('2026-02-03T04:05:06Z'),
                        lastEventTime: new DateTimeImmutable('2026-02-03T04:05:07.123456789Z'),
                        total: new Money(currencyCode: 'USD', units: '4', nanos: 990000000),
                        orderHistory: new OrderHistory(
                            processedEvent: new ProcessedEvent(eventTime: new DateTimeImmutable('2026-02-03T04:05:07Z')),
                        ),
                        lineItems: [
                            new LineItem(
                                productTitle: 'Coins',
                                productId: 'coins',
                                oneTimePurchaseDetails: new OneTimePurchaseDetails(quantity: 2),
                            ),
                        ],
                    ),
                    new Order(
                        orderId: 'GPA.5555-6666-7777-88888',
                        purchaseToken: 'monthly-purchase-token',
                        state: OrderState::REFUNDED,
                        createTime: new DateTimeImmutable('2026-03-04T05:06:07Z'),
                        orderHistory: new OrderHistory(
                            refundEvent: new RefundEvent(
                                eventTime: new DateTimeImmutable('2026-03-05T06:07:08Z'),
                                refundReason: RefundReason::CHARGEBACK,
                            ),
                        ),
                        lineItems: [
                            new LineItem(
                                productId: 'monthly001',
                                subscriptionDetails: new SubscriptionDetails(basePlanId: 'monthly'),
                            ),
                        ],
                    ),
                ],
                body: $this->faker->batchGetOrdersResponseBody(),
            ),
            $response,
        );
    }

    #[Test]
    public function it_throws_an_unexpected_response_exception_for_an_unsuccessful_response(): void
    {
        $errorBody = '{"error":{"code":404,"message":"Order not found.","status":"NOT_FOUND"}}';
        $client = $this->mockClient(new Response(404, ['Content-Type' => 'application/json'], $errorBody));
        $sut = new BatchGetOrders(client: $client, normalizer: $this->normalizer);

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('Unexpected response for orders.batchget: HTTP 404.');

        $sut->execute(new BatchGetOrdersRequest(packageName: 'com.example.app', orderIds: ['GPA.1111-2222-3333-44444']));
    }
}
