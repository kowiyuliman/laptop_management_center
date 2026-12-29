<#
.SYNOPSIS
    Audits actual Windows compliance state for Laptop Management Center (LMC):
    Password, Wallpaper, Restart Schedule, Shutdown Schedule, Auto Screen Lock, and USB Storage Block.
#>
[CmdletBinding()]
param()

$ErrorActionPreference = "SilentlyContinue"

function Output-JsonResult {
    param (
        [bool]$Success,
        [string]$Message,
        [hashtable]$Data = @{}
    )
    $payload = @{
        success   = $Success
        message   = $Message
        timestamp = (Get-Date -Format "yyyy-MM-ddTHH:mm:ssZ")
        data      = $Data
    }
    Write-Output (ConvertTo-Json -InputObject $payload -Depth 6 -Compress)
    [Console]::Out.Flush()
    [System.Environment]::Exit(0)
}

try {
    $configDir = "C:\ProgramData\LMC"

    # 1. PASSWORD STATE (Active daily local user)
    $pwdInfo = @{
        configured        = $false
        cleared           = $false
        username          = "User"
        never_expires     = $false
        password_last_set = $null
    }
    try {
        $allUsers = @(Get-LocalUser -ErrorAction SilentlyContinue)
        $sysPatterns = @('-500$', '-501$', '-503$', '-504$')
        $sysNames = @('administrator', 'guest', 'defaultaccount', 'wdagutilityaccount')

        function Test-IsRegularLocalUser {
            param ($LocalUserObj)
            if (-not $LocalUserObj) { return $false }
            if ($LocalUserObj.SID) {
                foreach ($p in $sysPatterns) {
                    if ($LocalUserObj.SID.Value -match $p) { return $false }
                }
            }
            if ($LocalUserObj.Name.ToLower() -in $sysNames) { return $false }
            return ($LocalUserObj.Enabled -eq $true)
        }

        $targetUser = $allUsers | Where-Object { $_.Name -ieq "User" } | Select-Object -First 1
        if (-not $targetUser) {
            $interactiveRaw = (Get-CimInstance -ClassName Win32_ComputerSystem -ErrorAction SilentlyContinue).UserName
            if (-not [string]::IsNullOrWhiteSpace($interactiveRaw)) {
                $interactiveShort = ($interactiveRaw -split '\\')[-1]
                $candidate = $allUsers | Where-Object { $_.Name -ieq $interactiveShort } | Select-Object -First 1
                if (Test-IsRegularLocalUser -LocalUserObj $candidate) {
                    $targetUser = $candidate
                }
            }
        }
        if (-not $targetUser) {
            $targetUser = $allUsers | Where-Object { Test-IsRegularLocalUser -LocalUserObj $_ } | Select-Object -First 1
        }

        if ($targetUser) {
            $pwdInfo.username = $targetUser.Name
            $pwdInfo.never_expires = [bool]$targetUser.PasswordNeverExpires
            if ($targetUser.PasswordLastSet) {
                $pwdInfo.password_last_set = $targetUser.PasswordLastSet.ToString("yyyy-MM-ddTHH:mm:ssZ")
            }

            $autoLogon = (Get-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion\Winlogon" -Name "AutoAdminLogon" -ErrorAction SilentlyContinue).AutoAdminLogon
            $hasPwdReq = [bool]$targetUser.PasswordRequired
            if ($hasPwdReq -and "$autoLogon" -ne "1") {
                $pwdInfo.configured = $true
            } else {
                $pwdInfo.cleared = $true
            }
        }
    } catch {}

    # 2. WALLPAPER STATE (Strict LMC File + Active Registry Integrity)
    $wpInfo = @{
        configured     = $false
        wallpaper_path = $null
    }
    try {
        $wpDir = "$configDir\Wallpapers"

        function Test-LmcWallpaperFile {
            param ([string]$CandidatePath)
            if ([string]::IsNullOrWhiteSpace($CandidatePath)) { return $false }
            $trimmed = $CandidatePath.Trim()
            if ($trimmed -notlike "$wpDir\*") { return $false }
            $item = Get-Item -LiteralPath $trimmed -ErrorAction SilentlyContinue
            return ($null -ne $item -and -not $item.PSIsContainer -and $item.Length -gt 0)
        }

        if (Test-Path -LiteralPath $wpDir -PathType Container) {
            $lmcDesktopWp = Get-ChildItem -LiteralPath $wpDir -File -ErrorAction SilentlyContinue |
                Where-Object { $_.Name -like "lmc_wp_*.jpg" -or $_.Name -like "corporate_wallpaper.*" } |
                Sort-Object LastWriteTime -Descending | Select-Object -First 1

            $lmcLockWp = Get-ChildItem -LiteralPath $wpDir -Filter "lmc_lockscreen_*.jpg" -File -ErrorAction SilentlyContinue |
                Sort-Object LastWriteTime -Descending | Select-Object -First 1

            # A. Desktop Wallpaper Verification (File on disk + Active user/system Registry points to LMC file)
            if ($lmcDesktopWp -and $lmcDesktopWp.Length -gt 0) {
                $cspDesktop = (Get-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\PersonalizationCSP" -Name "DesktopImagePath" -ErrorAction SilentlyContinue).DesktopImagePath
                $defDesktop = (Get-ItemProperty -Path "Registry::HKEY_USERS\.DEFAULT\Control Panel\Desktop" -Name "Wallpaper" -ErrorAction SilentlyContinue).Wallpaper

                $loadedUserSids = @(Get-ChildItem "Registry::HKEY_USERS" -ErrorAction SilentlyContinue |
                    Where-Object { $_.PSChildName -match "^S-1-5-21-" -and $_.PSChildName -notmatch "_Classes$" })

                $activeSid = $null
                $activeUserName = (Get-CimInstance -ClassName Win32_ComputerSystem -ErrorAction SilentlyContinue).UserName
                if (-not [string]::IsNullOrWhiteSpace($activeUserName)) {
                    try {
                        $ntAcct = New-Object System.Security.Principal.NTAccount($activeUserName)
                        $activeSid = $ntAcct.Translate([System.Security.Principal.SecurityIdentifier]).Value
                    } catch {
                        $shortUser = ($activeUserName -split '\\')[-1]
                        foreach ($prof in @(Get-ChildItem "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion\ProfileList" -ErrorAction SilentlyContinue | Where-Object { $_.PSChildName -match "^S-1-5-21-" })) {
                            $profPath = (Get-ItemProperty -Path $prof.PSPath -Name "ProfileImagePath" -ErrorAction SilentlyContinue).ProfileImagePath
                            if ($profPath -and (Split-Path $profPath -Leaf) -ieq $shortUser) {
                                $activeSid = $prof.PSChildName
                                break
                            }
                        }
                    }
                }

                if ($activeSid -and (Test-Path "Registry::HKEY_USERS\$activeSid\Control Panel\Desktop")) {
                    $activeWp = (Get-ItemProperty -Path "Registry::HKEY_USERS\$activeSid\Control Panel\Desktop" -Name "Wallpaper" -ErrorAction SilentlyContinue).Wallpaper
                    if (Test-LmcWallpaperFile -CandidatePath $activeWp) {
                        $wpInfo.configured = $true
                        $wpInfo.wallpaper_path = $activeWp
                    }
                } elseif ($loadedUserSids.Count -gt 0) {
                    foreach ($sidKey in $loadedUserSids) {
                        $userWp = (Get-ItemProperty -Path "$($sidKey.PSPath)\Control Panel\Desktop" -Name "Wallpaper" -ErrorAction SilentlyContinue).Wallpaper
                        if (Test-LmcWallpaperFile -CandidatePath $userWp) {
                            $wpInfo.configured = $true
                            $wpInfo.wallpaper_path = $userWp
                            break
                        }
                    }
                } else {
                    # No interactive user logged in (Windows logon screen): verify system/default Registry points to LMC file
                    if (Test-LmcWallpaperFile -CandidatePath $cspDesktop) {
                        $wpInfo.configured = $true
                        $wpInfo.wallpaper_path = $cspDesktop
                    } elseif (Test-LmcWallpaperFile -CandidatePath $defDesktop) {
                        $wpInfo.configured = $true
                        $wpInfo.wallpaper_path = $defDesktop
                    }
                }
            }

            # B. LockScreen-only Wallpaper Verification
            if (-not $wpInfo.configured -and $lmcLockWp -and $lmcLockWp.Length -gt 0) {
                $cspLock = (Get-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\PersonalizationCSP" -Name "LockScreenImagePath" -ErrorAction SilentlyContinue).LockScreenImagePath
                $polLock = (Get-ItemProperty -Path "HKLM:\SOFTWARE\Policies\Microsoft\Windows\Personalization" -Name "LockScreenImage" -ErrorAction SilentlyContinue).LockScreenImage
                if (Test-LmcWallpaperFile -CandidatePath $cspLock) {
                    $wpInfo.configured = $true
                    $wpInfo.wallpaper_path = $cspLock
                } elseif (Test-LmcWallpaperFile -CandidatePath $polLock) {
                    $wpInfo.configured = $true
                    $wpInfo.wallpaper_path = $polLock
                }
            }
        }
    } catch {}

    # 3. POWER SCHEDULES (Strict Integrity: Scheduled Task + Runner .ps1 + Config .json must ALL exist)
    function Get-ScheduleState {
        param (
            [string]$Type,
            [string]$TaskName,
            [string]$ConfigFile,
            [string]$RunnerFile,
            [string]$LegacyTaskName,
            [string]$LegacyConfigFile,
            [string]$LegacyRunnerFile
        )
        $res = @{
            active         = $false
            scheduled_time = $null
            scheduled_days = "daily"
            task_state     = $null
        }
        try {
            $task = Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
            $cfgPath = $ConfigFile
            $runnerPath = $RunnerFile

            if (-not $task -and (Test-Path -LiteralPath $LegacyConfigFile -PathType Leaf)) {
                $legacyCfg = Get-Content -LiteralPath $LegacyConfigFile -Raw -ErrorAction SilentlyContinue | ConvertFrom-Json -ErrorAction SilentlyContinue
                if ($legacyCfg -and "$($legacyCfg.action)".ToLower() -eq $Type) {
                    $task = Get-ScheduledTask -TaskName $LegacyTaskName -ErrorAction SilentlyContinue
                    $cfgPath = $LegacyConfigFile
                    $runnerPath = $LegacyRunnerFile
                }
            }

            $runnerItem = if ($runnerPath) { Get-Item -LiteralPath $runnerPath -ErrorAction SilentlyContinue } else { $null }
            $hasValidRunner = ($null -ne $runnerItem -and -not $runnerItem.PSIsContainer -and $runnerItem.Length -gt 0)
            $hasConfigFile = ($cfgPath -and (Test-Path -LiteralPath $cfgPath -PathType Leaf))

            if ($task -and $task.State -ne "Disabled" -and $hasValidRunner -and $hasConfigFile) {
                $cfg = Get-Content -LiteralPath $cfgPath -Raw -ErrorAction SilentlyContinue | ConvertFrom-Json -ErrorAction SilentlyContinue
                $cfgActionOk = ($null -ne $cfg) -and ([string]::IsNullOrWhiteSpace("$($cfg.action)") -or "$($cfg.action)".ToLower() -eq $Type)
                $cfgTimeStr = if ($cfg -and $cfg.scheduled_time) { "$($cfg.scheduled_time)".Trim() } else { "" }

                if ($cfgActionOk -and ($cfgTimeStr -match '^\d{1,2}:\d{2}$')) {
                    $res.active = $true
                    $res.task_state = "$($task.State)"
                    $res.scheduled_time = $cfgTimeStr
                    $res.scheduled_days = if ($cfg.scheduled_days) { "$($cfg.scheduled_days)" } else { "daily" }
                }
            }
        } catch {}
        return $res
    }

    $restartInfo = Get-ScheduleState -Type "restart" `
        -TaskName "LMC_AutoPowerSchedule_Restart" `
        -ConfigFile "$configDir\power_schedule_restart.json" `
        -RunnerFile "$configDir\run_power_schedule_restart.ps1" `
        -LegacyTaskName "LMC_AutoPowerSchedule" `
        -LegacyConfigFile "$configDir\power_schedule.json" `
        -LegacyRunnerFile "$configDir\run_power_schedule.ps1"

    $shutdownInfo = Get-ScheduleState -Type "shutdown" `
        -TaskName "LMC_AutoPowerSchedule_Shutdown" `
        -ConfigFile "$configDir\power_schedule_shutdown.json" `
        -RunnerFile "$configDir\run_power_schedule_shutdown.ps1" `
        -LegacyTaskName "LMC_AutoPowerSchedule" `
        -LegacyConfigFile "$configDir\power_schedule.json" `
        -LegacyRunnerFile "$configDir\run_power_schedule.ps1"

    # 4. AUTO SCREEN LOCK STATE (Strict Integrity: Registry + Watcher .ps1 + lock_config.json + Scheduled Task)
    $lockInfo = @{
        active          = $false
        timeout_minutes = $null
    }
    try {
        $regTimeoutMinutes = $null
        $inactSecs = (Get-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\Policies\System" -Name "InactivityTimeoutSecs" -ErrorAction SilentlyContinue).InactivityTimeoutSecs
        if ($inactSecs -and [int]$inactSecs -gt 0) {
            $regTimeoutMinutes = [Math]::Max(1, [int][Math]::Round([int]$inactSecs / 60))
        } else {
            $gpoActive = (Get-ItemProperty -Path "HKLM:\SOFTWARE\Policies\Microsoft\Windows\Control Panel\Desktop" -Name "ScreenSaveActive" -ErrorAction SilentlyContinue).ScreenSaveActive
            $gpoSecure = (Get-ItemProperty -Path "HKLM:\SOFTWARE\Policies\Microsoft\Windows\Control Panel\Desktop" -Name "ScreenSaverIsSecure" -ErrorAction SilentlyContinue).ScreenSaverIsSecure
            $gpoTime   = (Get-ItemProperty -Path "HKLM:\SOFTWARE\Policies\Microsoft\Windows\Control Panel\Desktop" -Name "ScreenSaveTimeOut" -ErrorAction SilentlyContinue).ScreenSaveTimeOut
            if ($gpoActive -eq "1" -and $gpoSecure -eq "1" -and $gpoTime -and [int]$gpoTime -gt 0) {
                $regTimeoutMinutes = [Math]::Max(1, [int][Math]::Round([int]$gpoTime / 60))
            }
        }

        $watcherFile = Get-Item -LiteralPath "$configDir\LmcAutoLockWatcher.ps1" -ErrorAction SilentlyContinue
        $hasWatcherScript = ($null -ne $watcherFile -and -not $watcherFile.PSIsContainer -and $watcherFile.Length -gt 0)
        $lockCfgPath = "$configDir\lock_config.json"
        $lockCfg = if (Test-Path -LiteralPath $lockCfgPath -PathType Leaf) {
            Get-Content -LiteralPath $lockCfgPath -Raw -ErrorAction SilentlyContinue | ConvertFrom-Json -ErrorAction SilentlyContinue
        } else { $null }
        $hasEnabledLockCfg = ($null -ne $lockCfg -and $lockCfg.enabled -eq $true -and [int]$lockCfg.timeout_seconds -gt 0)
        $lockTask = Get-ScheduledTask -TaskName "LMC_AutoLock_Watcher" -ErrorAction SilentlyContinue
        $hasActiveLockTask = ($null -ne $lockTask -and $lockTask.State -ne "Disabled")

        if ($null -ne $regTimeoutMinutes -and $hasWatcherScript -and $hasEnabledLockCfg -and $hasActiveLockTask) {
            $lockInfo.active = $true
            $lockInfo.timeout_minutes = if ($lockCfg.timeout_minutes -and [int]$lockCfg.timeout_minutes -gt 0) {
                [int]$lockCfg.timeout_minutes
            } else {
                $regTimeoutMinutes
            }
        }
    } catch {}

    # 5. USB STORAGE BLOCK STATE
    $usbInfo = @{
        blocked       = $false
        usbstor_start = $null
    }
    try {
        $usbStart = (Get-ItemProperty -Path "HKLM:\SYSTEM\CurrentControlSet\Services\USBSTOR" -Name "Start" -ErrorAction SilentlyContinue).Start
        $denyAll  = (Get-ItemProperty -Path "HKLM:\SOFTWARE\Policies\Microsoft\Windows\RemovableStorageDevices" -Name "Deny_All" -ErrorAction SilentlyContinue).Deny_All
        $usbInfo.usbstor_start = $usbStart
        if ($usbStart -eq 4 -or $denyAll -eq 1) {
            $usbInfo.blocked = $true
        }
    } catch {}

    Output-JsonResult -Success $true -Message "Audit kepatuhan perangkat selesai." -Data @{
        password          = $pwdInfo
        wallpaper         = $wpInfo
        restart_schedule  = $restartInfo
        shutdown_schedule = $shutdownInfo
        screen_lock       = $lockInfo
        usb_storage       = $usbInfo
    }
} catch {
    Output-JsonResult -Success $false -Message $_.Exception.Message -Data @{}
}
