<?php

/** @noinspection PhpUnused */

declare(strict_types=1);

trait AWTNG_Form
{
    ########## Public

    /**
     * Uses form.json and adds the module info at the top of the info panel.
     * The values are read when the configuration page is opened, so the kernel is ready.
     */
    public function GetConfigurationForm(): string
    {
        $form = json_decode((string) file_get_contents(__DIR__ . '/../form.json'), true);
        if (!is_array($form) || !isset($form['elements'][0]['items'])) {
            return (string) json_encode($form);
        }
        $library = IPS_GetLibrary(self::LIBRARY_GUID);
        $module = IPS_GetModule(self::MODULE_GUID);
        $info = [
            ['type' => 'Label', 'caption' => "ID:\t\t\t" . $this->InstanceID],
            ['type' => 'Label', 'caption' => "Modul:\t\t" . $module['ModuleName']],
            ['type' => 'Label', 'caption' => "Präfix:\t\t" . $module['Prefix']],
            ['type' => 'Label', 'caption' => "Version:\t\t" . $library['Version'] . '-' . $library['Build'] . ', ' . date('d.m.Y', $library['Date'])],
            ['type' => 'Label', 'caption' => "Entwickler:\t" . $library['Author']],
            ['type' => 'Label', 'caption' => ' ']
        ];
        array_splice($form['elements'][0]['items'], 0, 0, $info);
        return (string) json_encode($form);
    }

    /**
     * Reads all apps from the device and shows them in the list on the configuration page.
     */
    public function ShowApps(): void
    {
        $values = [];
        $apps = json_decode($this->GetApps(), true);
        if (is_array($apps)) {
            foreach ($apps as $app) {
                if (!is_array($app)) {
                    continue;
                }
                $values[] = [
                    'Slot'    => $app['slot'] ?? '',
                    'Name'    => $app['name'] ?? '',
                    'Origin'  => $app['origin'] ?? '',
                    'Enabled' => ($app['enabled'] ?? false) ? 'ja' : 'nein',
                    'InLoop'  => ($app['inLoop'] ?? false) ? 'ja' : 'nein'
                ];
            }
        }
        $this->UpdateFormField('ActualApps', 'visible', true);
        $this->UpdateFormField('ActualApps', 'rowCount', max(1, count($values)));
        $this->UpdateFormField('ActualApps', 'values', json_encode($values));
    }

    public function SendTestNotification(): void
    {
        $result = $this->SendNotification(json_encode(['text' => 'Symcon', 'textColor' => '#00FF00', 'durationMs' => 5000]));
        echo $result ? 'Benachrichtigung wurde gesendet.' : 'Benachrichtigung konnte nicht gesendet werden, siehe Meldungen/Debug.';
    }
}
