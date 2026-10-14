<?php

namespace WooNinja\ThinkificSaloon\Services;

use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Response;
use WooNinja\ThinkificSaloon\DataTransferObjects\ExternalOrders\CreateExternalOrder;
use WooNinja\ThinkificSaloon\DataTransferObjects\ExternalOrders\ExternalOrder;
use WooNinja\ThinkificSaloon\DataTransferObjects\ExternalOrders\ExternalOrderTransaction;
use WooNinja\ThinkificSaloon\Requests\ExternalOrders\Create;
use WooNinja\ThinkificSaloon\Requests\ExternalOrders\Purchase;
use WooNinja\ThinkificSaloon\Requests\ExternalOrders\Refund;

class ExternalOrderService extends Resource
{

    /**
     * Create a new External Order
     * @see https://developers.thinkific.com/api/api-documentation/#/External%20Orders/createExternalOrder
     *
     * @param CreateExternalOrder $order
     * @return ExternalOrder
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function create(CreateExternalOrder $order): ExternalOrder
    {
        return $this->connector
            ->send(new Create($order))
            ->dtoOrFail();
    }

    /**
     * Create a purchase transaction for an External Order
     * @see https://developers.thinkific.com/api/api-documentation/#/External%20Orders/createExternalOrderTransactionPurchase
     *
     * @param int $external_order_id
     * @param ExternalOrderTransaction $transaction
     * @return Response
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function purchase(int $external_order_id, ExternalOrderTransaction $transaction): Response
    {
        return $this->connector
            ->send(new Purchase($external_order_id, $transaction));
    }

    /**
     * Create a refund transaction for an External Order
     * @see https://developers.thinkific.com/api/api-documentation/#/External%20Orders/createExternalOrderTransactionRefund
     *
     * @param int $external_order_id
     * @param ExternalOrderTransaction $transaction
     * @return Response
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function refund(int $external_order_id, ExternalOrderTransaction $transaction): Response
    {
        return $this->connector
            ->send(new Refund($external_order_id, $transaction));
    }

}
