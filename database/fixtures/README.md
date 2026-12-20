# Ảnh giả cho dữ liệu mẫu

105 ảnh PNG **320×240**, có nhãn/icon tự vẽ để nhận biết: **PH1–PH21** (ngôi nhà, xanh dương), **GV2–GV21** (người, tím), **TB1–TB24** (thiết bị, xanh lục), **MUON1–MUON21** và **TRA3–TRA21** (thiết bị/mũi tên, màu riêng). Mỗi bản ghi dùng tệp riêng để thử xóa không ảnh hưởng đối tượng khác. User01 giữ avatar rỗng để test fallback; User02–21 dùng ảnh GV tương ứng trong seed mới. Tạo lại bằng [generate.ps1](<generate.ps1>), không dùng ảnh thật hoặc dịch vụ sinh ảnh.

Không có ảnh người thật hoặc ảnh lấy trên mạng. Fixture chỉ phục vụ dữ liệu mẫu; việc sinh ảnh không thay kiểm thử upload. Với DB cũ, **không import lại seed**: ảnh PH/TB/MUON/TRA giữ nguyên basename nên chỉ cần cập nhật bản sao fixture local. Avatar GV mới chỉ có trong seed nhập mới; muốn đổi avatar trên DB cũ thực hiện có kiểm soát sau này, không tự sửa dữ liệu người dùng.

Sau khi import SQL, từ gốc repo chạy PowerShell để sao chép vào các thư mục local bị Git ignore. Lệnh **không ghi đè** tệp đang có:

```powershell
foreach ($group in @('avatar', 'device', 'borrow')) {
    $source = Join-Path 'database/fixtures' $group
    $destination = Join-Path 'final-api/web' $group
    New-Item -ItemType Directory -Path $destination -Force | Out-Null
    foreach ($file in Get-ChildItem -LiteralPath $source -Filter 'seed-*.png' -File) {
        $target = Join-Path $destination $file.Name
        if (Test-Path -LiteralPath $target) {
            Write-Host "Đã tồn tại, giữ nguyên: $target"
        } else {
            Copy-Item -LiteralPath $file.FullName -Destination $target
        }
    }
}
```

Để cập nhật ảnh seed cũ thành ảnh có nhãn (chỉ ghi đè basename `seed-*.png` thuộc bộ fixture, không đổi DB hoặc upload thật), chạy từ gốc repo:

```powershell
./database/fixtures/install.ps1
```

DB chỉ lưu tên tệp; URL được ghép với backend base + `/web/avatar/`, `/web/device/`, `/web/borrow/`. Không lưu đường dẫn tuyệt đối/URL vào DB và không nhận tên fixture như quyền truy cập tệp bất kỳ.
