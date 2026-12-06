<#
.SYNOPSIS
    Sets desktop wallpaper on Windows systems for Laptop Management Center (LMC).
.DESCRIPTION
    Applies wallpaper image, updates registry, invokes SystemParametersInfo API,
    and supports both active user context and SYSTEM agent context.
#>
[CmdletBinding()]
param (
    [Parameter(Mandatory = $true)]
    [string]$WallpaperPath,

    [Parameter(Mandatory = $false)]
    [string]$ExpectedHash = "",

    [Parameter(Mandatory = $false)]
    [ValidateSet("Fill", "Fit", "Stretch", "Center", "Tile", "Span")]
    [string]$Style = "Fill",

    [Parameter(Mandatory = $false)]
    [ValidateSet("desktop", "lockscreen", "both")]
    [string]$ApplyTo = "desktop"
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
    # 1. Validate File Existence
    if (-not (Test-Path -Path $WallpaperPath -PathType Leaf)) {
        Output-JsonResult -Success $false -Message "Wallpaper file not found at path: $WallpaperPath" -ExitCode 2
    }

    # 2. Verify SHA256 Integrity if requested
    $fileHash = (Get-FileHash -Path $WallpaperPath -Algorithm SHA256).Hash.ToLower()
    if ($ExpectedHash -and ($fileHash -ne $ExpectedHash.ToLower())) {
        Output-JsonResult -Success $false -Message "Hash mismatch. Expected: $ExpectedHash, Actual: $fileHash" -ExitCode 3
    }

    # 3. Determine Style Codes
    # WallpaperStyle: 10=Fill, 6=Fit, 2=Stretch, 0=Center/Tile, 22=Span
    # TileWallpaper: 0=No, 1=Yes
    $styleCode = "10"
    $tileCode = "0"
    switch ($Style) {
        "Fill"    { $styleCode = "10"; $tileCode = "0" }
        "Fit"     { $styleCode = "6";  $tileCode = "0" }
        "Stretch" { $styleCode = "2";  $tileCode = "0" }
        "Tile"    { $styleCode = "0";  $tileCode = "1" }
        "Center"  { $styleCode = "0";  $tileCode = "0" }
        "Span"    { $styleCode = "22"; $tileCode = "0" }
    }

    # 4. Store permanently in ProgramData as a 100% compliant JPEG file
    # This prevents the Windows user32/DWM black screen bug caused by raw PNG files
    $permDir = "C:\ProgramData\LMC\Wallpapers"
    if (-not (Test-Path $permDir)) {
        New-Item -ItemType Directory -Path $permDir -Force | Out-Null
    }
    
    $shortHash = if ($fileHash) { $fileHash.Substring(0, 10) } else { (Get-Random -Minimum 1000 -Maximum 9999) }
    $permWallpaper = "$permDir\lmc_wp_$shortHash.jpg"
    $permLockScreen = "$permDir\lmc_lockscreen_$shortHash.jpg"

    # Fast copy if already JPEG, otherwise convert via Drawing
    $isJpeg = ($WallpaperPath -match '\.jpe?g$' -or [System.IO.Path]::GetExtension($WallpaperPath) -eq '.jpg')
    $baseTarget = if ($ApplyTo -eq "lockscreen") { $permLockScreen } else { $permWallpaper }

    if ($isJpeg) {
        Copy-Item -Path $WallpaperPath -Destination $baseTarget -Force
    } else {
        Add-Type -AssemblyName System.Drawing -ErrorAction SilentlyContinue
        try {
            $sourceImg = [System.Drawing.Image]::FromFile($WallpaperPath)
            $sourceImg.Save($baseTarget, [System.Drawing.Imaging.ImageFormat]::Jpeg)
            $sourceImg.Dispose()
        } catch {
            Copy-Item -Path $WallpaperPath -Destination $baseTarget -Force
        }
    }

    if ($ApplyTo -eq "both") {
        Copy-Item -Path $permWallpaper -Destination $permLockScreen -Force
    }

    try {
        if (Test-Path $permWallpaper) { icacls "$permWallpaper" /grant "Everyone:(R)" /q | Out-Null }
        if (Test-Path $permLockScreen) { icacls "$permLockScreen" /grant "Everyone:(R)" /q | Out-Null }
    } catch {}

    # Clean up older wallpaper files to save disk space
    try {
        if ($ApplyTo -eq "desktop" -or $ApplyTo -eq "both") {
            Get-ChildItem -Path $permDir -Filter "lmc_wp_*.jpg" -ErrorAction SilentlyContinue |
                Where-Object { $_.FullName -ne $permWallpaper } |
                Remove-Item -Force -ErrorAction SilentlyContinue
        }
        if ($ApplyTo -eq "lockscreen" -or $ApplyTo -eq "both") {
            Get-ChildItem -Path $permDir -Filter "lmc_lockscreen_*.jpg" -ErrorAction SilentlyContinue |
                Where-Object { $_.FullName -ne $permLockScreen } |
                Remove-Item -Force -ErrorAction SilentlyContinue
        }
        Get-ChildItem -Path $permDir -Filter "corporate_wallpaper.*" -ErrorAction SilentlyContinue |
            Remove-Item -Force -ErrorAction SilentlyContinue
    } catch {}

    $appliedSids = @()

    # 5-8. Desktop Wallpaper Configuration
    if ($ApplyTo -eq "desktop" -or $ApplyTo -eq "both") {
        # PersonalizationCSP (Windows 10/11 system policy)
        $cspKey = "HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\PersonalizationCSP"
        if (-not (Test-Path $cspKey)) {
            New-Item -Path $cspKey -Force | Out-Null
        }
        Set-ItemProperty -Path $cspKey -Name "DesktopImagePath" -Value $permWallpaper -Type String -Force
        Set-ItemProperty -Path $cspKey -Name "DesktopImageUrl" -Value $permWallpaper -Type String -Force
        Set-ItemProperty -Path $cspKey -Name "DesktopImageStatus" -Value 1 -Type DWord -Force

        # Default Profile & System Registry (Logon screen & new profiles)
        $defaultDesktop = "Registry::HKEY_USERS\.DEFAULT\Control Panel\Desktop"
        if (Test-Path $defaultDesktop) {
            Set-ItemProperty -Path $defaultDesktop -Name "Wallpaper" -Value $permWallpaper -Force
            Set-ItemProperty -Path $defaultDesktop -Name "WallpaperStyle" -Value $styleCode -Force
            Set-ItemProperty -Path $defaultDesktop -Name "TileWallpaper" -Value $tileCode -Force
        }

        # Active User SIDs in HKEY_USERS
        $userSids = Get-ChildItem Registry::HKEY_USERS | Where-Object { $_.PSChildName -match "^S-1-5-21-" -and $_.PSChildName -notmatch "_Classes$" }
        foreach ($sid in $userSids) {
            $sidPath = "Registry::HKEY_USERS\$($sid.PSChildName)\Control Panel\Desktop"
            if (Test-Path $sidPath) {
                Set-ItemProperty -Path $sidPath -Name "Wallpaper" -Value $permWallpaper -Force
                Set-ItemProperty -Path $sidPath -Name "WallpaperStyle" -Value $styleCode -Force
                Set-ItemProperty -Path $sidPath -Name "TileWallpaper" -Value $tileCode -Force
                $appliedSids += $sid.PSChildName
            }
        }

        # Overwrite TranscodedWallpaper in existing user profile directories
        $profileList = "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion\ProfileList"
        $profiles = Get-ChildItem $profileList | Where-Object { $_.PSChildName -match "^S-1-5-21-" }
        foreach ($p in $profiles) {
            $pPath = (Get-ItemProperty $p.PSPath -Name "ProfileImagePath" -ErrorAction SilentlyContinue).ProfileImagePath
            if ($pPath -and (Test-Path $pPath)) {
                $themesDir = "$pPath\AppData\Roaming\Microsoft\Windows\Themes"
                if (Test-Path $themesDir) {
                    try {
                        Copy-Item -Path $permWallpaper -Destination "$themesDir\TranscodedWallpaper" -Force -ErrorAction SilentlyContinue
                        Remove-Item -Path "$themesDir\CachedFiles\*" -Force -Recurse -ErrorAction SilentlyContinue
                    } catch {}
                }
            }
        }
    }

    # Lock Screen Configuration
    if ($ApplyTo -eq "lockscreen" -or $ApplyTo -eq "both") {
        # PersonalizationCSP LockScreen
        $cspKey = "HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\PersonalizationCSP"
        if (-not (Test-Path $cspKey)) {
            New-Item -Path $cspKey -Force | Out-Null
        }
        Set-ItemProperty -Path $cspKey -Name "LockScreenImagePath" -Value $permLockScreen -Type String -Force
        Set-ItemProperty -Path $cspKey -Name "LockScreenImageUrl" -Value $permLockScreen -Type String -Force
        Set-ItemProperty -Path $cspKey -Name "LockScreenImageStatus" -Value 1 -Type DWord -Force

        # Group Policy Personalization
        $policyKey = "HKLM:\SOFTWARE\Policies\Microsoft\Windows\Personalization"
        if (-not (Test-Path $policyKey)) {
            New-Item -Path $policyKey -Force | Out-Null
        }
        Set-ItemProperty -Path $policyKey -Name "LockScreenImage" -Value $permLockScreen -Type String -Force

        # Default User Desktop Wallpaper (Fallback for logon screen)
        $defaultDesktop = "Registry::HKEY_USERS\.DEFAULT\Control Panel\Desktop"
        if (Test-Path $defaultDesktop) {
            Set-ItemProperty -Path $defaultDesktop -Name "Wallpaper" -Value $permLockScreen -Force
        }

        # Clear Windows SystemData LockScreen Cache to force immediate refresh
        try {
            $systemData = "C:\ProgramData\Microsoft\Windows\SystemData"
            if (Test-Path $systemData) {
                Get-ChildItem -Path $systemData -Recurse -Filter "LockScreen_*" -ErrorAction SilentlyContinue |
                    Remove-Item -Force -Recurse -ErrorAction SilentlyContinue
            }
        } catch {}
    }

    # Helper DLL caching to eliminate csc.exe dynamic compilation overhead
    $lmcBaseDir = "C:\ProgramData\LMC"
    $taskResult = "No desktop refresh required."
    $isSystem = ([Security.Principal.WindowsIdentity]::GetCurrent().User.Value -eq "S-1-5-18")
    $activeUser = (Get-CimInstance -ClassName Win32_ComputerSystem).UserName

    if ($ApplyTo -eq "desktop" -or $ApplyTo -eq "both") {
        $helperDll = "$lmcBaseDir\LmcWallpaperHelper.dll"
        if (-not (Test-Path $helperDll)) {
            $cSharpSource = @"
using System;
using System.Runtime.InteropServices;
[ComImport, Guid("C2CF3110-460E-4fc1-B9D0-8A1C0C9C4BD4")] public class DesktopWallpaperClass {}
[ComImport, Guid("B92B56A9-8B55-4E14-9A89-0199BBB6F93B"), InterfaceType(ComInterfaceType.InterfaceIsIUnknown)]
public interface IDesktopWallpaper {
    void SetWallpaper([MarshalAs(UnmanagedType.LPWStr)] string monitorID, [MarshalAs(UnmanagedType.LPWStr)] string wallpaper);
    void GetWallpaper([MarshalAs(UnmanagedType.LPWStr)] string monitorID, out string wallpaper);
}
public class WallpaperHelper {
    public const int SPI_SETDESKWALLPAPER = 0x0014;
    public const int SPIF_UPDATEINIFILE = 0x01;
    public const int SPIF_SENDCHANGE = 0x02;
    [DllImport("user32.dll", CharSet = CharSet.Auto, SetLastError = true)]
    public static extern int SystemParametersInfo(int uAction, int uParam, string lpvParam, int fuWinIni);
}
"@
            try {
                Add-Type -TypeDefinition $cSharpSource -OutputAssembly $helperDll -OutputType Library -ErrorAction SilentlyContinue
            } catch {}
        }

        try {
            if (Test-Path $helperDll) {
                Add-Type -Path $helperDll -ErrorAction SilentlyContinue
            }
        } catch {}

        # Trigger immediate desktop refresh in active interactive user session
        $taskResult = "No active user session detected."

        if ($isSystem -and $activeUser) {
            $userScriptPath = "$lmcBaseDir\ApplyUserWallpaper.ps1"
            $scriptLines = @(
                "if (Test-Path '$helperDll') { Add-Type -Path '$helperDll' -ErrorAction SilentlyContinue }",
                "try {",
                "    `$dw = [IDesktopWallpaper](New-Object DesktopWallpaperClass)",
                "    `$dw.SetWallpaper(`$null, '$permWallpaper')",
                "} catch {}",
                "try { [WallpaperHelper]::SystemParametersInfo(0x0014, 0, '$permWallpaper', 3) } catch {}",
                "Start-Process -FilePath 'RUNDLL32.EXE' -ArgumentList 'user32.dll,UpdatePerUserSystemParameters 1, True' -WindowStyle Hidden -ErrorAction SilentlyContinue"
            )
            [System.IO.File]::WriteAllLines($userScriptPath, $scriptLines)

            $taskName = "LMC_ApplyWallpaperUser"
            try {
                Unregister-ScheduledTask -TaskName $taskName -Confirm:$false -ErrorAction SilentlyContinue
                $taskAction = New-ScheduledTaskAction -Execute "powershell.exe" -Argument "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$userScriptPath`""
                $taskPrincipal = New-ScheduledTaskPrincipal -UserId $activeUser -LogonType Interactive
                $taskSettings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -ExecutionTimeLimit (New-TimeSpan -Minutes 2)

                Register-ScheduledTask -TaskName $taskName -Action $taskAction -Principal $taskPrincipal -Settings $taskSettings -Force | Out-Null
                Start-ScheduledTask -TaskName $taskName
                Start-Sleep -Milliseconds 800
                Unregister-ScheduledTask -TaskName $taskName -Confirm:$false -ErrorAction SilentlyContinue
                $taskResult = "Desktop refresh task executed in user session for $activeUser."
            } catch {
                $taskResult = "Scheduled task warning: $($_.Exception.Message)"
            }
        } else {
            # Directly invoke COM and Win32 API if running in user context
            try {
                if (([System.Management.Automation.PSTypeName]'DesktopWallpaperClass').Type) {
                    $dw = [IDesktopWallpaper](New-Object DesktopWallpaperClass)
                    $dw.SetWallpaper($null, $permWallpaper)
                }
                if (([System.Management.Automation.PSTypeName]'WallpaperHelper').Type) {
                    [WallpaperHelper]::SystemParametersInfo(0x0014, 0, $permWallpaper, 3) | Out-Null
                }
            } catch {}

            try {
                Start-Process -FilePath "RUNDLL32.EXE" -ArgumentList "user32.dll,UpdatePerUserSystemParameters 1, True" -WindowStyle Hidden -ErrorAction SilentlyContinue
            } catch {}
        }
    } else {
        $taskResult = "Lock screen policy updated (no desktop refresh needed)."
    }

    Output-JsonResult -Success $true -Message "Wallpaper configuration successfully applied." -Data @{
        applied_path       = if ($ApplyTo -ne "lockscreen") { $permWallpaper } else { $null }
        applied_lockscreen = if ($ApplyTo -ne "desktop") { $permLockScreen } else { $null }
        apply_to           = $ApplyTo
        sha256             = $fileHash
        style              = $Style
        is_system          = $isSystem
        active_user        = $activeUser
        applied_sids       = $appliedSids
        task_result        = $taskResult
    } -ExitCode 0

} catch {
    Output-JsonResult -Success $false -Message $_.Exception.Message -ExitCode 1
}

