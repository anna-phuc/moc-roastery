# Design – Mộc Roastery

Hướng: tiệm rang cà phê thủ công ở Đà Lạt, ấm và mộc mạc. Nền kem, chữ nâu espresso, nút chính xanh rêu, điểm nhấn đồng (copper). Tiêu đề Playfair Display, nội dung Be Vietnam Pro 16/17 px. Ảnh sản phẩm là minh họa SVG tự vẽ trên nền cát (nhất quán, không thương hiệu thật); ảnh chụp dùng cho hero, câu chuyện, hướng dẫn pha. Tiếng Anh (en_US), tiền `$18.00`. Theme cha Storefront + `moc-child`: wireframe là bản thiết kế, Builder dựng bằng override template + CSS biến (không cần theme.json).

## Tokens (màu, font, cỡ chữ, spacing, bo góc, breakpoint) – nguồn: design/tokens.json
Biến CSS nằm trong khối `:root` của `design/wireframes/wf.css` (dùng làm gốc cho `moc-child/assets/css/main.css`). `design/theme.json.partial` chỉ là tham chiếu (Storefront là theme cổ điển).

| Nhóm | Giá trị |
| --- | --- |
| Nền / surface / surface-alt | `#F7F1E6` / `#FFFDF8` / `#EDE3D0` |
| Chữ / chữ phụ | `#2B1D14` / `#65523F` |
| Primary (nút chính, nav hiện tại) / hover | moss `#3F5A2E` / `#2F4622`; moss sáng trên nền tối `#A9C28A` |
| Nâu rang (nút phụ, tùy chọn đã chọn, back-to-top) | `#4A2E1C` |
| Accent copper (link, eyebrow, giá sale, badge Sale, số giỏ) / hover | `#9A4A1F` / `#7A3A16` |
| Viền trang trí / viền ô nhập | `#DCCFB8` / `#8C7A62` |
| Footer nền / chữ / chữ phụ | `#2B1D14` / `#EADFCB` / `#BBAA92` |
| Trạng thái | success `#2F6B3F`, error `#A32A2A`, focus ring `#1F5FBF` (3 px, offset 2 px) |
| Chấm mức rang | light `#D9B45B`, medium `#A56A3A`, dark `#3A2416` |
| Font | Heading Playfair Display 700 (italic 400 cho trích dẫn); body + UI Be Vietnam Pro 400/500/600. Đúng 2 họ. |
| Cỡ chữ (mobile / desktop) | sm 16/16, base 16/17, lg 18/19, xl 22/24, 2xl 28/34, 3xl 34/44, 4xl 40/60 px. Không chữ nào dưới 16 px (cả badge, nhãn, chip). |
| Line-height | body 1.65, UI 1.25, heading 1.15, display 1.08 |
| Spacing | bước 8 px (8, 16, 24, 32, 40, 48, 64, 80, 96); gutter 20 / 32 / 40 px; section dọc 64 (mobile) / 96 (desktop) |
| Bo góc | 6 (nút trong cụm một hàng), 10 (nút, input), 12 (ảnh nhỏ), 20 (card, ảnh lớn), pill 999 (chip, badge) |
| Breakpoint | 375 / 768 / 1280 / 1920; mobile-first; media query `min-width` 560 (lưới 2 cột), 768, 1024 (menu ngang, hero 2 cột, sidebar lọc), 1280; container 1200 px |
| Cỡ điều khiển | cao ≥ 48 px, nút/input 52 px, input chữ 16 px (không zoom iOS) |

### Font tự host
Đã tải sẵn vào `design/assets/fonts/` (woff2 subset latin + vietnamese, tổng khoảng 140 KB) cùng `fonts.css` có `@font-face` + `unicode-range`, `font-display: swap`. Nguồn: Google Fonts (`fonts.gstatic.com`), giấy phép SIL OFL 1.1. Builder chép vào `moc-child/assets/fonts/` và sửa đường dẫn `url()`. Preload chỉ `playfair-display-400-800-latin.woff2` và `be-vietnam-pro-400-latin.woff2`. Giữ file vietnamese vì tên "Mộc" có dấu. Playfair và Be Vietnam Pro đều có ký tự tiếng Việt đầy đủ. Không gọi Google Fonts lúc chạy.

## Độ tương phản đã kiểm (công thức WCAG 2.x, tính bằng script)
| Cặp màu | Tỷ lệ | Đạt AA? |
| --- | --- | --- |
| Chữ `#2B1D14` trên nền `#F7F1E6` | 14.5:1 | Có (AAA) |
| Chữ trên surface `#FFFDF8` / surface-alt `#EDE3D0` | 16.0:1 / 12.8:1 | Có |
| Chữ phụ `#65523F` trên nền / surface / alt | 6.6:1 / 7.3:1 / 5.8:1 | Có |
| Moss `#3F5A2E` chữ trên nền / alt | 6.9:1 / 6.1:1 | Có |
| Chữ surface trên nút primary `#3F5A2E` | 7.6:1 | Có |
| Chữ surface trên hover `#2F4622` (cũng là thanh thông báo) | 10.2:1 | Có |
| Copper `#9A4A1F` chữ trên nền / surface / alt | 5.5:1 / 6.1:1 / 4.9:1 | Có |
| Trắng trên badge Sale / số giỏ `#9A4A1F` | 6.2:1 | Có |
| Copper hover `#7A3A16` trên nền | 7.6:1 | Có |
| Nâu `#4A2E1C` trên nền; chữ surface trên nâu | 11.0:1; 12.2:1 | Có |
| Chữ footer `#EADFCB` trên `#2B1D14` | 12.4:1 | Có |
| Chữ phụ footer `#BBAA92` trên `#2B1D14` | 7.2:1 | Có |
| Moss sáng `#A9C28A` trên `#2B1D14` / trên `#2F4622` | 8.4:1 / 5.3:1 | Có |
| Chữ moss tối `#2F4622` trên badge In stock `#E4EBD6` | 8.5:1 | Có |
| Thông báo thành công `#1F3A14` trên `#E4EBD6`; lỗi `#7A1C1C` trên `#F7E1DC` | 10.3:1; 8.3:1 | Có |
| Success `#2F6B3F` / Error `#A32A2A` trên nền | 5.7:1 / 6.4:1 | Có |
| Viền ô nhập `#8C7A62` trên nền / surface (UI, cần 3:1) | 3.7:1 / 4.1:1 | Có |
| Focus ring `#1F5FBF` trên nền (cần 3:1) | 5.4:1 | Có |
| Chữ trắng trên lớp phủ banner parallax (rgba(43,29,20,.76) trên ảnh, trường hợp xấu nhất ảnh trắng) | ≥ 6.4:1 | Có |

Viền `#DCCFB8` chỉ trang trí. Chấm mức rang luôn đi kèm chữ ("Light roast"), không chỉ dựa vào màu. Không dùng accent làm chữ trên ảnh.

## Wireframe
HTML tĩnh, một file CSS chung `wireframes/wf.css` (đúng tokens) và `wireframes/motion.js` (bản tham chiếu cho T21, 2,0 KB, không thư viện). Nội dung tiếng Anh thật. Mở bằng `file://`; ảnh và font tham chiếu `../assets/`. Ảnh chụp bằng Playwright full page, chạy với `reducedMotion: 'reduce'` nên reveal không ẩn nội dung. Đã kiểm bằng script: không tràn ngang và không chữ dưới 16 px ở 375 và 1280 cho cả 11 file. Ngoài ảnh full page còn có ảnh viewport 375 (`shots/*-375-viewport.png`) cho thanh dính ở cart/PDP, bộ lọc mở, checkout.

| File | Trang | Ảnh chụp 375 / 1280 | Ghi chú responsive |
| --- | --- | --- | --- |
| design/wireframes/home.html | Home (`front-page.php`) | shots/home-375.png / home-1280.png | Hero: mobile ảnh trên (4:3), chữ dưới; ≥ 1024 hai cột `1fr 1fr`, ảnh `position:absolute; inset:0; object-fit:cover` trong ô cao theo khối chữ (đo ở 1280: ảnh 640×638, khối chữ cao 638, tức 100%; `min-height` 480). Best sellers 2 / 4 cột (2×2 trên mobile). Story 1 cột / 2 cột. Quotes 1 / 3 cột. Band newsletter parallax. |
| design/wireframes/shop.html | Shop và category archive (`archive-product.php`, `taxonomy-product_cat`), trạng thái mặc định 13 sản phẩm | shots/shop-375.png / shop-1280.png | Mobile: một hàng 2 ô bằng nhau "Filters" + sắp xếp, panel lọc đóng (mở dạng dropdown phủ lên lưới); lưới 2 cột từ 0 px, 3 cột ≥ 1024, sidebar 270 px ≥ 1024. 13 thẻ đủ trạng thái: biến thể, simple, sale, sold out, grouped. Shop ở 375 dài 4.518 px (trước 10.386). |
| design/wireframes/shop-filtered.html | Shop đã lọc Roast = Light (4 sản phẩm, đúng 4 thẻ Light) | shots/shop-filtered-375.png / -1280.png + shots/shop-filtered-375-viewport.png (panel mở) | Chip bộ lọc đang chọn + "Clear all" + "4 products"; "Filters (1)". |
| design/wireframes/single-product.html | Single product | shots/single-product-375.png / -1280.png | Gallery trên, summary dưới; ≥ 1024 hai cột. Thứ tự summary: nhãn, H1, giá, chip hương vị, Weight/Grind, tồn kho, stepper + nút cùng một hàng, mô tả. Tab Brew guide là tab thứ 2 và đang chọn; tab cuộn ngang ở mobile. Liên quan 2 / 4 cột. Thanh Add to cart dính đáy ở mobile. |
| design/wireframes/cart.html | Cart | shots/cart-375.png / cart-1280.png | Thứ tự mobile: free ship, dòng giỏ, tổng + nút, coupon (`<details>`). Tổng 380 px bên phải ≥ 1024 (coupon dưới dòng giỏ). Thanh Total + "Checkout" dính đáy ở mobile. |
| design/wireframes/checkout.html | Checkout (cũng là khung cho thank-you: dùng lại `.card`, `.totals`, `.review-line`) | shots/checkout-375.png / -1280.png | Header/footer gọn (chỉ logo + "Secure checkout"). Mobile: khối "Show order summary $52.00" ở đầu form; ≥ 1024 form trái + tóm tắt 440 px sticky. Email lên đầu, Phone tùy chọn, không Company/Address 2; "Delivery notes". |
| design/wireframes/contact.html | Contact | shots/contact-375.png / contact-1280.png | Thông tin trái 380 px + form phải ≥ 1024. Honeypot ẩn, consent, vùng `role="status"` (ẩn khi chưa gửi). |
| design/wireframes/our-story.html | Our Story (mẫu cho trang văn bản có banner) | shots/our-story-375.png / -1280.png | Banner parallax + prose 720 px, 3 giá trị 1 / 3 cột. Trang Terms, Privacy, Shipping, About this project dùng `.prose` + `.page-head`. |
| design/wireframes/brew-guide.html | Brew guide (trang con của Brew Guides; trang cha dùng 3 thẻ như card sản phẩm không giá) | shots/brew-guide-375.png / -1280.png | Thông số 2 cột; các bước đánh số; gợi ý sản phẩm 1 / 2 / 3 cột; CTA "Shop beans for this method". |
| design/wireframes/404.html | 404 | shots/404-375.png / 404-1280.png | Một cột canh giữa; form tìm kiếm một hàng; "Back to home"; 3 sản phẩm gợi ý. |
| design/wireframes/components.html | Bảng component (không phải trang công khai) | shots/components-375.png / -1280.png | Màu, nút, badge, chip, chip lọc + phân trang, trạng thái form, notices Woo (success/info/error), free shipping 2 trạng thái, tùy chọn biến thể, lọc AJAX đang tải, không có kết quả, giỏ rỗng, add-to-cart AJAX 3 trạng thái, mini-cart, thẻ sản phẩm. |

Trang My Account dùng lại `.card`, form và bảng `.table` (không có wireframe riêng). Thank-you (`order-received`) dùng khung `checkout.html` với một lời cảm ơn H1 và khối gợi ý pha.

## Component (nút, card, form, header, footer có dòng demo)
- **Thanh thông báo** (trên header): nền `#2F4622`, chữ surface 16 px: "Free shipping on orders over $50" (mobile, 1 dòng) + " · Roasted in Da Lat, packed within 48 hours" từ 768 px. Lấy ngưỡng từ option `moc_free_shipping_threshold`.
- **Header** (bọc `<nav aria-label="Primary">`): nền bg, viền dưới 1 px, cao ≥ 76 px. Trái: dấu hạt cà phê (SVG) + wordmark "Mộc" (Playfair 700, 26 px) trên chữ "ROASTERY" (Be Vietnam Pro 600, letter-spacing .24em, moss). Giữa ≥ 1024: Home, Shop (dropdown 4 danh mục, mở khi hover và `:focus-within`), Brew Guides, Our Story, Contact; mục hiện tại gạch chân moss 2 px. Phải: tìm kiếm sản phẩm, tài khoản (chỉ ≥ 1024, mobile nằm trong menu), mini-cart (icon, số lượng copper, tổng tiền ≥ 1024). Dưới 1024: nút menu `<details>` (không cần JS) mở panel toàn chiều rộng. Có "Skip to content". Header Storefront bị thay bằng hook trong `moc-child`.
- **Nút**: cao 52 px, padding 12×28, bo 10 px, 16/600. Primary (moss, chữ surface) cho hành động mua/chuyển đổi: "Shop now", "Add to cart", "Proceed to checkout", "Place order", "Subscribe", "Send message", "Shop beans for this method". Secondary (viền nâu 2 px, hover đặt nền nâu) cho "Select options", "Read our story", "Back to home", "Apply filters" phụ. Nhỏ (btn--sm) 48 px trong thẻ. Disabled: nền cát, chữ muted, viền; dùng cho biến thể hết hàng. Mỗi khu vực chỉ một nút primary nổi bật.
- **Card sản phẩm**: nền surface, viền, bo 20 px; ảnh vuông 1:1 trên nền cát; thân: nhãn mức rang (chấm màu + "LIGHT ROAST", 16/600 chữ hoa — class `moc-roast-label`), tên Playfair 18–19 px (cả thẻ bấm được qua `::after`), flavor notes tối đa 3 (class `moc-flavor-notes`, 16 px muted, ẩn nếu không có term), giá, nút. Giá biến thể "From $18.00"; simple "$12.00"; giá sale `<del>` muted + `<ins>` copper. Badge "Sale" (copper, trắng) và "Sold out" (nâu) ở góc trên trái. Sản phẩm hết hàng: nút "Read more". Dụng cụ và combo không hiện nhãn roast; drip bag Da Lat Honey có term Light nên hiện "Light roast". Hover/focus-within: thẻ nâng 4 px + bóng, ảnh zoom 1.05 trong khung overflow hidden.
- **Giá**: Be Vietnam Pro 600 18 px trong thẻ; Playfair 24 px trên trang sản phẩm. Ký hiệu trước, 2 số thập phân.
- **Form**: label trên input, 16/600; input/select cao 52 px, nền surface, viền `#8C7A62` 1.5 px, bo 10 px; textarea ≥ 160 px; focus = outline 3 px `#1F5FBF`; lỗi = viền error + chữ lỗi có icon + `aria-describedby`; trạng thái chung `.form-status--ok/--err` (`role="status"`/`alert`). Honeypot `.hp` ẩn ngoài màn hình, `aria-hidden`, `tabindex=-1`.
- **Bộ lọc Shop**: mobile là một hàng 2 ô bằng nhau cao 48 px: nút `<summary>` "Filters (n)" và select sắp xếp; panel (`<form>`) mở dạng dropdown phủ lên lưới (position absolute trong `.shop`), nút "Apply filters" rộng; ≥ 1024 là sidebar luôn mở (CSS `::details-content` + JS `matchMedia` vài dòng trong `motion.js` làm dự phòng). Chip "bộ lọc đang chọn" (pill nền cát, cao 44 px, icon close, `aria-label="Remove filter: Light"`) là link GET bỏ tham số, kèm "Clear all" và "N products" (`aria-live`).
- **Thanh dính đáy (mobile < 1024)**: cart = "Total $52.00" + nút "Checkout"; PDP = tên + giá biến thể + nút "Add to cart". Ẩn bằng `IntersectionObserver` khi nút thật đang hiển thị (`data-watch`), không JS thì luôn hiện. Back-to-top dịch lên 88 px khi có thanh dính. Nếu chưa chọn đủ biến thể, nút trên thanh PDP cuộn tới nhóm Weight và focus lựa chọn trống đầu tiên, đủ thì `form.requestSubmit()` (Builder, T14).
- **Weight pill nối với Woo (T14)**: filter `woocommerce_dropdown_variation_attribute_options_html` vẽ `<fieldset><legend>Weight</legend>` gồm radio pill (markup `.option`), giữ `<select>` gốc ẩn bằng `screen-reader-text` + `tabindex=-1`. JS ≈ 0,5 KB: radio đổi thì gán `select.value` rồi trigger `change`; nghe `woocommerce_update_variation_values` để đồng bộ disabled. Không JS (không có `moc-js`) thì hiện select. Grind giữ select.
- **Form một hàng (cross-site 2)**: `.inline-form` = flex, input `flex:1; min-width:0; height:52px`, nút `flex:none; white-space:nowrap; height:52px`, cùng một khung viền, focus viền bao cả cụm. Đã đo ở 360, 375, 768, 1280: input và nút cùng y và cùng cao 52 px. Dùng cho newsletter, mã giảm giá ở giỏ, tìm kiếm ở 404. Label "Email address" nằm trên khung.
- **Form liên hệ (cross-site 1)**: Name, Email, Topic (select), Message, Consent (link Privacy Policy), nút "Send message", vùng trạng thái; xem `contact.html`.
- **Thanh free shipping**: hộp surface, icon truck + câu "You're $14.00 away from free shipping." + thanh `role="progressbar"` (moss trên nền cát); đủ ngưỡng: icon check + "You've unlocked free shipping." và thanh đầy. Dùng ở giỏ và mini-cart.
- **Biến thể**: Weight = các "option pill" 48 px (chọn: nền nâu, chữ surface; không có hàng: gạch ngang + nền cát, disabled), Grind = select; badge "In stock"; hết hàng: chữ "Out of stock" + nút disabled. Số lượng: stepper 48 px.
- **Tab Brew guide**: thanh tab gạch chân moss; 4 ô thông số (Method, Ratio, Water, Time, icon + giá trị), dòng Grind, danh sách bước đánh số (vòng tròn moss).
- **Notices Woo**: hộp surface viền trái 4 px (moss thành công, error, copper thông tin), icon, chữ 16 px.
- **Newsletter band (home)**: nền `#2B1D14` + ảnh `beans-closeup.jpg` parallax, lớp phủ .76; H2 surface, form một hàng, dòng chú thích trung thực "We'll only use your email to send the newsletter."
- **Footer**: nền `#2B1D14`, 4 cột (giới thiệu, Shop, Learn, Policies; 1 cột mobile), link chữ `#EADFCB` hover moss sáng, cao link ≥ 40 px. Dòng demo bắt buộc ở đáy mọi trang: **"Portfolio demo website – not a real business"** (khớp `qa/sites.json` → `footerDemo` = "Portfolio demo website").
- **Breadcrumb** 16 px muted, ngăn "/"; **chip** pill nền cát; **phân trang** ô 48 px, trang hiện tại nền nâu; **bảng** `.table` (Additional information, Orders).

## Chuyển động (cross-site 3) – bản tham chiếu `wireframes/motion.js`
- Hover ảnh thẻ: `scale(1.05)` 400 ms trong khung `overflow:hidden`; thẻ nâng 4 px + bóng 300 ms; cũng áp `:focus-within`.
- Scroll reveal `.moc-reveal`: opacity 0 → 1, dịch lên 18 px, 600 ms, so le 60 ms (`--i`). Chỉ bật khi JS thêm `moc-js` vào `<html>` (không JS thì thấy hết). KHÔNG dùng cho hero (LCP) và banner đầu trang.
- Back to top: nút tròn 52 px nâu, hiện sau cuộn > 600 px, cuộn mượt, trả focus về `#main`; cách mép 16 px nên không che nội dung ở 375 px.
- Parallax: ảnh nền band newsletter và banner Our Story, `translate3d` bằng `requestAnimationFrame` + listener `passive`, biên độ ≤ 15% chiều cao band; không dùng `background-attachment: fixed`; chữ trên lớp phủ đạt ≥ 6.4:1.
- `prefers-reduced-motion: reduce`: tắt reveal (opacity 1, không transform), parallax (không dịch), zoom/nâng thẻ, cuộn mượt. File JS 2,0 KB (< 3 KB).

## Logo, icon, ảnh (nơi dùng, alt gợi ý, nguồn – xem design/assets/CREDITS.md)
- `design/logo.svg`: dấu hạt cà phê trong vòng moss + wordmark "Mộc" + "ROASTERY". Text SVG dùng Playfair/Be Vietnam Pro kèm fallback; khi dựng nên render wordmark bằng HTML text (như wireframe) và dùng symbol SVG cho dấu. Alt "Mộc Roastery". Cũng dùng làm logo email (T17): xuất PNG/SVG 220×48 trong `moc-child/assets/img/`.
- `design/favicon.svg`: hạt cà phê kem trên ô moss bo góc.
- `design/icons/` (27 file, 24×24, stroke 1.75, `currentColor`, Lucide ISC): search, shopping-bag (mini-cart), menu, close, user, chevron-down, arrow-right (CTA, link), arrow-up (back to top), check, truck (free shipping), coffee, leaf, flame (roast), mail, map-pin, clock, minus, plus (stepper), lock, sliders (lọc), timer, droplet, scale (ratio), alert, trash (remove), tag (coupon), loader (đang thêm). Trang trí: `aria-hidden="true"`; nút chỉ icon phải có `aria-label`. Wireframe dùng inline `<symbol>` sprite; Builder nên làm tương tự để không tăng request.
- `design/assets/` 9 ảnh Unsplash (≤ 1400 px, mỗi ảnh < 250 KB) + 18 minh họa SVG sản phẩm trong `assets/products/` (mỗi sản phẩm hạt một túi riêng có tên + origin trên nhãn, 3 túi theo Weight cho Da Lat Honey, 3 túi generic theo mức rang, drip box, V60, kettle, combo):

| Ảnh | Dùng cho | Alt gợi ý |
| --- | --- | --- |
| hero-pour-over.jpg | Hero trang chủ (`fetchpriority="high"`, không lazy, không reveal; object-position 50% 38%) | "Hot water poured into a drip bag filter resting on a glass server" |
| roasting-beans-scoop.jpg | Story (home), Our Story | "Freshly roasted beans cooling in the roaster while a hand holds a steel scoop" |
| beans-closeup.jpg | Band newsletter (nền, alt rỗng), gallery sản phẩm | "Close-up of roasted coffee beans" |
| coffee-cherries-harvest.jpg | Banner Our Story (nền parallax, alt rỗng) | "Hands holding ripe coffee cherries on the branch" |
| pour-over-brewer.jpg | Brew guide V60, gallery | "Hot water poured over coffee grounds in a pour-over brewer" |
| steaming-cup-wood.jpg | Gallery sản phẩm | "A steaming cup of coffee on a wooden table" |
| beans-in-sack.jpg, beans-wooden-table.jpg, espresso-portafilter.jpg | Dự phòng: Shipping & Returns, banner Contact, Espresso Moc No.1, hướng dẫn Phin/French Press | mô tả theo nội dung |
| products/bag-<slug>.svg (da-lat-honey, cau-dat-washed, khe-sanh-bourbon, son-la-natural, moc-house-blend, bmt-robusta, moc-phin-blend, espresso-no1) | Ảnh 8 sản phẩm hạt (thân túi theo mức rang, dải màu nhãn riêng) | "<tên sản phẩm> coffee bag" |
| products/bag-da-lat-honey-{250g,500g,1kg}.svg | Ảnh riêng theo Weight của Da Lat Honey (S1-AC2) | "Da Lat Honey Arabica, 500 g bag" |
| products/drip-box.svg, v60-dripper.svg, gooseneck-kettle.svg, gift-combo.svg | 2 drip bag, V60 dripper, kettle, combo | tên sản phẩm |

  Ảnh riêng theo Weight (S1-AC2) đã có sẵn 3 file SVG. WordPress mặc định chặn upload SVG: Builder (T05) xuất PNG/WebP 800×800 vào `seed/images/` (chưa làm ở bước thiết kế vì không có công cụ chuyển SVG trong môi trường).
- Ảnh hero/LCP: có `width`/`height`, `fetchpriority="high"`, `srcset`. Mọi ảnh khác `loading="lazy"`, luôn có `width`/`height`.

## Hiệu năng (mục tiêu Lighthouse mobile `/shop/` ≥ 80 / 90 / 90 / 90)
2 họ font, 9 file woff2 (~140 KB (đĩa 168K)), preload 2 file latin; JS trang trí 2,0 KB `defer`; không thư viện; CSS một file; SVG sản phẩm nhẹ (≈ 1 KB mỗi file); ảnh hero cố định tỉ lệ để không CLS; `<details>` cho menu mobile và bộ lọc. Chưa chạy Lighthouse ở bước thiết kế (wireframe tĩnh), việc đó thuộc T25. Parallax chỉ dùng ở 2 band và có ảnh JPEG ≤ 230 KB lazy.

## Công cụ chụp ảnh
`npx playwright screenshot` thiếu trình duyệt đi kèm; thay bằng module `playwright` trong `qa/node_modules` với `channel: 'chrome'` (Chrome hệ thống), script ở thư mục scratch ngoài repo. Không cài thêm gì.

## Sửa theo DESIGN-REVIEW
| Mã | Đã làm gì (hoặc lý do không làm) |
| --- | --- |
| DR-01 | Làm. `.products` 2 cột từ 0 px (bỏ breakpoint 560), gap 12; thẻ compact < 560: padding 12, nhãn rang chữ thường 16/600, tên 17 px clamp 2 dòng, flavor 1 dòng ellipsis, giá 17, nút 44 px rộng 100%, badge 8 px. Nút biến thể đổi thành "View options" (filter `woocommerce_product_add_to_cart_text`, mọi breakpoint); combo "View combo". Kết quả: shop-375 dài 4.518 px (mục tiêu ≤ 5.500), home-375 từ 7.285 xuống 5.681, best sellers 2×2. Đã chụp lại. |
| DR-02 | Làm. Panel lọc đóng ở < 1024, hàng 2 ô Filters (n) + sort, chip lọc + "Clear all" + "N products" ở mọi breakpoint (cũng có trong `components.html`). Wireframe tách 2 trạng thái nhất quán: `shop.html` (13 sản phẩm, không lọc) và `shop-filtered.html` (chỉ Light, 4 sản phẩm = đúng 4 thẻ Light kể cả drip bag Light). Phân trang chuyển sang `components.html`. Select sắp xếp dùng nhãn "Featured" để vừa ô 167 px. |
| DR-03 | Làm. Cart: thứ tự free ship, dòng giỏ, tổng + nút, coupon thu gọn `<details>` (desktop coupon dưới dòng giỏ bằng grid areas); thanh Total + "Checkout" dính đáy < 1024, ẩn khi nút "Proceed to checkout" thật hiện (theo dõi nút chứ không theo khối tổng, để CTA hiện sớm hơn). Checkout: `<details class="order-peek">` "Show order summary $52.00" ở đầu form, chỉ < 1024 (hook `woocommerce_before_checkout_form`, số cập nhật qua `woocommerce_update_order_review_fragments`). `motion.js` thêm khoảng 0,6 KB, tổng 2,6 KB (< 3 KB). Đã chụp viewport 375. |
| DR-04 | Làm. Một bộ số duy nhất: Da Lat Honey 500 g $34 + Drip Bags $12 = $46; header "2 · $46.00" mọi trang; thanh free ship giỏ "$4.00 away", `aria-valuenow=46`, 92%. `components.html` ghi rõ subtotal giả định ($30 và $50+) cho 2 trạng thái. |
| DR-05 | Làm. `font-variant-numeric: lining-nums` cho h1–h4, tên sản phẩm, số bước, "404" (Builder kiểm file woff2 subset còn feature `lnum`; nếu mất thì dùng Be Vietnam Pro cho số); giá PDP đổi sang Be Vietnam Pro 600 (24 px mobile, 28 px desktop); giá, bảng tổng, dòng giỏ, mini-cart dùng `tabular-nums`. |
| DR-06 | Làm. Stepper + "Add to cart" cùng một hàng từ 0 px; thứ tự summary: tên, giá, chip, Weight/Grind, tồn kho, cart-row, mô tả; thanh Add to cart dính đáy < 1024 (xem Component). |
| DR-07 | Làm. Tab list cuộn ngang một dòng ở < 768 (scroll-snap, mờ mép phải); thứ tự tab Description, Brew guide, Additional information (filter `woocommerce_product_tabs`, priority 15 cho Brew guide). Dùng role tab chuẩn của Woo. |
| DR-08 | Làm (tài liệu + markup). Mục "Weight pill nối với Woo" ở phần Component; wireframe dùng `<fieldset><legend>` + select ẩn. |
| DR-09 | Làm. (a) Checkout dùng header gọn (logo + "Secure checkout" icon lock), footer gọn (3 link chính sách + dòng demo), link "Back to cart"; điều kiện `is_checkout()` trong hook header/footer của `moc-child`. (b) Email lên đầu (priority 5, mô tả "For your order confirmation"); Phone tùy chọn "Phone (optional)" + gợi ý; `autocomplete` đầy đủ, `inputmode="numeric"` cho ZIP. (c) Notice coupon dùng icon tag (info, viền copper); "Coupon code applied" là notice success (viền moss, icon check) trong `components.html`. |
| DR-10 | Làm. `components.html` thêm 5 nhóm: loading lọc (opacity .55, vạch moss 3 px chạy trên mép, giữ chiều cao), không có kết quả (+4 best sellers), giỏ rỗng, add-to-cart AJAX trên thẻ (Adding/Added + link "View cart" `.added_to_cart`), mini-cart 360 px (thanh free ship, dòng sản phẩm, Subtotal, 2 nút View cart + Checkout; dưới 1024 icon giỏ dẫn tới /cart/). Thêm icon loader, tag. |
| DR-11 | Làm một phần. 8 sản phẩm hạt mỗi sản phẩm một SVG riêng (tên + origin trên nhãn, dải màu nhãn riêng từ palette, thân theo mức rang) và 3 SVG theo Weight cho Da Lat Honey. Chưa xuất PNG/WebP 800×800: môi trường không có công cụ chuyển SVG và không được cài thêm; Builder xuất ở T05 (WordPress chặn upload SVG mặc định). |
| DR-12 | Làm hết: (a) thanh thông báo 1 dòng ở < 768; (b) menu desktop bọc `<nav aria-label="Primary">`; (c) placeholder coupon "Enter code"; (d) footer có viền trên `rgba(234,223,203,.12)` tách khỏi band tối; (e) label 404 canh giữa; (f) label checkbox cao ≥ 44 px. |

## Điểm cần người dùng duyệt
1. Hướng thị giác: kem + nâu espresso + xanh rêu (nút chính moss `#3F5A2E`, điểm nhấn đồng `#9A4A1F`). Nút "Add to cart" màu xanh rêu, không phải màu nâu.
2. Cặp font Playfair Display (heading) + Be Vietnam Pro (body, 16/17 px) theo đúng spec; Be Vietnam Pro khá rộng nên cỡ body 16/17 thay vì 18.
3. Ảnh sản phẩm là minh họa SVG tự vẽ (túi theo mức rang, hộp drip, phễu, ấm, hộp quà), không phải ảnh chụp thật; ảnh chụp chỉ dùng cho hero, câu chuyện, hướng dẫn. Nếu muốn ảnh thật cho túi cà phê, cần nguồn Unsplash/Pexels không có thương hiệu.
4. Ảnh "coffee-cherries-harvest" (cà phê chín trên cành, người mặc áo xanh) dùng cho banner Our Story: không chắc chụp ở Việt Nam; ảnh cốc cà phê `steaming-cup-wood.jpg` trông giống ảnh dựng. Có thể đổi ở bước nội dung.
5. Hero: ảnh dọc cắt thành khung ngang (cắt tay cầm ấm, giữ túi lọc và dòng nước); hero cân đối đã đo (ảnh 100% chiều cao khối chữ ở 1280, mobile 4:3 ở trên).
6. Badge "Sale" chỉ là quy tắc component (seed hiện không có sản phẩm giảm giá; wireframe minh họa ở Moc House Blend). Mã MOC10 giảm ở giỏ, không có badge.
7. Bộ lọc dùng checkbox cho mỗi nhóm (tương thích `query_type=or` và không cần JS); mobile mở sẵn trong `<details>`.
8. Newsletter là form thật (lưu `moc_inquiry`), có dòng chú thích trung thực; địa chỉ, giờ, email trên trang Contact là hư cấu (`mocroastery.example`).
9. Footer dòng demo, logo wordmark do Designer tự làm, không theo thương hiệu thật.

GATE: PASS
