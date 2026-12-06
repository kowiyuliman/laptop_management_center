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
        configured       = $false
        cleared          = $false
        username         = "User"
        never_expires    = $false
        password_last_set = $null
    }
    try {
        $allUsers = @(Get-LocalUser -ErrorAction SilentlyContinue)
        $targetUser = $allUsers | Where-Object { $_.Name -ieq "User" } | Select-Object -First 1
        if (-not $targetUser) {
            $sysPatterns = @('-500$', '-501$', '-503$', '-504$')
            $targetUser = $allUsers | Where-Object {
                $isSys = $false
                if ($_.SID) {
                    foreach ($p in $sysPatterns) {
                        if ($_.SID.Value -match $p) { $isSys = $true; break }
                    }
                }
                if ($_.Name.ToLower() -in @('administrator', 'guest', 'defaultaccount', 'wdagutilityaccount')) { $isSys = $true }
                (-not $isSys) -and ($_.Enabled -eq $true)
            } | Select-Object -First 1
        }

        if ($targetUser) {
            $pwdInfo.username = $targetUser.Name
            $pwdInfo.never_expires = [bool]$targetUser.PasswordNeverExpires
            if ($targetUser.PasswordLastSet) {
                $pwdInfo.password_last_set = $targetUser.PasswordLastSet.ToString("yyyy-MM-ddTHH:mm:ssZ")
            }

            $autoLogon = (Get-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion\Winlogon" -Name "AutoAdminLogon" -ErrorAction SilentlyContinue).AutoAdminLogon
            $hasPwdReq = [bool]$targetUser.PasswordRequired
            if ($hasPwdReq -and $autoLogon -ne "1") {
                $pwdInfo.configured = $true
            } elseif (-not $hasPwdReq -or $autoLogon -eq "1") {
                $pwdInfo.cleared = $true
            }
        }
    } catch {}

    # 2. WALLPAPER STATE
    $wpInfo = @{
        configured     = $false
        wallpaper_path = $null
    }
    try {
        $lmcWp = Get-ChildItem -Path "$configDir\Wallpapers" -Filter "lmc_wp_*.jpg" -ErrorAction SilentlyContinue | Sort-Object LastWriteTime -Descending | Select-Object -First 1
        if ($lmcWp) {
            $wpInfo.configured = $true
            $wpInfo.wallpaper_path = $lmcWp.FullName
        } else {
            $hkuDesktop = Get-ChildItem "Registry::HKEY_USERS" -ErrorAction SilentlyContinue | Where-Object { $_.PSChildName -match "^S-1-5-21-" }
            foreach ($sid in $hkuDesktop) {
                $wpVal = (Get-ItemProperty -Path "$($sid.PSPath)\Control Panel\Desktop" -Name "Wallpaper" -ErrorAction SilentlyContinue).Wallpaper
                if ($wpVal -and (Test-Path $wpVal)) {
                    $wpInfo.configured = $true
                    $wpInfo.wallpaper_path = $wpVal
                    break
                }
            }
        }
    } catch {}

    # 3. POWER SCHEDULES (Restart & Shutdown independently)
    function Get-ScheduleState {
        param ([string]$Type, [string]$TaskName, [string]$ConfigFile, [string]$LegacyTaskName, [string]$LegacyConfigFile)
        $res = @{
            active         = $false
            scheduled_time = $null
            scheduled_days = "daily"
            task_state     = $null
        }
        try {
            $task = Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
            $cfgPath = $ConfigFile
            if (-not $task -and (Test-Path $LegacyConfigFile)) {
                $legacyCfg = Get-Content $LegacyConfigFile -Raw -ErrorAction SilentlyContinue | ConvertFrom-Json -ErrorAction SilentlyContinue
                if ($legacyCfg -and $legacyCfg.action -eq $Type) {
                    $task = Get-ScheduledTask -TaskName $LegacyTaskName -ErrorAction SilentlyContinue
                    $cfgPath = $LegacyConfigFile
                }
            }
            if ($task -and $task.State -ne "Disabled") {
                $res.active = $true
                $res.task_state = "$($task.State)"
                if (Test-Path $cfgPath) {
                    $cfg = Get-Content $cfgPath -Raw -ErrorAction SilentlyContinue | ConvertFrom-Json -ErrorAction SilentlyContinue
                    if ($cfg) {
                        $res.scheduled_time = $cfg.scheduled_time
                        $res.scheduled_days = if ($cfg.scheduled_days) { $cfg.scheduled_days } else { "daily" }
                    }
                }
            }
        } catch {}
        return $res
    }

    $restartInfo = Get-ScheduleState -Type "restart" `
        -TaskName "LMC_AutoPowerSchedule_Restart" `
        -ConfigFile "$configDir\power_schedule_restart.json" `
        -LegacyTaskName "LMC_AutoPowerSchedule" `
        -LegacyConfigFile "$configDir\power_schedule.json"

    $shutdownInfo = Get-ScheduleState -Type "shutdown" `
        -TaskName "LMC_AutoPowerSchedule_Shutdown" `
        -ConfigFile "$configDir\power_schedule_shutdown.json" `
        -LegacyTaskName "LMC_AutoPowerSchedule" `
        -LegacyConfigFile "$configDir\power_schedule.json"

    # 4. AUTO SCREEN LOCK STATE
    $lockInfo = @{
        active          = $false
        timeout_minutes = $null
    }
    try {
        $inactSecs = (Get-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\Policies\System" -Name "InactivityTimeoutSecs" -ErrorAction SilentlyContinue).InactivityTimeoutSecs
        if ($inactSecs -and [int]$inactSecs -gt 0) {
            $lockInfo.active = $true
            $lockInfo.timeout_minutes = [Math]::Max(1, [int][Math]::Round([int]$inactSecs / 60))
        } else {
            $gpoActive = (Get-ItemProperty -Path "HKLM:\SOFTWARE\Policies\Microsoft\Windows\Control Panel\Desktop" -Name "ScreenSaveActive" -ErrorAction SilentlyContinue).ScreenSaveActive
            $gpoSecure = (Get-ItemProperty -Path "HKLM:\SOFTWARE\Policies\Microsoft\Windows\Control Panel\Desktop" -Name "ScreenSaverIsSecure" -ErrorAction SilentlyContinue).ScreenSaverIsSecure
            $gpoTime   = (Get-ItemProperty -Path "HKLM:\SOFTWARE\Policies\Microsoft\Windows\Control Panel\Desktop" -Name "ScreenSaveTimeOut" -ErrorAction SilentlyContinue).ScreenSaveTimeOut
            if ($gpoActive -eq "1" -and $gpoSecure -eq "1" -and $gpoTime -and [int]$gpoTime -gt 0) {
                $lockInfo.active = $true
                $lockInfo.timeout_minutes = [Math]::Max(1, [int][Math]::Round([int]$gpoTime / 60))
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
