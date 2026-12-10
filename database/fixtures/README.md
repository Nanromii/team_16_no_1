# Ảnh giả cho dữ liệu mẫu

85 ảnh PNG 32×24 tự tạo, chỉ là các ô màu phục vụ kiểm thử đường dẫn/tệp: 21 ảnh phòng, 24 ảnh thiết bị, 21 ảnh mượn và 19 ảnh trả. Mỗi bản ghi dùng tên khác nhau để việc thử xóa ảnh một đối tượng không ảnh hưởng đối tượng khác. User seed không có avatar, dùng ảnh mặc định sau này.

Không có ảnh người thật, ảnh lấy trên mạng, upload handler hay giao diện mới. Không dùng fixture để tuyên bố đã làm chức năng upload.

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

DB chỉ lưu tên tệp; URL được ghép với backend base + `/web/avatar/`, `/web/device/`, `/web/borrow/`. Không lưu đường dẫn tuyệt đối/URL vào DB và không nhận tên fixture như quyền truy cập tệp bất kỳ.
