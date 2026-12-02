<?php

namespace App\Support;

use App\Models\Order;

class StorefrontOrderPresenter
{
    /** @return array<string, mixed> */
    public function present(Order $order): array
    {
        $history = $order->relationLoaded('statusHistories') ? $order->statusHistories : $order->statusHistories()->get();

        return [
            'order_code' => $order->order_code,
            'status' => $order->status,
            'status_label' => Order::STATUSES[$order->status] ?? $order->status,
            'payment_status' => $order->payment_status,
            'payment_status_label' => Order::PAYMENT_STATUSES[$order->payment_status] ?? $order->payment_status,
            'payment_method_label' => Order::PAYMENT_METHODS[$order->payment_method] ?? $order->payment_method,
            'created_at' => optional($order->created_at)->format('d/m/Y H:i'),
            'total_amount' => (string) $order->total_amount,
            'recipient_name' => $order->recipient_name,
            'recipient_phone' => $this->maskPhone($order->recipient_phone),
            'shipping_address' => $this->maskAddress($order->shipping_address),
            'items' => $order->items->map(fn ($item): array => [
                'name' => $item->product_name,
                'quantity' => (int) $item->quantity,
                'total_price' => (string) $item->total_price,
            ])->values()->all(),
            'history' => $history->map(fn ($entry): array => [
                'status' => $entry->to_status,
                'label' => Order::STATUSES[$entry->to_status] ?? $entry->to_status,
                'note' => $entry->note,
                'created_at' => optional($entry->created_at)->format('d/m/Y H:i'),
            ])->values()->all(),
        ];
    }

    private function maskPhone(?string $phone): string
    {
        $phone = trim((string) $phone);
        if ($phone === '' || strlen($phone) < 4) {
            return $phone;
        }

        return substr($phone, 0, 3).'****'.substr($phone, -2);
    }

    private function maskAddress(?string $address): string
    {
        $address = trim((string) $address);
        if ($address === '') {
            return '';
        }

        return mb_strlen($address) > 24 ? mb_substr($address, 0, 24).'…' : $address;
    }
}
