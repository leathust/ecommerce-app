<?php

namespace App\Services;

use App\Models\Faq;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class AdminFaqService
{
    private const FIELDS = [
        'question_vi', 'question_en', 'answer_vi', 'answer_en', 'sort_order', 'status',
    ];

    public function __construct(private readonly AdminAuditService $audit) {}

    /** @param array<string, mixed> $attributes */
    public function create(User $actor, array $attributes, ?Request $request = null): Faq
    {
        $actor->can('faqs.create') || abort(403);
        $attributes = Arr::only($attributes, self::FIELDS);

        return DB::transaction(function () use ($actor, $attributes, $request): Faq {
            $faq = Faq::create($attributes);
            $this->audit->record($actor, 'faq.created', $faq, [], ['faq' => $this->snapshot($faq)], $request);

            return $faq;
        });
    }

    /** @param array<string, mixed> $attributes */
    public function update(User $actor, Faq $faq, array $attributes, ?Request $request = null): Faq
    {
        $actor->can('faqs.update') || abort(403);
        $attributes = Arr::only($attributes, self::FIELDS);

        return DB::transaction(function () use ($actor, $faq, $attributes, $request): Faq {
            $locked = Faq::query()->whereKey($faq)->lockForUpdate()->firstOrFail();
            $before = $this->snapshot($locked);
            $locked->update($attributes);
            $this->audit->record($actor, 'faq.updated', $locked, ['faq' => $before], ['faq' => $this->snapshot($locked)], $request);

            return $locked;
        });
    }

    public function delete(User $actor, Faq $faq, ?Request $request = null): void
    {
        $actor->can('faqs.delete') || abort(403);

        DB::transaction(function () use ($actor, $faq, $request): void {
            $locked = Faq::query()->whereKey($faq)->lockForUpdate()->firstOrFail();
            $this->audit->record($actor, 'faq.deleted', $locked, ['faq' => $this->snapshot($locked)], [], $request);
            $locked->delete();
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(Faq $faq): array
    {
        return Arr::only($faq->getAttributes(), self::FIELDS);
    }
}
