<?php

namespace App\Services;

use App\Repositories\Connection;
use App\Utils\SiteContext;
use DateTimeImmutable;
use DomainException;

final class GourmetToGoOrder
{
    public static function allowed(int $level, int $ownerId): bool
    {
        return $level === 1 && $ownerId === SiteContext::businessOwnerId()
            && SiteContext::siteKey() === SiteContext::DEFAULT_SITE_KEY;
    }

    /** @return array{canonical_id:?int,fee_ids:list<int>} */
    public static function deliveryServices(int $ownerId): array
    {
        $db = new Connection();
        $db->query("SELECT id, LOWER(TRIM(name)) AS name, is_variable, is_archived
            FROM orders_services WHERE id_owner=:owner
            AND LOWER(TRIM(name)) IN ('delivery fee', 'delivery, set up and breakdown fee') ORDER BY id");
        $db->bind(':owner', $ownerId);
        $canonicalId = null;
        $feeIds = [];
        foreach ($db->fetchAll() as $service) {
            $feeIds[] = (int)$service->id;
            if ($canonicalId === null && $service->name === 'delivery fee' && $service->is_variable === 'YES' && !(int)$service->is_archived) {
                $canonicalId = (int)$service->id;
            }
        }
        return ['canonical_id' => $canonicalId, 'fee_ids' => $feeIds];
    }

    public static function withoutDeliveryLines(array $services, array $feeIds, string $idField = 'service'): array
    {
        return array_values(array_filter(
            $services,
            static function ($service) use ($feeIds, $idField): bool {
                $fields = (array)$service;
                return !in_array((int)($fields[$idField] ?? 0), $feeIds, true);
            }
        ));
    }

    public static function withDeliveryFee(mixed $services, int $ownerId, mixed $rawFee): array
    {
        if (!is_scalar($rawFee) || !preg_match('/^(?:\d{1,8}(?:\.\d{0,2})?|\.\d{1,2})$/D', (string)$rawFee)) {
            throw new DomainException('Enter a valid Delivery Fee of zero or more.');
        }
        if (!is_array($services)) {
            throw new DomainException('Select at least one food item before saving the order.');
        }
        $setup = self::deliveryServices($ownerId);
        $services = self::withoutDeliveryLines($services, $setup['fee_ids']);
        if ($services === []) {
            throw new DomainException('Select at least one food item before saving the order.');
        }
        foreach ($services as &$service) {
            if (!is_array($service) || (int)($service['service'] ?? 0) < 1 || (int)($service['qty'] ?? 0) < 1) {
                throw new DomainException('Each food item needs a service and a quantity.');
            }
            unset($service['is_delivery_fee']);
        }
        unset($service);

        $fee = (float)$rawFee;
        if ($fee > 0) {
            if ($setup['canonical_id'] === null) {
                throw new DomainException('The Delivery Fee service is unavailable. Check the existing service catalog.');
            }
            $services[] = [
                'service' => $setup['canonical_id'],
                'qty' => 1,
                'subtotal' => $fee,
                'is_variable' => 'YES',
                'variable_price' => $fee,
                'is_delivery_fee' => true,
            ];
        }
        return $services;
    }

    public static function deliveryEnd(string $start): string
    {
        $time = DateTimeImmutable::createFromFormat('!H:i:s', strlen($start) === 5 ? $start . ':00' : $start);
        if (!$time || substr($time->format('H:i:s'), 0, strlen($start)) !== $start) {
            throw new DomainException('Enter the required delivery time.');
        }
        return $time->modify('+15 minutes')->format('H:i:s');
    }
}
