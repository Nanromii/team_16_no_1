# Đóng góp thành viên — bằng chứng đến baseline T5 `99ed16d`

> Đối chiếu GitHub/Git ngày02/01/2027 UTC+7. Đây là bảng **phân công + đóng góp có nguồn**, không là xác nhận giờ làm, tỷ lệ công sức, điểm thi hoặc buổi demo. Hồ sơ T5-ALL01 đang review, chưa có review chéo cuối mới. [Báo cáo](<final-report.md>) · [ma trận nghiệm thu](<checkpoints/t5-final-acceptance.md>) · [phân công gốc](<requirements/assigne_list.md#L58-L92>).

## 1. Chủ mảng và sản phẩm

| Thành viên | Trách nhiệm được phân công | Issue / PR / commit thực tiêu biểu |
|---|---|---|
| **A — Hoàng Lê Tuấn**, `tuan-hoang-le`, MSSV22001653 | DB→PHP→Vue tài khoản, Auth/Session/CSRF, Header, email, No15; **10BB +1NC** | Auth `3dc8704`; login `e2b674f`; mail [PR45](https://github.com/Nanromii/team_16_no_1/pull/45), `a9ff4cb`/`e94d09b`; register [PR53](https://github.com/Nanromii/team_16_no_1/pull/53), `1148ef0`/`7d2ab2f`; No15 [#59/PR77](https://github.com/Nanromii/team_16_no_1/pull/77), `fc9eb7e` (Git author A). Batch xóa user [#61/PR84](https://github.com/Nanromii/team_16_no_1/pull/84) do A triển khai `16c5d19`; review/fix/test/docs bổ sung theo yêu cầu chủ repo trên cùng PR, chưa merge/Completed; [hồ sơ](<checkpoints/t5-a02-inactive-user-cleanup.md>). |
| **B — Vũ Thu Hằng**, `Snowyn-856`, MSSV24001998 | DB→PHP→Vue phòng học, thiết bị và History; helper upload; **8BB +3NC** | Upload `4c5bb90`; phòng `5907541`/`920551a`/`f6298b9`; list/history [PR50](https://github.com/Nanromii/team_16_no_1/pull/50), `1d94fa0`; device sửa validation `3e63ef1`; nhiều ảnh tạo [#62/PR73](https://github.com/Nanromii/team_16_no_1/pull/73), `28b643c`; sửa ảnh [#63/PR79](https://github.com/Nanromii/team_16_no_1/pull/79), `d200304`; CSV [#64/PR80](https://github.com/Nanromii/team_16_no_1/pull/80), `dd7d1e9` (Git author B). Viewer [#68/PR83](https://github.com/Nanromii/team_16_no_1/pull/83) do B khởi tạo `86193ec`; review/fix/test/docs bổ sung theo yêu cầu chủ repo trên cùng PR, PR83 merged main ad473d7/#68 Closed; không nhận smoke mới trong lượt batch; [hồ sơ](<checkpoints/t5-sh01-image-viewer.md>). |
| **C — Vũ Quang Nam**, `Nanromii`, MSSV23001908 | DB→PHP→Vue loại thiết bị, User tìm/mượn/trả, tổng quan; api client/bộ nền và điều phối tích hợp; **9BB +4NC** | Client `822d997`/`2382776`; loại `cc006da`/`bb654d1`/`4a25da2`; mượn/trả `f6d63ad`; overview [#60/PR70](https://github.com/Nanromii/team_16_no_1/pull/70), `ac6b2d4`; popup mượn `9a3d3f3`, trả `6c74f76`; reminder [#67/PR72](https://github.com/Nanromii/team_16_no_1/pull/72), `1fb1700`; tích hợp T4 `df7298d`, audit No15 `f0d5493`, ảnh sửa `bd45b6b`, CSV `6563f97`, review/fix/test batch PR84 `0795bc0` (Git author C). Reminder live inbox chưa đủ, không nhận NC2điểm đã nghiệm thu chỉ vì Closed. |

**Hợp tác không chuyển tác giả:** A/B vẫn là chủ feature A/B; những bản sửa/audit do Git author C ghi bên hàng C, không quy ngược cho A/B. PR tác giả B không đồng nghĩa mọi commit của PR đều do B. Các commit `2868862`/`b753b71` từng thêm rồi gỡ sớm T5 trong PR58 là lịch sử phạm vi sửa sai, **không** dùng làm thành tích hoàn thành No15/dashboard thay PR77/70.

## 2. Review chéo có nguồn

Quy tắc giữ **B→A, C→B, A→C**. Không tự tạo review bằng tài khoản điều phối để thay reviewer khác.

| Người review | Bằng chứng | Diễn giải đúng |
|---|---|---|
| B review A | [No15 PR77 conversation](https://github.com/Nanromii/team_16_no_1/pull/77#issuecomment-8270959184) | Chưa thấy blocker chức năng; yêu cầu whitespace/runtime CI đã xử lý tại audit. Đây là PR comment, không submitted GitHub review/APPROVED; runtime máy B ghi trong comment không được gọi đạt runtime pin. |
| C review B | [PR73 review](https://github.com/Nanromii/team_16_no_1/pull/73#pullrequestreview-6542907644), [APPROVED sau sửa](https://github.com/Nanromii/team_16_no_1/pull/73#pullrequestreview-6556701111) | CHANGES_REQUESTED tại28b643c, sau sửa đã APPROVED trêneb66c96; chỉ áp dụng đúng HEAD/phạm vi B01, không bao phủ B02/CSV/ALL01 tự động. |
| A review C | [PR70](https://github.com/Nanromii/team_16_no_1/pull/70#pullrequestreview-6527214196), [PR71](https://github.com/Nanromii/team_16_no_1/pull/71#pullrequestreview-6558230051), [PR72](https://github.com/Nanromii/team_16_no_1/pull/72#pullrequestreview-6558181367), [PR76](https://github.com/Nanromii/team_16_no_1/pull/76#pullrequestreview-6561719199) | COMMENTED, góp ý và follow-up theo checkpoint. Không biến lời đồng ý merge trong body thành GitHub APPROVED hoặc A review lại HEAD sửa mới. |

Review kỹ thuật điều phối [PR84 COMMENTED](https://github.com/Nanromii/team_16_no_1/pull/84#pullrequestreview-6590713333) có 4 nhóm code/test-safety/concurrency/docs; không thay B→A hoặc nhận B APPROVED. PR77/79/80 có `reviews=[]` tại lượt đối chiếu02/01; không xóa/thay nhận xét có nguồn nhưng cũng không bịa approval độc lập. Review cuối tích hợp #69 cần ghi nhận sau khi reviewer thực sự phản hồi.

## 3. Cách kiểm chứng độc lập

```powershell
git log origin/main --no-merges --format='%h | %an | %s' -- final-api final-frontend tests
git show fc9eb7e --stat
git show d200304 --stat
git show dd7d1e9 --stat
git show f0d5493 --stat
gh pr view 77 --json author,reviews,comments,mergeCommit
gh pr view 73 --json author,reviews,mergeCommit
```

Không dùng số commit hoặc số dòng để suy tỷ lệ công sức/điểm cá nhân. Danh sách commit tiêu biểu không phải toàn bộ lịch sử; Git author không chứng minh ai trực tiếp gõ bàn phím hoặc quá trình phối hợp ngoài Git. Danh tính hiển thị/alias giữ theo Git, không rewrite authors.

## 4. Bàn giao còn lại

- A/B/C review cuối đúng vòng, xác nhận máy thành viên nếu thực sự chạy; chưa ghi trước kết quả.
- C điều phối PR T5-ALL01, kiểm final HEAD CI, chờ merge rồi smoke exact merged-main riêng; không đẩy thẳng main.
- Chủ mảng hoàn tất #61/#68/live#67 và gate NC còn thiếu, sau đó [#81](https://github.com/Nanromii/team_16_no_1/issues/81) nghiệm thu toàn dự án; không biến NC thành điều kiện pass ngược của BB/#69.
