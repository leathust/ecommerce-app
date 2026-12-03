# Roadmap — Quản trị FAQ trong Admin

> **Trạng thái: IN PROGRESS — 03/12/2026.** Task 18.1 đã chốt contract; các task backend/UI/test tiếp tục theo dependency P18.

## 1. Mục tiêu

Cho phép admin có quyền quản lý nội dung FAQ bằng CRUD đầy đủ, bật/tắt xuất bản và kiểm soát thứ tự hiển thị. Nội dung sau khi xuất bản phải xuất hiện đúng trên Help theo locale, fallback và thứ tự hiện hữu; không tạo một nguồn dữ liệu FAQ thứ hai.

## 2. Baseline và dependency đã kiểm tra

- Bảng `faqs` đã tồn tại với các cột `question_vi`, `question_en`, `answer_vi`, `answer_en`, `sort_order`, `status`, timestamps.
- `App\Models\Faq` đã có fillable/cast phù hợp.
- `StorefrontHelpService` chỉ lấy `status = true`, sắp xếp `sort_order` rồi `id`, chọn nội dung theo locale và fallback sang ngôn ngữ còn lại.
- `StorefrontHelpController` và `frontend.help` đã có empty state, FAQ accordion/search và render escaped.
- P15 ADR-110 xác định Help chỉ đọc FAQ và không bao gồm admin FAQ CRUD; P18 là phase riêng để xử lý rủi ro nội dung động.
- Admin CRUD hiện dùng prefix `admin`, middleware `auth` + `active` + `admin`, permission dạng `module.action`, Form Request, service transaction và `AdminAuditService`.
- Dependency: P4 IAM/RBAC/audit, P5 permission/middleware conventions, P15 Storefront Help/FAQ consumer.

## 3. Phạm vi nghiệp vụ đã chốt

### In scope

- Menu Admin “FAQ”, hiển thị theo `faqs.view` và active state đúng route.
- Danh sách có tìm kiếm trên câu hỏi/câu trả lời VI/EN, lọc trạng thái, sort theo thứ tự và phân trang.
- Tạo, sửa, xóa FAQ; bật/tắt `status`; cập nhật `sort_order` có validation và thứ tự ổn định.
- Form song ngữ gồm câu hỏi và câu trả lời VI/EN. Theo schema hiện tại, cả bốn trường nội dung là bắt buộc; nếu nghiệp vụ muốn cho phép thiếu EN thì phải tạo decision/migration riêng trước khi code.
- Chỉ lưu plain text, không cho admin lưu Blade/HTML tùy ý; storefront tiếp tục escape output.
- Audit create/update/delete với snapshot allowlist; status/sort nằm trong `faq.updated`, không ghi secret hoặc payload ngoài FAQ.
- Permission tách riêng: `faqs.view`, `faqs.create`, `faqs.update`, `faqs.delete`; không dùng lại `settings.*`, `menus.*` hoặc `banners.*`.

### Out of scope

- Không tạo API public, editor HTML/WYSIWYG, workflow duyệt nhiều cấp, versioning, import/export hoặc analytics FAQ.
- Không đổi contract `/help`, locale/fallback hoặc cách storefront đọc FAQ.
- Không xóa cứng dữ liệu để “ẩn” FAQ; nút tắt xuất bản dùng `status=false`. Hard delete chỉ là thao tác có permission và phải có confirmation.
- Không thêm cache layer mới nếu `StorefrontHelpService` chưa dùng cache; chỉ thêm invalidation khi phát hiện cache được đưa vào dependency.

## 4. Contract đề xuất

| Method | URL | Route name | Permission | Mục đích |
|---|---|---|---|---|
| GET | `/admin/faqs` | `admin.faqs.index` | `faqs.view` | Danh sách, search/filter/pagination |
| GET | `/admin/faqs/create` | `admin.faqs.create` | `faqs.create` | Form tạo |
| POST | `/admin/faqs` | `admin.faqs.store` | `faqs.create` | Lưu FAQ mới |
| GET | `/admin/faqs/{faq}/edit` | `admin.faqs.edit` | `faqs.update` | Form sửa |
| PUT/PATCH | `/admin/faqs/{faq}` | `admin.faqs.update` | `faqs.update` | Cập nhật nội dung/trạng thái/thứ tự |
| DELETE | `/admin/faqs/{faq}` | `admin.faqs.destroy` | `faqs.delete` | Xóa sau confirmation |

MVP dùng số `sort_order` trong form để có no-JS fallback. Nếu sau này cần drag/drop, thêm endpoint reorder riêng sau khi có contract chống race condition.

## 5. Kế hoạch triển khai

### Task 18.1 — Chốt contract Admin FAQ và permission matrix

**Trạng thái:** Done — 03/12/2026  
**Dependency:** P4 IAM, P5 Settings conventions, P15 Help/FAQ.

- [x] Xác nhận field bắt buộc, giới hạn độ dài và plain-text policy.
- [x] Chốt route names, permission `faqs.*`, role mặc định được cấp quyền và menu visibility.
- [x] Chốt status/sort semantics, delete policy và audit action names.
- [x] Chốt không migration cho MVP nếu schema hiện tại đáp ứng.

#### Contract đã chốt ở Task 18.1

- Nội dung bắt buộc: `question_vi`/`question_en` tối đa 500 ký tự; `answer_vi`/`answer_en` plain text tối đa 10.000 ký tự.
- `sort_order` là số nguyên từ 0 đến 100.000; storefront sắp xếp tăng dần theo `sort_order`, sau đó `id`.
- `status=true` nghĩa là published và được Help đọc; `status=false` là unpublished và không xuất hiện storefront.
- MVP cập nhật status/sort qua `admin.faqs.update`; audit dùng `faq.created`, `faq.updated` (gồm status/sort) và `faq.deleted` với snapshot allowlist.
- Permission `faqs.view/create/update/delete`: `super_admin` và `admin` có đủ CRUD; `customer_support` chỉ có `faqs.view`; role `catalog_manager`, `order_manager` không được cấp mặc định.
- Canonical route giữ ở `/admin/faqs` với route names `admin.faqs.*`; menu chỉ render khi actor có `faqs.view`.
- Schema hiện tại đủ cho MVP; không tạo migration ở Task 18.1.

**Kết quả kiểm thử:** `AdminRolePermissionMatrixTest` đạt 8 tests/64 assertions; `IamSchemaTest` đạt 5 tests/44 assertions (gộp chạy 13 tests/108 assertions). PHP lint, `node --check docs/assets/pm-board/pm-board.js` và `git diff --check` đạt. Không tạo migration và chưa thay đổi runtime route.

### Task 18.2 — Backend list/search/filter và authorization boundary

**Trạng thái:** Done — 03/12/2026  
**Dependency:** 18.1.

- [x] Tạo `AdminFaqController@index` và request filter có validate `q`, `status`, pagination.
- [x] Search trên cả câu hỏi/câu trả lời VI/EN; query ổn định `sort_order`, `id`.
- [x] Áp dụng auth/active/admin và `faqs.view`; guest/inactive/non-admin bị chặn đúng.
- [x] Giữ query string khi phân trang và không expose field ngoài FAQ.

**Kết quả kiểm thử:** `AdminFaqTest` đạt **4 tests / 24 assertions**. Route `admin.faqs.index` có middleware `permission:faqs.view`; route list, PHP lint, `node --check docs/assets/pm-board/pm-board.js` và `git diff --check` đạt. Search bao phủ question/answer VI/EN, filter published/unpublished, pagination giữ query và boundary guest/non-permission/customer support đã được kiểm tra.

### Task 18.3 — CRUD service, Form Request và audit

**Trạng thái:** Done — 03/12/2026  
**Dependency:** 18.1, 18.2.

- [x] Tạo request create/update với trim, max length, integer range, boolean normalize và không nhận field ngoài allowlist.
- [x] Tạo `AdminFaqService` dùng transaction/row lock cho create/update/delete.
- [x] Ghi audit snapshot allowlist cho `faq.created`, `faq.updated` (gồm status/sort) và `faq.deleted`.
- [x] Bảo vệ mass assignment, CSRF và permission boundary cho delete; confirmation UI để Task 18.5.

**Kết quả kiểm thử:** `AdminFaqTest` đạt **7 tests / 52 assertions**; combined `AdminFaqTest`, `AdminAuditLogTest`, `AdminRoutesTest` đạt **21 tests / 114 assertions**; full regression đạt **591 tests / 5.017 assertions**. Route list có đủ 4 mutation/index routes, PHP lint, `node --check docs/assets/pm-board/pm-board.js` và `git diff --check` đạt.

### Task 18.4 — Admin FAQ list UI

**Trạng thái:** Done — 03/12/2026  
**Dependency:** 18.2, 18.3.

- [x] Tạo view danh sách responsive theo pattern admin hiện hữu.
- [x] Có search, filter Published/Unpublished, badge trạng thái, số thứ tự, preview câu hỏi VI/EN và action hook theo permission; CRUD links chờ Task 18.5.
- [x] Có empty state, validation/error/success message, pagination và giữ filter.
- [x] Trên mobile chuyển bảng thành layout đọc được, touch target đủ lớn và không overflow.

**Kết quả kiểm thử:** `AdminFaqNavigationTest` + `AdminFaqTest` đạt **9 tests / 68 assertions**; full regression đạt **593 tests / 5.033 assertions**. Sidebar desktop/mobile permission-aware, active state, responsive FAQ card layout, filter accessibility, empty state, `node --check` và `git diff --check` đạt.

### Task 18.5 — Create/Edit UI song ngữ và publish control

**Trạng thái:** Done — 03/12/2026  
**Dependency:** 18.3, 18.4.

- [x] Tạo form dùng chung cho create/edit với nhóm VI/EN, textarea plain text, `sort_order` và status switch.
- [x] Hiển thị lỗi theo từng field, giữ old input và không render HTML chưa tin cậy.
- [x] Nút lưu/hủy, confirmation khi xóa, no-JS submit và keyboard/focus/label/ARIA đầy đủ.

**Kết quả kiểm thử:** `AdminFaqFormTest` + `AdminFaqNavigationTest` + `AdminFaqTest` đạt **13 tests / 109 assertions**; full regression đạt **597 tests / 5.074 assertions**. Route list có đủ 6 route `admin.faqs.*`, PHP lint, `node --check docs/assets/pm-board/pm-board.js` và `git diff --check` đạt. Không tạo migration.

### Task 18.6 — Storefront integration và publish boundary

**Trạng thái:** Done — 03/12/2026  
**Dependency:** 18.3, 18.5.

- [x] Xác nhận FAQ unpublished không xuất hiện trên `/help` ở cả VI/EN.
- [x] Xác nhận thay đổi nội dung, status và sort phản ánh ngay trên Help theo service hiện có.
- [x] Xác nhận fallback locale và escaped output vẫn giữ nguyên; không bổ sung cache invalidation vì Help service hiện không dùng cache.

**Kết quả kiểm thử:** `AdminFaqHelpIntegrationTest` + `StorefrontHelpTest` đạt **7 tests / 36 assertions**; full regression đạt **601 tests / 5.100 assertions**. Đã xác nhận Help chỉ đọc `status=true`, sort ổn định theo `sort_order`/`id`, fallback VI↔EN và escaped output. Không tạo migration, không cần command triển khai thêm.

### Task 18.7 — Permission, security, audit và regression tests

**Trạng thái:** Done — 03/12/2026  
**Dependency:** 18.2–18.6.

- [x] Feature tests list/search/filter/pagination, create/update/delete/status/sort và validation.
- [x] Authorization matrix cho guest, inactive, non-admin, admin thiếu từng permission và super admin.
- [x] Test mass-assignment/unknown fields, CSRF, audit redaction, escaped content và unpublished boundary.
- [x] Regression `StorefrontHelpTest`, route middleware và không ảnh hưởng Contact/Track Order.

**Kết quả kiểm thử:** targeted FAQ/security suite đạt **28 tests / 200 assertions**; full regression đạt **608 tests / 5.182 assertions**. Đã bổ sung FAQ audit filter `subject_type=faq`, kiểm tra route middleware `web/auth/active/admin/permission`, role matrix, super-admin bypass, CSRF/no-JS form contract, mass-assignment/HTML rejection, audit redaction và Help/Contact/Track Order regression. PHP lint, `node --check docs/assets/pm-board/pm-board.js` và `git diff --check` đạt.

### Task 18.8 — Quality gate và đồng bộ dashboard

**Trạng thái:** Done — 03/12/2026  
**Dependency:** 18.7.

- [x] Chạy targeted tests, full regression, PHP lint, route list, `node --check` dashboard và `git diff --check`.
- [x] QA desktop/mobile, keyboard, focus, reduced motion, no-JS, empty/error states.
- [x] Cập nhật checklist/kết quả test trong roadmap và task P18 tương ứng trong `pm-board.js`.
- [x] Chỉ chuyển `done` khi test và visual/accessibility QA thực tế đạt.

**Kết quả quality gate:** targeted FAQ/P18 suite đạt **34 tests / 257 assertions**; full regression đạt **608 tests / 5.182 assertions**. Route list có đủ 6 route `admin.faqs.*`; PHP lint, `node --check docs/assets/pm-board/pm-board.js` và `git diff --check` đạt. Browser QA desktop và viewport mobile đã kiểm tra form/list layout, empty state, keyboard/focus ring, validation alert/error state và responsive actions; source contract xác nhận `prefers-reduced-motion`, semantic labels/regions và no-JS POST/CSRF/server-validation. Không phát hiện lỗi blocker.

## 6. Acceptance criteria

- Admin có quyền `faqs.view` xem được danh sách và không thấy route nếu thiếu quyền.
- Admin có quyền create/update tạo hoặc sửa được FAQ song ngữ; input HTML/field lạ không được thực thi hoặc lưu ngoài allowlist.
- FAQ `status=false` không xuất hiện trên Help; FAQ published xuất hiện đúng locale, fallback, `sort_order`, rồi `id`.
- Xóa yêu cầu CSRF và confirmation, chỉ role có `faqs.delete` thực hiện được; mọi mutation có audit snapshot an toàn.
- Search/filter/pagination giữ query, responsive desktop/mobile và form vẫn dùng được khi tắt JavaScript.
- Không tạo migration trong MVP trừ khi Task 18.1 chứng minh schema hiện tại không đủ.

## 7. Kế hoạch kiểm thử

- Mới: `tests/Feature/AdminFaqTest.php`, có thể tách `AdminFaqAuthorizationTest.php` nếu ma trận quyền lớn.
- Regression: `tests/Feature/StorefrontHelpTest.php`, `AdminRoutesTest`, `AdminAuditLogTest` và bộ admin CRUD liên quan.
- Lệnh dự kiến: `php artisan test --filter=AdminFaq`, `php artisan route:list --name=admin.faq`, `php artisan test`, `node --check docs/assets/pm-board/pm-board.js`, `git diff --check`.
- Nếu có migration: chạy `php artisan migrate:status` trước/sau; tuyệt đối không dùng `migrate:fresh` trên database hiện hữu.

## 8. Rủi ro và quyết định cần theo dõi

- Schema hiện tại bắt buộc cả VI/EN; thay đổi thành optional/fallback là thay đổi nghiệp vụ, không tự suy diễn trong lúc code.
- Hard delete có thể làm mất lịch sử audit; cân nhắc archive/status-only nếu sản phẩm yêu cầu khôi phục.
- Search `LIKE` trên text dài đủ cho MVP nhưng có thể cần full-text index khi số FAQ tăng lớn.
- Nếu thêm WYSIWYG sau này phải có sanitizer/allowlist HTML riêng; không mở raw HTML trong phase này.
