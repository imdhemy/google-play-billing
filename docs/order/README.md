# Orders

The [Orders API](https://developers.google.com/android-publisher/api-ref/rest/v3/orders) manages one-time purchase and
subscription orders by their order ID. Each operation is a separate action that receives a request object.

## Get an order

Use `GetOrder` to read an order's details: its state, totals and taxes, line items, and refund history. See
[orders.get](https://developers.google.com/android-publisher/api-ref/rest/v3/orders/get).

```php
use Imdhemy\GooglePlay\Infrastructure\Http\ClientFactory;
use Imdhemy\GooglePlay\Infrastructure\Transformer\Normalizer;
use Imdhemy\GooglePlay\Order\Get\GetOrder;
use Imdhemy\GooglePlay\Order\Get\GetOrderRequest;
use Imdhemy\GooglePlay\Order\Model\OrderState;

$getOrder = new GetOrder(ClientFactory::create(), Normalizer::create());

$order = $getOrder->execute(new GetOrderRequest(
    packageName: 'com.example.app',
    orderId: 'GPA.1234-5678-9012-34567',
))->order;

if (OrderState::REFUNDED === $order->state) {
    $refundedAt = $order->orderHistory?->refundEvent?->eventTime; // DateTimeImmutable
}
```

`Imdhemy\GooglePlay\Order\Model\Order` mirrors Google's
[Order resource](https://developers.google.com/android-publisher/api-ref/rest/v3/orders#Order). Every field is
optional, because Google only returns what applies to the order: for example, a line item has `subscriptionDetails`,
`oneTimePurchaseDetails`, or `paidAppDetails`. Timestamps are `DateTimeImmutable`, amounts are
`Imdhemy\GooglePlay\ValueObjects\Money`, and int64 values such as `pointsSpent` stay strings.

The response also keeps Google's unmodified JSON in `body`. Use it when a typed value is not exact enough: Google
timestamps can carry nanoseconds, while `DateTimeImmutable` keeps microseconds.

```php
$response = $getOrder->execute(new GetOrderRequest(packageName: 'com.example.app', orderId: 'GPA.1234-5678-9012-34567'));

$lastEventTime = json_decode($response->body, true)['lastEventTime'] ?? null; // e.g. "2026-01-09T10:11:12.123456789Z"
```

If Google Play answers with an unsuccessful status, for example for an unknown order ID, `execute()` throws
`Imdhemy\GooglePlay\Exception\UnexpectedResponseException`.

## Get several orders

Use `BatchGetOrders` to read up to 1,000 orders in one request. See
[orders.batchget](https://developers.google.com/android-publisher/api-ref/rest/v3/orders/batchget).

```php
use Imdhemy\GooglePlay\Infrastructure\Http\ClientFactory;
use Imdhemy\GooglePlay\Infrastructure\Transformer\Normalizer;
use Imdhemy\GooglePlay\Order\BatchGet\BatchGetOrders;
use Imdhemy\GooglePlay\Order\BatchGet\BatchGetOrdersRequest;

$batchGetOrders = new BatchGetOrders(ClientFactory::create(), Normalizer::create());

$orders = $batchGetOrders->execute(new BatchGetOrdersRequest(
    packageName: 'com.example.app',
    orderIds: ['GPA.1234-5678-9012-34567', 'GPA.2345-6789-0123-45678'],
))->orders;

foreach ($orders as $order) {
    $state = $order->state; // OrderState
}
```

Each item in `orders` is the same `Imdhemy\GooglePlay\Order\Model\Order` that `GetOrder` returns, and the response keeps
Google's unmodified JSON in `body` as well. Pass between 1 and 1,000 distinct order IDs. Other lists throw an
`InvalidArgumentException` before the request is sent.

Google Play fails the whole request if any order ID is not found or belongs to another package, so `execute()` throws
`Imdhemy\GooglePlay\Exception\UnexpectedResponseException` instead of returning the orders it found.

## Refund an order

Use `RefundOrder` to refund a user's subscription or in-app purchase order. Orders older than three years cannot be
refunded.

```php
use Imdhemy\GooglePlay\Infrastructure\Http\ClientFactory;
use Imdhemy\GooglePlay\Order\Refund\RefundOrder;
use Imdhemy\GooglePlay\Order\Refund\RefundOrderRequest;

$refundOrder = new RefundOrder(ClientFactory::create());

$refundOrder->execute(new RefundOrderRequest(
    packageName: 'com.example.app',
    orderId: 'GPA.1234-5678-9012-34567',
));
```

Pass `revoke: true` to also revoke the purchased item. Access to the subscription or in-app item ends immediately, and
a recurring subscription stops renewing. Consumed in-app items still need to be handled by your app.

```php
$refundOrder->execute(new RefundOrderRequest(
    packageName: 'com.example.app',
    orderId: 'GPA.1234-5678-9012-34567',
    revoke: true,
));
```

A successful refund returns nothing. If Google Play answers with an unsuccessful status, `execute()` throws
`Imdhemy\GooglePlay\Exception\UnexpectedResponseException`, which exposes the request and the response:

```php
use Imdhemy\GooglePlay\Exception\UnexpectedResponseException;

try {
    $refundOrder->execute(new RefundOrderRequest(packageName: 'com.example.app', orderId: 'GPA.1234-5678-9012-34567'));
} catch (UnexpectedResponseException $exception) {
    $errorBody = (string) $exception->getResponse()->getBody();
}
```

## Review a refund request

When a user asks for a refund, Google Play can send a pending refund review notification. Use `ReviewRefundOrder` to
answer it with your refund preference and information about how the purchase was used. See
[orders.reviewrefund](https://developers.google.com/android-publisher/api-ref/rest/v3/orders/reviewrefund).

```php
use Imdhemy\GooglePlay\Infrastructure\Http\ClientFactory;
use Imdhemy\GooglePlay\Infrastructure\Transformer\Serializer;
use Imdhemy\GooglePlay\Order\Model\RefundPreference;
use Imdhemy\GooglePlay\Order\ReviewRefund\ReviewRefundOrder;
use Imdhemy\GooglePlay\Order\ReviewRefund\ReviewRefundOrderRequest;

$reviewRefundOrder = new ReviewRefundOrder(ClientFactory::create(), Serializer::create());

$reviewRefundOrder->execute(new ReviewRefundOrderRequest(
    packageName: 'com.example.app',
    orderId: 'GPA.1234-5678-9012-34567',
    pendingRefundToken: $pendingRefundToken, // from the pending refund review notification
    sampleContentProvided: false,
    refundPreference: RefundPreference::DECLINE,
));
```

`refundPreference` accepts `RefundPreference::APPROVE`, `RefundPreference::DECLINE`, or `RefundPreference::NEUTRAL`.

You can also report how much of the purchase was consumed. `consumptionPercentageMilliunits` ranges from 0 to 100,000
(45200 means 45.2%), and you can send at most 1,000 `ConsumptionUsageEvent` objects. Values outside these limits throw
an `InvalidArgumentException` before the request is sent.

```php
use Imdhemy\GooglePlay\Order\Model\CoarseLocation;
use Imdhemy\GooglePlay\Order\Model\ConsumptionUsageEvent;

$reviewRefundOrder->execute(new ReviewRefundOrderRequest(
    packageName: 'com.example.app',
    orderId: 'GPA.1234-5678-9012-34567',
    pendingRefundToken: $pendingRefundToken,
    sampleContentProvided: true,
    refundPreference: RefundPreference::DECLINE,
    consumptionPercentageMilliunits: 45200,
    consumptionUsageEvents: [
        new ConsumptionUsageEvent(
            obfuscatedAccountId: $obfuscatedAccountId,
            consumptionTime: '2014-10-02T15:01:23Z',
            consumptionItemDescription: 'Watched episode 3',
            location: new CoarseLocation(regionCode: 'ES'),
        ),
    ],
));
```

A successful review returns nothing. If Google Play answers with an unsuccessful status, `execute()` throws
`Imdhemy\GooglePlay\Exception\UnexpectedResponseException`, which exposes the request and the response.
