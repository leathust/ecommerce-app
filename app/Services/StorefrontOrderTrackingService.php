<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class StorefrontOrderTrackingService
{
    public function recentOrders(?User $customer): Collection
    {
        if (! $customer || ! $customer->isCustomer() || ! $customer->isActive()) {
            return new Collection();
        }

        return Order::query()
            ->where('user_id', $customer->getKey())
            ->with(['items', 'statusHistories'])
            ->latest('created_at')
            ->latest('id')
            ->limit(5)
            ->get();
    }

    public function findForLookup(string $orderCode, string $identifier, ?User $customer = null): ?Order
    {
        if ($customer?->isAdmin()) {
            return null;
        }

        $orderCode = strtoupper(trim($orderCode));
        $identifier = trim($identifier);

        if ($orderCode === '' || $identifier === '') {
            return null;
        }

        $order = Order::query()
            ->where('order_code', $orderCode)
            ->with(['items', 'statusHistories'])
            ->first();

        if (! $order) {
            return null;
        }

        if ($customer && $customer->isCustomer() && $customer->isActive()
            && (int) $order->user_id === (int) $customer->getKey()) {
            return $order;
        }

        $normalizedIdentifier = $this->normalizeIdentifier($identifier);
        $email = $order->recipient_email ? strtolower(trim($order->recipient_email)) : null;
        $phone = $order->recipient_phone ? $this->normalizePhone($order->recipient_phone) : null;

        if (($email && filter_var($identifier, FILTER_VALIDATE_EMAIL) && hash_equals($email, strtolower($identifier)))
            || ($phone && $normalizedIdentifier !== '' && hash_equals($phone, $normalizedIdentifier))) {
            return $order;
        }

        return null;
    }

    private function normalizeIdentifier(string $identifier): string
    {
        return filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? strtolower(trim($identifier))
            : $this->normalizePhone($identifier);
    }

    private function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }
}
