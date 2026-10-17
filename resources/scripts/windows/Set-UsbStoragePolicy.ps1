<#
.SYNOPSIS
    Manages Windows USB Storage (Flashdisk, External HDD/SSD) blocking policy via MeshCentral.
    Keeps USB Mouse, Keyboard, and non-storage peripherals completely functional.
.DESCRIPTION
    Actions supported:
    - 'block': Disables USB mass storage driver (USBSTOR = 4) and applies RemovableStorageDevices
               restriction policy (Deny_All = 1).
               Flashdisk and external hard disks cannot be read or mounted.
               USB Mouse, Keyboard, Webcam, Printer, and Barcode Scanners (HID) REMAIN 100% OPERATIONAL.
    - 'unblock': Restores USB mass storage driver (USBSTOR = 3) and clears restriction policies.
                 Flashdisk and external hard disks can be used normally again.
#>
[CmdletBinding()]
param (
    [Parameter(Mandatory = $false)]
    [string]$Action = "block"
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
    $actionLower = $Action.ToLower()
    $usbStorKey = "HKLM:\SYSTEM\CurrentControlSet\Services\USBSTOR"
    $removablePolicy = "HKLM:\SOFTWARE\Policies\Microsoft\Windows\RemovableStorageDevices"
    $diskClassGuid = "{533c5b84-ec43-11d2-9fde-0000f8da7055}"
    $diskClassKey = "$removablePolicy\$diskClassGuid"

    # Ensure parent keys exist
    if (-not (Test-Path $usbStorKey)) {
        New-Item -Path $usbStorKey -Force | Out-Null
    }

    if ($actionLower -eq "unblock" -or $actionLower -eq "enable" -or $actionLower -eq "allow") {
        # 1. Enable USBSTOR Service (Start = 3, Automatic on demand)
        Set-ItemProperty -Path $usbStorKey -Name "Start" -Value 3 -Type DWord -Force

        # 2. Clear Removable Storage Devices restriction policies
        if (Test-Path $removablePolicy) {
            Remove-ItemProperty -Path $removablePolicy -Name "Deny_All" -Force -ErrorAction SilentlyContinue
            if (Test-Path $diskClassKey) {
                Remove-ItemProperty -Path $diskClassKey -Name "Deny_All" -Force -ErrorAction SilentlyContinue
                Remove-ItemProperty -Path $diskClassKey -Name "Deny_Write" -Force -ErrorAction SilentlyContinue
                Remove-ItemProperty -Path $diskClassKey -Name "Deny_Read" -Force -ErrorAction SilentlyContinue
            }
        }

        # 3. Bring any offline USB storage disks back online
        try {
            Get-Disk -ErrorAction SilentlyContinue |
                Where-Object { $_.Bustype -eq 'USB' } |
                ForEach-Object { Set-Disk -Number $_.Number -IsOffline $false -ErrorAction SilentlyContinue }
        } catch {}

        # 4. Trigger Plug-and-Play device rescan
        try {
            & pnputil /scan-devices | Out-Null
        } catch {}

        Output-JsonResult -Success $true -Message "Blokir penyimpanan USB berhasil dibuka. Flashdisk dan Harddisk Eksternal kini dapat digunakan kembali dengan normal." -Data @{
            action                  = "unblock"
            status                  = "unblocked"
            usbstor_start           = 3
            mouse_keyboard_allowed  = $true
            removable_storage_deny  = $false
        } -ExitCode 0
    } else {
        # CASE: BLOCK USB STORAGE (Default)
        # 1. Disable USBSTOR Service (Start = 4, Disabled)
        Set-ItemProperty -Path $usbStorKey -Name "Start" -Value 4 -Type DWord -Force

        # 2. Enforce Removable Storage Devices Group Policy in Registry
        if (-not (Test-Path $removablePolicy)) {
            New-Item -Path $removablePolicy -Force | Out-Null
        }
        Set-ItemProperty -Path $removablePolicy -Name "Deny_All" -Value 1 -Type DWord -Force

        if (-not (Test-Path $diskClassKey)) {
            New-Item -Path $diskClassKey -Force | Out-Null
        }
        Set-ItemProperty -Path $diskClassKey -Name "Deny_All" -Value 1 -Type DWord -Force
        Set-ItemProperty -Path $diskClassKey -Name "Deny_Write" -Value 1 -Type DWord -Force
        Set-ItemProperty -Path $diskClassKey -Name "Deny_Read" -Value 1 -Type DWord -Force

        # 3. Safely disconnect / set offline any currently connected USB storage drives
        try {
            Get-Disk -ErrorAction SilentlyContinue |
                Where-Object { $_.Bustype -eq 'USB' } |
                ForEach-Object { Set-Disk -Number $_.Number -IsOffline $true -ErrorAction SilentlyContinue }
        } catch {}

        # 4. Ensure HID (Mouse, Keyboard) service remains healthy and enabled
        $hidKey = "HKLM:\SYSTEM\CurrentControlSet\Services\HidUsb"
        if (Test-Path $hidKey) {
            $hidStart = (Get-ItemProperty -Path $hidKey -Name "Start" -ErrorAction SilentlyContinue).Start
            if ($hidStart -eq 4) {
                Set-ItemProperty -Path $hidKey -Name "Start" -Value 3 -Type DWord -Force
            }
        }

        Output-JsonResult -Success $true -Message "Penyimpanan USB (Flashdisk / Harddisk Eksternal) berhasil diblokir. Perangkat USB non-penyimpanan (Mouse, Keyboard, Printer) tetap berfungsi normal." -Data @{
            action                  = "block"
            status                  = "blocked"
            usbstor_start           = 4
            mouse_keyboard_allowed  = $true
            removable_storage_deny  = $true
        } -ExitCode 0
    }
} catch {
    Output-JsonResult -Success $false -Message $_.Exception.Message -ExitCode 1
}

