<?php

namespace App\Http\Controllers;

use App\DTOs\DeploymentRequest;
use App\Models\Deployment;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Rules\PasswordComplexity;
use App\Services\DeploymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class PasswordManagementController extends Controller
{
    public function index(Request $request)
    {
        $recentDeployments = Deployment::where('type', 'password')
            ->with(['creator'])
            ->withCount([
                'items as total_items',
                'items as succeeded_items' => fn($q) => $q->where('status', 'succeeded'),
                'items as failed_items' => fn($q) => $q->whereIn('status', ['failed', 'offline']),
            ])
            ->orderBy('id', 'desc')
            ->paginate(10);

        $groups = DeviceGroup::withCount('devices')->get();
        $devices = Device::orderBy('hostname')->get(['id', 'hostname', 'ip_address', 'connection_status', 'mesh_device_id']);
        $totalDevices = Device::count();

        // Calculate active rooms from DHCP IP subnet 192.168.[room].x
        $rooms = Device::whereNotNull('ip_address')
            ->get()
            ->groupBy(fn($d) => $d->room_number)
            ->filter(fn($group, $key) => !empty($key))
            ->map(function ($group, $key) {
                return [
                    'number' => $key,
                    'name' => "Ruangan {$key}",
                    'count' => $group->count(),
                    'online_count' => $group->where('connection_status', 'online')->count(),
                ];
            })
            ->sortBy('number', SORT_NATURAL)
            ->values();

        return \Inertia\Inertia::render('Passwords/Index', [
            'recentDeployments' => $recentDeployments,
            'groups' => $groups,
            'devices' => $devices,
            'totalDevices' => $totalDevices,
            'rooms' => $rooms,
        ]);
    }

    public function deploy(Request $request, DeploymentService $deploymentService)
    {
        $actionType = $request->input('action_type', 'set');
        if (empty($actionType)) {
            $actionType = 'set';
        }

        $passwordRules = ['nullable', 'string', 'max:128'];
        if ($actionType === 'set') {
            $passwordRules[] = 'required';
            $passwordRules[] = new PasswordComplexity();
        }

        $request->validate([
            'action_type' => ['nullable', 'in:set,reset_default,clear'],
            'account_type' => ['required', 'in:user,administrator,custom'],
            'custom_username' => ['nullable', 'string', 'max:50'],
            'password' => $passwordRules,
            'target_type' => ['required', 'in:all,room,group,devices'],
            'target_room_number' => ['nullable'],
            'target_group_ids' => ['nullable', 'array'],
            'target_device_ids' => ['nullable', 'array'],
            'must_change_at_logon' => ['nullable'],
            'user_cannot_change_password' => ['nullable'],
            'password_never_expires' => ['nullable'],
        ]);

        $accountType = $request->input('account_type');
        $username = match ($accountType) {
            'administrator' => 'Administrator',
            'user' => 'User',
            'custom' => trim($request->input('custom_username') ?: 'User'),
        };

        $defaultPassword = config('meshcentral.default_user_password', 'mptb1234');
        $maxPasswordAgeDays = 30;

        if ($actionType === 'clear') {
            $plainPassword = '';
            $encryptedPassword = null;
            $mustChangeAtLogon = false;
            $userCannotChange = false;
            $passwordNeverExpires = true;
            $actionTitle = "Hapus Sandi Akun [{$username}] (Tanpa Sandi)";
            $flashMsg = "Pekerjaan penghapusan sandi akun '{$username}' telah dikirim ke antrean.";
        } elseif ($actionType === 'reset_default') {
            $plainPassword = $defaultPassword;
            $encryptedPassword = Crypt::encryptString($plainPassword);
            $mustChangeAtLogon = true; // User MUST change password at next logon
            $userCannotChange = false; // User must be allowed to change password
            // Administrator never expires. User expires in 30 days.
            $passwordNeverExpires = ($accountType === 'administrator');
            $actionTitle = "Reset Sandi Default [{$username}] (Wajib Ganti Saat Login - Berlaku 30 Hari)";
            $flashMsg = "Reset sandi akun '{$username}' ke default ({$defaultPassword}) berhasil dijadwalkan. Pengguna wajib mengganti sandi saat login pertama (berlaku 30 hari).";
        } else {
            $plainPassword = $request->input('password');
            $rule = new PasswordComplexity();
            $validationError = null;
            $rule->validate('password', $plainPassword, function ($message) use (&$validationError) {
                $validationError = $message;
            });

            if ($validationError) {
                return back()->withErrors(['password' => $validationError])->withInput();
            }

            $encryptedPassword = Crypt::encryptString($plainPassword);
            $mustChangeAtLogon = $request->boolean('must_change_at_logon', false);
            $userCannotChange = $mustChangeAtLogon ? false : $request->boolean('user_cannot_change_password', $accountType === 'user');

            // Administrator never expires. User expires in 30 days unless explicitly exempted.
            if ($accountType === 'administrator') {
                $passwordNeverExpires = true;
            } else {
                $passwordNeverExpires = $mustChangeAtLogon ? false : $request->boolean('password_never_expires', false);
            }

            $actionTitle = "Update Sandi Akun [{$username}]";
            $flashMsg = "Pembaruan sandi akun '{$username}' berhasil dijadwalkan ke antrean deployment.";
        }

        $roomTitle = '';
        if ($request->input('target_type') === 'room') {
            $roomNum = $request->input('target_room_number');
            $roomTitle = " (Ruangan {$roomNum})";
        }

        $title = "{$actionTitle}{$roomTitle}";

        $payload = [
            'action_type' => $actionType,
            'account_type' => $accountType,
            'username' => $username,
            'password_encrypted' => $encryptedPassword,
            'must_change_at_logon' => $mustChangeAtLogon,
            'user_cannot_change_password' => $userCannotChange,
            'password_never_expires' => $passwordNeverExpires,
            'max_password_age_days' => $maxPasswordAgeDays,
        ];

        $deployReq = new DeploymentRequest(
            type: 'password',
            title: $title,
            targetType: $request->input('target_type'),
            targetRoomNumber: $request->filled('target_room_number') ? (string) $request->input('target_room_number') : null,
            targetGroupIds: $request->input('target_group_ids', []),
            targetDeviceIds: $request->input('target_device_ids', []),
            payload: $payload,
            userId: auth()->id(),
            autoApprove: true
        );

        $deployment = $deploymentService->createAndDispatch($deployReq);

        return redirect()->route('deployments.show', $deployment->id)->with('success', $flashMsg);
    }
}

