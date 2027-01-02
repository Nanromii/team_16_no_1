# T5-SH01 - Popup xem anh lon va tich hop

## Trang thai

Trien khai tren nhánh `feat/t5-sh01-image-viewer`, chua merge main.

## Wiring chung

- Component dung chung: `final-frontend/src/components/ImageViewer.vue`
- Room/admin: `ClassroomAvatar`, `ClassroomCreateView`, `ClassroomEditView`
- Device: `DeviceImage`, `DeviceCreateView`, `DeviceEditView`
- History/No16: `HistoryListView`, `UserDeviceListView`
- User/avatar: `UserAvatar`, `UserProfileView`, `AppHeader`
- Loan/return phase1/phase2: `LoanActionView`

## Ma tran expected/actual

| Kiem tra | Expected | Actual |
|---|---|---|
| Thumbnail mo anh goc tai cho | Khong doi route | Viewer mo bang `<dialog>` |
| Dong, x, click ngoai | Dong popup va tra focus | Da kiem thu bang Playwright |
| Escape/focus trap | Khong thoat modal bang tab | Escape tra focus; Tab giam sat trong modal |
| Mobile375px | Dialog khong tran viewport | Da mo va chup trực quan o375x812 |
| Anh loading/error | Co loading va fallback/hint loi | Co status loading/error; thumbnail wrapper fallback |
| Route/logout | Dong va don state | `hashchange` va `onBeforeUnmount` dong dialog |
| Nested modal | Giu draft mượn/tra | Khong thay LoanAction/AppDialog; viewer la modal con rieng |
| URL | Chi basename/helper an toan | Giu regex basename va `resolveBackendOrigin` hien hanh |
| Row/count/CRUD | Khong thay nghiep vu | Chi thay wrapper thumbnail, khong sua state/API/schema |

## Lenh da chay

```powershell
npm --prefix final-frontend run build
git diff --check
```

Kết quả build Node26.14.0/Vite8.4.1: PASS, 87 modules, không thay lockfile.

Browser chạy thật Vue + fixture preview tại loopback:

- Viewer mở PASS
- Escape đóng và trả focus PASS
- Nút Đóng PASS
- Click backdrop PASS
- Rời route dọn dialog PASS

Lần kiểm static seed API 8000 từng bị browser `ERR_BLOCKED_BY_ORB/CORS` khi response controller/static không có header allow đúng. Đây là giới hạn môi trường server đang chạy; không coi là PASS ảnh seed/API, không sửa starter CORS.

## Gioi han

- Chưa thay API/DB/schema/seed/lockfile/CI/branch protection.
- Chưa ghi Completed/merge/PR approval.
- Chưa chứng minh CI HEAD cuối hoặc smoke main repo.
