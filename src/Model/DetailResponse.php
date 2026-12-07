<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * An acknowledgement whose single field is `detail` rather than `message` —
 * which is why it is not {@see MessageResponse}.
 *
 * Returned by {@see \Suqo\Resource\Webhooks::testDelivery()}, whose 202 says the
 * delivery was enqueued. The delivery itself is asynchronous: a 202 is not
 * evidence that your endpoint answered. That 202 also carries `delivery_id`,
 * the id the test is sent with (the `X-SUQO-Delivery-Id` header and the
 * `delivery_id` body field your endpoint receives), so the two can be matched.
 * Every other `DetailResponse` leaves {@see self::$deliveryId} null.
 */
final class DetailResponse extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly string $detail,
        public readonly ?string $deliveryId,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        return new self(
            Wire::str($wire, 'detail'),
            Wire::nstr($wire, 'delivery_id'),
            $wire,
        );
    }
}
