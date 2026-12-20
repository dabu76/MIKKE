# Prepares the DB section of backend/.env for MIKKE (PostgreSQL).
# - Only template defaults (sqlite / root / laravel ...) and commented-out lines are rewritten.
# - Values the user already set are never overwritten. A password is never written.
# Exit code: 0 = done (DB_PASSWORD is set), 10 = DB_PASSWORD is empty
param([Parameter(Mandatory = $true)][string]$EnvFile)

$ErrorActionPreference = 'Stop'

$raw = [IO.File]::ReadAllText($EnvFile)
$eol = if ($raw.Contains("`r`n")) { "`r`n" } else { "`n" }
$lines = New-Object 'System.Collections.Generic.List[string]'
foreach ($l in ($raw -split "\r?\n")) { $lines.Add($l) }

$rules = @(
    @{ Key = 'APP_NAME';      Value = 'MIKKE';     Defaults = @('Laravel') },
    @{ Key = 'DB_CONNECTION'; Value = 'pgsql';     Defaults = @('sqlite', 'mysql') },
    @{ Key = 'DB_HOST';       Value = '127.0.0.1'; Defaults = @() },
    @{ Key = 'DB_PORT';       Value = '5432';      Defaults = @('3306') },
    @{ Key = 'DB_DATABASE';   Value = 'mikke';     Defaults = @('laravel') },
    @{ Key = 'DB_USERNAME';   Value = 'postgres';  Defaults = @('root') },
    @{ Key = 'DB_PASSWORD';   Value = '';          Defaults = @() }
)

foreach ($r in $rules) {
    $k = $r.Key
    $active = -1
    $commented = -1
    for ($i = 0; $i -lt $lines.Count; $i++) {
        if ($lines[$i] -match "^$k=") { $active = $i; break }
        if ($commented -lt 0 -and $lines[$i] -match "^#\s*$k=") { $commented = $i }
    }
    if ($active -ge 0) {
        $cur = ($lines[$active] -replace "^$k=", '').Trim().Trim('"')
        if ($r.Defaults -contains $cur) { $lines[$active] = "$k=$($r.Value)" }
    }
    elseif ($commented -ge 0) { $lines[$commented] = "$k=$($r.Value)" }
    else { $lines.Add("$k=$($r.Value)") }
}

[IO.File]::WriteAllText($EnvFile, ($lines -join $eol), (New-Object System.Text.UTF8Encoding($false)))

$pw = ''
foreach ($l in $lines) { if ($l -match '^DB_PASSWORD=(.*)$') { $pw = $Matches[1].Trim().Trim('"'); break } }
if ([string]::IsNullOrEmpty($pw)) { exit 10 }
exit 0
