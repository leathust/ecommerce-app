<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrackOrderRequest;
use App\Services\StorefrontOrderTrackingService;
use App\Support\StorefrontOrderPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StorefrontOrderTrackingController extends Controller
{
    public function index(Request $request, StorefrontOrderTrackingService $tracking, StorefrontOrderPresenter $presenter): Response
    {
        $orders = $tracking->recentOrders($request->user());

        return response()->view('frontend.track-order', [
            'orders' => $orders->map(fn ($order): array => $presenter->present($order)),
            'trackedOrder' => $request->session()->get('tracked_order'),
        ])->header('Cache-Control', 'no-store, private')->header('Vary', 'Cookie');
    }

    public function lookup(TrackOrderRequest $request, StorefrontOrderTrackingService $tracking, StorefrontOrderPresenter $presenter): RedirectResponse
    {
        $order = $tracking->findForLookup(
            $request->string('order_code')->toString(),
            $request->string('identifier')->toString(),
            $request->user(),
        );

        if (! $order) {
            return redirect()->route('track-order')->withInput()->withErrors([
                'lookup' => __('frontend.track_order.lookup_failed'),
            ])->header('Cache-Control', 'no-store, private');
        }

        return redirect()->route('track-order')->with('tracked_order', $presenter->present($order))
            ->header('Cache-Control', 'no-store, private');
    }
}
