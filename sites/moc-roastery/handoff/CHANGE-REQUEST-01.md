# CHANGE-REQUEST-01 – moc-roastery: lỗi layout và nâng cấp Shop/PDP/Cart/Checkout

Nguồn: người dùng gửi kèm 6 ảnh chụp ngày 2026-12-05. Orchestrator ghi lại thành file này.

Quy trình:
1. Senior QC review toàn site và viết `handoff/QC-LAYOUT.md` (bug list có bằng chứng).
2. Builder sửa các mục CR-01.x và mọi bug QC báo.
3. QC kiểm lại. Lặp bước 2 và 3 cho tới khi QC báo 0 bug.
4. Orchestrator kiểm lại lần cuối rồi báo người dùng.

Phạm vi code:
- chỉ sửa trong `moc-child` và `moc-core`;
- không sửa WooCommerce hay Storefront;
- không cài plugin mới (xem mục 7 của `plan/cross-site-requirements.md`).

Ràng buộc cho mọi mục:
- Đúng design trong `handoff/design.md`.
- Không tràn ngang từ 360 đến 1920 px.
- Vùng chạm ≥ 44 px.
- Focus nhìn thấy được.
- axe 0 lỗi critical/serious.
- Lighthouse không tụt dưới ngưỡng PLAN.
- Không chuyển động khi bật reduced-motion.

## Shop (`/shop/` và trang danh mục)

**CR-01.1 – Nút "Apply filters" và "Clear" nằm trên 1 hàng.**
- Hai nút cùng chiều cao, chia hàng trong sidebar: Apply rộng hơn, Clear dạng outline.
- Xong khi: ở 1280 và 375 (trong drawer/khối lọc mobile), hai nút có cùng toạ độ `top` và cùng chiều cao.

**CR-01.2 – Dropdown sắp xếp (Featured / Price…) dùng select dạng select2.**
- Dùng `selectWoo` có sẵn trong WooCommerce (bản fork của select2; không thêm thư viện, không thêm plugin).
- Style theo design: nền, viền, bo góc, mũi tên.
- Danh sách mở ra nằm ngay dưới ô chọn, không đè lên ô.
- Dùng được bằng bàn phím (mở, chọn, Esc).
- Khi tắt JS vẫn còn `<select>` gốc hoạt động.
- Xong khi:
  - ảnh chụp lúc mở danh sách cho thấy panel nằm dưới ô chọn;
  - chọn "Price: high to low" sắp xếp đúng;
  - URL có `orderby` và lọc AJAX vẫn chạy.

**CR-01.3 – Nút đổi kiểu hiển thị Grid / List, đặt cạnh ô sắp xếp.**
- 2 nút icon có `aria-label` và `aria-pressed`.
- Grid là lưới thẻ như hiện tại.
- List là mỗi sản phẩm một hàng: ảnh nhỏ bên trái; tên, nhãn rang, notes, giá và nút bên phải.
- Lựa chọn được nhớ (tham số URL `view=` hoặc `localStorage`, không cần cookie). Không làm hỏng cache trang.
- Xong khi: chuyển qua lại không tải lại trang, F5 vẫn giữ kiểu đã chọn, cả 2 kiểu không tràn ở 375 và 1280.

**CR-01.4 – Mép trên sidebar lọc thẳng hàng với mép trên lưới sản phẩm.**
- Hiện tại sidebar thẳng hàng với thanh "Featured" ở trên. Đưa thanh công cụ (số sản phẩm, sắp xếp, nút view) lên trên cả hai cột, hoặc đặt nó trong cột sản phẩm sao cho mép trên của thẻ đầu tiên bằng mép trên của box lọc.
- Xong khi: ở 1280, `top` của box lọc bằng `top` của thẻ sản phẩm đầu tiên (chênh ≤ 2 px).

**CR-01.5 – Thêm bộ lọc trong sidebar:**
- **Giá:** khoảng min–max. Dùng `min_price` và `max_price` chuẩn của WooCommerce, hai ô số hoặc thanh trượt kép có ô số đi kèm; kiểm kiểu theo RV-201.
- **Tình trạng:** "In stock only".
- **Loại sản phẩm:** Coffee beans / Drip bags / Gear / Gift combos, nếu chưa có.
- Kết hợp được với Origin và Roast, cả khi tắt JS và khi lọc AJAX.
- Xong khi: lọc giá $15–$20 cho ra số sản phẩm khớp với đếm bằng wp-cli; có nhãn bộ lọc đang áp và nút gỡ từng bộ lọc.

**CR-01.6 – Sidebar lọc dính khi cuộn (desktop ≥ 1024 px).**
- Dùng `position: sticky` và `top` = chiều cao header cộng khoảng cách.
- Nếu sidebar cao hơn màn hình thì cho cuộn bên trong.
- Mobile giữ dạng drawer hoặc khối thu gọn.
- Xong khi: cuộn tới cuối lưới, sidebar vẫn trong khung nhìn và không đè lên footer.

**CR-01.7 – Mỗi trang 9 sản phẩm, có phân trang.**
- `loop_shop_per_page` = 9.
- Phân trang theo design: số trang, Prev/Next, `aria-current`.
- Lọc AJAX giữ đúng trang và về trang 1 khi đổi bộ lọc.
- Có `rel` hoặc canonical đúng cho các trang `/page/2/`.
- Xong khi: `/shop/` có 9 thẻ và `/shop/page/2/` có 4 thẻ (13 sản phẩm), lọc rồi phân trang vẫn đúng.

## Trang sản phẩm (PDP)

**CR-01.8 – Cách chọn sản phẩm: chỉ 1 ô số lượng, mọi tùy chọn khác là ô select.**
- Sản phẩm biến thể chọn Weight và Grind bằng ô select (dùng selectWoo cùng style CR-01.2), cộng 1 ô số lượng (−/+).
- Grouped product "Gift Combo" hiện có 3 ô số lượng (ảnh người dùng gửi). Chuyển sang mô hình 1 ô số lượng:
  - đổi thành sản phẩm biến thể, với 1 thuộc tính chọn bằng select (ví dụ "Coffee choice"), giá $78;
  - hoặc đổi thành sản phẩm đơn giá $78 kèm mô tả thành phần.
  - Giữ nguyên ID, không xóa sản phẩm con.
  - Seed phải cập nhật sản phẩm idempotent; ghi lý do chọn mô hình vào BUILD-LOG.
- Xong khi: trên mọi PDP, `document.querySelectorAll('input.qty').length === 1`; thêm vào giỏ đúng biến thể và đúng giá.

## Giỏ hàng (`/cart/`)

**CR-01.9 – Canh lại layout bảng giỏ hàng.**
- Khối coupon (ô nhập + "Apply coupon") và nút "Update cart" cùng nằm trong một hàng.
- Tổng chiều rộng của hàng này bằng chiều rộng bảng sản phẩm.
- Ô coupon co giãn; nút Update cart căn phải.
- Ở mobile, mỗi phần chiếm một hàng full width.
- Xong khi: ở 1280, mép trái của hàng coupon bằng mép trái bảng và mép phải của Update cart bằng mép phải bảng (chênh ≤ 2 px).

## Checkout (`/checkout/`)

**CR-01.10 – Canh lại checkbox.**
- "Create an account?" và "Ship to a different address?" cùng cỡ chữ, cùng kiểu chữ, checkbox canh giữa theo dòng chữ.
- Áp dụng cho cả checkbox điều khoản và phương thức thanh toán.
- Xong khi: tâm dọc của checkbox lệch tâm dòng chữ ≤ 2 px ở 375 và 1280.

**CR-01.11 – Lỗi layout khi bấm đặt hàng ("Place order").**
- Kiểm 4 trường hợp:
  - submit thiếu trường bắt buộc (thông báo lỗi của WooCommerce);
  - submit hợp lệ (overlay đang xử lý, chuyển sang trang thank-you);
  - đổi phương thức giao hàng hoặc thanh toán (Woo cập nhật lại phần đơn hàng bằng AJAX);
  - bấm "Proceed to checkout" từ giỏ hàng.
- Sửa mọi lỗi: tràn, nhảy layout, thông báo lỗi không theo style, overlay lệch, mất style sau AJAX update.
- Xong khi: QC chụp từng trạng thái ở 375 và 1280 và không còn lỗi.
- Đơn test của CR-01 tối đa 2 đơn, ghi ID.

## Ngoài 11 mục trên

Senior QC rà toàn bộ trang công khai và **mọi trang WooCommerce** (người dùng yêu cầu thêm ngày 2026-12-05: "kiểm tra cho tất cả các page woocommerce").

Khung hình: 360 / 375 / 768 / 1024 / 1280 / 1440.

Trang công khai:
- Home;
- Brew guides và 1 bài;
- Our Story;
- Contact;
- 404;
- Search (thường và tìm sản phẩm).

Trang WooCommerce:
- **Shop:** `/shop/`, mọi trang danh mục, trang tag hoặc thuộc tính nếu có, phân trang, lọc ra 0 kết quả.
- **PDP:** ít nhất 1 trang cho mỗi loại sản phẩm (biến thể, đơn giản, hết hàng, combo) cùng các trạng thái:
  - chưa chọn biến thể;
  - biến thể hết hàng;
  - notice "added to cart";
  - lỗi số lượng.
- **Cart:**
  - giỏ rỗng;
  - có 1 hàng, có nhiều hàng;
  - áp coupon đúng và coupon sai;
  - xóa hàng ("Undo");
  - thanh free shipping trước và sau ngưỡng;
  - mini-cart ở header.
- **Checkout:**
  - khách vãng lai;
  - có lỗi validate;
  - đang xử lý;
  - đổi phương thức giao hàng hoặc thanh toán;
  - tick "Create an account" và "Ship to a different address";
  - ô coupon trong checkout.
- **Order received (thank-you).**
- **My account khi đăng xuất:**
  - login;
  - register nếu bật;
  - lost password;
  - reset password (form hiển thị; không gửi email ra ngoài, mail-catcher bắt).
- **My account khi đăng nhập:**
  - Dashboard;
  - Orders (danh sách và chi tiết 1 đơn);
  - Downloads nếu hiện;
  - Addresses (xem và sửa);
  - Account details;
  - Logout.

  QC dùng tài khoản khách test tạo qua checkout ("Create an account") trên site local. Thông tin đăng nhập là giá trị test, không in ra báo cáo.
- **Trang thanh toán đơn (order-pay)** nếu truy cập được với đơn test.
- **Email đơn hàng WooCommerce:** mở file `.eml` trong `runtime/mail/moc-roastery/` và kiểm bố cục HTML.

Mọi trang trên đều kiểm cả lúc mở menu, mini-cart, select, thông báo lỗi form và notice của WooCommerce (success, error, info).

GATE: PASS
