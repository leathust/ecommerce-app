@extends('admin.layout')

@section('content')
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 page-header">
    <div>
      <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
        <h1 class="h3 mb-0">FAQ</h1>
        <span class="badge text-bg-primary">{{ number_format($faqs->total()) }} mục</span>
      </div>
      <p class="text-muted mb-0">Danh sách câu hỏi thường gặp theo nội dung, trạng thái và thứ tự hiển thị.</p>
    </div>
    @if(Route::has('admin.faqs.create'))
      @can('faqs.create')
        <a class="btn btn-primary" href="{{ route('admin.faqs.create') }}"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Thêm FAQ</a>
      @endcan
    @endif
  </div>

  @if (session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert alert-danger" role="alert">
      @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
  @endif

  <section class="m-card mb-4" aria-labelledby="faq-filter-title">
    <header class="m-card__header">
      <h2 class="m-card__title" id="faq-filter-title">Tìm kiếm và lọc</h2>
    </header>
    <form action="{{ route('admin.faqs.index') }}" method="GET" class="row g-3 align-items-end">
      <div class="col-12 col-lg-7">
        <label class="form-label" for="faq-search">Tìm kiếm</label>
        <input id="faq-search" class="form-control" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Câu hỏi hoặc câu trả lời VI/EN...">
      </div>
      <div class="col-12 col-md-5 col-lg-3">
        <label class="form-label" for="faq-status">Trạng thái</label>
        <select id="faq-status" class="form-select" name="status">
          <option value="">Tất cả trạng thái</option>
          <option value="published" @selected(($filters['status'] ?? '') === 'published')>Published</option>
          <option value="unpublished" @selected(($filters['status'] ?? '') === 'unpublished')>Unpublished</option>
        </select>
      </div>
      <div class="col-12 col-lg-2 d-flex gap-2">
        <button class="btn btn-primary flex-grow-1" type="submit"><i class="fa-solid fa-filter" aria-hidden="true"></i><span class="ms-1">Lọc</span></button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.faqs.index') }}" aria-label="Xóa bộ lọc"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></a>
      </div>
    </form>
  </section>

  <section class="m-card" aria-labelledby="faq-list-title">
    <header class="m-card__header">
      <div>
        <h2 class="m-card__title" id="faq-list-title">Danh sách FAQ</h2>
        <p class="m-card__subtitle mb-0">Sắp xếp theo thứ tự hiển thị, sau đó theo ID.</p>
      </div>
    </header>
    <div class="table-responsive">
      <table class="m-table table align-middle faq-table">
        <caption class="visually-hidden">Danh sách FAQ, trạng thái và thứ tự hiển thị</caption>
        <thead>
          <tr><th scope="col">#</th><th scope="col">Nội dung</th><th scope="col">Thứ tự</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr>
        </thead>
        <tbody>
          @forelse ($faqs as $faq)
            <tr>
              <td data-label="#">{{ $faq->id }}</td>
              <td data-label="Nội dung">
                <strong>{{ $faq->question_vi }}</strong>
                <div class="text-muted small">{{ $faq->question_en }}</div>
                <div class="faq-table__answer small mt-2">{{ \Illuminate\Support\Str::limit($faq->answer_vi, 160) }}</div>
              </td>
              <td data-label="Thứ tự">{{ $faq->sort_order }}</td>
              <td data-label="Trạng thái"><span class="badge {{ $faq->status ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $faq->status ? 'Published' : 'Unpublished' }}</span></td>
              <td data-label="Thao tác">
                <div class="d-flex flex-wrap gap-2">
                  @can('faqs.update')<a class="btn btn-sm btn-outline-primary" href="{{ route('admin.faqs.edit', $faq) }}"><i class="fa-solid fa-pen" aria-hidden="true"></i><span class="ms-1">Sửa</span></a>@endcan
                  @can('faqs.delete')<form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}" data-confirm-title="Xóa FAQ" data-confirm-message="Xóa vĩnh viễn FAQ này?" data-confirm-button="Xóa FAQ">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit"><i class="fa-solid fa-trash" aria-hidden="true"></i><span class="ms-1">Xóa</span></button></form>@endcan
                  @cannot('faqs.update') @cannot('faqs.delete')<span class="small text-muted">Chỉ xem</span>@endcannot @endcannot
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center py-5 text-muted"><i class="fa-regular fa-circle-question d-block fs-2 mb-2" aria-hidden="true"></i>Không tìm thấy FAQ phù hợp.<div class="small mt-1">Hãy thử thay đổi từ khóa hoặc trạng thái.</div></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="mt-4">{{ $faqs->links() }}</div>
  </section>
@endsection
