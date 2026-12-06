# QC report – moc-roastery · Tổng hợp tới vòng 4 (2026-12-05)

Nguồn bằng chứng: `QC-LAYOUT.md` (vòng 1–4; vòng 3–4 là hiện trạng), `QC-E2E.md`, `SECURITY-AUDIT.md` (đã sửa, QC r3 xác nhận), `BUILD-LOG.md` (T24–T27), ảnh ở `sites/moc-roastery/qa/layout-r3/` và `layout-r4/`. Bản tổng hợp này không chạy lại test; riêng vài lệnh đọc nhanh (curl, wp-cli list/get) để điền bảng C-xx được ghi rõ.
Build kiểm: moc-child 0.8.0, moc-core 0.7.0. Môi trường: Chrome (Playwright), local `http://localhost:8881`. Đơn thử: 5 (#17, #160, #168 processing; #172 completed; #173 refunded).

## Tiêu chí riêng

| Mã | Tiêu chí | Kết quả | Bằng chứng |
| --- | --- | --- | --- |
| S1-AC1 | Đơn Stripe test, PayPal sandbox, mã giảm giá; email đơn đúng người nhận/tiêu đề, không email ra ngoài | MANUAL (phần COD + MOC10 PASS) | Đơn #168 COD + MOC10: subtotal 30, giảm 3,00, ship 6, tổng 33; email khách + admin đúng (BUILD-LOG T24). Email vòng đời #172/#173 đủ, `multipart`, From "Mộc Roastery" (QC-E2E mục 5–6, QC-LAYOUT vòng 3 E2E-001/002). Stripe/PayPal cần khóa người dùng tự dán – chưa có khóa nên chưa chạy |
| S1-AC2 | Đổi biến thể thì giá, ảnh, kho đổi theo | PASS | QC-LAYOUT vòng 2 CR-01.8: 500 g + Whole bean → $34.00, thêm giỏ đúng dòng; BUILD-LOG T14; spec F pdp-state/pdp-add passed ở vòng 3–4 (51/51); biến thể hết hàng/chưa chọn: `pdp-state` |
| S1-AC3 | Bộ lọc đúng với 3 tổ hợp thử | PASS | QC-LAYOUT vòng 2 CR-01.5 + vòng 3: lọc giá 15–20 = 7 thẻ (khớp wp-cli), + Light = 2, không JS `?filter_cat=coffee-beans&filter_roast=light&filter_stock=instock` = 3; BUILD-LOG T12/T13 (3 tổ hợp 4/2/3 khớp wp-cli) |
| S1-AC4 | Schema Product | PASS (Rich Results Test = MANUAL) | `curl` PDP Da Lat Honey Arabica: đúng 1 khối `@type: Product`, `offers.price` 18.00 / `priceCurrency` USD, brand "Mộc Roastery"; SECURITY-AUDIT xác nhận JSON-LD dùng `JSON_HEX_TAG`. Rich Results Test thật chưa chạy |
| S1-AC5 | Giỏ và checkout dùng được ở 375 px | PASS (đặt đơn COD ở 375 chưa chạy lại) | QC-LAYOUT vòng 3–4: giỏ + checkout 360/375 passed, 0 tràn (375/375 cả sau lỗi validate), form coupon, overlay "đang xử lý", axe 0; đặt COD thật chỉ có #168 (desktop, T24) và #172 (QC vòng 1); sau CR không đặt đơn mới theo luật |
| S1-AC6 | Form Contact thật, lưu `moc_inquiry`, nonce/honeypot/validate | PASS | Spec cache 3 passed (vòng 3, vòng 4): contact gửi từ trang cache, gửi ngay bị chặn "That was quick!", sau 4 s lưu; SECURITY-AUDIT "Form spam" (nonce → honeypot → stamp HMAC → validate → rate limit); inquiry 23 bản ghi thử |
| S1-AC7 | Form nhận tin một hàng, email trùng không nhân đôi | PASS | Ảnh `layout-r4/footer-fix-1280.png`: ô email và nút Subscribe cùng hàng; spec cache newsletter passed; BUILD-LOG T20 (đo 360/375/768/1280, lệch ≤ 2 px); SECURITY-AUDIT RV-209 (cùng một câu cho email đã có) |
| S1-AC8 | Chuyển động, reduced-motion, không tụt Lighthouse | PASS (hover/parallax mặc định do Builder đo) | Mọi spec QC chạy `reducedMotion: reduce` (0 lỗi, 0 tràn); `motion.js` 2 197 B (BUILD-LOG T21); Lighthouse `/shop/` 87 vòng 4 (không tụt). QC không quay video chuyển động ở chế độ mặc định |
| S1-AC9 | Hero cân đối | PASS | BUILD-LOG T09: 1280 ảnh 640×638 = 100% khối chữ, 375 ảnh trên chữ; spec A `home` 6 khung vòng 3–4 passed (không vỡ, 0 tràn); QC-LAYOUT vòng 1–2 không báo lỗi hero |
| S1-AC10 | Không bình luận/đánh giá | PASS | `curl` PDP: `id="respond"|comment-form|Reviews (` = 0; `default_comment_status` = closed; `woocommerce_enable_reviews` = no |
| S1-AC11 | Dữ liệu: 13 sản phẩm, 4 danh mục, giá, mã MOC10/FREESHIP, ship 2 vùng, miễn phí ≥ $50 | PASS (có thay đổi theo CR-01.8) | Shop "13 products", nhóm loại: Coffee Beans 8, Drip Bags 2, Gear 2, Gift Combos 1 (QC-LAYOUT vòng 2); Gift Combo từ grouped → simple $78 theo CR-01.8 (BUILD-LOG); ship $6 / $15 / free ≥ $50 và MOC10 −10% (BUILD-LOG T24, spec checkout (b) passed) |
| S1-AC12 | Năm phần tự code + checkout bỏ Company/Address 2 + email đúng màu brand | PASS | Nhãn Roast + flavor, free shipping bar, tab Brew guide, `[moc_best_sellers]`: BUILD-LOG T10–T15 + ảnh QC (`shop-1280.png`); lọc AJAX: QC-LAYOUT vòng 2–4 (F); checkout: ảnh vòng 2–4; email logo + màu brand: QC-E2E mục 6, QC-LAYOUT vòng 2 LAY-012 |
| S1-AC13 | WooCommerce ổn trên SQLite, 0 lỗi PHP/SQL | PASS | `check-php-log.sh` PASS sau mọi vòng (vòng 3, 4); `wp cron event list` 18 sự kiện không lỗi DB, bản vá Stripe cron (T25); 5 đơn tạo/đổi trạng thái/hoàn tiền thành công (QC-E2E mục "Vòng đời đơn") |
| S1-AC14 | Lighthouse local `/shop/` Perf ≥ 80, A11y/SEO/BP ≥ 90 | PASS | Vòng 4: `/shop/` **87 / 100 / 100 / 100**, CLS 0 (script `lighthouse.mjs`); PDP 77–78 / 100 / 100 / 100; Home 84 / 100 / 100 / 100. Không tụt so với BUILD-LOG. LCP local 3,9–5,6 s, xem C-3. PageSpeed thật = MANUAL |
| S1-AC15 | PHPCS 0 lỗi trên moc-child + moc-core | PASS (Builder chạy, QC không chạy lại) | BUILD-LOG T26: `vendor/bin/phpcs` 39/39 file, 0 lỗi 0 cảnh báo, exit 0 (WPCS 3.4.1); mã sửa ở vòng 2–4 chỉ kiểm lại bằng `php -l` và check-php-log |

## QC checklist chung (PLAN mục 8)

| Mã | Kiểm tra | Kết quả | Bằng chứng |
| --- | --- | --- | --- |
| C-1 | Responsive 375/768/1280/1920, không tràn ngang, chữ ≥ 16 px mobile | PASS (1920 chỉ đo sticky sidebar) | 28 trang × 360/375/768/1024/1280/1440: 0 tràn ngang, 0 ảnh vỡ, chữ < 16 px chỉ ở `.screen-reader-text` (QC-LAYOUT vòng 3 mục 6, vòng 4); 1920: chỉ đo sidebar sticky Shop (CR-01.6), chưa quét toàn site |
| C-2 | Chrome, Safari iOS, Firefox | MANUAL | Chỉ chạy Chrome (Playwright `channel: chrome`); Firefox/WebKit chưa chạy; Safari iOS thật cần thiết bị |
| C-3 | Lighthouse đạt mức; LCP < 2,5 s, CLS < 0,1 | MANUAL (LCP) | CLS: shop 0, home 0, PDP 0,025 (Lighthouse); đo trình duyệt PDP 0,040–0,057 (< 0,1, Info). Điểm theo ngưỡng PLAN: xem S1-AC14. LCP local: shop 3,88 s, PDP 5,40–5,63 s, home 4,13 s do `php -S` không nén CSS theme cha (đã biết) → PageSpeed Insights thật sau deploy |
| C-4 | Accessibility: alt, tương phản AA, bàn phím, label | PASS (đi Tab thủ công = MANUAL) | axe 0 critical/serious ở 84+ trạng thái × 375/1280 và 5 trạng thái lỗi × 2 khung (vòng 4); chỉ còn moderate `heading-order` ở checkout (h3 template Woo); Lighthouse A11y 100 ba trang; label coupon, `notice` role=alert đã sửa (LAY-029/030) |
| C-5 | SEO: title + meta description, 1 H1/trang, sitemap, robots, permalink tên bài | PASS | spec A: 1 H1 và title ở 28 trang; PDP có meta description; `/robots.txt` 200, `/wp-sitemap.xml` 200 (không có sitemap users, không inquiry); `permalink_structure` = `/%postname%/`; Lighthouse SEO 100 |
| C-6 | Form gửi được, thông báo đúng ngôn ngữ, chặn spam | PASS | Contact + newsletter (spec cache 3 passed), checkout lỗi validate (LAY-014), My account lỗi/đúng (QC-E2E mục 4), quên mật khẩu thông báo chung (SEC-003); thông báo tiếng Anh |
| C-7 | 0 link chết, 0 lỗi console, 0 PHP notice/warning | PASS (console + PHP); crawl link chết chưa chạy riêng | Console 0 lỗi/pageerror trên 28 trang + giỏ/checkout/PDP/shop (trừ 404 mong đợi); `check-php-log` PASS; 28 trang nội bộ và menu/footer 200 (spec A); chưa có bước crawl link bên ngoài |
| C-8 | Không Lorem ipsum, ảnh placeholder, chuỗi sai ngôn ngữ | PASS | `grep -ril "lorem ipsum"` trên `wp-content`, `seed`, README = 0; ảnh sản phẩm thật/SVG tự vẽ (ảnh QC, 0 ảnh vỡ); email/notice đều tiếng Anh. Quét chuỗi tiếng Việt tự động chưa chạy riêng (tên "Mộc" ngoại lệ) |
| C-9 | Không user `admin`, plugin bảo mật, DISALLOW_FILE_EDIT | PASS (mật khẩu mạnh = MANUAL) | `wp user list`: quản trị là `moc-owner` (không phải `admin`), tác giả `linh.pham`; plugin bật `limit-login-attempts-reloaded`, `two-factor`, `updraftplus`; `DISALLOW_FILE_EDIT` = 1; `/?author=1` 404, 0 chuỗi `moc-owner` trên HTML công khai (SEC-MOC-01) |
| C-10 | Favicon, 404, Privacy Policy, dòng demo footer | PASS | `link rel=icon` có trên PDP, `/privacy-policy/` 200, trang 404 riêng (spec `e404`), footer có "Portfolio demo website – not a real business" đúng 1 lần (`curl /`) |
| C-11 | Cài lại từ đầu theo README trên máy sạch | MANUAL | `seed/setup.sh` chạy lại 2–3 lần không đổi dữ liệu (BUILD-LOG); README viết lại (T27); cài từ đầu trên máy sạch chưa làm |
| C-12 (mẫu QC) | Không email nào ra ngoài (mail-log) | PASS | Mọi email chỉ ghi `runtime/mail/moc-roastery/*.eml` (`check-mail-log.sh` liệt kê), mu-plugin `no-outbound-mail.php` nguyên vẹn; QC-E2E mục 6 đã quét 41 `.eml`; email form gửi tới `owner@moc-roastery.test` |

## Bug list

Hiện tại: **0 bug mở**.

| Mã | Mức | Bước tái hiện | Mong đợi | Thực tế | URL / khung hình / ảnh |
| --- | --- | --- | --- | --- | --- |
| (không có) | – | – | – | – | – |

Đã đóng (xem lịch sử trong `QC-LAYOUT.md`, `QC-E2E.md`, `SECURITY-AUDIT.md`):
- QC-LAYOUT vòng 1: LAY-001…025 và CR-01.1…11 (checkout, giỏ, My account, thanh lọc, select, thank-you, email).
- QC-LAYOUT vòng 2: LAY-026…034 (sidebar lọc, bảng đơn tràn, nút mắt, coupon checkout, notice lỗi, sort giá, select2, brew guides, khoảng trắng) – vòng 3 PASS.
- QC-LAYOUT vòng 3: LAY-035 (link footer "Gear" < 44 px) – kiểm lại PASS.
- SECURITY-AUDIT: SEC-MOC-01…05; QC-E2E: SEC-001 (Major, trang tác giả), SEC-002, SEC-003, E2E-001…003 – QC r3 PASS.
- Ghi nhận (Info, không phải bug): PDP dịch chuyển nhỏ lúc tải (CLS đo 0,040–0,057 < 0,1); trang 404 của `/author/moc-owner/` lặp lại URL người gõ trong JSON-LD; `/my-account/downloads/` gõ thẳng vẫn mở dù menu đã bỏ.

## MANUAL – kiểm sau khi lên hosting hoặc cần người dùng

- PageSpeed Insights thật (LCP < 2,5 s sau khi hosting nén CSS theme cha), Rich Results Test, Firefox/WebKit, Safari iOS thật, đi Tab thủ công.
- Stripe test (thẻ 4242) và PayPal sandbox: người dùng tự dán khóa test/sandbox trong WooCommerce → Payments (RELEASE.md); chưa có khóa nên S1-AC1 chỉ đạt phần COD + MOC10.
- SMTP thật (Mailtrap…): hiện chỉ ghi `.eml`; kiểm gửi/nhận và hiển thị trong Gmail/Outlook.
- Chặn `readme.html`, `license.txt`, `xmlrpc.php` (hiện GET `/xmlrpc.php` = 405, đã tắt bằng filter), deny dotfile/`*.log`/`*.sql`; tắt `WP_DEBUG_LOG` trên production (RELEASE.md).
- Mật khẩu quản trị mạnh, 2FA, khóa Limit Login Attempts có chủ đích; cài lại từ đầu theo README trên máy sạch.
- Dọn dữ liệu thử trước khi xuất bản: user #3 `quinn.layout`, #4, #5 (`qae2e-…`), đơn #17/#160/#168/#172/#173, 23 inquiry thử, email `.eml` thử, sản phẩm spike #16 (draft).

GATE: PASS
