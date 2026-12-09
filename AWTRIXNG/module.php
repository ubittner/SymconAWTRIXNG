<?php

/** @noinspection PhpUnused */

declare(strict_types=1);

include_once __DIR__ . '/helper/autoload.php';

class AWTRIXNG extends IPSModuleStrict
{
    //Helper
    use AWTNG_API;
    use AWTNG_Device;
    use AWTNG_Settings;
    use AWTNG_Triggers;
    use AWTNG_Form;

    //GUIDs from library.json and module.json, used for the info on the configuration page
    private const LIBRARY_GUID = '{0E7AD3F2-36AA-48E9-880C-F528CA1A4937}';
    private const MODULE_GUID = '{5106FABD-A07F-44A3-BB16-B74DFD6393C6}';

    //Instance status
    private const STATUS_ACTIVE = 102;
    private const STATUS_INACTIVE = 104;
    private const STATUS_UNREACHABLE = 201;
    private const STATUS_UNAUTHORIZED = 202;

    public function Create(): void
    {
        //Never delete this line!
        parent::Create();

        ########## Properties

        //Info
        $this->RegisterPropertyString('Note', '');

        //Device
        $this->RegisterPropertyString('DeviceIP', '');
        $this->RegisterPropertyInteger('Port', 80);
        $this->RegisterPropertyString('UserName', '');
        $this->RegisterPropertyString('Password', '');
        $this->RegisterPropertyInteger('Timeout', 5000);
        $this->RegisterPropertyInteger('StatusInterval', 60);
        $this->RegisterPropertyBoolean('UseAutomaticReboot', false);
        $this->RegisterPropertyString('RebootTime', '{"hour":3,"minute":0,"second":0}');

        //Settings
        $this->RegisterPropertyBoolean('ManageSettings', false);
        $this->RegisterPropertyInteger('AppDuration', 7);
        $this->RegisterPropertyBoolean('AutoTransition', true);
        $this->RegisterPropertyString('TransitionEffect', 'Rain');
        $this->RegisterPropertyInteger('TransitionDuration', 1000);
        $this->RegisterPropertyInteger('TimeMode', 1);
        $this->RegisterPropertyInteger('TextColor', 0xFFFFFF);
        $this->RegisterPropertyBoolean('Uppercase', true);

        //Built-in apps
        $this->RegisterPropertyBoolean('ManageBuiltInApps', false);
        $this->RegisterPropertyBoolean('UseBuiltInAppTime', true);
        $this->RegisterPropertyBoolean('UseBuiltInAppDate', true);
        $this->RegisterPropertyBoolean('UseBuiltInAppTemperature', true);
        $this->RegisterPropertyBoolean('UseBuiltInAppHumidity', true);
        $this->RegisterPropertyBoolean('UseBuiltInAppBattery', true);

        //Pushed apps
        $this->RegisterPropertyString('PushedApps', '[]');
        $this->RegisterPropertyInteger('PushedAppsUpdateInterval', 60);

        //Notifications
        $this->RegisterPropertyString('Notifications', '[]');

        //Automatic deactivation
        $this->RegisterPropertyBoolean('UseAutomaticDeactivation', false);
        $this->RegisterPropertyString('AutomaticDeactivationStartTime', '{"hour":22,"minute":0,"second":0}');
        $this->RegisterPropertyString('AutomaticDeactivationEndTime', '{"hour":6,"minute":0,"second":0}');

        ########## Attributes

        //Names of the pushed apps sent by this instance, used to remove apps that were deleted from the list
        $this->RegisterAttributeString('PushedAppNames', '[]');

        ########## Variables

        $this->RegisterVariableBoolean('Power', 'Anzeige', [
            'PRESENTATION' => VARIABLE_PRESENTATION_SWITCH,
            'ICON_TRUE'    => 'power-off',
            'USAGE_TYPE'   => 0
        ], 10);
        $this->EnableAction('Power');

        $this->RegisterVariableInteger('Brightness', 'Helligkeit', [
            'PRESENTATION' => VARIABLE_PRESENTATION_SLIDER,
            'MIN'          => 0,
            'MAX'          => 255,
            'STEP_SIZE'    => 1,
            'PERCENTAGE'   => true,
            'ICON'         => 'brightness',
            'USAGE_TYPE'   => 2
        ], 20);
        $this->EnableAction('Brightness');

        $this->RegisterVariableBoolean('AutoBrightness', 'Automatische Helligkeit', [
            'PRESENTATION' => VARIABLE_PRESENTATION_SWITCH,
            'ICON_TRUE'    => 'wand-magic-sparkles',
            'USAGE_TYPE'   => 0
        ], 30);
        $this->EnableAction('AutoBrightness');

        //No longer used, removed from existing instances
        $this->UnregisterVariable('CurrentApp');

        ########## Timers

        //The instance id is known here, so no lookup of the own module is needed during Create()
        $this->RegisterTimer('UpdateStatus', 0, 'AWTNG_UpdateStatus(' . $this->InstanceID . ');');
        $this->RegisterTimer('UpdatePushedApps', 0, 'AWTNG_UpdatePushedApps(' . $this->InstanceID . ');');
        $this->RegisterTimer('AutomaticReboot', 0, 'AWTNG_RebootDevice(' . $this->InstanceID . ');');
        $this->RegisterTimer('StartAutomaticDeactivation', 0, 'AWTNG_StartAutomaticDeactivation(' . $this->InstanceID . ');');
        $this->RegisterTimer('StopAutomaticDeactivation', 0, 'AWTNG_StopAutomaticDeactivation(' . $this->InstanceID . ');');
    }

    public function Destroy(): void
    {
        //Never delete this line!
        parent::Destroy();
    }

    public function ApplyChanges(): void
    {
        //Wait until Symcon is started
        $this->RegisterMessage(0, IPS_KERNELSTARTED);

        //Never delete this line!
        parent::ApplyChanges();

        //Cross-instance work (references, messages, device requests) only when the kernel is ready
        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }

        $this->RegisterTriggerReferences();

        //Timers that do not depend on the device
        $this->SetAutomaticRebootTimer();
        $this->SetAutomaticDeactivationTimer();

        if (trim($this->ReadPropertyString('DeviceIP')) == '') {
            $this->SetTimerInterval('UpdateStatus', 0);
            $this->SetTimerInterval('UpdatePushedApps', 0);
            $this->SetStatus(self::STATUS_INACTIVE);
            return;
        }
        $this->SetSummary(trim($this->ReadPropertyString('DeviceIP')));

        //Device: the configuration is sent with the next successful status update.
        //If the device is not reachable now, this happens as soon as it answers again.
        $this->SetBuffer('SyncPending', '1');
        $this->UpdateStatus();
    }

    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        $this->SendDebug(__FUNCTION__, $TimeStamp . ', SenderID: ' . $SenderID . ', Message: ' . $Message . ', Data: ' . json_encode($Data), 0);
        switch ($Message) {
            case IPS_KERNELSTARTED:
                $this->ApplyChanges();
                break;

            case VM_UPDATE:
                //$Data[0] = actual value
                //$Data[1] = value changed
                //$Data[2] = last value
                $this->HandleTrigger($SenderID, (bool) $Data[1]);
                break;

        }
    }

    public function RequestAction(string $Ident, mixed $Value): void
    {
        switch ($Ident) {
            case 'Power':
                if ($this->SetPower((bool) $Value)) {
                    $this->SetValue($Ident, (bool) $Value);
                }
                break;

            case 'Brightness':
                if ($this->SetBrightness((int) $Value)) {
                    $this->SetValue($Ident, (int) $Value);
                    $this->SetValue('AutoBrightness', false);
                }
                break;

            case 'AutoBrightness':
                if ($this->SetAutoBrightness((bool) $Value)) {
                    $this->SetValue($Ident, (bool) $Value);
                }
                break;

            default:
                throw new Exception('Invalid Ident: ' . $Ident);
        }
    }
}
