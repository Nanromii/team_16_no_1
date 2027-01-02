# PROGRESS — Nhóm 16 — No1: Quản lý mượn và trả thiết bị

> **Hiện trạng 02/01/2027 (UTC+7):** toàn bộ feature BB đã có trên main, gồm No15 qua PR77/main `1dfcb7f`/#59 Closed và Tổng quan qua PR70/#60 Closed. T5-ALL01 #69 đang kiểm chứng tích hợp/hồ sơ, **chưa Completed** trước review/CI/merge/smoke/Closed. CSV PR80 đã merged main `99ed16d`/#64 Closed; không còn PR77/80 OPEN. Batch #61 đã triển khai trên [PR84](https://github.com/Nanromii/team_16_no_1/pull/84), In Progress review/test/docs, chưa merge/smoke main/Closed; live inbox #67 vẫn thiếu (Closed thủ công không đủ nghiệm thu). Viewer PR83 đã merge main `ad473d7`, #68 Closed; không nhận smoke mới của viewer trong lượt batch này. [Ma trận trạng thái, kết quả mới và giới hạn](<docs/checkpoints/t5-final-acceptance.md>). Nghiệm thu sau toàn bộ NC theo [T5-ALL02 #81](https://github.com/Nanromii/team_16_no_1/issues/81), không chặn BB.

> **T5-B01 #62 — 30/12/2026:** [PR #73](https://github.com/Nanromii/team_16_no_1/pull/73) đã merge main `db79eeb`, #62 Closed. No9 tạo1–10ảnh giữ tương thích1ảnh; [matrix/bằng chứng](<docs/checkpoints/t5-b01-device-multi-image-create.md>) ghi kết quả trước merge trên runtime pin. Chưa ghi nhận smoke main mới trong lượt xử lý PR71, không tự nhận Completed.
>
> **Baseline T4 — 26/12/2026 (lịch sử, không bao gồm T5-C01):** [PR #56](https://github.com/Nanromii/team_16_no_1/pull/56) đã merge main **`02ba1db`**, #41 **Closed**; CI HEAD6f03b6f và main/run51942550228 SUCCESS. Đã kiểm riêng exact-main02ba1db: **2641 HTTP/PDO +49 browser PASS**. Không còn blocked/chờ PR/merge T4. PR56 không có review mới (`reviews=[]`), không ghi giả A APPROVED. **Tại snapshot T4 ngày26/12, T5 chưa triển khai.** Tổng quan Admin sau đó đã merge PR70/main1297af4 và #60 Closed; popup mượn T5-C02 sau đó Completed qua PR71/main `8680a90`/#65 Closed; Tại snapshot này No15/NC khác chưa làm; trạng thái sau đó theo ma trận T5 ở đầu tài liệu. Đợt bổ sung docs/checklist T4 tiếp tục tại [#57](https://github.com/Nanromii/team_16_no_1/issues/57) / [PR58](https://github.com/Nanromii/team_16_no_1/pull/58), không phải T5-ALL.

> **Snapshot lịch sử 30/12/2026 UTC+7 (trạng thái mới xem đầu tài liệu):** [T5-C01 #60](<docs/checkpoints/t5-c01-admin-overview.md>) Completed/main1297af4, #60 Closed. [T5-C04 #67](<docs/checkpoints/t5-c04-overdue-reminder.md>) **đã merge kỹ thuật, In Progress nghiệm thu**: [PR #72](https://github.com/Nanromii/team_16_no_1/pull/72) merged main`0005cb6`; A review COMMENTED, CI HEAD/main SUCCESS2/2, smoke exact-main **65 reminder +15 CLI/HTTP PASS**. **Live inbox chưa nghiệm thu;  #67 Closed thủ công, live acceptance còn mở, chưa Completed; không bật lịch/gửi thật.** [Runbook](<docs/overdue-reminder.md>). Các snapshot T2/T4/T5/B01, số test và checkbox lịch sử bên dưới giữ đúng thời điểm; không phải rerun hoặc trạng thái C04 hiện tại.

## 1. Tổng quan và nguồn yêu cầu

- **Nhóm 16**, gồm **A — Hoàng Lê Tuấn (`tuan-hoang-le`)**, **B — Vũ Thu Hằng (`Snowyn-856`)**, **C — Vũ Quang Nam (`Nanromii`)**. Danh tính và liên hệ đã có trong [README](<README.md#1-thành-viên-nhóm-16>).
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

Các số test trong checklist cá nhân mục3–6 thuộc đúng hồ sơ/ngày/SHA được dẫn, **không phải rerun ALL01** trừ nơi ghi rõ mới26/12. Checkbox Completed cá nhân không hoàn thành gate tổng T4; mục9 T4 là nguồn snapshot/kết quả mới.

Các nhãn tiếng Việt ở checklist dài hạn bên dưới vẫn được giữ để không thay đổi kế hoạch T4/T5: `Chưa bắt đầu` chưa phân biệt Ready/Blocked (xem bảng Issues T2); `Đang thực hiện` tương ứng In Progress; `Hoàn thành` chỉ tương ứng Completed khi đủ bằng chứng. Việc tạo Issue, push branch, mở PR hoặc CI xanh **không** chứng minh chức năng đã hoàn thành.

- Checkbox phản ánh kết quả hiện hành: phần T2 đã nghiệm thu; các mục T4/T5/NC chỉ chọn khi thực sự hoàn thành.
- Mỗi chức năng là một lát cắt **DB → PHP → Vue**, không chia A chỉ backend / B chỉ frontend.
- Một việc BB chỉ hoàn thành khi chạy từ Vue qua PHP xuống MySQL, kiểm tra quyền phía server, validate và xử lý lỗi theo đặc tả; không dùng dữ liệu viết cứng trên giao diện thay cho chức năng.
- Mốc **T2 / T4 / T5 là cộng dồn**. Không đẩy nghiệp vụ khó từ T4 sang T5.
- Chỉ làm NC sau khi phần BB của mình đã hoàn thành và ghép nhánh chung, ưu tiên ổn định BB cả nhóm.

## 3. Bảng phân công thành viên

| Thành viên | Họ tên / MSSV / Email / GitHub | Mảng phụ trách trọn luồng | Điểm BB | Điểm NC | Review chéo | Trạng thái nghiệp vụ (không tính helper/client) |
|---|---|---|---:|---:|---|---|
| **A** | **Hoàng Lê Tuấn**<br>MSSV: `22001653`<br>Email: `hoangletuan031004@gmail.com`<br>GitHub: `tuan-hoang-le` | Tài khoản, đăng nhập/phân quyền, quản lý user, email, hồ sơ | 10 | 1 | Review C | T2 đã nghiệm thu; BB T4 và mail đã main PR56/#41 Closed; No15 T5 đã triển khai trên PR77 merged main `1dfcb7f`/#59 Closed/Completed; B đã nhận xét qua PR comment (không có GitHub review/APPROVED); CI/smoke exact-main có nguồn, A-NC-01/#61 đã triển khai trên PR84, In Progress review/test/docs; chưa merge/smoke main/Closed |
| **B** | **Vũ Thu Hằng**<br>MSSV: `24001998`<br>Email: `yukialie2006@gmail.com`<br>GitHub: `Snowyn-856` | Phòng học, thiết bị, lịch sử mượn phía admin | 8 | 3 | Review A | T2 đã nghiệm thu; BB T4 No4/No8–11 đã main, final test và smoke main02ba1db đạt; B01 đã merge PR73/#62 Closed, chưa xác minh smoke main mới; C04 merged kỹ thuật PR72, chưa live inbox/Completed; B02 đã triển khai/merge PR79/main `bd66fb1`, chưa xác minh smoke mới, CSV đã triển khai PR80 merged main `99ed16d`/#64 Closed |
| **C** | **Vũ Quang Nam**<br>MSSV: `23001908`<br>GitHub: `Nanromii`<br>Email: `vuquangnam2005@gmail.com` | Loại thiết bị, tìm kiếm/mượn/trả phía user, tổng quan admin | 9 | 4 | Review B | T2 đã nghiệm thu; BB T4 No7/16/17/18 đã main PR56/#41 Closed; Tổng quan T5-C01 #60 Completed/PR70 merged/#60 Closed; popup mượn T5-C02 Completed/PR71 merged main `8680a90`/#65 Closed; C03 Completed PR76/#66 Closed; C04 merged kỹ thuật PR72, chưa live inbox/Completed |
| **Tổng** | **Nhóm 16 — 3 thành viên** | Đề No1 | **27** | **8** | A → C, B → A, C → B | T4 hoàn thành phần bắt buộc; T5-C01 Completed; B01 merged PR73/#62 Closed; T5-C02 Completed/PR71 merged/#65 Closed; C04 merged kỹ thuật PR72, chưa live inbox; No15 đã triển khai PR77 merged main `1dfcb7f`/#59 Closed/Completed, B đã nhận xét qua PR comment (không có GitHub review/APPROVED), CI/main smoke đã đạt; B02 đã merge PR79/main `bd66fb1`, chưa xác minh smoke mới; CSV đã triển khai PR80 merged main `99ed16d`/#64 Closed |

Thông tin thành viên được điền theo nội dung nhóm cung cấp ngày **07/12/2026**; email không thay thế username GitHub. Giữ nguyên ký hiệu A/B/C trong mã việc, điểm khối lượng và review chéo; việc điền thông tin không đánh dấu hoàn thành nghiệp vụ.

Điểm là **điểm khối lượng theo tài liệu**, tổng 35; không phải phần trăm tiến độ hoặc cam kết điểm thi. No1 của A có tổng 3 điểm BB cho cả Login + Home + quên mật khẩu, được tách checklist T2/T4 dưới đây để theo dõi, không tính điểm hai lần.

### Việc chung và phụ thuộc

C chuẩn bị bộ nền chung theo ủy quyền ngày 10/12/2026. Mỗi thành viên vẫn chịu trách nhiệm trọn luồng DB/PHP/Vue cho mảng mình theo [bàn giao](<docs/team-handoff.md>).

| Phần dùng chung | Người phụ trách | Hiện trạng / bước tích hợp |
|---|---|---|
| [SQL và dữ liệu mẫu](<database/README.md>) | **C** chuẩn bị nền, A/B kiểm tra phần mình | Schema/seed/verify đã vào `main`; xem [kiểm tra bộ nền](<docs/checkpoints/shared-foundation-check.md>) |
| Loại thiết bị mẫu và giới hạn giờ mượn | **C** | Đã có 21 loại/max_hours trong SQL; No5/No6 đã hoàn thành và kiểm thử qua màn hình, options đã bàn giao |
| [Auth, Session, CSRF](<docs/auth-integration.md>) | **A** | A01 đã merge: `GET session.php`, kiểm tra quyền và CSRF phía server. Login/logout thuộc A02 |
| Gửi email thật (`mail.php`) | **A** (theo tài liệu) | T4 mail/user/register đã merge; ALL01 test socket mới và receipt thật lịch sử tách riêng. Batch NC C04 đã main PR72/0005cb6, A review COMMENTED/CI/smoke đạt; live inbox chưa nghiệm thu/ #67 Closed thủ công, live acceptance còn mở |
| Header Vue: avatar, menu con, logout / hồ sơ | **A** | T2: khung theo quyền (A03); T5: ghép hồ sơ; C gắn tổng quan vào trang chủ admin |
| [Upload một ảnh](<docs/upload-integration.md>) | **B** | B01 đã merge: kiểm tra, lưu và dọn ảnh theo preset `avatar`, `device`, `borrow`. Không có endpoint upload riêng |
| [API client Vue](<docs/api-client.md>) | **C** | C01 đã merge: `fetch`, cookie phiên, CSRF, JSON/FormData và lỗi theo [hợp đồng](<docs/api-contract.md>) |

- [x] **CH-01 — A/B/C**: đã có thông tin, quyền truy cập và phân công; chủ repo xác nhận bàn giao cả ba phần dùng chung — **Hoàn thành** — trước T2.
- [x] **CH-02 — A/B/C**: môi trường/chạy phần cá nhân được ghi nhận hoàn thành theo xác nhận/quy ước chủ repo ngày 20/12: thành viên hoàn tất issue được tính đã chạy trên máy mình; không yêu cầu log riêng. Giữ mốc PHP 8.6.0/Node 26.14.0, không đổi yêu cầu phiên bản — **Hoàn thành**.
- [x] **CH-03 — A/B/C**: SQL/seed/fixture local được ghi nhận cùng các issue đã hoàn tất theo xác nhận chủ repo; không yêu cầu kiểm lại ba máy hoặc import lại dữ liệu — **Hoàn thành**.
- [x] **CH-04 — C**: 21 loại mẫu/max_hours có trong SQL và đã kiểm thử qua No5/No6, gồm tìm kiếm/options và giới hạn 1–168 giờ; PR #20/#19 đã merge, #11/#12 Closed — **Hoàn thành** ([đối chiếu bằng chứng](<docs/checkpoints/t2-readiness-audit.md>)).
- [x] **CH-05 — A/B/C**: đã có hợp đồng endpoint/JSON/lỗi/phân trang và chủ sở hữu; A01, B01, C01 đã merge và bàn giao — **Hoàn thành** — trước tích hợp T2.
- [x] **CH-06-T2 — A/B/C**: hướng dẫn chạy, SQL/fixture, hợp đồng API, kết quả test và biên bản tích hợp T2 đã đồng bộ — **Hoàn thành**.
- [x] **CH-06-T4 — A/B/C**: hướng dẫn/API/SQL/checklist/test T4 đã đồng bộ theo source main02ba1db/PR56/#41 Closed; đợt bổ sung docs ởPR58.
- [ ] **CH-06-T5 — A/B/C**: hồ sơ/kiểm chứng T5-ALL01 đang thực hiện, nguồn tại [ma trận T5](<docs/checkpoints/t5-final-acceptance.md>); chưa merge/nghiệm thu cuối; không gộp để che việc T4 đã xong.

## 4. Checklist A — Hoàng Lê Tuấn — Tài khoản & phân quyền

### Bắt buộc (10 điểm)

- [x] **A-BB-01 — No1, T2**: A01/A02/A03 đã hoàn thành, #4/#5/#6 Closed; login/logout thật, Header/avatar/menu/hai Home theo role, guard và CSRF/session có test hồi quy; [PR #26](https://github.com/Nanromii/team_16_no_1/pull/26)/[PR #29](https://github.com/Nanromii/team_16_no_1/pull/29) đã merge — **Hoàn thành** ([A02](<docs/checkpoints/t2-a02-login-logout.md>), [A03](<docs/checkpoints/t2-a03-header-home.md>)).
- [x] **A-BB-02 — No1, T4**: quên mật khẩu neutral/chỉ ghi cờ/rate5 trong10 phút đã main PR49/56; backend101, Accounts13 browser và final ALL01 PASS.
- [x] **A-BB-03 — No12, T4**: quản lý user/khóa/thu hồi/xóa/reset mail đã main PR49/56; backend101 PASS, inbox reset21–23/12 có nguồn lịch sử.
- [x] **A-BB-04 — No13, T4**: đăng ký ba bước/ảnh/email/expired replacement đã main PR53/56; backend90, Accounts13 browser PASS.
- [x] **A-BB-05 — No14, T4**: token một lần/hạn24h/expiry/replay/status/login đã main PR53/56, backend90 và browser Accounts13 PASS.
- [x] **A-BB-06 — No15, T5 (2 điểm)**: **Completed:** PR77 merged main `1dfcb7f`, #59 Closed; CI final HEAD `f9bc2bc` và main [53094297130](https://github.com/Nanromii/team_16_no_1/actions/runs/53094297130) SUCCESS2/2; smoke exact-main **87 profile +207 unit/build84 PASS** theo [bằng chứng hậu merge No15](https://github.com/Nanromii/team_16_no_1/issues/59#issuecomment-8275446133). B góp ý qua PR comment, đã xử lý whitespace và xác nhận runtime; không có submitted review/APPROVED mới. [Checkpoint](<docs/checkpoints/t5-a01-user-profile.md>).
- [x] **A-CH-01 — T2**: A01/A02/A03 tích hợp login/logout/Header, chặn sai vai trò và thu hồi phiên; 46 helper + 54 login/logout, 10 test session/race và 39 browser shell đã chạy lại trên bản merged — **Hoàn thành** ([bằng chứng](<docs/checkpoints/t2-readiness-audit.md>)).
- [x] **A-CH-02 — T4**: mail chung đã main PR45/56; helper71 và inbox activation/reset21–23/12 có nguồn; không gọi loopback là mail live mới.
- [x] **A-RV-T2**: review/bàn giao và nghiệm thu phần T2 hoàn tất theo xác nhận chủ repo cho A/B/C; không tự nhận có GitHub approval mới — **Hoàn thành**.
- [x] **A-RV-T4**: review cá nhân theo COMMENTED/issue comment đã xử lý, PR T4 merged/#32–41 Closed; không giả approval hoặc review mới PR56.
- [ ] **A-RV-T5**: A đã review C/T5-C01 tại PR70, C02 tại PR71 và C04 tại PR72 (COMMENTED, các góp ý hợp lệ đã xử lý); nghiệm thu/review chéo cuối toàn T5 chưa hoàn tất.

Các mục `A-CH`/`A-RV` là việc tích hợp/review, không cộng thêm điểm ngoài bảng phân công.

### Nâng cao (1 điểm, T5 tùy chọn)

- [ ] **A-NC-01**: batch xóa user chưa kích hoạt quá 1 ngày, chỉ CLI, avatar sau commit/refcheck và nhật ký UTC+7 — **In Progress trên [PR84](https://github.com/Nanromii/team_16_no_1/pull/84)**; [test/review/checklist](<docs/checkpoints/t5-a02-inactive-user-cleanup.md>), chưa merge/smoke main/Closed. Không bật scheduler.

## 5. Checklist B — Vũ Thu Hằng — Phòng học, thiết bị & lịch sử admin

### Bắt buộc (8 điểm)

- [x] **B-BB-01 — No2, T2 (1 điểm)**: tìm kiếm/phân trang phòng học theo tòa nhà/từ khóa; xóa có xác nhận, không xóa phòng có lịch sử mượn — **Hoàn thành** ([kiểm thử No2](<docs/checkpoints/t2-b02-classroom-search.md>)).
- [x] **B-BB-02 — No3, T2 (1 điểm)**: [PR #28](https://github.com/Nanromii/team_16_no_1/pull/28) merged `615ccc3`, #9 Closed; 414 HTTP/DB (gồm JSON 413 trên Apache/PHP 8.6 CGI), 52 No2, 48 B01 và Chrome 18 mock + 18 login thật chạy lại đạt trên bản merged; A03 ghép dưới Header chung — **Hoàn thành** ([checkpoint No3](<docs/checkpoints/t2-b03-classroom-create.md>)).
- [x] **B-BB-03 — No4, T4 (1 điểm)**: **Completed 22/12** — [#35 Closed](https://github.com/Nanromii/team_16_no_1/issues/35), [PR #46 merged main `d5e0894`](https://github.com/Nanromii/team_16_no_1/pull/46), [checkpoint No4](<docs/checkpoints/t4-b01-classroom-edit.md>). C review COMMENTED xử lý đủ7 ý, required CI HEAD `ebe7ac0`/main2/2 xanh; smoke exact-main lịch sử22/12 No4 HTTP/DB **212**, Chrome **28**, unit **72**, build51 modules PASS. Hồi quy No3 **414**, No2 **52**, upload/auth/login **48/46/54**, Header **39**, UI/shell **16/10**, lint31 PASS. Mục11–13 **19/19** (dependency20/20); có File/lifecycle/ID/403/double-submit/thumbnail/mobile/khóa/rollback/unlink failure. Tổng T4 đã main PR56/#41 Closed; không giữ gate pending cũ.
- [x] **B-BB-04 — No8, T4 (2 điểm)**: Completed cá nhân qua #36 Closed/PR50 merged main7c0e67f; [checkpoint](<docs/checkpoints/t4-b02-device-list.md>) giữ test lịch sử riêng. B03 #37 đã có exact-main1f70f5e HTTP2483/browser44 PASS; ALL01 đã main PR56/#41 Closed, final test và postmerge smoke đã xác nhận.
- [x] **B-BB-05 — No9, T4 (1 điểm)**: create code6/currentprefix/unique/suggestion/ba bước/ảnh đã main PR55/56; final2789CGI413/browser49 và postmerge02ba1db2641HTTP/49browser PASS.
- [x] **B-BB-06 — No10, T4 (1 điểm)**: edit free/type/flag/ảnh/parentIDs→device/unknown outcome đã main PR55/56, cùng bộ final và smoke main PASS; #37 Closed.
- [x] **B-BB-07 — No11, T4 (1 điểm)**: Completed cá nhân #36 Closed/PR50 merged; [checkpoint history](<docs/checkpoints/t4-b02-history.md>) giữ bằng chứng lịch sử. Endpoint history thật đã có, ALL01 chạy lại chuỗi đầy đủ, không chờ implementation B03/History nữa.
- [x] **B-CH-01 — T2**: B01 đã tích hợp multipart/validate/save/rollback/cleanup trong B03, 48 helper + 414 HTTP/DB đạt — **Hoàn thành**. No4/No8–10 T4 đã kiểm riêng và main PR56, không suy từ test No3.
- [x] **B-RV-T2**: review/bàn giao và nghiệm thu phần T2 hoàn tất theo xác nhận chủ repo cho A/B/C; không tự nhận có GitHub approval mới — **Hoàn thành**.
- [x] **B-RV-T4**: review cá nhân theo COMMENTED/issue comment đã xử lý, PR T4 merged/#32–41 Closed; không giả approval hoặc review mới PR56.
- [ ] **B-RV-T5**: B đã nhận xét qua PR comment (không có GitHub review/APPROVED) trên PR77/No15: không blocker chức năng, yêu cầu dọn trailing whitespace và xác nhận runtime CI; không phải APPROVED/nghiệm thu toàn T5.

### Nâng cao (3 điểm, T5 tùy chọn)

- [ ] **B-NC-01 — No9 (1 điểm)**: đăng ký1–10ảnh, tương thích `image` — **Merged / Closed — [#62](https://github.com/Nanromii/team_16_no_1/issues/62)/[PR #73](https://github.com/Nanromii/team_16_no_1/pull/73)**. Implementation, test runtime pin và docs/checklist đã hoàn thiện ngày30/12; HTTP337/writer2774/outcome17/browser66 PASS,10×2MiB+CGI413 không skip. [Nguồn/matrix/giới hạn](<docs/checkpoints/t5-b01-device-multi-image-create.md>). PR73 đã approved/merge main `db79eeb`/#62 Closed; chưa xác minh smoke exact-main mới trong lượt này, ô tổng chưa tick. Body #62 còn ô acceptance cuối cũ chưa tick; không gọi đây là thiếu gate kỹ thuật B01 hoặc suy Completed toàn T5. #63/PR79 đã merge main `bd66fb1`, dependency đã ghi nhận riêng, chưa xác minh smoke mới; #69 không được tự nghiệm thu.
- [ ] **B-NC-02 — No10 (1 điểm)**: thêm/xóa riêng từng ảnh khi sửa, giữ 1–10 ảnh cuối/thứ tự/thumbnail và tương thích BB — **Đã triển khai/merge main `bd66fb1`, 01/01/2027 UTC+7 — [#63](https://github.com/Nanromii/team_16_no_1/issues/63)/[PR79](https://github.com/Nanromii/team_16_no_1/pull/79)**. Tiên quyết #41 Closed/PR56 merged, #62 Closed/PR73 merged main `db79eeb`; label blocked của #63 đã gỡ, [ghi nhận dependency](https://github.com/Nanromii/team_16_no_1/issues/63#issuecomment-8272541494). [Contract/matrix/lệnh và gate còn mở](<docs/checkpoints/t5-b02-device-multi-image-edit.md>); source `bd45b6b`: HTTP993/writer2781/outcome28/unit197/browser34+66 PASS, có10×2MiB+JSON413 cho create/edit; read-side/cleanup/giới hạn theo checkpoint B02. PR79 đã merge main `bd66fb1`; review/CI final HEAD, smoke exact-main và #63 Closed phải đối chiếu riêng trước Completed; không bịa smoke mới. Body #62 còn ô acceptance cuối chưa tick là metadata cũ cần đối chiếu, không phủ nhận PR73 đã approved/merged và #62 Closed; không bịa smoke mới.
- [ ] **B-NC-03 — No11 (1 điểm)**: export CSV toàn bộ kết quả đúng bộ lọc, UTF-8/BOM và chống CSV injection theo đặc tả — **Đã merge PR80/main `99ed16d`, #64 Closed**; [checkpoint](<docs/checkpoints/t5-b03-history-csv.md>). Audit02/01 bổ sung filter draft đúng spec, CORS filename, 403/lifecycle, PDO unbuffered và kiểm thử thật; CI finalHEAD54feddf/run53241070310 SUCCESS2/2 và main53245081110 SUCCESS. Reviewer độc lập/smoke tích hợp xem [T5-ALL01](<docs/checkpoints/t5-final-acceptance.md>); không giả APPROVED hoặc Completed chỉ từ Closed.

## 6. Checklist C — Vũ Quang Nam — Loại thiết bị & mượn/trả

### Bắt buộc (9 điểm)

- [x] **C-BB-01 — No5, T2 (1 điểm)**: tìm kiếm/phân trang loại thiết bị; không xóa loại còn thiết bị — **Completed** qua [PR #20](https://github.com/Nanromii/team_16_no_1/pull/20), [#11 Closed](https://github.com/Nanromii/team_16_no_1/issues/11). [Review A và hồi quy ghép C03](<docs/checkpoints/t2-c02-device-type-search.md>); checklist 29/29 đã đối chiếu sau merge PR #19.
- [x] **C-BB-02 — No6, T2 (1 điểm)**: đăng ký loại thiết bị, mã 2 chữ in hoa, tên không trùng, giờ mượn tối đa 1–168, luồng ba bước — **Completed**, [#12 Closed](https://github.com/Nanromii/team_16_no_1/issues/12), checklist 28/28. [553 assertion HTTP/DB, 27 C02 và Chrome No5 ↔ No6](<docs/checkpoints/t2-c03-device-type-create.md>). Đã xử lý review A và merge [PR #19](https://github.com/Nanromii/team_16_no_1/pull/19) sau required CI xanh 2/2; login/menu thật đã nghiệm thu tại ALL01 ([biên bản](<docs/checkpoints/t2-integration.md>)).
- [x] **C-BB-03 — No7, T4 (1 điểm)**: **Completed** — [#38 Closed](https://github.com/Nanromii/team_16_no_1/issues/38), [PR43 merged main19a954f](https://github.com/Nanromii/team_16_no_1/pull/43). Owner C/reviewer A COMMENTED đã xử lý, required CI HEAD6ff3843 + main xanh; [checkpoint mục9](<docs/checkpoints/t4-c01-device-type-edit.md#9-chốt-trạng-thái-sau-merge-và-bàn-giao-c03--21122026>) đối chiếu19/19 checklist, xác nhận chủ repo và smoke exact-main lịch sử21/12: PHP/DB644, browser34, build49 modules. Không giả APPROVED.
- [x] **C-BB-04 — No16, T4 (2 điểm)**: **Completed** — [#39 Closed](https://github.com/Nanromii/team_16_no_1/issues/39), [PR44 merged main92efc8f](https://github.com/Nanromii/team_16_no_1/pull/44). [Checkpoint mục9](<docs/checkpoints/t4-c02-user-device-search.md#9-đồng-bộ-hiện-hành-39-và-bàn-giao-c03--21122026>) đối chiếu20/20 checklist, review A COMMENTED có lời đồng ý, CI HEADbe230ac/main xanh, xác nhận chủ repo + exact-main smoke6 lịch sử21/12. HTTP1248 và browserNo16 39 PASS tại snapshot branch C03 ngày21/12; nút disabled là snapshot C02 cũ, C03 đã bật route thật và merge qua PR47. Không giả approval.
- [x] **C-BB-05 — No17, T4 (2 điểm)**: User borrow/options/ảnh/currentmax/two-worker race đã main PR47/56;427HTTP+28browser và B03 endpoint integration PASS.
- [x] **C-BB-06 — No18, T4 (1 điểm)**: own-open return/server returned_date/phase2/trả hộ/lặp/unknown outcome đã main PR47/56;427HTTP+28browser, History135/browser28 và roundtrip PASS.
- [x] **C-BB-07 — Tổng quan admin, T5 (1điểm)**: #60 Closed/PR70 merged main1297af4, A review COMMENTED, checklist/test/CI HEAD/main và postmerge202HTTP/PDO+34browser có nguồn — **Completed**, không review APPROVED giả. [Checkpoint](<docs/checkpoints/t5-c01-admin-overview.md>).
- [x] **C-CH-01 — T2**: C01 đã merge sau review của A; [26/26 test client và smoke GET announcement](<docs/checkpoints/t2-c01-api-client.md>); B đã nhận hướng dẫn theo xác nhận của chủ repo — **Hoàn thành**.
- [x] **C-RV-T2**: review/bàn giao và nghiệm thu phần T2 hoàn tất theo xác nhận chủ repo cho A/B/C; không tự nhận có GitHub approval mới — **Hoàn thành**.
- [x] **C-RV-T4**: review cá nhân theo COMMENTED/issue comment đã xử lý, PR T4 merged/#32–41 Closed; không giả approval hoặc review mới PR56.
- [ ] **C-RV-T5**: T5-C01 #60 đã có A [review COMMENTED](<https://github.com/Nanromii/team_16_no_1/pull/70#pullrequestreview-6527214196>), follow-up/CI/merge/Closed hoàn tất; C02/PR71 đã xử lý review A, merge/main smoke/#65 Closed; chưa có phản hồi B mới. C04 đã có A review COMMENTED ngày30/12, đã tiếp thu; live inbox và nghiệm thu toàn T5 còn mở. Không biến lời “Approve” trong body thành GitHub APPROVED.

### Nâng cao (4 điểm, T5 tùy chọn)

- [x] **C-NC-01 — No17 (1 điểm)**: **Completed** — [#65 Closed](https://github.com/Nanromii/team_16_no_1/issues/65), [PR71 merged](https://github.com/Nanromii/team_16_no_1/pull/71) main `8680a90` ngày30/12. Popup No16/1–5ảnh, route BB, busy/unknown/applied filters/privacy đã kiểm; A review COMMENTED đã xử lý. [CI HEAD db26511](https://github.com/Nanromii/team_16_no_1/actions/runs/52728234245) / [CI main8680a90](https://github.com/Nanromii/team_16_no_1/actions/runs/52728437679) SUCCESS2/2; smoke exact-main **25unit+59outcome PASS**, tree khớp HEAD đã full regression. [Checklist/test/giới hạn](<docs/checkpoints/t5-c02-borrow-popup-multi-image.md#10-chốt-sau-merge--30122026>). Chưa có phản hồi B mới; không giả approval/nghiệm thu toàn T5.
- [x] **C-NC-02 — No18 (1 điểm)**: **Completed** — [PR76](https://github.com/Nanromii/team_16_no_1/pull/76) merged main `703efc4` ngày30/12/2026 23:31:56UTC+7, #66 Closed. Gate #41/#60/#65 đủ trước bắt đầu; A review COMMENTED đồng ý merge, rename dialog xử lý tại67dd86c. [CI HEAD794c21f](https://github.com/Nanromii/team_16_no_1/actions/runs/52791942866)/[CI main703efc4](https://github.com/Nanromii/team_16_no_1/actions/runs/52792456558) SUCCESS2/2. Smoke mới exact-main **29loan unit+70outcome+36return-popup PASS**, tree ứng dụng khớp PR đã full regression556HTTP/10CGI/36return-popup/30borrow-popup/28BB/177unit/History135/No161248. [Matrix/source/giới hạn và chốt](<docs/checkpoints/t5-c03-return-popup-multi-image.md#9-chốt-sau-merge-pr76-30122026>). Không nghiệm thu ALL01/CSV/live inbox thay việc riêng.
- [ ] **C-NC-03 — Batch (2điểm)**: [T5-C04 #67](<docs/checkpoints/t5-c04-overdue-reminder.md>) **đã merge kỹ thuật, In Progress nghiệm thu** — PR72/main`0005cb6`,30/12/2026 16:59:51UTC+7. A review COMMENTED, fix RELEASE_LOCK/regression969227d và conflict docs đã xử lý; CI HEAD/main SUCCESS2/2, smoke exact-main65reminder+15CLI/HTTP PASS. Lượt trước merge30/12 còn có71mail+165unit/build82/PHP70lint PASS. Live inbox/triển khai/nghiệm thu đầy đủ còn mở;  #67 Closed thủ công, live acceptance còn mở, không bật lịch/gửi thật/Completed.
  - [x] Code/test/runbook trên main, review hợp lệ đã xử lý; CI HEAD969227d và main0005cb6 xanh riêng.
  - [x] Smoke exact-main65+15 có nguồn, fixture0/trigger0 và DB thử riêng shutdown sạch.
  - [ ] SMTP/recipient được phép, inbox thật subject/bảng/UTF-8/rerun0mail và bằng chứng che dữ liệu nhạy cảm.
  - [ ] Nghiệm thu đầy đủ → #67 Closed → mới Completed; không chặn BB/T5-ALL01 bằng NC này.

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
| Tuần 3 | 21/12–27/12/2026 | User, đăng ký/kích hoạt, quên/reset, email thật | Sửa phòng, thiết bị và lịch sử | Sửa loại, tìm kiếm user, mượn/trả | Tích hợp tăng dần các mục T4, review chéo, thử ca khó | T4 đã kiểm thử và merge PR56/#41 Closed26/12; hồ sơ bổ sung ởPR58 |
| Tuần 4 | 28/12/2026–03/01/2027 | Hoàn tất A-BB-02…05, email thật | Hoàn tất No4/No8…11 BB | Hoàn tất No7/No16…18 BB | **T4: 03/01/2027**, thêm khoảng 55%; nghiệp vụ chính/khó đã chạy, SQL và danh sách lỗi cập nhật | Mốc kế hoạch; BB T4 đã chốt sớm26/12 quaPR56, không bao gồm T5 |
| Tuần 5 | 04/01–10/01/2027 | Hồ sơ No15, sửa lỗi | Ổn định phần B | Tổng quan admin, sửa lỗi | **T5: Chủ nhật 10/01/2027**, mốc nộp cuối nhóm chọn trước ngày thi; khoảng 25% còn lại; toàn bộ BB, kiểm thử/hồ sơ cuối; NC chỉ tùy chọn sau BB | T5-C01 Completed/merge28/12; popup mượn T5-C02 Completed/PR71 merged/#65 Closed; C04 merged kỹ thuật PR72, chưa live inbox. No15 đã triển khai PR77 merged main `1dfcb7f`/#59 Closed/Completed, góp ý B đã xử lý, CI/smoke exact-main có nguồn; nghiệm thu gộp #69 đang thực hiện, chưa merge/Closed |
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

**Hiện hành T4 — 26/12/2026:** [PR #56](https://github.com/Nanromii/team_16_no_1/pull/56) đã merge main **`02ba1db`**, #41 **Closed**; CI HEAD6f03b6f và main/run51942550228 SUCCESS. Đã kiểm riêng exact-main02ba1db: **2641 HTTP/PDO +49 browser PASS**. Không còn blocked/chờ PR/merge T4. PR56 không có review mới (`reviews=[]`), không ghi giả A APPROVED. **Tại snapshot T4 ngày26/12, T5 chưa triển khai.** Tổng quan Admin sau đó đã merge PR70/main1297af4 và #60 Closed; popup mượn T5-C02 sau đó Completed qua PR71/main `8680a90`/#65 Closed; Tại snapshot này No15/NC khác chưa làm; trạng thái sau đó theo ma trận T5 ở đầu tài liệu. Các sửa integration đã có trên main, không gọi là local/chưa merge. Bằng chứng gốc trướcmerge giữ trong sổ dưới; postmerge tách riêng tại [checkpoint bổ sung T4](<docs/checkpoints/project-completion.md>).

| Issue / phạm vi | Chủ / reviewer đúng | PR đã merged | Gate hiện hành |
|---|---|---|---|
| [#32 — Mail chung](https://github.com/Nanromii/team_16_no_1/issues/32) | A / B | [PR45](https://github.com/Nanromii/team_16_no_1/pull/45) | Closed; hồ sơ cá nhân [A01](<docs/checkpoints/t4-a01-shared-mail.md>); audit mail ALL01 riêng, không đồng nhất SMTP test-double với inbox thật |
| [#33 — Quên/reset, quản lý user](https://github.com/Nanromii/team_16_no_1/issues/33) | A / B | [PR49](https://github.com/Nanromii/team_16_no_1/pull/49) | Closed; [A02](<docs/checkpoints/t4-a02-user-management-reset.md>), backend101/mail71 PASS mới; toàn patch và gate ALL01 theo sổ bên dưới |
| [#34 — Đăng ký/kích hoạt](https://github.com/Nanromii/team_16_no_1/issues/34) | A / B | [PR53](https://github.com/Nanromii/team_16_no_1/pull/53) | Closed; [A03](<docs/checkpoints/t4-a03-register-activate.md>), audit uncertainty/CSRF/validation đã mainPR56 và backend90/account-nav30 PASS; final toàn patch theo sổ bên dưới |
| [#35 — No4 sửa phòng](https://github.com/Nanromii/team_16_no_1/issues/35) | B / C | [PR46](https://github.com/Nanromii/team_16_no_1/pull/46) | Completed cá nhân theo [B01](<docs/checkpoints/t4-b01-classroom-edit.md>); audit write outcome/delete race/retry ALL01 riêng |
| [#36 — No8/No11](https://github.com/Nanromii/team_16_no_1/issues/36) | B / C | [PR50](https://github.com/Nanromii/team_16_no_1/pull/50) | Completed cá nhân; [thiết bị](<docs/checkpoints/t4-b02-device-list.md>), [history](<docs/checkpoints/t4-b02-history.md>); không Completed tổng T4 |
| [#37 — No9/No10](https://github.com/Nanromii/team_16_no_1/issues/37) | B / C | [PR55](https://github.com/Nanromii/team_16_no_1/pull/55) | **Postmerge smoke xác nhận**: exact-main1f70f5e HTTP2483/browser44 PASS; [B03](<docs/checkpoints/t4-b03-device-create-edit.md>) |
| [#38 — No7](https://github.com/Nanromii/team_16_no_1/issues/38) | C / A | [PR43](https://github.com/Nanromii/team_16_no_1/pull/43) | Completed cá nhân, nguồn checklist/CI/smoke lịch sử ở [C01](<docs/checkpoints/t4-c01-device-type-edit.md>) |
| [#39 — No16](https://github.com/Nanromii/team_16_no_1/issues/39) | C / A | [PR44](https://github.com/Nanromii/team_16_no_1/pull/44) | Completed cá nhân, nguồn checklist/CI/smoke lịch sử ở [C02](<docs/checkpoints/t4-c02-user-device-search.md>) |
| [#40 — No17/No18](https://github.com/Nanromii/team_16_no_1/issues/40) | C / A | [PR47](https://github.com/Nanromii/team_16_no_1/pull/47) | Merged/Closed; [C03](<docs/checkpoints/t4-c03-borrow-return.md>); audit Loan outcome/khóa/ảnh và test liên thông ALL01 riêng |
| [#41 — ALL01](https://github.com/Nanromii/team_16_no_1/issues/41) | A/B/C; A review C điều phối | [PR #56](https://github.com/Nanromii/team_16_no_1/pull/56), `test/t4-integration` | **Merged/Closed** PR56/main02ba1db, CI HEAD/main xanh, smoke sau merge PASS; không review mới PR56 |

Review nguồn giữ đúng **COMMENTED hoặc issue comment**; lời đồng ý trong comment không phải trạng thái GitHub APPROVED. Không tạo/giả approval mới. Hồ sơ test cũ vẫn có giá trị tại đúng SHA/ngày ghi, nhưng không biến thành test mới ALL01.

#### Ma trận AC cộng dồn T4 — nguồn, wiring và kiểm chứng ALL01

**Cách đọc:** ma trận50 nhóm AC ghi lượt ALL01 trước merge26/12 đã PASS theo phạm vi; code đã main PR56/02ba1db, #41 Closed. “Technical local PASS” là nhãn lượt test, không còn nghĩa code hiện chưa merge. Mỗi kết quả giữ đúng ngày/source/loại injection; số assertion không cộng thành số AC. No15/dashboard T5 không nằm trong ma trận.

| Yêu cầu / nhóm AC | Nguồn spec / issues | Code wired | Lệnh test / kết quả ALL01 | Trạng thái | Thiếu / giới hạn |
|---|---|---|---|---|---|
| E01 — exact runtime/lockfile, không hạ mốc | [Phân công](<docs/requirements/assigne_list.md>), #41 | [package](<final-frontend/package.json>), [setup](<docs/development-setup.md>) | `npm --prefix final-frontend ci` — **PASS exact Node26.14/Vue3.5.47** | Technical local PASS | PHP/DB/build kiểm riêng; không CI/acceptance |
| E02 — frontend regression baseline | #41, cộng dồn T2/T4 | [client](<final-frontend/src/services/api.js>), [unit suites](<final-frontend/tests/navigation.test.js>) | `node --test final-frontend/tests/*.test.js` — **144 baseline/152 intermediate lịch sử cùng đợt; 153/153 PASS final sau Register FE guards** | Technical local PASS | Production build79modules PASS mới; không CI/acceptance |
| E03 — schema/seed/fixture/timezone/FK/one-open | [DB43–171](<docs/requirements/No1_muon_tra_thiet_bi.md#L43-L171>), #41 | [schema](<database/schema.sql>), [seed](<database/seed.sql>), [checker](<database/check.php>), [auth DB timezone](<final-api/app/common/auth.php>) | `php … database/check.php` — **142 PASS mới**, DB fresh final_course/isolated43361 | Technical local PASS | Không migration; MariaDB không đồng nghĩa Oracle MySQL đã kiểm |
| T01 — login user-first, password/status/admin, logout | [No1](<docs/requirements/No1_muon_tra_thiet_bi.md#L173-L225>), T2 #4/#5 | [auth model](<final-api/app/model/auth.php>), [login](<final-api/app/controller/login.php>), [logout](<final-api/app/controller/logout.php>) | `php … tests/auth_check.php` **46 PASS**; `php … tests/login_logout_check.php` **54 PASS mới** | Technical local PASS | Không dùng 46/54 lịch sử thành mới; không thay acceptance tổng |
| T02 — Header/Home/menu/role/hash guard, không KPI giả | [Home](<docs/requirements/No1_muon_tra_thiet_bi.md#L226-L273>), T2 #6 | [App](<final-frontend/src/App.vue>), [navigation](<final-frontend/src/utils/navigation.js>), [Header](<final-frontend/src/components/AppHeader.vue>) | `node final-frontend/tests/header-home.browser.mjs`; `node final-frontend/tests/no7-no16-shell.browser.mjs` — **39 real+injected Header/Home;10 mock shell PASS** | Technical local PASS | Profile/dashboard T5 vẫn placeholder, không done |
| T03 — No2 list/filter/literal/count/10–20/xóa có history | [No2](<docs/requirements/No1_muon_tra_thiet_bi.md#L306-L376>), T2 #8 | [classrooms](<final-api/app/controller/classrooms.php>), [ClassroomModel](<final-api/app/model/classroom.php>), [state](<final-frontend/src/composables/classroomState.js>) | `php … tests/classroom_check.php <apiCopy>` — **52 PASS mới** | Technical local PASS | Delete/fault42 và update230 kiểm riêng; không thử lại ghi tự động |
| T04 — No3 ba bước/required/NFC/ảnh/Sửa lại | [No3](<docs/requirements/No1_muon_tra_thiet_bi.md#L378-L454>), T2 #9 | [ClassroomCreateView](<final-frontend/src/views/ClassroomCreateView.vue>), [controller](<final-api/app/controller/classrooms.php>) | `php … tests/classroom_create_check.php <apiCopy>` — **414 PASS mới**; **browser No3 18 real Vue/PHP/DB PASS mới** | Technical local PASS | CGI413 nằm suite thực; fixture2 phòng/ảnh đã dọn |
| T05 — No5 list/options/delete parent có child | [No5](<docs/requirements/No1_muon_tra_thiet_bi.md#L534-L603>), T2 #11 | [type controller](<final-api/app/controller/device_types.php>), [type model](<final-api/app/model/device_types.php>), [options](<final-api/app/controller/device_type_options.php>) | `php … tests/device_type_search_check.php` — **27 PASS mới** | Technical local PASS | Options Admin không mở cho User |
| T06 — No6 code2/name unique/hours1–168/ba bước | [No6](<docs/requirements/No1_muon_tra_thiet_bi.md#L605-L678>), T2 #12 | [type validation](<final-api/app/controller/device_types.php>), [create view](<final-frontend/src/views/DeviceTypeCreateView.vue>) | `php … tests/device_type_create_check.php <apiCopy>`; `node final-frontend/tests/user-device-regression.browser.mjs` — **553 HTTP assertions PASS**; browser regression riêng chưa chạy lại | HTTP/DB PASS | UNIQUE race + no-write validate phải giữ |
| A01 — mail config/TLS/header/template tiếng Việt/không secret | [Mail/reset/register](<docs/requirements/No1_muon_tra_thiet_bi.md#L1159-L1268>), #32 | [mail helper](<final-api/app/common/mail.php>), [mail guide](<docs/mail-integration.md>) | `php … tests/mail_check.php` — **71/71 PASS mới** | Technical local PASS | Config/TLS/header/template/socket không là Gmail live mới |
| A02 — DATA250 là acceptance, QUIT lỗi không rollback/resend | #32/#41, SMTP contract | [transport](<final-api/app/common/mail.php#L24-L55>) | `php … tests/mail_check.php` — **71 PASS**, loopback DATA250+QUIT close/reject/timeout và DATA rejection | Technical local PASS | Không hứa exactly-once delivery; SMTP/DB không atomic |
| A03 — email activation/reset thật, không gửi seed.invalid | [No12/13](<docs/requirements/No1_muon_tra_thiet_bi.md#L1159-L1268>), #32/#33/#34 | [live smoke](<tests/mail_live_smoke.php>), [A02 proof](<docs/checkpoints/t4-a02-user-management-reset.md>), [A03 proof](<docs/checkpoints/t4-a03-register-activate.md>) | Không SMTP live mới ALL01; **receipt Gmail21–23/12 là lịch sử** ở hồ sơ A | Lịch sử inbox có bằng chứng | Không có credentials/recipient được ủy quyền cho live mới; không gọi test socket là inbox |
| A04 — forgot email validation/neutral/no mail/5 per10min | [No1 forgot](<docs/requirements/No1_muon_tra_thiet_bi.md#L274-L304>), #33 | [forgot endpoint](<final-api/app/controller/forgot_password.php>), [UserModel](<final-api/app/model/user.php>), [view](<final-frontend/src/views/ForgotPasswordView.vue>) | `php … tests/user_management_reset_check.php` — **101/101 PASS mới**, HTTP neutral/rate/status | Technical local PASS | Rate5/10min/CSRF, chỉ flag active; browser Accounts13 PASS (không SMTP create/reset) |
| A05 — user search/status/reset flags/10–20/order/empty | [No12](<docs/requirements/No1_muon_tra_thiet_bi.md#L1085-L1143>), #33 | [users](<final-api/app/controller/users.php>), [UserModel](<final-api/app/model/user.php>), [list](<final-frontend/src/views/UserListView.vue>) | `php … tests/user_management_reset_check.php` — **101 PASS mới** | Technical local PASS | Count/filter/order/empty/projection; Accounts13 real browser PASS, không mailcreate/reset |
| A06 — khóa1↔2, không activate0, thu hồi phiên | [No12 status](<docs/requirements/No1_muon_tra_thiet_bi.md#L1145-L1151>), #33 | [user status](<final-api/app/controller/user_status.php>), [auth](<final-api/app/common/auth.php>) | `php … tests/user_management_reset_check.php` — **101 PASS mới**, HTTP revocation | Technical local PASS | 1↔2/không activate0/server status; UI ẩn không thay quyền |
| A07 — user DELETE lịch sử/FK/atomic/avatar shared/202 | [No12 delete](<docs/requirements/No1_muon_tra_thiet_bi.md#L1153-L1157>), #33 | [atomic delete](<final-api/app/model/user.php>), [users](<final-api/app/controller/users.php>) | `php … tests/user_management_reset_check.php` — **101 PASS**,2PDO locks/avatar/202 | Technical local PASS | 2PDO concurrency không parallel HTTP borrowers; không nâng bằng chứng |
| A08 — reset chỉ cờ1/random10/hash/mail/rollback/concurrent | [No12 reset](<docs/requirements/No1_muon_tra_thiet_bi.md#L1159-L1179>), #33 | [reset](<final-api/app/controller/user_reset_password.php>), [UserModel](<final-api/app/model/user.php>) | `php … tests/user_management_reset_check.php` — **101 PASS mới** | Technical local PASS | 2PDO reset locks; postmail unknown không hứa rollback/retry; không SMTP live mới |
| A09 — register validation email/password/name/intro/optionalavatar | [No13 input](<docs/requirements/No1_muon_tra_thiet_bi.md#L1181-L1218>), #34 | [register](<final-api/app/controller/register.php>), [FE validation](<final-frontend/src/utils/registerValidation.js>) | `php … tests/register_activate_check.php` — **90 PASS mới**; accounts+nav **30 PASS** | Technical local PASS | FE/BE email parity/password boundaries; browser Accounts13 PASS (không SMTP create/reset) |
| A10 — register ba bước/validate readonly/File/Sửa lại | [No13 confirm](<docs/requirements/No1_muon_tra_thiet_bi.md#L1220-L1277>), #34 | [RegisterView](<final-frontend/src/views/RegisterView.vue>), [register state](<final-frontend/src/composables/registerState.js>) | A03backend **90 PASS**, accounts+nav **30 PASS** (register flow/File; user-management CSRF recovery/no replay) | Technical local PASS | Accounts13 real browser PASS (không SMTP); Register FE uncertain lock/strict response/Unicode đã cóunit153 PASS mới; backend90 có thêm reference-safe cleanup regression, Accounts13 real browser PASS, không finalcreate/reset SMTP |
| A11 — thay status0 >24h/atomic vs activate/mail failure/avatar | [No13 create](<docs/requirements/No1_muon_tra_thiet_bi.md#L1243-L1268>), #34 | [RegistrationModel](<final-api/app/model/registration.php>), [register cleanup](<final-api/app/controller/register.php>) | `php … tests/register_activate_check.php` — **90 PASS**,2PDO activation/reregister + actual commit rồi throw/avatar preserved | Technical local PASS | 2PDO không parallel HTTP; COMMITack lost/SMTP/DB inherently non-atomic |
| A12 — token64hex/24h/one-time/status0→1/race | [No14](<docs/requirements/No1_muon_tra_thiet_bi.md#L1279-L1312>), #34 | [activate endpoint](<final-api/app/controller/activate.php>), [model](<final-api/app/model/registration.php>), [ActivateView](<final-frontend/src/views/ActivateView.vue>) | A03backend **90 PASS**, gồm exact expiry gọi SUT ở SQL clock cố định + HTTP/CGI413; accounts+nav30 | Technical local PASS | 200/400/410/409; không dùng SQLclock trivial thay SUT; browser Accounts13 PASS (không SMTP create/reset) |
| B01 — No4 load detail/exact ID/404/not snapshot | [No4](<docs/requirements/No1_muon_tra_thiet_bi.md#L456-L480>), #35 | [classrooms](<final-api/app/controller/classrooms.php>), [edit view](<final-frontend/src/views/ClassroomEditView.vue>), [App](<final-frontend/src/App.vue>) | `php … tests/classroom_update_check.php <apiCopy>` — **230 PASS mới**; browser **36 PASS** | Technical local PASS | Actual PHP/DB/CGI413, commit-thật-rồi-throw; không giả physical disconnect |
| B02 — No4 validation/name/building/desc/optional image/noop | [No4 rules](<docs/requirements/No1_muon_tra_thiet_bi.md#L472-L527>), #35 | [common validation](<final-api/app/controller/common.php>), [ClassroomModel](<final-api/app/model/classroom.php>) | Classroom update **230 PASS mới**; browser **36 PASS** | Technical local PASS | Validation/noop/ID/quyền/File; không tiếp tục số212 lịch sử |
| B03 — No4 three steps/File/rollback/postcommit cleanup | [No4 flow](<docs/requirements/No1_muon_tra_thiet_bi.md#L483-L531>), #35 | [edit view](<final-frontend/src/views/ClassroomEditView.vue>), [controller](<final-api/app/controller/classrooms.php>), [write outcome](<final-api/app/model/classroom.php>) | `php … tests/classroom_write_check.php` — **42 PASS**; update230/browser36 PASS mới | Technical local PASS | COMMITattempt luôn unknown nếu noack, preserve ảnh/no replay; fault classification riêng |
| B04 — room DELETE vs update/borrow, stale avatar/race409 | [No2 delete/DB](<docs/requirements/No1_muon_tra_thiet_bi.md#L363-L371>), #35/#41 | [locked delete](<final-api/app/model/classroom.php>), [controller](<final-api/app/controller/classrooms.php>) | Classroom update **230 PASS**, fault **42 PASS**, No2 **52 PASS mới** | Technical local PASS | Current room lock/avatar/history/409; xác nhận thật/fault injection theo suite, không crash-proof |
| B05 — No8 filters/q/type/flag/status AND/count/page | [No8 search](<docs/requirements/No1_muon_tra_thiet_bi.md#L755-L817>), #36 | [devices](<final-api/app/controller/devices.php>), [DeviceModel](<final-api/app/model/devices.php>), [list state](<final-frontend/src/composables/deviceState.js>) | `php … tests/b02_edge_check.php <apiCopy>` — **378 PASS mới (gồm device218)** | Technical local PASS | Không cộng device218 lần nữa; count/filter/query/flags đúng suite |
| B06 — No8 DELETE free/no history/locked current/cascade | [No8 delete](<docs/requirements/No1_muon_tra_thiet_bi.md#L819-L831>), #36 | [delete model](<final-api/app/model/devices.php#L282-L342>), [DeviceListView](<final-frontend/src/views/DeviceListView.vue>) | B02edge **378 PASS mới**, gồm locked history/FK/cleanup; B03final2789 borrowDELETE hai thứ tự | Technical local PASS | 202cleanup pending không replay; bằng chứng endpoint thật, không physical disconnect |
| B07 — No8 image/options/UI/Cancel/F5/session/mobile | [No8 UI](<docs/requirements/No1_muon_tra_thiet_bi.md#L780-L836>), #36 | [list view](<final-frontend/src/views/DeviceListView.vue>), [state](<final-frontend/src/composables/deviceState.js>) | `node final-frontend/tests/device-history.browser.mjs`; state unit — **28 browser PASS; state trong153 unit PASS** | Technical local PASS | Preferences theo identity; không protected rows/token/File storage |
| B08 — No9/10 code6 unique/currentprefix/type/flag/NFC | [No9/10](<docs/requirements/No1_muon_tra_thiet_bi.md#L838-L1007>), #37 | [devices validation](<final-api/app/controller/devices.php>), [DeviceModel](<final-api/app/model/devices.php>), [form validation](<final-frontend/src/views/DeviceCreateView.vue>) | `php … tests/device_create_edit_check.php <apiCopy>` — **final2789 HTTP/PDO/CGI413 PASS; browser49 PASS** | Technical local PASS | Native UTF16 maxlength không được cắt surrogate/codepoint trước validation |
| B09 — suggest prefix+max numeric+1, nonreservation | [No9 input](<docs/requirements/No1_muon_tra_thiet_bi.md#L846-L865>), #37 | [suggestCode](<final-api/app/model/devices.php#L25-L44>), [create view](<final-frontend/src/views/DeviceCreateView.vue>) | `php … tests/device_create_edit_check.php <apiCopy>`; browser — **final2789 HTTP/PDO/CGI413 PASS; browser49 PASS** | Technical local PASS | Suffix chữ/số vẫn hợp lệ;9999 trả409 cho nhập tay; stale hint không đè mã |
| B10 — No9/10 validate no-write, three steps/image2MiB | [No9/10 flow](<docs/requirements/No1_muon_tra_thiet_bi.md#L869-L1007>), #37 | [create](<final-frontend/src/views/DeviceCreateView.vue>), [edit](<final-frontend/src/views/DeviceEditView.vue>), [device form](<final-frontend/src/views/DeviceCreateView.vue>) | `node final-frontend/tests/device-create-edit.browser.mjs`; PHP B03 — **final2789 HTTP/PDO/CGI413 PASS; browser49 PASS** | Technical local PASS | File required create/bothsteps, edit omitted giữ; no-op/Sửa lại/F5 |
| B11 — No9/10 typeIDs ascending→device/current prefix/source/free | [DB/No10](<docs/requirements/No1_muon_tra_thiet_bi.md#L153-L171>), #37/#38/#40 | [DeviceModel write](<final-api/app/model/devices.php#L74-L203>), [type model](<final-api/app/model/device_types.php>), [LoanModel](<final-api/app/model/loan.php>) | `php … tests/device_create_edit_check.php <apiCopy>` — **final2789 HTTP/PDO/CGI413 PASS; browser49 PASS** | Technical local PASS | C01 create/transfer cả2 thứ tự, stale source, borrow/edit; không đổi fixture lịch sử thành thật |
| B12 — No9/10 file ownership/fault/unknown/primary/shared | #37/#41; [ảnh DB](<docs/requirements/No1_muon_tra_thiet_bi.md#L96-L104>) | [DeviceModel](<final-api/app/model/devices.php#L133-L203>) | B03final2789 PASS toàn executable source; `php … tests/device_outcome_check.php` — **6 PDO fault PASS mới, không DB** | Technical local PASS | COMMITattempt noack irreversible cả Device; noactive/throw/false preserve, không real disconnect |
| B13 — History filters/overdue/phase/null/read-only/UTC+7 | [No11](<docs/requirements/No1_muon_tra_thiet_bi.md#L1010-L1067>), #36 | [history endpoint](<final-api/app/controller/history.php>), [model](<final-api/app/model/history.php>), [view](<final-frontend/src/views/HistoryListView.vue>) | `php … tests/history_check.php <apiCopy>` — **135 PASS mới**; **browser28 PASS mới** | Technical local PASS | /web/borrow phase/null/UTC+7; không CSV/dashboard; browser thật+fault rõ |
| C01 — No7 exact ID/PUT strict/type/name/hours/readonly validate | [No7](<docs/requirements/No1_muon_tra_thiet_bi.md#L680-L752>), #38 | [type controller](<final-api/app/controller/device_types.php>), [TypeEditView](<final-frontend/src/views/DeviceTypeEditView.vue>) | `php … tests/device_type_edit_check.php <apiCopy>` — **644 PASS mới**; No7 browser **34 PASS mới** | Technical local PASS | hours JSON int không float/string; unique exclude own; no-op200 |
| C02 — No7 cannot code-change with child/current lock/max future | [No7 update](<docs/requirements/No1_muon_tra_thiet_bi.md#L736-L744>), #38/#37/#40 | [type model](<final-api/app/model/device_types.php>), [device writer](<final-api/app/model/devices.php>) | No7HTTP **644 PASS mới**; B03final2789 endpoint race PASS | Technical local PASS phạm vi No7 | Parent→child,422 unique/409 lock; historical transactions unchanged |
| C03 — No16 User-only/hide broken/privacy/projection | [No16](<docs/requirements/No1_muon_tra_thiet_bi.md#L1370-L1433>), #39 | [user devices](<final-api/app/controller/user_devices.php>), [search model](<final-api/app/model/user_device_search.php>) | `php … tests/user_device_search_check.php` — **1248 HTTP +39 browser PASS mới** | Technical local PASS | current_transaction_id chỉ own-open, người khác null; không user/email/note lộ |
| C04 — No16 search/literal/status/mine/count/image/order10–20 | [No16 filters](<docs/requirements/No1_muon_tra_thiet_bi.md#L1394-L1429>), #39 | [search model](<final-api/app/model/user_device_search.php>), [state](<final-frontend/src/composables/userDeviceState.js>) | PHP user search; `node final-frontend/tests/user-device-search.browser.mjs` — **1248 HTTP +39 browser PASS mới** | Technical local PASS | mine+free empty, quá hạn vẫn borrowed, history đã trả không mine |
| C05 — No16 actions/ID distinction/applied return/logout | [No16 action](<docs/requirements/No1_muon_tra_thiet_bi.md#L1431-L1433>), #39/#40 | [App](<final-frontend/src/App.vue>), [No16](<final-frontend/src/views/UserDeviceListView.vue>), [navigation](<final-frontend/src/utils/navigation.js>) | user-device browser + `node final-frontend/tests/loan.browser.mjs` — **1248 HTTP +39 browser PASS mới** | Technical local PASS; route thật | Borrow device_id vs return own transaction_id; preferences clear identity |
| C06 — No17 options/minimal room/user session/route/page | [No17](<docs/requirements/No1_muon_tra_thiet_bi.md#L1436-L1462>), #40 | [options](<final-api/app/controller/borrow_options.php>), [LoanActionView](<final-frontend/src/views/LoanActionView.vue>) | `php … tests/loan_check.php <apiCopy>` — **427 PASS mới**; `node final-frontend/tests/loan.browser.mjs` — **28 PASS mới** | Technical local PASS | Không mở Admin classrooms; options không reservation; trang riêng BB |
| C07 — No17 strictdatetime/end>start/seconds/current max/note | [No17 rules](<docs/requirements/No1_muon_tra_thiet_bi.md#L1448-L1475>), #40 | [LoanInput](<final-api/app/controller/loan_common.php>), [LoanModel](<final-api/app/model/loan.php>) | `php … tests/loan_check.php <apiCopy>` — **427 PASS mới**; `node final-frontend/tests/loan.browser.mjs` — **28 PASS mới** | Technical local PASS | Exact limit/+1s/year1000–9999/rollover; không tự thêm start≥now |
| C08 — borrow race2Users/typehint/current active/room shared | [DB concurrency](<docs/requirements/No1_muon_tra_thiet_bi.md#L153-L171>), #40 | [LoanModel borrow](<final-api/app/model/loan.php#L61-L99>) | `php … tests/loan_check.php <apiCopy>` — **427 PASS mới**; `node final-frontend/tests/loan.browser.mjs` — **28 PASS mới** | Technical local PASS | Two workers201+409/current lock; B03 borrow-delete final riêng; không real disconnect |
| C09 — No18 own-open/read-only original/serverreturned/time/race | [No18](<docs/requirements/No1_muon_tra_thiet_bi.md#L1482-L1527>), #40 | [return endpoint](<final-api/app/controller/return.php>), [LoanModel](<final-api/app/model/loan.php#L101-L126>) | `php … tests/loan_check.php <apiCopy>` — **427 PASS mới**; `node final-frontend/tests/loan.browser.mjs` — **28 PASS mới** | Technical local PASS | Other/missing/returned404, conditional UPDATE only1, no type/history duration recheck |
| C10 — borrow/return photo5MiB/phase1–2/fault/rollback | [No17/18 photo](<docs/requirements/No1_muon_tra_thiet_bi.md#L1448-L1523>), #40 | [upload](<final-api/app/common/upload.php>), [LoanModel write](<final-api/app/model/loan.php#L128-L179>) | `php … tests/loan_check.php <apiCopy>` — **427 PASS mới**; `node final-frontend/tests/loan.browser.mjs` — **28 PASS mới** | Technical local PASS | No GIF; exact5MiB/+1; original borrow image không bị xóa lúc trả |
| C11 — Loan commit/rollback uncertainty preserves files/no replay | #40/#41 | [write outcome](<final-api/app/model/loan.php#L128-L179>), [outcome suite](<tests/loan_outcome_check.php>) | `php … tests/loan_outcome_check.php` — **23 PASS mới, PDO injection + owned files thật** | Technical local PASS phạm vi hẹp | COMMITattempt irreversible; **không real network disconnect/crash**, không cộng9 baseline |
| X01 — CSRF rotate/missing/session identity/public register draft | [Phân quyền](<docs/requirements/No1_muon_tra_thiet_bi.md#L202-L224>), #32–#41 | [auth](<final-api/app/common/auth.php>), [authSession](<final-frontend/src/services/authSession.js>), [register state](<final-frontend/src/composables/registerState.js>) | auth/session/register/loan/classroom unit + browser — **153 unit + browser Header39/No4 36/B03 49/No16 39/Loan28/Accounts13 PASS** | Technical local PASS | Dọn draft/token/File khi identity đổi, no late resurrection/retry write |
| X02 — upload MIME/extension/error/2–5MiB/JSON413 SAPI | [DB ảnh](<docs/requirements/No1_muon_tra_thiet_bi.md#L164-L170>), T2 #7 + T4 | [upload helper](<final-api/app/common/upload.php>), [guide](<docs/upload-integration.md>) | `php … tests/upload_check.php` — **48 PASS mới**; Classroom230/A0390 có CGI JSON413 thực | Technical local PASS theo suite | B03final2789CGI + borrow/return CGI413 PASS; built-in HTML413 không là envelope PASS |
| X03 — Vue errors422/403/404/409/500/network/doubleclick/stale/mobile | #33–#41, tất cả flow BB | [client](<final-frontend/src/services/api.js>), [loan state](<final-frontend/src/composables/loanState.js>), [forms](<final-frontend/src/views/DeviceEditView.vue>) | full unit + các browser nêu trên — **153 unit + browser Header39/No4 36/B03 49/No16 39/Loan28/Accounts13 PASS** | Technical local PASS | Mock fault/delay không gọi DB fault thật; Register follow-up uncertain lock/strict response/clear secret:unit153 PASS mới; Accounts13 real browser PASS, không finalcreate/reset SMTP |
| X04 — real create/edit→borrow→History→return→History + DELETE race | #36/#37/#38/#39/#40/#41 | [B03 real integration suite](<tests/device_create_edit_check.php>), [edge suite](<tests/b02_edge_check.php>) | `php … tests/device_create_edit_check.php <apiCopy>` — **final2789 HTTP/PDO/CGI413 PASS; browser49 PASS** | Technical local PASS | Borrow-delete cả2 thứ tự thật; không dùng protocol fixture cũ thay outcome thật |
| X05 — cleanup/isolation/source identity/lint/build/docs/gate | #41, [phân công](<docs/requirements/assigne_list.md>) | [harness](<tests/b02_test_common.php>), [setup](<docs/development-setup.md>), [handoff](<docs/team-handoff.md>) | **PHP8.6 lint62 files PASS** (app+tests+database); frontend **153/153 PASS + build79modules PASS**; docs634localtargets/50ACrows PASS | Technical PASS; đã main PR56 | Exact-main02ba1db HTTP2641/browser49 PASS; PR56 merged/#41 Closed, không có review mới |

#### Sổ kết quả mới ALL01 — không cộng với lịch sử

- Exact runtime đo PHP8.6.0/Node26.14.0/Vue3.5.47/MariaDB10.4.32; npm ci PASS. DB/API/session/tệp riêng43361, DB3306 không đụng. Unit144 là baseline; **unit153/153 PASS final frontend sau Register FE guards, build79modules PASS**;152 là intermediate, không cộng số.
- **Auth46/login54/upload48/schema142 PASS mới**; schema trên DB fresh final_course cùng isolated43361, không nới guard/import đè DB cũ.
- **Mail71/A02backend101/A03backend90 PASS mới**, A03 có actual HTTP/CGI413 và exact-expiry SUT SQL clock; accounts+nav30 PASS. Concurrency A là2PDO locks, không parallel HTTP; Accounts browser13 PASS mới, không finalcreate/reset SMTP hoặc Gmail live mới. Receipt Gmail21–23/12 giữ lịch sử; chưa có credentials/recipient được ủy quyền cho live mới, không gọi socket test là inbox.
- **Classroom update230/fault42/browser36 PASS mới**, gồm PHP/DB/CGI413 và actual COMMIT rồi throw. **No2 52/No3 414/B02edge378(gồm218)/History135 PASS mới**. Không cộng count con hoặc số lịch sử.
- **Loan outcome23 PASS mới** (PDO injected + file owned thật; thay số9 baseline, không cộng thành32), **Device outcome6 PASS mới** (PDO fault, không DB). Loan kiểm file retention thật; Device6 chỉ kiểm PDO/status (không upload file) qua COMMIT noack/rollback throw/false, không được gọi là file-retention test. Không physical disconnect/crash.
- **PHP8.6 lint62 files(app+tests+database) PASS mới**, finalfrontend153/153 +build79modules PASS; **No7 HTTP644/browser34 PASS mới** (không phải44).
- **C03 fresh427 HTTP/assertions +28 browser PASS mới**, không kế thừa427/28 ngày21–23/12.
- **Register follow-up sau unit152:** uncertainty lock/no replay, strictvalidate200valid=true/create201matchedemailstatus0, clear passwords/File, bỏ native UTF16 maxlength32/50/1000; thêm regression, **unit153/153 PASS mới**, production build79modules PASS. Backend Registration có thêm refcheck controller và test90; test89 trước đó phân biệt active rollback confirmed với closed ack-lost và preserve row/avatar unknown; không gộp thành bảo đảm irreversible mạnh giống Loan/Device/Classroom. FE final153/153+build79 PASS, không dùngunit152 cũ chứng minh follow-up.
- **No5 search27/No6 create553 PASS mới; Header39 real+injected/shell10 mock/UI16 mock/Device-History28/Accounts13 real browser PASS. Borrow và return CGI JSON413 đều PASS trên endpoint đúng shape.** Không dùng13 checks account làm bằng chứng SMTP live; Inbox lịch sử đã được mở ảnh đối chiếu trong audit.
- **B03 final2789 PASS** HTTP/PDO/CGI413 + C01create/transfer/borrow-edit/borrow-DELETE hai thứ tự và create→borrow→history→return→history. Source API-copy hash khớp toàn bộ executable code tại lần chạy cuối; một lượt thử trước đã fail do điều phối tạo browser fixture đồng thời snapshot, đã dọn fixture và chạy lại độc lập PASS, không coi lượt fail là pass. **B03 browser49 PASS**, gồm Unicode native input. **No16 HTTP1248/browser39 PASS; No5 search27 PASS mới**. Exact-main1f70f5e smoke riêng HTTP2483/browser44 PASS (không413), không lẫn source branch mới.

- [x] **T4-01**: toàn bộ BB đến T4 đã đối chiếu50 nhóm AC, sửa code/test và merge PR56/main02ba1db; #41 Closed. Không tính No15/dashboard T5 vào T4.
- [x] **T4-02**: activation/reset có receipt inbox21–23/12; mail71/A02101/A0390 kiểm success/failure/outcome. Không nhận gửi live mới26/12.
- [x] **T4-03**: hai User mượn thật đồng thời, quá max_hours, trả hộ/lặp và type/device/borrow/delete races PASS; không chỉ fixture protocol.
- [x] **T4-04**: bản ghép PHP/Vue/SQL/setup/docs T4 đã main PR56/02ba1db, #41 Closed; smoke riêng exact-main2641HTTP/49browser PASS.
- [x] **T4-05**: hồ sơ/checklist T4 được chốt theo code/test/merge/Closed và CI HEAD/main; review cá nhân COMMENTED/comment giữ đúng nguồn, PR56 không có review mới. PR58 bổ sung các docs còn sót, không phải T5.


### T5 — Mốc nộp cuối nhóm 16: Chủ nhật 10/01/2027

Nhóm chọn cuối tuần 5, ngay trước ngày thi **14/01/2027**, làm mốc nộp cuối. Chưa có giờ chốt nộp và chưa coi đây là hạn chính thức đã được giảng viên xác nhận.

**Phạm vi cộng dồn:** toàn bộ BB; thêm hồ sơ user (A) và tổng quan admin (C), sửa lỗi/kiểm thử toàn hệ thống. NC không bắt buộc, không dùng thay cho BB chưa hoàn thiện.

- [ ] **T5-01**: toàn bộ feature BB đã main (27 điểm khối lượng), A-BB-06/#59 và C-BB-07/#60 Completed; nghiệm thu gộp #69 đang thực hiện, chưa review/merge/smoke/Closed. [Ma trận toàn BB](<docs/checkpoints/t5-final-acceptance.md>).
- [ ] **T5-02**: nộp mã nguồn cuối PHP + Vue, SQL/dữ liệu mẫu và hướng dẫn cài/chạy, cấu hình và tài khoản demo (không dùng bí mật thật) — **Đã chuẩn bị trên PR T5-ALL01, chưa merge/chốt nộp**.
- [ ] **T5-03**: nộp checklist BB/NC rõ mục đã làm/chưa làm, kết quả kiểm thử và lỗi còn lại nếu có — **Đã chuẩn bị trên PR T5-ALL01, chưa merge/chốt nộp**.
- [ ] **T5-04**: nộp báo cáo cuối kỳ và đóng góp từng thành viên, dẫn chứng issue/PR/commit do nhóm thực hiện — **Đã chuẩn bị trên PR T5-ALL01, chưa merge/chốt nộp**.
- [ ] **T5-05**: automated real Vue→PHP→DB **thiết bị → mượn → trả → History** đã PASS phase loans1 (28BBbrowser,30borrow-popup,36return-popup;556HTTP/DB+10CGI); History/CSV phase devices2 PASS135/77backend+31browser. Tổng quan phase overview1 **202HTTP/PDO+34browser PASS**, chuỗi real device→borrow→KPI/History→return→counts và fixture cleanup đủ; không tự nhận demo trực tiếp nhóm hoặc tick nghiệm thu cuối. [Bằng chứng mới](<docs/checkpoints/t5-final-acceptance.md>).
- [ ] **T5-06**: test mới02/01 trên DB/API-copy riêng **556 HTTP/DB/races +10CGI PASS**, có2User/2workers1winner/currentmax_hours+1s/trả hộ/lặp và cleanup; [matrix](<docs/checkpoints/t5-final-acceptance.md>). Chưa tick nghiệm thu tổng trước review/merge/smoke main #69.
- [ ] **T5-07**: clone sạch baseline99ed16d đã npm ci/220unit/build85/PHP79lint/105fixtures PASS; review chéo cuối A → C, B → A, C → B chưa thực sự phản hồi trên PR tích hợp, giữ gate mở.

## 10. Sổ kiểm thử và vướng mắc để nhóm cập nhật

Các kiểm tra riêng của helper/client ở mục 9 chưa thay thế kiểm thử tích hợp Vue → PHP → DB.

- [x] **KT-01-T2 — A/B/C**: guest/User bị chặn route/API Admin; login/logout, tài khoản khóa/chưa kích hoạt/ngừng hoạt động và session đã nghiệm thu, hồi quy — **Hoàn thành**.
- [x] **KT-01-T4**: quyền/CSRF/thu hồi phiên toàn bộ luồng T4 đã kiểm; auth46/login54/A02101/A0390 và browser theo ma trận PASS. Không gồm T5; tổng quan có hồ sơ riêng T5-C01, No15 đã triển khai trên PR77 merged và có [hồ sơ audit riêng](<docs/checkpoints/t5-a01-user-profile.md>), không suy từ test T4.
- [x] **KT-02 — B/C, T4**: hỏng/đang mượn/lịch sử/ràng buộc xóa/current locks được kiểm qua B02edge378, History135 và B03final2789; code đã main PR56.
- [x] **KT-03 — T4**: borrow/borrow và type/create/transfer/borrow/edit/delete chạy bằng endpoint/hai workers thật trong427/2789; không gọi fixture DB cũ là HTTP race.
- [x] **KT-04 — T4**: own-open/trả hộ/trả lặp/ảnh/outcome được kiểm427HTTP/28browser và Loan outcome23 injection. Không physical disconnect/crash.
- [x] **KT-05-T4**: B03→borrow→History→return→History kiểm endpoint/DB/ảnh/F5 thật, final2789/browser49/History135/browser28 PASS.
- [x] **KT-B03-T5 — phạm vi CSV, không ALL01 (02/01/2027)**: source `6563f97`, PHP8.6.0/Node26.14.0/Vue3.5.47/MariaDB10.4.32; **77 CSV HTTP/PDO +135 History +31 browser +220 frontend unit PASS**, PHP79lint/build85modules PASS. DB/API/session riêng43380, cleanup24devices/21transactions/40images/0triggers; draft export đúng spec/CORS filename/403+lifecycle/1transaction-row/count đã kiểm. [Matrix/lệnh/ảnh/giới hạn](<docs/checkpoints/t5-b03-history-csv.md>). PR80 merged main `99ed16d`/#64 Closed, không tick B-NC-03 Completed hoặc merge/smoke main/Closed từ test trên PR.
- [x] **KT-C03-T5 — phạm vi C03, không ALL01**: popup trả1–5ảnh/type2/order/own-open/server time/concurrent/rollback/unknown/filter/focus/lifecycle/legacy image đã kiểm trên runtime pin; [ma trận expected/actual](<docs/checkpoints/t5-c03-return-popup-multi-image.md>). CSV chưa có, không ghi CSV PASS; A review đã xử lý, PR76/main703efc4/CI HEAD+main/smoke/#66Closed đã đủ, không tick ALL01.
- [ ] **KT-05-T5**: tổng quan và chuỗi thiết bị→mượn→trả→History/overview đã kiểm kỹ thuật, merge/smoke/Closed tại [T5-C01](<docs/checkpoints/t5-c01-admin-overview.md>); nghiệm thu toàn T5 còn mở, không tích cùng T4. C02 đã Completed/PR71/main8680a90/#65 Closed với495HTTP/6CGI/30popup/28BB và smoke exact-main25unit+59outcome riêng; chưa thay lượt hồi quy/demo cuối #69. C04 có kiểm invariant marker riêng, không thay demo toàn T5.
- [x] **KT-C04-AUTO —30/12/2026**: reminder65+CLI/HTTP15 PASS trên HEAD969227d và chạy lại riêng exact-main0005cb6; DATA/QUIT/unknown/journal/DB session disconnect/marker invariant có nhãn, [nguồn C04](<docs/checkpoints/t5-c04-overdue-reminder.md>). Không cộng hai lượt hoặc dùng thay demo toàn T5.
- [ ] **KT-C04-LIVE**: subject/bảng/UTF-8 trong hộp thư recipient được phép + rerun0mail chưa nghiệm thu; #67 Closed thủ công nhưng live acceptance còn thiếu; không bật lịch/gửi thật.
- [x] **KT-06 — A/B, T4**: register/activate/reset/mail đã main; backend101/90/mail71 và Accounts13 PASS, receipt inbox lịch sử có nguồn; không mail live mới.
- [x] **KT-07-T2 — A/B/C**: validate form thật, giữ dữ liệu/Sửa lại, ảnh sai định dạng/quá 2 MiB, create/xóa và thông báo lỗi đã demo pass; hồi quy upload/rollback/JSON 413 đạt, không đưa secret vào Git — **Hoàn thành**.
- [x] **KT-07-T4 — A/B/C**: ảnh/validate/lifecycle/unknown outcome các form T4 đã kiểm trong153unit và các HTTP/browser ma trận; CGI JSON413 có bằng chứng thật. Không tích T5.
- [x] **KT-C02-T5 — phạm vi C02, không gộp ALL01**: popup1–5ảnh/type1/order/25MiB/current locks/rollback/unknown/privacy/applied filters/focus/mobile/lifecycle/legacy image đã có ma trận; final tree495HTTP/59outcome/6CGI/30popup/28BB/173unit PASS, postmerge exact-main25unit+59outcome PASS. [Chốt C02](<docs/checkpoints/t5-c02-borrow-popup-multi-image.md#10-chốt-sau-merge--30122026>); KT-05-T5/T5-05/06/07 vẫn mở.

| Vấn đề cần theo dõi | Người xử lý | Hướng xử lý / bằng chứng | Trạng thái |
|---|---|---|---|
| Cài đặt môi trường trên máy của từng thành viên | A/B/C | Đã ghi nhận theo xác nhận/quy ước chủ repo ngày 20/12: hoàn tất issue cá nhân được tính đã chạy trên máy mình; không yêu cầu log riêng, không coi CI là log từng máy | Hoàn thành |
| Hạn nộp checkpoint chính thức và giờ chốt nộp | A/B/C | Nhóm chọn T5 vào Chủ nhật 10/01/2027 trước ngày thi 14/01/2027; T2/T4 theo lịch tuần; chờ thông báo giảng viên nếu có điều chỉnh hoặc giờ nộp cụ thể | Chưa bắt đầu |
| Bàn giao A01/B01/C01 | A/B/C | Chủ repo xác nhận B/C nhận auth, A/C nhận upload và A/B nhận hướng dẫn client. Xem checklist và các hồ sơ kiểm thử ở mục 9. | Hoàn thành |

Khi phát sinh lỗi, thêm dòng có mã việc liên quan, bước tái hiện, chủ sở hữu, mốc xử lý và link PR. Không đổi checkbox thành hoàn thành khi chỉ mới tạo nhánh hoặc bắt đầu viết mã.

### Follow-up review T5-C01 — 28/12/2026

A [review COMMENTED PR70 trên22b59ed](https://github.com/Nanromii/team_16_no_1/pull/70#pullrequestreview-6527214196), không blocker. Tiếp thu cả hai góp ý tùy chọn: phòng thủ projection200 trước render (lỗi không giả0/không giữ KPI cũ, retry chủ động) và credentials/cổng DB test linh hoạt nhưng giữ guard đúng DB/API-copy/source identity/tag/không3306. Không sửa backend History/Loan/schema/seed/helper/CI/lockfile/runtime.

Lượt mới PHP8.6.0/Node26.14.0/Vue3.5.47/MariaDB10.4.32 trên instance mới43371, user không-root có mật khẩu: **161/161 unit,202 overview HTTP/PDO,34 overview browser,66PHP lint,82modules build PASS**. Browser malformed200/network/empty/delay/403 là injections có nhãn; create→Vue borrow→Vue return→overview/History thật, fixture đã dọn. Rà39Markdown/HTML, cập nhật35docs liên quan và phân biệt snapshot T2/T4 với trạng thái T5; không giả rerun suite T4 riêng hoặc nghiệm thu nhóm. [Ma trận/lệnh/giới hạn](<docs/checkpoints/t5-c01-admin-overview.md#8-tiếp-thu-review-pr70-và-rà-soát-docs--28122026>). Commit/push/CI HEAD mới ghi theo kết quả PR, không dùng CI22b59ed thay SHA mới. Tại snapshot follow-up trước merge, C-BB-07 còn In Progress; hiện PR70 merged/#60 Closed, postmerge202HTTP+34browser PASS và C-BB-07 đã Completed theo banner/mụcC. Gate C02 đã kiểm riêng; không suy gate khác.

## 11. Lưu trữ lịch sử T4 — KHÔNG dùng làm trạng thái hoặc rerun ALL01

> Toàn bộ mục11 dưới đây là snapshot các ngày20–23/12 tại đúng SHA/thời điểm nêu. Các câu Open/In Progress/chưa merge/chưa có endpoint B chỉ đúng khi ghi; hiện hành xem mục9 T4 (ALL01 26/12), nơi #32–40 Closed/PR43–55 đã merged. Số test lịch sử giữ nguyên, không nhận chạy mới.

### Đóng góp riêng T4-C02 #39 — lịch sử20/12 trước chốt gate

> Những câu In Progress/chưa bắt đầu/C03 disabled/Blocked bên dưới là snapshot thời điểm ghi20/12 hoặc sync trước merge21/12, không phải hiện hành. Xem bảng issue và mục đồng bộ21/12 sau đây.

- **In Progress** trên `feat/t4-c02-user-device-search`, owner C, reviewer A — tuan-hoang-le; [checkpoint C02](<docs/checkpoints/t4-c02-user-device-search.md>) ghi test local, ảnh, giới hạn và checklist dự kiến GitHub. Push/tạo PR đã được chủ repo ủy quyền; [PR/CI của branch](https://github.com/Nanromii/team_16_no_1/pulls?q=is%3Apr+head%3Afeat%2Ft4-c02-user-device-search), còn chờ xác minh CI/review/merge/Closed.
- CH-06-T4/T5, C-RV-T4/T5, T4-01/04/05: C02 đóng góp API/User route/docs/test/bàn giao một phần; các ô gộp ở trên giữ chưa tích, không nhận toàn T4 đã hoàn tất.
- KT-01-T4/T5, KT-02, KT-05, KT-07-T4/T5: đã kiểm phần đọc No16 (quyền/ẩn đồ hỏng, filter/count/ảnh/session), **chưa** nghiệm thu UI khóa tài khoản, writer/khóa cạnh tranh, history/tổng quan hoặc upload mới. KT-03/04, C-BB-05/06 giữ chưa bắt đầu: nút disabled không phải mượn/trả.
- Snapshot C02 ban đầu không mang mã/bằng chứng C01 chưa merge vào branch C02. Ngày21/12, C01/PR #43 đồng bộ main `92efc8f` (PR #44 đã MERGED, #39 CLOSED) để giải quyết conflict, giữ đầy đủ C02 và chạy lại unit/shell No7 + No16; không suy từ merge/Closed riêng lẻ rằng mọi gate Completed của C02 đã được audit.

### Snapshot C01/C02/C03 — 21/12/2026 (UTC+7), lịch sử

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

### Lịch sử audit/blocked ALL01 — trước merge26/12/2026

> Các trạng thái Open/In Progress/local bên dưới chỉ đúng trước PR56 merge. Hiện hành: PR56 đã main02ba1db, #41 Closed, CI và smoke sau merge đạt theo mục9/12; không khôi phục blocker lịch sử.

- Đã cập nhật body/checklist GitHub #33/#34/#37/#40 theo bằng chứng thật, không xóa AC. Native dependencies #13/#32–40 Closed; review nguồn và phản hồi đã đối chiếu, không formal approval giả. #37 exact-main1f70f5e HTTP2483/browser44 và CI main51929309913 xanh.
- #41 đã có bình luận chứng cứ và gỡ label `blocked` vì dependency gate cũ không còn đúng; hiện **Open/In Progress**. Không tự merge/close. Review A và CI HEAD PR, merge, smoke main sau merge/nghiệm thu vẫn mở.
- Những lỗi mới ALL01 đã sửa/test trên branch không được hợp thức hóa thành đã có ở main hoặc sửa xuống yêu cầu. T4 kỹ thuật local đạt phạm vi audit; toàn T4 chưa Completed theo quy trình cho tới gate cuối.
- Giới hạn/owner: **A** SMTP/inbox mới và mail+DB unknown delivery (không outbox trong scope); **B/C** OracleMySQL/physical disconnect/crash/OS cleanup operational; **A/B/C** reviewPR/merge/smoke main sau merge. Mức: không blocker triển khai local nhưng phải giữ giới hạn vận hành và gate nghiệm thu; lịch tiếp theo là review PR ALL01 trước mốc03/01/2027. T5/profile/dashboard/NC còn mở riêng.

## 12. Đính chính phạm vi PR58 — chỉ T4 và toàn bộ docs liên quan

Chủ repo xác nhận không triển khai T5 lúc này. PR58/#57 là bổ sung đối chiếu/chốt **toàn bộ BB T4 và docs/checklist liên quan**, không T5-ALL. Đã gỡ toàn bộ No15/password/dashboard code/tests và báo cáo cuối T5 làm dư; application/tests đã gỡ toàn bộ T5; chỉ bổ sung fix/regression No13 Unicode thuộc T4. Checklist No15/dashboard/T5/NC giữ chưa bắt đầu. Không nhận27/27BB toàn đồ án đã hoàn thành; phần bắt buộc đến T4 đã đạt,3BB kế hoạchT5 còn mở.

**Fix bổ sung No13/T4 trên PR58 (chưa main):** đăng ký32Unicode có thể vượt72byte bcrypt; RegistrationModel dùng Argon2id cho đăng ký mới, không sửa reset/Admin/T5. Hai regression thêm vào suite A03 hiện có, **92/92 PASS**, A02 **101 PASS**. PHP62 lint,153/153unit,build79,Header39 (profile không form) và browserthiếtbị49 PASS sau thu gọn. Không lấy code/testsT5 đã xóa làm bằng chứng T4.

[Checkpoint bổ sung T4](<docs/checkpoints/project-completion.md>) ghi phạm vi, bằng chứng main, hồi quy sau khi thu gọn và giới hạn. Lịch sử commit/comment PR58 từng nói hoàn thiện toàn dự án đã bị **thay thế bởi đính chính này**, không phải phạm vi hiện hành. Không force-push để xóa lịch sử.

**Chốt hồi quy sửa phạm vi:** source T4 cuối cófixNo13 kiểmhash toànPHP, fullHTTP/PDO/concurrency **2647PASS** chạy tuần tự (2649 làlượttrướcfix, khôngcộng). A03Unicode92/A02101,PHP62lint,153unit/build79,Header39/profileplaceholderkhôngform,thiếtbịbrowser49 vàdocs38/888targets/21headings0missing. CIHEADcuốisaucommitđượckiểmtratrênPR58,khôngdùngCIcũT5.

## 12. T5-C02 — Completed30/12/2026 UTC+7

**Chốt hiện hành:** PR71 merged main `8680a901fff296b2ec1b0badb948d922462de2b6` lúc17:12:46 ngày30/12; #65 Closed/completed. Review A COMMENTED đã xử lý tại `bc16037`/`db26511`; CI HEAD `db26511` và main `8680a90` SUCCESS2/2. Smoke mới sau checkout exact-main **25loan component/state +59outcome PASS**; tree giống final HEAD đã chạy495HTTP/6CGI/30popup/28BB/173unit/337B01/135History/1248No16/71mail/72lint/build82. Không gọi full regression trước merge là rerun sau merge. [Bằng chứng chốt và checklist](<docs/checkpoints/t5-c02-borrow-popup-multi-image.md#10-chốt-sau-merge--30122026>), [PR comment](https://github.com/Nanromii/team_16_no_1/pull/71#issuecomment-8217573467). C-NC-01 đã tick; B chưa phản hồi mới, toàn T5 còn mở. #66 chỉ Ready sau gate, không triển khai trong lượt docs này.

### Snapshot triển khai/bàn giao28/12 (không phải trạng thái hiện hành)

Đã kiểm đủ4gate #41/#60; #60 PR70 merged main1297af4/#60 Closed/CIHEAD+main SUCCESS, smoke exact-main mới202HTTP/PDO+34browser PASS. Đồng bộ hai ô nghiệm thu #60 còn sót, **gỡ blocked #65 trước rồi mới tạo** branch `feat/t5-c02-borrow-popup-multi-image` từ1297af4. Không thay dependency/workflow hoặc mở gate C03.

C02 triển khai popup tại No16/1–5ảnh phase1; image đơn+route BB tương thích, transaction/cleanup/unknown/ownership/applied filters/focus/mobile được kiểm. Mới: **495loan HTTP/PDO,51outcome injection,6CGI413,30popup browser,28BB browser,165unit,68PHP lint,82modules build PASS**; No16 **1248HTTP** và History/Overview hồi quy riêng theo [ma trận](<docs/checkpoints/t5-c02-borrow-popup-multi-image.md>). Fixture cleanup xác minh; không CSV/popup trả/Admin nhiều ảnh/profile/SMTP mới. C-NC-01 chưa tick Completed; chờ PR/CIHEAD/reviewer/merge/smoke/Closed theo quy trình.

Rà toàn bộ40Markdown của repo cùng HTML mẫu, requirements/phân công và checkpoint T2/T4/T5; cập nhật35docs hiện có và checkpoint C02 mới, không chỉ PROGRESS. Requirements/HTML gốc, mail và fixture guide giữ vì không đổi yêu cầu/SMTP/bộảnh. Banner hiện trạng thay câu T5-C01 chờ merge đã cũ, giữ nguyên sốtest/checkbox/ngàySHA lịch sử. Contract/client/auth/upload/setup/DB/shell/No16/C03/History/handoff có nội dung tích hợp C02 cụ thể. Kiểm link local/line anchors/headings mới thực chạy; không coi đó là xác minh link ngoài hoặc mọi heading lịch sử.

**Bàn giao PR C02:** [PR71](https://github.com/Nanromii/team_16_no_1/pull/71) OPEN, branch đã push và reviewer A/tuan-hoang-le được request.4commit backend9a3d3f3/Vue9261b5b/test20a2413/docsb284728 tách riêng; [CI52266132151](https://github.com/Nanromii/team_16_no_1/actions/runs/52266132151) trênb284728 **PHP lint/Frontend build SUCCESS2/2**. Docs bàn giao theo sau không đổi code, final-HEAD CI đối chiếu PR/issue. Issue65 giữ OPEN/In Progress; chưa review A/B/merge/main smoke/Closed nên C-NC-01 chưa Completed, #66 không tự mở gate.

## T5-C04 — bàn giao hậu merge30/12/2026

[PR #72](https://github.com/Nanromii/team_16_no_1/pull/72) **MERGED** vào main`0005cb62df5ec4c8c8ef8f479ef46e2892e78f28` ngày30/12 lúc16:59:51UTC+7. A [review COMMENTED trên2391ed3](https://github.com/Nanromii/team_16_no_1/pull/72#pullrequestreview-6558181367); fix969227d giữ reconciliation exception khi RELEASE_LOCK lỗi, regression real DB-session disconnect red→green. Giữ source/test B01 và không lấy code công việc song song.

| Bằng chứng | Kết quả / source |
|---|---|
| CI HEAD PR cuối969227d | PHP lint + Frontend build **SUCCESS2/2**, [run52726165712](https://github.com/Nanromii/team_16_no_1/actions/runs/52726165712) |
| CI exact-main0005cb6 | **SUCCESS2/2**, [run52726307815](https://github.com/Nanromii/team_16_no_1/actions/runs/52726307815) |
| Local30/12 trước merge | PHP8.6.0/Node26.14.0/MariaDB10.4.32, instance43384:65reminder/15CLI/71mail/165unit/build82/PHP70lint PASS |
| Smoke sau merge | Exact-main0005cb6: **65reminder+15CLI/HTTP PASS**, API-copy hash khớp, fixture0/trigger0, private DB shutdown sạch; [biên bản](https://github.com/Nanromii/team_16_no_1/issues/67#issuecomment-8217249644) |
| Lịch sử28/12 (không rerun30/12) | Source1fb1700/tests70ae2f1/docsb9b5fb3:60reminder+15CLI/mail71/A02101/A0392/FE161/build82; giữ đúng ngày/source tại checkpoint |

Gate #41/#60 đã đủ trước tạo branch từmain1297af4. [Checkpoint](<docs/checkpoints/t5-c04-overdue-reminder.md>) / [runbook](<docs/overdue-reminder.md>) là nguồn matrix/lệnh/giới hạn. Delivery outcome additive đã được A review, A02/A03 HTTP contract không đổi; schema/seed/lockfile/runtime/CI/protection giữ nguyên.

**Còn mở:** live inbox reminder subject/bảng/UTF-8/rerun0mail tới recipient được phép; nghiệm thu live đầy đủ rồi mới ghi Completed. Code đã main nhưng **#67 Closed thủ công, live acceptance còn mở**, không phải chưa merge hoặc Completed. Không SMTP Internet/bật cron/Task Scheduler/DSH. Không lấy C04 thay BB No15, không tick T5-ALL01/#69 hoặc chặn gate BB bởi NC còn thiếu. Lượt docs hậu merge này chỉ đối chiếu bằng chứng, không chạy lại nghiệp vụ/live.

## T5-C03 — triển khai và kiểm thử30/12/2026 UTC+7

Issue [#66](https://github.com/Nanromii/team_16_no_1/issues/66), branch `feat/t5-c03-return-popup-multi-image` từ **local main5251340 đã pull**; dependency #41/#60/#65 đủ gate. Backend6c74f76/Vuea053a7b/testsc4d2594/evidence72c1c01, [checkpoint](<docs/checkpoints/t5-c03-return-popup-multi-image.md>) lưu expected/actual/lệnh/ảnh/injection/giới hạn. No16 mở Trả tại chỗ theo transaction ID chính chủ;1–5ảnh type2/order, không sửa ảnh mượn hoặc writer lock/conditional UPDATE/server clock. BB routes/image đơn còn chạy; History alias/count và overview đúng, CSV/SH01 không làm thay B.

**Kết quả mới, không cộng với lịch sử:**556HTTP/PDO+10CGI+70parser/outcome+36return-popup+30C02popup+28BBbrowser+177unit+135History+1248No16+46auth/48upload/71mail PASS, build82modules/PHP73lint. PHP8.6.0/Node26.14.0/Vue3.5.47/MariaDB10.4.32, DB/API/files/session riêng43376; fixture cuối24devices/21seedloans/0triggers. Unknown fault là injection/owned files, không OS crash/disconnect; không SMTP live/CSV test. Docs cập nhật sau triển khai, checklist kỹ thuật tick theo bằng chứng; **C-NC-02 đã Completed** sau review A COMMENTED được xử lý, PR76 merged/main703efc4/CI HEAD+main SUCCESS/smoke29unit+70outcome+36popup/#66Closed. Các số full regression phía trước là trước merge, không rerun sau merge. Không nghiệm thu thay #69 hoặc bật lịch C04.

## T5-A01 #59 — Đóng góp No15 đã chốt

> Phần triển khai ban đầu bên dưới là snapshot trước merge; hiện hành: **Completed:** PR77 merged main `1dfcb7f`, #59 Closed; CI final HEAD `f9bc2bc` và main [53094297130](https://github.com/Nanromii/team_16_no_1/actions/runs/53094297130) SUCCESS2/2; smoke exact-main **87 profile +207 unit/build84 PASS** theo [bằng chứng hậu merge No15](https://github.com/Nanromii/team_16_no_1/issues/59#issuecomment-8275446133). B góp ý qua PR comment, đã xử lý whitespace và xác nhận runtime; không có submitted review/APPROVED mới.

- **In Progress** trên `feat/t5-a01-user-profile` ([PR #77](https://github.com/Nanromii/team_16_no_1/pull/77), đã đồng bộ `main` `b12a902`), owner A — `tuan-hoang-le`, reviewer B — `Snowyn-856`; hồ sơ kiểm chứng tại [docs/checkpoints/t5-a01-user-profile.md](<docs/checkpoints/t5-a01-user-profile.md>).
- Phạm vi triển khai trên nhánh: `GET/POST /app/controller/my_profile.php`, `POST /app/controller/change_password.php`, `ProfileModel` (write-outcome & dọn ảnh an toàn theo T4-ALL01, `Argon2id` hỗ trợ mật khẩu 32 ký tự Unicode > 72 byte tương thích `bcrypt` seed), cập nhật `auth.php` (giữ `logged_in_at`, xoay session ID + CSRF sau đổi mật khẩu), `UserProfileView.vue` thay placeholder `#/user/profile`, bật mục `Hồ sơ cá nhân` cho User, kèm bộ kiểm thử `tests/user_profile_check.php` và `final-frontend/tests/user-profile.test.js`.
- [PR77 merged](https://github.com/Nanromii/team_16_no_1/pull/77), [#59 Closed](https://github.com/Nanromii/team_16_no_1/issues/59). B đã nhận xét qua PR comment (không có GitHub review/APPROVED): không blocker chức năng; yêu cầu dọn trailing whitespace và xác nhận runtime CI. Không ghi APPROVED hoặc lấy CI cũ thay CI HEAD cuối. Audit/test mới chỉ dẫn tại [checkpoint No15](<docs/checkpoints/t5-a01-user-profile.md>), không tự công bố kết quả mới ở lượt docs này.
- No15/A-BB-06 đã chốt theo source trên; các ô gộp T5-01…07 không tự tick vì còn review/merge/smoke của PR T5-ALL01. #69 đã gỡ blocked sau xác minh tiên quyết; #61 hiện triển khai trên PR84, #68 có hồ sơ riêng PR83; không nhận xong từ gate đủ hoặc sửa checkbox nghiệm thu gộp.

## T5-SH01 — #68/PR83, review và bổ sung02/01/2027

- [ ] **SH-NC-01 — không cộng điểm riêng:** In Progress trên `feat/t5-sh01-image-viewer`, [PR83](https://github.com/Nanromii/team_16_no_1/pull/83); B khởi tạo component/wiring, C review theo yêu cầu chủ repo và bổ sung lifecycle/test/docs. Tiên quyết #41/#59/#60 đã Closed/merged; không còn Blocked do các feature này.
- [x] Review chia riêng code/session, nested scroll/focus, test coverage và docs/checklist; không giả approval A/B.
- [x] Component dùng chung cho phòng, thiết bị Admin/User, History hai phase, user/avatar/Header, preview No9/10/17/18; không API/schema/seed/CRUD/upload mới. Lifecycle auth identity/hash/unmount và scroll lease dùng chung với AppDialog.
- [ ] Chốt acceptance sau required CI exact finalHEAD, merge/smoke main/#68Closed. [Matrix/lệnh/kết quả/giới hạn hiện hành](<docs/checkpoints/t5-sh01-image-viewer.md>); không dùng các số test T4/ALL01 làm rerun viewer.

## T5-A02 #61 — Đóng góp riêng NC (In Progress, không tích các mục gộp)

- **In Progress** trên `feat/t5-a02-inactive-user-cleanup` (đồng bộ từ `main` `ad473d7`), owner A — `tuan-hoang-le`, reviewer B — `Snowyn-856`; runbook vận hành tại [docs/inactive-user-cleanup.md](<docs/inactive-user-cleanup.md>), hồ sơ kiểm chứng tại [docs/checkpoints/t5-a02-inactive-user-cleanup.md](<docs/checkpoints/t5-a02-inactive-user-cleanup.md>).
- Phạm vi trên nhánh: `final-api/app/model/inactive_user_cleanup.php` (`GET_LOCK`, `READ COMMITTED`, `FOR UPDATE`, xóa theo từng ID kèm điều kiện `status = 0 AND created < NOW() - INTERVAL 1 DAY`, giữ FK, phân biệt `committed`/`rolled_back`/`unknown`, dọn ảnh 32-hex sau commit xác nhận + refcheck chéo `users`/`classrooms`), `final-api/batch/delete_inactive_users.php` (CLI-only, HTTP `404`, log UTC+7 gitignored, exit `0`/`1`/`64`) và bộ kiểm thử cách ly `tests/inactive_user_cleanup_check.php`.
- [PR84](https://github.com/Nanromii/team_16_no_1/pull/84) đã có `Closes #61`; CI baseline `16c5d19` SUCCESS2/2. [Review kỹ thuật điều phối](https://github.com/Nanromii/team_16_no_1/pull/84#pullrequestreview-6590713333) có 4 nhận xét tách riêng và [1 nhận xét bổ sung giới hạn tên khóa MySQL](https://github.com/Nanromii/team_16_no_1/pull/84#discussion_r5123031037), không thay review B/APPROVED. Sửa outcome post-COMMIT/log, fail-closed API-copy/DSN và race thật hai thứ tự; [harness mới](<tests/inactive_user_cleanup_run.ps1>) tạo instance/DB mới ngoài Git, không DROP/import đè.
- Giữ nguyên ô tổng `A-NC-01` và `T5-01…07` chưa tích: review B, required CI **HEAD sửa cuối**, merge `main`, smoke sau merge và #61 Closed chưa hoàn tất. Các ô triển khai/kiểm thử chi tiết được đối chiếu bằng [checkpoint](<docs/checkpoints/t5-a02-inactive-user-cleanup.md>); không tự cài/bật cron hay Task Scheduler.
