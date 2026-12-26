# Bàn giao nhóm và điểm tích hợp A/B/C

## 1. Trạng thái hiện hành toàn dự án — 26/12/2026

- **T2:** PR #31, main `bde2f62`, #13 Closed; 64 bước demo và xác nhận chủ repo cho A/B/C. Không nhận là đã chạy lại trên ba máy.
- **T4:** chín PR cá nhân đã vào main; [PR #56](https://github.com/Nanromii/team_16_no_1/pull/56) merged `02ba1db` lúc 18:40:57 UTC+7, #41 Closed. CI HEAD `6f03b6f` và main `02ba1db` / run `51942550228` SUCCESS. Không giữ trạng thái blocked/chưa PR. PR #56 không có review mới, không ghi giả A APPROVED.
- Audit toàn dự án phát hiện **24/27 BB** trên main sau T4: No15 (2 điểm) và Tổng quan Admin (1 điểm) vẫn là placeholder. Hai phần đã được triển khai và kiểm thử tại `feat/project-completion-audit` / [#57](https://github.com/Nanromii/team_16_no_1/issues/57): **27/27 BB trên branch**, chờ PR mới merge; NC **0/8**. Không sửa nguồn phân công để gọi T4 là 27 điểm.
- [PROGRESS](<../PROGRESS.md>) là checklist hiện hành; [kiểm chứng toàn dự án](<checkpoints/project-completion.md>) ghi lệnh, expected/actual và phạm vi; [báo cáo và đóng góp](<final-report.md>) dẫn đúng actor/PR, không gán code mới cho A tự viết.

## 2. Mảng đã bàn giao

| Mảng | Hiện thực | Hồ sơ |
|---|---|---|
| A / T2 | Auth, session, CSRF, login/logout, Header, menu, guard | [Auth](<auth-integration.md>), [shell](<home-shell-integration.md>) |
| A / T4 | Mail, forgot/reset, users, register/activate | [Mail](<mail-integration.md>), [A02](<checkpoints/t4-a02-user-management-reset.md>), [A03](<checkpoints/t4-a03-register-activate.md>) |
| A / No15 mới | `my_profile.php`, `change_password.php`, ProfileModel/Vue, chính User từ session | [API](<api-contract.md>), [checkpoint](<checkpoints/project-completion.md>) |
| B | Phòng list/create/edit/delete; thiết bị CRUD/ảnh; History | [No4](<checkpoints/t4-b01-classroom-edit.md>), [No9/10](<checkpoints/t4-b03-device-create-edit.md>), [History](<checkpoints/t4-b02-history.md>) |
| C | Type CRUD/options, User search, borrow/return; dashboard mới | [C03](<checkpoints/t4-c03-borrow-return.md>), [checkpoint mới](<checkpoints/project-completion.md>) |
| Chung | Schema, seed, 105 ảnh fixture, API client, upload | [DB](<../database/README.md>), [client](<api-client.md>), [upload](<upload-integration.md>) |

## 3. Giao thức dữ liệu/khóa phải giữ

- **Type writer:** parent `device_types FOR UPDATE` → current children/unique/update. Device create/transfer: khóa source/target type IDs tăng dần → device/current type/free/prefix. Không lấy count/prefix từ snapshot trước khi chờ khóa.
- **Device DELETE:** device → current history; có bất kỳ lịch sử nào trả 409. Commit rồi cleanup có refcheck; 202 pending không cho replay. **Borrow:** type hint → parent → device/recheck → open loan → current max seconds → room/User shared → transaction + image → commit.
- **Return:** own-open hint → device → User shared → conditional UPDATE id + owner + NULL → phase2. Giữ ảnh mượn, `returned_date` do server UTC+7. Trả 404 chung cho other/missing/already để bảo vệ riêng tư.
- **Room update/delete:** khóa room; DELETE đọc avatar/history sau khóa. **Profile/password/lock/reset/delete:** cùng khóa User row; không nhận user ID/email/status từ client để sửa hồ sơ.
- **Dashboard:** read-only repeatable-read snapshot; dùng cùng `as_of` UTC+7 cho counts và top5. History `overdue=1` đọc DB thật. Không tự thêm chart/cron/NC.

## 4. File, mật khẩu và vòng đời frontend

[Helper upload](<upload-integration.md>) chỉ save/remove basename an toàn. Transaction owner chỉ cleanup file mới khi rollback được xác nhận; unknown COMMIT giữ file và log để đối soát. Ảnh cũ chỉ dọn sau commit/refcheck; seed/shared không xóa. Cleanup lỗi sau commit không được báo DB rollback. Không cam kết DB + filesystem nguyên tử qua OS crash.

User password mới dùng `user_hash_password()` / Argon2id để không cắt ở 72 byte bcrypt trong khi đề cho 32 ký tự Unicode. `password_verify()` đọc được bcrypt của seed/user cũ; Admin bcrypt trong cột 64 giữ nguyên. PHP8.6 cần hỗ trợ Argon2id; kiểm runtime theo [setup](<development-setup.md>). Không migration hoặc giảm giới hạn của đề.

SMTP `DATA 250` là acceptance; `QUIT` best-effort, không gửi lại. DB + SMTP không nguyên tử; kết quả sau mail chưa xác định phải đối soát. Inbox ngày 21–23/12 là bằng chứng lịch sử có ảnh; không gửi live mới ngày 26/12 và không gọi socket test là inbox.

Vue dùng singleton [client](<../final-frontend/src/services/api.js>) / [session](<../final-frontend/src/services/authSession.js>), không JWT hoặc lưu token/password trong browser storage. Đặt busy trước await, dùng revision/identity/dispose chống phản hồi cũ. 403 xóa protected data, 422 giữ draft, unknown writer khóa replay. No15 xóa mật khẩu sau mọi kết quả; thành công sync session/Header. GET reconcile không tự gửi POST. Preferences No16/History không lưu row/File/token; deep-link `#/history?overdue=1` áp bộ lọc trước lần tải đầu.

## 5. PR, checklist và tài liệu

- Nhánh mới từ main `02ba1db`, Conventional Commits, PR về main; không prefix codex, force-push, auto-merge hoặc bypass.
- Review **B→A, C→B, A→C**; PR mới do C tạo nên yêu cầu A. Formal approval không bắt buộc nhưng không giả review đã diễn ra. Required **PHP lint / Frontend build** phải xanh trên HEAD cuối; không thay test nghiệp vụ.
- `[x]` trong checklist chức năng nghĩa đã có code + test và ghi rõ main hay branch. **Completed/main/nộp cuối** chỉ ghi sau gate tương ứng. Tách review/nộp cuối khỏi BB thực hiện để việc đã xong không còn bị bỏ trống. NC 0/8 giữ trống đúng nguồn.
- Giảng viên chấm GitHub public/main, không thêm gate email nộp riêng. Hạn kế hoạch T5 10/01/2027, vấn đáp 14/01/2027; giờ/phòng theo thông báo giảng viên.
- Không commit secret/config/runtime/log/dump/node_modules/dist/upload thật. Test ghi chạy DB/API/files/session riêng; snapshot suite và browser writer chạy tuần tự. Không đụng DB3306 hoặc server người khác.
