# Case study – Mộc Roastery: cửa hàng cà phê WooCommerce tự code trên Storefront

> Bản nháp do Reviewer viết ngày 2026-12-05. Chỗ ghi `[đo sau khi deploy]` sẽ điền sau khi có link Vercel, PageSpeed và video.
> Website demo cho portfolio, không phải cửa hàng thật. Tác giả "Linh Pham" và mọi khách hàng đều là nhân vật hư cấu.

## Vấn đề

Một xưởng rang cà phê đặc sản nhỏ ở Đà Lạt (hư cấu) cần cửa hàng online tiếng Anh, giá USD, bán cho khách ở Mỹ và quốc tế:

- 13 sản phẩm: 8 loại hạt có biến thể (Weight × Grind = 9 biến thể mỗi loại), drip bag, dụng cụ, combo quà tặng.
- Khách phải lọc nhanh theo kiểu rang, vùng trồng, cách pha, giá và còn hàng. Mỗi thẻ sản phẩm cần thấy ngay mức rang và hương vị.
- Giỏ hàng khuyến khích đơn ≥ $50 (miễn phí ship). Có mã giảm giá, 2 vùng ship.
- Checkout ngắn, dùng tốt ở 375 px. Email đơn hàng theo màu thương hiệu.
- Có form liên hệ và form nhận tin lưu trong admin, chặn được spam.

Ràng buộc:
- WordPress chạy local trên SQLite, không MySQL, không Docker.
- Không dùng plugin trả phí, page builder, plugin SEO hay plugin form.
- Stripe/PayPal chỉ ở test/sandbox, khóa do chủ site tự dán.
- Ngoài WooCommerce và 4 plugin vận hành được phép, mọi tính năng phải tự viết.

## Giải pháp

- **Tách vai trò.**
  - Child theme `moc-child` chỉ lo hiển thị: header/footer riêng, trang chủ, thẻ sản phẩm, checkout, 3 template Woo override có `@version`.
  - Plugin `moc-core` giữ mọi dữ liệu và logic: meta Brew guide, CPT `moc_inquiry`, shortcode, bộ lọc, form, SEO, hardening.
  - Đổi theme không mất dữ liệu. Không sửa Storefront hay WooCommerce, chỉ dùng hook.
- **WooCommerce trên SQLite.**
  - Spike T02 chứng minh trước: đơn COD, email, lọc, Action Scheduler đều chạy.
  - Tắt WooCommerce Admin/Analytics (truy vấn MySQL nặng) và tracking.
  - Bỏ job dọn khóa của Stripe dùng `SUBSTRING_INDEX()` (SQLite không có), chỉ khi DB là SQLite.
- **Bộ lọc Shop chạy cả khi không có JS.**
  - Form GET thường (whitelist theo term có thật). Có JS thì lọc AJAX, có `pushState`/Back và `aria-live`.
  - Số đếm của từng giá trị tính từ một "ma trận" sản phẩm × term × giá, chỉ 1 truy vấn mỗi request.
  - Tham số dạng mảng (`?orderby[x][]=`) làm WooCommerce 11 lỗi 500, nên được redirect sạch trước khi query chạy.
- **Form chống spam trên trang có page cache.**
  - Thứ tự kiểm: nonce → honeypot → time-trap HMAC (ký theo loại form, lấy từ endpoint không cache) → validate → rate limit theo IP đã băm.
  - Lưu bản ghi private, gửi email cho admin, rồi PRG 303.
  - Request bị chặn không ghi gì vào DB.
- **SEO và quyền riêng tư tự code.**
  - Meta description, canonical, Open Graph, `noindex` cho giỏ/checkout/tài khoản.
  - Thêm `Organization` + `brand` vào JSON-LD `Product` của Woo (mỗi trang đúng 1 khối Product).
  - Trang tác giả không có bài công khai trả 404, nên login quản trị không lộ.
  - Tắt XML-RPC, bỏ thẻ generator. Form quên mật khẩu trả lời giống nhau dù email có tồn tại hay không.
- **Hiệu năng (T25).**
  - CSS theme bản min in inline trong trang đã nén của WP Super Cache.
  - Icon font của Storefront tải sau lần vẽ đầu.
  - Bỏ jQuery Migrate, emoji, cart-fragments. jQuery và script Woo chạy `defer`.
  - Gallery lazy, chỉ ảnh LCP tải eager với `fetchpriority="high"`. Font tự host, preload 2 tệp.

## Phần tự code

| Hạng mục | Vị trí |
| --- | --- |
| Nhãn mức rang + tối đa 3 hương vị trên thẻ, nhãn "Sold out", giá "From" | `moc-child/woocommerce/content-product.php`, `inc/product-card.php` |
| Thanh tiến độ miễn phí ship ở giỏ và mini-cart (fragment), ẩn phí ship khi đã miễn phí | `moc-core/includes/free-shipping-bar.php` |
| Tab "Brew guide" từ meta sản phẩm, meta box có nonce + capability | `moc-core/includes/brew-guide-tab.php`, `meta-boxes.php` |
| Bộ lọc Shop (loại, rang, vùng, cách pha, giá, còn hàng): không JS và AJAX, chip, sort, grid/list | `moc-core/includes/shop-filter.php`, `moc-child/template-parts/shop-filter.php`, `assets/js/shop-filter.js` |
| `[moc_best_sellers]` theo `total_sales` | `moc-core/includes/shortcode-best-sellers.php` |
| Form liên hệ + nhận tin một hàng, CPT Inquiries private | `moc-core/includes/form-*.php`, `inquiry.php` |
| SEO, hardening, author privacy, page cache cho bản xuất tĩnh | `moc-core/includes/seo.php`, `hardening.php`, `author-privacy.php`, `wpsc-static-export.php` |
| Checkout gọn, My account, email multipart màu brand | `moc-child/inc/checkout.php`, `seed/setup-woo.php` |
| Seed idempotent: 13 sản phẩm, 15 trang, menu, cấu hình cửa hàng | `seed/*.sh`, `seed/*.php`, `seed/data/` |

## Kết quả (số đo)

| Chỉ số | Giá trị | Nguồn |
| --- | --- | --- |
| Lighthouse mobile `/shop/` (local `php -S`, không nén) | Performance 87, A11y/BP/SEO 100, CLS 0 | QC-LAYOUT vòng 4 |
| Lighthouse mobile bản tĩnh qua server gzip (mô phỏng Vercel) | Trang chủ 92, `/shop/` 97, PDP 94. A11y 100. LCP 3,23 / 2,56 / 3,08 s. CLS ≤ 0,015 | Reviewer vòng 1 |
| PageSpeed Insights thật (mobile) trên Vercel | `[đo sau khi deploy]` | – |
| PHPCS (WordPress + PHPCompatibilityWP) | 0 lỗi, 0 cảnh báo trên 41 tệp | Reviewer chạy lại |
| PHP warning/notice khi chạy toàn bộ QC | 0 (`check-php-log` PASS) | QC + Reviewer |
| Accessibility (axe) | 0 lỗi critical/serious ở hơn 84 trạng thái × 375/1280 | QC-LAYOUT vòng 4 |
| Bảo mật | 0 mục mở sau SECURITY-AUDIT (1 Medium + 4 Low đã sửa) và QC-E2E (1 Major + 5 Low đã sửa) | SECURITY-AUDIT, QC-E2E, REVIEW |
| Test tự động (Playwright) | Layout 51, cache/form 3, e2e 7 (+2 skip có lý do) | QC-LAYOUT vòng 4 |
| Bản tĩnh | 51 trang HTML, 16 MB, 0 link localhost, 0 lỗi console ở 7 trang × 2 khung | REVIEW |
| Video demo bản đầy đủ | `[đo sau khi deploy]` | – |

## Bài học

- Chạy spike rủi ro trước (WooCommerce trên SQLite) để không phải làm lại 20 task phía sau.
- Trang có page cache thì không được in giá trị theo thời gian (time-trap) vào HTML. Phải lấy từ một endpoint không cache.
- Mọi tham số GET/POST phải kiểm kiểu trước khi sanitize. Một `[]` trong URL đủ làm WooCommerce trả 500.
- Thay đổi theo yêu cầu người dùng (CR-01: 1 ô số lượng, select thay pill, Gift Combo thành simple) được ghi thành CR và QC lại, không sửa lặng lẽ.
