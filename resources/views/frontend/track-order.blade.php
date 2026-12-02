@extends('frontend.layout')

@section('title', __('frontend.track_order.title').' | '.$storefrontSettings['name'])
@section('meta_description', __('frontend.track_order.intro'))
@section('robots', 'noindex,nofollow')

@section('content')
<main id="main" class="account-page">
  <div class="container account-shell">
    <header class="account-hero" aria-labelledby="track-order-title">
      <h1 id="track-order-title">{{ __('frontend.track_order.title') }}</h1>
      <p>{{ __('frontend.track_order.intro') }}</p>
    </header>

    <section class="account-panel" aria-labelledby="track-form-title">
      <div class="account-panel__heading">
        <span class="account-section-icon" aria-hidden="true">#</span>
        <div><h2 id="track-form-title">{{ __('frontend.track_order.title') }}</h2><p>{{ __('frontend.track_order.identifier_hint') }}</p></div>
      </div>
      @if ($errors->has('lookup'))
        <div class="form-alert form-alert--error" role="alert">{{ $errors->first('lookup') }}</div>
      @endif
      @if ($errors->has('order_code') || $errors->has('identifier'))
        <div class="form-alert form-alert--error" role="alert">{{ $errors->first('order_code') ?: $errors->first('identifier') }}</div>
      @endif
      <form method="POST" action="{{ route('track-order.lookup') }}" class="account-form">
        @csrf
        <div class="field-row">
          <div class="field">
            <label for="track-order-code">{{ __('frontend.track_order.order_code') }}</label>
            <input id="track-order-code" name="order_code" value="{{ old('order_code') }}" maxlength="50" autocomplete="off" required>
          </div>
          <div class="field">
            <label for="track-order-identifier">{{ __('frontend.track_order.identifier') }}</label>
            <input id="track-order-identifier" name="identifier" value="{{ old('identifier') }}" maxlength="255" autocomplete="email" required>
          </div>
        </div>
        <button class="btn btn--indigo" type="submit">{{ __('frontend.track_order.lookup') }} →</button>
      </form>
    </section>

    @if ($trackedOrder)
      @include('frontend.track-order-result', ['order' => $trackedOrder])
    @endif

    @if ($orders->isNotEmpty())
      <section class="account-panel" aria-labelledby="recent-orders-title">
        <div class="account-panel__heading"><div><h2 id="recent-orders-title">{{ __('frontend.track_order.recent_title') }}</h2></div></div>
        <div class="field-row">
          @foreach ($orders as $order)
            <article class="account-panel" style="margin:0; border:1px solid var(--border);">
              <h3 style="margin-top:0">{{ $order['order_code'] }}</h3>
              <p>{{ $order['status_label'] }} · {{ $order['created_at'] }}</p>
              <p><strong>{{ __('frontend.track_order.total') }}:</strong> {{ number_format((float) $order['total_amount'], 0, ',', '.') }}</p>
            </article>
          @endforeach
        </div>
      </section>
    @elseif (auth()->check() && auth()->user()->isCustomer() && auth()->user()->isActive())
      <p class="form-alert" role="status">{{ __('frontend.track_order.empty_recent') }}</p>
    @endif
  </div>
</main>
@endsection
