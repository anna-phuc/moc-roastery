# Release – Mộc Roastery (moc-roastery)

Trạng thái (2026-12-05, Reviewer vòng 1): REVIEW `GATE: APPROVED`. Đã xuất bản tĩnh vào `static/moc-roastery/`.
Mọi bước xuất bản (Git, push, Vercel, khóa thanh toán, dọn dữ liệu) là **việc của bạn**, ở mục "Việc của bạn" bên dưới. Agent không chạy các lệnh đó.

## Definition of Done (chỉ tick mục có bằng chứng)
- [x] T01–T27 xong (PLAN tick, BUILD-LOG từng task, `GATE: PASS`).
- [x] QC-REPORT tổng hợp `GATE: PASS`, 0 bug mở. QC-LAYOUT vòng 4 PASS: layout 51, cache 3, e2e 7 + 2 skip, axe 0 critical/serious.
- [x] SECURITY-AUDIT SEC-MOC-01…05 và QC-E2E SEC-001…003, E2E-001…003 đã sửa. QC vòng 3 xác nhận, Reviewer đọc code và GET kiểm lại (REVIEW).
- [x] Reviewer `GATE: APPROVED`: 0 Blocker/Major/Minor, 9 nit không chặn (REVIEW).
- [x] S1-AC14 Lighthouse mobile `/shop/` local: 87 / 100 / 100 / 100 (QC vòng 4).
- [x] S1-AC15 PHPCS exit 0, 0 lỗi 0 cảnh báo, 41 tệp (Reviewer chạy lại).
- [x] C-7 `bash qa/scripts/check-php-log.sh moc-roastery` PASS (Reviewer chạy đầu và cuối phiên).
- [x] C-9 không có user `admin`, `DISALLOW_FILE_EDIT` = 1, LLAR + Two Factor bật. `/?author=1` và `/author/<login quản trị>/` trả 404 (Reviewer curl).
- [x] Bản tĩnh `static/moc-roastery/`: ✓ 51 trang, 0 link localhost, 0 login quản trị, dải thông báo 51/51, 0 lỗi console/request ở 7 trang × 375/1280 (mục "Kiểm tra bản tĩnh").
- [x] README có giới thiệu, chỗ điền Demo, 6 ảnh chụp (`sites/moc-roastery/docs/screenshots/`), cài từ đầu, phần tự code, nguồn ảnh. Case study nháp ở `sites/moc-roastery/docs/CASE-STUDY.md`.
- [ ] C-3 LCP < 2,5 s. Bản tĩnh qua gzip: `/shop/` 2,56 s, PDP 3,08 s, trang chủ 3,23 s (Lighthouse giả lập 4G chậm). Chưa đạt ở local, phải đo PageSpeed thật trên Vercel (mục 6).
- [ ] S1-AC1 đơn Stripe test + PayPal sandbox: cần khóa của bạn (mục 3). Đơn COD + `MOC10` đã chạy (#168).
- [ ] C-11 cài lại từ đầu trên runtime sạch theo README: MANUAL (mục 8).
- [ ] C-2 Firefox, Safari iOS thật; Rich Results Test: MANUAL (mục 6).
- [ ] Commit, push, link Vercel, video demo: người dùng (mục 0, 7, 9).

## Hai bản
| Bản | Vị trí | Cách chạy / deploy | Ghi chú |
| --- | --- | --- | --- |
| WordPress đầy đủ | Code: `sites/moc-roastery/`. Runtime: `runtime/moc-roastery/` (PHP 8.2 của LocalWP + SQLite). http://localhost:8881 | Từ gốc dự án, theo thứ tự: `bash scripts/setup-site.sh moc-roastery` → `bash scripts/serve.sh moc-roastery` (tab riêng) → `bash sites/moc-roastery/seed/setup.sh` → `bash sites/moc-roastery/seed/seed.sh` | Mọi tính năng chạy thật: giỏ + thanh free shipping, checkout (COD/Cheque; Stripe/PayPal khi có khóa test), My account, lọc AJAX, form liên hệ/nhận tin (lưu Inquiries), email ghi ra `runtime/mail/moc-roastery/` |
| Tĩnh (Vercel) | `static/moc-roastery/` (xuất 2026-12-05 10:12, base tương đối, 16 MB) | Vercel: Root Directory `static/moc-roastery`, Framework Preset Other, Build Command để trống | **51 trang HTML**: trang chủ, Shop (+ trang 2), 13 sản phẩm, 4 danh mục, 20 trang lưu trữ thuộc tính (roast/origin/brew-method/flavor-notes), Brew guides + 3 bài, Our Story, Contact, About this project, Shipping & Returns, Terms, Privacy, `404.html`. **Không chạy:** giỏ, checkout, My account (không xuất; link dẫn tới `404.html` có dải thông báo), nút Add to cart (chỉ để xem), lọc AJAX và sort (form tải lại trang không lọc), form liên hệ/nhận tin, tìm kiếm, admin. Chọn biến thể trên PDP vẫn đổi giá và ảnh (JS Woo + ảnh biến thể đã được xuất) |

## Kiểm tra bản tĩnh (Reviewer, 2026-12-05)
- `bash scripts/static-export.sh moc-roastery`: **✓ Đã xuất 51 trang** (trình mirror Node: 50 trang + 211 tài nguyên, 0 link nội bộ lỗi).
  - Lần đầu script báo ✗, do trình mirror dùng chung bỏ sót URL trong JSON biến thể, loại nhầm `add-to-cart*.min.js` và bỏ sót ảnh thumbnail gallery.
  - Reviewer đã sửa `scripts/lib/static-mirror.mjs` (REVIEW mục "Ghi chú quy trình"), rồi xuất lại.
- `grep -rIl localhost static/moc-roastery` = 0.
- Login quản trị, email quản trị, đường dẫn tuyệt đối của máy (thư mục người dùng, tmp): grep đều = 0 (không đọc `.env`; login lấy từ tài liệu QC).
- `/cart/`, `/checkout/`, `/my-account/` không được xuất. Trên server thử, ba URL này trả `404.html` (có header, footer, dải thông báo, 1 H1).
- Dải thông báo "Static preview – cart, checkout, forms…" có ở **51/51** trang.
- **Playwright** (`channel: chrome`, server gzip tạm ở 127.0.0.1, script trong scratchpad). Kiểm 7 trang ở 375 và 1280: `/`, `/shop/`, PDP Da Lat Honey, `/product-category/coffee-beans/`, `/contact/`, `/our-story/`, `/brew-guides/v60-pour-over/`.
  - 200, CSS inline tải đúng (nền `#f7f1e6`, H1 Playfair Display), 1 H1, 1 dòng footer demo.
  - 0 tràn ngang, 0 ảnh vỡ, **0 lỗi console, 0 request lỗi**.
- **Lighthouse mobile bản tĩnh** (server gzip tạm, mô phỏng Vercel):
  - Trang chủ 92 / A11y 100 / BP 100 / SEO 85, LCP 3,23 s, CLS 0.
  - `/shop/` 97 / 100 / 100 / 85, LCP 2,56 s.
  - PDP 94 / 100 / 100 / 85, LCP 3,08 s, CLS 0,015.
  - SEO 85 chỉ do canonical và `robots.txt` đang tương đối. Lỗi này hết khi xuất lại với `STATIC_BASE_URL` (mục 7).
- `EXPORT-INFO.txt` bị `.gitignore` gốc loại. `.mirror-map.json` chỉ là bảng ánh xạ đường dẫn.

## Gói bàn giao
| Hạng mục | Trạng thái |
| --- | --- |
| `sites/moc-roastery/README.md` | Có: giới thiệu, Demo (chỗ điền link Vercel + video), Ảnh chụp (6), dữ liệu cửa hàng (đã sửa câu Gift Combo theo CR-01.8), cấu trúc, cài từ đầu, plugin, thanh toán test, phần tự code, cache + tối ưu, công cụ dev, bảo mật, giới hạn bản tĩnh kèm số đo, nguồn ảnh và font |
| Ảnh chụp | 6 JPEG trong `sites/moc-roastery/docs/screenshots/` (≈ 0,5 MB): trang chủ desktop/mobile, Shop đã lọc, PDP mobile/desktop, Contact. Chụp bản WordPress đầy đủ, chỉ GET |
| Case study | `sites/moc-roastery/docs/CASE-STUDY.md` (nháp: vấn đề → giải pháp → phần tự code → kết quả có số đo; chỗ `[đo sau khi deploy]`) |
| Video demo | Chưa có (mục 9) |

## Việc của bạn (người dùng) – Agent KHÔNG chạy các lệnh này
Chạy từ gốc dự án (thư mục chứa `scripts/` và `sites/`). Tài khoản quản trị nằm trong `sites/moc-roastery/.env`.

### (0) Trước khi `git add`: loại ảnh QC khỏi repo
`sites/moc-roastery/qa/` chứa khoảng 900 MB ảnh và JSONL của QC (REVIEW N3), chưa bị `.gitignore` loại. Thêm vào cuối `.gitignore` gốc (sửa bằng trình soạn thảo):
```
sites/moc-roastery/qa/
```
Rồi kiểm: `git check-ignore -v sites/moc-roastery/qa/layout-r4` phải in ra dòng vừa thêm.

### (1) Dọn dữ liệu thử trước khi xuất bản
Làm trong wp-admin http://localhost:8881/wp-admin/. Agent không được xóa dữ liệu.
- **Đơn hàng thử:** #17, #160, #168 (processing; #168 dùng `MOC10`), #172 (completed), #173 (refunded, có 2 refund #181/#182). Vào WooCommerce → Orders → Thùng rác → Xóa vĩnh viễn.
- **Khách hàng thử:** Users → Delete. Chỉ chọn "Delete all content" khi chắc không còn đơn cần giữ.
  - #3 `quinn.layout`: tài khoản QC dùng để kiểm giao diện khi đăng nhập.
  - #4 `qae2e-1796427809032` và #5 `qae2e-1796427841486`: do QC-E2E tạo.
- **Inquiry thử** (`moc_inquiry`, private, email `qa+…@example.com`): **23 bản ghi** lúc review, gồm 14 Contact + 9 Subscriber, ID #162–#167, #169, #170, #174–#180, #183–#190. Vào Inquiries → chọn hết → Thùng rác → Xóa vĩnh viễn.
- **Sản phẩm spike** `spike-test-coffee-internal` (#16): đang draft, URL trả 404. Xóa hẳn nếu muốn.
- **Tệp:**
  - Email `.eml` thử trong `runtime/mail/moc-roastery/`.
  - Log lưu trữ `runtime/moc-roastery/wp-content/debug-archived-*.log` (có đường dẫn máy).
  - Thư mục rỗng `sites/moc-roastery/wp-content/plugins/moc-custom/` và symlink `runtime/moc-roastery/wp-content/plugins/moc-custom` (REVIEW N5).
  - Bản sao ảnh `sites/moc-roastery/qa/layout-r*-baseline/`.
- **Plugin tắt** `akismet`, `hello`: Plugins → Delete (tùy chọn).
- Sau khi dọn: Settings → WP Super Cache → Delete Cache, rồi `bash qa/scripts/check-php-log.sh moc-roastery`. Nếu muốn bản tĩnh khớp dữ liệu mới, chạy lại `bash scripts/static-export.sh moc-roastery`.

### (2) Tài khoản quản trị
- `/author/<login>/` và `/?author=1` đã trả 404 (`moc-core/includes/author-privacy.php`).
- **Đổi slug và tên hiển thị:** để slug khác login, vào Users → Profile → "Display name publicly as", đặt tên khác tên đăng nhập. Rồi chạy:
  `bash scripts/wp.sh moc-roastery user update 1 --user_nicename=<slug-khác>`
- **Mật khẩu và 2FA:** đặt mật khẩu mạnh, bật Two Factor (TOTP + Backup Codes) cho tài khoản quản trị.
- **Trên hosting thật:** tạo quản trị với login khác login local. Login local đã xuất hiện trong các tệp handoff sẽ lên repo (REVIEW N4).

### (3) Thanh toán test (T23, S1-AC1 – MANUAL)
Agent đã bật 2 plugin ở chế độ test/sandbox, nhưng KHÔNG nhập khóa và KHÔNG kết nối tài khoản.
1. **Stripe:** trong tài khoản Stripe của bạn, bật *Test mode* → Developers → API keys. Chép `pk_test_…` + `sk_test_…` vào wp-admin → WooCommerce → Settings → Payments → Stripe (ô khóa TEST), bật Stripe, lưu.
2. **PayPal:** vào developer.paypal.com, tạo app sandbox. Chép client ID + secret sandbox vào WooCommerce → Settings → Payments → PayPal (Sandbox, "manual connection").
3. **Chạy 1 đơn mỗi cổng:**
   - Stripe: thẻ `4242 4242 4242 4242`, hạn bất kỳ trong tương lai, CVC bất kỳ.
   - PayPal: tài khoản buyer sandbox.
   - Có thể dùng lệnh: `cd qa && MOC_PLACE_ORDER=1 SITE=moc-roastery npx playwright test -c playwright.moc-checkout.config.ts -g Stripe`
   - Email đơn nằm ở `runtime/mail/moc-roastery/`. Sau đó dọn đơn thử như mục (1).
4. Không bao giờ dán khóa live (`pk_live`/`sk_live`). Không lưu khóa vào tệp trong repo.

### (4) Khi lên hosting thật: chặn tệp nhạy cảm, tắt debug log
Liên quan SEC-MOC-02, SEC-002, REVIEW N9. `scripts/router.php` chỉ chặn ở local.
Cần chặn (403):
- dotfile: `wp-content/database/.ht.sqlite` (toàn bộ database), `.env`, `.git/`; chừa `/.well-known/`;
- `*.log`, `*.sql`, `*.zip`, `*.sqlite`;
- `wp-config.php`, `readme.html`, `license.txt`, `wp-admin/install.php`, `xmlrpc.php`.

Apache / LiteSpeed – đầu tệp `.htaccess` (trước `# BEGIN WordPress`):
```apache
RedirectMatch 403 /\.(?!well-known/)
<FilesMatch "\.(log|sql|zip|sqlite)$">
	Require all denied
</FilesMatch>
<FilesMatch "^(wp-config\.php|readme\.html|license\.txt|xmlrpc\.php|install\.php)$">
	Require all denied
</FilesMatch>
```
Nginx – trong `server { … }`, TRƯỚC `location ~ \.php$`:
```nginx
location ~ /\.(?!well-known/) { deny all; }
location ~* \.(log|sql|zip|sqlite)$ { deny all; }
location ~* ^/(wp-config\.php|readme\.html|license\.txt|xmlrpc\.php|wp-admin/install\.php)$ { deny all; }
```
- **`wp-config.php` của hosting:** `define( 'WP_DEBUG', false ); define( 'WP_DEBUG_LOG', false ); define( 'WP_DEBUG_DISPLAY', false );`. Giữ `DISALLOW_FILE_EDIT` = true.
- **Kiểm sau deploy:** mỗi dòng phải trả 403 hoặc 404.
```bash
for p in wp-content/database/.ht.sqlite .env wp-content/debug.log backup.zip dump.sql wp-config.php readme.html license.txt xmlrpc.php wp-admin/install.php; do
  printf '%s ' "$p"; curl -s -o /dev/null -w '%{http_code}\n' "https://<domain>/$p"
done
```
- **Không chặn** `/wp-admin/admin-ajax.php`: form lấy token thời gian qua `action=moc_core_stamp`. Không để CDN cache URL đó.

### (5) Plugin khi lên hosting thật
- **WP Super Cache:**
  - Chuyển sang "Expert" (mod_rewrite) + "Update Mod_Rewrite Rules".
  - Giữ TTL ≤ 3600 s và các URL/cookie loại trừ (cart/checkout/my-account, cookie giỏ Woo).
  - Nếu hosting có gzip và cache tĩnh, có thể đưa CSS theme về `<link>` (REVIEW N2): thêm `add_filter( 'moc_child_inline_main_css', '__return_false' );` trong một mu-plugin nhỏ của hosting.
- **UpdraftPlus:** lịch files hằng tuần, database hằng ngày, giữ 4–7 bản. Nơi lưu phải ở NGOÀI máy chủ.
- **Two Factor:** bật cho mọi tài khoản quản trị.
- **Limit Login Attempts Reloaded:** có thể bật email khi bị khóa.
- **SMTP thật (Mailtrap…):** bạn tự cấu hình. Mu-plugin `no-outbound-mail.php` chỉ dành cho local.

### (6) Đo thật sau deploy
- **PageSpeed Insights (mobile) trên link Vercel** cho `/`, `/shop/`, `/product/da-lat-honey-arabica/`. Mục tiêu C-3: LCP < 2,5 s, CLS < 0,1.
  - Số local để so: bản tĩnh qua gzip có trang chủ 92 / LCP 3,23 s, shop 97 / 2,56 s, PDP 94 / 3,08 s.
  - Nếu LCP ≥ 2,5 s, ghi vào `handoff/STATUS.md` để mở task tối ưu ảnh hero/ảnh LCP.
- **Rich Results Test:** một trang sản phẩm (Product + BreadcrumbList).
- **Trình duyệt khác:** Firefox, Safari iOS thật.
- Ghi số vào README mục "Static copy" và `docs/CASE-STUDY.md` (chỗ `[đo sau khi deploy]`).

### (7) Git + Vercel (sau mục 0 và 1)
Dự án không có branch `site/moc-roastery` (Agent không dùng Git), nên commit thẳng lên `main`.

**Chuẩn bị:**
```bash
git config user.name  "<tên hiển thị cá nhân>"
git config user.email "<email cá nhân>"        # không dùng email công việc
git status                                     # không có .env, runtime/, sites/moc-roastery/vendor/, sites/moc-roastery/qa/, .claude/settings.local.json
git check-ignore -v sites/moc-roastery/.env runtime sites/moc-roastery/vendor sites/moc-roastery/qa/layout-r4
U="$(grep '^WP_ADMIN_USER=' sites/moc-roastery/.env | cut -d= -f2)"; grep -rIl -- "$U" static/moc-roastery && echo "✗ CÓ login quản trị trong bản tĩnh" || echo "✓ không có login quản trị"
```
**Commit và push:**
```bash
git add sites/moc-roastery static/moc-roastery qa/tests/moc-* qa/playwright.moc-*.config.ts scripts/lib/static-mirror.mjs
git commit -m "feat(moc): Mộc Roastery – WooCommerce build, docs and static export"
git remote -v                                  # nếu chưa có remote: git remote add origin <URL repo GitHub của bạn>
git push -u origin main
```
**Vercel:** Add New → Project → Import repo → **Root Directory = `static/moc-roastery`** → Framework Preset = **Other** → Build Command để trống → Deploy.

**Xuất lại với domain thật:** sau lần deploy đầu, xuất lại để canonical, og:url, sitemap và robots có URL tuyệt đối (SEO bản tĩnh hết 85). Bước này cần `serve.sh` đang chạy:
```bash
STATIC_BASE_URL=https://<project>.vercel.app bash scripts/static-export.sh moc-roastery
git add static/moc-roastery
git commit -m "chore(moc): static export with Vercel base URL"
git push
```
Điền link Vercel vào README (dòng "Static preview") và `docs/CASE-STUDY.md`, rồi commit và push.

### (8) Cài lại từ đầu trên runtime sạch (C-11, MANUAL)
Agent không tạo runtime mới. Nếu muốn tự kiểm:
1. Đổi tên `runtime/moc-roastery` thành bản lưu (ví dụ `runtime/moc-roastery-old`).
2. Làm đúng 4 lệnh ở README "Install from scratch". WooCommerce/Storefront tải từ wordpress.org. 4 plugin cho phép + 2 cổng thanh toán phải có sẵn trong `wp-content/plugins/`: chép từ bản lưu, hoặc cài từ wordpress.org.
3. Kiểm: 13 sản phẩm publish, `/shop/` trả 200, `bash qa/scripts/check-php-log.sh moc-roastery` PASS.

Xong thì giữ bản nào tùy bạn.

### (9) Video demo bản đầy đủ (2–3 phút, quay trên local)
1. Trang chủ.
2. Shop: lọc AJAX (Coffee Beans + Light), Back của trình duyệt.
3. PDP: chọn Weight/Grind (giá và ảnh đổi), tab Brew guide.
4. Giỏ: thanh free shipping, vượt $50.
5. Checkout COD với `MOC10` ở 375 px.
6. Email đơn trong `runtime/mail/moc-roastery/`.
7. Form liên hệ (gửi nhanh bị chặn "That was quick!") và wp-admin → Inquiries.
8. Bật "reduce motion".

Đăng unlisted, rồi điền link vào README dòng "Demo video".

GATE: PASS
