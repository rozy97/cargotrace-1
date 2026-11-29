<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Shipment;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\EtaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService,
        protected EtaService $etaService,
    ) {}

    public function index(): View
    {
        return view('admin.settings', [
            'settings' => SystemSetting::orderBy('key')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'delay_threshold_hours' => ['required', 'numeric', 'min:1', 'max:168'],
            'delay_low_max_hours' => ['required', 'numeric', 'min:1', 'max:72'],
            'delay_medium_max_hours' => ['required', 'numeric', 'gt:delay_low_max_hours', 'max:240'],
            'group_kpi_target' => ['required', 'string', 'in:on_time_delivery_rate,avg_delay_hours,avg_exception_resolution_hours'],
        ]);

        $old = SystemSetting::pluck('value', 'key')->toArray();

        foreach ($validated as $key => $value) {
            SystemSetting::setValue($key, $value);
        }

        // Recalculate existing active shipments so threshold changes take effect live
        Shipment::where('current_status', '!=', Shipment::STATUS_DELIVERED)
            ->each(fn (Shipment $shipment) => $this->etaService->recalculateAndSave($shipment));

        $firstSetting = SystemSetting::first();
        if ($firstSetting) {
            $this->auditLogService->log('CONFIG_UPDATED', $firstSetting, $old, $validated, $request->user());
        }

        return redirect()->route('admin.settings')->with('success', 'System settings updated and active shipment ETA rules recalculated.');
    }

    public function auditLogs(): View
    {
        $logs = AuditLog::with('user')->latest()->paginate(20);

        return view('admin.audit-logs', [
            'logs' => $logs,
        ]);
    }

    public function users(): View
    {
        $users = User::withCount('shipments')->orderBy('role')->orderBy('name')->paginate(20);

        return view('admin.users', [
            'users' => $users,
            'roles' => User::ROLES,
        ]);
    }

    public function updateUserRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', 'in:admin,operator,customer'],
        ]);

        $oldRole = $user->role;
        $user->update(['role' => $validated['role']]);

        $this->auditLogService->log('USER_ROLE_UPDATED', $user, ['role' => $oldRole], ['role' => $validated['role']], $request->user());

        return redirect()->route('admin.users')->with('success', "Updated {$user->name}'s role to {$validated['role']}.");
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string', 'in:admin,operator,customer'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $user = User::create($validated);

        $this->auditLogService->log('USER_CREATED', $user, null, $user->only(['name', 'email', 'role']), $request->user());

        return redirect()->route('admin.users')->with('success', "User {$user->name} ({$user->role}) created.");
    }
}
