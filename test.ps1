$profileDirectory = Join-Path $PSScriptRoot 'testing/environments'
$profiles = @('current') + @(Get-ChildItem -LiteralPath $profileDirectory -Filter '*.env' -File | Select-Object -ExpandProperty BaseName)
$suites = @('all', 'unit', 'single', 'upgrade', 'benchmark')

$verboseOutput = $false
$buildLog = $false
$remaining = @($args)
while ($remaining.Count -gt 0 -and $remaining[0] -cin @('-v', '--verbose', '--build-log')) {
    if ($remaining[0] -ceq '--build-log') { $buildLog = $true } else { $verboseOutput = $true }
    $remaining = @($remaining | Select-Object -Skip 1)
}

if ($remaining.Count -gt 0 -and $remaining[0] -in @('-h', '--help', '-?')) {
    Write-Output @"
Usage: .\test.ps1 [-v|--verbose] [--build-log] [profile] [suite] [test name, PHPUnit options, or benchmark size]
Profiles: $($profiles -join ', ')
Use php-matrix in place of a profile to run the PHP compatibility matrix.
Suites:   $($suites -join ', ')

  .\test.ps1
  .\test.ps1 -v unit
  .\test.ps1 php82
  .\test.ps1 php-matrix unit
  .\test.ps1 single IndexingTest::test_comments
  .\test.ps1 benchmark 10000
"@
    exit 0
}

function Write-TestLine($line) {
    $color = switch -Regex ($line) {
        '^(FAIL |ERROR |Run failed\.)' { 'Red'; break }
        '^SKIP ' { 'Yellow'; break }
        '^(PASS |Run complete\.)' { 'Green'; break }
        '^(Running |Relevanssi tests \||Benchmark:)' { 'Cyan'; break }
    }
    if ($color -and -not [Console]::IsOutputRedirected -and -not (Test-Path Env:NO_COLOR)) {
        if ($Host.UI.SupportsVirtualTerminal) {
            $foreground = @{ Red = 91; Yellow = 93; Green = 92; Cyan = 96 }[$color]
            $escape = [char]27
            Write-Host "$escape[${foreground}m$line$escape[39m"
        } else {
            Write-Host $line -ForegroundColor $color
        }
    } else {
        Write-Output $line
    }
}

$previousEncoding = [Console]::OutputEncoding
$useUtf8 = $previousEncoding.CodePage -ne 65001

if ($remaining.Count -gt 0 -and $remaining[0] -ceq 'php-matrix') {
    $remaining = @($remaining | Select-Object -Skip 1)
    if ($remaining.Count -gt 0 -and $remaining[0] -cnotin @('all', 'unit', 'single', 'upgrade')) {
        [Console]::Error.WriteLine('Use all, unit, single, or upgrade with php-matrix.')
        exit 2
    }

    $previousResults = $env:TEST_RESULTS_DIR
    $resultsRoot = if ($previousResults) { $previousResults } else { './.test-results' }
    $flags = @()
    if ($verboseOutput) { $flags += '-v' }
    if ($buildLog) { $flags += '--build-log' }
    $failed = @()
    try {
        if ($useUtf8) { [Console]::OutputEncoding = [Text.UTF8Encoding]::new($false) }
        foreach ($target in Get-Content -LiteralPath (Join-Path $PSScriptRoot 'testing/php-profiles.txt')) {
            $env:TEST_RESULTS_DIR = Join-Path $resultsRoot $target
            & $PSCommandPath @flags $target @remaining
            if ($LASTEXITCODE -ne 0) { $failed += $target }
        }
    } finally {
        if ($useUtf8) { [Console]::OutputEncoding = $previousEncoding }
        $env:TEST_RESULTS_DIR = $previousResults
    }
    if ($failed.Count -gt 0) {
        Write-TestLine "FAIL PHP matrix | $($failed -join ', ')"
        exit 1
    }
    Write-TestLine "PASS PHP matrix | Reports in $resultsRoot"
    exit 0
}

$profile = 'current'
$suite = 'all'
if ($remaining.Count -gt 0 -and $profiles -ccontains $remaining[0]) {
    $profile = $remaining[0]
    $remaining = @($remaining | Select-Object -Skip 1)
}
if ($remaining.Count -gt 0) {
    $suite = $remaining[0]
    $remaining = @($remaining | Select-Object -Skip 1)
}

if ($suites -cnotcontains $suite) {
    [Console]::Error.WriteLine("Unknown profile or suite '$suite'. Run .\test.ps1 --help.")
    exit 2
}
if ($remaining.Count -gt 0 -and $suite -eq 'all') {
    [Console]::Error.WriteLine("Choose unit, single, or upgrade to filter PHP tests.")
    exit 2
}
if ($suite -ne 'benchmark' -and $remaining.Count -gt 0 -and $remaining[0] -notlike '-*') {
    $remaining = @('--filter') + $remaining
}
if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    [Console]::Error.WriteLine('Docker was not found. Install and start Docker Desktop.')
    exit 1
}

$command = @('compose', '--ansi', 'never')
if ($buildLog) {
    $command += @('--progress', 'plain')
} else {
    $command += @('--progress', 'quiet')
}
if ($profile -ne 'current') {
    $command += @('--env-file', "testing/environments/$profile.env")
}
$command += @('run', '-T', '--interactive=false', '--rm', '--build')
switch ($suite) {
    'all'  { $command += 'test' }
    'unit' { $command += @('--no-deps', 'unit') }
    default { $command += @('test', $suite) }
}

Push-Location -LiteralPath $PSScriptRoot
$previousVerbosity = $env:TEST_VERBOSE
try {
    if ($useUtf8) { [Console]::OutputEncoding = [Text.UTF8Encoding]::new($false) }
    if ($verboseOutput) { $env:TEST_VERBOSE = '1' }
    $heading = "Relevanssi tests | $profile | $suite"
    if ([Console]::IsOutputRedirected -or (Test-Path Env:NO_COLOR)) {
        Write-Output $heading
        & docker @command @remaining
    } else {
        Write-TestLine $heading
        & docker @command @remaining | ForEach-Object { Write-TestLine $_ }
    }
    $code = $LASTEXITCODE
} finally {
    if ($useUtf8) { [Console]::OutputEncoding = $previousEncoding }
    $env:TEST_VERBOSE = $previousVerbosity
    Pop-Location
}
exit $code
