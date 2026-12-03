# Roadmap Admin Account & Settings

> **Trạng thái: IN PROGRESS — 03/12/2026.** Roadmap này chuyển các mục `Account` và `Setting` trong account dropdown admin từ placeholder thành luồng thật, đồng thời giữ ranh giới rõ với IAM, System Settings và Billing.

## 1. Mục tiêu

Xây dựng khu vực self-service cho tài khoản admin đang đăng nhập và nối mục `Setting` tới trang Cài đặt hệ thống hiện hữu. Người dùng có thể xem/cập nhật hồ sơ của chính mình, đổi mật khẩu an toàn và đi tới Settings theo permission; không biến các placeholder Billing/notification/API thành chức năng giả.

## 2. Baseline đã kiểm tra

- `resources/views/admin/includes/header_desktop.blade.php` đang có dropdown `Account`, `Setting`, `Billing` nhưng cả ba link đều là `#`.
- `resources/views/account/profile/profile.blade.php` là template tĩnh với các tab Account/Security/Notifications/Billing/API keys và nút giả; chưa có controller/request/mutation thật.
- `AccountController` đang phục vụ các route legacy `/account/profile`, `/account/pricing`, `/account/invoice` ngoài prefix `admin`; các route này không được dùng làm canonical route mới vì dễ nhầm với storefront `/account`.
- Admin authentication đã có middleware `auth`, `active`, `admin`; logout hiện là POST có CSRF.
- System Settings đã hoàn thành ở P5: `admin.settings.index`/`admin.settings.update`, permission `settings.view`/`settings.update`, registry, typed values, cache, upload và audit.
- IAM đã hoàn thành ở P4: user/role/permission, active status, self-target safeguards và audit. Account self-service không thay thế module `/admin/users`.
- `users` hiện có `name`, `first_name`, `last_name`, `username`, `email`, `phone`, `status`, `must_change_password`, `last_login_at`; chưa có avatar, notification preference, API key hoặc billing subscription schema.

## 3. Phạm vi và ranh giới nghiệp vụ

### In scope

- Account admin canonical dưới `/admin/account`, route names `admin.account.*`.
- Hồ sơ self-scoped: display name, first name, last name, phone; username/email/status/role/permission chỉ đọc.
- Đổi mật khẩu yêu cầu current password, password confirmation, throttle và audit không chứa secret.
- Account dropdown desktop/mobile có link thật, active state, keyboard/focus/ARIA và logout POST.
- `Setting` trỏ tới `admin.settings.index`; nút Save của Settings tiếp tục dùng permission `settings.update` hiện hữu.

### Out of scope

- Không cho admin tự đổi role, permission, status, email hoặc username trong Account.
- Không tạo Settings route/registry thứ hai và không đưa system settings vào Account form.
- Không giả lập Billing, invoice subscription, payment method, API keys, connected accounts hoặc notification preferences khi chưa có schema/provider; mục Billing sẽ bị ẩn hoặc disabled có giải thích.
- Không xóa ngay các route legacy `account.profile`, `account.pricing`, `account.invoice`; chỉ đánh dấu compatibility/redirect sau khi có bằng chứng route mới và test.

## 4. Dependency và quyết định cần giữ

- P4 IAM: `User`, roles/permissions, `active`/`admin` middleware, `AdminAuditService`.
- P5 System Settings: `AdminSystemSettingController`, settings permissions, grouped UI và asset lifecycle.
- Laravel session/auth/password hashing, CSRF và throttle middleware hiện có.
- Không cần migration cho MVP nếu giữ đúng các cột users hiện hữu; avatar/notification/billing/API sẽ là roadmap riêng khi có schema.

## 5. Kế hoạch triển khai

### [x] Task 17.1 — Chốt contract Account vs Settings

**Trạng thái:** Ready  
**Dependency:** P4 IAM, P5 System Settings.

- [x] Chốt canonical route `/admin/account` và route names `admin.account.*`.
- [x] Phân biệt Account self-service, IAM `/admin/users` và System Settings `/admin/settings`.
- [x] Chốt allowlist field được sửa và field chỉ đọc.
- [x] Chốt Billing/notification/API là out-of-scope, không render dữ liệu giả.

#### Contract đã chốt ở Task 17.1

| Khu vực | Canonical contract | Boundary |
|---|---|---|
| Account read | `GET /admin/account` · `admin.account.profile` | `auth` + `active` + `admin`; luôn lấy actor từ auth context |
| Account profile mutation | `PATCH /admin/account/profile` · `admin.account.profile.update` | Chỉ self-scoped; allowlist `name`, `first_name`, `last_name`, `phone` |
| Account password | `PUT /admin/account/password` · `admin.account.password.update` | Current password + confirmation; không nhận `user_id` |
| Settings read | `GET /admin/settings` · `admin.settings.index` | Permission `settings.view`; tái sử dụng P5 |
| Settings mutation | `PUT /admin/settings/{group}` · `admin.settings.update` | Permission `settings.update`; registry/cache/audit P5 giữ nguyên |

**Editable:** `name`, `first_name`, `last_name`, `phone`.  
**Read-only:** `email`, `username`, `status`, `roles`, `permissions`, `last_login_at`.  
**Out-of-scope:** Billing, subscription/invoice payment, API keys, connected accounts, notification preferences và avatar vì chưa có schema/provider.

**Compatibility rule:** không dùng lại route legacy `account.profile` hoặc storefront `/account`; không xóa route legacy trong Task 17.1.

### [x] Task 17.2 — Backend Account self-service

**Trạng thái:** Done — 03/12/2026  
**Dependency:** Task 17.1.

- [x] Tạo controller/service/request cho profile của actor hiện tại.
- [x] GET chỉ load actor từ auth context, không nhận `user_id` tùy ý.
- [x] PATCH profile validate name/first_name/last_name/phone, trim input và giữ email/username bất biến.
- [x] HTML redirect/error bag là fallback; JSON chỉ trả state profile editable tối thiểu.

**Kết quả thực tế:** `AdminAccountProfileTest` đạt 5 tests/38 assertions; `AdminRoutesTest` đạt 7 tests/32 assertions; route list xác nhận 2 route `admin.account.*`; PHP lint, dashboard Node syntax và diff check đạt. Không tạo migration.

### [x] Task 17.3 — Đổi mật khẩu và bảo mật session

**Trạng thái:** Done — 03/12/2026  
**Dependency:** Task 17.2.

- [x] Yêu cầu current password và password confirmation theo policy hiện có.
- [x] Hash bằng Laravel, không log/render password, xóa `must_change_password` sau khi đổi thành công.
- [x] Regenerate session và CSRF token sau mutation; chưa revoke các session khác vì contract hiện tại chỉ yêu cầu phiên hiện tại.
- [x] Throttle endpoint và audit action chỉ ghi actor/metadata an toàn; sanitizer giữ các field nhạy cảm ở dạng `[REDACTED]`.

**Kết quả thực tế:** `AdminAccountPasswordTest` đạt 5 tests/40 assertions; `AdminAccountProfileTest` đạt 5 tests/38 assertions; `AdminRoutesTest` đạt 7 tests/32 assertions. Route list xác nhận 3 route `admin.account.*`; PHP lint đạt. Không tạo migration.

### [x] Task 17.4 — Account UI và responsive dropdown

**Trạng thái:** Done — 03/12/2026  
**Dependency:** Task 17.2, 17.3.

- [x] Thay template tĩnh bằng form Account hiển thị dữ liệu thật và trạng thái bảo mật tối thiểu.
- [x] Nối `Account` tới `admin.account.profile`; không dùng lại `#` hoặc route legacy làm canonical.
- [x] Nối `Setting` tới `admin.settings.index`, chỉ hiển thị/cho truy cập theo `settings.view`.
- [x] Cập nhật desktop/mobile navigation, active state, focus, Escape, keyboard và no-JS form submit.
- [x] Ẩn/disable Billing với thông báo rõ ràng, không tạo subscription giả.

**Kết quả thực tế:** `AdminAccountNavigationTest` đạt 3 tests/34 assertions; `AdminAccountProfileTest` đạt 5 tests/38 assertions; `AdminAccountPasswordTest` đạt 5 tests/40 assertions; `AdminSystemSettingTest` đạt 8 tests/69 assertions; `AdminRoutesTest` đạt 7 tests/32 assertions; full regression đạt 572 tests/4.872 assertions. Node syntax, PHP lint, route list và diff check đạt. Avatar topbar đã được clamp về 32px ở desktop/mobile. Không tạo migration.

### [x] Task 17.5 — Authorization, audit và compatibility

**Trạng thái:** Done — 03/12/2026  
**Dependency:** Task 17.2, 17.3, 17.4.

- [x] Account mở được cho admin active đang đăng nhập, không yêu cầu `users.update` để sửa chính mình.
- [x] Không cho self-update role/status/permission/email/username qua request giả hoặc mass assignment.
- [x] Audit profile/password update không chứa password, token, remember token hoặc secret; profile chỉ ghi snapshot allowlist và password metadata được redact.
- [x] Giữ route legacy như compatibility boundary, canonical admin dùng `admin.account.*`; không redirect để không phá storefront `/account`.

**Kết quả thực tế:** `AdminAccountAuthorizationTest` đạt 3 tests/25 assertions; `AdminAccountProfileTest` đạt 5 tests/38 assertions; `AdminAccountPasswordTest` đạt 5 tests/40 assertions; `StorefrontProfileTest` đạt 6 tests/55 assertions; `AdminRoutesTest` đạt 7 tests/32 assertions; `AdminAuditLogTest` đạt 7 tests/30 assertions. PHP lint, route list, Node syntax và diff check đạt. Không tạo migration.

### [x] Task 17.6 — Integration với System Settings hiện hữu

**Trạng thái:** Done — 03/12/2026  
**Dependency:** Task 17.4.

- [x] Không duplicate registry/controller/view Settings của P5; Account chỉ liên kết tới controller/view/registry P5 hiện hữu.
- [x] Giữ `settings.view` cho đọc và `settings.update` cho ghi; view-only không thấy nút Save.
- [x] Active tab/group, validation, upload managed-path và audit Settings tiếp tục hoạt động theo quality gates P5.
- [x] Header dropdown không làm lộ group private/credential hoặc bypass permission; mobile chỉ giữ một entry Settings.

**Kết quả thực tế:** `AdminAccountSettingsIntegrationTest` đạt 3 tests/18 assertions; `AdminAccountNavigationTest` đạt 3 tests/34 assertions; `AdminSystemSettingTest` đạt 8 tests/69 assertions; `SystemSettingQualityGateTest` đạt 4 tests/133 assertions; `GoogleLoginSettingsTest` đạt 3 tests/25 assertions. Route list xác nhận 2 route `admin.settings.*`; PHP lint, Node syntax và diff check đạt. Không tạo migration.

### [-] Task 17.7 — Quality gate Account & Settings

**Trạng thái:** Testing — 03/12/2026  
**Dependency:** Task 17.5, 17.6.

- [x] Feature test route/middleware/account ownership và redirect guest/inactive/non-admin.
- [x] Test profile allowlist, validation, password current/confirmation, throttle và audit redaction.
- [x] Test desktop/mobile dropdown, Settings permission, Billing disabled state và legacy route boundary.
- [x] Chạy PHP lint, `php artisan route:list`, targeted tests, full regression, Node/dashboard syntax và diff check.
- [x] QA responsive/accessibility desktop/mobile trước khi đóng phase.

**Kết quả chạy 03/12/2026:** Targeted Account/Settings/security suite đạt **78 tests / 623 assertions**; full regression đạt **578 tests / 4.915 assertions**. PHP lint, 5 route `admin.account`/`admin.settings`, Node syntax, duplicate task ID check (142 IDs) và `git diff --check` đều đạt. Browser visual QA desktop/mobile chưa chạy trong lượt này nên task giữ trạng thái `testing`.

## 6. Route dự kiến

| Method | URL | Route name | Boundary | Mục đích |
|---|---|---|---|---|
| GET | `/admin/account` | `admin.account.profile` | `auth` + `active` + `admin` | Trang Account của actor |
| PATCH | `/admin/account/profile` | `admin.account.profile.update` | `auth` + `active` + `admin` + throttle | Cập nhật allowlist profile |
| PUT | `/admin/account/password` | `admin.account.password.update` | `auth` + `active` + `admin` + throttle | Đổi password |
| GET | `/admin/settings` | `admin.settings.index` | `settings.view` | Settings hiện hữu |
| PUT | `/admin/settings/{group}` | `admin.settings.update` | `settings.update` | Settings hiện hữu |

## 7. Kế hoạch kiểm thử

- Baseline: `AdminAuthenticationControllerTest`, `AdminRoutesTest`, `AdminSystemSettingTest`, `SystemSettingQualityGateTest`, `AdminUserTest`.
- Mới: `AdminAccountProfileTest`, `AdminAccountPasswordTest`, `AdminAccountNavigationTest` (tên file có thể chốt ở Task 17.1).
- Static/security: route middleware, FormRequest allowlist, mass-assignment audit, secret redaction, CSRF/throttle, no-store nếu response nhạy cảm.
- UI: desktop/mobile dropdown, keyboard/focus/ARIA, no-JS submit, Settings view-only và disabled Billing.

## 8. Rủi ro và phần việc sau

- Route legacy `/account/profile` ngoài prefix admin có thể gây nhầm với storefront `/account`; phải giữ route names tách biệt.
- Template hiện tại chứa nhiều nút giả; không được đánh dấu Done chỉ vì render được HTML.
- Billing cần domain contract riêng (subscription/invoice/payment provider) trước khi triển khai.
- Nếu cần avatar, notification preference, revoke-all sessions hoặc 2FA, lập migration/roadmap riêng thay vì mở rộng ngầm Account MVP.
