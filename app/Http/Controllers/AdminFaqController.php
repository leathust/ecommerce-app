<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminFaqIndexRequest;
use App\Http\Requests\SaveFaqRequest;
use App\Models\Faq;
use App\Services\AdminFaqService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminFaqController extends Controller
{
    public function create(): View
    {
        return view('admin.faqs.form', [
            'faq' => new Faq([
                'sort_order' => 0,
                'status' => true,
            ]),
        ]);
    }

    public function edit(Faq $faq): View
    {
        return view('admin.faqs.form', compact('faq'));
    }

    public function index(AdminFaqIndexRequest $request): View
    {
        $filters = $request->validated();
        $search = trim((string) ($filters['q'] ?? ''));

        $faqs = Faq::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function (Builder $query) use ($like): void {
                    $query->where('question_vi', 'like', $like)
                        ->orWhere('question_en', 'like', $like)
                        ->orWhere('answer_vi', 'like', $like)
                        ->orWhere('answer_en', 'like', $like);
                });
            })
            ->when(($filters['status'] ?? null) !== null, function (Builder $query) use ($filters): void {
                $query->where('status', $filters['status'] === 'published');
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.faqs.index', [
            'faqs' => $faqs,
            'filters' => $filters,
        ]);
    }

    public function store(SaveFaqRequest $request, AdminFaqService $service): RedirectResponse
    {
        $service->create($request->user(), $request->validated(), $request);

        return redirect()->route('admin.faqs.index')->with('success', 'Đã tạo FAQ.');
    }

    public function update(SaveFaqRequest $request, Faq $faq, AdminFaqService $service): RedirectResponse
    {
        $service->update($request->user(), $faq, $request->validated(), $request);

        return redirect()->route('admin.faqs.index')->with('success', 'Đã cập nhật FAQ.');
    }

    public function destroy(Request $request, Faq $faq, AdminFaqService $service): RedirectResponse
    {
        $service->delete($request->user(), $faq, $request);

        return redirect()->route('admin.faqs.index')->with('success', 'Đã xóa FAQ.');
    }
}
