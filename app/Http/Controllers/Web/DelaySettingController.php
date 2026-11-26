<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateDelaySettingRequest;
use App\Models\DelaySetting;
use App\Models\Shipment;
use App\Services\AuditLogService;
use App\Services\EtaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DelaySettingController extends Controller
{
    public function __construct(
        protected EtaService $etaService,
        protected AuditLogService $auditLogService
    ) {}

    public function edit(): View
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        return view('admin.settings', [
            'setting' => DelaySetting::current(),
            'timezones' => ['UTC', 'Asia/Jakarta', 'Asia/Singapore', 'Asia/Tokyo', 'Europe/Amsterdam', 'Europe/Berlin', 'America/Los_Angeles'],
        ]);
    }

    public function update(UpdateDelaySettingRequest $request): RedirectResponse
    {
        $setting = DelaySetting::query()->first() ?? new DelaySetting();
        $old = $setting->exists ? $setting->only(['grace_minutes', 'low_max_hours', 'medium_max_hours', 'auto_flag_delay', 'default_timezone']) : null;

        $data = $request->validated();
        $data['auto_flag_delay'] = $request->boolean('auto_flag_delay');
        $data['updated_by'] = $request->user()->id;

        $setting->fill($data)->save();

        // Recalculate active shipments under updated thresholds
        Shipment::where('status', '!=', Shipment::STATUS_DELIVERED)
            ->each(fn (Shipment $shipment) => $this->etaService->recalculateForShipment($shipment, $request->user(), false));

        $this->auditLogService->log(
            $request->user(),
            'DELAY_SETTINGS_UPDATED',
            'DelaySetting',
            $setting->id,
            'Global Delay Thresholds',
            $old,
            $setting->only(['grace_minutes', 'low_max_hours', 'medium_max_hours', 'auto_flag_delay', 'default_timezone'])
        );

        return redirect()->route('admin.settings.edit')->with('success', 'Delay thresholds and system settings updated; active shipments recalculated.');
    }
}
