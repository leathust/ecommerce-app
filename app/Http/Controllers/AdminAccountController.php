<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAdminAccountPasswordRequest;
use App\Http\Requests\UpdateAdminAccountProfileRequest;
use App\Models\User;
use App\Services\AdminAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class AdminAccountController extends Controller
{
    public function __construct(private readonly AdminAccountService $accounts) {}

    public function profile(Request $request): View
    {
        /** @var User $admin */
        $admin = $request->user();

        return view('account.profile.profile', [
            'account' => $this->accounts->profile($admin),
        ]);
    }

    public function updateProfile(UpdateAdminAccountProfileRequest $request): JsonResponse|RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $profile = $this->accounts->updateProfile($admin, $request->validated(), $request);
        $message = 'Đã cập nhật hồ sơ tài khoản.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'profile' => Arr::only($profile, [
                    'name',
                    'display_name',
                    'first_name',
                    'last_name',
                    'phone',
                ]),
            ]);
        }

        return redirect()
            ->route('admin.account.profile')
            ->with('success', $message);
    }

    public function updatePassword(UpdateAdminAccountPasswordRequest $request): JsonResponse|RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $this->accounts->updatePassword($admin, $request->validated('password'), $request);
        $request->session()->regenerate();
        $request->session()->regenerateToken();
        $message = 'Đã cập nhật mật khẩu tài khoản.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return redirect()
            ->route('admin.account.profile')
            ->with('success', $message);
    }
}
