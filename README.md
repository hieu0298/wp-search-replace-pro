# WP Search Replace Pro

Plugin WordPress tìm kiếm và thay thế nội dung trong database — tương tự **Better Search Replace**, với giao diện hiện đại và xuất Excel.

**Tác giả:** [Nguyễn Trung Hiếu](https://www.facebook.com/hieunt0298/)

## Tính năng

| Tính năng | Mô tả |
|-----------|--------|
| Tìm & thay thế | Nhập cụm từ cần tìm và chuỗi thay thế (để trống = xóa) |
| Chọn bảng DB | Chọn một hoặc nhiều bảng; bảng WordPress được chọn sẵn |
| Dry Run | Xem trước kết quả, **không** ghi vào database |
| Live Run | Áp dụng thay thế thật sau khi đã kiểm tra |
| Xem thêm / Xem toàn bộ | Tải thêm từng phần hoặc mở modal xem hết thay đổi |
| Xuất Excel | File `.xls` 2 cột: **Giá trị cũ** \| **Giá trị mới** |
| Serialized & JSON | Unserialize → thay thế đệ quy → serialize lại, an toàn với WP |
| Không phân biệt hoa/thường | Tuỳ chọn khi tìm kiếm |
| Xử lý batch | 1000 hàng/lần, tránh timeout trên site lớn |

## Cài đặt

```bash
git clone https://github.com/hieu0298/wp-search-replace-pro.git wp-content/plugins/wp-search-replace-pro
```

Hoặc tải ZIP từ GitHub, giải nén vào `wp-content/plugins/wp-search-replace-pro/`, rồi kích hoạt trong **Plugins**.

Truy cập: **Công cụ → Search Replace Pro**

## Cách dùng

1. Nhập cụm từ **Tìm kiếm** và **Thay thế bằng**
2. Chọn bảng database cần xử lý
3. Nhấn **Chạy thử (Dry Run)** → xem kết quả, so sánh cũ/mới
4. Nhấn **Xuất Excel** nếu cần lưu báo cáo
5. Nhấn **Thay thế thật** khi đã chắc chắn

## Lưu ý

- **Sao lưu database** trước khi chạy thay thế thật — thao tác không thể hoàn tác
- Chỉ user có quyền **Administrator** (`manage_options`) mới truy cập được
- Kết quả hiển thị tối đa 5000 thay đổi/lần chạy; dùng **Xuất Excel** để lấy dữ liệu đã thu thập

## Yêu cầu

- WordPress 5.0+
- PHP 7.4+

## Cấu trúc

```
wp-search-replace-pro/
├── wp-search-replace-pro.php
├── includes/
│   ├── class-sar-replacer.php
│   ├── class-sar-admin.php
│   ├── class-sar-ajax.php
│   └── views/admin-page.php
└── assets/css|js/
```

## License

GPL v2 or later
