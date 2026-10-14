<?php

namespace WooNinja\ThinkificSaloon\Tests\Unit\Services;

use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use WooNinja\ThinkificSaloon\DataTransferObjects\ExternalOrders\CreateExternalOrder;
use WooNinja\ThinkificSaloon\DataTransferObjects\ExternalOrders\ExternalOrder;
use WooNinja\ThinkificSaloon\DataTransferObjects\ExternalOrders\ExternalOrderTransaction;
use WooNinja\ThinkificSaloon\Requests\ExternalOrders\Create;
use WooNinja\ThinkificSaloon\Requests\ExternalOrders\Purchase;
use WooNinja\ThinkificSaloon\Requests\ExternalOrders\Refund;
use WooNinja\ThinkificSaloon\Services\ExternalOrderService;
use WooNinja\ThinkificSaloon\Tests\TestCase;

class ExternalOrderServiceTest extends TestCase
{
    private function service(): ExternalOrderService
    {
        return new ExternalOrderService($this->service);
    }

    public function test_can_create_external_order(): void
    {
        $this->mockGlobalRequests([
            Create::class => MockResponse::make(['id' => 55], 201),
        ]);

        $order = $this->service()->create(new CreateExternalOrder(
            payment_provider: 'ExternalProvider',
            user_id: 1,
            product_id: 2,
            order_type: 'one-time',
        ));

        $this->assertInstanceOf(ExternalOrder::class, $order);
        $this->assertEquals(55, $order->id);
    }

    public function test_create_sends_correct_endpoint_and_body(): void
    {
        $this->mockGlobalRequests([
            Create::class => MockResponse::make(['id' => 55], 201),
        ]);

        $this->service()->create(new CreateExternalOrder(
            payment_provider: 'ExternalProvider',
            user_id: 1,
            product_id: 2,
            order_type: 'one-time',
            transaction: new ExternalOrderTransaction(
                amount: 10000,
                currency: 'USD',
                reference: '123abc',
            ),
        ));

        MockClient::getGlobal()->assertSent(function (Create $request) {
            $body = $request->body()->all();

            return $request->resolveEndpoint() === 'external_orders'
                && $request->getMethod()->value === 'POST'
                && $body['payment_provider'] === 'ExternalProvider'
                && $body['user_id'] === 1
                && $body['product_id'] === 2
                && $body['order_type'] === 'one-time'
                && $body['transaction'] === [
                    'amount' => 10000,
                    'currency' => 'USD',
                    'reference' => '123abc',
                ];
        });
    }

    public function test_can_create_purchase_transaction(): void
    {
        $this->mockGlobalRequests([
            Purchase::class => MockResponse::make([], 200),
        ]);

        $response = $this->service()->purchase(55, new ExternalOrderTransaction(
            amount: 10000,
            currency: 'USD',
            reference: 'purchase-ref',
        ));

        $this->assertTrue($response->successful());

        MockClient::getGlobal()->assertSent(function (Purchase $request) {
            $body = $request->body()->all();

            return $request->resolveEndpoint() === 'external_orders/55/transactions/purchase'
                && $body === [
                    'amount' => 10000,
                    'currency' => 'USD',
                    'reference' => 'purchase-ref',
                ];
        });
    }

    public function test_can_create_refund_transaction(): void
    {
        $this->mockGlobalRequests([
            Refund::class => MockResponse::make([], 200),
        ]);

        $response = $this->service()->refund(55, new ExternalOrderTransaction(
            amount: 5000,
            currency: 'USD',
            reference: 'refund-ref',
        ));

        $this->assertTrue($response->successful());

        MockClient::getGlobal()->assertSent(function (Refund $request) {
            $body = $request->body()->all();

            return $request->resolveEndpoint() === 'external_orders/55/transactions/refund'
                && $body === [
                    'amount' => 5000,
                    'currency' => 'USD',
                    'reference' => 'refund-ref',
                ];
        });
    }

    public function test_transaction_includes_action_when_provided(): void
    {
        $transaction = new ExternalOrderTransaction(
            amount: 10000,
            currency: 'USD',
            reference: 'ref',
            action: 'purchase',
        );

        $this->assertEquals([
            'amount' => 10000,
            'currency' => 'USD',
            'reference' => 'ref',
            'action' => 'purchase',
        ], $transaction->toArray());
    }
}
