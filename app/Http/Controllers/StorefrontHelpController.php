<?php

namespace App\Http\Controllers;

use App\Services\StorefrontHelpService;
use Illuminate\View\View;

class StorefrontHelpController extends Controller
{
    public function index(StorefrontHelpService $help): View
    {
        return view('frontend.help', [
            'faqs' => $help->faqs(app()->getLocale()),
        ]);
    }
}
