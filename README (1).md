# NOVA LIVING — Bộ ảnh thương hiệu & icon UI/UX

Màu chuẩn: emerald `#0f3d2e`, gold `#C9A227` (gold nhạt `#E3C565`). Font chữ logo: Be Vietnam Pro. Slogan: KIẾN TẠO CUỘC SỐNG THỊNH VƯỢNG.

## Trạng thái bàn giao

Bộ thương hiệu/UI đã hoàn tất theo bàn giao: logo ngang, logo trắng trên emerald, avatar tròn, ba cỡ favicon (512/192/64) và 21 icon menu ở cả SVG và PNG.

- Thư mục nguồn thiết kế: `nova/thuong_hieu_ui/`.
- Ứng dụng Laravel phục vụ asset tĩnh từ `public/`; giữ nguyên cấu trúc thư mục con khi đưa bộ này vào `public/nova/thuong_hieu_ui/`.
- Bảng dưới đây ghi vị trí dùng trong giao diện Nova hiện tại và phần sẽ áp dụng khi module được triển khai.

## Logo
| File | Kích thước | Chỗ dùng |
|---|---|---|
| `logo-nova-living-ngang.png` | 1800×560, nền trong suốt | Header sáng trang đăng nhập và header nội dung Nova; tài liệu, banner |
| `logo-nova-living-trang-nen-emerald.png` | 1800×560, nền emerald | Panel trái đăng nhập và sidebar emerald |
| `logo-nova-avatar-tron.png` | 1024×1024, nền trong suốt | Avatar thương hiệu Fanpage/Zalo và icon cài đặt NOVA PWA |
| `favicon-512.png` / `favicon-192.png` / `favicon-64.png` | 512/192/64 | Icon app/PWA và favicon theo kích thước hỗ trợ |

## Icon UI/UX (21 icon)
- `icons_svg/icon-<ten>.svg` — vector nét mảnh 1.8, viewBox 24, emerald + điểm nhấn gold; dùng trực tiếp trong web/app, đổi màu bằng sửa `stroke`.
- `icons_png/icon-<ten>.png` — PNG 128×128 nền trong suốt cho nơi không nhận SVG (Apps Script HtmlService, tài liệu).

| Icon | Menu/chức năng | Vị trí giao diện Nova |
|---|---|---|
| icon-tong-quan | Tổng quan/dashboard | Sidebar và bottom navigation của `/nova` |
| icon-nhan-su | Nhân sự | Sidebar, bottom navigation, tab danh sách tại `/nova/staff` |
| icon-to-chuc-mang-luoi | Tổ chức & mạng lưới, cây tuyển dụng/quản lý | Hai tab cây tại `/nova/staff` |
| icon-nguon-hang | Tiếp nhận nguồn hàng | Menu và form nguồn hàng khi triển khai module |
| icon-kho-bds | Kho bất động sản | Menu và trang kho khi triển khai module |
| icon-crm-khach-hang | CRM/khách hàng | Menu và trang CRM khi triển khai module |
| icon-ghep-khach | Ghép khách–sản phẩm | Menu và màn hình ghép khi triển khai module |
| icon-dinh-gia | Định giá | Menu và công cụ định giá khi triển khai module |
| icon-ai-marketing | AI Marketing | Menu và màn hình nội dung khi triển khai module |
| icon-tro-ly-ai | Trợ lý AI khai thác | Menu/trợ lý khi triển khai module |
| icon-cong-viec-lich | Công việc/lịch hẹn | Menu và lịch công việc khi triển khai module |
| icon-hoa-hong-tai-chinh | Hoa hồng/tài chính | Menu giao dịch và tài chính khi triển khai module |
| icon-bao-cao | Báo cáo/KPI | Menu báo cáo điều hành khi triển khai module |
| icon-bao-mat | Bảo mật | Cài đặt bảo mật và trạng thái quyền |
| icon-cai-dat | Cài đặt | Trang cấu hình khi triển khai module |
| icon-thong-bao | Thông báo | Trung tâm thông báo trong thanh tiêu đề |
| icon-tim-kiem | Tìm kiếm | Ô tìm nhân sự và các bộ lọc danh sách |
| icon-dang-xuat | Đăng xuất | Menu tài khoản và điều hướng nhanh mobile |
| icon-them-moi | Thêm mới (nguồn/khách/nhân sự) | Nút “Thêm nhân sự mới” và nút tạo hồ sơ |
| icon-duyet | Phê duyệt | Hành động xác nhận/duyệt trong các hàng đợi |
| icon-canh-bao | Cảnh báo/vi phạm | Trạng thái lỗi, cảnh báo và vi phạm |

Ghi chú: bộ này là logo + icon UI/UX, không gồm ảnh nguồn hàng mẫu (thư mục `../anh_nguon_hang/`).

Ghi chú triển khai: các view đã trỏ tới `public/nova/thuong_hieu_ui/` và có chữ dự phòng khi chưa có file. Trong workspace đang mở, thư mục nguồn `nova/thuong_hieu_ui/` chưa được tìm thấy; chưa thể xác nhận hoặc sao chép các file ảnh thực tế vào `public/`.
