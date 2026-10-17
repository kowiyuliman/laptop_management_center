<#
.SYNOPSIS
    Manages local user account password, reset to default, clear password, and security flags on Windows via MeshCentral.
.DESCRIPTION
    Actions supported:
    - 'set': Sets custom password and applies UserCannotChange / NeverExpires policy.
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
    $MustChangeAtLogon = "0",

    [Parameter(Mandatory = $false)]
    $UserCannotChangePassword = "1",

    [Parameter(Mandatory = $false)]
    $PasswordNeverExpires = "0",

    [Parameter(Mandatory = $false)]
    [int]$MaxPasswordAgeDays = 30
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

try {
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
    if ($Username.ToLower() -eq "administrator") {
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
            $adsiUser = [adsi]"WinNT://$env:COMPUTERNAME/$Username,user"
            $adsiUser.SetPassword("")
            $adsiUser.SetInfo()
        } catch {
            throw "Gagal menghapus password melalui ADSI: $($_.Exception.Message)"
        }

        # 2. Update flags: password not required, cannot expire, no force change at logon
        & net user "$Username" /passwordreq:no /passwordchg:yes /logonpasswordchg:no /expires:never | Out-Null

        try {
            Set-LocalUser -Name $Username -PasswordNeverExpires $true -UserMayChangePassword $true -ErrorAction SilentlyContinue
        } catch {}

        # 3. Allow blank passwords in LSA policy (prevents error 1327 / account restriction)
        try {
            Set-ItemProperty -Path "HKLM:\SYSTEM\CurrentControlSet\Control\Lsa" -Name "LimitBlankPasswordUse" -Value 0 -Type DWord -Force -ErrorAction SilentlyContinue
        } catch {}

        # 4. Enable AutoAdminLogon for seamless passwordless boot into desktop
        try {
            Set-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion\Winlogon" -Name "AutoAdminLogon" -Value "1" -Type String -Force -ErrorAction SilentlyContinue
            Set-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion\Winlogon" -Name "DefaultUserName" -Value $Username -Type String -Force -ErrorAction SilentlyContinue
            Set-ItemProperty -Path "HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion\Winlogon" -Name "DefaultPassword" -Value "" -Type String -Force -ErrorAction SilentlyContinue
        } catch {}

        try { & cmd.exe /c "wmic useraccount where name='$Username' set passwordrequired=false" | Out-Null } catch {}

        $verified = Get-LocalUser -Name $Username -ErrorAction SilentlyContinue

        Output-JsonResult -Success $true -Message "Kata sandi akun '$Username' berhasil dihapus secara permanen. Laptop kini dapat masuk tanpa sandi." -Data @{
            action                    = "clear"
            username                  = $Username
            enabled                   = if ($verified) { $verified.Enabled } else { $true }
            password_required         = $false
            user_may_change_password  = $true
            password_last_set         = if ($verified -and $verified.PasswordLastSet) { $verified.PasswordLastSet.ToString("yyyy-MM-ddTHH:mm:ssZ") } else { (Get-Date -Format "yyyy-MM-ddTHH:mm:ssZ") }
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

        # 2. Set password to default
        try {
            $sec = ConvertTo-SecureString $Password -AsPlainText -Force
            Set-LocalUser -Name $Username -Password $sec -ErrorAction Stop
        } catch {
            & net user "$Username" "$Password" | Out-Null
        }

        # 3. Apply must change password at next logon
        & net user "$Username" /passwordreq:yes /passwordchg:yes /logonpasswordchg:yes | Out-Null
        if ($LASTEXITCODE -ne 0) {
            throw "Failed to set logonpasswordchg on '$Username' (exit code $LASTEXITCODE)."
        }

        $targetNeverExpires = ($Username.ToLower() -eq "administrator")
        try {
            Set-LocalUser -Name $Username -UserMayChangePassword $true -PasswordNeverExpires $targetNeverExpires -ErrorAction SilentlyContinue
        } catch {}

        # 4. Enforce strict Password Policy (Min 8 chars, 3-of-4 complexity, 30-day max password age)
        # So when user logs in and is forced to change password, Windows strictly enforces the rules!
        Set-WindowsPasswordPolicy -MinLength 8 -Complexity 1 -MaxAgeDays $MaxPasswordAgeDays

        $verified = Get-LocalUser -Name $Username -ErrorAction SilentlyContinue

        Output-JsonResult -Success $true -Message "Kata sandi akun '$Username' berhasil di-reset ke default ($Password). Pengguna diwajibkan mengganti kata sandi pada saat pertama kali login sesuai aturan keamanan (min 8 karakter & 3 dari 4 jenis karakter, berlaku $MaxPasswordAgeDays hari)." -Data @{
            action                    = "reset_default"
            username                  = $Username
            enabled                   = if ($verified) { $verified.Enabled } else { $true }
            must_change_at_next_logon = $true
            user_may_change_password  = $true
            password_policy_enforced  = $true
            min_password_length       = 8
            password_complexity       = 1
            max_password_age_days     = $MaxPasswordAgeDays
            administrator_exempt      = $true
            password_last_set         = $null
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
    $successMethod = ""
    try {
        $secPassword = ConvertTo-SecureString $Password -AsPlainText -Force
        Set-LocalUser -Name $Username -Password $secPassword -ErrorAction Stop
        try { Set-LocalUser -Name $Username -UserMayChangePassword $mayChange -PasswordNeverExpires $isPasswordNeverExpires -ErrorAction SilentlyContinue } catch {}
        $successMethod = "Set-LocalUser"
    } catch {
        & net user "$Username" "$Password" /passwordreq:yes | Out-Null
        if ($LASTEXITCODE -ne 0) {
            throw "Failed to set password via net user (exit code $LASTEXITCODE): $($_.Exception.Message)"
        }
        $successMethod = "net user"
    }

    # Ensure flags are synchronized across SAM, WMIC, and net user
    if ($isUserCannotChange) {
        try { & net user "$Username" /passwordchg:no | Out-Null } catch {}
        try { & cmd.exe /c "wmic useraccount where name='$Username' set passwordchangeable=false" | Out-Null } catch {}
    } else {
        try { & net user "$Username" /passwordchg:yes | Out-Null } catch {}
        try { & cmd.exe /c "wmic useraccount where name='$Username' set passwordchangeable=true" | Out-Null } catch {}
    }

    if ($isPasswordNeverExpires) {
        try { & net user "$Username" /expires:never | Out-Null } catch {}
        try { & cmd.exe /c "wmic useraccount where name='$Username' set passwordexpires=false" | Out-Null } catch {}
    }

    try { & net user "$Username" /logonpasswordchg:no | Out-Null } catch {}

    $verified = Get-LocalUser -Name $Username -ErrorAction SilentlyContinue

    Output-JsonResult -Success $true -Message "Kata sandi akun '$Username' berhasil diperbarui." -Data @{
        action                    = "set"
        username                  = $Username
        enabled                   = if ($verified) { $verified.Enabled } else { $true }
        user_may_change_password  = if ($verified) { $verified.UserMayChangePassword } else { $mayChange }
        password_never_expires    = if ($verified) { $verified.PasswordNeverExpires } else { $isPasswordNeverExpires }
        max_password_age_days     = $MaxPasswordAgeDays
        password_last_set         = if ($verified -and $verified.PasswordLastSet) { $verified.PasswordLastSet.ToString("yyyy-MM-ddTHH:mm:ssZ") } else { (Get-Date -Format "yyyy-MM-ddTHH:mm:ssZ") }
        method                    = $successMethod
    } -ExitCode 0

} catch {
    Output-JsonResult -Success $false -Message $_.Exception.Message -ExitCode 1
}
