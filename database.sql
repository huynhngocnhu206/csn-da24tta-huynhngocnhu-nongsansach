CREATE DATABASE IF NOT EXISTS nongsan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nongsan;

CREATE TABLE cua_hang (
    id INT PRIMARY KEY,
    ten VARCHAR(150) NOT NULL,
    khau_hieu VARCHAR(255),
    gioi_thieu TEXT,
    dia_chi VARCHAR(255),
    dien_thoai VARCHAR(30),
    email VARCHAR(100),
    gio_mo_cua VARCHAR(100),
    ban_do_url VARCHAR(500)
);

CREATE TABLE nguoi_dung (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ten_dang_nhap VARCHAR(50) NOT NULL UNIQUE,
    mat_khau VARCHAR(255) NOT NULL,
    ho_ten VARCHAR(100),
    so_dien_thoai VARCHAR(20),
    dia_chi VARCHAR(255),
    vai_tro ENUM('admin','khach') NOT NULL DEFAULT 'khach',
    trang_thai ENUM('hoat_dong','khoa') NOT NULL DEFAULT 'hoat_dong',
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE tieu_chi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tieu_de VARCHAR(150) NOT NULL,
    noi_dung TEXT NOT NULL,
    thu_tu INT DEFAULT 0
);

CREATE TABLE danh_muc (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ten VARCHAR(100) NOT NULL,
    bieu_tuong VARCHAR(10) DEFAULT '🌿'
);

CREATE TABLE san_pham (
    id INT AUTO_INCREMENT PRIMARY KEY,
    danh_muc_id INT NOT NULL,
    ten VARCHAR(150) NOT NULL,
    gia DECIMAL(12,0) NOT NULL,
    gia_cu DECIMAL(12,0) NULL,
    don_vi VARCHAR(20) NOT NULL DEFAULT 'kg',
    mo_ta TEXT,
    dac_diem TEXT COMMENT 'Mỗi đặc điểm một dòng',
    nguon_goc VARCHAR(255),
    chung_nhan VARCHAR(100),
    ngay_thu_hoach DATE NULL,
    han_su_dung VARCHAR(100),
    bao_quan VARCHAR(255),
    ton_kho DECIMAL(10,1) NOT NULL DEFAULT 0,
    hinh_anh VARCHAR(255),
    FOREIGN KEY (danh_muc_id) REFERENCES danh_muc(id)
);

CREATE TABLE don_hang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ma_don VARCHAR(20) NULL UNIQUE,
    nguoi_dung_id INT NULL,
    ten_nguoi_nhan VARCHAR(100) NOT NULL,
    so_dien_thoai VARCHAR(20) NOT NULL,
    dia_chi VARCHAR(255) NOT NULL,
    ghi_chu VARCHAR(500),
    phuong_thuc_tt ENUM('cod','chuyen_khoan') NOT NULL DEFAULT 'cod',
    tam_tinh DECIMAL(12,0) NOT NULL,
    phi_van_chuyen DECIMAL(12,0) NOT NULL DEFAULT 0,
    tong_tien DECIMAL(12,0) NOT NULL,
    trang_thai ENUM('cho_xu_ly','dang_giao','hoan_thanh','da_huy') NOT NULL DEFAULT 'cho_xu_ly',
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE SET NULL
);

CREATE TABLE chi_tiet_don_hang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    don_hang_id INT NOT NULL,
    san_pham_id INT NULL,
    ten_san_pham VARCHAR(150) NOT NULL,
    don_gia DECIMAL(12,0) NOT NULL,
    don_vi VARCHAR(20) NOT NULL,
    so_luong DECIMAL(10,1) NOT NULL,
    thanh_tien DECIMAL(12,0) NOT NULL,
    FOREIGN KEY (don_hang_id) REFERENCES don_hang(id) ON DELETE CASCADE,
    FOREIGN KEY (san_pham_id) REFERENCES san_pham(id) ON DELETE SET NULL
);

INSERT INTO cua_hang VALUES (1,
 'Nông Sản Sạch',
 'Rau củ từ vườn, đến bếp nhà bạn trong ngày',
 'Chúng tôi làm việc trực tiếp với các nhà vườn tại Đà Lạt, Long An và Tây Ninh. Mỗi sáng, rau củ được thu hái, kiểm tra và giao đến khách hàng trong vòng 24 giờ.\n\nCửa hàng bắt đầu từ một vườn rau nhỏ của gia đình. Đến nay, chúng tôi hợp tác với hơn 20 nhà vườn, nhưng nguyên tắc vẫn giữ nguyên: biết ai trồng, trồng ở đâu và trồng như thế nào.',
 '123 Nguyễn Văn Linh, Quận 7, TP. Hồ Chí Minh',
 '0901 234 567',
 'lienhe@nongsansach.vn',
 'Thứ 2 - Chủ nhật, 6:00 - 20:00',
 'https://www.google.com/maps?q=Nguyen+Van+Linh+Quan+7&output=embed');

INSERT INTO tieu_chi (tieu_de, noi_dung, thu_tu) VALUES
('Biết rõ nguồn gốc', 'Mỗi sản phẩm đều ghi tên vùng trồng và nhà vườn. Chúng tôi đến thăm vườn trước khi nhập hàng lần đầu.', 1),
('Có chứng nhận', 'Ưu tiên nhà vườn đạt VietGAP, GlobalGAP hoặc hữu cơ. Giấy chứng nhận được kiểm tra lại mỗi năm.', 2),
('Kiểm soát dư lượng', 'Lấy mẫu kiểm tra dư lượng thuốc bảo vệ thực vật theo từng lô. Lô không đạt sẽ không được bán.', 3),
('Thu hoạch đúng độ chín', 'Rau thu hoạch buổi sáng, trái cây hái khi đủ độ chín để giữ vị ngon và dinh dưỡng.', 4),
('Giao nhanh, đóng gói gọn', 'Giao trong ngày tại nội thành. Rau được bọc giấy và đóng thùng giữ mát, hạn chế dùng nhựa.', 5);

INSERT INTO danh_muc (ten, bieu_tuong) VALUES ('Rau củ','🥬'), ('Trái cây','🍊'), ('Nấm','🍄'), ('Thực phẩm khô','🌾'), ('Đặc sản địa phương','🍯');

INSERT INTO san_pham (danh_muc_id, ten, gia, gia_cu, don_vi, mo_ta, dac_diem, nguon_goc, chung_nhan, ngay_thu_hoach, han_su_dung, bao_quan, ton_kho, hinh_anh) VALUES
(1, 'Cà rốt Đà Lạt', 35000, 42000, 'kg',
 'Cà rốt trồng trên cao nguyên Đà Lạt, củ thon đều, vị ngọt tự nhiên. Phù hợp nấu canh, hầm xương, ép nước hoặc ăn sống.',
 'Củ thon, màu cam đậm\nKhông dùng thuốc kích thích tăng trưởng\nVị ngọt, giòn\nĐã rửa sạch, ráo nước',
 'Xã Lạc Dương, Lâm Đồng', 'VietGAP', CURDATE(), '7 - 10 ngày', 'Ngăn mát tủ lạnh, 4 - 8°C', 120, 'ca-rot.jpg'),
(1, 'Cải bó xôi (rau chân vịt)', 48000, NULL, 'bó 300g',
 'Lá xanh đậm, non mềm, ít xơ. Dùng xào tỏi, nấu canh hoặc làm sinh tố xanh.',
 'Trồng thủy canh trong nhà màng\nLá non, không đắng\nCắt gốc, rửa sạch',
 'Đơn Dương, Lâm Đồng', 'VietGAP', CURDATE(), '3 - 4 ngày', 'Bọc giấy, để ngăn mát', 40, 'cai-bo-xoi.jpg'),
(1, 'Cà chua bi', 65000, 75000, 'hộp 500g',
 'Quả nhỏ, chín đỏ, vị ngọt thanh. Ăn trực tiếp, làm salad hoặc trang trí món ăn.',
 'Chín cây, không chín ép\nVị ngọt, ít chua\nHộp có nắp thông khí',
 'Đức Trọng, Lâm Đồng', 'GlobalGAP', CURDATE(), '5 - 7 ngày', 'Nhiệt độ phòng hoặc ngăn mát', 0, 'ca-chua-bi.jpg'),
(2, 'Cam sành Vĩnh Long', 38000, NULL, 'kg',
 'Cam mọng nước, vỏ mỏng, vị ngọt đậm xen chút chua nhẹ. Thích hợp vắt nước uống mỗi sáng.',
 'Quả đều, vỏ xanh vàng tự nhiên\nNhiều nước\nKhông phủ sáp bảo quản',
 'Tam Bình, Vĩnh Long', 'VietGAP', CURDATE(), '10 - 14 ngày', 'Nơi thoáng mát, tránh nắng', 85.5, 'cam-sanh.jpg'),
(2, 'Xoài cát Hòa Lộc', 90000, 105000, 'kg',
 'Thịt vàng, dẻo, ít xơ, thơm đậm. Là giống xoài nổi tiếng của Tiền Giang.',
 'Quả nặng 400 - 500g\nHạt lép, nhiều thịt\nChín tự nhiên trên cây',
 'Cái Bè, Tiền Giang', 'VietGAP', CURDATE(), '4 - 5 ngày khi chín', 'Nhiệt độ phòng, chín rồi thì cho vào tủ mát', 30, 'xoai-cat.jpg'),
(3, 'Nấm hương tươi', 120000, NULL, 'hộp 250g',
 'Nấm hương tươi thơm đậm, dùng xào, nấu súp hoặc hầm. Mũ nấm dày, chắc.',
 'Trồng trong nhà kín, kiểm soát sạch\nMũ dày, thơm\nHộp 250g',
 'Đà Lạt, Lâm Đồng', 'Hữu cơ', CURDATE(), '5 - 6 ngày', 'Ngăn mát, không rửa trước khi bảo quản', 25, 'nam-huong.jpg'),
(4, 'Gạo ST25', 32000, NULL, 'kg',
 'Gạo hạt dài, cơm dẻo, thơm mùi lá dứa nhẹ. Đạt giải gạo ngon nhất thế giới.',
 'Gạo mới, xay xát trong tháng\nCơm dẻo, thơm\nĐóng túi hút chân không 5kg',
 'Sóc Trăng', 'VietGAP', NULL, '12 tháng', 'Nơi khô ráo, đậy kín', 300, 'gao-st25.jpg'),
(5, 'Mật ong hoa cà phê', 185000, NULL, 'chai 500ml',
 'Mật ong nuôi theo mùa hoa cà phê Tây Nguyên, màu vàng hổ phách, vị ngọt thanh, thơm nhẹ.',
 'Mật nguyên chất, không pha đường\nVắt ly tâm, lọc thô\nChai thủy tinh, nắp kín',
 'Buôn Ma Thuột, Đắk Lắk', 'OCOP 4 sao', NULL, '24 tháng', 'Nơi khô ráo, tránh nắng', 60, 'mat-ong.jpg');
