<?php

/** @noinspection PhpUnused */

declare(strict_types=1);

/**
 * Pushed apps and notifications, filled in on the configuration page. The module builds the payload.
 *
 * Every entry shows the content of a variable: a string variable as scrolling text,
 * any other variable as its value with unit. The optional text field is put in front.
 * Pushed apps are sent when their variable changes, cyclically, on ApplyChanges and after a restart of the device.
 * If a condition is set and not met, or the text is empty, the app is removed from the device until it is shown again.
 * Notifications are sent when their trigger variable meets the conditions.
 */
trait AWTNG_Triggers
{
    ########## Public

    /**
     * Sends all pushed apps with "cyclic", called by the timer.
     */
    public function UpdatePushedApps(): void
    {
        $this->SetTimerInterval('UpdatePushedApps', $this->ReadPropertyInteger('PushedAppsUpdateInterval') * 1000);
        foreach ($this->GetListEntries('PushedApps') as $app) {
            if ($app['Use'] && $app['UseUpdate']) {
                $this->UpdatePushedApp($app);
            }
        }
    }

    ########## Private

    /**
     * Sends all active pushed apps again, after ApplyChanges or a restart of the device.
     */
    private function RestorePushedApps(): void
    {
        $this->SetBuffer('VisibleApps', '[]');
        foreach ($this->GetListEntries('PushedApps') as $app) {
            if ($app['Use']) {
                $this->UpdatePushedApp($app);
            }
        }
        $this->SetTimerInterval('UpdatePushedApps', $this->ReadPropertyInteger('PushedAppsUpdateInterval') * 1000);
    }

    private function UpdatePushedApp(array $App): void
    {
        $name = $App['AppName'];
        if (!$this->IsValidAppName($name)) {
            return;
        }
        $visible = json_decode($this->GetBuffer('VisibleApps'), true);
        if (!is_array($visible)) {
            $visible = [];
        }
        $text = $this->BuildText($App, 0);
        if ($text === null) {
            return;
        }
        $hide = '';
        if (!$this->IsConditionMet($App['Condition'])) {
            $hide = 'Bedingung nicht erfüllt';
        } elseif (trim($text) == '') {
            $hide = 'kein Text';
        }
        if ($hide != '') {
            $this->SendDebug(__FUNCTION__, $name . ': ' . $hide . ', App wird ausgeblendet', 0);
            if (in_array($name, $visible)) {
                $this->DeleteApp($name);
                $visible = array_values(array_diff($visible, [$name]));
                $this->SetBuffer('VisibleApps', json_encode($visible));
            }
            return;
        }
        if ($this->PushApp($name, $this->BuildPayload($App, false, $text)) && !in_array($name, $visible)) {
            $visible[] = $name;
            $this->SetBuffer('VisibleApps', json_encode($visible));
        }
    }

    private function RegisterTriggerReferences(): void
    {
        //Delete all references and update messages
        foreach ($this->GetReferenceList() as $referenceID) {
            $this->UnregisterReference($referenceID);
        }
        foreach ($this->GetMessageList() as $senderID => $messages) {
            foreach ($messages as $message) {
                if ($message == VM_UPDATE) {
                    $this->UnregisterMessage($senderID, VM_UPDATE);
                }
            }
        }

        //Pushed apps: the variable shown and the variables of the condition
        foreach ($this->GetListEntries('PushedApps') as $app) {
            if (!$app['Use']) {
                continue;
            }
            if ($this->VariableExists($app['VariableID'])) {
                $this->RegisterReference($app['VariableID']);
                if ($app['SendOnChange']) {
                    $this->RegisterMessage($app['VariableID'], VM_UPDATE);
                }
            }
            foreach ($this->GetConditionVariableIDs($app['Condition']) as $id) {
                if ($this->VariableExists($id)) {
                    $this->RegisterReference($id);
                    $this->RegisterMessage($id, VM_UPDATE);
                }
            }
        }

        //Notifications: the trigger variable, the variables of the further conditions and the variable shown
        foreach ($this->GetListEntries('Notifications') as $notification) {
            if (!$notification['Use']) {
                continue;
            }
            $triggerID = $this->GetTriggerVariableID($notification);
            if ($this->VariableExists($triggerID)) {
                $this->RegisterReference($triggerID);
                $this->RegisterMessage($triggerID, VM_UPDATE);
            }
            foreach (array_merge($this->GetConditionVariableIDs($notification['SecondaryCondition']), [$notification['VariableID']]) as $id) {
                if ($this->VariableExists($id)) {
                    $this->RegisterReference($id);
                }
            }
        }
    }

    private function HandleTrigger(int $SenderID, bool $ValueChanged): void
    {
        $this->SendDebug(__FUNCTION__, 'Variable ' . $SenderID . ($ValueChanged ? ' hat sich geändert' : ' wurde aktualisiert'), 0);

        //Pushed apps are only sent again when a value really changed
        if ($ValueChanged) {
            foreach ($this->GetListEntries('PushedApps') as $app) {
                if (!$app['Use']) {
                    continue;
                }
                $shownVariable = $app['SendOnChange'] && $app['VariableID'] == $SenderID;
                $conditionVariable = in_array($SenderID, $this->GetConditionVariableIDs($app['Condition']));
                if ($shownVariable || $conditionVariable) {
                    $this->UpdatePushedApp($app);
                }
            }
        }

        foreach ($this->GetListEntries('Notifications') as $notification) {
            if (!$notification['Use'] || $this->GetTriggerVariableID($notification) != $SenderID) {
                continue;
            }
            if (!$notification['UseMultipleAlerts'] && !$ValueChanged) {
                $this->SendDebug(__FUNCTION__, $notification['Designation'] . ': Abbruch, Mehrfachauslösung ist nicht aktiviert', 0);
                continue;
            }
            if (!$this->IsConditionMet($notification['PrimaryCondition']) || !$this->IsConditionMet($notification['SecondaryCondition'])) {
                $this->SendDebug(__FUNCTION__, $notification['Designation'] . ': Abbruch, Bedingungen nicht erfüllt', 0);
                continue;
            }
            $text = $this->BuildText($notification, $SenderID);
            if ($text === null || trim($text) == '') {
                $this->SendDebug(__FUNCTION__, $notification['Designation'] . ': Abbruch, kein Text', 0);
                continue;
            }
            //The device queues notifications, so the pre-alert is shown first and the notification right after it
            if ($notification['UsePreAlert'] && trim($notification['PreAlertText']) != '') {
                $this->SendNotification($this->BuildPreAlertPayload($notification));
                //The sound belongs to the pre-alert, otherwise it would play twice
                $notification['Sound'] = '';
            }
            $this->SendNotification($this->BuildPayload($notification, true, $text));
        }
    }

    /**
     * Builds the payload of the pre-alert of a notification, e.g. a blinking red ALARM for 5 seconds.
     */
    private function BuildPreAlertPayload(array $Entry): string
    {
        $payload = [
            'text'       => trim($Entry['PreAlertText']),
            'textColor'  => $this->ColorToHex($Entry['PreAlertColor']),
            'durationMs' => max(1, $Entry['PreAlertDuration']) * 1000
        ];
        if ($Entry['Icon'] != '') {
            $payload['icon'] = $Entry['Icon'];
        }
        if ($Entry['PreAlertEffectDuration'] > 0) {
            if ($Entry['PreAlertEffect'] == 'blink') {
                $payload['textBlinkMs'] = $Entry['PreAlertEffectDuration'];
            } elseif ($Entry['PreAlertEffect'] == 'fade') {
                $payload['textFadeMs'] = $Entry['PreAlertEffectDuration'];
            }
        }
        if ($Entry['Wakeup']) {
            $payload['wakeup'] = true;
        }
        $sound = $this->BuildSound($Entry['Sound']);
        if ($sound !== null) {
            $payload['sound'] = $sound;
        }
        return json_encode($payload);
    }

    /**
     * RTTTL looks like "name:d=4,o=5,b=120:c,e,g", anything else is the name of a stored melody or MP3.
     */
    private function BuildSound(string $Sound): string|array|null
    {
        $sound = trim($Sound);
        if ($sound == '') {
            return null;
        }
        return preg_match('/^[^:]*:[^:]*=[^:]*:/', $sound) ? ['rtttl' => $sound] : $sound;
    }

    /**
     * Builds the text of a list entry from its variable. Returns null if the variable does not exist.
     *
     * A string variable is shown as it is (scrolling text), any other variable as its value with unit.
     * For notifications without a variable, the trigger variable is used.
     */
    private function BuildText(array $Entry, int $TriggerID): ?string
    {
        $label = $Entry['AppName'] != '' ? $Entry['AppName'] : $Entry['Designation'];
        $variableID = $Entry['VariableID'] > 1 ? $Entry['VariableID'] : $TriggerID;
        if (!$this->VariableExists($variableID)) {
            $this->SendDebug(__FUNCTION__, $label . ': keine gültige Variable ausgewählt', 0);
            return null;
        }
        $raw = GetValue($variableID);
        $value = is_string($raw) ? $raw : $this->FormatVariableValue($variableID, $Entry['Unit'], $Entry['Digits']);
        if (trim($value) == '') {
            //An empty variable means there is nothing to show, even with a text in front
            return '';
        }
        $text = $Entry['Text'];
        return ($text == '' || str_ends_with($text, ' ')) ? $text . $value : $text . ' ' . $value;
    }

    /**
     * Builds the JSON payload of a list entry with the given text.
     */
    private function BuildPayload(array $Entry, bool $Notification, string $Text): string
    {
        $payload = ['text' => $Text];
        if ($Entry['Icon'] != '') {
            $payload['icon'] = $Entry['Icon'];
        }
        //Always sent, entries from older versions without a color (-1) are shown in white
        $payload['textColor'] = $this->ColorToHex($Entry['TextColor']);
        //Fade wins over blink on the device, so only one of them is sent
        if ($Entry['TextEffectDuration'] > 0) {
            if ($Entry['TextEffect'] == 'blink') {
                $payload['textBlinkMs'] = $Entry['TextEffectDuration'];
            } elseif ($Entry['TextEffect'] == 'fade') {
                $payload['textFadeMs'] = $Entry['TextEffectDuration'];
            }
        }
        if ($Entry['Repeat'] > 0) {
            $payload['repeat'] = $Entry['Repeat'];
        }
        if ($Entry['Duration'] > 0) {
            $payload['durationMs'] = $Entry['Duration'] * 1000;
        }
        if ($Entry['ScrollSpeed'] > 0) {
            $payload['scroll'] = ['speed' => $Entry['ScrollSpeed']];
        }
        if ($Notification) {
            if ($Entry['Hold']) {
                $payload['hold'] = true;
            }
            if ($Entry['Wakeup']) {
                $payload['wakeup'] = true;
            }
            $sound = $this->BuildSound($Entry['Sound']);
            if ($sound !== null) {
                $payload['sound'] = $sound;
            }
        } elseif ($Entry['Lifetime'] > 0) {
            $payload['lifetimeMs'] = $Entry['Lifetime'] * 60000;
            $payload['lifetimeExpiry'] = $Entry['LifetimeExpiry'] == 'mark' ? 'mark' : 'remove';
        }
        if (trim($Entry['ExtraPayload']) != '') {
            $extra = json_decode($Entry['ExtraPayload'], true);
            if (is_array($extra)) {
                $payload = array_replace_recursive($payload, $extra);
            } else {
                $this->LogMessage('Zusätzliche Felder von "' . ($Entry['AppName'] != '' ? $Entry['AppName'] : $Entry['Designation']) . '" sind kein gültiges JSON-Objekt und werden ignoriert', KL_WARNING);
            }
        }
        return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Without a unit the value is formatted by its presentation (e.g. "1.234 W"),
     * with a unit the raw value is rounded to the digits and the unit appended.
     */
    private function FormatVariableValue(int $VariableID, string $Unit, int $Digits): string
    {
        $value = GetValue($VariableID);
        if ($Unit == '' || is_bool($value) || is_string($value)) {
            return GetValueFormatted($VariableID);
        }
        $number = number_format((float) $value, max(0, $Digits), ',', '');
        $glue = preg_match('/^[\s%°]/u', $Unit) ? '' : ' ';
        return $number . $glue . $Unit;
    }

    /**
     * Deletes pushed apps on the device that were removed from the list or deactivated.
     */
    private function RemoveObsoletePushedApps(): void
    {
        $current = [];
        foreach ($this->GetListEntries('PushedApps') as $app) {
            if ($app['Use'] && $app['AppName'] != '') {
                $current[] = $app['AppName'];
            }
        }
        $previous = json_decode($this->ReadAttributeString('PushedAppNames'), true);
        if (is_array($previous)) {
            foreach (array_diff($previous, $current) as $name) {
                $this->DeleteApp((string) $name);
            }
        }
        $this->WriteAttributeString('PushedAppNames', json_encode(array_values(array_unique($current))));
    }

    private function IsConditionMet(string $Condition): bool
    {
        if ($Condition == '' || $Condition == '[]') {
            return true;
        }
        return IPS_IsConditionPassing($Condition);
    }

    private function VariableExists(int $VariableID): bool
    {
        return $VariableID > 1 && @IPS_VariableExists($VariableID);
    }

    private function GetTriggerVariableID(array $Entry): int
    {
        $condition = json_decode($Entry['PrimaryCondition'], true);
        return (int) ($condition[0]['rules']['variable'][0]['variableID'] ?? 0);
    }

    private function GetConditionVariableIDs(string $Condition): array
    {
        $ids = [];
        $conditions = json_decode($Condition, true);
        if (!is_array($conditions)) {
            return $ids;
        }
        foreach ($conditions as $group) {
            foreach ($group['rules']['variable'] ?? [] as $rule) {
                if (isset($rule['variableID'])) {
                    $ids[] = (int) $rule['variableID'];
                }
            }
        }
        return $ids;
    }

    /**
     * Reads a list property and fills in missing columns with their defaults.
     */
    private function GetListEntries(string $Property): array
    {
        $defaults = [
            //Common
            'Use'                => false,
            'Designation'        => '',
            'Text'               => '',
            'VariableID'         => 0,
            'Unit'               => '',
            'Digits'             => 0,
            'Icon'               => '',
            'TextColor'          => 0xFFFFFF,
            'TextEffect'         => 'none',
            'TextEffectDuration' => 1000,
            'Repeat'             => 0,
            'Duration'           => 0,
            'ScrollSpeed'        => 0,
            'ExtraPayload'       => '',
            //Pushed apps
            'AppName'            => '',
            'SendOnChange'       => true,
            'UseUpdate'          => false,
            'Condition'          => '',
            'Lifetime'           => 0,
            'LifetimeExpiry'     => 'remove',
            //Notifications
            'PrimaryCondition'   => '',
            'UseMultipleAlerts'  => false,
            'SecondaryCondition' => '',
            'Hold'               => false,
            'Wakeup'             => false,
            'Sound'              => '',
            //Pre-alert of a notification
            'UsePreAlert'            => false,
            'PreAlertText'           => 'ALARM',
            'PreAlertColor'          => 0xFF0000,
            'PreAlertEffect'         => 'blink',
            'PreAlertEffectDuration' => 500,
            'PreAlertDuration'       => 5
        ];
        $entries = json_decode($this->ReadPropertyString($Property), true);
        if (!is_array($entries)) {
            return [];
        }
        $result = [];
        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $entry = array_merge($defaults, $entry);
            foreach (['VariableID', 'Digits', 'TextColor', 'TextEffectDuration', 'PreAlertColor', 'PreAlertEffectDuration', 'PreAlertDuration', 'Repeat', 'Duration', 'ScrollSpeed', 'Lifetime'] as $key) {
                $entry[$key] = (int) $entry[$key];
            }
            foreach (['Text', 'Unit', 'Icon', 'ExtraPayload', 'AppName', 'Condition', 'PrimaryCondition', 'SecondaryCondition', 'Sound', 'LifetimeExpiry', 'Designation', 'TextEffect', 'PreAlertText', 'PreAlertEffect'] as $key) {
                $entry[$key] = (string) $entry[$key];
            }
            $result[] = $entry;
        }
        return $result;
    }
}
