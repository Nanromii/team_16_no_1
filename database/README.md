# Cơ sở dữ liệu dùng chung No1

> **Hiện trạng 02/01/2027 (UTC+7):** toàn bộ feature BB đã có trên main, gồm No15 qua PR77/main `1dfcb7f`/#59 Closed và Tổng quan qua PR70/#60 Closed. T5-ALL01 #69 đang kiểm chứng tích hợp/hồ sơ, **chưa Completed** trước review/CI/merge/smoke/Closed. CSV PR80 đã merged main `99ed16d`/#64 Closed; không còn PR77/80 OPEN. Batch #61 đã triển khai trên [PR84](https://github.com/Nanromii/team_16_no_1/pull/84), In Progress review/test/docs, chưa merge/smoke main/Closed; live inbox #67 vẫn thiếu (Closed thủ công không đủ nghiệm thu). Viewer PR83 đã merge main `ad473d7`, #68 Closed; không nhận smoke mới của viewer trong lượt batch này. [Ma trận trạng thái, kết quả mới và giới hạn](<../docs/checkpoints/t5-final-acceptance.md>). Nghiệm thu sau toàn bộ NC theo [T5-ALL02 #81](https://github.com/Nanromii/team_16_no_1/issues/81), không chặn BB.

> **T5-B01 — 30/12/2026:** No9 nhiều ảnh dùng nguyên `device_images`/UNIQUE(device_id,sort_order), không migration/seed mới. [PR73/checkpoint](<../docs/checkpoints/t5-b01-device-multi-image-create.md>) ghi HTTP337/writer2774/outcome17/browser66 PASS trên DB riêng; `sort_order=1..N`, detail `images[]`, list/options chỉ thumbnail không nhân count. Dọn known rollback có refcheck, unknown không unlink. PR73 đã merge main `db79eeb` / #62 Closed; smoke sau merge chưa được xác minh trong lượt này; snapshot cũ nói NC chưa làm không áp dụng B01 trên PR.

> **Snapshot lịch sử 30/12/2026 UTC+7 (trạng thái mới xem đầu tài liệu):** [T5-C01 #60](<../docs/checkpoints/t5-c01-admin-overview.md>) Completed/main1297af4, #60 Closed. [T5-C04 #67](<../docs/checkpoints/t5-c04-overdue-reminder.md>) **đã merge kỹ thuật, In Progress nghiệm thu**: [PR #72](https://github.com/Nanromii/team_16_no_1/pull/72) merged main`0005cb6`; A review COMMENTED, CI HEAD/main SUCCESS2/2, smoke exact-main **65 reminder +15 CLI/HTTP PASS**. **Live inbox chưa nghiệm thu; #67 Closed thủ công, live acceptance chưa đủ/chưa Completed; không bật lịch/gửi thật.** [Runbook](<../docs/overdue-reminder.md>). Các snapshot T2/T4/T5/B01, số test và checkbox lịch sử bên dưới giữ đúng thời điểm; không phải rerun hoặc trạng thái C04 hiện tại.

## 1. Phạm vi và nguyên tắc

Bộ SQL chuẩn bị dữ liệu cho A/B/C phát triển độc lập, bám [đặc tả DB](<../docs/requirements/No1_muon_tra_thiet_bi.md#L43-L171>) và [phân công BB/NC](<../docs/requirements/assigne_list.md#L48-L92>). Có 8 bảng nghiệp vụ và bảng `announcements` để chạy **API mẫu gốc**. Không có bảng `teachers`, không framework/ORM, không trigger triển khai nghiệp vụ, không batch/email/upload mới.

- Đã kiểm tra bằng **MariaDB 10.4.32 của XAMPP**. SQL dùng cú pháp chung hướng tới MySQL **8.0.16+** (cần CHECK được thực thi); chưa coi là đã kiểm thử Oracle MySQL chỉ vì dùng PDO driver `mysql`.
- InnoDB, `utf8mb4_unicode_ci`; mã thiết bị/loại dùng `ascii_bin` để phân biệt hoa/thường khi kiểm tra định dạng. Không dùng collation riêng MySQL 8 `utf8mb4_0900_ai_ci`.
- Ngày giờ lưu `DATETIME`, quy ước **Asia/Ho_Chi_Minh / UTC+7**, không kèm timezone trong giá trị. Mỗi kết nối ứng dụng phải đặt SQL session `time_zone = '+07:00'`. Lệnh trong file import không đặt timezone cho các kết nối PDO mở sau đó.
- SQL không có `DROP`, `TRUNCATE`, tắt foreign key, user/grant hoặc thay đổi database khác. Không tự import lên database có dữ liệu thật.

| Tệp | Vai trò |
|---|---|
| [schema.sql](<schema.sql>) | Tạo bảng/khóa/index; chỉ import vào database trống |
| [seed.sql](<seed.sql>) | Dữ liệu giả, import một lần sau schema |
| [verify.sql](<verify.sql>) | Truy vấn đọc kiểm tra số lượng và tính nhất quán seed |
| [fixtures](<fixtures/README.md>) | Ảnh PNG giả dùng cho bản ghi mẫu; không phải ảnh upload thật |

## 2. Import an toàn trên XAMPP

Cách khuyến nghị cho nhóm: dùng phpMyAdmin, tạo **database mới/trống** tên `final_course`, collation `utf8mb4_unicode_ci`, chọn database đó rồi Import **schema → seed → verify** theo thứ tự. Nếu `final_course` đã có dữ liệu, **dừng lại**, sao lưu và chọn database phát triển khác; không xóa dữ liệu để nhập lại.

CLI PowerShell, từ gốc repository:

```powershell
$mysql = 'D:\Tools\xampp\data\mysql\bin\mysql.exe' # thay theo máy
# Kiểm tra trước; nếu tên đã tồn tại thì xem dữ liệu, KHÔNG tạo lại/ghi đè.
& $mysql --protocol=TCP --host=127.0.0.1 --port=3306 --user=root --password --execute="SHOW DATABASES LIKE 'final_course';"
# Chỉ chạy khi đã xác nhận chưa có database cùng tên:
& $mysql --protocol=TCP --host=127.0.0.1 --port=3306 --user=root --password --execute="CREATE DATABASE final_course CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
# Mở client và nhập mật khẩu tương tác:
& $mysql --protocol=TCP --host=127.0.0.1 --port=3306 --user=root --password --default-character-set=utf8mb4 final_course
```

Trong client, dùng đường dẫn tuyệt đối theo máy, dùng dấu `/` (đường dẫn chứa khoảng trắng vẫn được lệnh `source` đọc):

```sql
source D:/duong-dan/team_16_no_1/database/schema.sql
source D:/duong-dan/team_16_no_1/database/seed.sql
source D:/duong-dan/team_16_no_1/database/verify.sql
```

Không chạy seed lần hai: khóa trùng phải gây lỗi thay vì âm thầm ghi đè. Import schema dùng DDL có implicit commit; seed có transaction DML nhưng công cụ import có thể tiếp tục sau lỗi. Vì vậy **nếu có lỗi, dừng ngay**, kiểm tra lại; không coi lần import lỗi là thành công và không chạy `--force`. Không viết hướng dẫn reset phá hủy dữ liệu tự động.

Starter [db.php](<../final-api/app/common/db.php#L12-L19>) giữ nguyên: `127.0.0.1:3306`, `final_course`, `root`, mật khẩu rỗng. Cấu hình này chỉ dùng local loopback. Nếu máy có cấu hình khác, chỉnh **cấu hình local** có kiểm soát và không commit mật khẩu; starter chưa hỗ trợ `.env`.

### T5-A02 — không chạy batch kiểm thử vào DB làm việc

Batch status0>24h đã triển khai trên [PR84](https://github.com/Nanromii/team_16_no_1/pull/84), không thay schema/seed/index/FK. Lệnh vận hành thật sẽ xóa cả user seed pending quá hạn: **không dùng final_course hoặc DB cần giữ để test**. [Harness mới](<../tests/inactive_user_cleanup_run.ps1>) tạo datadir/DB mới `final_course_t5_a02_test` trên cổng khác3306 và API-copy/ảnh riêng, từ chối thư mục đã có; không DROP/import đè DB. Suite so database/hostname/port/datadir giữa DSN và db() copy trước writer; race barrier cần PROCESS trong instance test, không cấp quyền toàn server làm việc. FK1451 rollback toàn lượt; ảnh shared users/classrooms và seed-* được giữ. [Runbook/đối soát](<../docs/inactive-user-cleanup.md>) · [matrix/checklist](<../docs/checkpoints/t5-a02-inactive-user-cleanup.md>). Không tự bật cron/Task Scheduler.

## 3. Quan hệ và trách nhiệm

```text
admins                            (tài khoản admin độc lập)
users          1 ── n transactions n ── 1 classrooms
device_types   1 ── n devices      1 ── n transactions
devices        1 ── n device_images
transactions   1 ── n transaction_images
announcements                     (chỉ tương thích API mẫu)
```

| Bảng / phần | Chủ mảng | Quy tắc chính |
|---|---|---|
| `admins`, `users` | A | Admin cấp bằng SQL; email user unique; status 0/1/2; reset_requested 0/1 |
| `classrooms` | B | Tòa A5/T3/T4/T5; không tự thêm UNIQUE tên phòng mà đề không yêu cầu |
| `device_types` | C | Mã 2 chữ in hoa unique; tên unique; max_hours 1–168, mặc định 8 |
| `devices`, `device_images` | B | Mã 6 chữ in hoa/số unique; FK loại; available_flag 0/1; thứ tự ảnh unique trong thiết bị |
| `transactions`, `transaction_images` | C ghi, B đọc lịch sử | FK người/phòng/thiết bị; thời điểm kết thúc sau bắt đầu; loại ảnh 1/2 |
| `announcements` | Bộ khung | `created_at`/`updated_at` có default để INSERT gốc hoạt động; không dùng thay bảng nghiệp vụ |

Các FK từ lịch sử tới user/phòng/thiết bị đều **RESTRICT** khi xóa; loại còn thiết bị cũng RESTRICT. Chỉ các bản ghi ảnh dùng **CASCADE** khi xóa bản ghi cha. Database không xóa tệp trên đĩa; người phụ trách upload/nghiệp vụ vẫn phải dọn tệp đúng lúc và xử lý rollback.

`open_device_id` là cột **generated kỹ thuật**, bằng `device_id` khi `returned_date IS NULL`, ngược lại NULL; UNIQUE trên cột này bảo vệ một thiết bị chỉ có một lượt đang mở, vẫn cho nhiều lượt đã trả. Không gửi/ghi cột này qua API. Ràng buộc bổ sung **không thay** transaction + `SELECT devices ... FOR UPDATE` mà C phải triển khai.

## 4. Những quyết định đã chốt cho bộ nền

1. `id int(10)` / mặc định 1 trong bảng mô tả được hiện thực thành `INT UNSIGNED AUTO_INCREMENT` bắt đầu từ 1; không đặt tất cả id mặc định là 1. Tất cả FK cùng kiểu.
2. Giữ tên trường của đặc tả. `updated`/`created` có default timestamp; riêng API mẫu dùng `created_at`/`updated_at`. Không yêu cầu client tự gửi trường audit.
3. `admins.password` giữ VARCHAR(64). Đặc tả chỉ nói “cơ chế cũ” nhưng không cung cấp thuật toán; **nhóm chọn bcrypt (`PASSWORD_BCRYPT`, 60 ký tự) + `password_verify()` cho admin demo**. Đây là quyết định mới được ghi rõ, không suy đoán SHA-256/MD5 là yêu cầu gốc. Không đổi sang `PASSWORD_DEFAULT` khi cột vẫn giới hạn 64. Đây là quyết định từ bộ nền; A02 hiện đã triển khai login/logout thật và T2 đã nghiệm thu.
4. User dùng bcrypt seed tương thích `password_verify()`; đăng ký No13 đã dùng Argon2id. No15 đổi mật khẩu trên PR77 merged tiếp tục verify bcrypt/Argon2id và ghi `PASSWORD_ARGON2ID` để giữ đủ32 ký tự Unicode >72byte; cột `users.password VARCHAR(255)` đã đủ, không migration/seed mới. Admin/reset giữ chính sách hiện có. Không lưu mật khẩu gốc vào cột DB.
5. Token kích hoạt dùng chuỗi 64 hex cho user chưa kích hoạt, rỗng sau kích hoạt theo đề; **không UNIQUE token** vì nhiều user đã kích hoạt cùng chuỗi rỗng. Có index `(activation_token, status)`.
6. Unique email/tên loại theo `utf8mb4_unicode_ci` (không phân biệt hoa/thường, collation có thể coi một số dấu là tương đương). API chuẩn hóa email/trim và kiểm tra cùng quy tắc DB; không thêm các luật unique ngoài đề.
7. Bảng phòng/thiết bị giữ VARCHAR(250) theo DB mẫu, nhưng **form/API giới hạn tên 100 ký tự**; TEXT không đồng nghĩa input không giới hạn. Mô tả/giới thiệu/ghi chú vẫn theo giới hạn 1000 ký tự của màn hình.
8. Một ảnh/đối tượng hoặc một ảnh/lần mượn–trả là BB; bảng ảnh đã có trong đặc tả để không phải đổi schema khi chọn NC. Seed chỉ dùng một ảnh mỗi loại, không triển khai NC.

## 5. Quy tắc PHP đã wired và phải giữ khi tích hợp

CHECK/FK không làm thay tất cả nghiệp vụ:

- Tiền tố `devices.code` phải khớp `device_types.code`; FK loại **không tự kiểm tra tiền tố**. B kiểm tra trước ghi; C không cho đổi mã loại khi đã có thiết bị. B/C khóa cùng hàng loại trong transaction để tránh C đổi mã ngay khi B vừa đọc tiền tố để thêm thiết bị; thứ tự khóa cụ thể ở [hợp đồng API](<../docs/api-contract.md>). Bốn ký tự cuối không bị ép chỉ là số: đặc tả cho A–Z/0–9; mã số tăng dần chỉ là gợi ý.
- **No7/T4-C01 đã merge PR43/main19a954f, không migration hoặc đổi seed:** update khóa `device_types FOR UPDATE` trước, đọc lại code và thiết bị bằng current/locking read sau khóa. B03 dùng cùng parent lock; chuyển loại khóa ID loại tăng dần trước device. Đổi code khi có thiết bị →409; UNIQUE →422 field; lock wait/deadlock →rollback/409. Chi tiết và fixture/giới hạn ở [checkpoint No7](<../docs/checkpoints/t4-c01-device-type-edit.md>), fixture ngày20/12 chỉ là protocol; endpoint B03 thật đã main qua PR55, ALL01 chạy lại final cùng endpoint C01/C03.
- C kiểm tra thời lượng chính xác theo giây `end - start <= max_hours * 3600` **tại thời điểm mượn**, không dùng số giờ bị làm tròn/truncation. Không thêm luật bắt đầu >= hiện tại mà đề không nêu. Đổi max_hours không làm lịch sử cũ thành sai.
- Thiết bị đang hỏng không được mượn/không hiển thị user; thiết bị đang mượn không được sửa/xóa; user phải hoạt động. Mỗi request user đọc lại status.
- Chỉ người mượn lấy từ session được trả; UPDATE có điều kiện `user_id` và `returned_date IS NULL`; `returned_date` do server tạo. Không thêm CHECK trả >= giờ bắt đầu dự kiến vì đề không cấm mượn có kế hoạch tương lai/trả sớm.
- Upload MIME/đuôi/dung lượng, tối thiểu một ảnh, xóa ảnh/vết tệp khi thất bại; trạng thái gửi mail/token/lock/reset; CSRF và quyền. Không dùng SQL constraint như bằng chứng các endpoint này đã hoạt động.

## 6. Dữ liệu mẫu và tài khoản

**Chỉ dùng local, không public deployment. Không gửi thư tới địa chỉ giả và không bật cron/email thật với seed.**

| Dữ liệu | Số lượng / tình huống |
|---|---|
| Admin | 2: `admin001` hoạt động, `admin_inactive` không hoạt động |
| User | 21: 01–17 hoạt động; 18 hoạt động + yêu cầu reset; 19 khóa; 20 chưa kích hoạt còn hạn; 21 chưa kích hoạt đã quá 24 giờ |
| Phòng / loại | 21 mỗi bảng; loại id 21 chưa có thiết bị để thử xóa hợp lệ |
| Thiết bị / ảnh | 24 / 24; 23 khả dụng, 1 hỏng (id 24); đủ hơn 20 thiết bị user nhìn thấy |
| Lượt mượn | 21: id 1 đang mượn chưa quá hạn; id 2 đang mượn quá hạn; 19 đã trả |
| Ảnh mượn–trả | 40: 21 ảnh mượn + 19 ảnh trả; ảnh riêng từng bản ghi |
| Bộ ảnh fixture hiện tại | 105 PNG 320×240 có icon/nhãn: 21 PH, 20 GV, 24 TB và 40 MUON/TRA; User01 giữ avatar rỗng cho fallback, User02–21 dùng GV tương ứng trong seed mới |
| Announcement | 12 để thử phân trang mặc định 5 của API mẫu |

Mật khẩu giả công khai dành riêng seed: **admin `AdminDemo123`**, **user `UserDemo123`**. Email đăng nhập user: `user01@example.invalid` … `user21@example.invalid`. Hash được tạo bằng PHP bcrypt, không phải tài khoản GitHub/thành viên hoặc bí mật thật.

Seed đủ phát triển No16 độc lập, không cần Admin devices/C01/C03: User01 có lượt mở device1, User02 có lượt mở device2 (quá hạn vẫn borrowed), User03 có lịch sử đã trả nhưng không có lượt mở. Với seed nguyên bản có 23 khả dụng = 21 free + 2 borrowed; đây là dữ liệu để đối chiếu DB, **không hardcode số lượng vào API/Vue**. C02 chỉ đọc `available_flag=1`, `returned_date IS NULL`, chủ lượt từ session; không có migration hoặc thay schema/seed. Fixture SQL tạm trong test C02 được dọn lại, không phải endpoint Mượn/Trả.

Seed chụp `@seed_now = NOW()` một lần ở UTC+7; thời gian tương đối quanh lúc import. Sau thời gian, lượt chưa quá hạn cũng có thể trở thành quá hạn; token hợp lệ có thể hết hạn. Không yêu cầu số quá hạn luôn bằng 1 sau nhiều ngày. [verify.sql](<verify.sql>) kiểm tra nhất quán seed, không phải kiểm thử nghiệp vụ endpoint.

## 7. Kiểm tra ràng buộc bằng PHP CLI

[check.php](<check.php>) chỉ chạy CLI, từ chối HTTP; yêu cầu DSN local rõ ràng và bộ seed chưa bị thay đổi. Không có test framework/phụ thuộc mới. Script kiểm tra số lượng/hash/ảnh, thử UNIQUE/FK/CHECK và một lượt đang mở, rồi rollback toàn bộ dữ liệu thử. Seed mới có **142 kiểm tra** (thêm 20 avatar GV so với 122 kiểm tra lịch sử). Cài/cập nhật ảnh local bằng [install.ps1](<fixtures/install.ps1>), không import lại seed lên DB cũ.

```powershell
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=final_course;charset=utf8mb4'
$env:NO1_TEST_USER = 'root'
# Nếu cần, nhập mật khẩu qua môi trường terminal riêng; không commit/lưu vào lệnh dùng chung.
& "$xampp\php\php.exe" database/check.php
```

Chỉ chạy trên database phát triển riêng. Các INSERT rollback vẫn có thể làm tăng bộ đếm AUTO_INCREMENT; id không cần liên tục. Script không đổi schema hoặc dữ liệu thật, không mô phỏng rằng auth/mượn–trả API đã hoàn thành.

### DB thử Tổng quan Admin — T5-C01

[Suite overview](<../tests/admin_overview_check.php>) nhận `NO1_TEST_DSN`, `NO1_TEST_USER`, `NO1_TEST_PASS` (mặc định root/rỗng cho local disposable); hai PDO phụ dùng cùng credentials. Config DB của **API copy** cũng phải trỏ cùng DB/user đó; suite đối chiếu tên DB/hostname/cổng trước ghi. [Browser fixture](<../tests/admin_overview_browser_fixture.php>) dùng config API copy, chỉ tạo/dọn tag `t5-overview-<16hex>`.

Guard vẫn chỉ cho **`final_course_t5_c01`**, từ chối server `@@port=3306`; cổng riêng43370 chỉ là ví dụ, không cố định. Cần instance/datadir mới ngoài Git, không DB chứa dữ liệu cần giữ; cổng khác3306 tự nó không chứng minh an toàn. User thử cần quyền CREATE/DROP/DDL/DML chỉ trên DB chính và `final_course_t5_c01_empty`; suite tạo DB rỗng riêng rồi dọn, không TRUNCATE seed. Mật khẩu qua môi trường riêng, không đưa vào docs/log/commit. [Tái lập và kiểm chứng user không-root/cổng khác](<../docs/checkpoints/t5-c01-admin-overview.md>). Schema/seed/index ứng dụng không đổi.

## 8. Bàn giao và thay đổi tiếp theo

A/B dùng SQL chung, không tự tạo bảng cùng tên với cấu trúc khác. Nếu cần thay đổi, cập nhật schema/tài liệu và thảo luận trong PR trước khi ghép; không sửa trực tiếp dữ liệu mẫu để che lỗi ứng dụng. Người mới clone phải import vào database riêng và kiểm tra bằng [verify.sql](<verify.sql>), sau đó cài ảnh fixture theo hướng dẫn.

## 9. C03 — writer dùng schema hiện hành

Không migration/seed/index/trigger nghiệp vụ mới. [LoanModel](<../final-api/app/model/loan.php>) ghi transactions + một transaction_images/type1 trên BB `image`, hoặc1–5rows/type1 trên C02 `images[]` đã merge; trả chỉ đổi returned_date/return_note và thêm type2 trong cùng transaction. Borrow dùng max_hours **current dưới parent lock**, không sửa lịch sử cũ; return không kiểm lại giới hạn loại. Type hint → type FOR UPDATE → device FOR UPDATE/recheck type → open-loan current read → phòng/User shared. Return device → User shared → UPDATE id+owner+NULL. [Contract khóa và conflict](<../docs/api-contract.md#11-t4-c03-40--mượn-và-trả>) áp dụng cho B sửa/xóa/chuyển loại, không phải dependency mới. UNIQUE open_device_id vẫn lớp bảo vệ bổ sung.

[Checkpoint C03](<../docs/checkpoints/t4-c03-borrow-return.md>) ghi DB/API/tệp/session riêng, hai HTTP workers thật, C01 endpoint race, B DB protocol fixture lịch sử (lúc đó chưa endpoint thật); hiện B03/History đã main, ALL01 có suite endpoint-to-endpoint riêng, rollback/cleanup, môi trường MariaDB10.4.32. Test trigger gây lỗi chỉ tồn tại tạm trong DB thử rồi DROP; không thêm vào schema hoặc triển khai app. Không import đè DB cần giữ; không reset AUTO_INCREMENT cho đẹp số liệu.


## 10. ALL01 — kiểm chứng mới và ranh giới schema (26/12/2026)

**Hiện hành T4 — 26/12/2026:** [PR #56](https://github.com/Nanromii/team_16_no_1/pull/56) đã merge main **`02ba1db`**, #41 **Closed**; CI HEAD6f03b6f và main/run51942550228 SUCCESS. Đã kiểm riêng exact-main02ba1db: **2641 HTTP/PDO +49 browser PASS**. Không còn blocked/chờ PR/merge T4. PR56 không có review mới (`reviews=[]`), không ghi giả A APPROVED. **Tại snapshot T4 ngày26/12, T5 chưa triển khai.** Tổng quan Admin sau đó đã merge PR70/main1297af4 và #60 Closed; popup mượn T5-C02 sau đó Completed qua PR71/main `8680a90`/#65 Closed; Tại snapshot này No15/NC khác chưa làm; trạng thái sau đó theo ma trận T5 ở đầu tài liệu. Không migration/seed/trigger ứng dụng/dependency mới.

**database/check.php142 PASS mới** trên schema/seed fresh `final_course` trong MariaDB10.4.32 isolated43361; DB3306 không đụng. Guard từ chối tên DB B03 đúng thiết kế, không sửa guard để chạy. Auth46/login54/upload48 mới PASS. B03 first2792 checks gồm CGI413+real borrow/DELETE hai thứ tự, nhưng copy lúc chạy chưa gồm toàn fixes A/Classroom song song, không final toàn patch. Loan outcome23 injected+owned files PASS, không real disconnect. Các kết quả final khác đã chốt theo [ma trận](<../PROGRESS.md>), không còn đang chạy.

Row locks/FK/check/generated UNIQUE không chứng minh filesystem/SMTP atomicity. COMMIT acknowledgement mất/rollback throw/false/noactive phải bảo toàn file có thể còn tham chiếu,500/đọc lại/đối soát thay vì hứa rollback. Classroom DELETE lấy avatar/history current dưới room lock, không dùng pre-lock snapshot để unlink; Loan/Device giữ parent-device order đã chốt. Test fault triggers chỉ temporary DB thử và được cleanup, không đưa schema app. Oracle MySQL/chạy máy A-B mới/crash/real disconnect chưa chứng minh; ảnh inbox mail là lịch sử, không gửi `.invalid` hoặc công bố secret.


**Sổ kết quả hiện hành:** T4 đã main qua PR56/#41 Closed và có postmerge smoke riêng. Kết quả trước merge giữ đúng lượt tại PROGRESS; không còn ghi các suite final đã đạt là đang chạy. Không suy ra review mới hoặc T5 hoàn tất.

**Frontend ALL01:** Register uncertain lock/no replay/strict response/Unicode guards đã có153/153 unit PASS, build79 modules PASS. Accounts13 browser thật đã kiểm (không final register/reset SMTP).144/152 là intermediate; Tại lượt T4 này, placeholder T5 còn nguyên; tổng quan mới theo hồ sơ T5-C01, không suy từ số test T4.

**Chốt kết quả ALL01 trước merge:** PHP62 lint, frontend153/153, build79 modules; A02101/A0390/mail71, No4230/fault42/browser36, No7644/browser34, No161248/browser39, C03427/browser28, B03final2789 có CGI413/browser49, History135/browser28 và Accounts13 đều PASS. Không cộng các lượt/intermediate; không gọi inbox21–23/12 là mail live mới26/12. Postmerge main02ba1db2641 HTTP/49 browser có nguồn riêng.

## T5-C02 — ảnh mượn phase1 và fixture thử riêng

**Completed:** PR71/main `8680a90`/#65 Closed; CI HEAD/main xanh, smoke exact-main25unit+59outcome PASS. [Chốt bằng chứng](<../docs/checkpoints/t5-c02-borrow-popup-multi-image.md#10-chốt-sau-merge--30122026>); không thay schema/seed hoặc cần import lại DB.

Schema/seed/verify không thay đổi: `transaction_images` đã có type/sort_order/FK đủ cho1–5ảnh borrow; mỗi transaction vẫn chỉ1lượt mở cho device. [LoanModel](<../final-api/app/model/loan.php>) lưu phase1 theo sort_order1..N; borrow/return response principal thêm `borrow_images`, giữ `borrow_image` ảnh đầu. History chọn một ảnh bằng subquery và count theo transaction, không JOIN toàn bộ ảnh làm nhân dòng; dashboard không JOIN ảnh. CSV chưa triển khai, không tuyên bố đã test. Không import lại seed để nhận feature.

Bộ [loan HTTP/DB](<../tests/loan_check.php>) và [fixture popup](<../tests/borrow_popup_fixture.php>) chỉ chạy trên **API copy** trỏ DB `final_course_t4_c03` ở instance không3306; source PHP phải khớp trừ private config. C02 chạy28/12 trên43372 và lượt review30/12 trên43374/MariaDB10.4.32; runtime/config/session/files/log ở ngoài Git. Snapshot suite và browser writer chạy tuần tự. Fixture popup đặt tag `t5-borrow-<16hex>`, cleanup chỉ device/transaction cùng tag và generated files không còn tham chiếu; không xóa seed/DB người khác. CLI fixture không tạo session/bypass HTTP. [Lệnh/kết quả/giới hạn](<../docs/checkpoints/t5-c02-borrow-popup-multi-image.md>).

## T5-C04 — reminded_at và protocol khóa

[Batch](<../docs/overdue-reminder.md>) dùng cột reminded_at đã có, không thêm migration/index/trigger ứng dụng. READ COMMITTED, GET_LOCK theo DB/cùng PDO; shared user → transaction rows/current recheck, metadata nonlocking, không đảo device→user của return. Marker đúng IDs trong email và `updated=updated` giữ business timestamp. SMTP+DB không atomic, journal private bắt buộc khi gửi, không retry unknown. DB test final_course_t5_c04/schema-only trên non3306; regression mail callers DB seed mới riêng, trigger fault chỉ trong fixture được dọn. [Kết quả](<../docs/checkpoints/t5-c04-overdue-reminder.md>).

## T5-A01 — No15 dùng users hiện có (PR77 merged main `1dfcb7f`)

[ProfileModel](<../final-api/app/model/profile.php>) chỉ đọc projection `{email,name,avatar,introduction}` của User `status=1`; update/đổi password khóa row `users FOR UPDATE` và kiểm lại status, không nhận ID/email/status/reset flag từ client. Tên/giới thiệu/avatar được cập nhật cùng transaction; password mới Argon2id, verify bcrypt seed/Argon2id, không đổi Admin/reset. Không schema/seed/index/migration mới và **không cần import lại DB**.

Avatar thuộc cùng namespace với phòng: chỉ dọn tên generated32hex sau commit xác nhận + refcheck **users/classrooms**, không xóa seed hoặc file của người khác; unknown COMMIT/rollback giữ file để đối soát. DB+filesystem không atomic qua crash. [Checkpoint No15](<../docs/checkpoints/t5-a01-user-profile.md>) giữ môi trường/lệnh/audit mới; không lấy test T4 thành rerun No15. No15 đã Completed qua PR77/main1dfcb7f/#59 Closed; CI HEAD/main và smoke87profile/207unit/build84 có nguồn tại checkpoint, không formal APPROVED mới.

## T5-C03 — ảnh trả phase2, không migration

C03 đã merge PR76/main703efc4, #66 Closed, mở rộng return hiện có: `image`1file hoặc `images[]`1–5, INSERT transaction_images/type2/sort_order1..N cùng conditional UPDATE own-open/giờ server+07:00. `return_images` ordered/`return_image` ảnh đầu; giữ nguyên type1 và mọi cột mượn, không max_hours lịch sử. UNIQUE/index/schema/seed/verify không đổi, **không cần import lại DB**. History/count theo transaction không JOIN nhiều ảnh; CSV chưa code/test, không tuyên bố CSV PASS.

[Matrix/reproduce C03](<../docs/checkpoints/t5-c03-return-popup-multi-image.md>): DB mới final_course_t4_c03 trên43376, API-copy source hash trừ private config, hai HTTP workers/CGI; History/No16 DB riêng.556HTTP/10CGI/70outcome/36popup trả/30popup mượn/28BB/135History/1248No16 đã PASS; snapshot suites chạy tuần tự với browser. Rollback known dọn mọi file mới, unknown giữ file để đối soát, không hứa DB+filesystem atomic qua disconnect. Sau dọn tag và2exact BB fixture:24devices/21seedloans/0triggers; không reset AUTO_INCREMENT/xóa DB người dùng. **Completed** qua PR76/main703efc4/#66Closed; CI HEAD/main SUCCESS và smoke mới29unit+70outcome+36return-popup PASS. Full HTTP/CGI phía trước là lượt trước merge.

## T5-B02 — collection ảnh khi sửa No10, PR79 đã merge main `bd66fb1`

**01/01/2027 UTC+7:** [#63/PR79](<../docs/checkpoints/t5-b02-device-multi-image-edit.md>) đã merge main `bd66fb1`; smoke exact-main mới chưa được xác minh. Dùng nguyên `device_images`/UNIQUE(device_id,sort_order), không migration/seed/verify/index/trigger ứng dụng mới, không import lại dữ liệu để nhận feature. Sau source/target parent IDs tăng dần→device lock, đọc **current** image rows/ownership/open-loan; chỉ free được sửa. `delete_image_ids[]` phải unique/owned/current, final retained+new1–10; text/delete rows/INSERT new chung transaction, validate chỉ đọc.

Retained giữ ID/sort_order/gaps; new bắt đầu MAX(sort_order) **toàn tập trước xóa dưới khóa**+1 kể cả row sẽ xóa, không max retained/count+1/renumber. Primary là row nhỏ nhất sort_order,id còn lại. BB replacement ở10ảnh vẫn10; list/options/History/loan không nhân rows/count. New file known rollback cleanup có refcheck, old sau known commit/refcheck; unknown preserve/500/đối soát/no replay, không hứa filesystem atomic. DB/API/files/session thử riêng theo [matrix/reproduction](<../docs/checkpoints/t5-b02-device-multi-image-edit.md>), không sửa guard để dùng DB làm việc; số PASS B01/T4 giữ đúng lượt; kết quả B02 và giới hạn theo checkpoint được dẫn, không suy smoke sau merge từ test trên PR.


## T5-B03 — truy vấn xuất lịch sử CSV (PR80 merged)

Không schema/seed/index/migration mới. Dùng cùng điều kiện literal LIKE/overdue và ORDER BY transaction ID DESC của History; projection13cột + subquery COUNT phase1/2 giữ1transaction/row. PDO unbuffered/generator tránh giữ toàn bộ row ở PHP/PDO; restore cursor/option sau stream. [CSV suite](<../tests/history_csv_check.php>) bắt buộc API-copy/source hashes và DB cùng DSN tên final_course_t4_b02/b03 trên instance riêng **khác3306**; fixture25transaction phải dọn/restore trong finally. [Matrix/lệnh/giới hạn](<../docs/checkpoints/t5-b03-history-csv.md>); test trên PR không phải smoke main/Completed.

## T5-ALL01 — kiểm chứng SQL/fixture từ nguồn tích hợp

[Harness](<../tests/t5_acceptance.ps1>) dùng MariaDB datadir mới ngoài Git, bind127.0.0.1:43382 (không3306), tạo mới mỗi DB trước schema/seed, không DROP/TRUNCATE hoặc import đè. API copy chỉ khác private db.php; source-hash/DB identity guards chạy trước writer. [Fixture helper](<../tests/t5_acceptance_fixture.php>) kiểm seed counts/0triggers, cleanup profile đúngemail/ID/refcheck; login audit/AUTO_INCREMENT có thể tăng, không reset để làm đẹp. [Biên bản kết quả](<../docs/checkpoints/t5-final-acceptance.md>) phân biệt lượt mới và lịch sử; không thay schema/seed/fixtures runtime hoặc suy Oracle MySQL đã kiểm.
