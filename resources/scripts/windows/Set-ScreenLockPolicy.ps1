<#
.SYNOPSIS
    Manages Windows screen lock on idle timeout policy via MeshCentral without causing sleep.
.DESCRIPTION
    Actions supported:
    - 'set': Sets inactivity lock timeout in minutes (locks workstation, keeps CPU/network active, no sleep).
             Applies native Machine Inactivity Limit, ScreenSaver secure policy, and an active
             LMC Auto-Lock Watcher task so it takes effect IMMEDIATELY without needing a restart.
    - 'disable': Resets/removes inactivity lock timeout (laptop will never auto-lock on idle).
#>
[CmdletBinding()]
param (
    [Parameter(Mandatory = $false)]
    [string]$Action = "set",

    [Parameter(Mandatory = $false)]
    $TimeoutMinutes = "5"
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
    $actionLower = $Action.ToLower()
    $lmcDir = "C:\ProgramData\LMC"
    $cfgFile = "$lmcDir\lock_config.json"
    $watcherScript = "$lmcDir\LmcAutoLockWatcher.ps1"
    $taskName = "LMC_AutoLock_Watcher"
    $regPath = "HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\Policies\System"
    $gpoDesktop = "HKLM:\SOFTWARE\Policies\Microsoft\Windows\Control Panel\Desktop"
    $scrPath = "C:\Windows\System32\scrnsave.scr"

    if (-not (Test-Path $lmcDir)) {
        New-Item -ItemType Directory -Path $lmcDir -Force | Out-Null
    }

    if (-not (Test-Path $regPath)) {
        New-Item -Path $regPath -Force | Out-Null
    }

    if ($actionLower -eq "disable" -or $actionLower -eq "reset" -or [int]$TimeoutMinutes -le 0) {
        # 1. Update config file so running watcher process self-terminates
        $disableCfg = @{
            enabled = $false
            timeout_minutes = 0
            timeout_seconds = 0
        } | ConvertTo-Json
        Set-Content -Path $cfgFile -Value $disableCfg -Force

        # 2. Unregister Scheduled Task
        try {
            Unregister-ScheduledTask -TaskName $taskName -Confirm:$false -ErrorAction SilentlyContinue
        } catch {}

        # 3. Terminate any running watcher process
        try {
            Get-CimInstance Win32_Process -Filter "Name = 'powershell.exe'" -ErrorAction SilentlyContinue |
                Where-Object { $_.CommandLine -like "*LmcAutoLockWatcher.ps1*" } |
                ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }
        } catch {}

        # 4. Reset Native Machine Inactivity Limit
        Set-ItemProperty -Path $regPath -Name "InactivityTimeoutSecs" -Value 0 -Type DWord -Force -ErrorAction SilentlyContinue

        # 5. Reset ScreenSaver Policies
        if (Test-Path $gpoDesktop) {
            Set-ItemProperty -Path $gpoDesktop -Name "ScreenSaveActive" -Value "0" -Force -ErrorAction SilentlyContinue
            Set-ItemProperty -Path $gpoDesktop -Name "ScreenSaverIsSecure" -Value "0" -Force -ErrorAction SilentlyContinue
            Set-ItemProperty -Path $gpoDesktop -Name "ScreenSaveTimeOut" -Value "0" -Force -ErrorAction SilentlyContinue
        }

        $userSids = Get-ChildItem Registry::HKEY_USERS -ErrorAction SilentlyContinue |
            Where-Object { $_.PSChildName -match "^S-1-5-21-" -and $_.PSChildName -notmatch "_Classes$" }
        foreach ($u in $userSids) {
            $sidDesktop = "Registry::HKEY_USERS\$($u.PSChildName)\Control Panel\Desktop"
            if (Test-Path $sidDesktop) {
                Set-ItemProperty -Path $sidDesktop -Name "ScreenSaveActive" -Value "0" -Force -ErrorAction SilentlyContinue
                Set-ItemProperty -Path $sidDesktop -Name "ScreenSaverIsSecure" -Value "0" -Force -ErrorAction SilentlyContinue
                Set-ItemProperty -Path $sidDesktop -Name "ScreenSaveTimeOut" -Value "0" -Force -ErrorAction SilentlyContinue
            }
        }

        Output-JsonResult -Success $true -Message "Kebijakan kunci otomatis (auto-lock) saat idle berhasil dinonaktifkan." -Data @{
            action                  = "disable"
            timeout_minutes         = 0
            inactivity_timeout_secs = 0
            status                  = "disabled"
        } -ExitCode 0
    } else {
        $minutesInt = [int]$TimeoutMinutes
        $seconds = $minutesInt * 60

        # 1. Update config file for watcher
        $activeCfg = @{
            enabled = $true
            timeout_minutes = $minutesInt
            timeout_seconds = $seconds
        } | ConvertTo-Json
        Set-Content -Path $cfgFile -Value $activeCfg -Force

        # 2. Write LmcAutoLockWatcher.ps1
        $watcherCode = @'
param ([int]$TimeoutSeconds = 60)

$mutexName = "Global\LMC_AutoLock_Watcher_Mutex"
$createdNew = $false
$mutex = New-Object System.Threading.Mutex($true, $mutexName, [ref]$createdNew)
if (-not $createdNew) { exit 0 }

$cSharpCode = @"
using System;
using System.Runtime.InteropServices;
public class Win32Input {
    [DllImport("user32.dll")]
    public static extern bool GetLastInputInfo(ref LASTINPUTINFO plii);
    [StructLayout(LayoutKind.Sequential)]
    public struct LASTINPUTINFO {
        public uint cbSize;
        public uint dwTime;
    }
    public static uint GetIdleSeconds() {
        LASTINPUTINFO lii = new LASTINPUTINFO();
        lii.cbSize = (uint)Marshal.SizeOf(typeof(LASTINPUTINFO));
        if (GetLastInputInfo(ref lii)) {
            uint tickCount = (uint)Environment.TickCount;
            if (tickCount >= lii.dwTime) {
                return (tickCount - lii.dwTime) / 1000;
            } else {
                return ((uint.MaxValue - lii.dwTime) + tickCount) / 1000;
            }
        }
        return 0;
    }
}
"@

try { Add-Type -TypeDefinition $cSharpCode -ErrorAction SilentlyContinue } catch {}

$cfgFile = "C:\ProgramData\LMC\lock_config.json"

while ($true) {
    Start-Sleep -Seconds 5
    if (Test-Path $cfgFile) {
        try {
            $c = Get-Content $cfgFile -Raw | ConvertFrom-Json
            if ($c.enabled -eq $false -or [int]$c.timeout_seconds -le 0) { break }
            $TimeoutSeconds = [int]$c.timeout_seconds
        } catch {}
    } else { break }

    $isLocked = (Get-Process LogonUI -ErrorAction SilentlyContinue) -ne $null
    if (-not $isLocked) {
        $idleSecs = [Win32Input]::GetIdleSeconds()
        if ($idleSecs -ge $TimeoutSeconds) {
            Start-Process -FilePath "rundll32.exe" -ArgumentList "user32.dll,LockWorkStation" -WindowStyle Hidden
            Start-Sleep -Seconds 10
        }
    }
}

if ($mutex) {
    $mutex.ReleaseMutex()
    $mutex.Dispose()
}
'@

        Set-Content -Path $watcherScript -Value $watcherCode -Force
        try { icacls $lmcDir /grant "Everyone:(OI)(CI)M" /q | Out-Null } catch {}

        # 3. Register persistent Scheduled Task to run at user logon
        try {
            Unregister-ScheduledTask -TaskName $taskName -Confirm:$false -ErrorAction SilentlyContinue
            $taskAction = New-ScheduledTaskAction -Execute "powershell.exe" -Argument "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$watcherScript`""
            $taskPrincipal = New-ScheduledTaskPrincipal -GroupId "BUILTIN\Users"
            $taskTrigger = New-ScheduledTaskTrigger -AtLogOn
            $taskSettings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -ExecutionTimeLimit (New-TimeSpan -Days 365)
            Register-ScheduledTask -TaskName $taskName -Action $taskAction -Principal $taskPrincipal -Trigger $taskTrigger -Settings $taskSettings -Force | Out-Null
        } catch {}

        # 4. Trigger watcher IMMEDIATELY in active interactive user session (so it works without restart)
        $activeUser = (Get-CimInstance -ClassName Win32_ComputerSystem -ErrorAction SilentlyContinue).UserName
        if ($activeUser) {
            $tempTask = "LMC_StartWatcherNow"
            try {
                Unregister-ScheduledTask -TaskName $tempTask -Confirm:$false -ErrorAction SilentlyContinue
                $tempAction = New-ScheduledTaskAction -Execute "powershell.exe" -Argument "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$watcherScript`""
                $tempPrincipal = New-ScheduledTaskPrincipal -UserId $activeUser -LogonType Interactive
                $tempSettings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -ExecutionTimeLimit (New-TimeSpan -Days 365)
                Register-ScheduledTask -TaskName $tempTask -Action $tempAction -Principal $tempPrincipal -Settings $tempSettings -Force | Out-Null
                Start-ScheduledTask -TaskName $tempTask
                Start-Sleep -Milliseconds 800
                Unregister-ScheduledTask -TaskName $tempTask -Confirm:$false -ErrorAction SilentlyContinue
            } catch {}
        }

        # 5. Native Windows Machine Inactivity Limit
        Set-ItemProperty -Path $regPath -Name "InactivityTimeoutSecs" -Value $seconds -Type DWord -Force

        # 6. Windows ScreenSaver Policy for backup/redundancy
        if (-not (Test-Path $gpoDesktop)) { New-Item -Path $gpoDesktop -Force | Out-Null }
        Set-ItemProperty -Path $gpoDesktop -Name "ScreenSaveActive" -Value "1" -Force -ErrorAction SilentlyContinue
        Set-ItemProperty -Path $gpoDesktop -Name "ScreenSaverIsSecure" -Value "1" -Force -ErrorAction SilentlyContinue
        Set-ItemProperty -Path $gpoDesktop -Name "ScreenSaveTimeOut" -Value "$seconds" -Force -ErrorAction SilentlyContinue
        Set-ItemProperty -Path $gpoDesktop -Name "SCRNSAVE.EXE" -Value $scrPath -Force -ErrorAction SilentlyContinue

        $userSids = Get-ChildItem Registry::HKEY_USERS -ErrorAction SilentlyContinue |
            Where-Object { $_.PSChildName -match "^S-1-5-21-" -and $_.PSChildName -notmatch "_Classes$" }
        foreach ($u in $userSids) {
            $sidDesktop = "Registry::HKEY_USERS\$($u.PSChildName)\Control Panel\Desktop"
            if (Test-Path $sidDesktop) {
                Set-ItemProperty -Path $sidDesktop -Name "ScreenSaveActive" -Value "1" -Force -ErrorAction SilentlyContinue
                Set-ItemProperty -Path $sidDesktop -Name "ScreenSaverIsSecure" -Value "1" -Force -ErrorAction SilentlyContinue
                Set-ItemProperty -Path $sidDesktop -Name "ScreenSaveTimeOut" -Value "$seconds" -Force -ErrorAction SilentlyContinue
                Set-ItemProperty -Path $sidDesktop -Name "SCRNSAVE.EXE" -Value $scrPath -Force -ErrorAction SilentlyContinue
            }
        }

        Output-JsonResult -Success $true -Message "Kebijakan kunci otomatis berhasil diterapkan: Laptop akan terkunci setelah idle $minutesInt menit (tanpa sleep)." -Data @{
            action                  = "set"
            timeout_minutes         = $minutesInt
            inactivity_timeout_secs = $seconds
            status                  = "active"
        } -ExitCode 0
    }
} catch {
    Output-JsonResult -Success $false -Message $_.Exception.Message -ExitCode 1
}
