<?php

namespace Tests\Unit;

use App\Models\DelaySetting;
use App\Services\AuditLogService;
use App\Services\EtaService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Tests\TestCase;

class EtaServiceTest extends TestCase
{
    protected EtaService $etaService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->etaService = new EtaService(
            new NotificationService(),
            new AuditLogService()
        );
    }

    public function test_on_schedule_returns_no_delay(): void
    {
        $expected = Carbon::parse('2026-12-01 12:00:00');
        $estimated = Carbon::parse('2026-12-01 11:30:00');
        $setting = new DelaySetting(['grace_minutes' => 0, 'low_max_hours' => 6, 'medium_max_hours' => 24, 'auto_flag_delay' => true]);

        $result = $this->etaService->calculateDelay($expected, $estimated, $setting);

        $this->assertFalse($result['is_delayed']);
        $this->assertSame(0, $result['delay_minutes']);
        $this->assertSame('NONE', $result['delay_severity']);
    }

    public function test_grace_window_prevents_delay_flag(): void
    {
        $expected = Carbon::parse('2026-12-01 12:00:00');
        $estimated = Carbon::parse('2026-12-01 12:25:00');
        $setting = new DelaySetting(['grace_minutes' => 30, 'low_max_hours' => 6, 'medium_max_hours' => 24, 'auto_flag_delay' => true]);

        $result = $this->etaService->calculateDelay($expected, $estimated, $setting);

        $this->assertFalse($result['is_delayed']);
        $this->assertSame(25, $result['delay_minutes']);
        $this->assertSame('NONE', $result['delay_severity']);
    }

    public function test_severity_tiers_low_medium_high_use_configurable_thresholds(): void
    {
        $expected = Carbon::parse('2026-12-01 12:00:00');
        $setting = new DelaySetting(['grace_minutes' => 0, 'low_max_hours' => 6, 'medium_max_hours' => 24, 'auto_flag_delay' => true]);

        $low = $this->etaService->calculateDelay($expected, $expected->copy()->addHours(4), $setting);
        $this->assertTrue($low['is_delayed']);
        $this->assertSame('LOW', $low['delay_severity']);
        $this->assertSame(240, $low['delay_minutes']);

        $medium = $this->etaService->calculateDelay($expected, $expected->copy()->addHours(12), $setting);
        $this->assertTrue($medium['is_delayed']);
        $this->assertSame('MEDIUM', $medium['delay_severity']);

        $high = $this->etaService->calculateDelay($expected, $expected->copy()->addHours(30), $setting);
        $this->assertTrue($high['is_delayed']);
        $this->assertSame('HIGH', $high['delay_severity']);

        // Custom thresholds change classification deterministically
        $strictSetting = new DelaySetting(['grace_minutes' => 0, 'low_max_hours' => 2, 'medium_max_hours' => 8, 'auto_flag_delay' => true]);
        $reclassified = $this->etaService->calculateDelay($expected, $expected->copy()->addHours(10), $strictSetting);
        $this->assertSame('HIGH', $reclassified['delay_severity']);
        $this->assertSame(8.0, $reclassified['threshold_snapshot']['medium_max_hours']);
    }

    public function test_missing_eta_returns_non_delayed_pending_state(): void
    {
        $expected = Carbon::parse('2026-12-01 12:00:00');
        $setting = new DelaySetting(['grace_minutes' => 0, 'low_max_hours' => 6, 'medium_max_hours' => 24, 'auto_flag_delay' => true]);

        $result = $this->etaService->calculateDelay($expected, null, $setting);

        $this->assertFalse($result['is_delayed']);
        $this->assertSame('NONE', $result['delay_severity']);
    }
}
