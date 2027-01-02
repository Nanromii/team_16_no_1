# T5-SH01 — Popup xem ảnh lớn và tích hợp

## 1. Trạng thái và phạm vi

**In Progress — review/bổ sung02/01/2027 UTC+7**, [issue #68](https://github.com/Nanromii/team_16_no_1/issues/68), [PR #83](https://github.com/Nanromii/team_16_no_1/pull/83), đúng nhánh `feat/t5-sh01-image-viewer`. B khởi tạo `86193ec`, merge main `2437b0f` tại `fa470ae`; C/Nanromii review theo yêu cầu chủ repo, không review thay A/B hoặc giả APPROVED. Fix/test source **`6a7f09e`**, không backend/schema/seed/helper/lockfile/runtime/CI/protection mới. Tiên quyết #41/#59/#60 Closed/merged đã đối chiếu; body Blocked/chưa branch của issue68 là metadata cũ được cập nhật trong lượt này.

NC chung **không cộng điểm riêng**, không chặn BB/#69. Chưa merge/main smoke/#68Closed/Completed; final CI chỉ xác nhận tại đúng HEAD sau push, không lấy CI fa470ae thay HEAD mới.

## 2. Review tách riêng và xử lý

| Nhận xét công khai | Vị trí / thay đổi | Xác minh |
|---|---|---|
| [P1 session](https://github.com/Nanromii/team_16_no_1/pull/83#issuecomment-8308056103) | [ImageViewer](<../../final-frontend/src/components/ImageViewer.vue>): watch authenticated/role/account.id/logged_in_at; hash/src/unmount invalidate pending open; gỡ src ảnh lớn ngay khi đóng | Browser same-route account/role/guest injection + logout PHP thật + pending nextTick |
| [P1 nested lifecycle](https://github.com/Nanromii/team_16_no_1/pull/83#issuecomment-8308056732) | [Scroll lease](<../../final-frontend/src/utils/dialogScrollLock.js>) dùng chung [AppDialog](<../../final-frontend/src/components/AppDialog.vue>), release idempotent theo ownership; focus sau teardown, bỏ trigger đã gỡ/parent đóng | 3 unit mới, browser real nested/route dispose và isolated parent-first |
| [P2 coverage](https://github.com/Nanromii/team_16_no_1/pull/83#issuecomment-8308057275) | [Browser matrix](<../../final-frontend/tests/image-viewer.browser.mjs>), [test-only SFC page](<../../final-frontend/tests/fixtures/image-viewer.html>), [harness phase viewer](<../../tests/t5_acceptance.ps1>) | 114 checks mới, real API/PNG/blob và labelled injection; regression riêng phía dưới |
| [P2 docs/checklist](https://github.com/Nanromii/team_16_no_1/pull/83#issuecomment-8308058168) | PR body/Closes #68, issue status/checklist, README/PROGRESS/guide/DB/handoff/report/contributions/acceptance/checkpoint | Không rewrite requirements hoặc số/snapshot lịch sử; merge/Closed giữ trống |

Review đã submit **COMMENTED** tại fa470ae. Follow-up sửa theo review không có nghĩa reviewer khác đã approve.

## 3. Wiring và hợp đồng

| Nhóm màn | Nguồn tích hợp | Ảnh |
|---|---|---|
| Phòng học No2/3/4 | [ClassroomAvatar](<../../final-frontend/src/components/ClassroomAvatar.vue>), create/edit views | Avatar basename hoặc preview blob, form/confirm |
| Thiết bị Admin No8/9/10 | [DeviceImage](<../../final-frontend/src/components/DeviceImage.vue>), create/edit views | Thumbnail/ảnh giữ lại/preview từng file, đúng order; không carousel |
| History No11 | [HistoryListView](<../../final-frontend/src/views/HistoryListView.vue>) qua DeviceImage | `borrow_image` phase1, `return_image` phase2; không nhân row/count |
| User/avatar | [UserAvatar](<../../final-frontend/src/components/UserAvatar.vue>), [AppHeader](<../../final-frontend/src/components/AppHeader.vue>), [No15](<../../final-frontend/src/views/UserProfileView.vue>) | Ảnh gốc từ helper backend origin/basename; preview File do form sở hữu |
| No16/17/18 | [UserDeviceListView](<../../final-frontend/src/views/UserDeviceListView.vue>), [LoanActionView](<../../final-frontend/src/views/LoanActionView.vue>) | Thumbnail, device.images, ordered borrow_images và File previews; popup NC và route BB cùng wrapper |

Component nhận `src/alt/title` từ caller tin cậy, **không nhận trực tiếp URL/query người dùng**. Wrapper dùng regex basename/preset và helper hiện hành, preview dùng objectURL do form tạo/revoke. Viewer không tự tải detail ngoài quyền, không ghi/upload/xóa, không revoke File còn dùng cho draft. Static `/web/...` hiện hành không phải authenticated image-stream endpoint; đóng/gỡ state DOM không biến URL static thành private access control. Không sửa CORS starter để né giới hạn server cũ.

Native dialog/Teleport có Đóng/×/backdrop/Escape, focus trap hai chiều, return focus, loading/error; auth identity/hash/src/dispose đóng viewer. Scroll lease giữ parent lock khi child đóng và khôi phục overflow gốc sau lease cuối bất kể thứ tự teardown. Không thay busy/unknown/reconcile của mượn/trả.

## 4. Ma trận expected/actual mới

Runtime **PHP8.6.0 / Node26.14.0 / Vue3.5.47 / Vite8.4.1 / MariaDB10.4.32 / Chromium1234**, DB loopback43383, API Apache/PHP CGI8000, Vue5173. Datadir/API-copy/files/session/ini/log ngoài Git, source API hash guard, DB tên allowlist; không DB3306 hoặc dữ liệu làm việc. Snapshot/writer/browser chạy tuần tự.

| Kiểm tra | Expected | Actual run3 |
|---|---|---|
| Phòng / Admin devices / User avatars | Ảnh PNG API decode thật, cùng src ảnh gốc, không đổi URL/POST/row count | PASS từng nhóm |
| No3/No9/No10 | Preview blob/ảnh giữ lại đúng file, không tự upload | PASS No3 preview, No9 ảnh thứ2, No10 stored |
| Header / No15 / No16 | Ảnh thật đúng màn, không đổi route | PASS từng nhóm |
| No17 nested | Ảnh thiết bị + preview thứ2; close giữ parent/note/2Files/scroll lock | PASS, sau đó real borrow2ảnh |
| No18 nested / History | Ảnh lúc mượn thứ2 đúng; return preview; real return; History đúng phase1/phase2 | PASS Vue→PHP→DB→PNG |
| Close/×, Escape, backdrop | Đóng child, không POST, trả focus trigger | PASS qua các mode; Đóng và × cùng một nút có label |
| Tab/ShiftTab / mobile | Focus trong viewer, 375px không tràn ngang | PASS; [ảnh đã nhìn](<assets/t5-sh01/viewer-nested-mobile.png>) |
| Route dispose / logout | Parent+child biến mất, scroll không bị hidden, Header ảnh lớn được dọn | PASS route thật + logout PHP thật trước hash change |
| Same-route identity | Account/role/guest đổi nhưng src giữ nguyên phải dọn viewer | PASS isolated real SFC với **session injection**, không nhận là PHP authorization test |
| Loading/error / late open | Hiện status rồi load,404 hiện alert, src đổi khi nextTick không reopen | PASS **delay/404/src injection** |
| Parent-first dispose | Khôi phục overflow sau lease cuối, focus không vào trigger đã gỡ | PASS isolated SFC + unit cả hai thứ tự |
| Browser runtime | Không pageerror | PASS, tổng **114 checks** |

Các count114 là checks browser, không điểm hoặc114AC độc lập. Suite không coi mọi tổ hợp ảnh/form/role đều exhaustive; register preview ngoài các màn liệt kê issue68 không được bổ sung ngoài phạm vi.

## 5. Kết quả, lỗi đã gặp và cleanup

- Unit frontend **223/223 PASS**,0skip, bao gồm3scroll/focus tests mới; production build **88modules PASS**.
- PHP lint toàn tracked API/tests/DB **80files PASS**; PowerShell harness parse PASS. Không có npm lint/typecheck script để nhận đã chạy.
- Browser viewer **114 PASS**, exit0 trên fresh run3; fixture tagged loan/device/files đã dọn, **seed counts +105hash +0trigger PASS**, owned Apache/Vite/DB dừng trong finally.
- Run1 đi hết97real-wiring checks nhưng isolated HTML intercepted không qua Vite module transform nên dừng, **không full PASS**. Chuyển test-only HTML sang Vite transform, import Vue đúng module SFC.
- Run2 đi tới109checks nhưng delayed thumbnail không kích thước nên trigger không visible; sửa fixture width/height80×60 (không sửa ứng dụng để né test), run3 đạt114. Logs thất bại giữ ngoài Git, không cộng thành checks cuối.
- Hồi quy mới `-Phase loans` trên source6a7f09e: **556 HTTP/DB/upload/races +10 actual CGI +30 borrow-popup +36 return-popup +28 BB-route browser PASS**,5suites/exit0. Tagged popup và BB fixture đã dọn, **seed counts/105hash/0trigger PASS**; không còn listener43383/43384/8000/8001/18000/18080/5173 sau finally. Lệnh loans đầu bị guard từ chối vì viewer còn sở hữu8000; không đụng service hoặc bỏ guard, chạy lại tuần tự sau viewer cleanup, không nhận lần guard fail là PASS.
- Validator toàn repo: **52Markdown/1471localtargets/155fragments/0errors**, `git diff --check` PASS trước docs closeout; kết quả cuối đọc lại sau commit. Không dùng link validation làm bằng chứng nghiệp vụ hoặc network links.
- Giới hạn cũ fa470ae: preview-only smoke và static8000 ORB/CORS là lịch sử; run3 CGI riêng đã decode PNG thật, không gọi lịch sử đó là API PASS.

## 6. Tái lập

Runtime binaries và browser dependencies cài ngoài repo. Thay placeholder bằng path thực, không sửa PATH/XAMPP toàn máy:

```powershell
$env:PATH = '<node26.14-directory>;' + $env:PATH
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
./tests/t5_acceptance.ps1 -Php '<php8.6/php.exe>' `
  -NodeDirectory '<node26.14-directory>' -MariaDbBin '<mariadb/bin>' `
  -ApacheRoot '<apache-root>' -PlaywrightModule '<playwright/index.mjs>' `
  -Chrome '<chromium/chrome.exe>' -DatabasePort 43383 -Phase viewer
# Chạy tuần tự, datadir mới và mọi cổng đã được giải phóng:
./tests/t5_acceptance.ps1 -Php '<php8.6/php.exe>' `
  -NodeDirectory '<node26.14-directory>' -MariaDbBin '<mariadb/bin>' `
  -ApacheRoot '<apache-root>' -PlaywrightModule '<playwright/index.mjs>' `
  -Chrome '<chromium/chrome.exe>' -DatabasePort 43384 -Phase loans
node tests/docs_check.mjs
git diff --check
```

## 7. Checklist và gate

- [x] Đối chiếu #68/PR83, giữ NC0điểm/B điều phối và vòng review, không đổi requirements.
- [x] Shared viewer/wiring + close/keyboard/focus/mobile/loading/error.
- [x] Safe caller URLs, auth identity/hash/src/unmount invalidate, nested lifecycle giữ draft và không kẹt scroll.
- [x] Real local/API/blob browser matrix + labelled lifecycle/fault probes + fixture cleanup.
- [x] Docs/contracts/handoff/checklist toàn dự án có hiện trạng branch PR83, không còn mô tả viewer hiện hành chưa triển khai.
- [ ] Required PHP lint/Frontend build SUCCESS đúng final HEAD sau commit/push; ghi link run thực ở PR/issue, không tạo vòng commit tự ghi SHA chính nó.
- [ ] PR merged main theo quy trình; smoke exact merged-main + CI main + #68Closed rồi mới Completed. Không tự merge/close/auto-merge.

Không tự nhận nghiệm thu ALL02/#81, live inbox #67, batch xóa user #61, máy A/B, Oracle MySQL, physical crash/disconnect hoặc review/approval chưa xảy ra. Không commit raw logs/config/cookie/token/email thật/dump/runtime/upload làm việc.
