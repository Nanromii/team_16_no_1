# Kiểm chứng hoàn thiện toàn dự án — 26/12/2026

## 1. Nguồn, Git và cách đọc checklist

Yêu cầu chủ repo: kiểm **mọi docs/checklist toàn dự án**, phần BB thiếu phải hoàn thiện trước khi tích. Nhánh mới **`feat/project-completion-audit`** từ main **`02ba1db45db3a9a06355474058f2d1a0c0cb19a2`**, Git ban đầu sạch; [issue #57](https://github.com/Nanromii/team_16_no_1/issues/57), [PR #58](https://github.com/Nanromii/team_16_no_1/pull/58). Không prefix codex, force-push, tự merge hoặc sửa trực tiếp main.

Đã đối chiếu bảng phân công BB/NC, đặc tả No1/HTML, 37 Markdown đang track, code backend/frontend, test, issue/PR/review và CI. Không sửa nguồn requirements hoặc tài liệu các đề khác để làm đẹp trạng thái No1. Kho đề gốc ngoài Git và worktree cũ không phải docs ứng dụng cần cập nhật.

**Phát hiện:** T4 đã merge PR #56 / #41 Closed nhưng hồ sơ còn nhiều câu blocked/chưa PR và ô chức năng bỏ trống. Đồng thời No15 (2BB) và Tổng quan Admin (1BB) thật sự vẫn là placeholder: main sau T4 chỉ **24/27BB**, không phải 27/27. Hai phần đã được triển khai và kiểm thử rồi mới tích. **27/27BB code + test trên branch; 24/27BB trên main trước PR mới.**

`[x]` ở checklist chức năng nghĩa đã có code + test và ghi rõ main hay branch. **Completed/main/nộp cuối** chỉ ghi khi gate tương ứng xảy ra. Tách mục T4/T5, chuẩn bị hồ sơ/nộp cuối và kỹ thuật/xác nhận nhóm; không để việc đã xong vẫn trống nhưng cũng không giả review/approval/demo A/B/C. NC **0/8** tùy chọn giữ trống.

## 2. Ma trận BB toàn dự án

| Yêu cầu và điểm theo nguồn | Hiện thực / bằng chứng | Hiện trạng |
|---|---|---|
| A: No1 Login/Home/forgot — 3 | [A02 T2](<t2-a02-login-logout.md>), [A02 T4](<t4-a02-user-management-reset.md>); auth46/login54, forgot neutral/rate/session | main PR56; PASS |
| A: No12 users/reset email — 2 | [A02](<t4-a02-user-management-reset.md>); backend101, HTTP/2PDO, receipt reset lịch sử có ảnh đã che | main PR49/56; PASS |
| A: No13 register — 2; No14 activate — 1 | [A03](<t4-a03-register-activate.md>); backend90/CGI413/exact expiry, Accounts13 browser, receipt activation lịch sử | main PR53/56; PASS |
| A: No15 profile/password — 2 | [Profile API](<../../final-api/app/controller/my_profile.php>), [password API](<../../final-api/app/controller/change_password.php>), [model](<../../final-api/app/model/profile.php>), [Vue](<../../final-frontend/src/views/ProfileView.vue>); HTTP183/fault19/browser22/unit6 | PR58; chờ merge |
| B: No2–4 rooms — 3 | [No2](<t2-b02-classroom-search.md>), [No3](<t2-b03-classroom-create.md>), [No4](<t4-b01-classroom-edit.md>); 52/414/230 HTTP, fault42/browser36 tại ALL01 | main PR22/28/46/56; PASS |
| B: No8 search — 2; No9 create — 1; No10 edit — 1; No11 history — 1 | [Thiết bị](<t4-b03-device-create-edit.md>), [History](<t4-b02-history.md>); ALL01 final2789/CGI413/browser49, History135/browser28 | main PR50/55/56; PASS |
| C: No5–7 types — 3 | [No5](<t2-c02-device-type-search.md>), [No6](<t2-c03-device-type-create.md>), [No7](<t4-c01-device-type-edit.md>); 27/553/644 HTTP, browser34 | main PR19/20/43/56; PASS |
| C: No16 search — 2; No17 borrow — 2; No18 return — 1 | [No16](<t4-c02-user-device-search.md>), [C03](<t4-c03-borrow-return.md>); 1248/427 HTTP, 39/28 browser; 2 workers/races/ownership/history | main PR44/47/56; PASS |
| C: Tổng quan hôm nay — 1 | [Dashboard API](<../../final-api/app/controller/dashboard.php>), [SQL model](<../../final-api/app/model/dashboard.php>), [Overview](<../../final-frontend/src/components/AdminOverview.vue>); SQL counts/empty/boundary/top5/return/History, HTTP183/browser22 | PR58; chờ merge |
| **Tổng** | **A10 + B8 + C9 = 27; helper/review không cộng điểm** | **24/27 main; 27/27 code + test branch** |

NC 0/8: A cron xóa pending1; B nhiều ảnh create/edit2 + CSV1; C popup/nhiều ảnh borrow1 + popup return1 + cron mail2. Trang BB riêng và một ảnh thông thường không tự trở thành NC.

## 3. Code bổ sung và expected/actual

- **No15:** GET chính User từ session, từ chối query/body ID/email/status. Name1–50, introduction≤1000 ký tự NFC Unicode; avatar optional, MIME thật, ≤2MiB; không File thì giữ ảnh cũ. Khóa User row cùng thứ tự với Admin lock/reset/delete. Expected: DB/Header/session/F5 đúng, không sửa người khác; actual HTTP và browser PASS.
- **Đổi mật khẩu:** verify current dưới khóa, mật khẩu mới 8–32 ký tự có chữ/số, khác cũ, confirmation khớp; update hash, regenerate ID(true), rotate CSRF, sync session. Expected: login cũ403/mới200, cookie/token đổi, password được xóa sau mọi kết quả; actual HTTP/browser PASS.
- **Unicode:** bcrypt giới hạn72 byte nhưng đề cho32 Unicode có thể128 byte. User hash mới ở register/reset/profile dùng Argon2id; `password_verify()` vẫn đọc bcrypt cũ; Admin bcrypt/schema giữ nguyên. HTTP đổi/login mật khẩu32 Unicode và phân biệt phần cuối PASS; A02/A03 hồi quy101/90 PASS. Không truncate hoặc giảm giới hạn đề.
- **Dashboard:** Admin GET, repeatable-read snapshot; SQL UTC+7 và chung `as_of` cho counts/top5 kể cả qua giây/ngày. Available flag1/broken0, borrowed chưa trả, overdue end<as_of, today theo created. Expected: counts SQL độc lập, top5 oldest, đúng NOW chưa quá hạn, returned không còn open, empty/mobile/F5/link History; actual PASS.
- **Lifecycle/file:** 403 xóa protected data/File/password; busy/revision/dispose chống double-click và phản hồi cũ. Unknown network/500/malformed response khóa writer đến GET reconcile, không tự POST lại. Unknown COMMIT/rollback giữ file; rollback được xác nhận mới dọn file mới; ảnh cũ dọn sau commit/refcheck, seed/shared giữ nguyên. Validation lỗi nhưng rollback chưa xác định phải500, không giả retry-safe422. Fault19 là injection, không physical disconnect.

## 4. Kiểm thử mới thực chạy

PHP **8.6.0**, Node **26.14.0**, Vue **3.5.47**, Vite **8.4.1**, MariaDB **10.4.32** test instance43361. DB `final_course_project_bb` tạo mới từ schema/seed; API/files/session/log riêng, không đụng DB3306. Browser dùng external Playwright + Chrome thật, không thêm dependency ứng dụng.

| Suite/lệnh | Actual / phạm vi |
|---|---|
| PHP `-n -l` toàn app/tests/database | **71 files PASS** |
| `node --test final-frontend/tests/*.test.js` | **159/159 PASS**, gồm6 profile state tests, không skip |
| `npm --prefix final-frontend run build` | **82 modules PASS** |
| `php tests/project_completion_check.php <apiCopy>` trên Apache/PHP8.6 CGI | **183 HTTP/PDO checks PASS**, gồm request12MiB+1 trả413 JSON chuẩn; lượt180 trước khi bật optional413 không cộng vào183 |
| `php tests/profile_outcome_check.php` | **19 PASS** deterministic PDO/validation; không physical network disconnect |
| `node final-frontend/tests/project-completion.browser.mjs` | **22 PASS** real Vue/PHP/DB; unknown transport/403 injection ghi riêng; fixture cleanup đúng ID |
| Header/Home browser hồi quy | **39 PASS** real PHP/DB + injected failure/race; assert profile placeholder cũ đổi thành hai form thật, không skip guard |
| A02/A03 PHP trên API copy mới | **101/90 PASS** HTTP, 2PDO, CGI413, injected mail; không live inbox mới |
| Auth/login/mail/upload | **46/54/71/48 PASS** mới; mail test double + TCP loopback, không Internet |
| Current B03 source-hashed toàn app | **2639 PASS** HTTP/PDO (rerun source sau review cuối; lượt trước2640), real endpoint races/create→borrow→return→history/snapshot cleanup; optional413 không bật trong lượt B03 này |
| Docs UTF-8/local targets/heading fragments | **39 Markdown, 931 local targets, 19 heading fragments, 0 missing** tại lượt kiểm cuối, không đếm trùng hai tài liệu mới sau khi đã track |

Không có npm lint/typecheck script trong repository JS; không giả đã chạy. CI chỉ PHP lint/Frontend build, không thay thế test nghiệp vụ. Số B03 phụ thuộc vòng pump/barrier, không cộng các lượt thành AC hoặc tỷ lệ BB.

## 5. Smoke riêng exact-main sau PR56 merge

PR56 merged26/12 lúc18:40:57 UTC+7, main **02ba1db**; #41 Closed; CI main run51942550228 SUCCESS. Dùng git archive, API copy riêng có mọi PHP source hash khớp trừ private db.php. Frontend archive cài npm ci bằng đúng Node26.14, Vue/API cùng exact-main, không dùng current branch thay bằng chứng postmerge.

- [Suite tích hợp thiết bị](<../../tests/device_create_edit_check.php>): **2641 HTTP/PDO checks PASS**, gồm endpoint concurrency và create/borrow/return/history. Optional413 không bật; CGI413 có bằng chứng ALL01 trước merge, không nhận là đã chạy mới trên main.
- Browser No9/No10 **49 PASS** exact-main02ba1db: Unicode/ảnh/stale/dispose/session/CSRF, transport injections có nhãn. Npm ci và Vue5173 phục vụ source archive đã xác minh.
- Không cộng2641 với2640/2789. Không nhận test main cũ1f70f5e là test sau PR56.

## 6. Hồ sơ/checklist và giới hạn

- [x] Đối chiếu37 Markdown ban đầu,48 ô trống, ma trận50 AC T4 và27 BB toàn dự án; nguồn requirements giữ nguyên.
- [x] Đồng bộ34/37 tài liệu cũ; giữ2 requirements và fixture guide đã đúng. Thêm [báo cáo cuối/đóng góp](<../final-report.md>) và checkpoint này, tổng39 Markdown.
- [x] Cập nhật README/PROGRESS/DB/setup/API/auth/shell/upload/mail/client/handoff và mọi checkpoint T2/T4; lịch sử giữ ngày/SHA, không gọi pending cũ là hiện trạng.
- [x] Chức năng đã code/test được tích; tách gate merge/nộp cuối. Chốt PR56/#41/CI và smoke exact-main thật, không giả review mới.
- [x] Không sửa schema/seed/requirements/starterDB/API/CI/protection/lockfile, không thêm NC chưa làm, secret hoặc runtime artifact.
- [ ] Review PR58 đúng người, CI HEAD cuối, merge/smoke main mới và nhóm xác nhận nghiệm thu/nộp cuối. Không tự merge/close hoặc nhận giảng viên đã chấm.

**Giới hạn/owner:** A phụ trách SMTP/inbox mới nếu cần (chưa có recipient mới được ủy quyền); B/C phụ trách Oracle MySQL, physical disconnect/OS crash và operational cleanup; A/B/C phụ trách review/demo/nghiệm thu cuối. SQL + SMTP + filesystem không nguyên tử qua OS crash; không thêm outbox/schema/cron ngoài phạm vi. Inbox21–23/12 có ảnh đã che/đối chiếu là lịch sử, không gửi live mới26/12. Các giới hạn này không là lý do giữ mọi BB đã làm vẫn “Chưa bắt đầu”, cũng không cho phép claim chưa đo.

## 7. Sai lệch test harness đã xử lý

API-copy guard từ chối source root trùng archive: tạo copy riêng rồi chạy lại PASS. Đường dẫn Node sai được dừng và cài lại bằng26.14. Fixture array và expected login status sửa theo contract thực, không sửa ứng dụng để né test. Parser heading xử lý CRLF rồi kiểm lại toàn bộ links.

Current B03 lượt đầu timeout tại PROCESSLIST barrier khi máy bận; **không nhận PASS**. Chạy lại tuần tự đạt2640 với cùng code/assertions/timeout, không skip hoặc tăng timeout. Logs failed được giữ private; không đưa cookie/secret/artifact vào Git.

Endpoint No15 giữ tên `my_profile.php` đã dự kiến trong contract gốc, không thêm alias trùng. Sau review cuối đã kiểm CGI JSON413 và profile fault19; dashboard dùng một `as_of` để không lệch counts/top5 qua giây/ngày.
