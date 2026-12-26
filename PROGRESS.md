# PROGRESS — Nhóm 16 — No1: Quản lý mượn và trả thiết bị

## 1. Tổng quan và nguồn yêu cầu

- **Nhóm 16**, gồm **A — Hoàng Lê Tuấn (`tuan-hoang-le`)**, **B — Vũ Thu Hằng (`Snowyn-856`)**, **C — Vũ Quang Nam (`Nanromii`)**. Danh tính và liên hệ đã có trong [README](<README.md#L5-L11>).
- Repository: [**Nanromii/team_16_no_1**](https://github.com/Nanromii/team_16_no_1), chủ sở hữu **Nanromii**, nhánh chính **`main`**, hiện public. A/B đã chấp nhận lời mời quyền write; CI/bảo vệ main/thông báo review đã cấu hình.
- Nhận đề: **tối 06/12/2026**. Thực hiện trong **5 tuần**, từ **07/12/2026 đến hết Chủ nhật 10/01/2027**. Nhóm chọn cuối tuần ngay trước ngày thi làm mốc nộp cuối T5.
- Thi vấn đáp: **14/01/2027** theo thông tin nhóm cung cấp; giờ và phòng thi cụ thể theo thông báo giảng viên.
- Mục tiêu nghiệp vụ: admin quản lý phòng học, loại thiết bị, thiết bị, user và lịch sử; user là giáo viên tự đăng ký, tìm thiết bị khả dụng, mượn và trả thiết bị.
- Công nghệ: PHP thuần **8.6.0** / Model–Controller, Vue **3.5.47** / Vite, Node.js **26.14.0 LTS**, MySQL-compatible / PDO. Máy chuẩn bị dùng XAMPP PHP8.2.12/MariaDB10.4.32 và runtime đúng mốc portable riêng; không tự thay mốc yêu cầu.
- **T2 · chốt 20/12/2026 (UTC+7): Hoàn thành nghiệm thu A/B/C**, 9/9 issue cá nhân và ALL01 được chốt tại [PR #31](https://github.com/Nanromii/team_16_no_1/pull/31). Chủ repo trực tiếp thực hiện 64 bước demo pass và xác nhận nghiệm thu thay mặt A/B/C; 13 góp ý UI/UX được xử lý, hồi quy và ghi tại [biên bản T2](<docs/checkpoints/t2-integration.md>). Giảng viên chấm trực tiếp repo public/main, không có bước gửi riêng. Trạng thái hoàn thành toàn bộ đồ án T4/T5 không được suy từ T2.

### Thứ tự đối chiếu

1. [Bảng phân công — yêu cầu chung và No1](<docs/requirements/assigne_list.md#L1-L92>): nguồn xác định **BB / NC**, chủ sở hữu, checkpoint và hồ sơ nộp.
2. [Đặc tả No1](<docs/requirements/No1_muon_tra_thiet_bi.md>): điều kiện nghiệp vụ, kiểm tra đầu vào và thao tác chi tiết.
3. [HTML minh họa](<docs/requirements/No1_muon_tra_thiet_bi.html>): tham khảo giao diện, không bắt buộc sao chép bố cục.

Quy ước chấm bài theo xác nhận chủ repo: giảng viên đã biết repository và tự truy cập repo public, nhánh chính `main`; các checkpoint tiếp tục dùng cùng repository, không cần gửi riêng hoặc lưu bằng chứng email/tin nhắn. Thay đổi trên PR chưa merge chưa được tính đã có trên main.

Nếu đặc tả/HTML minh họa nhiều ảnh, popup hoặc CSV nhưng bảng phân công xếp NC, dùng phạm vi BB/NC của bảng phân công. Điểm cần diễn giải khác phải hỏi giảng viên, không tự nâng phạm vi.

## 2. Cách cập nhật trạng thái

| Quy ước trạng thái công việc (dùng cho các mốc tiếp theo) | Điều kiện và cách thể hiện |
|---|---|
| **Ready** | Có thể bắt đầu vì không có phụ thuộc hoặc mọi tiên quyết đã đủ bốn điều kiện bên dưới; checkbox nghiệp vụ vẫn chưa chọn. |
| **Blocked** | Chưa đủ phụ thuộc; giữ label `blocked`, không tạo branch hoặc bắt đầu triển khai, kể cả chỉ làm Model/form/validate. |
| **In Progress** | Người phụ trách đang triển khai sau khi đủ điều kiện bắt đầu; giữ checkbox chưa hoàn thành, thêm link branch / PR và kết quả thử hiện có. |
| **Merged / Closed** | PR đã vào `main` và Issue đã đóng trên GitHub. Nếu checklist hoặc xác nhận bàn giao còn thiếu, chưa ghi Completed. |
| **Completed** | Checklist đã hoàn tất, đã kiểm thử, PR liên kết đã merge vào `main` và Issue đã Closed; mới được chọn checkbox hoàn thành. |

Các nhãn tiếng Việt ở checklist dài hạn bên dưới vẫn được giữ để không thay đổi kế hoạch T4/T5: `Chưa bắt đầu` chưa phân biệt Ready/Blocked (xem bảng Issues T2); `Đang thực hiện` tương ứng In Progress; `Hoàn thành` chỉ tương ứng Completed khi đủ bằng chứng. Việc tạo Issue, push branch, mở PR hoặc CI xanh **không** chứng minh chức năng đã hoàn thành.

- Checkbox phản ánh kết quả hiện hành: phần T2 đã nghiệm thu; các mục T4/T5/NC chỉ chọn khi thực sự hoàn thành.
- Mỗi chức năng là một lát cắt **DB → PHP → Vue**, không chia A chỉ backend / B chỉ frontend.
- Một việc BB chỉ hoàn thành khi chạy từ Vue qua PHP xuống MySQL, kiểm tra quyền phía server, validate và xử lý lỗi theo đặc tả; không dùng dữ liệu viết cứng trên giao diện thay cho chức năng.
- Mốc **T2 / T4 / T5 là cộng dồn**. Không đẩy nghiệp vụ khó từ T4 sang T5.
- Chỉ làm NC sau khi phần BB của mình đã hoàn thành và ghép nhánh chung, ưu tiên ổn định BB cả nhóm.

## 3. Bảng phân công thành viên

| Thành viên | Họ tên / MSSV / Email / GitHub | Mảng phụ trách trọn luồng | Điểm BB | Điểm NC | Review chéo | Trạng thái nghiệp vụ (không tính helper/client) |
|---|---|---|---:|---:|---|---|
| **A** | **Hoàng Lê Tuấn**<br>MSSV: `22001653`<br>Email: `hoangletuan031004@gmail.com`<br>GitHub: `tuan-hoang-le` | Tài khoản, đăng nhập/phân quyền, quản lý user, email, hồ sơ | 10 | 1 | Review C | Hoàn thành A01/A02/A03 T2; T4/T5 chưa bắt đầu |
| **B** | **Vũ Thu Hằng**<br>MSSV: `24001998`<br>Email: `yukialie2006@gmail.com`<br>GitHub: `Snowyn-856` | Phòng học, thiết bị, lịch sử mượn phía admin | 8 | 3 | Review A | Hoàn thành No2/No3 T2; No4/T4-B01 #35 Completed/Closed, [PR #46](https://github.com/Nanromii/team_16_no_1/pull/46) merged main d5e0894, CI/smoke/checklist đủ. Phần T4/T5 khác không suy từ No4 |
| **C** | **Vũ Quang Nam**<br>MSSV: `23001908`<br>GitHub: `Nanromii`<br>Email: `vuquangnam2005@gmail.com` | Loại thiết bị, tìm kiếm/mượn/trả phía user, tổng quan admin | 9 | 4 | Review B | T2 Completed; C01 #38/PR43 và C02 #39/PR44 Completed/Closed; C03 #40 In Progress, [PR #47](https://github.com/Nanromii/team_16_no_1/pull/47) Open, chưa merge. T5 chưa bắt đầu |
| **Tổng** | **Nhóm 16 — 3 thành viên** | Đề No1 | **27** | **8** | A → C, B → A, C → B | Đang thực hiện |

Thông tin thành viên được điền theo nội dung nhóm cung cấp ngày **07/12/2026**; email không thay thế username GitHub. Giữ nguyên ký hiệu A/B/C trong mã việc, điểm khối lượng và review chéo; việc điền thông tin không đánh dấu hoàn thành nghiệp vụ.

Điểm là **điểm khối lượng theo tài liệu**, tổng 35; không phải phần trăm tiến độ hoặc cam kết điểm thi. No1 của A có tổng 3 điểm BB cho cả Login + Home + quên mật khẩu, được tách checklist T2/T4 dưới đây để theo dõi, không tính điểm hai lần.

### Việc chung và phụ thuộc

C chuẩn bị bộ nền chung theo ủy quyền ngày 10/12/2026. Mỗi thành viên vẫn chịu trách nhiệm trọn luồng DB/PHP/Vue cho mảng mình theo [bàn giao](<docs/team-handoff.md>).

| Phần dùng chung | Người phụ trách | Hiện trạng / bước tích hợp |
|---|---|---|
| [SQL và dữ liệu mẫu](<database/README.md>) | **C** chuẩn bị nền, A/B kiểm tra phần mình | Schema/seed/verify đã vào `main`; xem [kiểm tra bộ nền](<docs/checkpoints/shared-foundation-check.md>) |
| Loại thiết bị mẫu và giới hạn giờ mượn | **C** | Đã có 21 loại/max_hours trong SQL; No5/No6 đã hoàn thành và kiểm thử qua màn hình, options đã bàn giao |
| [Auth, Session, CSRF](<docs/auth-integration.md>) | **A** | A01 đã merge: `GET session.php`, kiểm tra quyền và CSRF phía server. Login/logout thuộc A02 |
| Gửi email thật (`mail.php`) | **A** (theo tài liệu) | T4; batch nhắc trả của C chỉ dùng nếu chọn NC T5 |
| Header Vue: avatar, menu con, logout / hồ sơ | **A** | T2: khung theo quyền (A03); T5: ghép hồ sơ; C gắn tổng quan vào trang chủ admin |
| [Upload một ảnh](<docs/upload-integration.md>) | **B** | B01 đã merge: kiểm tra, lưu và dọn ảnh theo preset `avatar`, `device`, `borrow`. Không có endpoint upload riêng |
| [API client Vue](<docs/api-client.md>) | **C** | C01 đã merge: `fetch`, cookie phiên, CSRF, JSON/FormData và lỗi theo [hợp đồng](<docs/api-contract.md>) |

- [x] **CH-01 — A/B/C**: đã có thông tin, quyền truy cập và phân công; chủ repo xác nhận bàn giao cả ba phần dùng chung — **Hoàn thành** — trước T2.
- [x] **CH-02 — A/B/C**: môi trường/chạy phần cá nhân được ghi nhận hoàn thành theo xác nhận/quy ước chủ repo ngày 20/12: thành viên hoàn tất issue được tính đã chạy trên máy mình; không yêu cầu log riêng. Giữ mốc PHP 8.6.0/Node 26.14.0, không đổi yêu cầu phiên bản — **Hoàn thành**.
- [x] **CH-03 — A/B/C**: SQL/seed/fixture local được ghi nhận cùng các issue đã hoàn tất theo xác nhận chủ repo; không yêu cầu kiểm lại ba máy hoặc import lại dữ liệu — **Hoàn thành**.
- [x] **CH-04 — C**: 21 loại mẫu/max_hours có trong SQL và đã kiểm thử qua No5/No6, gồm tìm kiếm/options và giới hạn 1–168 giờ; PR #20/#19 đã merge, #11/#12 Closed — **Hoàn thành** ([đối chiếu bằng chứng](<docs/checkpoints/t2-readiness-audit.md>)).
- [x] **CH-05 — A/B/C**: đã có hợp đồng endpoint/JSON/lỗi/phân trang và chủ sở hữu; A01, B01, C01 đã merge và bàn giao — **Hoàn thành** — trước tích hợp T2.
- [x] **CH-06-T2 — A/B/C**: hướng dẫn chạy, SQL/fixture, hợp đồng API, kết quả test và biên bản tích hợp T2 đã đồng bộ — **Hoàn thành**.
- [ ] **CH-06-T4/T5 — A/B/C**: **Đang thực hiện phần C** — C01/C02 đã merge/Closed, C03 branch có docs/contract/checkpoint/ma trận/khóa/upload; không migration. Không tick tổng T4/T5/ALL01 khi phần A/B và gate C03 chưa đủ.

## 4. Checklist A — Hoàng Lê Tuấn — Tài khoản & phân quyền

### Bắt buộc (10 điểm)

- [x] **A-BB-01 — No1, T2**: A01/A02/A03 đã hoàn thành, #4/#5/#6 Closed; login/logout thật, Header/avatar/menu/hai Home theo role, guard và CSRF/session có test hồi quy; [PR #26](https://github.com/Nanromii/team_16_no_1/pull/26)/[PR #29](https://github.com/Nanromii/team_16_no_1/pull/29) đã merge — **Hoàn thành** ([A02](<docs/checkpoints/t2-a02-login-logout.md>), [A03](<docs/checkpoints/t2-a03-header-home.md>)).
- [ ] **A-BB-02 — No1, T4**: khối quên mật khẩu chỉ ghi nhận yêu cầu; thông báo không lộ tài khoản, chống gửi liên tục; không tự gửi email ở bước yêu cầu — **Chưa bắt đầu**.
- [ ] **A-BB-03 — No12, T4**: admin tìm kiếm/lọc/phân trang user, khóa/mở khóa/xóa đúng ràng buộc; reset khi có yêu cầu, gửi email thật và xử lý gửi lỗi — **Chưa bắt đầu**.
- [ ] **A-BB-04 — No13, T4**: user đăng ký theo luồng nhập → xác nhận → hoàn tất, gửi email kích hoạt thật; xử lý lỗi gửi và đăng ký lại theo đặc tả — **Chưa bắt đầu**.
- [ ] **A-BB-05 — No14, T4**: kích hoạt qua token một lần có hạn 24 giờ; hiển thị thành công/không hợp lệ/hết hạn — **Chưa bắt đầu**.
- [ ] **A-BB-06 — No15, T5**: hồ sơ chính user: tên, avatar, tự giới thiệu, đổi mật khẩu; không nhận ID người khác để sửa hồ sơ — **Chưa bắt đầu**.
- [x] **A-CH-01 — T2**: A01/A02/A03 tích hợp login/logout/Header, chặn sai vai trò và thu hồi phiên; 46 helper + 54 login/logout, 10 test session/race và 39 browser shell đã chạy lại trên bản merged — **Hoàn thành** ([bằng chứng](<docs/checkpoints/t2-readiness-audit.md>)).
- [ ] **A-CH-02 — T4**: bàn giao hàm email dùng chung và bằng chứng gửi email thật; không đưa thông tin SMTP thật lên Git — **Chưa bắt đầu**.
- [x] **A-RV-T2**: review/bàn giao và nghiệm thu phần T2 hoàn tất theo xác nhận chủ repo cho A/B/C; không tự nhận có GitHub approval mới — **Hoàn thành**.
- [ ] **A-RV-T4/T5**: review/tích hợp và nghiệm thu phần T4/T5 theo phân công — **Chưa bắt đầu**.

Các mục `A-CH`/`A-RV` là việc tích hợp/review, không cộng thêm điểm ngoài bảng phân công.

### Nâng cao (1 điểm, T5 tùy chọn)

- [ ] **A-NC-01**: batch/cron xóa user chưa kích hoạt quá 1 ngày, chỉ chạy CLI, xóa avatar và ghi nhật ký theo đặc tả — **Chưa bắt đầu**.

## 5. Checklist B — Vũ Thu Hằng — Phòng học, thiết bị & lịch sử admin

### Bắt buộc (8 điểm)

- [x] **B-BB-01 — No2, T2 (1 điểm)**: tìm kiếm/phân trang phòng học theo tòa nhà/từ khóa; xóa có xác nhận, không xóa phòng có lịch sử mượn — **Hoàn thành** ([kiểm thử No2](<docs/checkpoints/t2-b02-classroom-search.md>)).
- [x] **B-BB-02 — No3, T2 (1 điểm)**: [PR #28](https://github.com/Nanromii/team_16_no_1/pull/28) merged `615ccc3`, #9 Closed; 414 HTTP/DB (gồm JSON 413 trên Apache/PHP 8.6 CGI), 52 No2, 48 B01 và Chrome 18 mock + 18 login thật chạy lại đạt trên bản merged; A03 ghép dưới Header chung — **Hoàn thành** ([checkpoint No3](<docs/checkpoints/t2-b03-classroom-create.md>)).
- [x] **B-BB-03 — No4, T4 (1 điểm)**: **Completed 22/12** — [#35 Closed](https://github.com/Nanromii/team_16_no_1/issues/35), [PR #46 merged main `d5e0894`](https://github.com/Nanromii/team_16_no_1/pull/46), [checkpoint No4](<docs/checkpoints/t4-b01-classroom-edit.md>). C review COMMENTED xử lý đủ7 ý, required CI HEAD `ebe7ac0`/main2/2 xanh; smoke exact-main mới No4 HTTP/DB **212**, Chrome **28**, unit **72**, build51 modules PASS. Hồi quy No3 **414**, No2 **52**, upload/auth/login **48/46/54**, Header **39**, UI/shell **16/10**, lint31 PASS. Mục11–13 **19/19** (dependency20/20); có File/lifecycle/ID/403/double-submit/thumbnail/mobile/khóa/rollback/unlink failure. Không tick toàn T4; #41 còn blocked.
- [x] **B-BB-04 — No8, T4 (2 điểm)**: **Completed23/12**, [PR #50](https://github.com/Nanromii/team_16_no_1/pull/50) / [#36](https://github.com/Nanromii/team_16_no_1/issues/36). No8: danh sách/lọc/chi tiết/xóa thiết bị, options và transaction/cleanup; [checkpoint](<docs/checkpoints/t4-b02-device-list.md>). PHP8.6/Node26.14/Vue3.5.47/MariaDB10.4.32 riêng: device217/history134 + edge fault/race/C03 roundtrip, Chrome28, unit113/build67 PASS. PR50 merged main **7c0e67f**, #36 Closed; CI feature/main2/2 SUCCESS và smoke exact-main edge377(gồm217)/history134/Chrome28/unit113/build67 PASS. Review C COMMENTED đã xử lý, không giả approval. #37 đã được gỡ blocked sau B02; **cập nhật26/12: In Progress tại PR55**, chưa merge/Closed; #41 vẫn blocked bởi tiên quyết còn lại.
- [ ] **B-BB-05 — No9, T4 (1 điểm)**: **In Progress** — [#37](https://github.com/Nanromii/team_16_no_1/issues/37), [PR55](https://github.com/Nanromii/team_16_no_1/pull/55), mã6/prefix/unique/gợi ý max+1, ba bước/1ảnh/validate chỉ đọc và transaction type→device; [checkpoint B03](<docs/checkpoints/t4-b03-device-create-edit.md>) có bằng chứng test mới26/12. Chưa merge/smoke main/Closed nên chưa Completed.
- [ ] **B-BB-06 — No10, T4 (1 điểm)**: **In Progress** cùng #37/PR55 — sửa code/loại/khả dụng, giữ/đổi1ảnh, parent IDs tăng dần→device/current free/source/prefix, rollback/cleanup và lifecycle File/session; [checkpoint B03](<docs/checkpoints/t4-b03-device-create-edit.md>). Giữ ô mở đến gate cuối.
- [x] **B-BB-07 — No11, T4 (1 điểm)**: **Completed23/12**, [PR #50](https://github.com/Nanromii/team_16_no_1/pull/50) / [#36](https://github.com/Nanromii/team_16_no_1/issues/36). No11: lịch sử read-only, lọc/overdue/phase1–2/null/UTC+7; [checkpoint](<docs/checkpoints/t4-b02-history.md>). PHP8.6/Node26.14/Vue3.5.47/MariaDB10.4.32 riêng: device217/history134 + edge fault/race/C03 roundtrip, Chrome28, unit113/build67 PASS. PR50 merged main **7c0e67f**, #36 Closed; CI feature/main2/2 SUCCESS và smoke exact-main edge377(gồm217)/history134/Chrome28/unit113/build67 PASS. Review C COMMENTED đã xử lý, không giả approval. #37 đã được gỡ blocked sau B02; **cập nhật26/12: In Progress tại PR55**, chưa merge/Closed; #41 vẫn blocked bởi tiên quyết còn lại.
- [x] **B-CH-01 — T2**: B01 đã tích hợp multipart/validate/save/rollback/cleanup trong B03, 48 helper + 414 HTTP/DB đạt — **Hoàn thành**. Việc dùng ảnh cho No4/No8–No10/T4 vẫn thuộc các mục T4 chưa chọn, không suy từ No3.
- [x] **B-RV-T2**: review/bàn giao và nghiệm thu phần T2 hoàn tất theo xác nhận chủ repo cho A/B/C; không tự nhận có GitHub approval mới — **Hoàn thành**.
- [ ] **B-RV-T4/T5**: **No4 và No8/No11 đã đủ review/tích hợp, chưa toàn B/T4/T5** — C review COMMENTED [PR #46](https://github.com/Nanromii/team_16_no_1/pull/46), đủ7 ý/test/CI/merge/smoke/Closed tại [checkpoint](<docs/checkpoints/t4-b01-classroom-edit.md>); B02 #36/PR50 merged7c0e67f, checklist/test/smoke main đủ; #37/PR55 In Progress đang hoàn thiện7 nhóm review C26/12, chưa merge/smoke main/Closed. Giữ ô gộp chưa tích, không giả approval.

### Nâng cao (3 điểm, T5 tùy chọn)

- [ ] **B-NC-01 — No9 (1 điểm)**: đăng ký nhiều ảnh thiết bị theo giới hạn trong đặc tả — **Chưa bắt đầu**.
- [ ] **B-NC-02 — No10 (1 điểm)**: thêm/xóa riêng từng ảnh khi sửa, bảo đảm còn ảnh và thứ tự ảnh — **Chưa bắt đầu**.
- [ ] **B-NC-03 — No11 (1 điểm)**: export CSV toàn bộ kết quả đúng bộ lọc, UTF-8/BOM và chống CSV injection theo đặc tả — **Chưa bắt đầu**.

## 6. Checklist C — Vũ Quang Nam — Loại thiết bị & mượn/trả

### Bắt buộc (9 điểm)

- [x] **C-BB-01 — No5, T2 (1 điểm)**: tìm kiếm/phân trang loại thiết bị; không xóa loại còn thiết bị — **Completed** qua [PR #20](https://github.com/Nanromii/team_16_no_1/pull/20), [#11 Closed](https://github.com/Nanromii/team_16_no_1/issues/11). [Review A và hồi quy ghép C03](<docs/checkpoints/t2-c02-device-type-search.md>); checklist 29/29 đã đối chiếu sau merge PR #19.
- [x] **C-BB-02 — No6, T2 (1 điểm)**: đăng ký loại thiết bị, mã 2 chữ in hoa, tên không trùng, giờ mượn tối đa 1–168, luồng ba bước — **Completed**, [#12 Closed](https://github.com/Nanromii/team_16_no_1/issues/12), checklist 28/28. [553 assertion HTTP/DB, 27 C02 và Chrome No5 ↔ No6](<docs/checkpoints/t2-c03-device-type-create.md>). Đã xử lý review A và merge [PR #19](https://github.com/Nanromii/team_16_no_1/pull/19) sau required CI xanh 2/2; login/menu thật đã nghiệm thu tại ALL01 ([biên bản](<docs/checkpoints/t2-integration.md>)).
- [x] **C-BB-03 — No7, T4 (1 điểm)**: **Completed** — [#38 Closed](https://github.com/Nanromii/team_16_no_1/issues/38), [PR43 merged main19a954f](https://github.com/Nanromii/team_16_no_1/pull/43). Owner C/reviewer A COMMENTED đã xử lý, required CI HEAD6ff3843 + main xanh; [checkpoint mục9](<docs/checkpoints/t4-c01-device-type-edit.md#9-chốt-trạng-thái-sau-merge-và-bàn-giao-c03--21122026>) đối chiếu19/19 checklist, xác nhận chủ repo và smoke mới exact-main: PHP/DB644, browser34, build49 modules. Không giả APPROVED.
- [x] **C-BB-04 — No16, T4 (2 điểm)**: **Completed** — [#39 Closed](https://github.com/Nanromii/team_16_no_1/issues/39), [PR44 merged main92efc8f](https://github.com/Nanromii/team_16_no_1/pull/44). [Checkpoint mục9](<docs/checkpoints/t4-c02-user-device-search.md#9-đồng-bộ-hiện-hành-39-và-bàn-giao-c03--21122026>) đối chiếu20/20 checklist, review A COMMENTED có lời đồng ý, CI HEADbe230ac/main xanh, xác nhận chủ repo + exact-main smoke6 mới. HTTP1248 và browserNo16 mới39 PASS trên branch C03; nút disabled là snapshot C02 cũ, C03 branch đã bật route thật. Không giả approval.
- [ ] **C-BB-05 — No17, T4 (2 điểm)**: **In Progress** — [#40](https://github.com/Nanromii/team_16_no_1/issues/40), `feat/t4-c03-borrow-return` từ main19a954f, [PR #47](https://github.com/Nanromii/team_16_no_1/pull/47) Open, CI HEAD cuối phải xác minh; chưa merge. Trang `#/user/devices/{device_id}/borrow`, options User/phòng tối thiểu, thời lượng giây UTC+7/max_hours current, một ảnh5MiB, transaction type→device/kiểm lại/ảnhphase1/rollback; [checkpoint C03](<docs/checkpoints/t4-c03-borrow-return.md>). Không tick Completed trước gate cuối.
- [ ] **C-BB-06 — No18, T4 (1 điểm)**: **In Progress** cùng [#40](https://github.com/Nanromii/team_16_no_1/issues/40), trang `#/user/loans/{transaction_id}/return`; own-open GET/conditional UPDATE, server returned_date, một ảnhphase2; anti-repeat/concurrent/rollback, mượn gốc không đổi. Browser thật No16→Mượn→list→Trả→list, Hủy/doubleclick/session/lỗi mạng có test; [PR #47](https://github.com/Nanromii/team_16_no_1/pull/47) Open; chưa endpoint History B thật/review A/CI HEAD cuối/merge/smoke main/Closed.
- [ ] **C-BB-07 — Tổng quan admin, T5 (1 điểm)**: 4 thẻ thiết bị/đang mượn/quá hạn/lượt hôm nay và bảng tối đa 5 lượt quá hạn; ghép vào trang chủ do A phụ trách — **Chưa bắt đầu**.
- [x] **C-CH-01 — T2**: C01 đã merge sau review của A; [26/26 test client và smoke GET announcement](<docs/checkpoints/t2-c01-api-client.md>); B đã nhận hướng dẫn theo xác nhận của chủ repo — **Hoàn thành**.
- [x] **C-RV-T2**: review/bàn giao và nghiệm thu phần T2 hoàn tất theo xác nhận chủ repo cho A/B/C; không tự nhận có GitHub approval mới — **Hoàn thành**.
- [ ] **C-RV-T4/T5**: **Đang thực hiện phần C** — C01/C02 đã review A COMMENTED, merge/Closed/smoke; C03 đã có review A COMMENTED ngày22/12, ba nhóm góp ý được sửa ngày23/12 (xem checkpoint), giữ A→C; không giả APPROVED. Có bàn giao khóa/data History và test B protocol fixture, không nhận ALL01/T4/T5 nghiệm thu chung hoặc APPROVED.

### Nâng cao (4 điểm, T5 tùy chọn)

- [ ] **C-NC-01 — No17 (1 điểm)**: popup mượn và nhiều ảnh, cập nhật lại danh sách sau thành công — **Chưa bắt đầu**.
- [ ] **C-NC-02 — No18 (1 điểm)**: popup trả — **Chưa bắt đầu**.
- [ ] **C-NC-03 — Batch (2 điểm)**: nhắc trả quá hạn bằng email thật, chạy CLI/cron, gộp theo user, chống gửi lặp và nhật ký; dùng hàm mail của A — **Chưa bắt đầu**.

## 7. Ranh giới bắt buộc / nâng cao

| Bắt buộc cần có | Nâng cao, không làm trước BB |
|---|---|
| Đăng nhập/phân quyền phía server, đủ màn hình/luồng BB, Vue gọi PHP xuống DB | Không có ngoại lệ cho phép bỏ quyền/DB ở BB |
| Gửi email kích hoạt và email reset thật | Cron xóa tài khoản chưa kích hoạt; cron email nhắc trả |
| 1 ảnh theo từng chức năng cần ảnh | Nhiều ảnh; thao tác riêng từng ảnh |
| Trang/route Vue riêng thực hiện đúng nghiệp vụ mượn/trả | Popup mượn/trả |
| Ảnh thường trong trang | Popup xem ảnh lớn |
| Lịch sử có lọc/phân trang | Export CSV |
| Thẻ số liệu + bảng tổng quan của No1 | Không tự thêm biểu đồ/Chart.js; không có mục điểm biểu đồ No1 trong phân công |

Popup xem ảnh lớn được nêu là NC trong quy tắc chung, không có điểm riêng trong bảng No1; không tự cộng điểm hoặc biến thành đầu việc bắt buộc. Bảng dữ liệu trong đặc tả là tài liệu tham chiếu, không đồng nghĩa đã có thiết kế/SQL triển khai trong repository.

## 8. Timeline 5 tuần

**Lịch nhóm 16: làm đủ 5 tuần từ 07/12/2026 đến hết Chủ nhật 10/01/2027; chọn 10/01/2027 làm mốc nộp cuối T5, tức cuối tuần ngay trước ngày thi 14/01/2027.** T2 (20/12/2026) và T4 (03/01/2027) giữ theo cuối tuần 2 và 4. Đây là kế hoạch của nhóm theo thông tin bổ sung ngày 07/12/2026, **chưa ghi nhận là hạn nộp chính thức được giảng viên xác nhận và chưa có giờ chốt nộp**. Múi giờ theo lịch Việt Nam (UTC+7). Tỷ lệ 20%–55%–25% là khối lượng dự kiến, không phải điểm chấm hoặc tiến độ đã đạt.

| Mốc | Thời gian | A | B | C | Đầu ra dự kiến | Trạng thái |
|---|---|---|---|---|---|---|
| Nhận đề | Tối 06/12/2026 | Đọc đề | Đọc đề | Đọc đề | Nguồn yêu cầu của nhóm | Mốc tham chiếu, không xác nhận đã làm |
| Tuần 1 | 07/12–13/12/2026 | Môi trường, bắt đầu Login/quyền | Phòng học tìm kiếm/đăng ký | Loại thiết bị mẫu, tìm kiếm/đăng ký | Chốt A/B/C, thống nhất SQL/dữ liệu mẫu và tệp chung trong 1–2 buổi đầu; cài đúng phiên bản | Hoàn thành; màn hình T2 đã nghiệm thu ngày 20/12 |
| Tuần 2 | 14/12–20/12/2026 | Đủ Login/logout/quyền/khung Home T2 | Đủ No2/No3 T2 | Đủ No5/No6 T2 | **T2: 20/12/2026**, khoảng 20% đầu; bản demo Vue → PHP → DB và hồ sơ T2 | Hoàn thành nghiệm thu T2; hồ sơ chốt tại PR #31, giảng viên chấm GitHub trực tiếp |
| Tuần 3 | 21/12–27/12/2026 | User, đăng ký/kích hoạt, quên/reset, email thật | Sửa phòng, thiết bị và lịch sử | Sửa loại, tìm kiếm user, mượn/trả | Tích hợp tăng dần các mục T4, review chéo, thử ca khó | Chưa bắt đầu |
| Tuần 4 | 28/12/2026–03/01/2027 | Hoàn tất A-BB-02…05, email thật | Hoàn tất No4/No8…11 BB | Hoàn tất No7/No16…18 BB | **T4: 03/01/2027**, thêm khoảng 55%; nghiệp vụ chính/khó đã chạy, SQL và danh sách lỗi cập nhật | Chưa bắt đầu |
| Tuần 5 | 04/01–10/01/2027 | Hồ sơ No15, sửa lỗi | Ổn định phần B | Tổng quan admin, sửa lỗi | **T5: Chủ nhật 10/01/2027**, mốc nộp cuối nhóm chọn trước ngày thi; khoảng 25% còn lại; toàn bộ BB, kiểm thử/hồ sơ cuối; NC chỉ tùy chọn sau BB | Chưa bắt đầu |
| Vấn đáp | 14/01/2027 (theo thông tin nhóm) | Giải thích phần A | Giải thích phần B | Giải thích phần C | Demo và trả lời vấn đáp; giờ/phòng thi theo thông báo giảng viên | Chưa bắt đầu |

## 9. Checkpoint và sản phẩm nộp

### T2 — Cuối tuần 2, ngày tính theo kế hoạch 20/12/2026

**Phạm vi:** chia nhóm/chốt A/B/C, môi trường PHP/Vue, SQL và dữ liệu mẫu cho các chức năng đầu. A chỉ cần tài khoản mẫu + đăng nhập/đăng xuất/quyền/khung Home; **chưa yêu cầu** đăng ký, email, quên mật khẩu hoặc hồ sơ ở T2.

- [x] **T2-01**: môi trường/chạy trên máy A/B/C đã ghi nhận theo xác nhận/quy ước chủ repo ngày 20/12; không yêu cầu ảnh/log từng máy, không thay mốc phiên bản — **Hoàn thành**.
- [x] **T2-02**: No1/No2/No3/No5/No6 chạy Vue → PHP → DB; chủ repo thực hiện 64 bước demo pass và xác nhận A/B/C đã nghiệm thu — **Hoàn thành** ([biên bản](<docs/checkpoints/t2-integration.md>)).
- [x] **T2-03a — Chuẩn bị**: mã PHP/Vue T2 đã merge main, có hướng dẫn chạy và test; helper gốc giữ chức năng mẫu, B03 bổ sung hàm validation ở controller common được ghi rõ trong [bàn giao](<docs/team-handoff.md>) — **Hoàn thành chuẩn bị**.
- [x] **T2-03 — Mã nguồn để chấm**: mã PHP/Vue T2 đã có trên repo public/main cho giảng viên truy cập trực tiếp; không có bước gửi riêng. Hồ sơ bổ sung chốt tại PR #31 — **Hoàn thành phần hồ sơ nền**.
- [x] **T2-04a — Chuẩn bị**: schema/seed/verify/105 ảnh fixture có nhãn/icon và CLI 142 kiểm tra chạy được trên DB MariaDB biệt lập — **Hoàn thành chuẩn bị**.
- [x] **T2-04 — SQL để chấm**: schema/seed/verify và fixture đã có trên repo public/main, giảng viên truy cập trực tiếp — **Hoàn thành**.
- [x] **T2-05**: phân công/danh tính, kết quả demo, 13 góp ý UI/UX, kiểm thử hồi quy và checklist cuối đã chốt tại [hồ sơ ALL01](<docs/checkpoints/t2-integration.md>) — **Hoàn thành**.
- [x] **T2-06 — Truy cập chấm**: [repository public](https://github.com/Nanromii/team_16_no_1) và nhánh **`main`** sẵn cho giảng viên tự truy cập theo cách chấm chủ repo xác nhận; **không cần gửi lại hoặc bằng chứng đã gửi** — **Hoàn thành**.

T2 đã được chủ repo xác nhận nghiệm thu cho A/B/C. [PR #31](https://github.com/Nanromii/team_16_no_1/pull/31) chốt **tính năng + UI/UX + docs + checklist**, kiểm tra CI và tích hợp theo yêu cầu merge của chủ repo; số lượng Issue không phải tỷ lệ khối lượng toàn đồ án.

### Danh sách GitHub Issues T2 — cập nhật ngày 20/12/2026 (UTC+7)

Bộ nền đã merge vào `main` qua [PR #3](https://github.com/Nanromii/team_16_no_1/pull/3). Đã đọc lại tài liệu và kiểm tra GitHub: A (`tuan-hoang-le`) và B (`Snowyn-856`) có quyền write, C (`Nanromii`) có quyền admin; cả ba đều nhận được assignment. Cả ba PR dùng chung đều đạt `PHP lint` và `Frontend build` ở commit cuối. Xem từng hồ sơ kiểm thử để phân biệt kết quả local với CI.

- Milestone: [**T2 — 20/12/2026**](https://github.com/Nanromii/team_16_no_1/milestone/1), mô tả “Hoàn thành các chức năng bắt buộc thuộc checkpoint cuối tuần 2.” Ngày theo kế hoạch nhóm, UTC+7; chưa có giờ chốt nộp chính thức của giảng viên.
- Labels: `T2`, `member-A`, `member-B`, `member-C`, `shared`, `blocked`, `priority: high`, `priority: normal`, `integration`.
- Review chéo không đổi: **B review A, C review B, A review C**. ALL01 phối hợp cả ba, C điều phối PR tích hợp và A review PR của C. Không thay CI, bảo vệ `main` hoặc workflow thông báo; approval vẫn không bắt buộc.

| Issue / công việc | Assignee | Branch — chỉ tạo sau gate | Dependencies — phải đủ bốn điều kiện | Trạng thái | Milestone |
|---|---|---|---|---|---|
| [T2-A01 · #4 — Auth, Session, CSRF và phân quyền](https://github.com/Nanromii/team_16_no_1/issues/4) | [tuan-hoang-le](https://github.com/tuan-hoang-le) | `feat/t2-a01-auth-session` — [PR #16](https://github.com/Nanromii/team_16_no_1/pull/16) | Không | **Completed** — [46/46 CLI, HTTP session](<docs/checkpoints/t2-a01-auth-session.md>) | [T2](https://github.com/Nanromii/team_16_no_1/milestone/1) |
| [T2-A02 · #5 — Đăng nhập và đăng xuất](https://github.com/Nanromii/team_16_no_1/issues/5) | [tuan-hoang-le](https://github.com/tuan-hoang-le) | `feat/t2-a02-login-logout` — [PR #26](https://github.com/Nanromii/team_16_no_1/pull/26) | [A01 #4](https://github.com/Nanromii/team_16_no_1/issues/4), [C01 #10](https://github.com/Nanromii/team_16_no_1/issues/10) | **Completed** — [54/54 CLI, 14 ảnh demo Vue](<docs/checkpoints/t2-a02-login-logout.md>) | [T2](https://github.com/Nanromii/team_16_no_1/milestone/1) |
| [T2-A03 · #6 — Header, menu và khung trang chủ](https://github.com/Nanromii/team_16_no_1/issues/6) | [tuan-hoang-le](https://github.com/tuan-hoang-le) | `feat/t2-a03-header-home` — [PR #29](https://github.com/Nanromii/team_16_no_1/pull/29) | [A02 #5](https://github.com/Nanromii/team_16_no_1/issues/5) | **Completed** — PR #29 merged `c7f3d7f`, #6 Closed; review B đã có phản hồi/sửa, CI `652c5d4` và main xanh; 51 unit, 39 browser shell, B03 18 mock + 18 real ([bằng chứng](<docs/checkpoints/t2-a03-header-home.md>)) | [T2](https://github.com/Nanromii/team_16_no_1/milestone/1) |
| [T2-B01 · #7 — Helper upload ảnh dùng chung](https://github.com/Nanromii/team_16_no_1/issues/7) | [Snowyn-856](https://github.com/Snowyn-856) | `feat/t2-b01-image-upload` — [PR #17](https://github.com/Nanromii/team_16_no_1/pull/17) | Không | **Completed** — [48/48 CLI, multipart](<docs/checkpoints/t2-b01-image-upload.md>) | [T2](https://github.com/Nanromii/team_16_no_1/milestone/1) |
| [T2-B02 · #8 — No2: Tìm kiếm và quản lý danh sách phòng học](https://github.com/Nanromii/team_16_no_1/issues/8) | [Snowyn-856](https://github.com/Snowyn-856) | `feat/t2-b02-classroom-search` — [PR #22](https://github.com/Nanromii/team_16_no_1/pull/22) | [A01 #4](https://github.com/Nanromii/team_16_no_1/issues/4), [C01 #10](https://github.com/Nanromii/team_16_no_1/issues/10) | **Completed** — [52/52 PHP, 35/35 Node, Chrome](<docs/checkpoints/t2-b02-classroom-search.md>) | [T2](https://github.com/Nanromii/team_16_no_1/milestone/1) |
| [T2-B03 · #9 — No3: Đăng ký phòng học](https://github.com/Nanromii/team_16_no_1/issues/9) | [Snowyn-856](https://github.com/Snowyn-856) | `feat/t2-b03-classroom-create` | [A01 #4](https://github.com/Nanromii/team_16_no_1/issues/4), [B01 #7](https://github.com/Nanromii/team_16_no_1/issues/7), [C01 #10](https://github.com/Nanromii/team_16_no_1/issues/10) | **Completed** — [PR #28](https://github.com/Nanromii/team_16_no_1/pull/28) merged `615ccc3`, #9 Closed; 5/5 thread resolved, CI xanh; 414 HTTP/DB, 52 No2, 48 B01, Chrome 18 mock + 18 real chạy lại đạt ([checkpoint No3](<docs/checkpoints/t2-b03-classroom-create.md>)) | [T2](https://github.com/Nanromii/team_16_no_1/milestone/1) |
| [T2-C01 · #10 — API client Vue dùng chung](https://github.com/Nanromii/team_16_no_1/issues/10) | [Nanromii](https://github.com/Nanromii) | `feat/t2-c01-api-client` — [PR #15](https://github.com/Nanromii/team_16_no_1/pull/15) | Không | **Completed** — [26/26 test client, smoke GET](<docs/checkpoints/t2-c01-api-client.md>) | [T2](https://github.com/Nanromii/team_16_no_1/milestone/1) |
| [T2-C02 · #11 — No5: Tìm kiếm và quản lý danh sách loại thiết bị](https://github.com/Nanromii/team_16_no_1/issues/11) | [Nanromii](https://github.com/Nanromii) | `feat/t2-c02-device-type-search` — [PR #20](https://github.com/Nanromii/team_16_no_1/pull/20) | [A01 #4](https://github.com/Nanromii/team_16_no_1/issues/4), [C01 #10](https://github.com/Nanromii/team_16_no_1/issues/10) | **Completed** — checklist/test/merge/Closed đã đối chiếu | [T2](https://github.com/Nanromii/team_16_no_1/milestone/1) |
| [T2-C03 · #12 — No6: Đăng ký loại thiết bị](https://github.com/Nanromii/team_16_no_1/issues/12) | [Nanromii](https://github.com/Nanromii) | `feat/t2-c03-device-type-create` — [PR #19](https://github.com/Nanromii/team_16_no_1/pull/19) | [A01 #4](https://github.com/Nanromii/team_16_no_1/issues/4), [C01 #10](https://github.com/Nanromii/team_16_no_1/issues/10) | **Completed** — [hồi quy ghép C02/C03](<docs/checkpoints/t2-c03-device-type-create.md>) | [T2](https://github.com/Nanromii/team_16_no_1/milestone/1) |
| [T2-ALL01 · #13 — Tích hợp, kiểm thử và nghiệm thu T2](https://github.com/Nanromii/team_16_no_1/issues/13) | [tuan-hoang-le](https://github.com/tuan-hoang-le), [Snowyn-856](https://github.com/Snowyn-856), [Nanromii](https://github.com/Nanromii) | `test/t2-integration` | Toàn bộ chín Issue: [#4](https://github.com/Nanromii/team_16_no_1/issues/4), [#5](https://github.com/Nanromii/team_16_no_1/issues/5), [#6](https://github.com/Nanromii/team_16_no_1/issues/6), [#7](https://github.com/Nanromii/team_16_no_1/issues/7), [#8](https://github.com/Nanromii/team_16_no_1/issues/8), [#9](https://github.com/Nanromii/team_16_no_1/issues/9), [#10](https://github.com/Nanromii/team_16_no_1/issues/10), [#11](https://github.com/Nanromii/team_16_no_1/issues/11), [#12](https://github.com/Nanromii/team_16_no_1/issues/12) | **Completed** — A/B/C đã xác nhận nghiệm thu; 64 bước pass, UX/hồi quy và hồ sơ tại [PR #31](https://github.com/Nanromii/team_16_no_1/pull/31) / [biên bản](<docs/checkpoints/t2-integration.md>) | [T2](https://github.com/Nanromii/team_16_no_1/milestone/1) |

**Điều kiện bắt đầu bắt buộc cho từng tiên quyết:** (1) hoàn tất checklist, (2) đã kiểm thử và có bằng chứng, (3) PR liên kết đã merge vào `main`, (4) Issue đã Closed trên GitHub. Phải đạt **cả bốn** cho **tất cả** tiên quyết trước khi tạo branch và bắt đầu triển khai Issue phụ thuộc. Push branch, mở PR, CI xanh hoặc chỉ đóng Issue thủ công không đủ.

Checklist GitHub đã hoàn tất theo xác nhận của chủ repo (tổng mục 11–13; riêng triển khai và kiểm thử ở mục 11–12): **#4: 22/22 (16/16)**, **#7: 23/23 (17/17)**, **#10: 24/24 (18/18)**. Đây là số ô đã chọn, không phải số test đạt. Xác nhận bàn giao và review theo checklist không đồng nghĩa với log công khai; chẳng hạn PR #16 không hiển thị review của B.

- **#5/#6/#9 Completed:** #5 qua PR #26 `e1e7442`, #6 qua PR #29 `c7f3d7f`, #9 qua PR #28 `615ccc3`; cả ba Closed, CI HEAD xanh, bằng chứng ở checkpoint. Audit ngày 20/12 đồng bộ các ô nghiệm thu còn sót của #6/#9 sau merge. Không ghi “B approve” cho PR #26 vì không có review công khai; #29 có review comment B và phản hồi xử lý, không có approval mới.
- **#8/#11/#12 Completed** sau review/test/PR merge/Closed. Phân biệt số ô: #8 có **28/28 mục 11–13** (14 triển khai + 8 kiểm thử + 6 nghiệm thu), **30/30** nếu tính cả dependency; #11 là **27/27** hoặc **29/29**, #12 là **26/26** hoặc **28/28**. Đây không phải số test. Xem [ma trận đủ bốn điều kiện, kiểm tra chạy mới và giới hạn](<docs/checkpoints/t2-readiness-audit.md>).
- **#13 Completed:** nghiệm thu A/B/C theo xác nhận chủ repo ngày 20/12, demo 64 bước pass, hoàn thiện UI/UX/docs/checklist tại PR #31. Việc mở lại issue lúc bắt đầu ALL01 là lịch sử, không phải trạng thái hiện tại.
- Khi hoàn thành một Issue, xác nhận checklist/test/PR merge/Closed, kiểm tra lại **mọi** tiên quyết của Issue kế tiếp rồi mới cập nhật checklist phụ thuộc và gỡ `blocked` thủ công.
- Có quan hệ **Issue Dependencies gốc của GitHub** cùng các liên kết/checklist và label `blocked` (21 quan hệ tiên quyết). Quan hệ gốc không tự kiểm tra đủ bốn điều kiện hoặc khóa thao tác tạo branch; không thêm GitHub Actions quản lý phụ thuộc.
- Mỗi Issue đã có 15 mục thống nhất: người nhận/reviewer, phạm vi/ngoài phạm vi, tài liệu, gate, checklist triển khai/kiểm thử, nghiệm thu, ảnh hưởng và quy trình Git/PR. Mỗi PR nghiệp vụ sau này dùng `Closes #<số-Issue>`, kết quả test, hai check CI xanh và review theo quy trình hiện tại.
- Không chọn checkbox BB/checkpoint chỉ vì đã tạo Issue. Riêng mục chạy máy A/B/C được tích theo xác nhận/quy ước của chủ repo; T2-06 hoàn thành theo cách giảng viên chấm trực tiếp repo public/main, không yêu cầu thêm bằng chứng gửi bài.

#### Sơ đồ phụ thuộc T2

Mũi tên đi từ **tiên quyết → công việc chờ**; ALL01 yêu cầu đủ cả chín Issue cá nhân, không chỉ các nút cuối.

```mermaid
flowchart LR
  A01["T2-A01 · #4 · Completed"] --> A02["T2-A02 · #5 · Completed"]
  C01["T2-C01 · #10 · Completed"] --> A02
  A02 --> A03["T2-A03 · #6 · Completed"]
  A01 --> B02["T2-B02 · #8 · Completed"]
  C01 --> B02
  A01 --> B03["T2-B03 · #9 · Completed"]
  B01["T2-B01 · #7 · Completed"] --> B03
  C01 --> B03
  A01 --> C02["T2-C02 · #11 · Completed"]
  C01 --> C02
  A01 --> C03["T2-C03 · #12 · Completed"]
  C01 --> C03
  A01 --> ALL["T2-ALL01 · #13 · Completed"]
  A02 --> ALL
  A03 --> ALL
  B01 --> ALL
  B02 --> ALL
  B03 --> ALL
  C01 --> ALL
  C02 --> ALL
  C03 --> ALL
```

### T4 — Cuối tuần 4, ngày tính theo kế hoạch 03/01/2027

**Phạm vi cộng dồn:** giữ chức năng T2; A hoàn thiện quên/reset mật khẩu, quản lý user, đăng ký/kích hoạt và email thật; B đủ phòng/thiết bị/lịch sử BB; C đủ loại thiết bị và tìm/mượn/trả BB. Các ca khó phải chạy được T4.

| Issue T4 đang triển khai | Chủ / reviewer | Branch / gate | Trạng thái |
|---|---|---|---|
| [T4-B03 #37](https://github.com/Nanromii/team_16_no_1/issues/37) — No9/No10 | B Snowyn-856 / C Nanromii | #13 + #36 đủ4 gate; `feat/t4-b03-device-create-edit` | **In Progress**; [PR55](https://github.com/Nanromii/team_16_no_1/pull/55), [checkpoint/test26/12](<docs/checkpoints/t4-b03-device-create-edit.md>); sửa review, chưa merge/smoke main/Closed |
| [T4-C01 #38](https://github.com/Nanromii/team_16_no_1/issues/38) — No7 | C Nanromii / A tuan-hoang-le | #13; `feat/t4-c01-device-type-edit` | **Completed / Closed**; [PR43](https://github.com/Nanromii/team_16_no_1/pull/43) merged `19a954f`, CI/review COMMENTED/smoke mới/checklist19/19 ở [checkpoint](<docs/checkpoints/t4-c01-device-type-edit.md>) |
| [T4-C02 #39](https://github.com/Nanromii/team_16_no_1/issues/39) — No16 | C Nanromii / A tuan-hoang-le | #13; `feat/t4-c02-user-device-search` | **Completed / Closed**; [PR44](https://github.com/Nanromii/team_16_no_1/pull/44) merged `92efc8f`, CI/review COMMENTED/smoke mới/checklist20/20 ở [checkpoint](<docs/checkpoints/t4-c02-user-device-search.md>) |
| [T4-C03 #40](https://github.com/Nanromii/team_16_no_1/issues/40) — No17/18 | C Nanromii / A tuan-hoang-le | **#13 + #39**, không C01/B; `feat/t4-c03-borrow-return` | **In Progress**; [test/docs](<docs/checkpoints/t4-c03-borrow-return.md>); [PR #47](https://github.com/Nanromii/team_16_no_1/pull/47) Open; chờ CI HEAD cuối/review A/merge/smoke main/Closed |
| [T4-B02 #36](https://github.com/Nanromii/team_16_no_1/issues/36) — No8/No11 | B Snowyn-856 / C Nanromii | #13; `feat/t4-b02-device-list-history` | **Completed / Closed**, [PR50](https://github.com/Nanromii/team_16_no_1/pull/50) merged7c0e67f; CI feature/main và smoke exact-main PASS; [No8](<docs/checkpoints/t4-b02-device-list.md>) / [No11](<docs/checkpoints/t4-b02-history.md>) |
| [T4-B03 #37](https://github.com/Nanromii/team_16_no_1/issues/37) — No9/No10 | B Snowyn-856 / C Nanromii | #13 + #36 đủ4 gate; chưa tạo branch | **Ready — chưa bắt đầu**, bỏ nhãn blocked; checkbox nghiệp vụ giữ trống |

- [ ] **T4-01**: hoàn thành nghiệp vụ BB T4 A/B/C — **phần C01/C02 Completed; C03 local triển khai/kiểm thử, gate cuối chưa đủ**. Không tick toàn T4 khi A/B chưa đủ.
- [ ] **T4-02**: chứng minh gửi email kích hoạt/reset thật; chỉ gửi reset khi admin xác nhận yêu cầu — **Chưa bắt đầu**.
- [ ] **T4-03**: demo mượn đồng thời chỉ một lượt thành công, vượt giờ/trả hộ/trả lặp — **phần C03 branch đã kiểm thật** qua427 assertions HTTP/DB/khóa và browser23; [PR #47](https://github.com/Nanromii/team_16_no_1/pull/47) Open; chưa review A/merge/smoke main hoặc nghiệm thu ALL01, không tick gate gộp.
- [ ] **T4-04**: nộp bản PHP + Vue đã ghép và SQL/dữ liệu mẫu cùng repo — **phần C01/C02 đã main, C03 tại [PR #47](https://github.com/Nanromii/team_16_no_1/pull/47) Open, chưa merge**, schema/seed không đổi, ghi dữ liệu loan/ảnh phase1/2; chưa merge hoặc bản ghép T4 nghiệm thu.
- [ ] **T4-05**: review/tích hợp/nghiệm thu và hồ sơ T4 — C01/C02 đủ gate; C03 [PR #47](https://github.com/Nanromii/team_16_no_1/pull/47) Open, còn review A/CI HEAD cuối/merge/smoke main/Closed; #41 vẫn blocked. Không tick checklist gộp.

### T5 — Mốc nộp cuối nhóm 16: Chủ nhật 10/01/2027

Nhóm chọn cuối tuần 5, ngay trước ngày thi **14/01/2027**, làm mốc nộp cuối. Chưa có giờ chốt nộp và chưa coi đây là hạn chính thức đã được giảng viên xác nhận.

**Phạm vi cộng dồn:** toàn bộ BB; thêm hồ sơ user (A) và tổng quan admin (C), sửa lỗi/kiểm thử toàn hệ thống. NC không bắt buộc, không dùng thay cho BB chưa hoàn thiện.

- [ ] **T5-01**: hoàn tất toàn bộ 27 điểm khối lượng BB, gồm No15 và tổng quan admin; đối chiếu từng checkbox A/B/C — **Chưa bắt đầu**.
- [ ] **T5-02**: nộp mã nguồn cuối PHP + Vue, SQL/dữ liệu mẫu và hướng dẫn cài/chạy, cấu hình và tài khoản demo (không dùng bí mật thật) — **Chưa bắt đầu**.
- [ ] **T5-03**: nộp checklist BB/NC rõ mục đã làm/chưa làm, kết quả kiểm thử và lỗi còn lại nếu có — **Chưa bắt đầu**.
- [ ] **T5-04**: nộp báo cáo cuối kỳ và đóng góp từng thành viên, dẫn chứng issue/PR/commit do nhóm thực hiện — **Chưa bắt đầu**.
- [ ] **T5-05**: demo nghiệm thu **thiết bị → mượn → trả → lịch sử/tổng quan** — **Chưa bắt đầu**.
- [ ] **T5-06**: nghiệm thu các ca bắt buộc: cùng thiết bị mượn đồng thời, vượt giờ tối đa, trả hộ người khác, trả lặp — **Chưa bắt đầu**.
- [ ] **T5-07**: review chéo cuối A → C, B → A, C → B; xác minh clone mới cài/chạy được theo README — **Chưa bắt đầu**.

## 10. Sổ kiểm thử và vướng mắc để nhóm cập nhật

Các kiểm tra riêng của helper/client ở mục 9 chưa thay thế kiểm thử tích hợp Vue → PHP → DB.

- [x] **KT-01-T2 — A/B/C**: guest/User bị chặn route/API Admin; login/logout, tài khoản khóa/chưa kích hoạt/ngừng hoạt động và session đã nghiệm thu, hồi quy — **Hoàn thành**.
- [ ] **KT-01-T4/T5**: **Đã kiểm phần C, chưa toàn T4/T5** — C03 đã kiểm Guest/Admin/Userstatus0/2 và CSRF thiếu/sai trên API riêng; không nghiệm thu UI quản trị user A. [Bằng chứng C03](<docs/checkpoints/t4-c03-borrow-return.md>).
- [ ] **KT-02 — B/C, T4/T5**: thiết bị hỏng không cho user mượn; phòng/loại/thiết bị có ràng buộc không bị xóa sai — **Đã kiểm phần C, chưa toàn T4/T5**: hỏng/borrowed bị409, room missing422, type/device current locks, privacy/fakeIDs403/422 có test; B sửa/xóa là protocol fixture chưa endpoint thật. [Bằng chứng C03](<docs/checkpoints/t4-c03-borrow-return.md>).
- [ ] **KT-03**: **Đã kiểm phần C, chưa toàn T4/T5** — C03 real hai HTTP workers/two Users cùng mượn:201+409, chỉ1 lượt mở; max_hours/C01 PUT và B edit/transfer/delete protocol fixture được thử; B endpoint thật chờ ALL01. [Bằng chứng C03](<docs/checkpoints/t4-c03-borrow-return.md>).
- [ ] **KT-04**: **Đã kiểm phần C, chưa toàn T4/T5** — C03 trả đúng chủ1 lần, own-open conditional UPDATE, concurrent200+404; DB/file fault sau ghi dở rollback/cleanup; browser lostresponse không retry. Chưa toàn hệ thống. [Bằng chứng C03](<docs/checkpoints/t4-c03-borrow-return.md>).
- [ ] **KT-05 — B/C, T4/T5**: lịch sử và tổng quan phản ánh đúng sau mượn/trả; lọc/phân trang không sai dữ liệu — **mới kiểm dữ liệu loan/ảnhphase1/2/returned_date đã commit, No16 count/trạng thái và bàn giao schema cho B**. Chưa endpoint History B/dashboard thật, giữ chưa tick; fixture không thay nghiệm thu này. [Bằng chứng C03](<docs/checkpoints/t4-c03-borrow-return.md>).
- [ ] **KT-06 — A, B review, T4/T5**: token kích hoạt sai/hết hạn/đã dùng, quên/reset và gửi email thất bại được xử lý đúng — **Chưa bắt đầu**.
- [x] **KT-07-T2 — A/B/C**: validate form thật, giữ dữ liệu/Sửa lại, ảnh sai định dạng/quá 2 MiB, create/xóa và thông báo lỗi đã demo pass; hồi quy upload/rollback/JSON 413 đạt, không đưa secret vào Git — **Hoàn thành**.
- [ ] **KT-07-T4/T5 — A/B/C**: test lại ảnh/validate các form và nghiệp vụ mới — **đã kiểm phần C**: No7 validation; No17/18 ảnhjpg/jpeg/png≤5MiB, exact5MiB/GIF/fakeMIME/missing/tooLarge, rollback/file failure và state/UI thật; helper/upload T2 regression pass. Chưa các form A/B T4 hay tích hợp toàn hệ thống. [Bằng chứng C03](<docs/checkpoints/t4-c03-borrow-return.md>).

| Vấn đề cần theo dõi | Người xử lý | Hướng xử lý / bằng chứng | Trạng thái |
|---|---|---|---|
| Cài đặt môi trường trên máy của từng thành viên | A/B/C | Đã ghi nhận theo xác nhận/quy ước chủ repo ngày 20/12: hoàn tất issue cá nhân được tính đã chạy trên máy mình; không yêu cầu log riêng, không coi CI là log từng máy | Hoàn thành |
| Hạn nộp checkpoint chính thức và giờ chốt nộp | A/B/C | Nhóm chọn T5 vào Chủ nhật 10/01/2027 trước ngày thi 14/01/2027; T2/T4 theo lịch tuần; chờ thông báo giảng viên nếu có điều chỉnh hoặc giờ nộp cụ thể | Chưa bắt đầu |
| Bàn giao A01/B01/C01 | A/B/C | Chủ repo xác nhận B/C nhận auth, A/C nhận upload và A/B nhận hướng dẫn client. Xem checklist và các hồ sơ kiểm thử ở mục 9. | Hoàn thành |

Khi phát sinh lỗi, thêm dòng có mã việc liên quan, bước tái hiện, chủ sở hữu, mốc xử lý và link PR. Không đổi checkbox thành hoàn thành khi chỉ mới tạo nhánh hoặc bắt đầu viết mã.

### Đóng góp riêng T4-C02 #39 — lịch sử20/12 trước chốt gate

> Những câu In Progress/chưa bắt đầu/C03 disabled/Blocked bên dưới là snapshot thời điểm ghi20/12 hoặc sync trước merge21/12, không phải hiện hành. Xem bảng issue và mục đồng bộ21/12 sau đây.

- **In Progress** trên `feat/t4-c02-user-device-search`, owner C, reviewer A — tuan-hoang-le; [checkpoint C02](<docs/checkpoints/t4-c02-user-device-search.md>) ghi test local, ảnh, giới hạn và checklist dự kiến GitHub. Push/tạo PR đã được chủ repo ủy quyền; [PR/CI của branch](https://github.com/Nanromii/team_16_no_1/pulls?q=is%3Apr+head%3Afeat%2Ft4-c02-user-device-search), còn chờ xác minh CI/review/merge/Closed.
- CH-06-T4/T5, C-RV-T4/T5, T4-01/04/05: C02 đóng góp API/User route/docs/test/bàn giao một phần; các ô gộp ở trên giữ chưa tích, không nhận toàn T4 đã hoàn tất.
- KT-01-T4/T5, KT-02, KT-05, KT-07-T4/T5: đã kiểm phần đọc No16 (quyền/ẩn đồ hỏng, filter/count/ảnh/session), **chưa** nghiệm thu UI khóa tài khoản, writer/khóa cạnh tranh, history/tổng quan hoặc upload mới. KT-03/04, C-BB-05/06 giữ chưa bắt đầu: nút disabled không phải mượn/trả.
- Snapshot C02 ban đầu không mang mã/bằng chứng C01 chưa merge vào branch C02. Ngày21/12, C01/PR #43 đồng bộ main `92efc8f` (PR #44 đã MERGED, #39 CLOSED) để giải quyết conflict, giữ đầy đủ C02 và chạy lại unit/shell No7 + No16; không suy từ merge/Closed riêng lẻ rằng mọi gate Completed của C02 đã được audit.

### Đồng bộ C01/C02/C03 hiện hành — 21/12/2026 (UTC+7)

Đã đọc trực tiếp GitHub #13/#38/#39/#40, PR43/44 và native dependencies. Main sạch19a954f có cả PR44/92efc8f; fetch + ff-only, không lấy branch chưa merge. Chủ repo xác nhận C01/C02 đã chốt trong yêu cầu C03; nguồn review/CI/test/smoke mới phân biệt rõ tại checkpoint từng issue, không giả approval hoặc máy A/B. C01 checklist19/19, C02 checklist20/20 được đối chiếu; historical counts/trạng thái được giữ có nhãn thời điểm.

C03 #40 chuyển native **In progress** khi bắt đầu trên branch đúng từ main trên. DB/PHP/Vue No17/18 có thật, không chỉ kế hoạch; mã/doc/test đã push và mở [PR #47](https://github.com/Nanromii/team_16_no_1/pull/47) theo ủy quyền20:43 UTC+7; CI HEAD cuối/review A/merge/smoke main/Closed chưa đủ nên **không Completed**. C-BB05/06 và toàn bộ checklist gộp CH-06-T4/T5, C-RV-T4/T5, T4-01/03/04/05, KT liên quan giữ chưa tick, chỉ ghi đóng góp C đã đạt. Không thay trạng thái A/B, không gỡ blocked ALL01#41.

[Checkpoint C03](<docs/checkpoints/t4-c03-borrow-return.md>): ma trận expected/actual, môi trường đúng runtime, DB/API/upload/session biệt lập; real two-worker borrow/return và C01 endpoint, B protocol fixture không phải endpoint thật; browser/No7/No16/Header/client/upload regression, lệnh chạy lại/cleanup/gate còn lại. No16 action bật trên **C03 branch**, không suy ra đã có trên main.

### Follow-up C03 — 23/12/2026

A đã review COMMENTED ngày22/12; ba nhóm góp ý hợp lý đã sửa bằng các commit `ec74058`/`8af0478`/`5514778`. Đã merge main `d4d8638` vào nhánh qua `6e809e0`, xử lý5 conflict giữ cả No4/No7/No16/No17/No18 và hồ sơ A/B. Test mới trên bản ghép: unit89/89, build54modules, lint38PHP, C03 HTTP/DB427, browserC03 28 + No4 28, auth46/upload48/login54/mail67 PASS. [Checkpoint C03 mục10](<docs/checkpoints/t4-c03-borrow-return.md#10-xử-lý-review-và-đồng-bộ-main--23122026-utc7>) phân loại test thật/injection và giới hạn. PR47 vẫn Open/#40 InProgress; CI HEAD sau push phải kiểm mới, không nhận APPROVED hoặc merge PR vào main/Closed/Completed. Các số/ngữ cảnh ngày21/12 bên trên là lịch sử; không tick ALL01/T4/T5.

### Đóng góp riêng T4-A01 #32 (không tích các mục gộp)

- **Completed** — [PR #45](https://github.com/Nanromii/team_16_no_1/pull/45) từ `feat/t4-a01-shared-mail` (owner A — `tuan-hoang-le`, reviewer B — `Snowyn-856`) đã sửa theo review, CI xanh và merge vào `main` (`54008be`, [CI main xanh](https://github.com/Nanromii/team_16_no_1/actions/runs/50974797943)), smoke bản ghép `main` đạt (`19/19` PHP lint `final-api`, `67/67` `tests/mail_check.php`, `vite build` `49 modules` trong `569ms`) và Issue `#32` đã `Closed`. Tài liệu tích hợp tại [docs/mail-integration.md](<docs/mail-integration.md>), hồ sơ kiểm chứng tại [docs/checkpoints/t4-a01-shared-mail.md](<docs/checkpoints/t4-a01-shared-mail.md>).
- T4-02, T4-04, T4-05, KT-06: T4-A01 bàn giao helper gửi email SMTP dùng chung (`final-api/app/common/mail.php`), mẫu cấu hình không chứa bí mật (`.env.mail.example`) và bộ kiểm thử CLI (`tests/mail_check.php`, `tests/mail_live_smoke.php`) làm nền cho T4-A02 (#33) và T4-A03 (#34); giữ nguyên các ô gộp `T4-01…05` và `KT-06` chưa tích vì hoàn thành helper không đồng nghĩa A02/A03 hay toàn T4 đã hoàn tất.

### Đóng góp riêng T4-A02 #33 (không tích các mục gộp)

- **In Progress** trên `feat/t4-a02-user-management-reset`, owner A — `tuan-hoang-le`, reviewer B — `Snowyn-856`; hồ sơ kiểm chứng tại [docs/checkpoints/t4-a02-user-management-reset.md](<docs/checkpoints/t4-a02-user-management-reset.md>).
- T4-01, T4-02, T4-04, T4-05, KT-01-T4/T5, KT-06: triển khai No1 quên mật khẩu (`forgot_password.php`, `#/forgot-password`) và No12 quản lý user (`users.php`, `user_status.php`, `user_reset_password.php`, `#/users`, khóa/mở khóa thu hồi phiên, chặn xóa có ràng buộc, reset mật khẩu gửi email thật qua A01 và rollback khi lỗi); giữ nguyên các ô gộp chưa tích cho tới khi hoàn tất kiểm thử, review, merge và nghiệm thu T4.

### Đóng góp riêng T4-A03 #34 (không tích các mục gộp)

- **In Progress** trên `feat/t4-a03-register-activate` (đã đồng bộ `main` `ad3e305` sau khi PR `#49` T4-A02 được merge), owner A — `tuan-hoang-le`, reviewer B — `Snowyn-856`; hồ sơ kiểm chứng tại [docs/checkpoints/t4-a03-register-activate.md](<docs/checkpoints/t4-a03-register-activate.md>).
- T4-01, T4-02, T4-04, T4-05, KT-06, KT-07-T4/T5: triển khai No13 đăng ký 3 bước (`register.php`, `#/register`, validate chỉ đọc, avatar tùy chọn, thay thế nguyên tử tài khoản `status=0` quá 24h, gửi email kích hoạt thật qua A01 và rollback/dọn tệp khi lỗi) và No14 kích hoạt (`activate.php`, `#/activate?token=...`, token một lần `200`/`400`/`410`); giữ nguyên các ô gộp chưa tích cho tới khi hoàn tất kiểm thử, review, merge và nghiệm thu T4.
