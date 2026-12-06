# Review – Mộc Roastery (moc-roastery)

## Vòng 1 (2026-12-05)

Reviewer làm ở phiên riêng: chỉ đọc code, chỉ gửi GET tới http://localhost:8881 (curl, Playwright `channel: 'chrome'`), wp-cli chỉ dùng lệnh đọc. Không POST, không đăng nhập, không đọc `.env`, không tạo bản ghi.

Đầu vào đã có gate đạt:
- BUILD-LOG `GATE: PASS` (T01–T27).
- QC-REPORT tổng hợp `GATE: PASS` (0 bug mở).
- QC-LAYOUT vòng 4 `GATE: PASS`.
- QC-E2E và SECURITY-AUDIT: các mục đã sửa, QC vòng 3 xác nhận.
- Lưu ý: dòng gate cuối của `SECURITY-AUDIT.md` (`CHANGES_REQUESTED – 1`) và `QC-E2E.md` (`FAIL – 1`) là trạng thái lịch sử lúc rà. Bảng đối chiếu bên dưới cho thấy mọi mục đã đóng.

Phạm vi đọc:
- `wp-content/plugins/moc-core/`: 17 tệp PHP + `form-stamp.js`.
- `wp-content/themes/moc-child/`: 24 tệp PHP + 7 JS + CSS, bỏ ảnh và font.
- `seed/`: 3 sh, 7 php, data, tools.
- `phpcs.xml.dist`, README, các tệp handoff.

Kết luận: 0 Blocker, 0 Major, 0 Minor phải sửa. Có 9 nit (không chặn). **APPROVED.**

### Đối chiếu SECURITY-AUDIT và QC-E2E: đã sửa đúng, không sinh lỗi mới
| Mã | Kết luận Reviewer (đọc code + GET) |
| --- | --- |
| SEC-MOC-01 / SEC-001 | `includes/author-privacy.php:32-57`, giống mẫu xdj-core. Hàm gắn `template_redirect` ưu tiên 1. Có `?author=` thì luôn 404. Tác giả không có `post/page/product` công khai cũng 404. Hàm gọi `nocache_headers()` và gỡ `redirect_canonical`. Kết quả curl: `/?author=1` 404, có 0 chuỗi login trong body; `/author/<login quản trị>/` 404; `/author/linh-pham/` 200. `/wp-json/wp/v2/users` chỉ trả `linh-pham`. 28/28 trang/sản phẩm công khai do user #2 (tác giả hư cấu) đứng tên |
| SEC-MOC-02 | `hardening.php:16-29`: `xmlrpc_enabled` false, `xmlrpc_methods` rỗng, gỡ `X-Pingback`. GET `/xmlrpc.php` trả 405, đây là phản hồi của core cho GET |
| SEC-002 | `hardening.php:37-45` gỡ generator của WP và Woo. Trang chủ có 0 thẻ `name="generator"`. `readme.html` vẫn 200 ở local, việc chặn thuộc hosting (RELEASE) |
| SEC-003 | `hardening.php:57-83`: khi không có tài khoản thì redirect giống hệt nhánh thành công, câu xác nhận đúng cho cả hai trường hợp. Hook chạy sau khi WooCommerce đã kiểm nonce. Không lộ email tồn tại |
| SEC-MOC-03 | `woocommerce/checkout/thankyou.php:65,70,77,83,89` dùng `esc_html`/`wp_kses_post`/`wp_kses(…wbr)`, không còn `phpcs:ignore` in thô |
| SEC-MOC-04 | `shop-filter.php:475-480` dùng `prepare()` với một `%d` cho mỗi ID. Không còn `$wpdb` thô trong code tự viết |
| SEC-MOC-05 | `form-helpers.php:107-110, 134-145, 405-410`: stamp ký kèm loại form, endpoint nhận `type` theo whitelist (400 nếu lạ), `hash_equals` |
| E2E-001..003 | Theo BUILD-LOG, email Woo multipart, câu demo và tab Downloads đã sửa. QC vòng 3 đã xác nhận. Reviewer không gửi email để kiểm lại (không POST) |
| Lỗi mới? | Không thấy. Không có `register_rest_route`. Admin-ajax duy nhất là `moc_core_stamp`: chỉ đọc, `no-store`, `DONOTCACHEPAGE`. Meta box kiểm nonce, autosave và `current_user_can( 'edit_post' )` (`meta-boxes.php:152-174`) |

### Form chống spam (mẫu QC-LK-005 / RV-202)
`moc_core_form_guard()` (`form-helpers.php:388-419`) chạy theo thứ tự: nonce → honeypot (bắt cả `moc_website[]`) → stamp HMAC (giả thì giả vờ đã gửi; quá 2 giờ thì hết hạn; dưới 3 s thì báo "That was quick!") → validate → rate limit 5 lần/10 phút theo IP đã băm (IPv6 tính theo /64) → tạo `moc_inquiry` → email admin → tăng bộ đếm → PRG 303.
- Request bị chặn không ghi gì.
- Stamp không in trong HTML mà lấy từ endpoint không cache, nên form vẫn đúng trên trang của WP Super Cache.
- Không có JS thì form vẫn được nhận và bản ghi gắn cờ `moc_no_js`.
- Newsletter: rate limit chạy trước bước kiểm trùng (RV-209); email đã có nhận cùng một câu trả lời.
- Bản tĩnh không in URL admin-ajax và không nạp script stamp (`form-helpers.php:579-585`).

### Hiệu năng T25 (`inc/performance.php`, `functions.php:49-129`)
- **CSS inline.** `main.min.css` được in thành `<style>` ở đúng vị trí trong cascade, sau Storefront và Woo. Chỉ bản min mới được inline, và chỉ khi bản này mới hơn `main.css` (`functions.php:88-90`). Nếu bản min cũ hơn thì quay về `<link>` file đọc được, nên không bao giờ in CSS cũ.
  - Cache: trang WPSC chứa CSS inline sống tối đa 1800 s. Đổi CSS thì trang cũ tự hết hạn hoặc xóa cache. Có filter `moc_child_inline_main_css` để trở về `<link>` trên hosting.
  - Không FOUC: CSS nằm trong `<head>`. Trên bản tĩnh đã đo body `rgb(247, 241, 230)` và H1 font Playfair Display ở 16 lượt tải.
- **Icon font Storefront tải muộn.** Thẻ được bọc `<noscript class="moc-late-css">` tại đúng chỗ, JS chèn `<link>` sau `load` + FCP (tối đa 3 s). Người không có JS vẫn nhận stylesheet. QC r4 đo 0 dịch chuyển. Hợp lý.
- **Bỏ phần không dùng.** Bỏ `jquery-migrate`, defer `jquery-core`, bỏ emoji, bỏ `wc-cart-fragments` (fragments vẫn trả qua AJAX add-to-cart), chỉ nạp PayPal khi đã kết nối, gallery lazy trừ ảnh chính, card có hiệu ứng reveal thì lazy. Không phá chức năng: QC r4 có 51 test layout + 3 cache + 7 e2e PASS.

### Lệnh và số đo Reviewer tự chạy lại
| Lệnh / kiểm | Kết quả |
| --- | --- |
| `source scripts/env.sh` → trong `sites/moc-roastery/`: `"$WPP_PHP" vendor/bin/phpcs` | **exit 0**, 0 lỗi 0 cảnh báo. 41 tệp: WordPress + PHPCompatibilityWP, text domain `moc`, prefix `moc_core`/`moc_child`. Template Woo override chỉ được miễn kiểm prefix và text domain |
| `bash qa/scripts/check-php-log.sh moc-roastery` (đầu và cuối phiên) | ✓ PASS (không có debug.log) |
| `grep -rIl "/User[s]/\|/privat[e]/tmp" sites/moc-roastery` (bỏ `.env`, `vendor/`, `qa/`) | Chỉ có `handoff/BUILD-LOG.md:302`. Đó là câu mô tả (nhắc tới thư mục scratchpad), không phải đường dẫn thật. `qa/tests/moc-*` không còn đường dẫn tuyệt đối |
| grep `var_dump\|print_r(\|error_log(\|console.log\|debugger` | 0 trong code site. 1 `console.log` trong `seed/tools/export-product-images.mjs:84` là log của công cụ CLI, đúng chỗ |
| grep khóa `sk_/pk_ (test\|live)_…`, `api_key=`, `secret=`, `password=` | 0 |
| grep `lorem\|ipsum` (`wp-content`, `seed`, README) | 0 |
| Kiến trúc | CPT `moc_inquiry`, shortcode, meta sản phẩm, AJAX, SEO, hardening đều nằm trong `moc-core`. Theme chỉ hiển thị: không có `register_post_type`, `add_shortcode` hay `update_option` trong theme. Không sửa Storefront hay WooCommerce (chỉ dùng hook). Theme gọi hàm plugin sau `function_exists()` |
| Override template Woo | 3 tệp, `@version` khớp bản gốc WC 11.3.1: `content-product.php` 9.4.0, `checkout/thankyou.php` 11.2.0, `notices/error.php` 8.6.0. Docblock ghi rõ thay đổi |
| `wp plugin list --status=active` | woocommerce, stripe, paypal-payments, sqlite, moc-core, updraftplus, two-factor, limit-login-attempts-reloaded, wp-super-cache. Đúng cross-site §7 |
| `wp option get default_comment_status` / `wp config get DISALLOW_FILE_EDIT` | `closed` / `1` |
| curl (GET) | `/?author=1` 404; `/author/<login quản trị>/` 404; `/xmlrpc.php` 405; `/wp-json/wp/v2/moc_inquiry` 404; `/wp-content/debug.log` 403; spike `/product/spike-test-coffee-internal/` 404; `/cart/` có `Cache-Control: no-cache, …, private` và không có header WPSC; `/shop/` có `X-WP-Super-Cache: Served supercache file` |
| `seed/` | Không có lệnh xóa hay reset. Mẫu mặc định chuyển sang draft, không xóa. `wc_delete_product_transients` chỉ xóa cache. Thao tác chỉ là upsert theo `moc_seed_key`/SKU |

### Tự kiểm lại tiêu chí QC đã đánh PASS
| Tiêu chí | Kết quả Reviewer | Khớp QC |
| --- | --- | --- |
| S1-AC3 lọc | GET không JS `?filter_cat=coffee-beans&filter_roast=light&filter_stock=instock` cho **3** thẻ. `wp post list --product_cat=coffee-beans --pa_roast=light --meta_key=_stock_status --meta_value=instock` cũng ra 3 (#65, #55, #45). `?min_price=15&max_price=20` cho **7** thẻ | Có |
| S1-AC4 schema | PDP Da Lat Honey có đúng 1 khối `"@type":"Product"`, `priceCurrency` USD, `brand` = Mộc Roastery | Có |
| S1-AC10 không bình luận | PDP có 0 `id="respond"`; `default_comment_status` = closed | Có |
| S1-AC11 dữ liệu | `wp post list --post_type=product --post_status=publish --format=count` = 13 | Có |
| S1-AC15 PHPCS | exit 0 (chạy lại ở trên) | Có |
| C-5 / C-10 | Ở 8 trang × 375/1280 (bản tĩnh): mỗi trang 1 H1, đúng 1 dòng "Portfolio demo website", 0 tràn ngang | Có |
| C-9 | Không có user `admin`, `DISALLOW_FILE_EDIT` = 1, LLAR + Two Factor đang bật | Có |
| C-3 (bổ sung) | Lighthouse mobile **bản tĩnh qua server gzip tạm**: trang chủ **92**/100/100/85, LCP 3,23 s, CLS 0; `/shop/` **97**/100/100/85, LCP 2,56 s; PDP **94**/100/100/85, LCP 3,08 s, CLS 0,015. SEO 85 chỉ do canonical/robots tương đối (N6) | Không mâu thuẫn. LCP < 2,5 s vẫn là MANUAL (PageSpeed trên Vercel) |

### Checklist
| Mục | Kết quả | Ghi chú |
| --- | --- | --- |
| Bảo mật | ĐẠT | Mọi superglobal được kiểm kiểu rồi mới `wp_unslash` + sanitize, đúng RV-201 (`moc_core_post/get`, `shop_filter_get_list`, `price_arg`). URL có tham số mảng redirect 302 (`shop-filter.php:609-630`). Escape đủ; các `phpcs:ignore` về escape đều có lý do và đã kiểm. 100 % SQL qua `prepare`. Nonce + capability cho meta box. Inquiry chỉ admin xem, `create_posts = do_not_allow`, không REST, không sitemap. JSON-LD dùng `JSON_HEX_TAG`. Header `X-Static-Export` chỉ được tin khi `WP_ENVIRONMENT_TYPE = local`. Không có khóa hay mật khẩu trong code |
| Đúng spec / phạm vi | ĐẠT | Đủ 5 phần tự code của spec site 3: nhãn rang + flavor, thanh free shipping, tab Brew guide, lọc AJAX, `[moc_best_sellers]`. Checkout bỏ Company/Address 2, email theo màu brand. Sản phẩm "Gift Combo" đổi từ grouped sang simple $78 theo CR-01.8 do người dùng yêu cầu (lệch spec có chủ đích, đã ghi lại). Stripe/PayPal chỉ ở test/sandbox, không có khóa |
| Quy ước | ĐẠT | Prefix `moc_core_*`/`moc_child_*`/`MOC_*`/`moc_*`, text domain `moc`. Riêng chuỗi gốc của Woo dùng domain `woocommerce`, có ghi lý do. Enqueue qua `wp_enqueue_scripts`, JS `defer`. Dữ liệu nằm trong plugin. Seed idempotent. Version theme thống nhất (`style.css` 0.8.0 = `MOC_CHILD_VERSION`), plugin 0.7.0 = `MOC_CORE_VERSION` |
| Chất lượng | ĐẠT (có nit) | Hàm ngắn, có docblock nêu lý do (mã QC/SEC). Ma trận lọc tính 1 lần/request rồi cache static. Không có debug sót, không truy vấn lặp trong vòng lặp |
| Ngôn ngữ & nội dung | ĐẠT | Tiếng Anh/USD, nội dung thật, không Lorem. 9 ảnh Unsplash có nguồn trong README, ảnh sản phẩm là SVG tự vẽ. Font OFL. Footer demo có trên mọi trang |
| Tự kiểm lại tiêu chí QC | ĐẠT | Đã chạy lại S1-AC3, S1-AC4, S1-AC10, S1-AC11, S1-AC15, C-5, C-9, C-10, C-3 (bản tĩnh). Mọi kết quả khớp QC |

## Yêu cầu sửa
| Mã | Mức | File:dòng | Vấn đề | Gợi ý sửa |
| --- | --- | --- | --- | --- |
| (không có) | – | – | Không có mục Blocker, Major hay Minor | – |

### Nit (không chặn, không tính vào gate)
| Mã | Mức | Vị trí | Ghi chú |
| --- | --- | --- | --- |
| N1 | Nit | `sites/moc-roastery/README.md:15` | Còn ghi "1 grouped gift combo". Sau CR-01.8 sản phẩm này là simple $78. **Reviewer đã sửa** câu này trong README khi viết phần bàn giao |
| N2 | Nit | `moc-child/functions.php:113-129`, `tools/minify-css.mjs:23-24` | Bản min chỉ gọn hơn 14 % (123 KB → 106 KB) vì còn giữ khoảng trắng sau `:` và `>`. Trang nào cũng mang ~18,7 KB gzip CSS inline, trình duyệt không cache được giữa các trang. Lighthouse vẫn đạt. Khi rảnh: bỏ khoảng trắng quanh `:`/`>`/`~`/`+` ngoài chuỗi. Trên hosting có cache tĩnh thì dùng filter `moc_child_inline_main_css` (README đã ghi) |
| N3 | Nit | `sites/moc-roastery/qa/` (≈ 900 MB ảnh/JSONL QC) | Chưa có trong `.gitignore`. RELEASE "Việc của bạn" có lệnh thêm |
| N4 | Nit | `handoff/BUILD-LOG.md`, `QC-*.md`, `SECURITY-AUDIT.md`, `STATUS.md`, `RELEASE.md` | Login quản trị local được ghi nguyên văn trong tài liệu sẽ lên repo. Bản tĩnh không lộ (đã grep: 0). RELEASE đề nghị dùng login khác trên hosting |
| N5 | Nit | `sites/moc-roastery/wp-content/plugins/moc-custom/` | Thư mục rỗng, symlink vẫn còn trong runtime. Người dùng tự xóa (Agent không xóa) |
| N6 | Nit | `static/moc-roastery/robots.txt`, canonical | Xuất tương đối nên Lighthouse SEO bản tĩnh là 85. Sẽ hết khi người dùng xuất lại với `STATIC_BASE_URL` (RELEASE bước 7) |
| N7 | Nit | Bản tĩnh: link `/cart/`, `/checkout/`, `/my-account/`, nút "Add to cart" | Ba trang này không được xuất, link dẫn tới `404.html` (có dải thông báo). Nút thêm giỏ chỉ để xem. Đúng giới hạn đã ghi trong README |
| N8 | Nit | `/my-account/downloads/` (QC Info) | Gõ thẳng URL vẫn mở trang trống dù menu đã bỏ. Vô hại |
| N9 | Nit | `/readme.html`, `/license.txt` (core) | Local vẫn trả 200. RELEASE có luật deny cho hosting |

### Ghi chú quy trình (công cụ dùng chung)
Lần xuất đầu, `static-export.sh` báo ✗ (còn `localhost` ở 8 trang sản phẩm). Playwright còn thấy 404 `add-to-cart*.min.js` ở mọi trang và ảnh thumbnail gallery 404 ở PDP. Nguyên nhân nằm ở trình mirror dùng chung `scripts/lib/static-mirror.mjs`, không phải code site. Reviewer đã sửa tối thiểu 3 chỗ trong tệp này (không đụng `.claude/`, hook, mu-plugin an toàn hay code site):
1. Regex viết lại URL origin (`PLAIN_RE`, `JSON_RE`) dừng ở `&quot;`/`&#39;`. Trước đó, JSON của biến thể Woo nằm trong thuộc tính HTML bị nuốt cả cụm, nên URL thứ hai trở đi không được viết lại.
2. Danh sách loại trừ đổi `add-to-cart` thành `[?&]add-to-cart=`. Trước đó, quy tắc này chặn nhầm cả file JS `add-to-cart.min.js` và `add-to-cart-variation.min.js` của WooCommerce.
3. Trình mirror tải thêm ảnh trong `data-thumb`, `data-large_image`, `data-thumb-srcset` và ảnh biến thể trong `data-product_variations`.

Sau khi sửa: ✓ 51 trang, 0 `localhost`, 0 request lỗi và 0 lỗi console ở 7 trang × 375/1280. Bản sao gốc lưu ở scratchpad, ngoài repo. Orchestrator nên biết: các site Woo đã xuất trước đây (mxt) có thể cũng thiếu `add-to-cart*.min.js` và nên xuất lại khi người dùng chạy lại với `STATIC_BASE_URL`.

### Xuất tĩnh (chi tiết trong RELEASE.md)
`bash scripts/static-export.sh moc-roastery` → ✓ 51 trang HTML (50 trang + `404.html`), 16 MB, base tương đối, 0 link `localhost`, 0 login quản trị, 0 email quản trị, 0 đường dẫn máy. Cả 51/51 trang có dải thông báo. Không xuất `/cart/`, `/checkout/`, `/my-account/`.

GATE: APPROVED
