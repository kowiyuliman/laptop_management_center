[CmdletBinding()]
param (
    [Parameter(Mandatory = $false)]
    [string]$Action = "shutdown",            # 'shutdown', 'restart', 'cancel_schedule'

    [Parameter(Mandatory = $false)]
    [string]$Mode = "immediate",             # 'immediate', 'schedule', 'cancel_schedule'

    [Parameter(Mandatory = $false)]
    $CountdownSeconds = 60,                  # Grace period countdown in seconds

    [Parameter(Mandatory = $false)]
    [string]$Message = "PEMBERITAHUAN IT: Laptop ini dijadwalkan akan Shutdown otomatis dalam 60 detik. Harap segera simpan (save) seluruh pekerjaan Anda.",

    [Parameter(Mandatory = $false)]
    [string]$ScheduledTime = "22:00",        # HH:mm in 24h format

    [Parameter(Mandatory = $false)]
    [string]$ScheduledDays = "daily",        # 'daily', 'weekdays'

    [Parameter(Mandatory = $false)]
    $Force = "true",                         # Force close stuck/unresponsive apps

    [Parameter(Mandatory = $false)]
    [string]$CancelTarget = "all"            # 'all', 'restart', 'shutdown'
)

$ErrorActionPreference = "Continue"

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
    [System.Environment]::Exit(0)
}

try {
    $actionLower       = if ($Action) { $Action.ToLower() } else { "shutdown" }
    $modeLower         = if ($Mode) { $Mode.ToLower() } else { "immediate" }
    $cancelTargetLower = if ($CancelTarget) { $CancelTarget.ToLower() } else { "all" }
    $configDir         = "C:\ProgramData\LMC"

    function Remove-LmcPowerTask {
        param (
            [string]$TargetTaskName,
            [string]$TargetConfigFile,
            [string]$TargetRunnerFile
        )
        try {
            if (Get-Command Unregister-ScheduledTask -ErrorAction SilentlyContinue) {
                Unregister-ScheduledTask -TaskName $TargetTaskName -Confirm:$false -ErrorAction SilentlyContinue | Out-Null
            } else {
                & schtasks.exe /delete /tn $TargetTaskName /f 2>$null | Out-Null
            }
        } catch {}

        if ($TargetConfigFile -and (Test-Path $TargetConfigFile)) {
            Remove-Item -Path $TargetConfigFile -Force -ErrorAction SilentlyContinue | Out-Null
        }
        if ($TargetRunnerFile -and (Test-Path $TargetRunnerFile)) {
            Remove-Item -Path $TargetRunnerFile -Force -ErrorAction SilentlyContinue | Out-Null
        }
    }

    # Evaluate Force
    $isForce = if ($Force -is [bool]) {
        $Force
    } else {
        $forceStr = "$Force".Trim().ToLower()
        ($forceStr -eq "true" -or $forceStr -eq "1" -or $forceStr -eq "yes")
    }

    # Evaluate Timeout
    $timeout = 60
    if ($CountdownSeconds -ne $null -and "$CountdownSeconds" -match '^\d+$') {
        $timeout = [int]"$CountdownSeconds"
    }

    if (-not (Test-Path $configDir)) {
        New-Item -ItemType Directory -Path $configDir -Force -ErrorAction SilentlyContinue | Out-Null
    }

    # -------------------------------------------------------------------------
    # CASE 1: CANCEL / ABORT POWER ACTION OR REMOVE SCHEDULE
    # -------------------------------------------------------------------------
    if ($actionLower -eq "cancel" -or $actionLower -eq "cancel_schedule" -or $actionLower -eq "abort" -or $modeLower -eq "cancel_schedule") {
        # 1. Abort any ongoing shutdown countdown
        try {
            & shutdown.exe /a 2>$null
        } catch {}

        # 2. Remove Scheduled Task(s) and local files based on CancelTarget
        if ($cancelTargetLower -eq "restart" -or $cancelTargetLower -eq "all") {
            Remove-LmcPowerTask -TargetTaskName "LMC_AutoPowerSchedule_Restart" `
                -TargetConfigFile "$configDir\power_schedule_restart.json" `
                -TargetRunnerFile "$configDir\run_power_schedule_restart.ps1"
        }
        if ($cancelTargetLower -eq "shutdown" -or $cancelTargetLower -eq "all") {
            Remove-LmcPowerTask -TargetTaskName "LMC_AutoPowerSchedule_Shutdown" `
                -TargetConfigFile "$configDir\power_schedule_shutdown.json" `
                -TargetRunnerFile "$configDir\run_power_schedule_shutdown.ps1"
        }
        if ($cancelTargetLower -eq "all") {
            # Clean up legacy single-task name if present
            Remove-LmcPowerTask -TargetTaskName "LMC_AutoPowerSchedule" `
                -TargetConfigFile "$configDir\power_schedule.json" `
                -TargetRunnerFile "$configDir\run_power_schedule.ps1"
        }

        $cancelLabel = switch ($cancelTargetLower) {
            "restart"  { "jadwal Restart otomatis" }
            "shutdown" { "jadwal Shutdown otomatis" }
            default    { "seluruh jadwal Restart & Shutdown otomatis" }
        }

        Output-JsonResult -Success $true -Message "Berhasil membatalkan $cancelLabel." -Data @{
            action        = "cancel_schedule"
            cancel_target = $cancelTargetLower
            task_active   = $false
            aborted       = $true
        } -ExitCode 0
    }

    # -------------------------------------------------------------------------
    # CASE 2: SCHEDULED POWER ACTION (Task Scheduler)
    # -------------------------------------------------------------------------
    if ($modeLower -eq "schedule") {
        # 1. Ensure time format is valid HH:mm and build DateTime safely without locale/ParseExact issues
        $hour = 22
        $minute = 0
        if ($ScheduledTime -and ($ScheduledTime.Trim() -match '^(\d{1,2}):(\d{2})$')) {
            $h = [int]$matches[1]
            $m = [int]$matches[2]
            if ($h -ge 0 -and $h -le 23 -and $m -ge 0 -and $m -le 59) {
                $hour = $h
                $minute = $m
            }
        }
        $parsedTime = (Get-Date).Date.AddHours($hour).AddMinutes($minute)
        $normalizedTime = ("{0:D2}:{1:D2}" -f $hour, $minute)

        # 2. Prepare independent task/file names & action flag (/r or /s)
        $isRestart    = ($actionLower -eq "restart" -or $actionLower -eq "reboot")
        $scheduleType = if ($isRestart) { "restart" } else { "shutdown" }
        $actionFlag   = if ($isRestart) { "/r" } else { "/s" }
        $taskName     = if ($isRestart) { "LMC_AutoPowerSchedule_Restart" } else { "LMC_AutoPowerSchedule_Shutdown" }
        $configFile   = "$configDir\power_schedule_$scheduleType.json"
        $runnerFile   = "$configDir\run_power_schedule_$scheduleType.ps1"
        $logFile      = "$configDir\power_schedule_$scheduleType.log"

        $timeout    = [Math]::Max(10, $timeout)
        $cleanMsg   = $Message.Replace('"', "'")
        if ($cleanMsg.Length -gt 450) {
            $cleanMsg = $cleanMsg.Substring(0, 450)
        }

        # 3. Save local configuration state & runner script
        $stateConfig = @{
            action            = $actionLower
            mode              = "schedule"
            scheduled_time    = $normalizedTime
            scheduled_days    = $ScheduledDays
            countdown_seconds = $timeout
            force             = $isForce
            message           = $cleanMsg
            updated_at        = (Get-Date -Format "yyyy-MM-ddTHH:mm:ssZ")
        }
        $stateConfig | ConvertTo-Json | Set-Content -Path $configFile -Encoding UTF8 -Force

        $forceFlagLiteral = if ($isForce) { '$true' } else { '$false' }
        $escapedMsgLiteral = $cleanMsg.Replace("'", "''")
        $daysLowerLiteral = $ScheduledDays.ToLower()
        $runnerContent = @"
`$ErrorActionPreference = "Continue"
`$logFile = "$logFile"
function Write-LmcLog([string]`$text) {
    try {
        Add-Content -Path `$logFile -Value "`$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss') - `$text" -Encoding UTF8 -ErrorAction SilentlyContinue
    } catch {}
}

`$now = Get-Date
`$scheduledDays = "$daysLowerLiteral"
`$schedHour = $hour
`$schedMinute = $minute

# Gate 1: Enforce weekday restriction if configured for weekdays only
if (`$scheduledDays -eq "weekdays" -and (`$now.DayOfWeek -eq [DayOfWeek]::Saturday -or `$now.DayOfWeek -eq [DayOfWeek]::Sunday)) {
    Write-LmcLog "BLOCKED: Hari ini `$(`$now.DayOfWeek) di luar jadwal Hari Kerja (Senin-Jumat)."
    [System.Environment]::Exit(0)
}

# Gate 2: Strict Time-Window Guard (only allow execution within -30s to +300s of exact scheduled HH:mm)
`$targetToday = `$now.Date.AddHours(`$schedHour).AddMinutes(`$schedMinute)
`$candidates = @(
    (`$now - `$targetToday).TotalSeconds,
    (`$now - `$targetToday.AddDays(-1)).TotalSeconds,
    (`$now - `$targetToday.AddDays(1)).TotalSeconds
)
`$inWindow = `$false
foreach (`$delta in `$candidates) {
    if (`$delta -ge -30 -and `$delta -le 300) {
        `$inWindow = `$true
        break
    }
}

if (-not `$inWindow) {
    Write-LmcLog "BLOCKED: Jam sekarang `$(`$now.ToString('HH:mm:ss')) di luar jendela jadwal $normalizedTime (toleransi maks 5 menit)."
    [System.Environment]::Exit(0)
}

Write-LmcLog "ALLOWED: Task triggered on schedule ($normalizedTime): action=$actionLower flag=$actionFlag timeout=$timeout force=$forceFlagLiteral"
try { & shutdown.exe /a 2>`$null } catch {}

`$cmdArgs = @("$actionFlag")
if ($forceFlagLiteral) { `$cmdArgs += "/f" }
`$cmdArgs += @("/t", "$timeout", "/c", '$escapedMsgLiteral')

`$out = & shutdown.exe @cmdArgs 2>&1
`$code = `$LASTEXITCODE
Write-LmcLog "shutdown.exe exit_code=`$code output=`$out"
"@
        Set-Content -Path $runnerFile -Value $runnerContent -Encoding UTF8 -Force

        # 4. Register Scheduled Task (Allow running on battery & AC; NO StartWhenAvailable so missed schedules never run on morning boot)
        $taskCreated = $false
        $taskError = $null
        $runnerArgs = "-NoProfile -NonInteractive -WindowStyle Hidden -ExecutionPolicy Bypass -File `"$runnerFile`""

        try {
            if (Get-Command Register-ScheduledTask -ErrorAction SilentlyContinue) {
                try {
                    Unregister-ScheduledTask -TaskName $taskName -Confirm:$false -ErrorAction SilentlyContinue | Out-Null
                } catch {}

                $schedAction = New-ScheduledTaskAction -Execute "powershell.exe" -Argument $runnerArgs

                if ($ScheduledDays.ToLower() -eq "weekdays") {
                    $schedTrigger = New-ScheduledTaskTrigger -Weekly -DaysOfWeek Monday, Tuesday, Wednesday, Thursday, Friday -At $parsedTime
                } else {
                    $schedTrigger = New-ScheduledTaskTrigger -Daily -At $parsedTime
                }

                $schedPrincipal = New-ScheduledTaskPrincipal -UserId "SYSTEM" -LogonType ServiceAccount -RunLevel Highest
                $schedSettings = New-ScheduledTaskSettingsSet `
                    -AllowStartIfOnBatteries `
                    -DontStopIfGoingOnBatteries `
                    -ExecutionTimeLimit (New-TimeSpan -Minutes 10)

                Register-ScheduledTask -TaskName $taskName -Action $schedAction -Trigger $schedTrigger -Principal $schedPrincipal -Settings $schedSettings -Force | Out-Null
                $taskCreated = $true
            }
        } catch {
            $taskError = $_.Exception.Message
        }

        if (-not $taskCreated) {
            # Fallback to native schtasks.exe
            $escapedRunnerArgs = $runnerArgs.Replace('"', '\"')
            if ($ScheduledDays.ToLower() -eq "weekdays") {
                $schOut = & schtasks.exe /create /tn $taskName /tr "powershell.exe $escapedRunnerArgs" /sc WEEKLY /d MON,TUE,WED,THU,FRI /st $normalizedTime /ru "SYSTEM" /rl HIGHEST /f 2>&1
            } else {
                $schOut = & schtasks.exe /create /tn $taskName /tr "powershell.exe $escapedRunnerArgs" /sc DAILY /st $normalizedTime /ru "SYSTEM" /rl HIGHEST /f 2>&1
            }
            if ($LASTEXITCODE -ne 0) {
                $detail = if ($taskError) { $taskError } else { "$schOut" }
                Output-JsonResult -Success $false -Message "Gagal mendaftarkan jadwal ke Task Scheduler: $detail" -ExitCode 0
            }
        }

        $nextRunStr = $null
        try {
            $taskInfo = Get-ScheduledTaskInfo -TaskName $taskName -ErrorAction SilentlyContinue
            if ($taskInfo -and $taskInfo.NextRunTime) {
                $nextRunStr = $taskInfo.NextRunTime.ToString("yyyy-MM-dd HH:mm:ss")
            }
        } catch {}

        $actionWord = if ($actionFlag -eq "/r") { "Restart" } else { "Shutdown" }
        $daysWord   = if ($ScheduledDays.ToLower() -eq "weekdays") { "Setiap Hari Kerja (Senin-Jumat)" } else { "Setiap Hari" }

        Output-JsonResult -Success $true -Message "Jadwal otomatis $actionWord berhasil didaftarkan: $daysWord tepat pukul $normalizedTime (Hanya berjalan pada jam jadwal, aktif di baterai & AC)." -Data @{
            action               = $actionLower
            schedule_type        = $scheduleType
            task_name            = $taskName
            mode                 = "schedule"
            task_active          = $true
            scheduled_time       = $normalizedTime
            scheduled_days       = $ScheduledDays
            countdown_seconds    = $timeout
            force                = $isForce
            allow_on_batteries   = $true
            start_when_available = $false
            strict_time_window   = $true
            next_run_time        = $nextRunStr
        } -ExitCode 0
    }

    # -------------------------------------------------------------------------
    # CASE 3: IMMEDIATE POWER ACTION (Shutdown / Restart Sekarang)
    # -------------------------------------------------------------------------
    # 1. Abort any previous pending shutdown countdown first
    try {
        & shutdown.exe /a 2>$null
    } catch {}

    $actionFlag = if ($actionLower -eq "restart" -or $actionLower -eq "reboot") { "/r" } else { "/s" }
    $cleanMsg   = $Message.Replace('"', "'")

    # 2. Build argument list cleanly for splatting to shutdown.exe
    $shutdownCmdArgs = @($actionFlag)
    if ($isForce) {
        $shutdownCmdArgs += "/f"
    }
    if ($timeout -gt 0) {
        $shutdownCmdArgs += @("/t", "$timeout", "/c", "$cleanMsg")
    } else {
        $shutdownCmdArgs += @("/t", "0")
    }

    # 3. Execute native Windows shutdown.exe with countdown and IT notification message
    $output = & shutdown.exe @shutdownCmdArgs 2>&1
    $exitCode = $LASTEXITCODE

    # Exit code 1190 / 0 means initiated successfully
    if ($exitCode -eq 0 -or $exitCode -eq 1190) {
        $actionWord = if ($actionFlag -eq "/r") { "Restart" } else { "Shutdown" }
        Output-JsonResult -Success $true -Message "Perintah $actionWord berhasil dikirim. Dialog peringatan Windows aktif di layar selama $timeout detik sebelum eksekusi paksa." -Data @{
            action            = $actionLower
            mode              = "immediate"
            countdown_seconds = $timeout
            force             = $isForce
            exit_code         = $exitCode
        } -ExitCode 0
    } else {
        $errMsg = if ($output) { ($output -join " ") } else { "Exit code $exitCode" }
        Output-JsonResult -Success $false -Message "Gagal mengeksekusi shutdown.exe: $errMsg" -Data @{
            exit_code = $exitCode
            output    = "$output"
        } -ExitCode 0
    }

} catch {
    Output-JsonResult -Success $false -Message $_.Exception.Message -ExitCode 0
}

[Console]::Out.Flush()
[System.Environment]::Exit(0)
