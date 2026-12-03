@extends('admin.layout')

@section('content')
  @php($isPublished = filter_var(old('status', $faq->status), FILTER_VALIDATE_BOOLEAN))
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 page-header">
    <div>
      <h1 class="h3 mb-1">{{ $faq->exists ? 'Cập nhật FAQ' : 'Thêm FAQ' }}</h1>
      <p class="text-muted mb-0">Nội dung song ngữ hiển thị trên Trung tâm trợ giúp.</p>
    </div>
    <a class="btn btn-outline-secondary" href="{{ route('admin.faqs.index') }}"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Danh sách</a>
  </div>

  @if ($errors->any())
    <div class="alert alert-danger" role="alert" tabindex="-1">
      <strong>Không thể lưu FAQ.</strong>
      <ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
  @endif

  <form method="POST" action="{{ $faq->exists ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}" novalidate>
    @csrf
    @if ($faq->exists) @method('PUT') @endif

    <section class="m-card mb-4" aria-labelledby="faq-content-title">
      <header class="m-card__header">
        <div>
          <h2 class="m-card__title" id="faq-content-title">Nội dung FAQ</h2>
          <p class="m-card__subtitle mb-0">Cả bốn trường là bắt buộc; chỉ nhận plain text, không nhận HTML.</p>
        </div>
      </header>
      <div class="row g-4">
        @foreach (['vi' => 'Tiếng Việt', 'en' => 'English'] as $locale => $label)
          <div class="col-12 col-xl-6">
            <div class="faq-form__locale h-100">
              <h3 class="h6 border-bottom pb-2 mb-3">{{ $label }}</h3>
              <div class="mb-3">
                <label class="form-label" for="question_{{ $locale }}">Câu hỏi {{ $locale === 'vi' ? 'VI' : 'EN' }} <span aria-hidden="true">*</span></label>
                <input class="form-control @error('question_'.$locale) is-invalid @enderror" id="question_{{ $locale }}" name="question_{{ $locale }}" maxlength="500" value="{{ old('question_'.$locale, $faq->{'question_'.$locale}) }}" required aria-describedby="question_{{ $locale }}_help">
                <div class="form-text" id="question_{{ $locale }}_help">Tối đa 500 ký tự.</div>
                @error('question_'.$locale)<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div>
                <label class="form-label" for="answer_{{ $locale }}">Câu trả lời {{ $locale === 'vi' ? 'VI' : 'EN' }} <span aria-hidden="true">*</span></label>
                <textarea class="form-control @error('answer_'.$locale) is-invalid @enderror" id="answer_{{ $locale }}" name="answer_{{ $locale }}" rows="8" maxlength="10000" required aria-describedby="answer_{{ $locale }}_help">{{ old('answer_'.$locale, $faq->{'answer_'.$locale}) }}</textarea>
                <div class="form-text" id="answer_{{ $locale }}_help">Tối đa 10.000 ký tự, không chèn thẻ HTML.</div>
                @error('answer_'.$locale)<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
            </div>
          </div>
        @endforeach
      </div>
    </section>

    <section class="m-card mb-4" aria-labelledby="faq-publish-title">
      <header class="m-card__header">
        <div>
          <h2 class="m-card__title" id="faq-publish-title">Xuất bản và thứ tự</h2>
          <p class="m-card__subtitle mb-0">FAQ published sẽ xuất hiện trên Help theo thứ tự tăng dần.</p>
        </div>
      </header>
      <div class="row g-3 align-items-end">
        <div class="col-12 col-md-4">
          <label class="form-label" for="sort_order">Thứ tự hiển thị <span aria-hidden="true">*</span></label>
          <input class="form-control @error('sort_order') is-invalid @enderror" type="number" id="sort_order" name="sort_order" min="0" max="100000" value="{{ old('sort_order', $faq->sort_order ?? 0) }}" required>
          @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-8">
          <input type="hidden" name="status" value="0">
          <div class="form-check form-switch faq-form__status">
            <input class="form-check-input @error('status') is-invalid @enderror" type="checkbox" id="status" name="status" value="1" @checked($isPublished) aria-describedby="status-help">
            <label class="form-check-label" for="status">Published / hiển thị trên Help</label>
            <div class="form-text" id="status-help">Tắt để lưu nháp mà không hiển thị cho khách hàng.</div>
            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
        </div>
      </div>
    </section>

    <div class="d-flex flex-wrap gap-2">
      <button class="btn btn-primary" type="submit"><i class="fa-solid fa-save me-1" aria-hidden="true"></i>{{ $faq->exists ? 'Lưu thay đổi' : 'Tạo FAQ' }}</button>
      <a class="btn btn-secondary" href="{{ route('admin.faqs.index') }}">Hủy</a>
    </div>
  </form>
@endsection
