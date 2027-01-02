# T5-ALL02 — Kế hoạch nghiệm thu toàn dự án sau nâng cao

**Chưa triển khai / Blocked**, lập02/01/2027 UTC+7 theo yêu cầu chủ repo. [Issue #81](https://github.com/Nanromii/team_16_no_1/issues/81) là checklist nguồn, có native `blocked_by` **#69, #61, #62, #63, #64, #65, #66, #67, #68**. Tài liệu này chỉ bàn giao kế hoạch, không kết quả kiểm thử/approval/Completed.

## 1. Quan hệ với BB

[T5-ALL01 #69](<t5-final-acceptance.md>) nghiệm thu BB cộng dồn và hồ sơ. **NC không chặn pass BB**. ALL02 là yêu cầu riêng của chủ repo: nghiệm thu đầy đủ dự án **sau tất cả nhiệm vụ nâng cao**, không sửa phân loại tùy chọn trong [phân công gốc](<../requirements/assigne_list.md#L58-L92>).

## 2. Gate bắt đầu

Mỗi dependency phải có **checklist đủ + test có nguồn + PR merged main + issue Closed**; native Closed không tự chứng minh ba gate còn lại.

| Phạm vi | Issue | Tại lúc lập |
|---|---|---|
| BB acceptance + hồ sơ | #69 | Đang thực hiện, chưa merge/Closed |
| A batch xóa user>24h | #61 | Lúc lập chưa triển khai; hiện [PR84](https://github.com/Nanromii/team_16_no_1/pull/84) OPEN/In Progress, [checkpoint](<t5-a02-inactive-user-cleanup.md>); chưa merge/smoke main/Closed, chưa đủ gate ALL02 |
| B tạo ảnh / sửa ảnh / CSV | #62/#63/#64 | Code đã main/Closed; smoke/review/checklist cụ thể theo checkpoint, không chỉ tick từ Closed |
| C popup mượn/trả | #65/#66 | Completed có nguồn riêng, cần hồi quy bản cuối |
| C batch reminder | #67 | Code đã main/Closed thủ công; **thiếu live inbox acceptance**, không đủ gate ALL02 |
| Viewer ảnh lớn | #68 | Lúc lập chưa triển khai; hiện [PR83](https://github.com/Nanromii/team_16_no_1/pull/83) MERGED main ad473d7/#68 CLOSED; [matrix riêng](<t5-sh01-image-viewer.md>). Không nhận smoke mới trong lượt PR84; ALL02 còn các gate khác |

## 3. Phụ trách, nhánh và review

A/B/C giữ chủ mảng DB→PHP→Vue/CLI; C điều phối. Vòng **B→A, C→B, A→C**, A review tích hợp C. Chỉ sau đủ gate fetch/pull main mới rồi tạo `test/t5-full-project-acceptance`; Conventional Commits. Không giả review/approve, không branch/code/PR của ALL02 trong lần lập issue này.

## 4. Checklist phải thực hiện khi đến lượt

1. Chốt SHA/runtime PHP8.6.0/Node26.14.0/Vue3.5.47/lockfile; clone sạch/schema/seed/verify/fixtures/config mẫu/demo.
2. Hồi quy toàn BB theo #69: Vue→PHP→DB device→borrow→return→History/overview, quyền/CSRF/session, max_hours/+1s, hai User/hai workers, trả hộ/lặp, unknown outcome và CGI413.
3. Hồi quy NC đủ8điểm+viewer: device1–10ảnh/edit ownership/order/count; CSVall/draft/UTF-8/BOM/13cột/injection/browser; popup mượn/trả1–5ảnh/privacy/lifecycle; viewer/focus/mobile/keyboard; batch delete race activation/shared avatar; reminder window/allowlist/journal/idempotence/live inbox.
4. Batch/scheduler chỉ bật/gửi Internet khi có quyền/SMTP/recipient hiện hành. Loopback/injection hoặc inbox cũ không là receipt mới; không reset marker/pending để ép gửi lại.
5. Matrix expected/actual/source/lệnh/ảnh/cleanup, labels real/mock/historical/CI và lỗi/giới hạn có owner. SQL/API-copy/datadir riêng, hash guard/DB identity/0trigger; không đụng dữ liệu cần giữ.
6. Đồng bộ [báo cáo](<../final-report.md>), [đóng góp](<../contributions.md>), README/PROGRESS/setup/DB/contract/client/auth/upload/mail/shell/handoff và checkpoint.
7. Review chéo thật/required finalHEADCI/PR linked issue; merge theo quy trình, smoke exact merged-main và CI main mới, Closed rồi mới Completed. Không auto-merge/direct-push/force-push main/thay CI/protection.

## 5. Hồ sơ và mốc

Mốc10/01/2027 là kế hoạch nhóm trước thi14/01, không tự nhận giờ/hạn chính thức giảng viên. Repo public/main là hồ sơ giảng viên tự truy cập; không thêm gửi riêng hoặc claim đã nộp/demo. Chi tiết checklist chưa tick được quản lý tại [#81](https://github.com/Nanromii/team_16_no_1/issues/81); mọi kết quả chỉ ghi sau sự kiện thực.
