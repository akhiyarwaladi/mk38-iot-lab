param([string]$PhpPath = 'C:/xampp/php/php.exe')
$ErrorActionPreference = 'Stop'
$runtimePath = Join-Path $PSScriptRoot '.runtime'
New-Item -ItemType Directory -Force -Path $runtimePath | Out-Null
$installerPath = Join-Path $runtimePath 'composer-setup.php'
$signaturePath = Join-Path $runtimePath 'installer.sig'
Invoke-WebRequest -Uri 'https://getcomposer.org/installer' -OutFile $installerPath
Invoke-WebRequest -Uri 'https://composer.github.io/installer.sig' -OutFile $signaturePath
$expectedHash = (Get-Content -LiteralPath $signaturePath -Raw).Trim()
$actualHash = (Get-FileHash -LiteralPath $installerPath -Algorithm SHA384).Hash.ToLowerInvariant()
if ($actualHash -ne $expectedHash) { throw 'Checksum installer Composer tidak cocok.' }
& $PhpPath $installerPath --install-dir=$runtimePath --filename=composer.phar
if ($LASTEXITCODE -ne 0) { throw 'Pemasangan Composer belum berhasil.' }
Write-Output 'Siap. Jalankan php tools/.runtime/composer.phar install dari folder backend.'
