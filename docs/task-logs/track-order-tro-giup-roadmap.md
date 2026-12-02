# Roadmap — Track Order và Trợ giúp storefront

> **Trạng thái: ĐÃ ĐÓNG — 02/12/2026.** Track Order và Trợ giúp đã triển khai, kiểm thử và QA storefront đạt.

## 1. Mục tiêu

Hoàn thiện hai chức năng đang được mở từ nút **Track order** và **Trợ giúp** trên top bar storefront:

- Customer đã đăng nhập xem và tra cứu các đơn thuộc chính tài khoản của mình.
- Guest tra cứu một đơn bằng mã đơn và thông tin nhận hàng dùng để đối chiếu, không làm lộ dữ liệu đơn khác.
- Kết quả Track Order trình bày trạng thái đơn, thanh toán, sản phẩm và timeline xử lý từ dữ liệu thật.
- Trang Trợ giúp hiển thị FAQ đã xuất bản theo ngôn ngữ storefront, cho phép tìm nhanh trên trang và dẫn người dùng tới Track Order hoặc form Liên hệ phù hợp.
- Hai trang hoạt động bằng HTML khi tắt JavaScript, responsive, accessible và hỗ trợ đầy đủ tiếng Việt/tiếng Anh.

Phase này theo dõi **trạng thái nội bộ của Order**. Tích hợp mã vận đơn, API hãng vận chuyển, vị trí GPS hoặc thời gian giao dự kiến từ đơn vị vận chuyển không thuộc phạm vi vì repository chưa có dữ liệu/contract tương ứng.

## 2. Baseline đã rà soát

- `resources/views/frontend/layout.blade.php` đã có hai nút top bar trỏ tới route `track-order` và `help`.
- `GET /track-order` và `GET /help` đã nằm trong middleware `storefront.locale` và gọi `HomeController`.
- `HomeController::trackOrder()` và `HomeController::help()` đang trả về hai view chưa tồn tại, nên người dùng gặp lỗi khi bấm nút.
- Order đã có `order_code`, `user_id`, snapshot người nhận, trạng thái đơn/thanh toán, items và `statusHistories`.
- Customer authentication, middleware `customer`, trạng thái tài khoản và locale VI/EN đã có.
- Guest Checkout có snapshot `recipient_email` cho SePay; Order luôn có `recipient_phone`. Dữ liệu cũ có thể thiếu email, vì vậy guest lookup phải hỗ trợ email **hoặc** số điện thoại.
- Bảng/model `faqs` đã tồn tại với câu hỏi/câu trả lời VI/EN, `sort_order` và `status`; chưa có storefront consumer.
- Luồng Contact đã có form, validation, throttle, lưu database và admin workflow; Help phải tái sử dụng thay vì tạo ticket system thứ hai.
- `config/menus.php` đã allowlist route Track Order/Help và footer đã có liên kết FAQ.

## 3. Contract nghiệp vụ chốt cho phase

### 3.1. Track Order

- Giữ `GET /track-order` để hiển thị trang; thêm `POST /track-order` tên `track-order.lookup` để tra cứu. Không đưa email, số điện thoại hoặc mã đơn vào query string/URL.
- Customer `active` đã đăng nhập được xem danh sách đơn gần đây của chính mình và chọn một đơn để xem chi tiết; mọi query bắt buộc scope theo `orders.user_id = actor.id`.
- Guest nhập `order_code` và một trường đối chiếu là email hoặc số điện thoại người nhận. Server chuẩn hóa mã đơn/email/số điện thoại rồi chỉ trả kết quả khi cả hai thành phần khớp cùng một Order.
- Customer không được dùng phiên đăng nhập để xem Order của customer khác. Nếu muốn dùng lookup guest, vẫn phải vượt qua cùng bước đối chiếu snapshot như guest.
- Lookup sai, Order không tồn tại hoặc actor không sở hữu đều nhận cùng thông báo chung; không phân biệt nguyên nhân và không trả `403` làm lộ sự tồn tại.
- Endpoint POST có throttle riêng theo IP/session; không log raw identifier, không lưu PII vào flash lâu dài và response chứa `Cache-Control: no-store`.
- Kết quả chỉ hiển thị dữ liệu cần thiết: mã đơn, mốc đặt hàng, trạng thái đơn/thanh toán, line-item snapshot, tổng tiền, địa chỉ được che bớt và timeline trạng thái. Không trả model/raw attributes, token thanh toán, reconciliation hoặc audit nội bộ.
- Timeline lấy từ `order_status_histories`; trạng thái hiện tại vẫn được hiển thị khi order legacy chưa có history. Payment status chỉ là thông tin, không suy diễn từ redirect/Pusher phía browser.

### 3.2. Trợ giúp

- Giữ `GET /help` là trang public dưới `storefront.locale`.
- Chỉ lấy FAQ có `status = true`, sắp xếp theo `sort_order`, rồi `id`; chọn field VI/EN theo locale và fallback an toàn khi bản dịch hiện tại trống.
- Tìm FAQ trên client chỉ là progressive enhancement; toàn bộ FAQ vẫn server-render để no-JS, SEO và accessibility hoạt động.
- Help có shortcut tới Track Order, Contact và các chủ đề chính. CTA Contact tái sử dụng route/form hiện tại; có thể prefill `reason=order` và `order_code` qua input đã validate nhưng không tự gửi form.
- Không render HTML tùy ý từ FAQ trong phase đầu; câu trả lời được escape và chỉ giữ xuống dòng an toàn để tránh stored XSS.
- Empty state phải có ích khi chưa có FAQ: hướng dẫn Track Order và Contact vẫn hiển thị.

### 3.3. Ngoài phạm vi

- Admin CRUD/import/category cho FAQ; phase này tiêu thụ schema và dữ liệu hiện có.
- Live chat, chatbot, SLA/ticket portal, upload file đính kèm.
- Carrier API, tracking number/AWB, bản đồ/GPS và ETA từ hãng vận chuyển.
- Hủy đơn, đổi địa chỉ, hoàn tiền hoặc thay đổi trạng thái Order từ storefront.
- Public endpoint trả JSON Order theo mã đơn đơn lẻ.

## 4. Task triển khai

### [x] Task 15.1 — Chốt baseline, ownership và privacy contract

**Trạng thái dashboard:** `ready`  
**Dependency:** Task 2.1–2.8 Order workflow; Task 8.1–8.8 locale; Task 10.2 customer authentication; Task 14.4 checkout snapshot.

- [x] Kiểm kê route, nút top bar/footer, controller và hai view còn thiếu.
- [x] Kiểm kê Order snapshot/history và khả năng dữ liệu legacy thiếu email/history.
- [x] Chốt actor matrix guest/customer/admin/inactive và quy tắc owner scope.
- [x] Chốt POST lookup, throttle, no-store, generic failure và PII handling.
- [x] Chốt Help/FAQ/Contact boundary và phạm vi không làm admin FAQ CRUD.

**Kết quả cần đạt:** contract triển khai không còn phụ thuộc vào tên route/cột/quan hệ suy đoán và có security matrix rõ ràng.

**Kế hoạch test:** route inventory, schema/model audit, middleware baseline, task-ID uniqueness, dashboard syntax.

### [x] Task 15.2 — Backend tra cứu Track Order an toàn

**Dependency:** Task 15.1.

- [x] Tạo request validation riêng cho `order_code` và contact identifier.
- [x] Tạo service/presenter lookup tập trung, scope đúng owner và chuẩn hóa identifier.
- [x] Tách controller storefront khỏi `HomeController` nếu cần để giữ single responsibility.
- [x] Thêm `POST /track-order` với named route và throttle riêng.
- [x] Trả cùng một kết quả thất bại cho not-found, mismatch và non-owner.
- [x] Thêm `no-store`, payload tối thiểu và bảo vệ PII/log.

**Kết quả cần đạt:** guest/customer chỉ lấy được Order khi có quyền hoặc đối chiếu đúng, không thể enumerate mã đơn.

**Kế hoạch test:** owner/non-owner, guest email/phone, case/whitespace normalization, legacy null email, invalid input, enumeration response parity, throttle và cache headers.

### [x] Task 15.3 — Trang Track Order và timeline đơn hàng

**Dependency:** Task 15.2.

- [x] Tạo `resources/views/frontend/track-order.blade.php` dùng layout storefront.
- [x] Hiển thị form guest và danh sách đơn gần đây cho customer đúng context.
- [x] Hiển thị progress/timeline từ trạng thái hiện tại và history thực tế.
- [x] Hiển thị item snapshot, tiền, thanh toán và thông tin giao hàng đã mask.
- [x] Có empty/error/loading state, PRG/no-resubmit và HTML fallback khi tắt JavaScript.
- [x] Tối ưu mobile, keyboard/focus, screen reader và `aria-live` cho feedback.

**Kết quả cần đạt:** bấm Track Order mở trang usable, dữ liệu đúng, không rò rỉ PII và không phụ thuộc JavaScript.

**Kế hoạch test:** view assertions theo từng status, history rỗng, order nhiều item, escaping, responsive/keyboard/manual no-JS.

### [x] Task 15.4 — Dữ liệu FAQ và Help presenter

**Dependency:** Task 15.1.

- [x] Tạo query/service lấy FAQ published theo thứ tự ổn định.
- [x] Chọn nội dung theo locale và fallback field an toàn.
- [x] Escape câu trả lời, hỗ trợ xuống dòng nhưng không cho raw HTML/script.
- [x] Chuẩn bị nhóm shortcut Track Order/Contact và empty state.
- [x] Không tạo migration khi schema FAQ hiện tại đã đáp ứng contract.

**Kết quả cần đạt:** Help nhận dữ liệu FAQ đúng status/locale/order mà không trộn logic query vào Blade.

**Kế hoạch test:** published/unpublished, sort order trùng, VI/EN fallback, empty state và XSS payload.

### [x] Task 15.5 — Trang Trợ giúp và tích hợp Contact

**Dependency:** Task 15.4.

- [x] Tạo `resources/views/frontend/help.blade.php` dùng layout storefront.
- [x] Xây FAQ accordion semantic, mở/đóng được bằng keyboard và no-JS vẫn đọc được.
- [x] Thêm tìm nhanh FAQ phía client như progressive enhancement.
- [x] Thêm CTA Track Order và Contact theo ngữ cảnh.
- [x] Prefill Contact reason/order code chỉ qua allowlist/validation và không auto-submit.
- [x] Giữ nội dung hữu ích khi database chưa có FAQ.

**Kết quả cần đạt:** bấm Trợ giúp mở help hub VI/EN, tìm FAQ nhanh và chuyển tiếp đúng luồng hỗ trợ hiện hữu.

**Kế hoạch test:** rendered FAQ, hidden FAQ, search progressive enhancement, contact prefill validation, keyboard/ARIA, mobile và no-JS.

### [x] Task 15.6 — Đa ngôn ngữ, navigation và storefront integration

**Dependency:** Task 15.3 và Task 15.5.

- [x] Bổ sung toàn bộ translation key VI/EN cho Track Order và Help.
- [x] Giữ hai nút top bar, footer/menu động và active state trỏ đúng named route.
- [x] Thêm liên kết chéo Track Order ↔ Help ↔ Contact ↔ Account khi phù hợp.
- [x] Đảm bảo locale switch giữ safe destination, không mang PII qua URL.
- [x] Rà SEO metadata; kết quả lookup phải `noindex,nofollow`, help public có metadata phù hợp.

**Kết quả cần đạt:** hai chức năng nhất quán trên desktop/mobile, VI/EN và các điểm vào storefront.

**Kế hoạch test:** route generation dưới base path, locale persistence, menu/footer links, metadata và safe redirect.

### [x] Task 15.7 — Security, accessibility và integration tests

**Dependency:** Task 15.2–15.6.

- [x] Viết feature tests cho lookup authorization/privacy và FAQ consumer.
- [x] Test admin session, inactive/blocked customer và guest/customer boundary.
- [x] Test validation, CSRF, throttle, generic errors, no-store và output escaping.
- [x] Test query count/eager loading cho recent orders, items và histories.
- [x] Chạy accessibility/keyboard/no-JS và responsive visual QA.

**Kết quả cần đạt:** các boundary nhạy cảm được tự động hóa và UI vượt kiểm tra accessibility cơ bản.

**Kế hoạch test:** `php artisan test --filter=StorefrontOrderTrackingTest`, `php artisan test --filter=StorefrontHelpTest`, route inspection và visual QA.

### [x] Task 15.8 — Quality gate và đồng bộ tài liệu

**Dependency:** Task 15.7.

- [x] Chạy targeted suites Track Order, Help, Contact, Orders, Locale và Authentication.
- [x] Chạy full regression `php artisan test`.
- [x] Chạy `php artisan route:list`, PHP lint liên quan và frontend build nếu sửa JavaScript/CSS bundle.
- [x] Chạy `node --check docs/assets/pm-board/pm-board.js` và kiểm tra ID/module/phase/KPI.
- [x] Visual QA desktop/mobile, VI/EN, guest/customer, JS/no-JS.
- [x] Đồng bộ checklist roadmap, task files/test/status, decisions/risks/activity dashboard theo kết quả thật.

**Kết quả cần đạt:** chỉ chuyển phase sang `done` khi code, test, visual QA, roadmap và dashboard cùng trạng thái.

**Kế hoạch test:** targeted + full regression; không ghi số test/assertion trước khi lệnh chạy thực tế.

## 4.1. Kết quả triển khai hiện tại — 02/12/2026

- Đã thay route placeholder bằng `StorefrontOrderTrackingController` và `StorefrontHelpController`.
- Track Order đã có POST lookup với throttle, owner scope cho customer, đối chiếu guest bằng email/số điện thoại, generic failure, masking và timeline từ Order history.
- Help đã đọc FAQ published theo locale/sort order, fallback bản dịch, escape output và tìm kiếm client-side có no-JS fallback.
- CTA từ Track Order sang Contact đã prefill `reason=order` và mã đơn qua allowlist.
- Targeted suites: 38 tests / 163 assertions; full regression: 555 tests / 4.737 assertions đều đạt.
- `node --check`, `route:list`, PHP lint và `git diff --check` đạt.
- Người dùng đã xác nhận visual/accessibility QA desktop/mobile, VI/EN, guest/customer và JS/no-JS đạt; phase đủ điều kiện đóng.

### UI refresh sau phản hồi người dùng

Trang Help đã được làm lại sau feedback trực quan: bỏ layout account chung, bổ sung hero tương phản cao, search panel riêng, FAQ card accordion có số thứ tự/chevron, CTA Track Order và Contact dạng action card, cùng responsive breakpoints cho tablet/mobile. `StorefrontHelpTest` tiếp tục đạt 3 tests / 10 assertions.

## 5. Thứ tự triển khai đề xuất

1. **15.1** khóa contract và security matrix.
2. Có thể triển khai song song **15.2 → 15.3** (Track Order) và **15.4 → 15.5** (Help) sau khi 15.1 hoàn tất.
3. **15.6** tích hợp locale/navigation sau khi cả hai trang có contract ổn định.
4. **15.7** hardening và integration tests.
5. **15.8** quality gate, full regression và đóng roadmap.

## 6. File dự kiến

- `routes/web.php`
- `app/Http/Controllers/StorefrontOrderTrackingController.php`
- `app/Http/Controllers/StorefrontHelpController.php`
- `app/Http/Requests/TrackOrderRequest.php`
- `app/Services/StorefrontOrderTrackingService.php`
- `app/Services/StorefrontHelpService.php`
- `app/Support/StorefrontOrderPresenter.php`
- `resources/views/frontend/track-order.blade.php`
- `resources/views/frontend/help.blade.php`
- `resources/views/frontend/contact.blade.php`
- `resources/views/frontend/layout.blade.php`
- `lang/vi/frontend.php`
- `lang/en/frontend.php`
- `public/assets/frontend/css/style.css`
- `public/assets/frontend/js/main.js`
- `tests/Feature/StorefrontOrderTrackingTest.php`
- `tests/Feature/StorefrontHelpTest.php`
- `docs/task-logs/track-order-tro-giup-roadmap.md`
- `docs/assets/pm-board/pm-board.js`

Danh sách file là dự kiến; khi triển khai phải cập nhật dashboard theo file thực tế, không tạo file chỉ để khớp roadmap.

## 7. Điều kiện hoàn tất phase

- Hai nút Track Order và Trợ giúp không còn dẫn tới view thiếu.
- Guest/customer lookup đúng privacy contract và không enumerate Order.
- Track Order hiển thị timeline/status/payment/item snapshot đúng dữ liệu thật.
- Help chỉ hiển thị FAQ published đúng locale, search/accordion accessible và có empty state.
- Contact được tái sử dụng, không tạo workflow hỗ trợ trùng lặp.
- VI/EN, responsive, keyboard và no-JS đã được kiểm tra.
- Targeted tests và full regression đạt; số test/assertion được ghi từ output thực tế.
- Roadmap và Task 15.1–15.8 trong `pm-board.js` đồng bộ hoàn toàn.
