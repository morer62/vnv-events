<?php

namespace App\Services;

use App\Repositories\Connection;
use App\Repositories\StoreOrderItemsRepository;
use App\Repositories\StoreOrdersRepository;
use App\Repositories\StoreProductsRepository;
use App\Repositories\StoreProductVariationsRepository;
use App\Utils\SiteContext;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use RuntimeException;
use Throwable;

final class VnvManualFoodOrder
{
    public const OWNER = SiteContext::DEFAULT_BUSINESS_OWNER_ID;
    public const SITE = SiteContext::DEFAULT_SITE_KEY;
    public const NAMES = ['GOURMET_TO_GO' => 'Gourmet To Go', 'CORPORATE_BOXED_MEALS' => 'Corporate Boxed Meals'];

    public function __construct(private ?Connection $db = null)
    {
        $this->db ??= new Connection();
    }

    public function options(): array
    {
        $products = new StoreProductsRepository();
        $variations = new StoreProductVariationsRepository();
        $options = array_fill_keys(array_keys(self::NAMES), []);
        foreach (['GOURMET_TO_GO' => 'gourmet-to-go', 'CORPORATE_BOXED_MEALS' => 'corporate-boxed-meals'] as $type => $category) {
            foreach (VnvCommercialCatalog::subdivision($category)['products'] as $slug) {
                $product = $products->getPublicBySlug($slug, self::OWNER, self::SITE);
                if (!$product || $product->site_key !== self::SITE) {
                    continue;
                }
                $active = $variations->getActiveByProduct((int)$product->id);
                if (($product->product_type ?? '') === StoreProductsRepository::PRODUCT_TYPE_VARIABLE) {
                    foreach ($active as $variant) {
                        if ($variant->id_owner !== null && (int)$variant->id_owner !== self::OWNER) {
                            continue;
                        }
                        $options[$type][$product->id . ':' . $variant->id] = [
                            'product' => $product,
                            'variation' => $variant,
                            'price' => $variations->getEffectivePrice($variant),
                        ];
                    }
                } else {
                    $options[$type][$product->id . ':0'] = [
                        'product' => $product,
                        'variation' => null,
                        'price' => $products->getEffectivePrice($product),
                    ];
                }
            }
        }
        return $options;
    }

    public function create(array $fields): int
    {
        $type = (string)($fields['order_type'] ?? '');
        $method = (string)($fields['fulfillment_method'] ?? '');
        if (!isset(self::NAMES[$type]) || !in_array($method, ['PICKUP', 'DELIVERY'], true)) {
            throw new DomainException('Choose an order type and fulfillment method.');
        }
        $read = static fn (string $key, int $max = 255): string =>
            mb_substr(trim(is_string($fields[$key] ?? null) ? $fields[$key] : ''), 0, $max);
        $name = $read('guest_name', 150);
        $email = $read('guest_email', 190);
        $phone = $read('guest_phone', 50);
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '') {
            throw new DomainException('Enter the customer name, email and phone.');
        }

        $gourmet = new GourmetExpressService($this->db);
        $settings = $gourmet->settings(self::OWNER, self::SITE);
        if (!$settings) {
            throw new DomainException('Store scheduling and delivery settings need to be configured.');
        }
        $zone = new DateTimeZone((string)($settings['timezone'] ?? 'America/New_York'));
        $raw = $read('scheduled_date', 10) . 'T' . $read('scheduled_time', 5);
        $when = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $raw, $zone);
        if (!$when || $when->format('Y-m-d\TH:i') !== $raw || $when <= new DateTimeImmutable('now', $zone)) {
            throw new DomainException('Enter a valid future pickup or delivery date and time.');
        }

        $options = $this->options()[$type];
        $lines = [];
        $subtotal = 0.0;
        $products = $fields['product_option'] ?? [];
        $quantities = $fields['quantity'] ?? [];
        if (!is_array($products) || !is_array($quantities) || count($products) > 20) {
            throw new DomainException('Review the product selections.');
        }
        if ($type === 'CORPORATE_BOXED_MEALS' && count(array_filter($products)) !== 1) {
            throw new DomainException('Select the quoted corporate menu and enter the number of meals.');
        }
        foreach ($products as $index => $key) {
            if ($key === '') {
                continue;
            }
            $option = is_string($key) ? ($options[$key] ?? null) : null;
            $quantity = filter_var($quantities[$index] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
            if (!$option || !$quantity) {
                throw new DomainException('Choose an available product and a valid quantity.');
            }
            $price = (float)$option['price'];
            if ($type === 'CORPORATE_BOXED_MEALS' && $read('quoted_unit_price') !== '') {
                $price = self::amount($read('quoted_unit_price'));
                if ($price < (float)$option['price']) {
                    throw new DomainException('The quoted meal price must meet the starting unit price of the selected product.');
                }
            }
            $variant = $option['variation'];
            $minimum = max(1, (int)($variant->min_purchase_qty ?? $option['product']->min_purchase_qty ?? 1));
            $maximum = (int)($variant->max_purchase_qty ?? $option['product']->max_purchase_qty ?? 0);
            if ($price <= 0 || $quantity < $minimum || ($maximum > 0 && $quantity > $maximum)) {
                throw new DomainException('Review the price and quantity boundaries for this product.');
            }
            $lineTotal = round($price * $quantity, 2);
            $subtotal += $lineTotal;
            $lines[] = [
                'id_owner' => self::OWNER,
                'site_key' => self::SITE,
                'id_product' => (int)$option['product']->id,
                'id_product_variation' => $variant ? (int)$variant->id : null,
                'product_name_snapshot' => $option['product']->name,
                'variation_name_snapshot' => $variant->name ?? null,
                'unit_price' => $price,
                'quantity' => $quantity,
                'pricing_mode' => StoreOrderItemsRepository::PRICING_PAYG,
                'line_total' => $lineTotal,
            ];
        }
        if (!$lines || $subtotal <= 0) {
            throw new DomainException('Select at least one priced item.');
        }

        $fee = 0.0;
        $feeSource = null;
        $address = [];
        if ($method === 'DELIVERY') {
            $address = [
                'shipping_address_1' => $read('shipping_address_1'),
                'shipping_address_2' => $read('shipping_address_2'),
                'shipping_city' => $read('shipping_city', 120),
                'shipping_state' => strtoupper($read('shipping_state', 2)),
                'shipping_zip' => $read('shipping_zip', 5),
                'shipping_country' => 'US',
            ];
            if (!$address['shipping_address_1'] || !$address['shipping_city'] || !preg_match('/^[A-Z]{2}$/', $address['shipping_state']) || !preg_match('/^\d{5}$/', $address['shipping_zip'])) {
                throw new DomainException('Enter a complete delivery address and ZIP code.');
            }
            if ($read('delivery_fee') === '') {
                $fee = $gourmet->deliveryZone(self::OWNER, self::SITE, $address['shipping_zip'], $subtotal)['fee'];
                $feeSource = 'NEW_ORDER_ZONE';
            } else {
                $fee = self::amount($read('delivery_fee'));
                $feeSource = 'ADMIN_OVERRIDE';
            }
        }
        $tax = round(($subtotal + $fee) * max(0, (float)($settings['tax_rate_percent'] ?? 7)) / 100, 2);
        $total = round($subtotal + $fee + $tax, 2);
        $orders = new StoreOrdersRepository($this->db);
        $items = new StoreOrderItemsRepository($this->db);
        $this->db->beginTransaction();
        try {
            $created = $orders->add([
                'id_owner' => self::OWNER,
                'site_key' => self::SITE,
                'operational_order_type' => $type,
                'public_token' => $orders->generatePublicToken(),
                'guest_name' => $name,
                'guest_email' => $email,
                'guest_phone' => $phone,
                'pricing_mode' => StoreOrdersRepository::PRICING_PAYG,
                'payment_status' => StoreOrdersRepository::PAYMENT_PENDING,
                'status' => StoreOrdersRepository::STATUS_NEW,
                'fulfillment_method' => $method,
                'delivery_timing' => 'SCHEDULED',
                'requested_delivery_at' => $when->format('Y-m-d H:i:s'),
                'requested_delivery_at_utc' => $when->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
                'requested_delivery_timezone' => $zone->getName(),
                'shipping_instructions' => $read('fulfillment_instructions', 1500),
                'notes' => $read('notes', 2800),
                'items_count' => count($lines),
                'meals_count' => array_sum(array_column($lines, 'quantity')),
                'subtotal' => round($subtotal, 2),
                'discount' => 0,
                'delivery_fee' => $fee,
                'delivery_pricing_source' => $feeSource,
                'tax_total' => $tax,
                'total' => $total,
            ] + $address);
            $id = $orders->getLastId();
            if (!$created || $id < 1) {
                throw new RuntimeException('Could not create the order.');
            }
            foreach ($lines as $line) {
                if (!$items->add(['id_store_order' => $id] + $line)) {
                    throw new RuntimeException('Could not save the order items.');
                }
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            $this->db->rollback();
            throw $error;
        }
    }

    private static function amount(string $money): float
    {
        if (!preg_match('/^\d{1,6}(?:\.\d{1,2})?$/', $money)) {
            throw new DomainException('Enter a valid amount in dollars and cents.');
        }
        return (float)$money;
    }
}
