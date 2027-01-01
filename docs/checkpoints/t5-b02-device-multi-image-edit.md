# T5-B02 — NC No10: Thêm và xóa riêng từng ảnh thiết bị

## Trạng thái

**01/01/2027 (UTC+7): In Progress — implementation/checkpoint/tests on branch; no merge, main smoke or Issue Closed yet.**

- Branch: `feat/t5-b02-device-multi-image-edit`
- Scope: NC No10 only. BB T4-B03 remains the base behavior and is not replaced.
- Source is not acceptance-complete until implementation is tested on disposable DB/API/files/session and reviewed.

## Contract

- Edit detail loads every valid image ordered by `sort_order ASC, id ASC`; every image has an individual delete action.
- Edit accepts `delete_image_ids[]` and `images[]`.
- `delete_image_ids[]` must be a list of positive decimal IDs, unique and owned by the device under edit.
- Retained images keep existing order; newly uploaded images append after `max(sort_order)+1`.
- Deleting the primary promotes the remaining smallest `sort_order/id` row.
- Final retained plus new count must be 1–10.
- `image` remains backward-compatible for BB single-primary replacement.

## Implementation evidence

| Area | Expected | Implementation |
|---|---|---|
| UI | 3-step edit, keep draft/Files/selection, individual delete, multi-add | [DeviceEditView.vue](../../final-frontend/src/views/DeviceEditView.vue) |
| Frontend state | Readonly validate, no replay, same-admission guards | [device-form.test.js](../../final-frontend/tests/device-form.test.js) |
| HTTP contract | Reject malformed/foreign/duplicate IDs and final 0/11 | [devices.php](../../final-api/app/controller/devices.php) |
| Transaction | Parent→device lock, loan block, current image state | [devices.php](../../final-api/app/model/devices.php) |
| Cleanup | New files clean on known rollback; old files unlink post-commit/refcheck | [devices.php](../../final-api/app/model/devices.php) |
| Read compatibility | Admin/User/loan/detail use one thumbnail and ordered `images[]` | Existing No9 read projection/model |

## Test matrix

| Case | Expected | Test location |
|---|---|---|
| Keep all / add only / delete only / add+delete | 200 and correct final collection | HTTP suite; frontend unit |
| Final 0 / 11 | 422 read-only | HTTP suite |
| Fake, other-device, duplicate, malformed ID | 422, no DB/file mutation | HTTP suite |
| Delete primary | Remaining first becomes thumbnail | HTTP suite |
| New order | `max sort_order + 1..` | HTTP suite |
| 2 MiB exact / >2 MiB | Exact succeeds; >2 MiB 422 | HTTP/upload suites |
| Upload/DB/FS rollback | Rollback/dedicated cleanup, no orphan active file | Existing outcome/fault suites plus No10 HTTP suite |
| Unknown outcome | 500, preserve for reconciliation, no replay | Existing outcome suite + frontend uncertain handling |
| Borrow/edit race | 409; reload required | Existing/No10 writer suites |
| Admin/User/history/loan | No count multiplication, primary thumbnail | Existing B02/No9/B03 suites |
| Stale edit, session loss, F5, double submit | Reload/no replay; File/draft preserved where applicable | Frontend unit/browser |

## Reproduction

```powershell
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
Get-ChildItem final-api,tests -Recurse -Filter *.php | ForEach-Object { php -n -l $_.FullName }
php tests/device_multi_image_check.php <DISPOSABLE_API_ROOT>
php tests/device_create_edit_check.php <DISPOSABLE_API_ROOT>
php tests/b02_edge_check.php <DISPOSABLE_API_ROOT>
```

Set `NO1_TEST_DSN`, `NO1_TEST_BASE_URL`, and disposable credentials explicitly; never point the suite at a development DB or repository `final-api`.

## Remaining acceptance gates

- Run full matrix on disposable DB/API/files/session.
- Capture desktop/mobile/keyboard evidence.
- Link the issue/PR and preserve reviewer responses.
- Required PHP lint and frontend build must be green on final HEAD.
- PR merge, exact-main smoke, and issue Closed before marking Completed.
