<?php

/** @noinspection PhpUnused */

declare(strict_types=1);

trait AWTNG_Device
{
    ########## Public

    public function UpdateStatus(): void
    {
        $this->SetTimerInterval('UpdateStatus', $this->ReadPropertyInteger('StatusInterval') * 1000);

        $device = json_decode($this->GetDevice(), true);
        if (!is_array($device) || !array_key_exists('version', $device)) {
            return;
        }

        if (array_key_exists('matrixPower', $device)) {
            $this->SetValue('Power', (bool) $device['matrixPower']);
        }
        if (array_key_exists('brightness', $device)) {
            //Actual brightness, after auto-brightness
            $this->SetValue('Brightness', (int) $device['brightness']);
        }

        //Optional values, the keys are only sent when the hardware is there
        if (array_key_exists('batteryPercent', $device)) {
            $this->MaintainSensorVariable('Battery', 'Batterie', VARIABLETYPE_INTEGER, ' %', 0, 50, 'battery-half');
            $this->SetValue('Battery', (int) $device['batteryPercent']);
        }
        if (array_key_exists('temperature', $device)) {
            $this->MaintainSensorVariable('Temperature', 'Temperatur', VARIABLETYPE_FLOAT, ' °C', 1, 60, 'temperature-half');
            $this->SetValue('Temperature', (float) $device['temperature']);
        }
        if (array_key_exists('humidity', $device)) {
            $this->MaintainSensorVariable('Humidity', 'Luftfeuchtigkeit', VARIABLETYPE_FLOAT, ' %', 1, 70, 'droplet');
            $this->SetValue('Humidity', (float) $device['humidity']);
        }
        if (array_key_exists('lightLevel', $device)) {
            $this->MaintainSensorVariable('LightLevel', 'Umgebungslicht', VARIABLETYPE_FLOAT, ' %', 1, 80, 'sun');
            $this->SetValue('LightLevel', (float) $device['lightLevel']);
        }
        if (array_key_exists('wifiRssi', $device)) {
            $this->MaintainSensorVariable('WifiSignal', 'WLAN-Signal', VARIABLETYPE_INTEGER, ' dBm', 0, 90, 'wifi');
            $this->SetValue('WifiSignal', (int) $device['wifiRssi']);
        }
        $this->MaintainSensorVariable('Firmware', 'Firmware', VARIABLETYPE_STRING, '', 0, 100, 'microchip');
        $this->SetValue('Firmware', (string) $device['version']);

        //Auto brightness is a setting, not part of the device state
        $settings = json_decode($this->GetSettings(), true);
        if (is_array($settings) && array_key_exists('autoBrightness', $settings)) {
            $this->SetValue('AutoBrightness', (bool) $settings['autoBrightness']);
        }

        //Pushed apps live in memory only, a restart of the device (uptime went down) removes them
        $uptime = (int) ($device['uptimeSeconds'] ?? 0);
        $lastUptime = (int) $this->GetBuffer('LastUptime');
        $this->SetBuffer('LastUptime', (string) $uptime);
        $restarted = $lastUptime > 0 && $uptime < $lastUptime;
        if ($restarted || $this->GetBuffer('SyncPending') == '1') {
            $this->SendDebug(__FUNCTION__, $restarted ? 'Gerät wurde neu gestartet, Konfiguration wird gesendet' : 'Konfiguration wird gesendet', 0);
            $this->SetBuffer('SyncPending', '0');
            $this->SyncDevice();
        }
    }

    public function StartAutomaticDeactivation(): void
    {
        $this->SetPower(false);
        $this->SetAutomaticDeactivationTimer();
    }

    public function StopAutomaticDeactivation(): void
    {
        $this->SetPower(true);
        $this->SetAutomaticDeactivationTimer();
    }

    ########## Private

    /**
     * Sends the whole configuration of the instance to the device.
     */
    private function SyncDevice(): void
    {
        $this->TransferSettings();
        $this->TransferBuiltInApps();
        $this->RemoveObsoletePushedApps();
        $this->RestorePushedApps();
    }

    /**
     * Creates the variable on first use. MaintainVariable only updates the presentation of an existing variable if it differs.
     */
    private function MaintainSensorVariable(string $Ident, string $Name, int $Type, string $Suffix, int $Digits, int $Position, string $Icon): void
    {
        $presentation = [
            'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'ICON'         => $Icon
        ];
        if ($Suffix != '') {
            $presentation['SUFFIX'] = $Suffix;
        }
        if ($Type == VARIABLETYPE_FLOAT) {
            $presentation['DIGITS'] = $Digits;
        }
        $this->MaintainVariable($Ident, $Name, $Type, $presentation, $Position, true);
    }

    private function SetAutomaticDeactivationTimer(): void
    {
        $use = $this->ReadPropertyBoolean('UseAutomaticDeactivation');
        $this->SetTimerInterval('StartAutomaticDeactivation', $use ? $this->GetMillisecondsUntil('AutomaticDeactivationStartTime') : 0);
        $this->SetTimerInterval('StopAutomaticDeactivation', $use ? $this->GetMillisecondsUntil('AutomaticDeactivationEndTime') : 0);
    }

    private function SetAutomaticRebootTimer(): void
    {
        $use = $this->ReadPropertyBoolean('UseAutomaticReboot');
        $this->SetTimerInterval('AutomaticReboot', $use ? $this->GetMillisecondsUntil('RebootTime') : 0);
    }

    /**
     * Milliseconds until the next occurrence of the time stored in a SelectTime property.
     */
    private function GetMillisecondsUntil(string $TimePropertyName): int
    {
        $time = json_decode($this->ReadPropertyString($TimePropertyName), true);
        if (!is_array($time)) {
            return 0;
        }
        $now = time();
        $timestamp = mktime((int) ($time['hour'] ?? 0), (int) ($time['minute'] ?? 0), (int) ($time['second'] ?? 0));
        if ($timestamp <= $now) {
            $timestamp = strtotime('+1 day', $timestamp);
        }
        return ($timestamp - $now) * 1000;
    }
}
