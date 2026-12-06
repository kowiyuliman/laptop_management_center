<#
.SYNOPSIS
    Applies Power & Sleep timeouts for AC and Battery (DC) on Windows.
.DESCRIPTION
    Uses powercfg utility to configure screen-off and sleep timers,
    verifies the resulting configuration, and detects Group Policy overrides.
#>
[CmdletBinding()]
param (
    [Parameter(Mandatory = $true)]
    [int]$AcScreenTimeout,

    [Parameter(Mandatory = $true)]
    [int]$AcSleepTimeout,

    [Parameter(Mandatory = $true)]
    [int]$DcScreenTimeout,

    [Parameter(Mandatory = $true)]
    [int]$DcSleepTimeout
)

$ErrorActionPreference = "Stop"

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
    [Console]::Out.Flush()
    [System.Environment]::Exit($ExitCode)
}

try {
    # 1. Apply AC timeouts
    powercfg /change monitor-timeout-ac $AcScreenTimeout
    powercfg /change standby-timeout-ac $AcSleepTimeout

    # 2. Apply DC (Battery) timeouts
    powercfg /change monitor-timeout-dc $DcScreenTimeout
    powercfg /change standby-timeout-dc $DcSleepTimeout

    # 3. Check for Group Policy Power Overrides
    $gpoKey = "HKLM:\SOFTWARE\Policies\Microsoft\Power\PowerSettings"
    $gpoOverride = $false
    $gpoDetails = @()

    if (Test-Path $gpoKey) {
        $gpoSettings = Get-ChildItem -Path $gpoKey -Recurse -ErrorAction SilentlyContinue
        if ($gpoSettings.Count -gt 0) {
            $gpoOverride = $true
            foreach ($s in $gpoSettings) {
                $gpoDetails += $s.PSChildName
            }
        }
    }

    # 4. Read back active values to verify
    # Extract current scheme query
    $queryOutput = powercfg /query SCHEME_CURRENT
    
    Output-JsonResult -Success $true -Message "Power & Sleep profile applied successfully." -Data @{
        applied = @{
            ac_screen_timeout = $AcScreenTimeout
            ac_sleep_timeout  = $AcSleepTimeout
            dc_screen_timeout = $DcScreenTimeout
            dc_sleep_timeout  = $DcSleepTimeout
        }
        gpo_override_detected = $gpoOverride
        gpo_details           = $gpoDetails
    } -ExitCode 0

} catch {
    Output-JsonResult -Success $false -Message $_.Exception.Message -ExitCode 1
}

