<#
.SYNOPSIS
    Queries current active Power & Sleep timeout values on Windows.
.DESCRIPTION
    Uses powercfg /query SCHEME_CURRENT to parse monitor-timeout and standby-timeout for AC and DC.
#>
[CmdletBinding()]
param ()

$ErrorActionPreference = "SilentlyContinue"

function Output-JsonResult {
    param (
        [bool]$Success,
        [string]$Message,
        [hashtable]$Data = @{},
        [int]$ExitCode = 0
    )
    $payload = @{
        success   = $Success
        message   = $Message
        timestamp = (Get-Date -Format "yyyy-MM-ddTHH:mm:ssZ")
        data      = $Data
    }
    Write-Output (ConvertTo-Json -InputObject $payload -Compress)
    exit $ExitCode
}

try {
    $rawQuery = (powercfg /query SCHEME_CURRENT 2>$null) -join "`n"

    function Extract-Timeout-Minutes {
        param (
            [string]$Content,
            [string]$SectionRegex
        )
        # Finds section matching $SectionRegex, then captures AC and DC setting index
        $res = @{ ac = 0; dc = 0 }
        if ($Content -match "(?s)$SectionRegex.*?Current AC Power Setting Index:\s+0x([0-9a-fA-F]+).*?Current DC Power Setting Index:\s+0x([0-9a-fA-F]+)") {
            $acSec = [Convert]::ToInt32($matches[1], 16)
            $dcSec = [Convert]::ToInt32($matches[2], 16)
            $res.ac = [Math]::Round($acSec / 60)
            $res.dc = [Math]::Round($dcSec / 60)
        }
        return $res
    }

    $video = Extract-Timeout-Minutes -Content $rawQuery -SectionRegex "(?:VIDEOIDLE|Turn off display after)"
    $sleep = Extract-Timeout-Minutes -Content $rawQuery -SectionRegex "(?:STANDBYIDLE|Sleep after)"

    # GPO Check
    $gpoKey = "HKLM:\SOFTWARE\Policies\Microsoft\Power\PowerSettings"
    $gpoOverride = (Test-Path $gpoKey) -and ((Get-ChildItem -Path $gpoKey -Recurse -ErrorAction SilentlyContinue).Count -gt 0)

    Output-JsonResult -Success $true -Message "Current power settings retrieved." -Data @{
        ac_screen_timeout_minutes = $video.ac
        dc_screen_timeout_minutes = $video.dc
        ac_sleep_timeout_minutes  = $sleep.ac
        dc_sleep_timeout_minutes  = $sleep.dc
        gpo_override_detected     = $gpoOverride
    } -ExitCode 0

} catch {
    Output-JsonResult -Success $false -Message $_.Exception.Message -ExitCode 1
}

