<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Mail\ContactSubmissionMail;
use App\Models\Contact;
use App\Support\SystemMailMetadata;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class ContactController extends Controller
{
    public function create(Request $request): View
    {
        $reason = (string) $request->query('reason', '');
        $orderCode = trim((string) $request->query('order_code', ''));

        return view('frontend.contact', [
            'reasons' => Contact::REASONS,
            'contactDefaults' => [
                'reason' => array_key_exists($reason, Contact::REASONS) ? $reason : '',
                'order_code' => preg_replace('/[^A-Za-z0-9-]/', '', $orderCode) ? substr(preg_replace('/[^A-Za-z0-9-]/', '', $orderCode), 0, 50) : '',
            ],
        ]);
    }

    public function store(StoreContactRequest $request, SystemMailMetadata $mailMetadata): RedirectResponse
    {
        $contact = Contact::create($request->safe()->except('website'));
        $recipient = $mailMetadata->contactRecipient();

        if ($recipient !== null) {
            try {
                Mail::to($recipient)->send(new ContactSubmissionMail(
                    $contact,
                    $mailMetadata->senderName(),
                ));
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return redirect()
            ->route('contact')
            ->with('success', 'Cảm ơn bạn đã liên hệ. Chúng tôi sẽ phản hồi trong thời gian sớm nhất.');
    }
}
