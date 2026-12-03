  <!-- Header -->
  <header class="site-header">
    <div class="container">
      <a href="{{ Route('home') }}" class="brand">
        @if($storefrontSettings['logo_url'])
          <img src="{{ $storefrontSettings['logo_url'] }}" alt="{{ $storefrontSettings['name'] }}" style="max-width:180px;max-height:48px;object-fit:contain">
        @endif 
          {{-- <span class="brand-mark">{{ $storefrontSettings['initial'] }}</span> --}}
          {{ $storefrontSettings['name'] }}
      </a>

      <form class="search" role="search" action="{{ route('shop') }}" method="GET" data-search-form data-suggestions-url="{{ route('storefront.search.suggestions') }}">
        <input type="search" name="q" value="{{ request()->routeIs('shop') ? request()->query('q', '') : '' }}" placeholder="{{ __('frontend.header.search_placeholder') }}" aria-label="{{ __('frontend.header.search_aria') }}" autocomplete="off" data-search-input data-loading-text="{{ __('frontend.header.search_loading') }}" data-no-results-text="{{ __('frontend.header.search_no_results') }}" data-error-text="{{ __('frontend.header.search_error') }}" data-result-count-text="{{ __('frontend.header.search_result_count') }}" role="combobox" aria-autocomplete="list" aria-controls="storefront-search-suggestions" aria-expanded="false" />
        <button type="submit" aria-label="{{ __('frontend.header.search_button') }}">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
        </button>
        <div class="search-suggestions" data-search-suggestions hidden>
          <div class="search-suggestions__status" data-search-status role="status" aria-live="polite"></div>
          <div class="search-suggestions__loading" data-search-loading hidden aria-hidden="true">
            <span class="search-suggestions__spinner" aria-hidden="true"></span>
            <span>{{ __('frontend.header.search_loading') }}</span>
          </div>
          <ul id="storefront-search-suggestions" class="search-suggestions__list" data-search-list role="listbox" aria-label="{{ __('frontend.header.search_suggestions') }}"></ul>
        </div>
      </form>

      <div class="icon-row">
        <a href="{{ Route('account') }}" class="icon-btn" aria-label="Account">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-7 8-7s8 3 8 7"/></svg>
        </a>
        <a href="{{ route('wishlist.index') }}" class="icon-btn" aria-label="{{ __('frontend.wishlist.title') }}" data-wishlist-link>
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
          @if (($storefrontWishlistCount ?? 0) > 0)
            <span class="count" data-wishlist-count>{{ $storefrontWishlistCount }}</span>
          @endif
        </a>
        <a href="{{ route('cart') }}" class="icon-btn icon-btn--cart" aria-label="{{ __('frontend.cart.title') }}" data-cart-link>
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2l-2 5v13a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7l-2-5z"/><path d="M4 7h16"/><path d="M16 11a4 4 0 0 1-8 0"/></svg>
          @if (($storefrontCartCount ?? 0) > 0)
            <span class="count" data-cart-count>{{ $storefrontCartCount }}</span>
          @endif
        </a>
        <button class="nav-toggle" aria-label="Open menu" aria-expanded="false">≡</button>
      </div>
    </div>
  </header>
