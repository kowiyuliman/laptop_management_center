<#
.SYNOPSIS
    Queries current desktop wallpaper status for Laptop Management Center (LMC).
.DESCRIPTION
    Retrieves wallpaper path from registry, determines file availability and SHA256 hash.
#>
[CmdletBinding()]
param (
    [Parameter(Mandatory = $false)]
    [string]$ExpectedHash = ""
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
    exit $ExitCode
}

try {
    $desktopKey = "HKCU:\Control Panel\Desktop"
    $wallpaperPath = ""
    $styleCode = ""

    if (Test-Path $desktopKey) {
        $wallpaperPath = (Get-ItemProperty -Path $desktopKey -Name "Wallpaper" -ErrorAction SilentlyContinue).Wallpaper
        $styleCode = (Get-ItemProperty -Path $desktopKey -Name "WallpaperStyle" -ErrorAction SilentlyContinue).WallpaperStyle
    }

    # Fallback to HKEY_USERS for active session if running as SYSTEM
    $isSystem = ([Security.Principal.WindowsIdentity]::GetCurrent().User.Value -eq "S-1-5-18")
    if (-not $wallpaperPath -and $isSystem) {
        $userSids = Get-ChildItem Registry::HKEY_USERS | Where-Object { $_.PSChildName -match "^S-1-5-21-" -and $_.PSChildName -notmatch "_Classes$" }
        foreach ($sid in $userSids) {
            $sidPath = "Registry::HKEY_USERS\$($sid.PSChildName)\Control Panel\Desktop"
            if (Test-Path $sidPath) {
                $val = (Get-ItemProperty -Path $sidPath -Name "Wallpaper" -ErrorAction SilentlyContinue).Wallpaper
                if ($val) {
                    $wallpaperPath = $val
                    $styleCode = (Get-ItemProperty -Path $sidPath -Name "WallpaperStyle" -ErrorAction SilentlyContinue).WallpaperStyle
                    break
                }
            }
        }
    }

    $fileExists = $false
    $currentHash = ""
    if ($wallpaperPath -and (Test-Path -Path $wallpaperPath -PathType Leaf)) {
        $fileExists = $true
        $currentHash = (Get-FileHash -Path $wallpaperPath -Algorithm SHA256).Hash.ToLower()
    }

    $matchesExpected = $false
    if ($ExpectedHash -and $currentHash) {
        $matchesExpected = ($currentHash.ToLower() -eq $ExpectedHash.ToLower())
    }

    Output-JsonResult -Success $true -Message "Wallpaper status retrieved." -Data @{
        wallpaper_path    = $wallpaperPath
        file_exists       = $fileExists
        sha256            = $currentHash
        style_code        = $styleCode
        matches_expected  = $matchesExpected
        is_user_modified  = ($ExpectedHash -and -not $matchesExpected)
    } -ExitCode 0

} catch {
    Output-JsonResult -Success $false -Message $_.Exception.Message -ExitCode 1
}

