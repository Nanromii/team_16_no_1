# T2-ALL01 — Thực nghiệm demo và nghiệm thu T2

## 1. Phạm vi và trạng thái

- Nhánh: `test/t2-integration`, tạo từ `main b1349fa` sau PR #30. Theo dõi [Issue #13](https://github.com/Nanromii/team_16_no_1/issues/13).
- **In Progress**: PR này là nơi tập trung lỗi tính năng, tài liệu, checklist và kết quả nghiệm thu T2. Không coi mở PR hoặc CI xanh là đã demo đạt; chưa tự merge.
- Chín việc cá nhân A01–C03 đã tested/merged/Closed; xem [ma trận và kết quả trước tích hợp](<t2-readiness-audit.md>). Các số kiểm thử của đợt audit là lịch sử, không tự tính thành lần demo này.
- Theo xác nhận/quy ước chủ repo ngày 20/12/2026: thành viên hoàn thành issue được tính đã chạy phần mình trên máy mình; **tích các mục chạy máy A/B/C**, không yêu cầu ảnh/log riêng cho từng máy. Đây là xác nhận của chủ repo, không phải công cụ vừa truy cập ba máy.
- Giảng viên đã biết repo và tự truy cập GitHub để chấm: mã nguồn, SQL và docs trên **repo public / nhánh `main`** là hồ sơ chấm. **Không có bước gửi riêng hoặc bằng chứng email/tin nhắn nộp bài**. Nội dung mới trên PR chỉ xuất hiện ở main sau khi merge.
- Chỉ nghiệm thu T2: login/logout, quyền/session/CSRF, Header/Home, No2/No3 phòng học, No5/No6 loại thiết bị và helper upload/API client. Không biến sửa phòng/loại, thiết bị, email, hồ sơ, mượn–trả, dashboard T4/T5/NC thành điều kiện T2.

## 2. Chuẩn bị trước khi demo

### 2.1. Mã nguồn và dữ liệu

Chạy ở thư mục gốc repo, chỉ chuyển nhánh khi không có thay đổi cá nhân chưa lưu:

```powershell
git status --short
git fetch origin
git switch test/t2-integration
git pull --ff-only origin test/t2-integration
git rev-parse --short HEAD
```

Ghi commit vừa in vào kết quả demo. Trước merge thử trên nhánh PR; sau merge smoke lại trên main cuối. Không cần merge PR trước khi nghiệm thu.

Nếu máy đã có database/seed/ảnh chạy được thì **giữ nguyên, không import lại**. Máy mới làm theo [database](<../../database/README.md>) và [ảnh fixture](<../../database/fixtures/README.md>): chỉ import schema → seed → verify vào DB mới/trống, không reset/xóa dữ liệu cần giữ. Không chạy bộ HTTP/DB test có thay đổi fixture trên database đang demo.

### 2.2. Chạy backend và frontend

Dùng PHP **8.6.0** có `pdo_mysql`, `mbstring`, `fileinfo`, `intl`; Node **26.14.0** và Vue theo lockfile. [Hướng dẫn môi trường](<../development-setup.md>) có cách chọn runtime portable không đổi hệ thống.

Terminal 1, gốc repo, sau khi `php --version` và `php -m` đúng:

```powershell
php -S 127.0.0.1:8000 -t final-api
```

Nếu dùng ini riêng, thay bằng `& $php -c $phpIni -S 127.0.0.1:8000 -t final-api` theo tài liệu môi trường; không vô tình chạy PHP 8.2 mặc định.

Terminal 2, gốc repo, sau khi `node --version` đúng:

```powershell
Set-Location final-frontend
npm ci
npm run dev
```

Mở **http://127.0.0.1:5173/#/login**. Dùng nhất quán `127.0.0.1`, không dùng preview 4173 để nghiệm thu API. Backend gốc `/` trả 404 là bình thường; endpoint kiểm tra phiên là **http://127.0.0.1:8000/app/controller/session.php**. Nếu đã có server đúng cổng thì dùng server đó, không khởi động đè hoặc dừng tiến trình người khác.

Đây là cách demo các luồng thường. **Không dùng PHP built-in để kết luận ca JSON 413 đạt**: body vượt `post_max_size` có thể bị server trả HTML trước controller. Ca này dùng Apache riêng + PHP 8.6 CGI theo [hướng dẫn B03](<t2-b03-classroom-create.md#chạy-lại>); kết quả lịch sử đã có tại audit.

### 2.3. Tài khoản và dữ liệu thử

Các mật khẩu sau là **seed giả công khai chỉ dùng local**, không phải bí mật thật:

| Mục | Giá trị |
|---|---|
| Admin hoạt động | `admin001` / `AdminDemo123` |
| User hoạt động | `user01@example.invalid` / `UserDemo123` |
| User bị khóa | `user19@example.invalid` / `UserDemo123` |
| User chưa kích hoạt | `user20@example.invalid` / `UserDemo123` |
| Admin ngừng hoạt động | `admin_inactive` / `AdminDemo123` |
| Phòng thử tạo | `DEMO-T2-<giờ-phút>`, tòa `A5`, mô tả `Phòng thử nghiệm thu T2` |
| Ảnh hợp lệ | [PNG fixture phòng](<../../database/fixtures/avatar/seed-classroom-01.png>) hoặc JPG/PNG/GIF ≤ 2 MiB |
| Loại thử tạo | Mã `ZX` **nếu chưa tồn tại**, tên `Loại demo T2 <giờ-phút>`, giờ `8` |

Nếu ZX đã tồn tại, chọn mã khác đúng hai chữ A–Z chưa có, không xóa bản ghi có sẵn để lấy mã. Chỉ xóa record do chính buổi demo tạo. Với seed nguyên bản: phòng id 1 có lịch sử; loại `MC` có thiết bị. Dùng chúng để thử **từ chối xóa**; không sửa DB để bỏ ràng buộc.

## 3. Kịch bản demo tay — khoảng 15–20 phút

Mở DevTools → Network, lọc Fetch/XHR để quan sát request/status. Có thể đối chiếu DB bằng truy vấn **SELECT** bên dưới. Không chụp cookie, CSRF token, mật khẩu hoặc toàn bộ header request.

| Ca | Thao tác | Kết quả mong đợi |
|---|---|---|
| D01 · Login | Để trống rồi bấm Đăng nhập; sau đó nhập sai mật khẩu; cuối cùng đăng nhập Admin seed | Lỗi rõ ràng, không vào hệ thống với thông tin sai; Admin thật vào Home quản trị, Header đúng role |
| D02 · Header/menu | Mở các menu phòng học/loại thiết bị, về Home; F5 trang danh sách | Điều hướng đúng, giữ phiên; placeholder chức năng T4/T5 không có số liệu giả, không phải lỗi thiếu T2 |
| D03 · No2 danh sách | Vào `#/classrooms`, tìm `Phòng mẫu`, lọc A5; bỏ lọc bằng chọn Tất cả/xóa từ khóa rồi Tìm kiếm; đổi 10 → 20 dòng và chuyển trang | Danh sách/STT/tổng số đúng, tìm/lọc về trang phù hợp; từ khóa không có kết quả hiện rỗng an toàn |
| D04 · No2 ràng buộc | Chọn Xóa phòng seed id 1; thử Cancel trước rồi xác nhận | Cancel không gửi DELETE/không đổi DB; xác nhận bị từ chối **409**, phòng có lịch sử vẫn còn |
| D05 · No3 validation | Vào `#/classrooms/create`, bấm Xác nhận khi trống; thử tệp không phải ảnh hoặc ảnh > 2 MiB | Có lỗi đúng trường, không tạo phòng/ảnh mới; lỗi có thể được Vue chặn trước khi gọi API |
| D06 · No3 ba bước | Nhập phòng demo + A5 + mô tả + ảnh hợp lệ → Xác nhận → Sửa lại → đổi mô tả → Xác nhận → Đăng ký | Bước xác nhận chỉ đọc, Sửa lại giữ text/ảnh; `step=validate` **200** không ghi DB; `step=create` **201**, hoàn tất có đúng một record/ảnh |
| D07 · No3 lưu và dọn | Về `#/classrooms`, tìm tên demo, F5 kiểm tra còn; Xóa rồi Cancel; Xóa lần nữa và xác nhận | Record/ảnh tồn tại sau reload; Cancel giữ nguyên; DELETE hợp lệ **200**, record và đúng ảnh mới được dọn |
| D08 · No5 danh sách | Vào `#/device-types`, tìm theo `MC`/`Máy chiếu`, thử từ khóa rỗng/không khớp, đổi số dòng/chuyển trang | Tìm kiếm, phân trang, STT, số thiết bị đúng; loại MC có thiết bị |
| D09 · No5 ràng buộc | Thử Xóa loại `MC`: Cancel rồi xác nhận | Cancel giữ nguyên; xác nhận **409**, loại có thiết bị vẫn còn |
| D10 · No6 validation | Vào `#/device-types/create`, thử mã `zx`, `Z1`, mã trùng `MC`, tên trùng `Máy chiếu`; thử giờ `0`, `169`, `8.5` | Mã phải đúng hai chữ in hoa, code/name không trùng, giờ là số nguyên 1–168; báo field error, không tạo record |
| D11 · No6 ba bước | Nhập ZX + tên demo riêng + giờ 8 → Xác nhận → Sửa lại → Xác nhận → Đăng ký; về danh sách tìm ZX rồi F5 | Validate **200** chưa ghi; create **201**, đúng một loại có số thiết bị 0; dữ liệu còn sau F5 |
| D12 · No5 xóa hợp lệ | Xóa đúng loại ZX vừa tạo, Cancel rồi xác nhận lần sau | Cancel giữ nguyên; xác nhận **200**, loại demo không còn; không xóa seed khác |
| D13 · Logout/role | Logout Admin; gõ trực tiếp `#/classrooms`; login User seed và gõ lại route quản trị | Logout không còn truy cập nội dung quản trị; User có Home/Header riêng, không xem/sửa danh mục Admin |
| D14 · Quyền server | Trong phiên User, mở GET API classrooms/device_types; logout rồi mở lại | Cả User và guest đều bị server từ chối **403**, không chỉ giấu nút Vue |
| D15 · Trạng thái tài khoản | Thử login user bị khóa/chưa kích hoạt và admin ngừng hoạt động | Đều bị từ chối, không lộ dữ liệu bảo vệ; không cần chức năng khóa/kích hoạt T4 để thử seed |

Đường dẫn GET dùng cho D14: **http://127.0.0.1:8000/app/controller/classrooms.php** và **http://127.0.0.1:8000/app/controller/device_types.php**. Mở trong tab cùng trình duyệt để dùng đúng cookie; không chia sẻ cookie giữa Admin/User.

### Đối chiếu DB chỉ đọc (tùy chọn, nên dùng ở D06/D11)

Trước và sau bước Xác nhận/Đăng ký, chạy trong đúng DB local:

```sql
SELECT id, name, building, avatar FROM classrooms
WHERE name LIKE 'DEMO-T2-%' ORDER BY id DESC;
SELECT id, code, name, max_hours FROM device_types
WHERE code = 'ZX';
```

Tại bước Xác nhận chưa có record mới; sau Đăng ký có đúng record. Sau xóa không còn record của buổi demo. Có thể xem tệp avatar theo basename DB để xác minh create/xóa; không xóa tệp thủ công thay ứng dụng.

## 4. Ca kỹ thuật bổ sung và xử lý lỗi

Demo tay trên không tự chứng minh mọi boundary, concurrency, rollback, CSRF rotation hoặc lỗi máy chủ. Các bộ [A01](<t2-a01-auth-session.md>), [A02](<t2-a02-login-logout.md>), [B01](<t2-b01-image-upload.md>), [B03](<t2-b03-classroom-create.md>), [C03](<t2-c03-device-type-create.md>) và [audit](<t2-readiness-audit.md>) lưu kết quả trước đó; nếu sửa tính năng trong PR này thì chạy lại suite tương ứng trên **DB/API thử riêng**, không dùng database cần giữ.

- Mất mạng: thông báo an toàn, không tự retry request tạo/xóa; kiểm tra danh sách trước khi tạo lại nếu chưa rõ kết quả.
- Lỗi CORS: kiểm tra frontend 5173, cùng host 127.0.0.1 và API base đúng backend. Backend không chạy/DB lỗi không phải lỗi đăng nhập sai mật khẩu.
- 403: kiểm tra đúng Admin/phiên hiện tại; login lại và thao tác xác nhận mới, không hardcode token hoặc bỏ kiểm tra quyền.
- 500: ghi bước/route/status và log PHP local đã che secret; sửa nguyên nhân, không đổi thành công giả hoặc bỏ test.
- Phát hiện lỗi T2: comment vào PR theo mẫu `Ca Dxx / bước / expected / actual / ảnh nếu có`; cập nhật code + regression + docs trong **cùng PR**. Không cần tạo PR khác cho từng lỗi của đợt nghiệm thu này.

## 5. Checklist nghiệm thu của PR

- [x] Đủ 9/9 tiên quyết cá nhân: checklist/test/PR merged main/Issue Closed.
- [x] Máy A chạy phần A — ghi nhận theo xác nhận/quy ước chủ repo, không yêu cầu log riêng.
- [x] Máy B chạy phần B — ghi nhận theo xác nhận/quy ước chủ repo, không yêu cầu log riêng.
- [x] Máy C chạy phần C — ghi nhận theo xác nhận/quy ước chủ repo, không yêu cầu log riêng.
- [x] Repo public và hồ sơ mã/SQL/docs nền trên main, giảng viên chấm trực tiếp; không cần gửi riêng.
- [x] Có kịch bản, dữ liệu và expected cho toàn phạm vi demo T2; không mở rộng T4/T5/NC.
- [ ] Người dùng chạy D01–D15 và xác nhận kết quả tại PR.
- [ ] Tổng hợp lỗi T2, sửa và chạy lại regression liên quan (hoặc xác nhận không có lỗi chặn).
- [ ] Tổng hợp review chéo B → A, C → B, A → C; xử lý phản hồi, không bắt buộc approval.
- [ ] Docs/checklist cuối khớp kết quả demo và tình trạng tính năng.
- [ ] Hai CI check `PHP lint` / `Frontend build` xanh tại HEAD cuối; không còn trao đổi chưa xử lý.
- [ ] Người có quyền merge PR sau nghiệm thu, smoke main cuối, cập nhật ALL01 Completed khi đủ điều kiện.

## 6. Biên bản lần demo này

**Chưa chạy demo tay thay người dùng.** Điền một dòng/kết quả sau khi thực hiện, không đánh dấu trước:

| Nội dung | Kết quả |
|---|---|
| Người demo / thời điểm | Chờ người dùng |
| Commit demo | Chờ ghi SHA |
| D01–D15 | Chờ chạy: ghi PASS hoặc Dxx + lỗi cụ thể |
| Lỗi chặn còn lại | Chờ nghiệm thu |
| Review chéo | Chờ tổng hợp |
| PR / main cuối sau merge | Chờ merge và smoke |

Kiểm tra tự động chạy trong đợt mở PR được ghi tại mô tả PR; không thay kết quả demo tay ở bảng này.
