@extends('admin.layout')

@php
    $profileErrors = $errors->getBag('profile');
    $passwordErrors = $errors->getBag('password');
    $displayName = $account['display_name'] ?: $account['name'];
    $initials = collect(preg_split('/\s+/u', trim((string) $displayName)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $status = (string) ($account['status'] ?? 'unknown');
@endphp

@section('styles')
<style>
    body.app .account-page { max-width: 1120px; margin: 0 auto; }
    body.app .account-page__intro { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 24px; }
    body.app .account-page__intro h1 { margin: 0; color: var(--m-text); font-size: 24px; font-weight: 650; letter-spacing: -0.02em; }
    body.app .account-page__intro p { margin: 5px 0 0; color: var(--m-text-muted); font-size: 13.5px; }
    body.app .account-page__grid { display: grid; grid-template-columns: minmax(220px, .7fr) minmax(0, 1.6fr); gap: 16px; align-items: start; }
    body.app .account-summary { position: sticky; top: 84px; }
    body.app .account-summary__identity { display: flex; align-items: center; gap: 13px; margin-bottom: 20px; }
    body.app .account-avatar { width: 58px; height: 58px; display: grid; place-items: center; flex: 0 0 58px; border-radius: 50%; background: linear-gradient(135deg, var(--m-accent), #7c3aed); color: #fff; font-size: 20px; font-weight: 700; letter-spacing: .04em; }
    body.app .account-summary__name { margin: 0; color: var(--m-text); font-size: 16px; font-weight: 650; overflow-wrap: anywhere; }
    body.app .account-summary__email { display: block; margin-top: 3px; color: var(--m-text-muted); font-size: 12.5px; overflow-wrap: anywhere; }
    body.app .account-summary__meta { display: grid; gap: 12px; margin: 0; }
    body.app .account-summary__meta div { display: grid; gap: 3px; }
    body.app .account-summary__meta dt { color: var(--m-text-faint); font-size: 11px; font-weight: 650; letter-spacing: .06em; text-transform: uppercase; }
    body.app .account-summary__meta dd { margin: 0; color: var(--m-text); font-size: 13px; overflow-wrap: anywhere; }
    body.app .account-status { display: inline-flex; align-items: center; gap: 6px; width: fit-content; padding: 4px 8px; border-radius: 999px; background: var(--m-success-soft); color: var(--m-success); font-size: 12px; font-weight: 600; }
    body.app .account-status::before { width: 6px; height: 6px; border-radius: 50%; background: currentColor; content: ''; }
    body.app .account-page__stack { display: grid; gap: 16px; min-width: 0; }
    body.app .account-card__header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
    body.app .account-card__header h2 { margin: 0; color: var(--m-text); font-size: 15px; font-weight: 650; }
    body.app .account-card__header p { margin: 4px 0 0; color: var(--m-text-muted); font-size: 12.5px; line-height: 1.45; }
    body.app .account-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 16px; }
    body.app .account-form-grid .account-field--full { grid-column: 1 / -1; }
    body.app .account-field { min-width: 0; }
    body.app .account-field label { display: block; margin-bottom: 6px; color: var(--m-text); font-size: 12.5px; font-weight: 600; }
    body.app .account-field input { width: 100%; min-height: 38px; }
    body.app .account-field input[readonly] { background: var(--m-surface-2); color: var(--m-text-muted); cursor: not-allowed; }
    body.app .account-field__hint { margin: 5px 0 0; color: var(--m-text-faint); font-size: 11.5px; line-height: 1.4; }
    body.app .account-field__error { margin: 5px 0 0; color: var(--m-danger); font-size: 11.5px; }
    body.app .account-form-actions { display: flex; align-items: center; justify-content: flex-end; gap: 8px; margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--m-divider); }
    body.app .account-alert { margin-bottom: 16px; padding: 11px 13px; border: 1px solid var(--m-success); border-radius: var(--m-radius-sm); background: var(--m-success-soft); color: var(--m-success); font-size: 13px; }
    body.app .account-alert--error { border-color: color-mix(in srgb, var(--m-danger) 45%, transparent); background: color-mix(in srgb, var(--m-danger) 8%, transparent); color: var(--m-danger); }
    body.app .account-alert ul { margin: 6px 0 0 18px; padding: 0; }
    body.app .account-link-card { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
    body.app .account-link-card__copy { display: flex; align-items: flex-start; gap: 12px; min-width: 0; }
    body.app .account-link-card__icon { display: grid; place-items: center; width: 34px; height: 34px; flex: 0 0 34px; border-radius: 9px; background: var(--m-accent-soft); color: var(--m-accent); }
    body.app .account-link-card__copy h2 { margin: 0; color: var(--m-text); font-size: 14px; font-weight: 650; }
    body.app .account-link-card__copy p { margin: 4px 0 0; color: var(--m-text-muted); font-size: 12.5px; line-height: 1.45; }
    body.app .account-disabled { opacity: .72; }
    body.app .account-disabled .account-link-card__icon { background: var(--m-surface-2); color: var(--m-text-faint); }
    body.app .account-disabled__label { display: inline-flex; align-items: center; gap: 6px; flex: 0 0 auto; color: var(--m-text-faint); font-size: 11.5px; font-weight: 600; }
    @media (max-width: 767.98px) {
        body.app .account-page__intro { align-items: flex-start; margin-bottom: 18px; }
        body.app .account-page__intro h1 { font-size: 21px; }
        body.app .account-page__grid { grid-template-columns: 1fr; }
        body.app .account-summary { position: static; }
    }
    @media (max-width: 575.98px) {
        body.app .account-page__intro { margin-bottom: 14px; }
        body.app .account-form-grid { grid-template-columns: 1fr; gap: 12px; }
        body.app .account-form-grid .account-field--full { grid-column: auto; }
        body.app .account-form-actions { justify-content: stretch; }
        body.app .account-form-actions .m-btn { flex: 1; justify-content: center; }
        body.app .account-link-card { align-items: flex-start; flex-direction: column; }
        body.app .account-link-card .m-btn { width: 100%; justify-content: center; }
    }
</style>
@endsection

@section('content')
<div class="account-page">
    <div class="account-page__intro">
        <div>
            <h1>Account</h1>
            <p>Quản lý thông tin cá nhân và bảo mật tài khoản admin của bạn.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="account-alert" role="status">{{ session('success') }}</div>
    @endif

    @if ($profileErrors->any() || $passwordErrors->any())
        <div class="account-alert account-alert--error" role="alert">
            Vui lòng kiểm tra lại thông tin đã nhập.
            <ul>
                @foreach ($profileErrors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
                @foreach ($passwordErrors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="account-page__grid">
        <aside class="m-card account-summary" aria-labelledby="account-summary-title">
            <div class="account-summary__identity">
                <div class="account-avatar" aria-hidden="true">{{ $initials ?: 'A' }}</div>
                <div>
                    <h2 class="account-summary__name" id="account-summary-title">{{ $displayName }}</h2>
                    <span class="account-summary__email">{{ $account['email'] }}</span>
                </div>
            </div>
            <dl class="account-summary__meta">
                <div>
                    <dt>Trạng thái</dt>
                    <dd><span class="account-status">{{ $status === 'active' ? 'Active' : ucfirst($status) }}</span></dd>
                </div>
                <div>
                    <dt>Vai trò</dt>
                    <dd>{{ implode(', ', $account['roles'] ?: ['Admin']) }}</dd>
                </div>
                <div>
                    <dt>Username</dt>
                    <dd>{{ $account['username'] ?: '—' }}</dd>
                </div>
                <div>
                    <dt>Đăng nhập gần nhất</dt>
                    <dd>{{ $account['last_login_at'] ?: 'Chưa có dữ liệu' }}</dd>
                </div>
            </dl>
        </aside>

        <div class="account-page__stack">
            <section class="m-card" aria-labelledby="profile-form-title">
                <div class="account-card__header">
                    <div>
                        <h2 id="profile-form-title">Thông tin cá nhân</h2>
                        <p>Chỉ các trường bên dưới được phép chỉnh sửa trong Account self-service.</p>
                    </div>
                </div>
                <form action="{{ route('admin.account.profile.update') }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="account-form-grid">
                        <div class="account-field account-field--full">
                            <label for="account-name">Tên hiển thị</label>
                            <input id="account-name" name="name" type="text" class="form-control" value="{{ old('name', $account['name']) }}" autocomplete="name" required aria-describedby="account-name-help">
                            <p class="account-field__hint" id="account-name-help">Tên này được hiển thị trong thanh điều hướng admin.</p>
                            @if ($profileErrors->has('name'))<p class="account-field__error">{{ $profileErrors->first('name') }}</p>@endif
                        </div>
                        <div class="account-field">
                            <label for="account-first-name">Tên</label>
                            <input id="account-first-name" name="first_name" type="text" class="form-control" value="{{ old('first_name', $account['first_name']) }}" autocomplete="given-name">
                            @if ($profileErrors->has('first_name'))<p class="account-field__error">{{ $profileErrors->first('first_name') }}</p>@endif
                        </div>
                        <div class="account-field">
                            <label for="account-last-name">Họ</label>
                            <input id="account-last-name" name="last_name" type="text" class="form-control" value="{{ old('last_name', $account['last_name']) }}" autocomplete="family-name">
                            @if ($profileErrors->has('last_name'))<p class="account-field__error">{{ $profileErrors->first('last_name') }}</p>@endif
                        </div>
                        <div class="account-field">
                            <label for="account-phone">Số điện thoại</label>
                            <input id="account-phone" name="phone" type="tel" class="form-control" value="{{ old('phone', $account['phone']) }}" autocomplete="tel">
                            @if ($profileErrors->has('phone'))<p class="account-field__error">{{ $profileErrors->first('phone') }}</p>@endif
                        </div>
                        <div class="account-field">
                            <label for="account-email">Email</label>
                            <input id="account-email" type="email" class="form-control" value="{{ $account['email'] }}" readonly aria-readonly="true">
                            <p class="account-field__hint">Email được quản lý bởi IAM/verification flow.</p>
                        </div>
                    </div>
                    <div class="account-form-actions">
                        <button class="m-btn m-btn--primary" type="submit"><i class="fa-solid fa-check" aria-hidden="true"></i>Lưu thay đổi</button>
                    </div>
                </form>
            </section>

            <section class="m-card" aria-labelledby="password-form-title">
                <div class="account-card__header">
                    <div>
                        <h2 id="password-form-title">Bảo mật tài khoản</h2>
                        <p>Đổi mật khẩu yêu cầu mật khẩu hiện tại và sẽ làm mới phiên đăng nhập hiện tại.</p>
                    </div>
                </div>
                <form action="{{ route('admin.account.password.update') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="account-form-grid">
                        <div class="account-field account-field--full">
                            <label for="account-current-password">Mật khẩu hiện tại</label>
                            <input id="account-current-password" name="current_password" type="password" class="form-control" autocomplete="current-password" required>
                            @if ($passwordErrors->has('current_password'))<p class="account-field__error">{{ $passwordErrors->first('current_password') }}</p>@endif
                        </div>
                        <div class="account-field">
                            <label for="account-password">Mật khẩu mới</label>
                            <input id="account-password" name="password" type="password" class="form-control" autocomplete="new-password" required aria-describedby="account-password-help">
                            <p class="account-field__hint" id="account-password-help">Tối thiểu 12 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt.</p>
                            @if ($passwordErrors->has('password'))<p class="account-field__error">{{ $passwordErrors->first('password') }}</p>@endif
                        </div>
                        <div class="account-field">
                            <label for="account-password-confirmation">Xác nhận mật khẩu mới</label>
                            <input id="account-password-confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required>
                        </div>
                    </div>
                    <div class="account-form-actions">
                        <button class="m-btn m-btn--primary" type="submit"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i>Cập nhật mật khẩu</button>
                    </div>
                </form>
            </section>

            @can('settings.view')
                <section class="m-card account-link-card" aria-labelledby="settings-link-title">
                    <div class="account-link-card__copy">
                        <span class="account-link-card__icon" aria-hidden="true"><i class="fa-solid fa-gear"></i></span>
                        <div>
                            <h2 id="settings-link-title">System Settings</h2>
                            <p>Cấu hình hệ thống nằm trong module Settings riêng và giữ nguyên permission hiện hữu.</p>
                        </div>
                    </div>
                    <a class="m-btn m-btn--ghost" href="{{ route('admin.settings.index') }}">Mở Settings <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                </section>
            @endcan

            <section class="m-card account-link-card account-disabled" aria-labelledby="billing-boundary-title" aria-disabled="true">
                <div class="account-link-card__copy">
                    <span class="account-link-card__icon" aria-hidden="true"><i class="fa-solid fa-sack-dollar"></i></span>
                    <div>
                        <h2 id="billing-boundary-title">Billing</h2>
                        <p>Billing, subscription và invoice chưa có domain contract trong Admin Account.</p>
                    </div>
                </div>
                <span class="account-disabled__label"><i class="fa-solid fa-lock" aria-hidden="true"></i>Chưa khả dụng</span>
            </section>
        </div>
    </div>
</div>
@endsection
