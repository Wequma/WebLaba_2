# Локальний запуск проєкту у Windows: залежності -> .env.local -> міграції -> дані -> адмін -> сервер.
# Запуск (з теки проєкту):
#   powershell -ExecutionPolicy Bypass -File run_local.ps1

$ErrorActionPreference = 'Stop'
Set-Location -Path $PSScriptRoot
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8

function Step($text) { Write-Host "`n== $text" -ForegroundColor Cyan }
function Fail($text) { Write-Host "`nПОМИЛКА: $text" -ForegroundColor Red; exit 1 }
function Run($exe, [string[]]$arguments) {
    & $exe @arguments
    if ($LASTEXITCODE -ne 0) { Fail "команда '$exe $($arguments -join ' ')' завершилась з помилкою" }
}

# ---------------------------------------------------------------------------
Step '1/7 Перевіряю PHP'
if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    Fail 'PHP не знайдено. Встановіть, наприклад: scoop install php (або Laragon) і перезапустіть термінал.'
}
& php -r 'echo PHP_VERSION, PHP_EOL;'
# усередині php -r лише одинарні лапки: Windows PowerShell 5.1 губить подвійні в аргументах
& php -r "exit(version_compare(PHP_VERSION, '8.2.0', '>=') ? 0 : 1);"
if ($LASTEXITCODE -ne 0) { Fail 'Потрібен PHP 8.2 або новіший.' }

# У Windows розширення вмикаються в php.ini. Якщо потрібного немає — пробуємо ввімкнути самі.
$required = @('pdo_sqlite', 'openssl', 'zip', 'mbstring')   # zip і openssl потрібні самому Composer
$loaded = (& php -m) | ForEach-Object { $_.Trim().ToLower() }
$missing = @($required | Where-Object { $loaded -notcontains $_ })
if ($missing.Count -gt 0) {
    $iniLine = (& php --ini) | Where-Object { $_ -like 'Loaded Configuration File*' }
    $ini = ($iniLine -split ':\s+', 2)[1].Trim()
    if (-not $ini -or $ini -eq '(none)' -or -not (Test-Path $ini)) {
        Fail ("Не ввімкнені розширення: $($missing -join ', '). php.ini не знайдено - скопіюйте php.ini-development у php.ini " +
              "у теці PHP і розкоментуйте рядки extension=" + ($missing -join ', extension='))
    }
    Write-Host "Вмикаю в $ini : $($missing -join ', ')"
    Copy-Item $ini "$ini.bak" -Force
    $text = Get-Content $ini -Raw
    foreach ($ext in $missing) {
        $pattern = '(?m)^[ \t]*;[ \t]*extension[ \t]*=[ \t]*(php_)?' + [regex]::Escape($ext) + '(\.dll)?[ \t]*(?=\r?$)'
        if ($text -match $pattern) {
            $text = [regex]::Replace($text, $pattern, "extension=$ext")
        } else {
            $text += "`r`nextension=$ext"
        }
    }
    # extension_dir потрібен, щоб PHP знайшов .dll розширень
    if ($text -match '(?m)^[ \t]*;[ \t]*extension_dir[ \t]*=[ \t]*"ext"') {
        $text = [regex]::Replace($text, '(?m)^[ \t]*;[ \t]*extension_dir[ \t]*=[ \t]*"ext"', 'extension_dir = "ext"')
    }
    Set-Content -Path $ini -Value $text -Encoding ascii
    $loaded = (& php -m) | ForEach-Object { $_.Trim().ToLower() }
    $still = @($required | Where-Object { $loaded -notcontains $_ })
    if ($still.Count -gt 0) { Fail "Не вдалося ввімкнути: $($still -join ', '). Перевірте php.ini вручну (копія: $ini.bak)." }
}
Write-Host 'PHP підходить'

# ---------------------------------------------------------------------------
Step '2/7 Composer'
New-Item -ItemType Directory -Force -Path var | Out-Null
if (Get-Command composer -ErrorAction SilentlyContinue) {
    $composer = 'composer'; $composerArgs = @()
} elseif (Get-Command scoop -ErrorAction SilentlyContinue) {
    Write-Host 'Встановлюю Composer через Scoop...'
    & scoop install composer
    $composer = 'composer'; $composerArgs = @()
} else {
    Write-Host 'Завантажую composer.phar у var\ (тека не комітиться)'
    & php -r "copy('https://getcomposer.org/download/latest-stable/composer.phar', 'var/composer.phar');"
    if (-not (Test-Path var\composer.phar)) { Fail 'Не вдалося завантажити Composer. Встановіть його з https://getcomposer.org/download/' }
    $composer = 'php'; $composerArgs = @('var\composer.phar')
}
Run $composer ($composerArgs + @('--version'))

# ---------------------------------------------------------------------------
Step '3/7 composer install'
Run $composer ($composerArgs + @('install', '--no-interaction'))

# ---------------------------------------------------------------------------
Step '4/7 Локальний секрет .env.local'
if (Test-Path .env.local) {
    Write-Host '.env.local вже є - не чіпаю'
} else {
    $secret = (& php -r 'echo bin2hex(random_bytes(16));')
    # ascii, а не UTF-16: інакше Symfony не прочитає файл
    Set-Content -Path .env.local -Value "APP_SECRET=$secret" -Encoding ascii
    Write-Host 'Створено .env.local (він у .gitignore)'
}

# ---------------------------------------------------------------------------
Step '5/7 Міграції та початкові дані'
Run php @('bin/console', 'doctrine:migrations:migrate', '--no-interaction')
Run php @('bin/console', 'app:books:import')

# ---------------------------------------------------------------------------
Step '6/7 Адміністратор'
$countOutput = (& php bin/console dbal:run-sql 'SELECT COUNT(*) AS n FROM [user]' 2>$null) -join ' '
$admins = 0
$numbers = [regex]::Matches($countOutput, '\b\d+\b')
if ($numbers.Count -gt 0) { $admins = [int]$numbers[$numbers.Count - 1].Value }
if ($admins -gt 0) {
    Write-Host 'Адміністратор уже є - пропускаю (змінити пароль: php bin/console app:admin:create ваш@email)'
} else {
    Write-Host 'Придумайте email і пароль для входу в адмінку (пароль не відображається під час введення):'
    & php bin/console app:admin:create
}

# ---------------------------------------------------------------------------
Step '7/7 Сервер'
Write-Host 'Сайт:     http://127.0.0.1:8000/'
Write-Host 'API:      http://127.0.0.1:8000/api/books'
Write-Host 'Адмінка:  http://127.0.0.1:8000/admin'
Write-Host ''
Write-Host 'Python-клієнти (у новому вікні терміналу, в цій же теці):'
Write-Host '  python client\client.py'
Write-Host '  python -m pip install -r client\requirements.txt; python client\admin_client.py'
Write-Host ''
Write-Host 'Зупинити сервер: Ctrl+C'
if (Get-Command symfony -ErrorAction SilentlyContinue) {
    & symfony serve --no-tls --port=8000
} else {
    & php -S 127.0.0.1:8000 -t public
}
