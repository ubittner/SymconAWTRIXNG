<?php

declare(strict_types=1);

/**
 * HTTP API of AWTRIX NG (https://blueforcer.github.io/awtrix-ng/), all routes live under /api/v1.
 * Keys are camelCase, durations are milliseconds (…Ms) and payloads are validated strictly:
 * an unknown key is answered with 422 and the name of the field.
 */
trait AWTNG_API
{
    ########## Device

    public function GetDevice(): string
    {
        return $this->SendRequest('GET', '/api/v1/device')['body'];
    }

    public function GetCapabilities(): string
    {
        return $this->SendRequest('GET', '/api/v1/capabilities')['body'];
    }

    public function GetScreen(): string
    {
        return $this->SendRequest('GET', '/api/v1/display/screen')['body'];
    }

    public function RebootDevice(): bool
    {
        $result = $this->SendRequest('POST', '/api/v1/device/reboot', '');
        $this->SetAutomaticRebootTimer();
        return $result['ok'];
    }

    ########## Display

    public function SetPower(bool $State): bool
    {
        return $this->SendRequest('PATCH', '/api/v1/display', json_encode(['power' => $State]))['ok'];
    }

    public function SetBrightness(int $Brightness): bool
    {
        $Brightness = max(0, min(255, $Brightness));
        return $this->PatchSettings(json_encode(['brightness' => $Brightness, 'autoBrightness' => false])) != '';
    }

    public function SetAutoBrightness(bool $State): bool
    {
        return $this->PatchSettings(json_encode(['autoBrightness' => $State])) != '';
    }

    public function SetOverlay(string $Overlay): bool
    {
        //drizzle, frost, rain, snow, storm, thunder, '' removes the overlay
        return $this->SendRequest('PATCH', '/api/v1/display', json_encode(['overlay' => $Overlay]))['ok'];
    }

    public function SetMoodlight(string $Payload): bool
    {
        //e.g. {"kelvin":2700,"brightness":90} or {"color":"#FF0000"}
        return $this->SendRequest('PUT', '/api/v1/display/moodlight', $Payload)['ok'];
    }

    public function DisableMoodlight(): bool
    {
        return $this->SendRequest('DELETE', '/api/v1/display/moodlight')['ok'];
    }

    ########## Settings

    public function GetSettings(): string
    {
        return $this->SendRequest('GET', '/api/v1/settings')['body'];
    }

    /**
     * Changes any subset of the settings. Returns all settings after the change, or '' on failure.
     */
    public function PatchSettings(string $Payload): string
    {
        $result = $this->SendRequest('PATCH', '/api/v1/settings', $Payload);
        return $result['ok'] ? $result['body'] : '';
    }

    ########## Apps

    public function GetApps(): string
    {
        return $this->SendRequest('GET', '/api/v1/apps')['body'];
    }

    public function SwitchToApp(string $Name, bool $Fast): bool
    {
        return $this->SendRequest('PUT', '/api/v1/apps/active', json_encode(['name' => $Name, 'fast' => $Fast]))['ok'];
    }

    public function NextApp(): bool
    {
        return $this->SendRequest('POST', '/api/v1/apps/next', '')['ok'];
    }

    public function PreviousApp(): bool
    {
        return $this->SendRequest('POST', '/api/v1/apps/previous', '')['ok'];
    }

    public function EnableApp(string $Name, bool $State): bool
    {
        if (!$this->IsValidAppName($Name)) {
            return false;
        }
        return $this->SendRequest('PUT', '/api/v1/apps/' . $Name . '/enabled', json_encode($State))['ok'];
    }

    public function SetAppOrder(string $Payload): bool
    {
        //e.g. {"order":["Time","weather","Date"],"disabled":["Battery"]}
        return $this->SendRequest('PUT', '/api/v1/apps/order', $Payload)['ok'];
    }

    /**
     * Creates or replaces a pushed app.
     * The payload is an app payload, e.g. {"text":"21.5C","icon":"thermometer","textColor":"#00AAFF"}
     */
    public function PushApp(string $Name, string $Payload): bool
    {
        if (!$this->IsValidAppName($Name)) {
            return false;
        }
        return $this->SendRequest('PUT', '/api/v1/apps/pushed/' . $Name, $Payload)['ok'];
    }

    public function DeleteApp(string $Name): bool
    {
        if (!$this->IsValidAppName($Name)) {
            return false;
        }
        return $this->SendRequest('DELETE', '/api/v1/apps/' . $Name)['ok'];
    }

    ########## Notifications

    /**
     * Shows a one-time notification, e.g. {"text":"Doorbell","icon":"bell","hold":true,"sound":"ding"}
     */
    public function SendNotification(string $Payload): bool
    {
        return $this->SendRequest('POST', '/api/v1/notifications', $Payload)['ok'];
    }

    /**
     * Convenience function for a simple text notification.
     * Icon and Color may be empty, the color is given as "#RRGGBB".
     */
    public function Notify(string $Text, string $Icon, string $Color): bool
    {
        $payload = ['text' => $Text];
        if ($Icon != '') {
            $payload['icon'] = $Icon;
        }
        if ($Color != '') {
            $payload['textColor'] = $Color;
        }
        return $this->SendNotification(json_encode($payload));
    }

    public function DismissNotification(): bool
    {
        return $this->SendRequest('DELETE', '/api/v1/notifications/active')['ok'];
    }

    public function DismissNotificationByName(string $Name): bool
    {
        return $this->SendRequest('DELETE', '/api/v1/notifications/' . rawurlencode($Name))['ok'];
    }

    ########## Indicators

    public function SetIndicator(int $Indicator, string $Color, int $BlinkMs, int $FadeMs): bool
    {
        if ($Indicator < 1 || $Indicator > 3) {
            return false;
        }
        $payload = json_encode(['color' => $Color, 'blinkMs' => $BlinkMs, 'fadeMs' => $FadeMs]);
        return $this->SendRequest('PUT', '/api/v1/indicators/' . $Indicator, $payload)['ok'];
    }

    public function ClearIndicator(int $Indicator): bool
    {
        if ($Indicator < 1 || $Indicator > 3) {
            return false;
        }
        return $this->SendRequest('DELETE', '/api/v1/indicators/' . $Indicator)['ok'];
    }

    ########## Audio

    public function PlaySound(string $Payload): bool
    {
        //A sound object: "ding", {"rtttl":"bell:d=4,o=5,b=120:c,e,g"} or {"file":"ding","loop":true}
        return $this->SendRequest('POST', '/api/v1/audio/play', $Payload)['ok'];
    }

    public function StopSound(): bool
    {
        return $this->SendRequest('POST', '/api/v1/audio/stop', '')['ok'];
    }

    ########## Generic

    /**
     * Sends any request to the HTTP API, e.g. SendCommand('PATCH', '/api/v1/settings', '{"volume":40}').
     * Returns the response body, or '' on failure.
     */
    public function SendCommand(string $Method, string $Path, string $Payload): string
    {
        $method = strtoupper(trim($Method));
        if (!in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'])) {
            return '';
        }
        if (!str_starts_with($Path, '/')) {
            $Path = '/' . $Path;
        }
        $body = ($method == 'GET' || $method == 'DELETE') ? null : $Payload;
        $result = $this->SendRequest($method, $Path, $body);
        return $result['ok'] ? $result['body'] : '';
    }

    ########## Private

    private function IsValidAppName(string $Name): bool
    {
        //[A-Za-z0-9_-]{1,32}, the route names are reserved
        if (!preg_match('/^[A-Za-z0-9_-]{1,32}$/', $Name) || in_array($Name, ['active', 'next', 'previous', 'order'])) {
            $this->SendDebug(__FUNCTION__, 'Invalid app name: ' . $Name, 0);
            $this->LogMessage('Ungültiger App-Name "' . $Name . '": erlaubt sind 1-32 Zeichen A-Z, a-z, 0-9, _ und -', KL_WARNING);
            return false;
        }
        return true;
    }

    /**
     * @return array{ok: bool, code: int, body: string}
     */
    private function SendRequest(string $Method, string $Path, ?string $Body = null): array
    {
        $result = ['ok' => false, 'code' => 0, 'body' => ''];
        $host = trim($this->ReadPropertyString('DeviceIP'));
        if ($host == '') {
            return $result;
        }
        $port = $this->ReadPropertyInteger('Port');
        $url = 'http://' . $host . (($port > 0 && $port != 80) ? ':' . $port : '') . $Path;
        $this->SendDebug(__FUNCTION__, $Method . ' ' . $url . ($Body !== null && $Body !== '' ? ' ' . $Body : ''), 0);

        $headers = ['Accept: application/json'];
        $timeout = max(500, $this->ReadPropertyInteger('Timeout'));
        $options = [
            CURLOPT_URL               => $url,
            CURLOPT_CUSTOMREQUEST     => $Method,
            CURLOPT_RETURNTRANSFER    => true,
            CURLOPT_CONNECTTIMEOUT_MS => $timeout,
            CURLOPT_TIMEOUT_MS        => $timeout + 10000,
            CURLOPT_HTTP_VERSION      => CURL_HTTP_VERSION_1_1
        ];
        if ($Body !== null) {
            //AWTRIX NG expects application/json for every JSON body, otherwise it answers 415
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_POSTFIELDS] = $Body;
        }
        $userName = $this->ReadPropertyString('UserName');
        if ($userName != '') {
            $options[CURLOPT_HTTPAUTH] = CURLAUTH_BASIC;
            $options[CURLOPT_USERPWD] = $userName . ':' . $this->ReadPropertyString('Password');
        }
        $options[CURLOPT_HTTPHEADER] = $headers;

        $ch = curl_init();
        curl_setopt_array($ch, $options);
        $response = curl_exec($ch);
        if ($response === false) {
            $this->SendDebug(__FUNCTION__, 'Error: ' . curl_error($ch), 0);
            $this->UpdateInstanceStatus(self::STATUS_UNREACHABLE);
            return $result;
        }
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $result['code'] = $code;
        $result['body'] = (string) $response;
        $this->SendDebug(__FUNCTION__, 'HTTP ' . $code . ': ' . $result['body'], 0);

        if ($code == 401) {
            $this->UpdateInstanceStatus(self::STATUS_UNAUTHORIZED);
            return $result;
        }
        $this->UpdateInstanceStatus(self::STATUS_ACTIVE);
        if ($code >= 200 && $code < 300) {
            $result['ok'] = true;
            return $result;
        }

        //Error body: {"error":{"code":"validationFailed","message":"unknown field","field":"color"}}
        $error = json_decode($result['body'], true);
        $text = 'HTTP ' . $code;
        if (is_array($error) && isset($error['error']) && is_array($error['error'])) {
            $text .= ' ' . ($error['error']['code'] ?? '') . ': ' . ($error['error']['message'] ?? '');
            if (isset($error['error']['field'])) {
                $text .= ' (Feld: ' . $error['error']['field'] . ')';
            }
        }
        $this->LogMessage('AWTRIX NG ' . $Method . ' ' . $Path . ' fehlgeschlagen: ' . $text, KL_WARNING);
        return $result;
    }

    private function UpdateInstanceStatus(int $Status): void
    {
        if ($this->GetStatus() != $Status) {
            $this->SetStatus($Status);
        }
    }
}
