<?php

namespace App\Services;

use App\Models\Faq;
use Illuminate\Support\Collection;

class StorefrontHelpService
{
    public function faqs(string $locale): Collection
    {
        return Faq::query()
            ->where('status', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (Faq $faq) use ($locale): array {
                $question = $locale === 'en' ? trim($faq->question_en) : trim($faq->question_vi);
                $answer = $locale === 'en' ? trim($faq->answer_en) : trim($faq->answer_vi);

                return [
                    'question' => $question !== '' ? $question : ($locale === 'en' ? $faq->question_vi : $faq->question_en),
                    'answer' => $answer !== '' ? $answer : ($locale === 'en' ? $faq->answer_vi : $faq->answer_en),
                ];
            });
    }
}
