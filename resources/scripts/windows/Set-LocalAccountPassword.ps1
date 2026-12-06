<#
.SYNOPSIS
    Manages local user account password, reset to default, clear password, and security flags on Windows via MeshCentral.
    Includes Smart Multi-Tier ChangePassword to preserve Windows DPAPI encryption (prevents Google Chrome / Email logouts).
.DESCRIPTION
    Actions supported:
    - 'set': Sets custom password and applies UserCannotChange / NeverExpires policy.
             Attempts ChangePassword (Blank/Old/Defaults) first to preserve DPAPI, falls back to Set-LocalUser.
    - 'reset_default': Resets to company default password and forces user to change password at next logon.
    - 'clear': Clears password completely (blank password / sign in without password).
#>
[CmdletBinding()]
param (
    [Parameter(Mandatory = $false)]
    [string]$Action = "set",

    [Parameter(Mandatory = $true)]
    [string]$Username = "User",

    [Parameter(Mandatory = $false)]
    [string]$Password = "",

    [Parameter(Mandatory = $false)]
    [string]$OldPassword = "",

    [Parameter(Mandatory = $false)]
    $MustChangeAtLogon = "0",

    [Parameter(Mandatory = $false)]
    $UserCannotChangePassword = "1",

    [Parameter(Mandatory = $false)]
    $PasswordNeverExpires = "0",

    [Parameter(Mandatory = $false)]
    [int]$MaxPasswordAgeDays = 30
)

$ErrorActionPreference = "Stop"

if (-not ([System.Management.Automation.PSTypeName]'NetApi32Security').Type) {
    Add-Type -TypeDefinition @"
    using System;
    using System.Runtime.InteropServices;
    public class NetApi32Security {
        [DllImport("netapi32.dll", CharSet = CharSet.Unicode)]
        public static extern int NetUserChangePassword(string domainname, string username, string oldpassword, string newpassword);
    }
"@ -ErrorAction SilentlyContinue
}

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

function Set-WindowsPasswordPolicy {
    param (
        [int]$MinLength = 8,
        [int]$Complexity = 1,
        [int]$MaxAgeDays = 30
    )
    try {
        & net accounts /minpwlen:$MinLength /maxpwage:$MaxAgeDays | Out-Null
    } catch {}

    try {
        $tempCfg = Join-Path $env:TEMP "lmc_secpol_$([guid]::NewGuid().ToString('N')).cfg"
        $tempDb  = Join-Path $env:TEMP "lmc_secpol_$([guid]::NewGuid().ToString('N')).sdb"
        $secContent = @"
[System Access]
MinimumPasswordLength = $MinLength
PasswordComplexity = $Complexity
MaximumPasswordAge = $MaxAgeDays
[Version]
signature="`$CHICAGO`$"
Revision=1
"@
        [System.IO.File]::WriteAllText($tempCfg, $secContent, [System.Text.Encoding]::ASCII)
        & secedit.exe /configure /db $tempDb /cfg $tempCfg /areas SECURITYPOLICY | Out-Null
        Remove-Item $tempCfg, $tempDb -Force -ErrorAction SilentlyContinue
    } catch {}
}

function Invoke-SmartPasswordChange {
    param (
        [string]$TargetUsername,
        [string]$NewPassword,
        [string]$ExplicitOldPassword = ""
    )

    $candidates = @()
    if (-not [string]::IsNullOrWhiteSpace($ExplicitOldPassword)) {
        $candidates += $ExplicitOldPassword
    }
    # Always attempt blank password (for previously passwordless laptops)
    $candidates += ""
    # Try common company default passwords
    $companyDefaults = @("mptb1234", "123456", "admin123", "user", "admin", "password")
    foreach ($def in $companyDefaults) {
        if (-not $candidates.Contains($def)) {
            $candidates += $def
        }
    }

    # Unlock account first if locked out
    try { Unlock-LocalUser -Name $TargetUsername -ErrorAction SilentlyContinue } catch {}

    foreach ($candidateOld in $candidates) {
        # 1. Attempt ADSI WinNT ChangePassword (COM wrapper for NetUserChangePassword)
        try {
            $adsiUser = [adsi]"WinNT://$env:COMPUTERNAME/$TargetUsername,user"
            $adsiUser.ChangePassword($candidateOld, $NewPassword)
            $adsiUser.SetInfo()
            return @{
                Success        = $true
                DpapiPreserved = $true
                Method         = if ($candidateOld -eq "") { "ADSI ChangePassword (Blank -> DPAPI Preserved)" } else { "ADSI ChangePassword (DPAPI Preserved)" }
            }
        } catch {}

        # 2. Attempt Direct NetUserChangePassword Win32 API
        try {
            $ret = [NetApi32Security]::NetUserChangePassword($null, $TargetUsername, $candidateOld, $NewPassword)
            if ($ret -eq 0) {
                return @{
                    Success        = $true
                    DpapiPreserved = $true
                    Method         = if ($candidateOld -eq "") { "NetUserChangePassword (Blank -> DPAPI Preserved)" } else { "NetUserChangePassword (DPAPI Preserved)" }
                }
            }
        } catch {}
    }

    # 3. Fallback to Administrative Reset (Set-LocalUser / net user)
    try {
        $sec = ConvertTo-SecureString $NewPassword -AsPlainText -Force
        Set-LocalUser -Name $TargetUsername -Password $sec -ErrorAction Stop
        return @{
            Success        = $true
            DpapiPreserved = $false
            Method         = "Set-LocalUser (Administrative Reset)"
        }
    } catch {
        & net user "$TargetUsername" "$NewPassword" /passwordreq:yes | Out-Null
        if ($LASTEXITCODE -eq 0) {
            return @{
                Success        = $true
                DpapiPreserved = $false
                Method         = "net user (Administrative Reset)"
            }
        }
        throw "Gagal mengubah kata sandi untuk '$TargetUsername': $($_.Exception.Message)"
    }
}

function Resolve-TargetUser {
    param (
        [string]$RequestedUsername
    )

    $allUsers = @()
    try {
        $allUsers = @(Get-LocalUser -ErrorAction SilentlyContinue)
    } catch {}

    if ($allUsers.Count -eq 0) {
        return @{
            ResolvedName    = $RequestedUsername
            OriginalName    = $RequestedUsername
            DetectionMethod = "Direct (No LocalUser Enum)"
        }
    }

    # 1. Exact Match on Name (SamAccountName)
    $exactMatch = $allUsers | Where-Object { $_.Name -ieq $RequestedUsername }
    if ($exactMatch) {
        return @{
            ResolvedName    = $exactMatch[0].Name
            OriginalName    = $RequestedUsername
            DetectionMethod = "Exact Match"
            UserObject      = $exactMatch[0]
        }
    }

    # 2. Trim Match on Name (Whitespace tolerance, e.g. "User " or " User")
    $cleanReq = $RequestedUsername.Trim()
    $trimMatch = $allUsers | Where-Object { $_.Name.Trim() -ieq $cleanReq }
    if ($trimMatch) {
        return @{
            ResolvedName    = $trimMatch[0].Name
            OriginalName    = $RequestedUsername
            DetectionMethod = "Trim Match (Spasi disesuaikan)"
            UserObject      = $trimMatch[0]
        }
    }

    # 3. Match on FullName / DisplayName (e.g. FullName is "User" or contains "User")
    $fullNameMatch = $allUsers | Where-Object {
        $_.FullName -and (
            $_.FullName -ieq $RequestedUsername -or 
            $_.FullName.Trim() -ieq $cleanReq
        )
    }
    if ($fullNameMatch) {
        return @{
            ResolvedName    = $fullNameMatch[0].Name
            OriginalName    = $RequestedUsername
            DetectionMethod = "DisplayName Match (FullName='$($fullNameMatch[0].FullName)')"
            UserObject      = $fullNameMatch[0]
        }
    }

    # 4. Check Currently Logged-in Active Interactive User (e.g. explorer.exe process owner or Win32_ComputerSystem)
    try {
        $loggedUser = ""
        # Method A: Process explorer owner via CIM (works under SYSTEM & non-elevated)
        try {
            $expOwners = Get-CimInstance Win32_Process -Filter "name = 'explorer.exe'" -ErrorAction SilentlyContinue |
                ForEach-Object { (Invoke-CimMethod -InputObject $_ -MethodName GetOwner -ErrorAction SilentlyContinue).User }
            if ($expOwners) {
                foreach ($eo in $expOwners) {
                    if (-not [string]::IsNullOrWhiteSpace($eo)) {
                        $loggedUser = $eo
                        break
                    }
                }
            }
        } catch {}

        # Method B: Win32_ComputerSystem
        if (-not $loggedUser) {
            $cs = Get-CimInstance -ClassName Win32_ComputerSystem -ErrorAction SilentlyContinue
            if ($cs -and $cs.UserName) {
                $uParts = $cs.UserName -split '\\'
                $loggedUser = $uParts[-1]
            }
        }

        if ($loggedUser) {
            $loggedMatch = $allUsers | Where-Object { 
                $_.Name -ieq $loggedUser -or 
                $_.Name.Trim() -ieq $loggedUser.Trim() 
            }
            if ($loggedMatch) {
                return @{
                    ResolvedName    = $loggedMatch[0].Name
                    OriginalName    = $RequestedUsername
                    DetectionMethod = "Active Interactive Session (User='$loggedUser')"
                    UserObject      = $loggedMatch[0]
                }
            }
        }
    } catch {}

    # 5. Filter out Built-in System Accounts and find the primary active daily user
    # SIDs to exclude:
    # *-500 (Administrator)
    # *-501 (Guest)
    # *-503 (DefaultAccount)
    # *-504 (WDAGUtilityAccount)
    $systemSidPatterns = @('-500$', '-501$', '-503$', '-504$')

    $regularUsers = $allUsers | Where-Object {
        $isSystem = $false
        if ($_.SID) {
            foreach ($pat in $systemSidPatterns) {
                if ($_.SID.Value -match $pat) {
                    $isSystem = $true
                    break
                }
            }
        }
        $lowerName = $_.Name.ToLower()
        if ($lowerName -in @('administrator', 'guest', 'defaultaccount', 'wdagutilityaccount')) {
            $isSystem = $true
        }
        (-not $isSystem) -and ($_.Enabled -eq $true)
    }

    # If exactly 1 active regular user exists on this machine, auto-select it!
    if (@($regularUsers).Count -eq 1) {
        $chosen = @($regularUsers)[0]
        return @{
            ResolvedName    = $chosen.Name
            OriginalName    = $RequestedUsername
            DetectionMethod = "Single Active Non-System User"
            UserObject      = $chosen
        }
    }

    # 6. If requested was explicitly Administrator and Administrator exists (even if disabled)
    if ($RequestedUsername.ToLower() -eq 'administrator') {
        $adminUser = $allUsers | Where-Object { 
            ($_.SID -and $_.SID.Value -match '-500$') -or 
            $_.Name.ToLower() -eq 'administrator' 
        }
        if ($adminUser) {
            return @{
                ResolvedName    = $adminUser[0].Name
                OriginalName    = $RequestedUsername
                DetectionMethod = "Built-in Administrator"
                UserObject      = $adminUser[0]
            }
        }
    }

    # 7. Fallback / Ambiguous / Not Found:
    $availableNames = ($allUsers | Select-Object -ExpandProperty Name) -join ', '
    return @{
        ResolvedName    = $null
        OriginalName    = $RequestedUsername
        DetectionMethod = "NotFound"
        AvailableUsers  = $availableNames
    }
}

try {
    # 0. Smart Target User Resolution (Auto-Detection)
    $resolution = Resolve-TargetUser -RequestedUsername $Username
    if (-not $resolution.ResolvedName) {
        $avail = if ($resolution.AvailableUsers) { $resolution.AvailableUsers } else { "Tidak ada akun lokal terdeteksi" }
        Output-JsonResult -Success $false -Message "Akun '$Username' tidak ditemukan di sistem Windows. Akun lokal yang terdeteksi di laptop ini: [$avail]. Silakan gunakan nama tersebut pada opsi 'Akun Lain'." -ExitCode 1
    }

    $ActualUsername = $resolution.ResolvedName
    $isAutoDetected = ($ActualUsername -ine $Username)
    $autoDetectNotice = if ($isAutoDetected) {
        " (Akun terdeteksi otomatis: '$ActualUsername' via $($resolution.DetectionMethod))"
    } else {
        ""
    }

    # Normalize flags
    $isMustChangeAtLogon = ($MustChangeAtLogon -eq "1" -or $MustChangeAtLogon -eq "true" -or $MustChangeAtLogon -eq $true -or $MustChangeAtLogon -eq 1)
    $isUserCannotChange = ($UserCannotChangePassword -eq "1" -or $UserCannotChangePassword -eq "true" -or $UserCannotChangePassword -eq $true -or $UserCannotChangePassword -eq 1)
    $isPasswordNeverExpires = ($PasswordNeverExpires -eq "1" -or $PasswordNeverExpires -eq "true" -or $PasswordNeverExpires -eq $true -or $PasswordNeverExpires -eq 1)
    $actionLower = $Action.ToLower()

    # Rule: Akun Administrator dijamin TIDAK PERNAH EXPIRED (Never Expires)
    try {
        Set-LocalUser -Name "Administrator" -PasswordNeverExpires $true -ErrorAction SilentlyContinue
    } catch {}

    # If target account itself is Administrator: always exempt from expiration
    if ($ActualUsername.ToLower() -eq "administrator") {
        $isPasswordNeverExpires = $true
    }

    # If action is reset_default or MustChangeAtLogon is set:
    # User MUST be able to change password at next logon
    if ($actionLower -eq "reset_default" -or $isMustChangeAtLogon) {
        $isMustChangeAtLogon = $true
        $isUserCannotChange = $false
        $isPasswordNeverExpires = $false
        if ([string]::IsNullOrWhiteSpace($Password)) {
            $Password = "mptb1234"
        }
    }

    # CASE 1: Hapus Password (Blank / Tanpa Password)
    if ($actionLower -eq "clear") {
        # Temporarily relax minimum length for blank password
        Set-WindowsPasswordPolicy -MinLength 0 -Complexity 0

        # 1. Clear password via ADSI WinNT provider (the only 100% reliable way to set empty password in Windows SAM)
        try {
            $adsiUser = [adsi]"WinNT://$env:COMPUTERNAME/$ActualUsername,user"
            $adsiUser.SetPassword("")
            $adsiUser.SetInfo()
        } catch {
            throw "Gagal menghapus password melalui ADSI untuk '$ActualUsername': $($_.Exception.Message)"
        }

        # 2. Update flags: password not required, cannot expire, no force change at logon
        & net user "$ActualUsername" /passwordreq:no /passwordchg:yes /logonpasswordchg:no /expires:never | Out-Null

        try {
            Set-LocalUser -Name $ActualUsername -PasswordNeverExpires $true -UserMayChangePassword $true -ErrorAction SilentlyContinue
        } catch {}

        # 3. Allow blank passwords in LSA policy (prevents error 1327 / account restriction)
        try {
            Set-ItemProperty -Path "HKLM:\SYSTEM\CurrentControlSet\Control\Lsa" -Name "LimitBlankPasswordUse" -Value 0 -Type DWord -Force -ErrorAction SilentlyContinue
        } catch {}

        # 4. Enable AutoAdminLogon for seamless passwordless boot into desktop
        try {
            Set-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion\Winlogon" -Name "AutoAdminLogon" -Value "1" -Type String -Force -ErrorAction SilentlyContinue
            Set-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion\Winlogon" -Name "DefaultUserName" -Value $ActualUsername -Type String -Force -ErrorAction SilentlyContinue
            Set-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion\Winlogon" -Name "DefaultPassword" -Value "" -Type String -Force -ErrorAction SilentlyContinue
        } catch {}

        try { & cmd.exe /c "wmic useraccount where name='$ActualUsername' set passwordrequired=false" | Out-Null } catch {}

        $verified = Get-LocalUser -Name $ActualUsername -ErrorAction SilentlyContinue

        Output-JsonResult -Success $true -Message "Kata sandi akun '$ActualUsername' berhasil dihapus secara permanen$autoDetectNotice. Laptop kini dapat masuk tanpa sandi." -Data @{
            action                    = "clear"
            username                  = $ActualUsername
            requested_username        = $Username
            detection_method          = $resolution.DetectionMethod
            enabled                   = if ($verified) { $verified.Enabled } else { $true }
            password_required         = $false
            user_may_change_password  = $true
            password_last_set         = if ($verified -and $verified.PasswordLastSet) { $verified.PasswordLastSet.ToString("yyyy-MM-ddTHH:mm:ssZ") } else { (Get-Date -Format "yyyy-MM-ddTHH:mm:ssZ") }
        } -ExitCode 0
    }

    # CASE 5: Buka Kunci Akun Saja (Unlock Only - Tanpa Mengubah Kata Sandi)
    if ($actionLower -eq "unlock") {
        # Pelepasan status lockout dan aktivasi akun di SAM database
        try {
            Unlock-LocalUser -Name $ActualUsername -ErrorAction SilentlyContinue
        } catch {}

        try {
            & net user "$ActualUsername" /active:yes | Out-Null
        } catch {}

        $verified = Get-LocalUser -Name $ActualUsername -ErrorAction SilentlyContinue

        Output-JsonResult -Success $true -Message "Akun '$ActualUsername' berhasil dibuka (unlocked)$autoDetectNotice. Karyawan kini dapat langsung masuk kembali menggunakan kata sandi yang ada (sesi Chrome & data 100% aman)." -Data @{
            action             = "unlock"
            username           = $ActualUsername
            requested_username = $Username
            detection_method   = $resolution.DetectionMethod
            enabled            = if ($verified) { $verified.Enabled } else { $true }
            unlocked           = $true
            password_unchanged = $true
            dpapi_preserved    = $true
        } -ExitCode 0
    }

    # CASE 4: Perbarui Masa Aktif Saja (Tanpa Mengubah Password / Zero Impact)
    if ($actionLower -eq "update_policy" -or $actionLower -eq "policy") {
        $effectiveMaxAge = if ($MaxPasswordAgeDays -gt 0) { $MaxPasswordAgeDays } else { 0 }
        if ($isPasswordNeverExpires -or $effectiveMaxAge -le 0) {
            $isPasswordNeverExpires = $true
            $effectiveMaxAge = 0
            try { & net accounts /maxpwage:unlimited | Out-Null } catch {}
        } else {
            if ($ActualUsername.ToLower() -ne "administrator") {
                $isPasswordNeverExpires = $false
                Set-WindowsPasswordPolicy -MinLength 8 -Complexity 1 -MaxAgeDays $effectiveMaxAge
            }
        }

        try {
            Set-LocalUser -Name $ActualUsername -PasswordNeverExpires $isPasswordNeverExpires -ErrorAction SilentlyContinue
        } catch {}

        if ($isPasswordNeverExpires) {
            try { & net user "$ActualUsername" /expires:never | Out-Null } catch {}
            try { & cmd.exe /c "wmic useraccount where name='$ActualUsername' set passwordexpires=false" | Out-Null } catch {}
        } else {
            try { & cmd.exe /c "wmic useraccount where name='$ActualUsername' set passwordexpires=true" | Out-Null } catch {}
        }

        $verified = Get-LocalUser -Name $ActualUsername -ErrorAction SilentlyContinue
        $durText = if ($isPasswordNeverExpires) { "Permanen (Tidak Pernah Kedaluwarsa)" } else { "$effectiveMaxAge Hari" }

        Output-JsonResult -Success $true -Message "Masa aktif kata sandi akun '$ActualUsername' berhasil diperbarui menjadi $durText$autoDetectNotice tanpa mengubah kata sandi yang sedang berjalan (Google Chrome & DPAPI 100% aman)." -Data @{
            action                 = "update_policy"
            username               = $ActualUsername
            requested_username     = $Username
            detection_method       = $resolution.DetectionMethod
            enabled                = if ($verified) { $verified.Enabled } else { $true }
            password_never_expires = $isPasswordNeverExpires
            max_password_age_days  = $effectiveMaxAge
            dpapi_preserved        = $true
            password_unchanged     = $true
        } -ExitCode 0
    }

    # CASE 2: Reset ke Sandi Default & Wajibkan Ganti Saat Login Pertama
    if ($actionLower -eq "reset_default" -or $isMustChangeAtLogon) {
        # Disable AutoAdminLogon if it was active
        try {
            Set-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion\Winlogon" -Name "AutoAdminLogon" -Value "0" -Type String -Force -ErrorAction SilentlyContinue
            Remove-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion\Winlogon" -Name "DefaultPassword" -ErrorAction SilentlyContinue
        } catch {}

        # 1. Temporarily relax complexity to allow setting initial default password (mptb1234)
        Set-WindowsPasswordPolicy -MinLength 0 -Complexity 0

        # 2. Set password to default using Smart Multi-Tier ChangePassword to preserve DPAPI
        $changeResult = Invoke-SmartPasswordChange -TargetUsername $ActualUsername -NewPassword $Password -ExplicitOldPassword $OldPassword

        # 3. Apply must change password at next logon
        & net user "$ActualUsername" /passwordreq:yes /passwordchg:yes /logonpasswordchg:yes | Out-Null
        if ($LASTEXITCODE -ne 0) {
            throw "Failed to set logonpasswordchg on '$ActualUsername' (exit code $LASTEXITCODE)."
        }

        $targetNeverExpires = ($ActualUsername.ToLower() -eq "administrator")
        try {
            Set-LocalUser -Name $ActualUsername -UserMayChangePassword $true -PasswordNeverExpires $targetNeverExpires -ErrorAction SilentlyContinue
        } catch {}

        # 4. Enforce strict Password Policy (Min 8 chars, 3-of-4 complexity, 30-day max password age)
        # So when user logs in and is forced to change password, Windows strictly enforces the rules!
        Set-WindowsPasswordPolicy -MinLength 8 -Complexity 1 -MaxAgeDays $MaxPasswordAgeDays

        $verified = Get-LocalUser -Name $ActualUsername -ErrorAction SilentlyContinue

        Output-JsonResult -Success $true -Message "Kata sandi akun '$ActualUsername' berhasil di-reset ke default ($Password)$autoDetectNotice. Pengguna diwajibkan mengganti kata sandi pada saat pertama kali login sesuai aturan keamanan (min 8 karakter & 3 dari 4 jenis karakter, berlaku $MaxPasswordAgeDays hari)." -Data @{
            action                    = "reset_default"
            username                  = $ActualUsername
            requested_username        = $Username
            detection_method          = $resolution.DetectionMethod
            enabled                   = if ($verified) { $verified.Enabled } else { $true }
            must_change_at_next_logon = $true
            user_may_change_password  = $true
            password_policy_enforced  = $true
            min_password_length       = 8
            password_complexity       = 1
            max_password_age_days     = $MaxPasswordAgeDays
            administrator_exempt      = $true
            password_last_set         = $null
            method                    = $changeResult.Method
            dpapi_preserved           = $changeResult.DpapiPreserved
        } -ExitCode 0
    }

    # CASE 3: Set Kata Sandi Kustom (Manual / Rotasi Rutin)
    # Ensure Windows Password Policy is strictly enforced (Min 8 chars, 3-of-4 complexity, 30-day max password age)
    Set-WindowsPasswordPolicy -MinLength 8 -Complexity 1 -MaxAgeDays $MaxPasswordAgeDays
    # Disable AutoAdminLogon if it was active
    try {
        Set-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion\Winlogon" -Name "AutoAdminLogon" -Value "0" -Type String -Force -ErrorAction SilentlyContinue
        Remove-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion\Winlogon" -Name "DefaultPassword" -ErrorAction SilentlyContinue
    } catch {}

    $mayChange = (-not $isUserCannotChange)

    # Execute Smart Multi-Tier ChangePassword to preserve DPAPI & Chrome login
    $changeResult = Invoke-SmartPasswordChange -TargetUsername $ActualUsername -NewPassword $Password -ExplicitOldPassword $OldPassword

    try {
        Set-LocalUser -Name $ActualUsername -UserMayChangePassword $mayChange -PasswordNeverExpires $isPasswordNeverExpires -ErrorAction SilentlyContinue
    } catch {}

    # Ensure flags are synchronized across SAM, WMIC, and net user
    if ($isUserCannotChange) {
        try { & net user "$ActualUsername" /passwordchg:no | Out-Null } catch {}
        try { & cmd.exe /c "wmic useraccount where name='$ActualUsername' set passwordchangeable=false" | Out-Null } catch {}
    } else {
        try { & net user "$ActualUsername" /passwordchg:yes | Out-Null } catch {}
        try { & cmd.exe /c "wmic useraccount where name='$ActualUsername' set passwordchangeable=true" | Out-Null } catch {}
    }

    if ($isPasswordNeverExpires) {
        try { & net user "$ActualUsername" /expires:never | Out-Null } catch {}
        try { & cmd.exe /c "wmic useraccount where name='$ActualUsername' set passwordexpires=false" | Out-Null } catch {}
    }

    try { & net user "$ActualUsername" /logonpasswordchg:no | Out-Null } catch {}

    $verified = Get-LocalUser -Name $ActualUsername -ErrorAction SilentlyContinue

    $dpapiNotice = if ($changeResult.DpapiPreserved) { " (Sesi Google Chrome & DPAPI berhasil dipertahankan tanpa logout)" } else { "" }

    Output-JsonResult -Success $true -Message "Kata sandi akun '$ActualUsername' berhasil diperbarui$autoDetectNotice$dpapiNotice." -Data @{
        action                    = "set"
        username                  = $ActualUsername
        requested_username        = $Username
        detection_method          = $resolution.DetectionMethod
        enabled                   = if ($verified) { $verified.Enabled } else { $true }
        user_may_change_password  = if ($verified) { $verified.UserMayChangePassword } else { $mayChange }
        password_never_expires    = if ($verified) { $verified.PasswordNeverExpires } else { $isPasswordNeverExpires }
        max_password_age_days     = $MaxPasswordAgeDays
        password_last_set         = if ($verified -and $verified.PasswordLastSet) { $verified.PasswordLastSet.ToString("yyyy-MM-ddTHH:mm:ssZ") } else { (Get-Date -Format "yyyy-MM-ddTHH:mm:ssZ") }
        method                    = $changeResult.Method
        dpapi_preserved           = $changeResult.DpapiPreserved
    } -ExitCode 0

} catch {
    Output-JsonResult -Success $false -Message $_.Exception.Message -ExitCode 1
}
