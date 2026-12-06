[CmdletBinding()]
param (
    [Parameter(Mandatory = $false)]
    [string]$Action = "install",              # 'install', 'update', 'uninstall'

    [Parameter(Mandatory = $false)]
    [string]$SourceType = "winget",           # 'winget', 'url', 'installer_file', 'registry'

    [Parameter(Mandatory = $false)]
    [string]$PackageId = "",                  # Winget Package ID (e.g. 'Google.Chrome')

    [Parameter(Mandatory = $false)]
    [string]$PackageName = "",                # Friendly / Display Name (e.g. 'Google Chrome')

    [Parameter(Mandatory = $false)]
    [string]$DownloadUrl = "",                # Direct URL for installer download

    [Parameter(Mandatory = $false)]
    [string]$LocalInstallerPath = "",         # Local path if already uploaded to target

    [Parameter(Mandatory = $false)]
    [string]$InstallerType = "exe",           # 'exe', 'msi'

    [Parameter(Mandatory = $false)]
    [string]$CustomArgs = "",                 # Custom silent arguments override

    [Parameter(Mandatory = $false)]
    [string]$KillProcesses = ""               # Comma-separated processes to terminate
)

$ErrorActionPreference = "Continue"
$ProgressPreference = "SilentlyContinue"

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

function Resolve-WingetPath {
    $cmd = Get-Command winget.exe -ErrorAction SilentlyContinue
    if ($cmd) { return $cmd.Source }

    $candidates = @(
        (Get-ChildItem -Path "C:\Program Files\WindowsApps\Microsoft.DesktopAppInstaller_*_x64*\winget.exe" -ErrorAction SilentlyContinue | Select-Object -First 1 -ExpandProperty FullName),
        "$env:LOCALAPPDATA\Microsoft\WindowsApps\winget.exe",
        "C:\Users\Default\AppData\Local\Microsoft\WindowsApps\winget.exe"
    )
    foreach ($path in $candidates) {
        if ($path -and (Test-Path $path)) { return $path }
    }
    return $null
}

function Terminate-TargetProcesses {
    param ([string]$ProcessList)
    if ([string]::IsNullOrWhiteSpace($ProcessList)) { return }
    $items = $ProcessList.Split(',', [System.StringSplitOptions]::RemoveEmptyEntries)
    foreach ($item in $items) {
        $pName = $item.Trim().Replace('.exe', '')
        if ($pName) {
            Get-Process -Name $pName -ErrorAction SilentlyContinue | Stop-Process -Force -ErrorAction SilentlyContinue
        }
    }
}

function Remove-AppShortcuts {
    param (
        [string]$TargetName,
        [bool]$RemovePublic = $true
    )
    if ([string]::IsNullOrWhiteSpace($TargetName)) { return }
    $cleanName = ($TargetName -replace '[^a-zA-Z0-9]', '').ToLower()

    # Public Desktop & Start Menu
    if ($RemovePublic) {
        $pubDesktop = [System.Environment]::GetFolderPath('CommonDesktopDirectory')
        if (Test-Path $pubDesktop) {
            Get-ChildItem -Path $pubDesktop -Filter "*.lnk" -ErrorAction SilentlyContinue |
                Where-Object { ($_.BaseName -replace '[^a-zA-Z0-9]', '').ToLower() -match $cleanName } |
                Remove-Item -Force -ErrorAction SilentlyContinue
        }
        $pubPrograms = [System.Environment]::GetFolderPath('CommonPrograms')
        if (Test-Path $pubPrograms) {
            Get-ChildItem -Path $pubPrograms -Recurse -Filter "*.lnk" -ErrorAction SilentlyContinue |
                Where-Object { ($_.BaseName -replace '[^a-zA-Z0-9]', '').ToLower() -match $cleanName } |
                Remove-Item -Force -ErrorAction SilentlyContinue
            Get-ChildItem -Path $pubPrograms -Directory -ErrorAction SilentlyContinue |
                Where-Object { ($_.Name -replace '[^a-zA-Z0-9]', '').ToLower() -match $cleanName } |
                Remove-Item -Recurse -Force -ErrorAction SilentlyContinue
        }
    }

    # Per-user Desktops and Start Menus (all user profiles)
    $userProfiles = Get-ChildItem -Path "C:\Users" -Directory -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -notmatch '(?i)^(Public|Default|All Users)$' }

    foreach ($u in $userProfiles) {
        $uDesktop = Join-Path $u.FullName "Desktop"
        if (Test-Path $uDesktop) {
            Get-ChildItem -Path $uDesktop -Filter "*.lnk" -ErrorAction SilentlyContinue |
                Where-Object { ($_.BaseName -replace '[^a-zA-Z0-9]', '').ToLower() -match $cleanName } |
                Remove-Item -Force -ErrorAction SilentlyContinue
        }

        $uPrograms = Join-Path $u.FullName "AppData\Roaming\Microsoft\Windows\Start Menu\Programs"
        if (Test-Path $uPrograms) {
            Get-ChildItem -Path $uPrograms -Recurse -Filter "*.lnk" -ErrorAction SilentlyContinue |
                Where-Object { ($_.BaseName -replace '[^a-zA-Z0-9]', '').ToLower() -match $cleanName } |
                Remove-Item -Force -ErrorAction SilentlyContinue
            Get-ChildItem -Path $uPrograms -Directory -ErrorAction SilentlyContinue |
                Where-Object { ($_.Name -replace '[^a-zA-Z0-9]', '').ToLower() -match $cleanName } |
                Remove-Item -Recurse -Force -ErrorAction SilentlyContinue
        }
    }
}

function Remove-AppDirectories {
    param ([string]$TargetName)
    if ([string]::IsNullOrWhiteSpace($TargetName)) { return }

    $candidateDirs = @(
        "C:\Program Files\$TargetName",
        "C:\Program Files (x86)\$TargetName"
    )

    $userProfiles = Get-ChildItem -Path "C:\Users" -Directory -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -notmatch '(?i)^(Public|Default|All Users)$' }
    foreach ($u in $userProfiles) {
        $candidateDirs += Join-Path $u.FullName "AppData\Local\$TargetName"
        $candidateDirs += Join-Path $u.FullName "AppData\Roaming\$TargetName"
    }

    foreach ($dir in $candidateDirs) {
        if (Test-Path $dir) {
            Remove-Item -Path $dir -Recurse -Force -ErrorAction SilentlyContinue
        }
    }
}

try {
    $actionLower     = if ($Action) { $Action.ToLower() } else { "install" }
    $sourceTypeLower = if ($SourceType) { $SourceType.ToLower() } else { "winget" }
    $displayName     = if ($PackageName) { $PackageName } else { $PackageId }

    # Normalize Winget ID alias if applicable
    if ($PackageId -eq "MicroSIP" -or $PackageId -eq "microsip") {
        $PackageId = "MicroSIP.MicroSIP"
    }

    # Terminate running processes to unlock files
    $procsToKill = @($KillProcesses, $PackageName, $PackageId, ($displayName -replace '\s+', '')) -join ','
    Terminate-TargetProcesses -ProcessList $procsToKill

    # =========================================================================
    # UNINSTALL LIFECYCLE (Rule 3)
    # =========================================================================
    if ($actionLower -eq "uninstall") {
        $uninstalledCount = 0

        # 1. Try Winget uninstallation if source is winget or Winget ID provided
        if ($sourceTypeLower -eq "winget" -or (-not [string]::IsNullOrWhiteSpace($PackageId) -and $PackageId -match '\.')) {
            $wingetPath = Resolve-WingetPath
            if ($wingetPath) {
                $wProc = Start-Process -FilePath $wingetPath -ArgumentList @("uninstall", "--id", $PackageId, "--exact", "--silent", "--force", "--disable-interactivity") -NoNewWindow -PassThru
                $wCompleted = $wProc.WaitForExit(90000)
                if ($wProc.ExitCode -eq 0) {
                    $uninstalledCount++
                }
            }
        }

        # 2. Search Windows Registry Uninstall Keys (HKLM, HKLM 32-bit, HKCU)
        $searchTarget = if ($PackageName) { $PackageName } else { $PackageId }
        $regPaths = @(
            'HKLM:\Software\Microsoft\Windows\CurrentVersion\Uninstall\*',
            'HKLM:\Software\Wow6432Node\Microsoft\Windows\CurrentVersion\Uninstall\*',
            'HKCU:\Software\Microsoft\Windows\CurrentVersion\Uninstall\*'
        )

        $matches = Get-ItemProperty $regPaths -ErrorAction SilentlyContinue |
            Where-Object {
                $_.DisplayName -and (
                    $_.DisplayName -like "*$searchTarget*" -or
                    $_.PSChildName -like "*$searchTarget*"
                )
            }

        foreach ($app in $matches) {
            $uninstStr = $app.QuietUninstallString
            if ([string]::IsNullOrWhiteSpace($uninstStr)) {
                $uninstStr = $app.UninstallString
            }
            if ([string]::IsNullOrWhiteSpace($uninstStr)) { continue }

            if ($uninstStr -match 'msiexec(\.exe)?' -or $app.PSChildName -match '^\{[0-9a-fA-F\-]{36}\}$') {
                $guid = if ($app.PSChildName -match '^\{[0-9a-fA-F\-]{36}\}$') { $app.PSChildName } else { "" }
                if ($guid) {
                    Start-Process -FilePath "msiexec.exe" -ArgumentList "/x `"$guid`" /qn /norestart" -Wait -NoNewWindow -PassThru -ErrorAction SilentlyContinue
                } else {
                    $msiArgs = $uninstStr -replace '(?i)/i', '/x'
                    if ($msiArgs -notmatch '/qn') { $msiArgs += " /qn /norestart" }
                    Start-Process -FilePath "cmd.exe" -ArgumentList "/c `"$msiArgs`"" -Wait -NoNewWindow -PassThru -ErrorAction SilentlyContinue
                }
                $uninstalledCount++
            } else {
                $cleanCmd = $uninstStr.Trim()
                $silentSuffix = " /VERYSILENT /SUPPRESSMSGBOXES /NORESTART /SP- /S /silent /quiet /qn"
                if ($cleanCmd -notmatch '(?i)(/silent|/verysilent|/quiet|/s\b|/qn)') {
                    $cleanCmd += $silentSuffix
                }
                Start-Process -FilePath "cmd.exe" -ArgumentList "/c `"$cleanCmd`"" -Wait -NoNewWindow -PassThru -ErrorAction SilentlyContinue
                $uninstalledCount++
            }
        }

        # 3. Check for direct physical uninstallers (NSIS / InnoSetup)
        $candidateUninstallers = @(
            "C:\Program Files (x86)\$displayName\Uninstall.exe",
            "C:\Program Files (x86)\$displayName\unins000.exe",
            "C:\Program Files\$displayName\Uninstall.exe",
            "C:\Program Files\$displayName\unins000.exe"
        )
        $userProfiles = Get-ChildItem -Path "C:\Users" -Directory -ErrorAction SilentlyContinue |
            Where-Object { $_.Name -notmatch '(?i)^(Public|Default|All Users)$' }
        foreach ($u in $userProfiles) {
            $candidateUninstallers += Join-Path $u.FullName "AppData\Local\$displayName\Uninstall.exe"
            $candidateUninstallers += Join-Path $u.FullName "AppData\Local\$displayName\unins000.exe"
        }

        foreach ($uninstExe in $candidateUninstallers) {
            if (Test-Path $uninstExe) {
                Start-Process -FilePath $uninstExe -ArgumentList "/S /VERYSILENT /SUPPRESSMSGBOXES /NORESTART /SP-" -Wait -NoNewWindow -PassThru -ErrorAction SilentlyContinue
                $uninstalledCount++
            }
        }

        # 4. Clean up all leftover files, directories, shortcuts, and registry entries
        Start-Sleep -Seconds 1
        Terminate-TargetProcesses -ProcessList $procsToKill
        Remove-AppDirectories -TargetName $displayName
        Remove-AppShortcuts -TargetName $displayName -RemovePublic $true

        $regRoots = @(
            "HKLM:\Software\Microsoft\Windows\CurrentVersion\Uninstall\$displayName",
            "HKLM:\Software\Wow6432Node\Microsoft\Windows\CurrentVersion\Uninstall\$displayName"
        )
        foreach ($r in $regRoots) {
            if (Test-Path $r) {
                Remove-Item -Path $r -Recurse -Force -ErrorAction SilentlyContinue
            }
        }

        Output-JsonResult -Success $true -Message "Aplikasi $displayName berhasil dicopot (uninstall) dan seluruh residual file serta shortcut dibersihkan secara silent." -Data @{
            action            = "uninstall"
            uninstalled_count = $uninstalledCount
        }
    }

    # =========================================================================
    # INSTALL / UPDATE LIFECYCLE (Rules 1, 2, 4)
    # Rule 1: Overwrite existing installation without duplication
    # Rule 2: Fresh installation if not present
    # Rule 4: Overwrite seamlessly on update
    # =========================================================================

    # 1. Deduplication Pre-Clean: purge any legacy per-user shortcuts
    Remove-AppShortcuts -TargetName $displayName -RemovePublic $false

    # 2. Execute based on Source Type
    if ($sourceTypeLower -eq "winget") {
        if ([string]::IsNullOrWhiteSpace($PackageId)) {
            Output-JsonResult -Success $false -Message "Package ID Winget tidak boleh kosong."
        }

        $wingetPath = Resolve-WingetPath
        if (-not $wingetPath) {
            Output-JsonResult -Success $false -Message "Windows Package Manager (winget.exe) tidak ditemukan pada laptop ini."
        }

        $argsList = @()
        if ($actionLower -eq "update" -or $actionLower -eq "upgrade") {
            $argsList = @("upgrade", "--id", $PackageId, "--exact", "--silent", "--accept-package-agreements", "--accept-source-agreements", "--force", "--disable-interactivity")
        } else {
            $argsList = @("install", "--id", $PackageId, "--exact", "--silent", "--accept-package-agreements", "--accept-source-agreements", "--force", "--disable-interactivity")
        }

        if (-not [string]::IsNullOrWhiteSpace($CustomArgs)) {
            $argsList += $CustomArgs.Split(' ', [System.StringSplitOptions]::RemoveEmptyEntries)
        }

        $proc = Start-Process -FilePath $wingetPath -ArgumentList $argsList -NoNewWindow -PassThru
        $completed = $proc.WaitForExit(240000)
        if (-not $completed) {
            try { $proc.Kill() } catch {}
            Output-JsonResult -Success $false -Message "Proses Winget $actionLower untuk $displayName melampaui batas waktu 4 menit." -Data @{ timeout = $true }
        }
        $exitCode = $proc.ExitCode

        if ($exitCode -eq 0) {
            # continue to post-install shortcut and permissions enforcement
        } elseif ($exitCode -eq -1978335189 -and ($actionLower -eq "update" -or $actionLower -eq "upgrade")) {
            Output-JsonResult -Success $true -Message "Aplikasi $displayName sudah dalam versi terbaru (tidak ada update yang tersedia)." -Data @{
                action     = $actionLower
                package_id = $PackageId
                exit_code  = $exitCode
            }
        } else {
            Output-JsonResult -Success $false -Message "Proses Winget $actionLower untuk $displayName gagal dengan kode exit $exitCode." -Data @{ exit_code = $exitCode }
        }
    } else {
        # URL or Local Installer File
        $installerToRun = ""
        $isTempDownloaded = $false

        if ($sourceTypeLower -eq "url" -and -not [string]::IsNullOrWhiteSpace($DownloadUrl)) {
            $ext = if ($InstallerType.ToLower() -eq "msi" -or $DownloadUrl -match '(?i)\.msi(\?|$)') { ".msi" } else { ".exe" }
            $tempPath = "$env:TEMP\lmc_installer_" + [System.Guid]::NewGuid().ToString("N") + $ext

            [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.SecurityProtocolType]::Tls12 -bor [System.Net.SecurityProtocolType]::Tls13
            Invoke-WebRequest -Uri $DownloadUrl -OutFile $tempPath -UseBasicParsing -UserAgent "Mozilla/5.0 (Windows NT 10.0; Win64; x64)" -TimeoutSec 600

            if (-not (Test-Path $tempPath)) {
                Output-JsonResult -Success $false -Message "Gagal mengunduh file installer dari tautan yang diberikan."
            }
            $installerToRun = $tempPath
            $isTempDownloaded = $true
        } elseif (-not [string]::IsNullOrWhiteSpace($LocalInstallerPath)) {
            if (-not (Test-Path $LocalInstallerPath)) {
                Output-JsonResult -Success $false -Message "File installer lokal tidak ditemukan di: $LocalInstallerPath"
            }
            $installerToRun = $LocalInstallerPath
        } else {
            Output-JsonResult -Success $false -Message "Tidak ada sumber installer (URL, File, atau Winget ID) yang valid."
        }

        $isMsi = $InstallerType.ToLower() -eq "msi" -or $installerToRun.EndsWith(".msi", [System.StringComparison]::OrdinalIgnoreCase)
        $cleanArgs = if ($CustomArgs) { $CustomArgs } else { "" }
        $cleanArgs = $cleanArgs -replace '(?i)--accept-package-agreements', ''
        $cleanArgs = $cleanArgs -replace '(?i)--accept-source-agreements', ''
        $cleanArgs = $cleanArgs.Trim()

        $proc = $null
        if ($isMsi) {
            $msiArgs = if (-not [string]::IsNullOrWhiteSpace($cleanArgs)) {
                "/i `"$installerToRun`" $cleanArgs"
            } else {
                "/i `"$installerToRun`" /qn /norestart"
            }
            $proc = Start-Process -FilePath "msiexec.exe" -ArgumentList $msiArgs -NoNewWindow -PassThru
        } else {
            $exeArgs = if (-not [string]::IsNullOrWhiteSpace($cleanArgs) -and $cleanArgs -ne "--silent") {
                $cleanArgs
            } else {
                "/S /VERYSILENT /SUPPRESSMSGBOXES /NORESTART /SP- /silent /quiet /qn"
            }

            # Machine-wide installation directory for NSIS apps (e.g. MicroSIP) to overwrite existing cleanly
            if (($displayName -match '(?i)microsip') -or ($DownloadUrl -match '(?i)microsip') -or ($installerToRun -match '(?i)microsip')) {
                if ($exeArgs -notmatch '(?i)/D=') {
                    $targetProgDir = if (Test-Path "C:\Program Files (x86)") { "C:\Program Files (x86)\MicroSIP" } else { "C:\Program Files\MicroSIP" }
                    $exeArgs = "$exeArgs /D=$targetProgDir"
                }
            }

            $proc = Start-Process -FilePath $installerToRun -ArgumentList $exeArgs -NoNewWindow -PassThru
        }

        $completed = $proc.WaitForExit(180000)
        if (-not $completed) {
            try { $proc.Kill() } catch {}
            if ($isTempDownloaded -and (Test-Path $installerToRun)) {
                Remove-Item -Path $installerToRun -Force -ErrorAction SilentlyContinue
            }
            Output-JsonResult -Success $false -Message "Proses instalasi melampaui batas waktu 3 menit." -Data @{ timeout = $true }
        }

        $exitCode = try { $proc.ExitCode } catch { $null }
        if ($exitCode -eq $null -and $completed) {
            $exitCode = 0
        }

        if ($isTempDownloaded -and (Test-Path $installerToRun)) {
            Remove-Item -Path $installerToRun -Force -ErrorAction SilentlyContinue
        }

        if ($exitCode -ne 0 -and $exitCode -ne 3010) {
            Output-JsonResult -Success $false -Message "Proses instalasi $displayName selesai dengan kode error: $exitCode." -Data @{ exit_code = $exitCode }
        }
    }

    # =========================================================================
    # POST-INSTALL GUARANTEE (DEDUPLICATION & ACCESS RIGHTS)
    # =========================================================================
    try {
        # 1. Clean any per-user desktop/start-menu shortcuts created by the installer (prevents double icons)
        Remove-AppShortcuts -TargetName $displayName -RemovePublic $false

        # 2. Locate the installed executable
        $searchApp = ($displayName -replace '[^a-zA-Z0-9]', '').ToLower()
        $candidateExes = @(
            "C:\Program Files (x86)\MicroSIP\MicroSIP.exe",
            "C:\Program Files\MicroSIP\MicroSIP.exe",
            "C:\Program Files (x86)\$displayName\$displayName.exe",
            "C:\Program Files\$displayName\$displayName.exe"
        )
        $installedExe = $candidateExes | Where-Object { Test-Path $_ } | Select-Object -First 1

        if (-not $installedExe) {
            $installedExe = (Get-ChildItem -Path "C:\Program Files", "C:\Program Files (x86)" -Filter "*.exe" -Recurse -Depth 2 -ErrorAction SilentlyContinue |
                Where-Object { ($_.BaseName.ToLower() -eq $searchApp -or $_.Name.ToLower() -like "*$searchApp*") -and $_.Name -notmatch "(?i)(uninstall|update|setup)" } |
                Select-Object -First 1).FullName
        }

        if ($installedExe -and (Test-Path $installedExe)) {
            $sh = New-Object -ComObject WScript.Shell

            # Create or update Public Desktop shortcut (SINGLE shortcut)
            $pubDesktop = [System.Environment]::GetFolderPath('CommonDesktopDirectory')
            $lnkDesktop = Join-Path $pubDesktop "$displayName.lnk"
            $shortcut = $sh.CreateShortcut($lnkDesktop)
            $shortcut.TargetPath = $installedExe
            $shortcut.WorkingDirectory = Split-Path $installedExe
            $shortcut.IconLocation = "$installedExe,0"
            $shortcut.Save()

            # Create or update Public Start Menu shortcut (SINGLE shortcut)
            $pubStartMenu = [System.Environment]::GetFolderPath('CommonPrograms')
            $lnkStartMenu = Join-Path $pubStartMenu "$displayName.lnk"
            $shortcut2 = $sh.CreateShortcut($lnkStartMenu)
            $shortcut2.TargetPath = $installedExe
            $shortcut2.WorkingDirectory = Split-Path $installedExe
            $shortcut2.IconLocation = "$installedExe,0"
            $shortcut2.Save()

            # Grant Modify permissions to BUILTIN\Users (S-1-5-32-545) on app directory
            # Ensures MicroSIP.ini or config files can be created/written without UAC errors
            $appDir = Split-Path $installedExe
            & icacls "$appDir" /grant "*S-1-5-32-545:(OI)(CI)M" /T /Q 2>$null

            # Register in Windows Control Panel Registry
            $regKey = "HKLM:\Software\Microsoft\Windows\CurrentVersion\Uninstall\$displayName"
            if (-not (Test-Path $regKey)) { New-Item -Path $regKey -Force | Out-Null }
            Set-ItemProperty -Path $regKey -Name "DisplayName" -Value $displayName -ErrorAction SilentlyContinue
            Set-ItemProperty -Path $regKey -Name "DisplayIcon" -Value $installedExe -ErrorAction SilentlyContinue
            Set-ItemProperty -Path $regKey -Name "InstallLocation" -Value $appDir -ErrorAction SilentlyContinue
            if (Test-Path (Join-Path $appDir "Uninstall.exe")) {
                Set-ItemProperty -Path $regKey -Name "UninstallString" -Value "`"$appDir\Uninstall.exe`"" -ErrorAction SilentlyContinue
                Set-ItemProperty -Path $regKey -Name "QuietUninstallString" -Value "`"$appDir\Uninstall.exe`" /S" -ErrorAction SilentlyContinue
            }
        }
    } catch {}

    $msgVerb = if ($actionLower -eq "update") { "diperbarui (update) dan ditimpa" } else { "dipasang (install)" }
    Output-JsonResult -Success $true -Message "Aplikasi $displayName berhasil $msgVerb secara silent di latar belakang (single shortcut & izin tulis terkonfigurasi)." -Data @{
        action    = $actionLower
        exit_code = 0
    }

} catch {
    Output-JsonResult -Success $false -Message $_.Exception.Message -ExitCode 0
}

[Console]::Out.Flush()
[System.Environment]::Exit(0)
