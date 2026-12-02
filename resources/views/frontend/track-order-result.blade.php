<section class="account-panel" aria-labelledby="tracked-order-title">
  <div class="account-panel__heading">
    <span class="account-section-icon" aria-hidden="true">✓</span>
    <div><h2 id="tracked-order-title">{{ __('frontend.track_order.result_title') }} · {{ $order['order_code'] }}</h2><p>{{ $order['created_at'] }}</p></div>
  </div>
  <div class="field-row">
    <div><strong>{{ __('frontend.track_order.status') }}</strong><p>{{ $order['status_label'] }}</p></div>
    <div><strong>{{ __('frontend.track_order.payment') }}</strong><p>{{ $order['payment_status_label'] }} · {{ $order['payment_method_label'] }}</p></div>
    <div><strong>{{ __('frontend.track_order.recipient') }}</strong><p>{{ $order['recipient_name'] }} · {{ $order['recipient_phone'] }}</p></div>
    <div><strong>{{ __('frontend.track_order.address') }}</strong><p>{{ $order['shipping_address'] ?: '—' }}</p></div>
  </div>
  <h3>{{ __('frontend.track_order.items') }}</h3>
  <ul>
    @foreach ($order['items'] as $item)
      <li>{{ $item['name'] }} × {{ $item['quantity'] }}</li>
    @endforeach
  </ul>
  <p><strong>{{ __('frontend.track_order.total') }}:</strong> {{ number_format((float) $order['total_amount'], 0, ',', '.') }}</p>
  <h3>{{ __('frontend.track_order.timeline') }}</h3>
  <ol>
    @forelse ($order['history'] as $event)
      <li><strong>{{ $event['label'] }}</strong> · {{ $event['created_at'] }} @if($event['note']) — {{ $event['note'] }} @endif</li>
    @empty
      <li>{{ $order['status_label'] }} · {{ $order['created_at'] }}</li>
    @endforelse
  </ol>
  <p>{{ __('frontend.track_order.contact_hint') }} <a href="{{ route('contact', ['reason' => 'order', 'order_code' => $order['order_code']]) }}">{{ __('frontend.track_order.contact') }}</a></p>
</section>
