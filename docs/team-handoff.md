# Bàn giao nhóm và điểm tích hợp A/B/C

## 1. Trạng thái hiện tại — 20/12/2026 (UTC+7)

Đối chiếu `main` tại `c7f3d7f` sau [PR #29](https://github.com/Nanromii/team_16_no_1/pull/29): **9/9 Issue cá nhân T2 đã tested/merged/Closed**. [Ma trận gate và kiểm thử chạy lại](<checkpoints/t2-readiness-audit.md>) là hồ sơ chi tiết; [PROGRESS](<../PROGRESS.md>) là checklist chính.

| Mảng | Đã bàn giao trên main | Bằng chứng / điểm dùng chung |
|---|---|---|
| A01 #4 | Session, quyền server, CSRF | [Auth](<auth-integration.md>), [checkpoint](<checkpoints/t2-a01-auth-session.md>) |
| A02 #5 | Login/logout Admin–User thật, đổi phiên/token | [Checkpoint A02](<checkpoints/t2-a02-login-logout.md>) |
| A03 #6 | Header/avatar/menu, hai Home, route guard/lỗi phiên | [Điểm tích hợp shell](<home-shell-integration.md>), [checkpoint A03](<checkpoints/t2-a03-header-home.md>) |
| B01 #7 | Validate/lưu/dọn một ảnh | [Upload](<upload-integration.md>), [checkpoint](<checkpoints/t2-b01-image-upload.md>) |
| B02 #8 | No2 GET/DELETE, tìm/phân trang/ràng buộc phòng | [Checkpoint B02](<checkpoints/t2-b02-classroom-search.md>) |
| B03 #9 | No3 POST validate/create, ba bước/ảnh/rollback | [Checkpoint B03](<checkpoints/t2-b03-classroom-create.md>); A03 tách [ClassroomCreateView](<../final-frontend/src/views/ClassroomCreateView.vue>) khỏi App, giữ nghiệp vụ |
| C01 #10 | Fetch/cookie/CSRF/JSON/FormData/lỗi | [Client](<api-client.md>), [checkpoint](<checkpoints/t2-c01-api-client.md>) |
| C02 #11 | No5 GET/DELETE/options/count | [Checkpoint C02](<checkpoints/t2-c02-device-type-search.md>); B dùng options, không tạo API danh mục trùng |
| C03 #12 | No6 POST validate/create, code/name unique, 1–168 giờ | [Checkpoint C03](<checkpoints/t2-c03-device-type-create.md>) |

**ALL01 #13 Ready** sau khi đối chiếu đủ checklist/test/merge/Closed của chín tiên quyết. Đây là **công việc thứ 10 của T2**, không phải GitHub #10 (API client đã hoàn thành). Chưa tạo `test/t2-integration` hoặc coi lần audit này là nghiệm thu chung. Chưa có xác nhận ba máy và bằng chứng gửi bài; không ghi Completed/nộp toàn T2.

**Chưa triển khai:** sửa phòng/loại, quản lý thiết bị/user/lịch sử, email/đăng ký/kích hoạt/reset/profile/mượn–trả và dashboard T4/T5; NC chỉ sau BB. Profile/tổng quan trong shell là placeholder không API/KPI giả.

## 2. Mỗi thành viên làm một lần

1. Fetch/pull `main` và dùng đúng PHP **8.6.0**, Node **26.14.0**, Vue theo lockfile; xem [môi trường](<development-setup.md>). Không hạ version/đổi lockfile để né runtime.
2. Tạo database local **riêng/rỗng**, nạp [schema → seed → verify](<../database/README.md>), [cài ảnh fixture](<../database/fixtures/README.md>); không import lên dữ liệu cần giữ.
3. Chạy Vue/PHP cùng host `127.0.0.1`, Vue 5173; vào `#/login` bằng tài khoản demo local. Login đã có, **không cần fixture cookie/phiên CLI để demo**. API mẫu có thể smoke nhưng không thay nghiệm thu nghiệp vụ.
4. No3 cần `fileinfo` + `intl`; HTTP harness cần `curl`. Kiểm tra upload quá `post_max_size` trên SAPI phù hợp: Apache riêng + PHP 8.6 CGI trả JSON 413; built-in có giới hạn HTML 413 đã biết. Không sửa XAMPP/server của người khác.
5. Đọc [API contract](<api-contract.md>) và [phân công gốc](<requirements/assigne_list.md>); báo thay đổi phá tương thích trước khi ghép.
6. Ghi kết quả runtime/DB/SQL/fixture/PHP/Vue thực tế **theo từng người** tại ALL01, không suy từ kết quả trên máy chuẩn bị. Không chia sẻ mật khẩu/token/SMTP qua source.

## 3. Việc tiếp theo — T2-ALL01 #13

Điều kiện bắt đầu đã đủ: [bảng gate](<checkpoints/t2-readiness-audit.md>) chỉ rõ chín PR đã merge, Issue Closed, test và checklist hoàn tất. Gỡ `blocked` không phải hoàn thành ALL01. C điều phối đúng nhánh `test/t2-integration` **sau gate**, A/B cung cấp bằng chứng và sửa đúng mảng; không ghi đè công việc nhau.

| Người | Công việc nghiệm thu kế tiếp | Bằng chứng cần bổ sung |
|---|---|---|
| A — Tuấn | Xác nhận máy A, phối hợp demo/review phần C, kiểm tra quyền/session/lỗi | Runtime + DB local; login/status/CSRF/Header trên bản main đã tích hợp |
| B — Hằng | Xác nhận máy B, review A, demo No2/No3 và ảnh/rollback | Bộ lọc/phân trang/Cancel/409, ba bước/ảnh/draft; không triển khai T4 thay nghiệm thu |
| C — Nam | Xác nhận máy C, điều phối PR ALL01, review B, demo No5/No6/options | Kịch bản tích hợp, hồi quy, hồ sơ và CI; xử lý lưu ý C02 tại dưới |
| A/B/C | Nghiệm thu chung, review chéo và gửi hồ sơ | Bằng chứng gửi repository public + nhánh main cho giảng viên; công cụ không tự liên hệ thay nhóm |

**Follow-up C02 trong PR audit:** góp ý PR #20 về refresh CSRF/focus đã được xử lý: `Tải lại danh sách` xác minh session/CSRF qua lifecycle chung trước GET, hai focus null-safe; không retry DELETE. [Regression mới](<../final-frontend/tests/device-type-session.browser.mjs>) **6/6 đạt** với login thật, rotate token ngoài SPA, 403 → reload thủ công → xác nhận xóa mới. Chỉ coi fix vào main sau PR audit merge; [kết quả/gate](<checkpoints/t2-readiness-audit.md>) phân biệt với nghiệm thu chung.

## 4. Chủ sở hữu và quy tắc tích hợp

| Phần | Người chính | Quy tắc |
|---|---|---|
| PHP starter DB/JSON/CORS/sample | Bộ giảng viên | Không viết lại helper gốc để hợp thức hóa một màn hình. B03 đã **bổ sung** hàm validate phòng trong [controller common](<../final-api/app/controller/common.php>); không còn khẳng định cả 5 file nguyên hash 07/12. Các hàm mẫu và bốn file gốc còn lại giữ nguyên; baseline trong scaffold là lịch sử. |
| [Auth/session/CSRF](<auth-integration.md>) | A | B/C gọi quyền server; app dùng [authSession](<../final-frontend/src/services/authSession.js>) để tuần tự hóa refresh/login/logout, không lưu token/password vào browser storage |
| [Header/Home](<home-shell-integration.md>) | A | No2/No3/No5/No6 dưới shell; T5 C chỉ gắn tổng quan khi đến mốc |
| [Upload](<upload-integration.md>) | B | Preset avatar/device/borrow; controller lo quyền/transaction/rollback |
| [API client](<api-client.md>) | C | Singleton chung, không wrapper/helper trùng, không retry request ghi |
| SQL/thay đổi cấu trúc | C quản lý tích hợp | A/B chịu trách nhiệm phần mình; thay đổi phải có PR/tài liệu trước |
| Mail nghiệp vụ | A | T4; batch NC của C chỉ dùng lại sau khi chọn NC |

## 5. PR, checklist và tài liệu

- Một task/nhánh nhỏ, commit Conventional Commits, không tiền tố công cụ. PR nêu phạm vi, test thực tế/giới hạn, case lỗi/quyền và bằng chứng đã che bí mật.
- `PHP lint`/`Frontend build` xanh là điều kiện kỹ thuật, không thay test nghiệp vụ/review. B review A, C review B, A review C; approval không bắt buộc. Không tự nhận approval khi chỉ có COMMENTED hoặc phản hồi xử lý review.
- Completed chỉ sau checklist/test/merge main/Closed. Mục có cả T2/T4/T5 không được tích toàn bộ vì mới xong T2. Hạng mục gửi bài/ba máy cần bằng chứng thật.
- **README mục Tài liệu dự án chỉ chứa tài liệu chính lâu dài** (thiết lập, database, contract, bàn giao, yêu cầu, phân công, tham khảo, tiến độ). Audit/test/checkpoint/ảnh/ghi nhận PR đặt trong [hồ sơ checkpoint](<checkpoints/t2-readiness-audit.md>) và liên kết qua PROGRESS/tài liệu mảng, không thêm vào bảng chính ở các giai đoạn sau.
- Không commit output build/dependency/upload thật/secret/dump thật. Không thêm framework/ORM/router/CI/deploy/SMTP/NC để hoàn tất T2.
