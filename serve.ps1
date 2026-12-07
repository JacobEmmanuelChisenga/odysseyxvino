# Use PHP 8.5 for this Laravel app (ignores XAMPP PHP 8.2 on PATH)
$Php = "C:\php-8.5.9-nts-Win32-vs17-x64\php.exe"
if (-not (Test-Path $Php)) {
    Write-Error "PHP 8.5 not found at $Php"
    exit 1
}
& $Php artisan serve @args
