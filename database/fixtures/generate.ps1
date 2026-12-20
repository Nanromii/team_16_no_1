# Deterministic local fixture artwork, not photos or user uploads.
# Run from the repository root with PowerShell on Windows.
$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing
$root = $PSScriptRoot
function New-Fixture([string]$folder, [string]$name, [string]$label, [string]$kind, [string]$color) {
    $bitmap = New-Object System.Drawing.Bitmap 320,240
    $g = [System.Drawing.Graphics]::FromImage($bitmap)
    $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
    $background = [System.Drawing.ColorTranslator]::FromHtml($color)
    $g.Clear($background)
    $pen = New-Object System.Drawing.Pen ([System.Drawing.Color]::White),7
    $brush = [System.Drawing.Brushes]::White
    if ($kind -eq 'room') {
        $g.DrawLine($pen,115,86,160,48); $g.DrawLine($pen,160,48,205,86)
        $g.DrawRectangle($pen,126,84,68,54); $g.DrawRectangle($pen,151,108,18,30)
    } elseif ($kind -eq 'person') {
        $g.FillEllipse($brush,141,45,38,38); $g.FillEllipse($brush,121,91,78,47)
    } else {
        $g.DrawRectangle($pen,115,48,90,62); $g.DrawLine($pen,160,112,160,135)
        $g.DrawLine($pen,136,136,184,136)
        if ($kind -eq 'borrow') { $g.DrawLine($pen,225,72,267,72); $g.DrawLine($pen,253,58,267,72); $g.DrawLine($pen,253,86,267,72) }
        if ($kind -eq 'return') { $g.DrawLine($pen,225,72,267,72); $g.DrawLine($pen,239,58,225,72); $g.DrawLine($pen,239,86,225,72) }
    }
    $font = New-Object System.Drawing.Font 'Segoe UI',32,([System.Drawing.FontStyle]::Bold)
    $format = New-Object System.Drawing.StringFormat
    $format.Alignment = [System.Drawing.StringAlignment]::Center
    $g.DrawString($label,$font,$brush,([System.Drawing.RectangleF]::new(0,152,320,66)),$format)
    $path = Join-Path (Join-Path $root $folder) $name
    $bitmap.Save($path,[System.Drawing.Imaging.ImageFormat]::Png)
    $format.Dispose(); $font.Dispose(); $pen.Dispose(); $g.Dispose(); $bitmap.Dispose()
}
1..21 | ForEach-Object { New-Fixture 'avatar' ('seed-classroom-{0:00}.png' -f $_) "PH$_" 'room' '#1A609F' }
2..21 | ForEach-Object { New-Fixture 'avatar' ('seed-user-{0:00}.png' -f $_) "GV$_" 'person' '#7553A6' }
1..24 | ForEach-Object { New-Fixture 'device' ('seed-device-{0:00}.png' -f $_) "TB$_" 'device' '#127A70' }
1..21 | ForEach-Object { New-Fixture 'borrow' ('seed-borrow-{0:00}.png' -f $_) "MUON$_" 'borrow' '#9A641B' }
3..21 | ForEach-Object { New-Fixture 'borrow' ('seed-return-{0:00}.png' -f $_) "TRA$_" 'return' '#46658B' }
Write-Output 'Generated 105 labeled fixtures (PH/GV/TB/MUON/TRA); user01 keeps the empty-avatar fallback case.'
