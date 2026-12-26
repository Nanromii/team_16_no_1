# T2-B01 — Bằng chứng helper upload ảnh

> **Đối chiếu toàn dự án26/12:** T2/T4 đã main, PR56 merged02ba1db/#41Closed. [Trạng thái và kiểm chứng hiện hành](<project-completion.md>). Các phần có ngày/SHA bên dưới là **lịch sử đúng thời điểm**, không phải danh sách chức năng còn thiếu hiện tại; câu chờPR/blocked/placeholder không áp dụng bảnmới. No15/dashboard bổ sung branch#57, NC chưa triển khai. Không giả review APPROVED.

> **Trạng thái cuối T2 (20/12/2026): Hoàn thành.** A/B/C đã nghiệm thu theo xác nhận chủ repo; [ALL01 / PR #31](<t2-integration.md>) chốt demo, UI/UX và hồi quy. Các bước/ảnh/số test bên dưới giữ theo thời điểm lịch sử; không phải checklist T2 còn chờ.

B — Vũ Thu Hằng (`Snowyn-856`), reviewer C (`Nanromii`). [Issue #7](https://github.com/Nanromii/team_16_no_1/issues/7) đã đóng; [PR #17](https://github.com/Nanromii/team_16_no_1/pull/17) đã merge vào `main` ngày **17/12/2026 (UTC+7)** tại `36d264f`.

## Kết quả kiểm thử và review

| Phạm vi | Kết quả và nguồn |
|---|---|
| CLI | Bản đầu `4c5bb90` báo cáo 35/35. Chạy lại [bộ kiểm thử đã merge](<../../tests/upload_check.php>) bằng PHP 8.6.0: **48/48 đạt**, gồm lỗi multipart 415/413, `UPLOAD_ERR_*`, MIME/cấu trúc ảnh, giới hạn dung lượng, tên file và dọn ảnh khi mô phỏng lỗi DB. |
| HTTP | [Báo cáo của B](https://github.com/Nanromii/team_16_no_1/blob/a52287280735f8f9b6c8c90685a5fc8c5a1f6e1f/PROGRESS.md#L190) ghi nhận lưu và dọn ảnh qua multipart local. CLI từ chối file không phải PHP upload, không thay thế kiểm tra HTTP. |
| Review | [C review bản đầu](https://github.com/Nanromii/team_16_no_1/pull/17#pullrequestreview-6392423063); cả 5 trao đổi đã được đánh dấu giải quyết. Bản `a522872` bổ sung kiểm tra boundary, cấu trúc ảnh và script CLI. |
| CI | [PR #17, `a522872`](https://github.com/Nanromii/team_16_no_1/actions/runs/50075095563): `PHP lint` và `Frontend build` đều đạt. |

## Bàn giao

- Chạy `php tests/upload_check.php` từ gốc repo với PHP 8.6.0 và cấu hình trong [hướng dẫn upload](<../upload-integration.md>). [Helper](<../../final-api/app/common/upload.php>) xử lý một ảnh theo preset `avatar`, `device` hoặc `borrow`; không có endpoint upload công khai.
- Controller nghiệp vụ chịu trách nhiệm kiểm tra quyền, CSRF, transaction và dọn file mới khi ghi DB thất bại. Tại checkpoint B01 chưa nghiệm thu màn hình; **cập nhật 20/12:** [B03](<t2-b03-classroom-create.md>) đã tích hợp và merge, chạy lại 414 HTTP/DB (gồm JSON 413 qua CGI), 18 mock + 18 browser thật đạt. Thiết bị/mượn–trả T4 vẫn chưa triển khai.
- **Completed · 17/12/2026:** checklist #7 đạt **23/23** ở mục 11–13, trong đó **17/17** ở mục 11–12. Chủ repo xác nhận A/C đã nhận hướng dẫn. Đây là xác nhận bàn giao theo checklist, không phải suy luận từ review của C hay log kiểm thử. Xem [tiến độ T2](<../../PROGRESS.md>).
