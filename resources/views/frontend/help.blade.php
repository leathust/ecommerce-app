@extends('frontend.layout')

@section('title', __('frontend.help_page.title').' | '.$storefrontSettings['name'])
@section('meta_description', __('frontend.help_page.intro'))

@section('content')
<main id="main" class="help-page">
  <div class="container help-shell">
    <header class="help-hero" aria-labelledby="help-title">
      <div class="help-hero__copy">
        <span class="help-kicker"><span class="help-kicker__dot"></span>{{ __('frontend.Help') }}</span>
        <h1 id="help-title">{{ __('frontend.help_page.title') }}</h1>
        <p>{{ __('frontend.help_page.intro') }}</p>
      </div>
      <div class="help-hero__mark" aria-hidden="true">
        <span>?</span>
        <i></i><i></i><i></i>
      </div>
    </header>

    <section class="help-search" aria-labelledby="help-search-title">
      <div class="help-search__label">
        <span class="help-search__icon" aria-hidden="true">⌕</span>
        <div><h2 id="help-search-title">{{ __('frontend.help_page.search') }}</h2><p>{{ __('frontend.help_page.search_placeholder') }}</p></div>
      </div>
      <label class="sr-only" for="faq-search">{{ __('frontend.help_page.search') }}</label>
      <input id="faq-search" type="search" placeholder="{{ __('frontend.help_page.search_placeholder') }}" data-faq-search>
    </section>

    <div class="help-layout">
      <section class="help-faq" aria-labelledby="faq-title">
        <div class="help-section-heading">
          <div><span class="help-section-heading__eyebrow">FAQ</span><h2 id="faq-title">{{ __('frontend.help_page.faq_title') }}</h2></div>
          <span class="help-count">{{ $faqs->count() }}</span>
        </div>
        @if ($faqs->isEmpty())
          <p class="help-empty" role="status">{{ __('frontend.help_page.empty') }}</p>
        @else
          <div class="help-faq-list" data-faq-list>
            @foreach ($faqs as $faq)
              <details class="help-faq-item" data-faq-item>
                <summary><span class="help-faq-item__number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span class="help-faq-item__question">{{ $faq['question'] }}</span><span class="help-faq-item__plus" aria-hidden="true"></span></summary>
                <div class="help-faq-item__answer"><p>{{ $faq['answer'] }}</p></div>
              </details>
            @endforeach
          </div>
          <p class="help-empty" data-faq-empty hidden role="status">{{ __('frontend.help_page.no_match') }}</p>
        @endif
      </section>

      <aside class="help-actions" aria-label="{{ __('frontend.Help') }}">
        <section class="help-action help-action--primary">
          <span class="help-action__icon" aria-hidden="true">↗</span>
          <span class="help-action__eyebrow">01</span>
          <h2>{{ __('frontend.help_page.track_title') }}</h2>
          <p>{{ __('frontend.help_page.track_text') }}</p>
          <a class="help-action__link" href="{{ route('track-order') }}">{{ __('frontend.help_page.open_track') }} <span aria-hidden="true">→</span></a>
        </section>
        <section class="help-action help-action--soft">
          <span class="help-action__icon" aria-hidden="true">✦</span>
          <span class="help-action__eyebrow">02</span>
          <h2>{{ __('frontend.help_page.contact_title') }}</h2>
          <p>{{ __('frontend.help_page.contact_text') }}</p>
          <a class="help-action__link" href="{{ route('contact') }}">{{ __('frontend.help_page.open_contact') }} <span aria-hidden="true">→</span></a>
        </section>
      </aside>
    </div>
  </div>
</main>
@push('scripts')
<script>
document.querySelector('[data-faq-search]')?.addEventListener('input', function () {
  const query = this.value.trim().toLowerCase();
  const items = [...document.querySelectorAll('[data-faq-item]')];
  let visible = 0;
  items.forEach(item => { const match = item.textContent.toLowerCase().includes(query); item.hidden = !match; if (match) visible++; });
  const empty = document.querySelector('[data-faq-empty]'); if (empty) empty.hidden = visible > 0;
});
</script>
@endpush
@endsection
