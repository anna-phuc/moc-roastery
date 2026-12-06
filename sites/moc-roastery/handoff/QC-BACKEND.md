# QC-BACKEND – moc-roastery: khả năng quản trị nội dung (wp-admin) và tái sử dụng bằng Gutenberg

Ngày kiểm: 2026-12-05. Phạm vi: theme `moc-child`, plugin `moc-core`, WooCommerce, dữ liệu thật qua WP-CLI. Không sửa code. Hai giá trị đã sửa tạm và khôi phục (mục 3).

## Tóm tắt (5 dòng)

1. Câu 1: các TRANG nội dung (Our Story, Contact, Shipping & Returns, Terms, Privacy, 3 bài Brew guide, Cart/Checkout/Account) là block, sửa được trong Pages. Sản phẩm, danh mục, thuộc tính, menu header/footer, brew guide của sản phẩm cũng sửa được trong wp-admin.
2. Nhưng TRANG CHỦ gần như hoàn toàn hardcode trong PHP (hero, CTA, story, 3 lời đánh giá, newsletter band): nội dung trang "Home" trong editor KHÔNG được hiển thị ra front (đã chứng minh). Chỉ ảnh hero (featured image) và meta description sửa được.
3. Ngưỡng free shipping (`$50`) không có giao diện admin, nằm ở 4 nơi độc lập (option, cài đặt Free shipping của Woo, bảng trong trang Shipping & Returns, chuỗi "$50" trong text); đổi một nơi không kéo theo nơi khác (đã chứng minh).
4. Câu 2: "Một phần". Page/post dùng block editor; product dùng editor cổ điển (mặc định của Woo). Có 3 shortcode chèn lại được (best sellers, form liên hệ, form newsletter) và đã kiểm render qua `the_content`. Không có block pattern, synced pattern, block tùy biến; thanh free shipping và các section trang chủ không chèn được vào page khác.
5. Bug: 5 Major, 6 Minor, 4 Nit. PHP log sạch. GATE: FAIL – 11.

## 1. Câu 1 – Bảng khối nội dung hiển thị và nơi sửa

Ký hiệu: OK = sửa trong wp-admin được; i18n = chuỗi giao diện chung bọc `__()`, chỉ sửa qua bản dịch (chấp nhận được); BUG = nội dung kinh doanh hardcode (tham chiếu mục 4).

### 1.1 Trang chủ (Home, ID 133, template `front-page.php`, không dùng nội dung trang)

| Khối | Nguồn dữ liệu | Vị trí sửa / file:line | Kết luận |
| --- | --- | --- | --- |
| Hero: eyebrow, H1 "Roasted slow. Poured with care.", lead | Chuỗi cứng PHP | `template-parts/hero.php:22-24` | BUG (BE-MOC-01) |
| Hero: nút "Shop now" + link | Nhãn cứng; link = trang Shop của Woo | `hero.php:26` (nhãn); link đổi theo Woo > Settings > Advanced > Page setup | BUG nhãn |
| Hero: nút "Read our story" | Nhãn cứng; link = `get_page_by_path('our-story')` | `hero.php:28` | BUG; đổi slug trang thì nút mất |
| Hero: 3 dòng facts (roasted to order, free shipping, farms) | Chuỗi cứng; số tiền lấy từ option | `hero.php:32-39` | BUG |
| Hero: ảnh | Featured image của trang Home | Pages > Home > Featured image | OK |
| Best sellers: tiêu đề, eyebrow, link "View all coffee" | Chuỗi cứng | `template-parts/best-sellers.php:19-23` | BUG (BE-MOC-01) |
| Best sellers: 4 sản phẩm | Meta `total_sales` + shortcode `[moc_best_sellers limit="4"]` | Số lượng cứng `best-sellers.php:15`; thứ hạng theo `total_sales` (không có UI, Woo tự tăng khi có đơn) | Một phần |
| Story "How we roast": eyebrow, H2, 2 đoạn, nút | Chuỗi cứng | `template-parts/story.php:31-36` | BUG |
| Story: ảnh | Tìm attachment theo meta `moc_seed_key = img-roasting-beans-scoop` (ID 21) | Không có UI | BUG (BE-MOC-05) |
| 3 lời đánh giá khách hàng (nội dung, tên, thành phố) | Mảng PHP | `template-parts/testimonials.php:12-28` | BUG (BE-MOC-02) |
| Newsletter band: eyebrow, H2, mô tả | Chuỗi cứng | `template-parts/newsletter.php:31-33` | BUG |
| Newsletter band: ảnh nền | attachment `img-beans-closeup` (ID 22) theo seed key | Không có UI | BUG (BE-MOC-05) |
| Newsletter band: form | Shortcode `[moc_newsletter_form]` (moc-core) | Nhãn/thông báo i18n: `form-newsletter.php:30-39,94-124`; email nhận = Settings > General > Administration Email | i18n |
| Nội dung trang Home (2 đoạn + 2 link) | `post_content` ID 133 | Pages > Home – nhưng KHÔNG hiển thị ở front | BUG (BE-MOC-01) |
| SEO description | Meta `moc_meta_description` (133) | Không có ô nhập; chỉ qua panel Custom Fields (cần bật Preferences) | BUG (BE-MOC-06) |

### 1.2 Header, footer, menu, banner

| Khối | Nguồn | Vị trí sửa / file:line | Kết luận |
| --- | --- | --- | --- |
| Thanh thông báo trên cùng: "Free shipping on orders over $X" | Chuỗi cứng + option `moc_free_shipping_threshold` | `header.php:29-35`; option không có UI | BUG (BE-MOC-03, 04) |
| Thanh thông báo: "Roasted in Da Lat, packed within 48 hours"; không có bật/tắt, không có banner khuyến mãi | Chuỗi cứng | `header.php:34` | BUG (BE-MOC-04) |
| Thương hiệu "Mộc Roastery" (header + footer) | Chuỗi cứng + sprite SVG; không dùng Site Title/Custom Logo (theme hỗ trợ `custom-logo`, `has_custom_logo()` = false) | `header.php:46`, `footer.php:35` | BUG Minor (BE-MOC-08) |
| Menu chính (Home, Shop, 4 danh mục, Brew Guides, Our Story, Contact) | Menu "Primary" (term 39), vị trí `primary` | Appearance > Menus | OK |
| Menu "Customer care" (Shipping & Returns, Terms, Privacy, About this project, My Account) | Menu "Footer" (term 40), vị trí `moc_footer` | Appearance > Menus (vị trí "Footer (policies)") | OK |
| Footer cột "Shop" | `get_terms('product_cat')` tự động | Products > Categories | OK |
| Footer cột "Learn" (Brew Guides, Our Story, Contact) | Mảng slug cứng | `footer.php:67` | BUG Minor (BE-MOC-08) |
| Footer: đoạn giới thiệu | Chuỗi cứng | `footer.php:41` | BUG Minor (BE-MOC-08) |
| Footer: dòng demo "Portfolio demo website – not a real business" | Chuỗi cứng (có chủ đích, yêu cầu của dự án) | `footer.php:95` | Chấp nhận, ghi nhận |
| Footer: thông tin liên hệ (địa chỉ, email, giờ mở cửa) | Không có trong footer; nằm trong trang Contact | Pages > Contact | OK |
| Tìm kiếm, tài khoản, giỏ mini | i18n | `header.php:63-110` | i18n |
| Footer widget / sidebar | 6 khu vực widget do Storefront đăng ký nhưng footer/header thay thế, không in ra | Appearance > Widgets (vô tác dụng) | Nit (BE-MOC-12) |

### 1.3 Shop, danh mục, sản phẩm

| Khối | Nguồn | Vị trí sửa / file:line | Kết luận |
| --- | --- | --- | --- |
| Tiêu đề Shop; nội dung Shop | Trang Shop (ID 6), `post_content` rỗng | Pages > Shop | OK |
| Lead dưới tiêu đề Shop | Chỉ hiện khi trang Shop không có nội dung; là chuỗi cứng dự phòng | `inc/shop.php:114`; nhập nội dung vào trang Shop để thay | Nit (BE-MOC-15) |
| Tên + mô tả danh mục (hiện ở trang danh mục, footer, meta) | Term `product_cat` | Products > Categories | OK (đã thấy mô tả hiển thị ở `/product-category/gear/`) |
| Nhãn nhóm bộ lọc "Origin / Roast / Brew method / Product type" | Chuỗi cứng i18n, không lấy tên thuộc tính | `plugins/moc-core/includes/shop-filter.php:38-51` | BUG Minor (BE-MOC-09) |
| Giá trị bộ lọc (Light/Medium/Dark, Da Lat, V60...) | Term của thuộc tính toàn cục `pa_roast`, `pa_origin`, `pa_brew-method` | Products > Attributes > Configure terms | OK |
| Bộ lọc giá, "In stock only", sort, Apply/Clear | i18n | `template-parts/shop-filter.php:76-118`, `shop-filter.php:68-70` | i18n |
| Flavor notes (chip trên thẻ và trang sản phẩm) | Term `pa_flavor-notes` | Products > Attributes; gán ở trang sửa sản phẩm | OK (nhãn "Flavor notes" i18n, `inc/product.php:56`) |
| Roast label "Light roast" trên thẻ/PDP | Term `pa_roast` + `%s roast` i18n | `inc/product-card.php:45` | OK |
| Badge "Sold out", "Sale" | Trạng thái kho/giá khuyến mãi của Woo + i18n | Product data > Inventory / General | OK |
| Tên, giá, mô tả ngắn, mô tả dài, ảnh, gallery, biến thể (Weight, Grind) | Dữ liệu sản phẩm Woo | Products > Edit | OK |
| Tab "Brew guide" (Method, Ratio, Water, Time, Grind, Steps) | Post meta `moc_brew_*` (6 key) | Products > Edit > hộp "Brew guide" (`meta-boxes.php:119`); tab chỉ hiện khi có giá trị | OK |
| Tiêu đề tab "Brew guide", "How we brew it", nhãn Method/Ratio/Water/Time/Grind | i18n | `brew-guide-tab.php:42,62-68,85` | i18n |
| Perks dưới mô tả ("Roasted to order, ships within 48 hours", "Grown by smallholders around X", free shipping) | Chuỗi cứng; X lấy từ term `pa_origin` | `inc/product.php:71-79` | BUG (BE-MOC-04) |
| "You may also like", "In stock" | i18n | `inc/product.php:155,167` | i18n |
| SEO title | Tự sinh (tên trang + tên site); không có ô nhập | Không có | BUG (BE-MOC-06) |
| SEO description sản phẩm | Meta `moc_meta_description` > excerpt > nội dung | Custom Fields (không có ô riêng); dự phòng là mô tả ngắn | BUG Minor (BE-MOC-06) |

### 1.4 Trang nội dung, giỏ hàng, form

| Khối | Nguồn | Vị trí sửa | Kết luận |
| --- | --- | --- | --- |
| Brew Guides (ID 131) và 3 bài (V60, Phin, French Press: ID 139, 140, 138) | Page, block (paragraph, heading, list); bài con có featured image | Pages | OK; danh sách link ở trang 131 làm tay (BE-MOC-10) |
| Our Story (134) | Page, block, featured image 23 | Pages > Our Story | OK |
| Contact (132): giới thiệu, địa chỉ, giờ mở cửa, email | Page, block | Pages > Contact | OK |
| Form liên hệ (nhãn, chủ đề Order/Wholesale/Brewing/Other, thông báo, hint) | Shortcode `[moc_contact_form]` (khối Shortcode trong trang 132); chuỗi i18n | `form-contact.php:17-20,43-137`; email nhận = Settings > General | i18n (danh sách chủ đề là Nit, BE-MOC-14) |
| Shipping & Returns (136): bảng $6 / $15 / "$50 or more" | Block Table trong post content | Pages > Shipping & Returns | OK nhưng trùng lặp (BE-MOC-03) |
| Terms (137), Privacy Policy (3) | Page, block | Pages; Privacy cũng ở Settings > Privacy | OK |
| About this project (130) | Page, block | Pages | OK |
| Cart (7), Checkout (8), My account (9) | Khối Shortcode `[woocommerce_*]` | Pages (nội dung); cài đặt ở WooCommerce > Settings | OK |
| Thanh free shipping (giỏ + mini cart): "You're $X away…", "You've unlocked free shipping." | i18n; ngưỡng = option | `moc-core/includes/free-shipping-bar.php:28,53-56` | i18n; ngưỡng BUG (BE-MOC-03) |
| Quy tắc free shipping thật khi thanh toán | Woo > Settings > Shipping > zone > Free shipping, `min_amount` = 50 | WooCommerce > Settings > Shipping | OK (nhưng tách khỏi option ở trên) |
| Phí vận chuyển flat rate ($6 / $15) | Zone Shipping của Woo | WooCommerce > Settings > Shipping | OK |
| Thông báo cảm ơn sau đặt hàng, giỏ trống, trust line checkout | Chuỗi cứng i18n | `inc/checkout.php:122,132,142,166,202` | BUG Minor gộp trong BE-MOC-04 ("pack within 48 hours") |
| Thông tin liên hệ trong JSON-LD (email, địa chỉ) | Chuỗi cứng | `moc-core/includes/seo.php:381-386` | BUG Minor (BE-MOC-07) |
| Tên site / tagline (mặc định cho meta, JSON-LD) | Settings > General | Settings > General | OK (brand header không theo) |
| Danh sách Inquiry (liên hệ, newsletter) | CPT `moc_inquiry` (private) | Menu Inquiries trong wp-admin | OK |

## 2. Câu 2 – Gutenberg và tái sử dụng

### Kết quả kiểm bằng `wp eval`

- Block editor theo post type (`use_block_editor_for_post_type`): `page` bật; `post` bật; `wp_block` bật; `product` TẮT (hook `WC_Post_Types::gutenberg_can_edit_post_type` – editor cổ điển, mặc định của WooCommerce; `show_in_rest` = true nhưng vẫn dùng editor cổ điển); `moc_inquiry` tắt, `show_in_rest` = false (CPT quản trị nội bộ, chấp nhận). Taxonomy thuộc tính `pa_*` có `show_in_rest` rỗng (không ảnh hưởng quản trị bằng editor cổ điển).
- Theme cổ điển (`wp_is_block_theme()` = false): không có Site Editor, không template block. Chỉ có 1 `wp_navigation` mặc định, 0 `wp_template`, 0 `wp_template_part`.
- Nội dung trang: các page là block (`<!-- wp:paragraph/heading/list/table -->`; `has_blocks` = true cho 138). Home/Shop dựng từ PHP template (Home có block nhưng không in ra; Shop `post_content` rỗng). Cart/Checkout/My account là khối Shortcode cổ điển (`has_block('woocommerce/cart')` = false). Mô tả sản phẩm là HTML thô (`has_blocks` = false cho ID 45).
- Block pattern: không có `register_block_pattern`, không có thư mục `patterns/`, không có pattern category riêng. Registry có 44 pattern (của WordPress core và WooCommerce), 0 pattern mang tên `moc`/`storefront`. Synced pattern/reusable block (`wp_block`): 0.
- Block tùy biến: 0 (`moc/*` không tồn tại). Không có `block.json`.
- Block WooCommerce: `woocommerce/cart`, `checkout`, `product-collection`, `featured-product` đã đăng ký (166 block `woocommerce/*`). `featured-product` render được (1070 byte). `product-collection` render 0 byte trong ngữ cảnh WP-CLI (cần ngữ cảnh truy vấn trang; KHÔNG KẾT LUẬN, cần kiểm bằng trình duyệt). Chưa có trang nào dùng chúng; giao diện (CSS) của theme chưa được thiết kế cho các block này.
- Shortcode (chèn qua khối Shortcode hoặc `do_shortcode`), kiểm bằng `do_shortcode()` và `apply_filters('the_content', '<!-- wp:shortcode -->[...]<!-- /wp:shortcode -->')`, không tạo post:

| Shortcode | Kết quả |
| --- | --- |
| `[moc_best_sellers limit="2"]` | 2 thẻ sản phẩm; qua khối Shortcode với `limit="3"`: 3 thẻ |
| `[moc_newsletter_form]` | 1 `<form>`, 1 input email; đúng cả qua khối Shortcode |
| `[moc_contact_form]` | 1 `<form>` đầy đủ trường; đúng qua khối Shortcode (đang dùng ở trang Contact) |
| Thanh free shipping | KHÔNG có shortcode (`moc_free_shipping_bar` không tồn tại); chỉ gắn vào hook giỏ hàng/mini cart |
| Hero, story, testimonials, newsletter band | Chỉ có trong template `front-page.php`, không chèn được |

Lưu ý: `do_blocks()` đơn thuần không chạy shortcode (xử lý ở filter `the_content`, ưu tiên 11), nên phải dùng `the_content` để kiểm đúng như front end.

### Kết luận Câu 2: MỘT PHẦN

- Có: trang nội dung dùng block editor; 3 shortcode (best sellers, form liên hệ, form newsletter) tái sử dụng được ở page/post bất kỳ.
- Không: pattern, synced pattern, block tùy biến; thanh free shipping, hero/story/testimonial/newsletter band không dùng lại được; product dùng editor cổ điển (đúng mặc định Woo, ghi nhận, không phải lỗi).

### Đề xuất và ước lượng công sức (không tự sửa)

1. Đưa các section trang chủ thành block pattern đăng ký trong `moc-core` (hoặc `patterns/` của theme): hero, story split, testimonials, newsletter band, section "best sellers"; đặt nội dung Home (ID 133) = các pattern đó, `front-page.php` chỉ gọi `the_content()`. Ước lượng 1-1.5 ngày (kèm CSS và kiểm layout 4 khung hình).
2. Thêm pattern category "Mộc" và vài pattern dùng lại (CTA, 2 cột ảnh + chữ, hộp liên hệ). 0.5 ngày.
3. Thêm shortcode/block dynamic `moc/free-shipping-bar` và block `moc/best-sellers` (dynamic block, `render_callback` dùng lại hàm sẵn có) để có UI chọn số lượng ngay trong editor. 0.5 ngày.
4. Cân nhắc đổi Cart/Checkout sang block Woo: KHÔNG khuyến nghị (theme đã ghi đè template, rủi ro hồi quy lớn); giữ shortcode.

## 3. Chứng minh "sửa ở backend, front đổi" (sửa tạm, đã khôi phục)

Quy trình: ghi giá trị gốc, sửa bằng WP-CLI, xóa cache bằng `wp eval 'wp_cache_clear_cache();'` (WP Super Cache), curl front, khôi phục, xóa cache, curl lại.

| Bước | Lệnh (qua `bash scripts/wp.sh moc-roastery ...`) | Kết quả |
| --- | --- | --- |
| Gốc | `option get moc_free_shipping_threshold`; `post meta get 133 moc_meta_description` | `50`; "Small-batch Vietnamese specialty coffee, roasted to order in Da Lat. Single origins, house blends, drip bags and brewing gear, shipped fresh worldwide." |
| Trước | `curl /` | "Free shipping on orders over $50" (header + hero); meta description gốc |
| Sửa | `option update moc_free_shipping_threshold 60`; `post meta update 133 moc_meta_description "QC TEMP description - will be restored"`; `wp eval 'wp_cache_clear_cache();'` | Success x2 |
| Sau | `curl /`, `/shop/`, `/product/da-lat-honey-arabica/` | Đều "Free shipping on orders over $60" (header, hero, perk PDP); `<meta name="description" content="QC TEMP description - will be restored" />` |
| Phát hiện | `curl /shipping-returns/`; `option get woocommerce_free_shipping_1_settings --format=json` | Bảng vẫn "Orders of $50 or more"; Woo `min_amount` vẫn `"50"`. Sửa một chỗ không đồng bộ chỗ khác (BE-MOC-03) |
| Khôi phục | `option update moc_free_shipping_threshold 50`; `post meta update 133 moc_meta_description "<giá trị gốc>"`; xóa cache | Success x2 |
| Xác nhận | `option get ...` = `50`; meta = giá trị gốc; `curl /` | "…over $50" (header + hero); meta description gốc. Đã khôi phục nguyên trạng |

Chứng minh phủ định (không sửa dữ liệu): nội dung Home ID 133 ("…roast twice a week and ship within 48 hours of roasting", link "Shop all coffee"): `curl /` | `grep -c "Shop all coffee"` = 0 và `grep -c "roast twice a week and ship within 48"` = 0. Nội dung trang chủ trong editor không hiển thị ở front.

Ghi chú: sửa Home không thực hiện bằng `post update` để tránh sinh revision; không đặt đơn hàng, không sửa gì khác. Chưa kiểm bằng trình duyệt wp-admin (ưu tiên WP-CLI theo yêu cầu).

## 4. Danh sách BUG

| Mã | Mức | Mô tả | Bằng chứng | Đề xuất sửa |
| --- | --- | --- | --- | --- |
| BE-MOC-01 | Major | Trang chủ hardcode toàn bộ: eyebrow/H1/lead/CTA/facts của hero, section best sellers, story, newsletter band. Nội dung trang Home trong editor bị bỏ qua (người dùng sửa Pages > Home sẽ không thấy gì thay đổi, dễ nhầm). | `template-parts/hero.php:22-39`, `best-sellers.php:19-23`, `story.php:31-36`, `newsletter.php:31-33`; `front-page.php` không gọi `the_content()`; curl chứng minh ở mục 3 | Chuyển sang pattern trong post_content của Home (xem Câu 2, đề xuất 1), hoặc ít nhất đọc từ post meta/Customizer. 1-1.5 ngày |
| BE-MOC-02 | Major | 3 lời đánh giá khách hàng (nội dung, tên, thành phố) là mảng PHP. | `template-parts/testimonials.php:12-28` | Đưa vào pattern/block Quote hoặc CPT testimonial. 0.5 ngày (nằm trong đề xuất 1) |
| BE-MOC-03 | Major | Ngưỡng free shipping không có giao diện admin và lưu ở nhiều nơi độc lập: option `moc_free_shipping_threshold` (thanh thông báo, hero, perk PDP, thanh giỏ hàng), Woo Free shipping `min_amount` (quy tắc thật), bảng và chữ "$50" trong trang Shipping & Returns (post content), mô tả meta ("free on orders of $50 or more"). Option chỉ đổi được bằng WP-CLI/code. Đã chứng minh đổi 50→60: front hiện $60, Woo vẫn 50 (khách thấy "$60" nhưng được free ship từ $50). | `moc-core/includes/free-shipping-bar.php:27-31`, `inc/template-functions.php:66-68`; mục 3 | Thêm 1 ô cài đặt (WooCommerce > Settings hoặc Settings > Moc) HOẶC đọc trực tiếp `min_amount` của method Free shipping làm nguồn duy nhất (bỏ option). Trang Shipping dùng shortcode `[moc_free_shipping_threshold]` thay số cứng. 0.5 ngày |
| BE-MOC-04 | Major | Banner/thông điệp kinh doanh hardcode, không bật/tắt hay đổi được: thanh thông báo ("Roasted in Da Lat, packed within 48 hours"), perks PDP ("Roasted to order, ships within 48 hours", "Grown by smallholders around X"), thông báo cảm ơn ("…pack within 48 hours"), lead giỏ trống. Chữ "48 hours" lặp ở ≥ 6 nơi, đổi chính sách phải sửa code. Không có banner khuyến mãi. | `header.php:29-35`; `inc/product.php:71-79`; `inc/checkout.php:142,202` | Option/Customizer "Announcement bar" (nội dung, link, bật/tắt); perks lấy từ một option chung "Handling time". 0.5-1 ngày |
| BE-MOC-05 | Major | Ảnh section story và nền newsletter chọn bằng meta `moc_seed_key` của attachment (img-roasting-beans-scoop = ID 21, img-beans-closeup = ID 22). Không đổi được trong wp-admin (không có ô chọn ảnh; thay file trong Media Library không có sẵn "Replace"). Ảnh hero thì sửa được (featured image). | `inc/template-functions.php:76-93`, `story.php:12`, `newsletter.php:14` | Dùng pattern với khối Image/Cover (xem BE-MOC-01), hoặc featured image/meta trường chọn ảnh. Gộp vào BE-MOC-01 |
| BE-MOC-06 | Minor | SEO: không có ô SEO title và SEO description ở trang sửa page/post/sản phẩm. Description đọc từ meta `moc_meta_description` (không đăng ký, không có hộp nhập; chỉ nhập được qua panel Custom Fields đã bật hoặc WP-CLI). Title tự sinh. Không có plugin SEO. | `seo.php:64-80`; chỉ 2 `add_meta_box` trong `moc-core` (brew, inquiry); `plugin list` không có plugin SEO | Thêm meta box "SEO" (title, description) hoặc `register_post_meta` + Document Settings panel. 0.5 ngày |
| BE-MOC-07 | Minor | Email và địa chỉ trong JSON-LD Organization cứng trong code, trùng nội dung trang Contact; đổi liên hệ ở Contact không cập nhật JSON-LD. | `moc-core/includes/seo.php:381-386` | Lấy từ option/Settings (hoặc `admin_email`) và địa chỉ từ một nguồn chung. 1 giờ |
| BE-MOC-08 | Minor | Thương hiệu header/footer là chuỗi + SVG cứng, bỏ qua Site Title và Custom Logo dù theme hỗ trợ `custom-logo`; cột "Learn" ở footer dùng mảng slug cứng (không theo menu); đoạn giới thiệu footer cứng. | `header.php:46`, `footer.php:35,41,67` | Dùng `the_custom_logo()`/`get_bloginfo('name')`, dùng menu thứ ba cho "Learn", footer about từ option hoặc widget area. 0.5 ngày |
| BE-MOC-09 | Minor | Nhãn nhóm bộ lọc (Origin, Roast, Brew method, Product type) là chuỗi cứng, không lấy tên thuộc tính toàn cục; đổi tên thuộc tính ở Products > Attributes không đổi nhãn bộ lọc (trang sản phẩm dùng `wc_attribute_label`, nên hai nơi có thể lệch nhau). | `moc-core/includes/shop-filter.php:38-51` | Dùng `wc_attribute_label( $taxonomy )`. 15 phút |
| BE-MOC-10 | Minor | Brew Guides là các page thường; trang chỉ mục (ID 131) liệt kê link bằng tay, không có trang lưu trữ/danh mục hay block Query Loop theo page cha. Thêm hướng dẫn mới phải sửa trang chỉ mục thủ công. | `post get 131` (danh sách link tĩnh) | Dùng CPT/category + block Query Loop trong pattern. 0.5 ngày |
| BE-MOC-11 | Minor | Không có block pattern, synced pattern, block tùy biến; thanh free shipping không có shortcode/block; Câu 2 chỉ đạt "Một phần". | `wp eval`: 0 pattern tên `moc`, 0 `wp_block`, 0 block `moc/*`; shortcode `moc_free_shipping_bar` = false | Xem Câu 2, đề xuất 2 và 3. 1 ngày |
| BE-MOC-12 | Nit | 6 khu vực widget (Sidebar, Below Header, Footer 1-4) do Storefront đăng ký nhưng không in ra; Appearance > Widgets gây hiểu nhầm. | `is_active_sidebar('footer-1')` = false; `footer.php`/`header.php` thay thế | Hủy đăng ký các sidebar không dùng. 10 phút |
| BE-MOC-13 | Nit | Thư mục `wp-content/plugins/moc-custom` tồn tại nhưng rỗng. | `ls plugins/moc-custom` trống | Bỏ thư mục (do người dùng quyết định) |
| BE-MOC-14 | Nit | Danh sách chủ đề form liên hệ (Order question, Wholesale, Brewing help, Other) và lời cảm ơn cứng trong code (i18n); đổi chủ đề cần sửa code. | `moc-core/includes/form-contact.php:17-20,137` | Chấp nhận hoặc thêm filter/option. |
| BE-MOC-15 | Nit | Trang Shop có `post_content` rỗng; lead hiển thị là chuỗi cứng dự phòng (chỉ biến mất khi nhập nội dung). Người quản trị khó biết cách thay. | `inc/shop.php:106-116` | Ghi chú trong README hoặc đưa lead vào post_content của Shop. 10 phút |

Tổng: Major 5 (01-05), Minor 6 (06-11), Nit 4 (12-15).

## 5. Kiểm tra bổ sung

- `bash qa/scripts/check-php-log.sh moc-roastery` cuối phiên: `C-07 PASS – chưa có debug.log (không có lỗi nào được ghi)`.
- Dữ liệu đã sửa tạm đã khôi phục (xác nhận bằng `option get`, `post meta get`, `curl /`). Không xóa dữ liệu hay tệp, không đặt đơn hàng, không tạo post.
- Một tệp rỗng tạm do lệnh curl (`-o`) đã tạo ngoài thư mục dự án (thư mục tạm của hệ điều hành); không ảnh hưởng site.
- Giới hạn: không mở wp-admin bằng trình duyệt (kiểm bằng code và WP-CLI); `product-collection` chưa kiểm được render ở ngữ cảnh CLI.

Kết quả vòng 1 (đã được thay bằng vòng 2 bên dưới): FAIL – 11 (5 Major, 6 Minor, 4 Nit).

## Vòng 2 – kiểm lại sau sửa (2026-12-05)

Phạm vi: Major BE-MOC-01…05 sau mục "Sửa QC-BACKEND (Major)" của BUILD-LOG (`moc-core` 0.8.0, `moc-child` 0.9.0). Không sửa code. Script kiểm nằm ngoài repo (thư mục tạm); tài khoản quản trị được nạp trong tiến trình Playwright từ cấu hình site, không in ra.

### 1. Bảng đóng bug Major

| Bug | Kết quả | Bằng chứng (WP-CLI sửa tạm, curl, khôi phục) |
| --- | --- | --- |
| BE-MOC-01 (trang chủ hardcode, nội dung Home bị bỏ qua) | ĐÓNG | Script tạm (tắt revision) đổi H1 trong nội dung Home ID 133 + xóa cache WPSC → curl `/` có "QC R2 TEMP heading" (1). Khôi phục: 0; md5 `post get 133 --field=post_content` = `35f2fb80…` trùng giá trị trước khi sửa. Editor: 54 khối, 0 `core/html`, 0 `core/freeform` |
| BE-MOC-02 (3 lời đánh giá là mảng PHP) | ĐÓNG | Pattern `moc/testimonials` là khối Quote (có trong nội dung Home, sửa trong editor); chèn lại được từ trình chèn ("Customer quotes") |
| BE-MOC-03 (ngưỡng free shipping 4 nơi) | ĐÓNG | Nguồn duy nhất = `min_amount` của Free shipping. Làm nóng cache `/` và `/shipping-returns/`, KHÔNG xóa cache tay, `option update woocommerce_free_shipping_1_settings` và `_3_settings` `min_amount` "61": `/` = "over $61" (2 chỗ), `/shipping-returns/` = "Orders of $61 or more" (2 vùng) + meta description "free on orders of $61 or more", PDP "over $61". Khôi phục "50" (chuỗi, đúng kiểu gốc): `/` "$50" (2), Shipping "$50" (2), 2 option so lại `{"title":"Free shipping","requires":"either","min_amount":"50",…}`. Ghi chú: đổi chỉ instance 1 thì header/hero vẫn $50 vì lấy ngưỡng thấp nhất giữa các vùng, đúng thiết kế đã ghi |
| BE-MOC-04 (thanh thông báo, "48 hours" hardcode) | ĐÓNG | `option patch update moc_site_settings handling_time "96 hours"` và `hours "QC R2 TEMP hours"` + xóa cache → `/` "packed within 96 hours", PDP "ships within 96 hours", `/contact/` có giờ tạm. `announce_enabled 0` → 0 phần tử `.announce`. Khôi phục bằng `option update --format=json` từ bản sao gốc: `diff` rỗng; `/` "48 hours", 2 `.announce`, 0 "QC R2 TEMP" ở Contact |
| BE-MOC-05 (ảnh story/newsletter theo seed key) | ĐÓNG | Ảnh là khối Image/Cover trong nội dung Home (có attachment ID), đổi bằng Replace trong editor; hero giữ `fetchpriority="high"`, không `loading` (xem mục 3) |

### 2. Trình duyệt có đăng nhập (Playwright, Chrome, 1280)

| Kiểm tra | Kết quả |
| --- | --- |
| Mở Settings › Mộc Roastery | 200, 12 ô nhập, có nhãn |
| Lưu giá trị hợp lệ (Opening hours = "QC R2 UI TEMP 09:00 - 18:00") | Thông báo "đã lưu"; ô giữ giá trị; `/contact/` (khách ẩn danh, trang đã nằm trong cache) hiện giá trị mới ngay, tức là lưu cài đặt có làm mới cache |
| Giá trị sai (email `not-an-email`, bỏ kiểm HTML5 để gửi lên server) | Bị từ chối: thông báo `settings-error` "The email address is not valid; the previous value was kept."; ô giữ giá trị cũ; không có thông báo "đã lưu"; giá trị hợp lệ đã lưu trước đó vẫn còn |
| Khôi phục | Nhập lại giá trị gốc; front hết giá trị tạm; `option get moc_site_settings` so với bản sao gốc: giống hệt |
| Block editor Home (ID 133) | 54 khối; 0 `isValid=false`, 0 `core/missing`, 0 `core/html`, 0 `core/freeform`; 0 hộp `.block-editor-warning`; 0 lỗi console; `isEditedPostDirty` = false (không bấm Update/Publish) |
| Trình chèn mẫu | Danh mục "Mộc Roastery" có trong danh sách; REST có 5 mẫu `moc/*` (home-hero, best-sellers, story, testimonials, newsletter-band); trình chèn liệt kê đúng 5 mục; 0 lỗi console; không làm bẩn bài |

### 3. Hồi quy nhanh (375 và 1280)

- Trang `/`, `/shop/`, `/product/da-lat-honey-arabica/`, `/cart/` (trống), `/cart/` (1 sản phẩm, ID 45), `/contact/`, `/shipping-returns/`, `/our-story/`: 200, đúng 1 H1, tràn ngang 0, 0 lỗi console. Ảnh hero trang chủ `fetchpriority="high"`, không `loading` (375: 375 px, 1280: 640 px).
- Có 1 dòng bị đánh dấu lỗi ở `/cart/` (trống): 2 request ảnh bao bì `bag-da-lat-honey*.webp` báo `net::ERR_ABORTED`. Nguyên nhân: các request ảnh còn dở của trang PDP trước đó bị hủy khi điều hướng sang giỏ trong cùng một tab. Không phải lỗi trang (cùng trang mở có 1 sản phẩm: 0 request lỗi; không có 4xx/5xx). Không tính là bug.
- Test layout "B cart" (`playwright.moc-layout.config.ts -g "B cart"`), chạy 3 lần liên tiếp: **3/3 passed** (2,2 phút mỗi lần). Không tái hiện lỗi chập chờn Builder báo.
- PHPCS (`phpcs.xml.dist`: `moc-child` + `moc-core`): exit 0, 0 lỗi, 0 cảnh báo.
- `bash qa/scripts/check-php-log.sh moc-roastery`: `C-07 PASS`.

### 4. Bug mới vòng 2

Không có bug Blocker/Major/Minor mới. Ghi nhận (không tính bug): giao diện trong block editor không có CSS theme (Builder đã nêu); ID heading `hero-h`… trùng nếu chèn cùng pattern 2 lần trên một trang (đã nêu trong rủi ro).

### 5. Dữ liệu thử đã tạo / đổi (đều đã khôi phục)

- Phiên giỏ hàng Woo của Playwright (khách ẩn danh) và 3 lần chạy "B cart" (thêm vào giỏ, không đặt đơn).
- Option `moc_site_settings` (cuối cùng giống hệt bản gốc), `woocommerce_free_shipping_1_settings` / `_3_settings` (về chuỗi "50"; trong lúc kiểm có một lần tôi dùng `option patch update` nên `min_amount` tạm thành số 50, đã đặt lại chuỗi "50"), nội dung Home ID 133 (md5 như cũ, 0 revision).
- Không tạo đơn, không tạo tài khoản, không xóa gì, không gửi email.

Cập nhật: 0 Major mở, không hồi quy; 0 bug mới. 6 Minor và 4 Nit của vòng 1 chưa đụng tới (ngoài phạm vi sửa Major; BE-MOC-07, 08, 11 đã sửa một phần theo BUILD-LOG, chưa kiểm sâu).

Gate vòng 2: PASS

## Vòng 3 – kiểm Minor/Nit và editor (2026-12-05)

Đăng nhập admin bằng cookie tạm của user ID 1 (hết hạn 1 giờ, sinh bằng WP-CLI qua `qa/helpers/wp-cookie-login.mjs`; không dùng mật khẩu, không đọc `.env`, không ghi giá trị cookie). Chỉ mở và gõ thử, không bấm Update/Publish; mỗi lượt mở trang mới nên thay đổi không được lưu. Script: `qa/scripts/be-r3-moc-editor.mjs`, `be-r3-moc-editor2.mjs`, `be-r3-moc-admin.mjs`, `be-r3-regress.mjs`. Ảnh: `qa/artifacts/moc-roastery/be-r3/`.

| Mục | Kết quả | Bằng chứng |
| --- | --- | --- |
| Pages › Home (133) trong block editor | PASS | 11 khối (hero, 3 hero-fact, best-sellers, story, testimonials, 3 testimonial, newsletter), 0 invalid, 0 lỗi console; canvas dùng CSS theme: H1 hero Playfair Display 60px, 23 stylesheet/style của theme trong iframe; `home-editor-top.png` giống front |
| Gõ trực tiếp trên canvas | PASS | hero, best-sellers, story, testimonials, newsletter: gõ "ZQ"/" QCX" vào vùng contenteditable → chữ đổi ngay (`home-hero-typed.png`); story có 5 vùng sửa được |
| Thay ảnh bằng MediaUpload | PASS | Toolbar "Replace photo" → Open Media Library → chọn: hero `hero-pour-over…jpg` → `gift-combo.webp`; story `roasting-beans-scoop…jpg` → `bag-bmt-robusta.webp`; ảnh trên canvas đổi ngay (`hero-image-replaced.png`) |
| Thêm/xóa testimonial | PASS | Nút "+" (Add customer quote) 3 → 4; chọn mục cuối, toolbar Options → Delete 4 → 3 (`testimonial-added.png`, `testimonial-options-menu.png`) |
| Best sellers đổi số sản phẩm | PASS | Sidebar số sản phẩm: 4 → 2 → 6, lưới ServerSideRender đổi 4 / 2 / 6 thẻ (`best-sellers-2.png`) |
| Trình chèn | PASS | Category "Mộc Roastery" đầu danh sách; 12 block `moc/*`, đều có `example`, 2 block con chỉ chèn được trong cha; API `block-patterns/patterns` có 96 pattern, 0 pattern của site (`inserter-blocks.png`) |
| Hộp SEO | PASS | Page (129), post (1), product (125): có meta box "Search engine title and description" với 2 ô (`moc_seo_title`, `moc_meta_description`) |
| Settings › Mộc Roastery › Forms | PASS | Lưu hợp lệ (thêm chủ đề) → "Settings saved." và dropdown Contact có chủ đề mới; để trống và 13 dòng → "The contact form needs 1 to 12 topics…; the previous list was kept." và giá trị hợp lệ trước đó giữ nguyên; khôi phục bằng form; sau đó đặt lại đúng option bằng WP-CLI, md5 trùng bản gốc (lưu bằng form ghi thêm 6 khóa mặc định nên md5 lệch trước khi đặt lại) |
| Customizer | PASS | Site Identity có control "Logo" (`custom_logo`) (`customizer.png`) |
| Shortcode trong RichText hiện thô trên canvas | FAIL | Xem BE-MOC-R3-01 |
| Hồi quy front 375/1280 (`/`, shop, brew-guides, our-story, contact, sản phẩm, cart) | PASS | 14/14 lượt: 200, 1 H1, 0 px tràn, 0 lỗi console, 0 request lỗi, dòng demo 1 lần, 0 mã thô `[moc_`; hero Home, Our Story: `fetchpriority="high"` |
| PHPCS (`phpcs.xml.dist`) | PASS | 49 file, exit 0, 0 lỗi 0 cảnh báo |
| `bash qa/scripts/check-php-log.sh moc-roastery` | PASS | `C-07 PASS` (chạy sau toàn bộ thao tác admin) |

Trạng thái các Minor/Nit vòng 1 (BE-MOC-06…15): 06 (hộp SEO), 08 (logo, menu `footer-learn`), 11 (block thay pattern), 14 (Forms trong Settings) đã kiểm bằng giao diện ở trên; 09, 10, 12, 13, 15 theo bằng chứng của Builder (không hồi quy ở front). 13 (thư mục rỗng `moc-custom`) và synced pattern/bản ghi cũ: chờ người dùng duyệt xóa, không tính.

### Bug mới vòng 3

**BE-MOC-R3-01 (Minor) – Shortcode hiện thô trên canvas block editor.**
- Bước tái hiện: Pages › Home (ID 133) → cuộn tới khối Hero, dòng hero-fact thứ hai.
- Mong đợi: admin thấy giá trị thật (yêu cầu "sửa ngay và thấy ở visual editor").
- Thực tế: canvas hiện "Free shipping on orders over [moc_free_shipping_threshold]" (đã đo: `document.body.innerText` của canvas chứa đúng 1 mã `[moc_free_shipping_threshold]`; front in số tiền thật).
- URL: wp-admin/post.php?post=133&action=edit. Khung: 1440. Ảnh: `home-hero-typed.png` (cuối ảnh).
- Gợi ý: xem trước thay mã bằng giá trị lấy qua REST/`wp_localize` hoặc dùng định dạng/khối dữ liệu như lk "Restaurant detail".

### Dữ liệu và ghi chú

- Không tạo post/term mới, không đặt đơn, không gửi form/email. Home 133 không lưu (không thêm revision). `moc_site_settings` đã đặt lại, md5 `03b68d36…` trùng bản gốc.
- Sự cố test: bản đầu của script chọn nhầm mục "Delete Cache" trên thanh admin (WP Super Cache) thay vì "Delete" của khối; chỉ xóa cache trang (tự dựng lại), không mất dữ liệu. Đã sửa selector.
- Console của WP admin có cảnh báo "Permissions policy violation: unload" từ lõi WordPress khi mở media modal trong Chrome (không phải mã của site; không tính).
- Khối `moc/free-shipping-bar` và `moc/contact-form`, `moc/child-pages` không nằm trên Home nên chưa mở trên canvas; chỉ kiểm có trong trình chèn kèm `example`.

Gate cũ (vòng 2): PASS

Gate cũ (vòng 3): FAIL – 1 (BE-MOC-R3-01 – đã sửa, xem Vòng 4)

## Vòng 4 – kiểm lại BE-MOC-R3-01 (2026-12-05)

Đăng nhập chỉ bằng `qa/helpers/wp-cookie-login.mjs` (không đọc `.env`, không bấm Update/Publish/Save, không bấm "Delete Cache", không tạo đơn/inquiry). Mỗi lượt mở trang mới, trang không "dirty" (`isEditedPostDirty` = false khi mở). Script: `qa/scripts/be-r4-moc-editor.mjs`, `be-r4-moc-editor2.mjs`, `be-r4-moc-editor3.mjs`, `be-r4-product.mjs`, `be-r4-regress.mjs`. Ảnh + JSON: `qa/artifacts/moc-roastery/be-r4/`. `debug.log` không tồn tại trước và sau.

| Mục | Kết quả | Bằng chứng |
| --- | --- | --- |
| 1a. Editor Home 133 / Contact 132 / Our Story 134 / Shipping 136 | PASS | 11 / 10 / 9 / 10 khối, 0 invalid, 0 lỗi console, 0 `[moc_` (text và HTML canvas) (`stage1.json`) |
| 1b. Token hiện giá trị thật, nền nhạt, tooltip, popover link | PASS | Home `$50`; Contact địa chỉ/giờ/email thật; Our Story `48 hours`; Shipping `48 hours`, `$50` (zone 1), `$50` (zone 2). Nền `rgba(193,120,60,.16)`; tooltip đen "Updates automatically from Site settings" khi rê chuột (`home-token-hover.png`); popover tên + giá trị + link "Edit shipping zone" (`…tab=shipping`) hoặc "Edit in Site settings" (`options-general.php?page=moc-settings`) (`home-token-popover.png`) |
| 1c. Nút "Insert value from Site settings" chèn/xóa (không lưu) | PASS | Menu 7 mục (Free shipping minimum thấp nhất, – United States, – Rest of world, Handling time, Email, Address, Opening hours; kèm giá trị). Chèn "Handling time" vào hero-fact thứ 3: thuộc tính `…<span data-moc-token="handling_time" class="moc-token">48 hours</span>`. Xóa: bấm chuột thật cuối dòng rồi Backspace → token biến mất; chọn cả dòng (triple-click) + Backspace cũng xóa (`token-inserted.png`). Lưu ý: đặt con trỏ bằng script (Range trong chữ của token) rồi Backspace KHÔNG xóa – chỉ do cách giả lập, người dùng thật dùng chuột thì xóa được |
| 1d. Contact dùng `moc/contact-form` | PASS | Canvas hiện form đầy đủ (9 input/select/textarea, tiêu đề, chủ đề, đồng ý Privacy) (`contact-form-canvas.png`); front có form `moc_` |
| 2. Đổi Woo free shipping `min_amount` | PASS | Zone 1 (US) 50 → 45 bằng WP-CLI: front Home và thanh thông báo "$45", Shipping "free on orders of $45"/"Orders of $45" (zone Rest of world vẫn $50); editor Home token `$45`, Shipping token zone_1 `$45`, zone_2 `$50`, 0 invalid, 0 console (`stage1-min45.json`). Khôi phục: `option get` trước/sau `cmp` IDENTICAL (`ship1-before.json`/`ship1-after.json`), serialized `s:2:"50"`, front lại "$50". (Bước khôi phục đầu bằng `option patch` làm giá trị thành số nguyên nên đã đặt lại bằng JSON đủ khóa để giữ kiểu chuỗi) |
| 3a. Bấm thẳng ảnh hero/story mở Media Library | PASS | Ảnh `role="button"`, aria-label "Hero photo – click to choose another image from the Media Library" / "Story photo – …"; bấm → `.media-modal` mở (`click-image-hero.png`, `click-image-story.png`) |
| 3b. Newsletter "Change background photo" | PASS | 1 nút, bấm → Media Library mở (`newsletter-bg-media.png`) |
| 3c. Thanh bên có link sửa đúng | PASS | free-shipping-bar → `admin.php?page=wc-settings&tab=shipping&zone_id=1`; contact-form, newsletter-form, newsletter → `options-general.php?page=moc-settings`; best-sellers, best-sellers-grid → `edit.php?post_type=product`; hero-fact có token → `…tab=shipping&zone_id=1` (free-shipping-bar/newsletter-form/best-sellers-grid chèn thử, không lưu: 0 invalid) |
| 4. Thêm/xóa testimonial, gõ trực tiếp | PASS | "+" (Add customer quote) 3 → 4; toolbar Options → Delete 4 → 3. Gõ "ZQ" vào hero, hero-fact, best-sellers, story, testimonials, newsletter: cả 6 đổi ngay |
| 5. Mô tả sản phẩm #45, #85 (ghi nhận) | MANUAL/ghi nhận | Màn Edit product dùng trình soạn cổ điển của Woo (tab "Visual" / "Code"). Tab Visual hiện NGUYÊN mã `[moc_handling_time]` trong câu "…shipped within [moc_handling_time] of roasting." (#45: `product-45-visual.png`; #85: `product-85-visual.png`); tab Code cũng là mã thô. Front in "48 hours". Đúng như mô tả, không tính bug |
| 6a. Front 375/1280 (Home, Shop, sản phẩm da-lat-honey-arabica, Cart, Contact, Our Story, Shipping & Returns) | PASS | 14/14 lượt: 200, 1 H1, 0 px tràn, 0 lỗi console, 0 request lỗi, "Portfolio demo website" đúng 1 lần, 0 `[moc_`/`moc-token` còn trên front; hero Home, Our Story, sản phẩm `fetchpriority="high"` (`regress.json`) |
| 6b. PHPCS | PASS | `vendor/bin/phpcs` (50 tệp) exit 0, 0 lỗi 0 cảnh báo |
| 6c. `bash qa/scripts/check-php-log.sh moc-roastery` | PASS | `C-07 PASS` (không có debug.log), chạy sau mọi thao tác |

### Bug vòng 4

Không có bug Blocker/Major/Minor. BE-MOC-R3-01 đã đóng.

Nit ghi nhận (không tính): (a) mô tả thanh bên của block `moc/contact-form` còn nhắc "Same as the [moc_contact_form] shortcode" (chỉ ở thanh bên, không phải canvas); (b) mô tả sản phẩm #45/#85 hiện mã thô trong Woo (đã biết, chờ quyết định chuyển sang cách khác nếu người dùng muốn).

### Dữ liệu và ghi chú

- Không lưu bài, không tạo post/term/đơn/inquiry. Dữ liệu thay đổi duy nhất: `woocommerce_free_shipping_1_settings` 50 → 45 → 50 (khôi phục, trùng từng byte). Chuyển tab Visual/Code ở màn sản phẩm đã đặt lại về Visual.
- Console màn sản phẩm có cảnh báo "Permissions policy violation: unload" từ lõi WordPress (không tính).

GATE: PASS
