<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\SystemSetting;

class EtaService
{
    /**
     * Evaluate deterministic delay status, hours, severity, and transparent reason.
     *
     * @return array{is_delayed: bool, delay_hours: float, delay_severity: string, delay_reason: string, exceeds_group_threshold: bool}
     */
    public function evaluate(Shipment $shipment): array
    {
        $expected = $shipment->expected_arrival_at;
        $estimated = $shipment->estimated_arrival_at;

        $lowMax = (float) SystemSetting::getValue('delay_low_max_hours', 6);
        $mediumMax = (float) SystemSetting::getValue('delay_medium_max_hours', 24);
        $groupThreshold = (float) SystemSetting::getValue('delay_threshold_hours', 12);

        if (! $expected || ! $estimated || $estimated->lessThanOrEqualTo($expected)) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0.0,
                'delay_severity' => Shipment::DELAY_NONE,
                'delay_reason' => 'On schedule: estimated arrival does not exceed expected arrival.',
                'exceeds_group_threshold' => false,
            ];
        }

        $delayHours = round($expected->diffInMinutes($estimated) / 60, 2);

        if ($delayHours <= $lowMax) {
            $severity = Shipment::DELAY_LOW;
            $bandLabel = ">0-{$lowMax}h";
        } elseif ($delayHours <= $mediumMax) {
            $severity = Shipment::DELAY_MEDIUM;
            $bandLabel = ">{$lowMax}-{$mediumMax}h";
        } else {
            $severity = Shipment::DELAY_HIGH;
            $bandLabel = ">{$mediumMax}h";
        }

        $exceedsThreshold = $delayHours >= $groupThreshold;

        $reason = sprintf(
            'Estimated arrival exceeds expected arrival by %.2f hours (Severity: %s, Band: %s, Group Alert Threshold: %.0fh)',
            $delayHours,
            $severity,
            $bandLabel,
            $groupThreshold
        );

        return [
            'is_delayed' => true,
            'delay_hours' => $delayHours,
            'delay_severity' => $severity,
            'delay_reason' => $reason,
            'exceeds_group_threshold' => $exceedsThreshold,
        ];
    }

    public function recalculateAndSave(Shipment $shipment, bool $notifyOnThreshold = false): Shipment
    {
        $result = $this->evaluate($shipment);

        $shipment->fill([
            'is_delayed' => $result['is_delayed'],
            'delay_hours' => $result['delay_hours'],
            'delay_severity' => $result['delay_severity'],
            'delay_reason' => $result['delay_reason'],
        ]);
        $shipment->save();

        if ($notifyOnThreshold && $result['exceeds_group_threshold']) {
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Delay Alert: {$shipment->shipment_number}",
                'message' => $result['delay_reason'],
                'type' => Notification::TYPE_DELAY_ALERT,
            ]);
        }

        return $shipment;
    }
}
