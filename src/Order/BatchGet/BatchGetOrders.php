<?php

declare(strict_types=1);

namespace Imdhemy\GooglePlay\Order\BatchGet;

use GuzzleHttp\Psr7\Query;
use GuzzleHttp\Psr7\Request;
use Imdhemy\GooglePlay\Domain\Serializer\NormalizerInterface;
use Imdhemy\GooglePlay\Exception\UnexpectedResponseException;
use Imdhemy\GooglePlay\Order\Model\Order;
use JsonException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;

/**
 * Gets order details for a list of orders.
 *
 * @see https://developers.google.com/android-publisher/api-ref/rest/v3/orders/batchget
 */
final readonly class BatchGetOrders
{
    private const string ENDPOINT = 'https://androidpublisher.googleapis.com/androidpublisher/v3/applications/{packageName}/orders:batchGet';

    public function __construct(
        private ClientInterface $client,
        private NormalizerInterface $normalizer,
    ) {
    }

    /**
     * @throws UnexpectedResponseException When the API returns a non-success response
     * @throws ClientExceptionInterface    When the request cannot be sent
     * @throws JsonException               When the response body is not valid JSON
     */
    public function execute(BatchGetOrdersRequest $batchGetOrdersRequest): BatchGetOrdersResponse
    {
        $uri = str_replace(
            search: '{packageName}',
            replace: $batchGetOrdersRequest->packageName,
            subject: self::ENDPOINT
        ).'?'.Query::build(['orderIds' => $batchGetOrdersRequest->orderIds]);

        $request = new Request(method: 'GET', uri: $uri);
        $response = $this->client->sendRequest($request);

        UnexpectedResponseException::assertSuccessfulResponse(
            request: $request,
            response: $response,
            operation: 'orders.batchget',
        );

        $body = (string)$response->getBody();
        /** @var array{orders?: list<array<string, mixed>>} $payload */
        $payload = json_decode($body, true, flags: JSON_THROW_ON_ERROR);

        return new BatchGetOrdersResponse(
            orders: array_map(
                callback: fn (array $order): Order => $this->normalizer->normalize(data: $order, type: Order::class),
                array: $payload['orders'] ?? [],
            ),
            body: $body,
        );
    }
}
