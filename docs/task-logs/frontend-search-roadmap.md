# Roadmap — Tìm kiếm sản phẩm trên frontend

> **Trạng thái: ĐANG MỞ RỘNG — 03/12/2026.** Baseline full-text search đã hoàn tất; phase mới bổ sung autocomplete suggestions tối đa 10 sản phẩm, loading state và điều hướng product detail.

## 1. Mục tiêu

Biến ô tìm kiếm trong header storefront thành chức năng thật: người dùng nhập từ khóa, submit tới Shop với query `q`, tìm trên toàn bộ trường catalog liên quan và vẫn dùng được khi JavaScript tắt.

## 2. Baseline

- Header hiện có `<form class="search">` nhưng `onsubmit="event.preventDefault();"`, input không có `name` và không có action.
- `GET /shop` đã nhận `q` qua `StorefrontCatalogRequest` và `StorefrontCatalogService`; search cần phủ tên/SKU/slug/mô tả sản phẩm và tên/slug brand, category.
- Trang Shop đã có form search riêng, query string và AJAX progressive enhancement.

## 3. Task triển khai

### [x] Task 16.1 — Chốt contract frontend search

**Dependency:** Storefront Catalog P9; locale P8.

- [x] Giữ `GET /shop` làm canonical search endpoint.
- [x] Dùng tham số `q`, không tạo route search thứ hai.
- [x] Submit rỗng chuyển tới Shop không có query rác.
- [x] Giữ safe URL, CSRF không cần cho GET và hỗ trợ no-JS.

### [x] Task 16.2 — Nối form header vào catalog

**Dependency:** Task 16.1.

- [x] Thêm `action="{{ route('shop') }}"`, `method="GET"`, `name="q"`.
- [x] Giữ placeholder/aria label VI/EN hiện có.
- [x] Hiển thị từ khóa hiện tại khi đang ở Shop.
- [x] Nút submit hoạt động bằng keyboard và mobile.

### [x] Task 16.3 — Progressive enhancement và accessibility

**Dependency:** Task 16.2.

- [x] JavaScript chỉ hỗ trợ UX tùy chọn, không chặn native submit.
- [x] Không đưa query hoặc dữ liệu riêng tư vào localStorage.
- [x] Giữ focus/keyboard và thông báo lỗi tự nhiên của trình duyệt.

### [x] Task 16.4 — Quality gate và đồng bộ dashboard

**Dependency:** Task 16.3.

- [x] Test header action tới `shop?q`.
- [x] Test catalog nhận query và hiển thị kết quả.
- [x] Chạy targeted test, full regression, Node/dashboard syntax và diff check.
- [x] Cập nhật dashboard/activity theo kết quả thực tế.

### [x] Task 16.5 — Full-text coverage cho catalog

**Dependency:** Task 16.4.

- [x] Tìm trên tên sản phẩm VI/EN, SKU, slug và mô tả VI/EN.
- [x] Tìm qua tên/slug thương hiệu và danh mục bằng quan hệ Eloquent.
- [x] Tách nhiều token và yêu cầu mọi token khớp ít nhất một trường searchable.
- [x] Bổ sung test cho tên, SKU, brand, category, mô tả và query nhiều token.

### [x] Task 16.6 — Contract endpoint product suggestions

**Trạng thái:** Done — 03/12/2026
**Dependency:** Task 16.5.

- [x] Chốt `GET /search/suggestions` và route name `storefront.search.suggestions`.
- [x] Chuẩn hóa response JSON chỉ gồm dữ liệu card cần thiết, URL do server tạo bằng `products.show`.
- [x] Giữ query full-text dùng chung với `/shop`, giới hạn cứng tối đa 10 sản phẩm.
- [x] Xác định behavior query rỗng/ngắn, locale fallback, published boundary và throttle.

**Kết quả thực tế:** `StorefrontSearchSuggestionTest` đạt 3 tests/19 assertions; kết hợp `FrontendSearchTest` đạt 7 tests/42 assertions. Route `storefront.search.suggestions`, PHP lint, Node dashboard syntax và diff check đạt. Không tạo migration.

### [x] Task 16.7 — Backend query và security suggestions

**Dependency:** Task 16.6.

- [x] Tách query builder dùng chung giữa catalog pagination và suggestions.
- [x] Eager-load image/category/brand, deterministic ordering và không trả raw model/private fields.
- [x] Thêm Form Request, controller/service và rate limiter cho request theo từng ký tự.
- [x] Test product name, SKU, brand, category, description, multi-token, max 10 và inactive boundary.

**Kết quả thực tế:** `StorefrontSearchSuggestionTest` đạt 4 tests/24 assertions; cùng `FrontendSearchTest` đạt 8 tests/47 assertions. Dedicated throttle, validation, PHP lint, route list và Node dashboard syntax đạt.

### [x] Task 16.8 — Header autocomplete, loading và keyboard UX

**Trạng thái:** Done — 03/12/2026
**Dependency:** Task 16.7.

- [x] Debounce, AbortController, stale-response guard và loading/skeleton state.
- [x] Dropdown `combobox/listbox/option`, ArrowUp/Down, Enter, Escape và click-outside.
- [x] Click suggestion điều hướng tới đúng product detail server-provided URL.
- [x] Giữ native submit `/shop?q` khi JavaScript tắt.

**Kết quả thực tế:** `FrontendSearchSuggestionTest`, `StorefrontSearchSuggestionTest` và `FrontendSearchTest` đạt 10 tests/60 assertions; Node syntax, progressive enhancement contract và diff check đạt.

### [x] Task 16.9 — Responsive mobile và translation

**Trạng thái:** Done — 03/12/2026
**Dependency:** Task 16.8.

- [x] Hiển thị search hợp lệ trên mobile thay cho trạng thái đang ẩn ở breakpoint hiện tại.
- [x] Responsive dropdown không overflow, touch target đủ lớn và z-index đúng.
- [x] Bổ sung translation keys cho loading, empty, error và accessibility announcement VI/EN.

**Kết quả thực tế:** Header mobile chuyển sang layout hai hàng có search; dropdown có touch target/overflow/z-index và translation keys VI/EN. Static responsive/reduced-motion contract đạt trong `FrontendSearchSuggestionTest`.

### [x] Task 16.10 — Quality gate product suggestions

**Trạng thái:** Done — 03/12/2026
**Dependency:** Task 16.7, 16.8, 16.9.

- [x] Targeted feature tests, full regression, route/PHP/Node syntax và diff check.
- [x] QA desktop/tablet/mobile, keyboard, reduced motion, slow network và no-JS fallback.
- [x] Đồng bộ roadmap, `pm-board.js`, Test Center và activity theo số liệu thực tế.

**Kết quả chạy 03/12/2026:** Targeted search/suggestions đạt **10 tests / 60 assertions**; full regression đạt **584 tests / 4.952 assertions**. Route `storefront.search.suggestions`, PHP lint, Node syntax, duplicate task ID check (147 IDs) và `git diff --check` đạt. Browser QA xác nhận dropdown desktop/mobile hiển thị đúng, loading không còn treo sau khi response, keyboard/product detail link hoạt động và responsive layout không overflow.

## 4. Kết quả thực tế

- Header search đã submit native tới `/shop?q=...`; catalog backend xử lý full-text theo tên/SKU/slug/mô tả sản phẩm, brand và category.
- Không thêm migration hoặc endpoint mới.
- `FrontendSearchTest`: 4 tests / 23 assertions đạt.
- Full regression sau khi mở rộng full-text: 559 tests / 4.756 assertions đạt.
