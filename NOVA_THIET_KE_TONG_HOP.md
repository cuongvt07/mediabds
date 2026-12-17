# NOVA LIVING — Tài liệu thiết kế tổng hợp

> Tổng hợp 14/12/2026 từ tài liệu user gửi. Mục đích: một tài liệu duy nhất để thiết kế hệ thống quản trị bất động sản NOVA Living (nguồn hàng → định giá AI → kho → ghép khách → giao dịch → hoa hồng).

## 0. Nguồn tài liệu & trạng thái đọc

| Nguồn | Trạng thái |
|---|---|
| Ảnh 1: sơ đồ luồng nghiệp vụ tổng thể | ✅ Đọc được đầy đủ (nội dung mục 3–5) |
| Ảnh 2: NOVA LIVING — Sơ đồ tổ chức nhân sự (màn hình quản trị nhân sự) | ✅ Đọc được (mục 2, 6) |
| 6 link ChatGPT (share `6b1fe945...`, `t_6b1fe689...`, `t_6b200031...`, `t_6b2000d9...`, quy tắc `t_6b200170...`, `t_6b2001e7...`) | ✅ Đã đọc bằng trình duyệt thật 14/12 và gộp khử trùng lặp vào tài liệu này (mục 8, 11, 12) |
| Google Apps Script web app (`script.google.com/macros/s/AKfycbx.../exec`) | ⚠️ Đã mở: chỉ thấy màn đăng nhập bằng mã nhân sự, giao diện emerald–gold; **chưa xác minh chức năng bên trong** (mục 10) |
| Zip ảnh BĐS mẫu `phong_ph_t_land__14-12-2026_21_32.zip` | ✅ 6 ảnh JPG, 1,5MB — ảnh nguồn hàng mẫu |
| Zip ảnh BĐS mẫu `phong_ph_t_land__14-12-2026_21_32___1.zip` | ✅ 10 ảnh JPG, 2,4MB — ảnh nguồn hàng mẫu |

> ⚠️ Các mục đánh dấu **[suy luận thiết kế]** là đề xuất suy ra từ sơ đồ, chưa có trong tài liệu gốc. Nội dung 6 link ChatGPT đã gộp; các điểm mâu thuẫn giữa các nguồn ghi ở **mục 12** và chưa tự ý chốt. Tài liệu này **không chứa tài khoản/mật khẩu**; thông tin đăng nhập quản trị lưu ngoài tài liệu.

## 1. Tổng quan hệ thống

NOVA Living là hệ thống vận hành sàn/đội ngũ bất động sản khép kín:

- **Đầu vào nguồn hàng**: đội CTV (cộng tác viên) và CG (chuyên gia?) cùng trưởng phòng của hai nhánh (TP CTV, TP CG) tiếp nhận nguồn hàng.
- **Lõi dữ liệu giá**: AI học hỏi dữ liệu giá từ nguồn hàng đưa vào, xây CSDL giá tham chiếu, cung cấp công cụ định giá, giá cuối được phê duyệt trước khi vào kho.
- **Kho bất động sản**: chỉ chứa sản phẩm đã xác minh + duyệt + có giá phê duyệt.
- **Đầu ra bán hàng**: khách hàng vào CRM, AI ghép khách với kho, nhân viên tư vấn dẫn xem nhà/thương lượng, chốt giao dịch.
- **Tài chính & điều hành**: hoa hồng/tài chính sau giao dịch, báo cáo điều hành tổng hợp cả tài chính lẫn dữ liệu giá.

Ba module AI hỗ trợ khai thác kho: **AI ghép khách**, **AI Marketing**, **Trợ lý AI khai thác**.

## 2. Vai trò & phân quyền

Từ sơ đồ tổ chức nhân sự (ảnh 2) và sơ đồ luồng (ảnh 1):

| Vai trò | Mô tả từ tài liệu | Quyền suy luận **[suy luận thiết kế]** |
|---|---|---|
| **ADMIN** | "Quản trị toàn hệ thống", badge ADMIN trên màn hình nhân sự | Toàn quyền: nhân sự, duyệt sản phẩm/giá, cấu hình hoa hồng, báo cáo điều hành |
| **TP CTV** (Trưởng phòng CTV) | "Quản lý CTV", nhánh riêng dưới Admin | Quản lý cây CTV thuộc mình, duyệt nguồn hàng của CTV cấp dưới |
| **CTV** (Cộng tác viên) | Đưa nguồn hàng vào hệ thống | Tạo nguồn hàng, xem hàng/khách của mình, xem hoa hồng của mình |
| **TP CG** (Trưởng phòng CG) | "Quản lý CG", nhánh riêng dưới Admin | Quản lý cây CG thuộc mình, duyệt nguồn hàng/định giá của CG |
| **CG** | Đưa nguồn hàng (cùng hàng với CTV ở đầu sơ đồ) | Như CTV; khác biệt CTV vs CG chưa rõ — xem câu hỏi mở |
| **Nhân viên tư vấn** | Nhận khách đã ghép từ AI, dẫn xem nhà/thương lượng | Xem khách được giao, cập nhật tiến trình chăm sóc/giao dịch |
| **Khách hàng** | Vào CRM | (Có thể chỉ là đối tượng dữ liệu, chưa chắc có tài khoản) |

Ghi chú từ ảnh 2: mỗi nhánh TP hiển thị "Thành viên: —" (số thành viên), bấm vào nhánh mở danh sách nhân sự trực thuộc.

## 3. Sơ đồ tổ chức & cây tuyển dụng

Màn hình **Quản trị nhân sự** (ảnh 2), mở thẳng khi bấm menu NHÂN SỰ, hiển thị giao diện cây tổ chức thay vì bảng danh sách. Ba tab:

1. **Cây quản lý** — cây phân cấp Admin → TP CTV / TP CG → thành viên trực thuộc.
2. **Cây tuyển dụng** — cây theo quan hệ người tuyển/người được tuyển **[suy luận thiết kế: phục vụ hoa hồng tuyển dụng/ghi nhận công]**.
3. **Danh sách** — bảng danh sách nhân sự.

Thao tác quản trị (dành cho Admin): nút **"Thêm nhân sự mới"**.

```text
                    ADMIN (quản trị toàn hệ thống)
                   /                              \
        TP CTV (quản lý CTV)            TP CG (quản lý CG)
              |                                  |
        CTV trực thuộc                     CG trực thuộc
```

## 4. Luồng nghiệp vụ nguồn hàng → định giá AI → duyệt → kho

```text
CTV / TP CTV / CG / TP CG
        ↓
Tiếp nhận nguồn hàng
        ↓
AI học hỏi dữ liệu giá ──→ CSDL giá tham chiếu → Công cụ định giá → Phê duyệt giá cuối ─┐
        ↓                                                                                 ↓
Xác minh và duyệt sản phẩm ───────────────────────────────────────────────────────→ Kho bất động sản
```

Chi tiết từng bước:

1. **Tiếp nhận nguồn hàng**: CTV/CG (hoặc TP) nhập sản phẩm BĐS vào hệ thống. Ảnh nguồn hàng mẫu: 16 ảnh JPG trong 2 zip user gửi (6 + 10) — sản phẩm cần hỗ trợ nhiều ảnh đính kèm.
2. **AI học hỏi dữ liệu giá**: mỗi nguồn hàng đưa vào đều là dữ liệu huấn luyện/cập nhật cho AI giá (giá chào, vị trí, diện tích, loại hình...).
3. **CSDL giá tham chiếu**: kho dữ liệu giá thị trường tích lũy từ nguồn hàng đã tiếp nhận.
4. **Công cụ định giá**: dùng CSDL tham chiếu để đề xuất giá cho sản phẩm.
5. **Phê duyệt giá cuối**: con người duyệt giá cuối (ai duyệt: Admin/TP — chưa rõ). Giá phê duyệt đi vào Kho BĐS và đồng thời vào Báo cáo điều hành.
6. **Xác minh và duyệt sản phẩm**: kiểm chứng thông tin sản phẩm trước khi vào kho (song song/độc lập với nhánh định giá, cả hai đều phải xong mới vào kho).
7. **Kho bất động sản**: nguồn hàng chính thức để khai thác bán.

Trạng thái sản phẩm đề xuất **[suy luận thiết kế]**: `Mới tiếp nhận → Đang xác minh → Chờ duyệt giá → Đang bán (trong kho) → Đã giao dịch / Ngừng bán`.

## 5. Luồng CRM khách → ghép khách AI → tư vấn → giao dịch → hoa hồng

```text
Khách hàng → CRM ──┐
                   ↓
Kho BĐS ────→ AI ghép khách → Nhân viên tư vấn → Xem nhà / thương lượng
Kho BĐS ────→ AI Marketing                          ↓
Kho BĐS ────→ Trợ lý AI khai thác                Giao dịch
                                                      ↓
                                              Hoa hồng và tài chính
                                                      ↓
                                              Báo cáo điều hành ←── Phê duyệt giá cuối
```

1. **Khách hàng → CRM**: nhu cầu khách (khu vực, ngân sách, loại hình...) lưu trong CRM.
2. **AI ghép khách**: đối chiếu nhu cầu CRM với Kho BĐS, đề xuất cặp khách–sản phẩm phù hợp.
3. **Nhân viên tư vấn**: nhận khách đã ghép, tư vấn, dẫn **xem nhà / thương lượng**.
4. **Giao dịch**: chốt thành công ghi nhận giao dịch.
5. **Hoa hồng và tài chính**: tính/chia hoa hồng cho các bên (CTV/CG đưa hàng, tư vấn bán, TP, người tuyển dụng? — tỷ lệ nằm trong tài liệu quy tắc chưa đọc được).
6. **Báo cáo điều hành**: tổng hợp giao dịch, hoa hồng, và dữ liệu giá phê duyệt.

## 6. Module AI

| Module | Vị trí trong sơ đồ | Chức năng |
|---|---|---|
| **AI học hỏi dữ liệu giá** | Sau tiếp nhận nguồn hàng | Học từ mọi nguồn hàng đưa vào, cập nhật CSDL giá tham chiếu |
| **Công cụ định giá** (AI) | CSDL tham chiếu → phê duyệt giá cuối | Đề xuất giá sản phẩm dựa trên giá tham chiếu cùng khu vực/loại hình |
| **AI ghép khách** | CRM + Kho BĐS → nhân viên tư vấn | Ghép nhu cầu khách với sản phẩm trong kho, xếp hạng độ phù hợp |
| **AI Marketing** | Từ Kho BĐS | Tạo nội dung/quảng bá sản phẩm trong kho **[suy luận: bài đăng, mô tả, ảnh]** |
| **Trợ lý AI khai thác** | Từ Kho BĐS | Hỗ trợ nhân viên khai thác kho: tìm hàng theo yêu cầu, hỏi đáp dữ liệu kho **[suy luận]** |

## 7. Màn hình / chức năng

Đã xác nhận từ ảnh 2:
- **Quản trị nhân sự**: cây tổ chức (Cây quản lý / Cây tuyển dụng / Danh sách), thêm nhân sự mới, xem thành viên trực thuộc từng nhánh.

Suy ra từ sơ đồ luồng **[suy luận thiết kế]**:
- Tiếp nhận nguồn hàng (form nhập + upload nhiều ảnh)
- Xác minh & duyệt sản phẩm (hàng đợi duyệt)
- Định giá: xem giá AI đề xuất, phê duyệt giá cuối, tra cứu CSDL giá tham chiếu
- Kho BĐS: tìm/lọc sản phẩm theo khu vực, giá, loại hình
- CRM khách hàng: danh sách, nhu cầu, lịch sử chăm sóc
- Ghép khách: danh sách đề xuất AI, gán nhân viên tư vấn
- Giao dịch & hoa hồng: ghi nhận giao dịch, bảng hoa hồng theo người/kỳ
- Báo cáo điều hành: tổng quan nguồn hàng, giao dịch, hoa hồng, biến động giá

## 8. Quy tắc nghiệp vụ

### 8.1. Quy tắc từ sơ đồ luồng
- Sản phẩm chỉ vào Kho BĐS sau khi **xác minh + duyệt** và có **giá cuối được phê duyệt**.
- Giá do AI đề xuất, **con người phê duyệt** mới thành giá chính thức.
- Khách chỉ giao cho nhân viên tư vấn sau bước ghép (AI đề xuất).
- Hoa hồng phát sinh sau giao dịch, đi vào báo cáo điều hành.
- Nhân sự thuộc một trong hai nhánh CTV hoặc CG dưới TP tương ứng; Admin quản trị toàn hệ thống.

### 8.2. Hoa hồng (từ tài liệu quy tắc ChatGPT)
- Tỷ lệ chia ghi trong tài liệu: **42% / 22% / 16% / 5% / 14%**.
- ⚠️ Tổng = **99%**, thiếu 1% — chưa rõ 1% thuộc quỹ/bên nào hay lỗi làm tròn (mục 12).
- Ánh xạ từng tỷ lệ cho vai trò (người đưa hàng, tư vấn bán, TP, người tuyển dụng, quỹ hệ thống...) cần chốt lại trên một bảng duy nhất trước khi lập trình tính hoa hồng; không suy đoán trong tài liệu này.

### 8.3. Nhân sự: mã, thăng cấp, KPI, kỷ luật
- Mã nhân sự xuất hiện hai tiền tố **NS** và **NV** trong các nguồn — chưa chốt dùng tiền tố nào (mục 12). Màn đăng nhập Apps Script dùng **mã nhân sự** làm định danh.
- **Tiêu chí thăng cấp, KPI và kỷ luật: chưa chốt** trong tài liệu nguồn. Cần quy định riêng: điều kiện lên TP, KPI theo kỳ cho CTV/CG/tư vấn, xử lý vi phạm (trùng nguồn hàng, giấu khách, sai thông tin) trước khi đưa vào hệ thống.

### 8.4. Thương hiệu
- Slogan NOVA Living có **2 biến thể** trong các nguồn — cần chọn một bản chính thức (mục 12).
- Nhận diện màn đăng nhập hiện tại: **emerald–gold** (xanh ngọc lục bảo + vàng).

## 9. Dữ liệu / thực thể chính **[suy luận thiết kế]**

| Thực thể | Trường chính dự kiến |
|---|---|
| Nhân sự (User) | họ tên, SĐT, vai trò (Admin/TP CTV/CTV/TP CG/CG/tư vấn), cấp trên trực tiếp, người tuyển dụng, trạng thái |
| Nguồn hàng / Sản phẩm BĐS | tiêu đề, loại hình, vị trí, diện tích, giá chào, giá AI đề xuất, giá phê duyệt, ảnh[], người đưa hàng, trạng thái duyệt |
| Giá tham chiếu | khu vực, loại hình, giá/m², thời điểm, nguồn dữ liệu |
| Khách hàng (CRM) | họ tên, SĐT, nhu cầu (khu vực, ngân sách, loại hình), nhân viên phụ trách, trạng thái chăm sóc |
| Ghép khách | khách, sản phẩm, điểm phù hợp AI, nhân viên được gán, kết quả |
| Lịch xem nhà / thương lượng | khách, sản phẩm, thời gian, kết quả |
| Giao dịch | sản phẩm, khách, giá chốt, ngày, các bên liên quan |
| Hoa hồng | giao dịch, người nhận, vai trò, tỷ lệ, số tiền, trạng thái chi |
| Báo cáo điều hành | tổng hợp theo kỳ: nguồn hàng, giao dịch, doanh thu, hoa hồng, giá |

## 10. Trạng thái hiện tại

- **Google Apps Script web app** đang chạy: `https://script.google.com/macros/s/AKfycbxDuhKju3C6YOkbPZlgfDfWoKZefrXLpfRiaUvV3LoZJJ-O5jSYIkfH6X8EZefbYfV1/exec`. Đã mở kiểm chứng 14/12: hiện **màn đăng nhập bằng mã nhân sự**, giao diện **emerald–gold**. Chưa đăng nhập nên **chưa xác minh** chức năng/dữ liệu bên trong; không ghi tài khoản/mật khẩu vào tài liệu.
- Số trang/màn hình hệ thống được nhắc không nhất quán giữa các nguồn: **6 / 12 / 10** và **10 / 14 / 14** (mục 12) — cần chốt danh sách màn hình chính thức theo mục 7.
- Ảnh nguồn hàng mẫu: 16 ảnh trong 2 zip (mục 0).
- Thiết kế nhân sự đã có mockup/giao diện cây tổ chức (ảnh 2).

## 11. Câu hỏi mở / chưa rõ

1. **CG** là viết tắt của gì, khác CTV ở quyền/hoa hồng nào?
2. Ai phê duyệt giá cuối và duyệt sản phẩm: Admin, TP, hay cả hai cấp?
3. Ánh xạ tỷ lệ hoa hồng 42/22/16/5/14 cho từng vai trò và 1% còn thiếu thuộc về đâu?
4. Tiêu chí thăng cấp, KPI, kỷ luật (chưa chốt — mục 8.3).
5. Khách hàng có tài khoản tự xem kho không, hay chỉ nội bộ CRM?
6. AI Marketing và Trợ lý AI khai thác: phạm vi cụ thể (tạo bài đăng? chatbot nội bộ? đăng đa kênh?).
7. Nguồn hàng có chống trùng (cùng căn nhiều CTV đưa) và thời hạn giữ hàng/độc quyền không?
8. Apps Script bên trong đã có chức năng gì, dữ liệu lưu ở đâu, giữ nền này hay xây mới? (chưa xác minh sau đăng nhập)

## 12. Điểm chưa nhất quán giữa các nguồn (cần chốt)

| # | Nội dung | Các phiên bản trong tài liệu | Trạng thái |
|---|---|---|---|
| 1 | Tỷ lệ chia hoa hồng | 42 / 22 / 16 / 5 / 14 (%) = **99%**, thiếu 1% | Chưa chốt 1% còn lại + ánh xạ vai trò |
| 2 | Số trang/màn hình hệ thống | **6 / 12 / 10** và **10 / 14 / 14** ở các nguồn khác nhau | Chưa chốt danh sách màn hình |
| 3 | Tiền tố mã nhân sự | **NS** và **NV** | Chưa chốt một tiền tố |
| 4 | Slogan NOVA Living | **2 biến thể** | Chưa chọn bản chính thức |
| 5 | Thăng cấp / KPI / kỷ luật | Nhắc tới nhưng chưa có tiêu chí cụ thể | Chưa chốt |
| 6 | Apps Script hiện tại | Chỉ xác minh màn đăng nhập mã nhân sự emerald–gold | Chưa xác minh bên trong |

> Khi chốt từng điểm, cập nhật trực tiếp vào mục tương ứng và xóa dòng khỏi bảng này để tài liệu luôn là bản duy nhất.

## Phụ lục A. Chi tiết trích từ 6 đoạn ChatGPT (đọc 14/12/2026)

### A1. Nguyên tắc lõi
Một tài khoản–một hệ thống–giao diện theo quyền; một kho sản phẩm chung, một hồ sơ khách chính, liên kết bằng mã; nhập một lần các phân hệ tự nhận theo quyền/trạng thái; AI chỉ phân tích/đề xuất/soạn thảo, con người duyệt; mọi thay đổi quan trọng lưu người/thời điểm/lịch sử; không suy đoán thông tin BĐS, AI không tự nhắn khách, không tự đăng bài, không tự chuyển sở hữu.

### A2. Vai trò chi tiết
- Admin: toàn hệ, tài khoản/quyền/nhánh, duyệt vượt quyền, tài chính/hoa hồng, bảo mật; can thiệp phải có lý do + lịch sử, không xóa dấu vết kiểm toán.
- TP CTV: tuyển/hướng dẫn/phát triển CTV, theo dõi nguồn/khách nhóm, giao việc, báo cáo; KHÔNG định giá nội bộ, không tự đổi người tuyển dụng gốc/chuyển nhánh.
- CTV: tìm/nhập/cập nhật nguồn, nhập khách + nhu cầu, chăm sóc khách của mình/được giao, ghép khách, AI Marketing/đề xuất; không định giá, không duyệt chuyên môn.
- CG (chuyên gia khai thác/xác minh): tìm nguồn, làm việc chủ nhà, xác minh pháp lý/thông tin, định giá + đề xuất điều chỉnh có căn cứ; không tự duyệt đề xuất của mình.
- TP CG: điều phối CG, phân công xác minh, kiểm chất lượng nguồn, duyệt đề xuất định giá trong quyền; không tự duyệt của mình.
- Cả 4 vai trò CTV/TP CTV/CG/TP CG nhập nguồn bằng biểu mẫu chung. Tách riêng: người lấy nguồn, người nhập, người phụ trách sản phẩm, người sở hữu khách, người tuyển dụng gốc, quản lý hiện tại.

### A3. Nguồn hàng & kho
Trường: địa chỉ/khu vực/phường/đường, đất/ngang/đường trước nhà, kết cấu/tầng/diện tích xây dựng, tổng diện tích sử dụng (tách riêng, không mặc định bằng nhau), giá chào + lịch sử giá, pháp lý, chủ nhà/SĐT giới hạn quyền, người lấy tin/người nhập/thời gian, ảnh/video/tài liệu. Một sản phẩm một mã chính, cập nhật không tạo mã mới. Trạng thái: mới gửi → kiểm tra trùng → chờ/đang xác minh → cần bổ sung → đã duyệt/vào kho, hoặc từ chối/trùng. AI trích xuất từ ảnh/văn bản phải đánh dấu thiếu/chưa rõ, không tự điền; người nhập kiểm tra/xác nhận trước khi gửi. Sản phẩm mẫu: 12/19 Trần Hưng Đạo, Quy Nhơn, đất 40m² ngang 4m, nhà 2 tầng, sử dụng 80m², giá chào 1,9 tỷ, người lấy tin Phong.

### A4. Định giá
Chỉ CG/TP CG/Admin. Đầu vào: phường/đường/đoạn/lộ giới, vị trí 1–4, loại đất, diện tích/mặt tiền/lô góc, diện tích xây dựng/tình trạng nhà, bảng giá đất + thị trường. Tách: giá chào, giá rao, giá giao dịch xác minh, bảng giá Nhà nước, kết quả tự động, giá cuối sau duyệt. CG không sửa trực tiếp kết quả tự động, gửi đề xuất kèm lý do/căn cứ; TP CG/Admin duyệt; giá đã duyệt không bị cập nhật sản phẩm ghi đè. Không dùng giá chào thay giá giao dịch xác minh.

### A5. CRM & ghép khách
Khách: mã, nguồn, người phụ trách, ngân sách, loại BĐS, khu vực/tiêu chí, lịch sử gọi/chăm sóc, lịch hẹn/phản hồi, trạng thái (mới/tư vấn/đã ghép/gọi lại/hẹn xem/đàm phán/giao dịch/tạm dừng), sản phẩm đã giới thiệu. Ghép hai chiều: khách mới/đổi nhu cầu → tìm sản phẩm; sản phẩm mới/đổi giá/diện tích/pháp lý/trạng thái → tìm khách. Hiển thị tiêu chí khớp/chưa đạt + lý do; nhân viên xác nhận trước khi giới thiệu.

### A6. AI Marketing & trợ lý AI
Chọn nhiều sản phẩm 10/trang, giữ lựa chọn khi chuyển trang, lưu giỏ theo tài khoản; bài riêng hoặc tổng hợp cho Facebook/TikTok/Zalo; nhân viên duyệt/sửa/sao chép/tự đăng/lưu URL; "đã viết" là nháp chưa phải đã đăng. Trợ lý AI học từ tìm kiếm/xem/chọn, khu vực/phân khúc, khách/kết quả chăm sóc; đề xuất hằng ngày kèm lý do, chỉnh sở thích được, không mở rộng quyền truy cập.

### A7. Nhân sự, cây hai tuyến, hoa hồng
Hai quan hệ riêng: tuyến tuyển dụng (người tuyển dụng gốc cố định, bảo lưu quyền lợi khi đổi quản lý) và tuyến quản lý hiện tại (điều chuyển cần Admin duyệt, lưu ngày hiệu lực/lịch sử). Trạng thái: chờ duyệt → đào tạo → đang hoạt động → tạm khóa → ngừng hợp tác; không xóa hồ sơ đã phát sinh nguồn/khách/giao dịch; khóa/nghỉ bàn giao khách/nguồn/việc + thu hồi phiên. Thêm nhân sự 4 bước: thông tin cơ bản → chức danh → quan hệ tổ chức → kiểm tra/kích hoạt cấp mã/tài khoản/quyền.
Hoa hồng trên khoản thực nhận: CTV 42%, CG 22%, TP CTV 16%, TP CG 5%, công ty 14% — cộng 99%, 1% còn lại CHƯA CHỐT, không khóa công thức tự động. Không có CTV tham gia thì 42% dự kiến chuyển CG; thiếu cấp quản lý đủ điều kiện thì phần quản lý về công ty; thăng cấp có ngày hiệu lực, không tính ngược nếu Admin chưa duyệt; nhiều cấp quản lý chồng lấn chưa chốt, hệ thống không tự cộng/trùng.

### A8. Bảo mật (NOVA SECURITY)
8 lớp: xác thực/phiên; phân quyền vai trò + phạm vi dữ liệu; kiểm tra quyền phía máy chủ từng API; che trường nhạy cảm (SĐT chủ/địa chỉ chi tiết/tài liệu); nhật ký xem/sửa/tải/xuất/chuyển giao/duyệt; phát hiện bất thường; tạm khóa phiên khi rủi ro cao; sao lưu + bảo vệ bí mật. Không truy cập trực tiếp toàn bộ Sheets/Drive; API key trong Script Properties, không đưa vào HTML; máy chủ chỉ trả trường được phép xem. Không kết luận vi phạm chỉ vì xem nhiều sản phẩm — xét mục đích/bằng chứng/giải trình. Khóa dài hạn thuộc Admin.

### A9. Dữ liệu & kỹ thuật
Sheets/Drive lõi hiện tại, chia bảng theo nghiệp vụ liên kết bằng mã: NHAN_SU, KHO_NHA_DAT, NHU_CAU_KHACH/CRM, DOI_CHIEU_KH_SP, DinhGia_TuDong/LICH_SU_DINH_GIA + dữ liệu giá, NOI_DUNG_DANG_BAI/giỏ marketing, giao dịch/hoa hồng/phân bổ/thanh toán, công việc/lịch hẹn, phân quyền/thông báo/cấu hình/nhật ký. Drive lưu ảnh/video/tài liệu theo mã hồ sơ. Apps Script HTML/CSS/JS, hàm máy chủ kiểm quyền từng yêu cầu. Giao diện emerald chủ đạo, gold nhấn, nền trắng/mint, menu trái cố định, ưu tiên mobile (menu thu gọn, điều hướng dưới, form từng bước, thẻ thay bảng rộng).
Lộ trình 8 giai đoạn: kiểm kê/bảo toàn hiện trạng → đăng nhập/phân quyền → nhân sự/tổ chức hai tuyến → nguồn/kho → CRM/ghép hai chiều → định giá/AI → công việc/KPI/hoa hồng → kiểm thử/vận hành. Tích hợp vào hệ hiện tại, không viết lại toàn bộ.
