<#
.SYNOPSIS
    Restores default Windows power scheme or resets to standard timeouts.
.DESCRIPTION
    Sets active power scheme back to Balanced (381b4222-f694-41f0-9685-ff5bb260df2e) or restores previous values.
#>
[CmdletBinding()]
param (
    [Parameter(Mandatory = $false)]
    [string]$TargetScheme = "381b4222-f694-41f0-9685-ff5bb260df2e" # Windows Balanced Scheme GUID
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
    powercfg /setactive $TargetScheme

    Output-JsonResult -Success $true -Message "Power scheme restored to default balanced." -Data @{
        active_scheme = $TargetScheme
    } -ExitCode 0
} catch {
    Output-JsonResult -Success $false -Message $_.Exception.Message -ExitCode 1
}

