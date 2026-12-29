# OG image generator: 1200x630 split kun/tun (System.Drawing, build vositasiz)
Add-Type -AssemblyName System.Drawing

$w = 1200; $h = 630
$bmp = New-Object System.Drawing.Bitmap($w, $h)
$g = [System.Drawing.Graphics]::FromImage($bmp)
$g.SmoothingMode = 'AntiAlias'
$g.TextRenderingHint = 'AntiAliasGridFit'

# Chap yarmi — kun (qog'oz), o'ng yarmi — tun (terminal)
$cream = [System.Drawing.Color]::FromArgb(244, 241, 234)
$night = [System.Drawing.Color]::FromArgb(10, 15, 29)
$ink   = [System.Drawing.Color]::FromArgb(26, 26, 26)
$blue  = [System.Drawing.Color]::FromArgb(29, 78, 216)
$creamText = [System.Drawing.Color]::FromArgb(245, 235, 230)
$green = [System.Drawing.Color]::FromArgb(57, 255, 20)

$g.FillRectangle((New-Object System.Drawing.SolidBrush($cream)), 0, 0, 600, $h)
$g.FillRectangle((New-Object System.Drawing.SolidBrush($night)), 600, 0, 600, $h)

# Tun tomonida nozik grid
$gridPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(22, 57, 255, 20), 1)
for ($x = 600; $x -le $w; $x += 34) { $g.DrawLine($gridPen, $x, 0, $x, $h) }
for ($y = 0; $y -le $h; $y += 34) { $g.DrawLine($gridPen, 600, $y, $w, $y) }

$serif = New-Object System.Drawing.Font('Georgia', 44, [System.Drawing.FontStyle]::Bold)
$mono  = New-Object System.Drawing.Font('Consolas', 44, [System.Drawing.FontStyle]::Bold)
$small = New-Object System.Drawing.Font('Georgia', 20)
$smallM = New-Object System.Drawing.Font('Consolas', 20)

$inkB = New-Object System.Drawing.SolidBrush($ink)
$blueB = New-Object System.Drawing.SolidBrush($blue)
$creamB = New-Object System.Drawing.SolidBrush($creamText)
$greenB = New-Object System.Drawing.SolidBrush($green)

$g.DrawString('KOD ORQALI', $serif, $inkB, 60, 200)
$g.DrawString('FIKRLASH.', $serif, $blueB, 60, 265)
$g.DrawString("Davlatbek Norqobulov", $small, $inkB, 62, 380)

$g.DrawString('HAYOT ORQALI', $mono, $creamB, 640, 200)
$g.DrawString('YARATISH.', $mono, $greenB, 640, 265)
$g.DrawString('> system online_', $smallM, $greenB, 642, 380)

# O'rtada dualizm yulduzi
$starB = New-Object System.Drawing.SolidBrush($blue)
$pts = @()
for ($i = 0; $i -lt 8; $i++) {
    $ang = $i * [Math]::PI / 4 - [Math]::PI / 2
    $r = if ($i % 2 -eq 0) { 36 } else { 13 }
    $pts += New-Object System.Drawing.PointF((600 + $r * [Math]::Cos($ang)), (315 + $r * [Math]::Sin($ang)))
}
$g.FillPolygon($starB, $pts)

$out = Join-Path (Split-Path $PSScriptRoot -Parent) 'assets\og-image.png'
$bmp.Save($out, [System.Drawing.Imaging.ImageFormat]::Png)
$g.Dispose(); $bmp.Dispose()
Write-Output "OK: $out"
