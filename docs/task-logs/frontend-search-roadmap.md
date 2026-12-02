# Roadmap — Tìm kiếm sản phẩm trên frontend

> **Trạng thái: ĐÃ ĐÓNG — 02/12/2026.** Ô tìm kiếm trên header storefront đã nối vào full-text catalog search, có fallback HTML, hỗ trợ VI/EN và đã kiểm thử.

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

## 4. Kết quả thực tế

- Header search đã submit native tới `/shop?q=...`; catalog backend xử lý full-text theo tên/SKU/slug/mô tả sản phẩm, brand và category.
- Không thêm migration hoặc endpoint mới.
- `FrontendSearchTest`: 4 tests / 23 assertions đạt.
- Full regression sau khi mở rộng full-text: 559 tests / 4.756 assertions đạt.
