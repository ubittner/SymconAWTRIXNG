<?php

declare(strict_types=1);

trait AWTNG_Settings
{
    ########## Private

    /**
     * Sends the settings of the configuration page to the device, in one PATCH.
     * AWTRIX NG applies a PATCH completely or not at all.
     */
    private function TransferSettings(): void
    {
        if (!$this->ReadPropertyBoolean('ManageSettings')) {
            return;
        }
        $settings = [
            'appDurationMs'        => max(0, $this->ReadPropertyInteger('AppDuration')) * 1000,
            'autoTransition'       => $this->ReadPropertyBoolean('AutoTransition'),
            'transitionEffect'     => $this->ReadPropertyString('TransitionEffect'),
            'transitionDurationMs' => max(0, $this->ReadPropertyInteger('TransitionDuration')),
            'timeMode'             => max(0, min(6, $this->ReadPropertyInteger('TimeMode'))),
            'textColor'            => $this->ColorToHex($this->ReadPropertyInteger('TextColor')),
            'uppercase'            => $this->ReadPropertyBoolean('Uppercase')
        ];
        $this->PatchSettings(json_encode($settings));
    }

    /**
     * Switches the built-in apps on or off. In AWTRIX NG no reboot is required.
     * An app whose sensor is missing (e.g. Humidity) simply does not appear.
     */
    private function TransferBuiltInApps(): void
    {
        if (!$this->ReadPropertyBoolean('ManageBuiltInApps')) {
            return;
        }
        $apps = [
            'Time'        => 'UseBuiltInAppTime',
            'Date'        => 'UseBuiltInAppDate',
            'Temperature' => 'UseBuiltInAppTemperature',
            'Humidity'    => 'UseBuiltInAppHumidity',
            'Battery'     => 'UseBuiltInAppBattery'
        ];
        foreach ($apps as $app => $property) {
            $this->EnableApp($app, $this->ReadPropertyBoolean($property));
        }
    }

    private function ColorToHex(int $Color): string
    {
        if ($Color < 0) {
            $Color = 0xFFFFFF;
        }
        return sprintf('#%06X', $Color & 0xFFFFFF);
    }
}
