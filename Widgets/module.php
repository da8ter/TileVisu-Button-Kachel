<?php

declare(strict_types=1);

class TileVisuWidgetsTile extends IPSModuleStrict
{
    // Idents der Darstellung: jeder Schalter schaltet die Variable seiner gleichnamigen Eigenschaft um
    private const SWITCHES = [
        'Schalter1', 'Schalter2', 'Schalter3', 'Schalter4', 'Schalter5',
        'Schalter6', 'Schalter7', 'Schalter8', 'Schalter9', 'Schalter10'
    ];
    // Beobachtete Objekte (Referenz und VM_UPDATE), in der bisherigen Reihenfolge
    private const WATCHED_PROPERTIES = ['bgImage', ...self::SWITCHES];
    // Unterstützte Hintergrundbilder nach Dateiendung: wie bisher genau diese, klein geschriebenen Endungen
    // Bis 1.0.x stand die Schriftgröße in em (Kachel-Grundschrift 16 px)
    private const REM_PX = 16.0;
    private const IMAGE_TYPES = [
        'bmp' => 'image/bmp', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'gif' => 'image/gif', 'png' => 'image/png', 'ico' => 'image/x-icon'
    ];
    private const DEFAULT_BACKGROUND = __DIR__ . '/../imgs/kachelhintergrund1.png';
    private const IMAGE_HOOK = 'widgetsimages/';

    public function Create(): void
    {
        // Nie diese Zeile löschen!
        parent::Create();


        // Drei Eigenschaften für die dargestellten Zähler
        $this->RegisterPropertyInteger("bgImage", 0);
        // Neue Instanzen ohne Standardbild und ohne eigene Hintergrundfarbe (-1 = transparent, die Kachelfarbe der Visu)
        $this->RegisterPropertyBoolean('BG_Off', false);
        $this->RegisterPropertyFloat('Schriftgroesse', 16.0);
        $this->RegisterPropertyFloat('Bildtransparenz', 0.7);
        // 0 = Kachel ausfüllen (wie bis 1.0.x), 1 = auf Breite, 2 = auf Höhe skalieren, 3 = ganz anzeigen
        $this->RegisterPropertyInteger('Bildanzeige', 0);
        $this->RegisterPropertyInteger('Kachelhintergrundfarbe', -1);
        // Button-Layout; die Vorgaben entsprechen dem Aussehen bis 1.0.x
        $this->RegisterPropertyBoolean('ButtonVolleBreite', false);
        $this->RegisterPropertyInteger('ButtonEckenradius', 5);
        $this->RegisterPropertyInteger('ButtonAbstand', 10);
        // 0 = Buttons umbrechen, 1 = waagerecht scrollen (ohne Scrollleiste)
        $this->RegisterPropertyInteger('ButtonUmbruch', 0);
        $this->RegisterPropertyInteger('InfoMenueSchriftfarbe', 0xFFFFFF);
        $this->RegisterPropertyInteger('Schalter1', 0);
        $this->RegisterPropertyFloat('Schalter1Breite', 100);
        $this->RegisterPropertyString('Schalter1AltName', '');
        $this->RegisterPropertyInteger('Schalter2', 0);
        $this->RegisterPropertyFloat('Schalter2Breite', 100);
        $this->RegisterPropertyString('Schalter2AltName', '');
        $this->RegisterPropertyInteger('Schalter3', 0);
        $this->RegisterPropertyFloat('Schalter3Breite', 100);
        $this->RegisterPropertyString('Schalter3AltName', '');
        $this->RegisterPropertyInteger('Schalter4', 0);
        $this->RegisterPropertyFloat('Schalter4Breite', 100);
        $this->RegisterPropertyString('Schalter4AltName', '');
        $this->RegisterPropertyInteger('Schalter5', 0);
        $this->RegisterPropertyFloat('Schalter5Breite', 100);
        $this->RegisterPropertyString('Schalter5AltName', '');
        $this->RegisterPropertyInteger('Schalter6', 0);
        $this->RegisterPropertyFloat('Schalter6Breite', 100);
        $this->RegisterPropertyString('Schalter6AltName', '');
        $this->RegisterPropertyInteger('Schalter7', 0);
        $this->RegisterPropertyFloat('Schalter7Breite', 100);
        $this->RegisterPropertyString('Schalter7AltName', '');
        $this->RegisterPropertyInteger('Schalter8', 0);
        $this->RegisterPropertyFloat('Schalter8Breite', 100);
        $this->RegisterPropertyString('Schalter8AltName', '');
        $this->RegisterPropertyInteger('Schalter9', 0);
        $this->RegisterPropertyFloat('Schalter9Breite', 100);
        $this->RegisterPropertyString('Schalter9AltName', '');
        $this->RegisterPropertyInteger('Schalter10', 0);
        $this->RegisterPropertyFloat('Schalter10Breite', 100);
        $this->RegisterPropertyString('Schalter10AltName', '');
        $this->RegisterPropertyBoolean('Schalter1NameSwitch', true);
        $this->RegisterPropertyBoolean('Schalter2NameSwitch', true);
        $this->RegisterPropertyBoolean('Schalter3NameSwitch', true);
        $this->RegisterPropertyBoolean('Schalter4NameSwitch', true);
        $this->RegisterPropertyBoolean('Schalter5NameSwitch', true);
        $this->RegisterPropertyBoolean('Schalter6NameSwitch', true);
        $this->RegisterPropertyBoolean('Schalter7NameSwitch', true);
        $this->RegisterPropertyBoolean('Schalter8NameSwitch', true);
        $this->RegisterPropertyBoolean('Schalter9NameSwitch', true);
        $this->RegisterPropertyBoolean('Schalter10NameSwitch', true);
        $this->RegisterPropertyBoolean('Schalter1IconSwitch', true);
        $this->RegisterPropertyBoolean('Schalter2IconSwitch', true);
        $this->RegisterPropertyBoolean('Schalter3IconSwitch', true);
        $this->RegisterPropertyBoolean('Schalter4IconSwitch', true);
        $this->RegisterPropertyBoolean('Schalter5IconSwitch', true);
        $this->RegisterPropertyBoolean('Schalter6IconSwitch', true);
        $this->RegisterPropertyBoolean('Schalter7IconSwitch', true);
        $this->RegisterPropertyBoolean('Schalter8IconSwitch', true);
        $this->RegisterPropertyBoolean('Schalter9IconSwitch', true);
        $this->RegisterPropertyBoolean('Schalter10IconSwitch', true);
        $this->RegisterPropertyBoolean('Schalter1VarIconSwitch', false);
        $this->RegisterPropertyBoolean('Schalter2VarIconSwitch', false);
        $this->RegisterPropertyBoolean('Schalter3VarIconSwitch', false);
        $this->RegisterPropertyBoolean('Schalter4VarIconSwitch', false);
        $this->RegisterPropertyBoolean('Schalter5VarIconSwitch', false);
        $this->RegisterPropertyBoolean('Schalter6VarIconSwitch', false);
        $this->RegisterPropertyBoolean('Schalter7VarIconSwitch', false);
        $this->RegisterPropertyBoolean('Schalter8VarIconSwitch', false);
        $this->RegisterPropertyBoolean('Schalter9VarIconSwitch', false);
        $this->RegisterPropertyBoolean('Schalter10VarIconSwitch', false);
        $this->RegisterPropertyBoolean('Schalter1AssoSwitch', true);
        $this->RegisterPropertyBoolean('Schalter2AssoSwitch', true);
        $this->RegisterPropertyBoolean('Schalter3AssoSwitch', true);
        $this->RegisterPropertyBoolean('Schalter4AssoSwitch', true);
        $this->RegisterPropertyBoolean('Schalter5AssoSwitch', true);
        $this->RegisterPropertyBoolean('Schalter6AssoSwitch', true);
        $this->RegisterPropertyBoolean('Schalter7AssoSwitch', true);
        $this->RegisterPropertyBoolean('Schalter8AssoSwitch', true);
        $this->RegisterPropertyBoolean('Schalter9AssoSwitch', true);
        $this->RegisterPropertyBoolean('Schalter10AssoSwitch', true);
        // Farbe des Knopfs aus Darstellung oder Profil; aus = ohne Farbe
        $this->RegisterPropertyBoolean('Schalter1ColorSwitch', true);
        $this->RegisterPropertyBoolean('Schalter2ColorSwitch', true);
        $this->RegisterPropertyBoolean('Schalter3ColorSwitch', true);
        $this->RegisterPropertyBoolean('Schalter4ColorSwitch', true);
        $this->RegisterPropertyBoolean('Schalter5ColorSwitch', true);
        $this->RegisterPropertyBoolean('Schalter6ColorSwitch', true);
        $this->RegisterPropertyBoolean('Schalter7ColorSwitch', true);
        $this->RegisterPropertyBoolean('Schalter8ColorSwitch', true);
        $this->RegisterPropertyBoolean('Schalter9ColorSwitch', true);
        $this->RegisterPropertyBoolean('Schalter10ColorSwitch', true);
        // Visualisierungstyp auf 1 setzen, da wir HTML anbieten möchten
        $this->SetVisualizationType(1);

        // Hintergrundbild über einen eigenen Hook statt als Data-URI in jedem Kacheldokument: der Browser
        // cacht es unter versionierter Adresse, das Dokument bleibt klein. Ohne Hook wie bisher eingebettet.
        $this->RegisterAttributeString('ImageHookToken', '');
        $this->SetBuffer('ImageHook', $this->RegisterHook(self::IMAGE_HOOK . $this->InstanceID) ? '1' : '');
    }

    public function Migrate(string $JSONData): string
    {
        $data = json_decode($JSONData, true);
        $value = $data['configuration']['Schriftgroesse'] ?? null;
        if (!is_array($data) || !is_numeric($value) || self::FontPx((float) $value) === (float) $value) {
            return '';
        }
        $data['configuration']['Schriftgroesse'] = self::FontPx((float) $value);
        // Leere Teile als Objekt zurückgeben, wie Symcon sie liefert ({} statt [])
        foreach ($data as $key => $part) {
            if ($part === []) {
                $data[$key] = new stdClass();
            }
        }
        // Float bleibt Float (24.0, nicht 24): die Eigenschaft ist eine Float-Eigenschaft
        return (string) json_encode($data, JSON_PRESERVE_ZERO_FRACTION);
    }

    // Werte unter 8 stammen aus der em-Zeit (bis 1.0.x)
    private static function FontPx(float $value): float
    {
        return $value >= 8 ? $value : min(500.0, max(8.0, round($value * self::REM_PX, 1)));
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        // Kein Heavy Work vor KR_READY: Referenzen, Nachrichten und Variablenzugriffe erst mit bereitem Kernel
        if (IPS_GetKernelRunlevel() !== KR_READY) {
            $this->RegisterMessage(0, IPS_KERNELSTARTED);
            return;
        }

        $this->EnsureImageHookToken();

        //Referenzen Registrieren (0 = nichts ausgewählt)
        foreach ($this->GetReferenceList() as $ref) {
            $this->UnregisterReference($ref);
        }
        foreach (self::WATCHED_PROPERTIES as $VariableProperty) {
            $id = $this->ReadPropertyInteger($VariableProperty);
            if ($id > 0) {
                $this->RegisterReference($id);
            }
        }

        // Aktualisiere registrierte Nachrichten
        foreach ($this->GetMessageList() as $senderID => $messageIDs) {
            foreach ($messageIDs as $messageID) {
                $this->UnregisterMessage($senderID, $messageID);
            }
        }
        foreach (self::WATCHED_PROPERTIES as $VariableProperty) {
            $id = $this->ReadPropertyInteger($VariableProperty);
            if ($id > 0) {
                $this->RegisterMessage($id, VM_UPDATE);
            }
        }

        // Schicke eine komplette Update-Nachricht an die Darstellung, da sich ja Parameter geändert haben können.
        // Die Prüfwerte der zuletzt gesendeten Nachrichten gelten danach nicht mehr.
        $this->SetBuffer('UpdateHashes', '');
        $this->UpdateVisualizationValue($this->GetFullUpdateMessage());
    }

    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        if ($Message === IPS_KERNELSTARTED) {
            $this->ApplyChanges();
            return;
        }
        if ($Message !== VM_UPDATE) {
            return;
        }
        // Nicht nach $Data[1] filtern: ein neues Suffix oder eine geänderte Darstellung ändert den Anzeigetext
        // ohne neuen Wert. Doppelte Nachrichten hält SendUpdateIfChanged zurück.

        // Kein Abbruch nach dem ersten Treffer: steht dieselbe Variable in mehreren Schaltern, folgen alle.
        // $result sammelt dabei wie bisher über die Treffer hinweg (die zweite Nachricht wiederholt die erste).
        $result = [];
        foreach (self::WATCHED_PROPERTIES as $VariableProperty) {
            $variableID = $this->ReadPropertyInteger($VariableProperty);
            if ($SenderID !== $variableID) {
                continue;
            }

            // Teile der HTML-Darstellung den neuen Wert mit. Damit dieser korrekt formatiert ist, holen wir uns den von der Variablen via GetValueFormatted
            $value = $this->EncodeJSON([$VariableProperty => GetValueFormatted($variableID)]);

            //Icon und Farbe abrufen
            $result[$VariableProperty . 'Color'] = $this->GetColor($variableID, $VariableProperty);

            if ($VariableProperty !== 'bgImage') {
                if ($this->ReadPropertyBoolean($VariableProperty . 'NameSwitch')) {
                    $result[$VariableProperty . 'name'] = IPS_GetName($variableID);
                }
                if ($this->ReadPropertyBoolean($VariableProperty . 'IconSwitch')) {
                    $icon = $this->GetIcon($variableID, $this->ReadPropertyBoolean($VariableProperty . 'VarIconSwitch'));
                    if ($icon !== 'Transparent') {
                        $result[$VariableProperty . 'icon'] = $icon;
                    }
                }
                if ($this->ReadPropertyBoolean($VariableProperty . 'AssoSwitch')) {
                    $result[$VariableProperty . 'asso'] = $this->CheckAndGetValueFormatted($VariableProperty);
                }
                $result[$VariableProperty . 'AltName'] = $this->ReadPropertyString($VariableProperty . 'AltName');
            }

            // Wert und Details gehen weiter als Paar hinaus, aber nicht noch einmal unverändert (Prüfwert je Schalter)
            $this->SendUpdateIfChanged($VariableProperty, $value, $this->EncodeJSON($result));
        }
    }


    public function RequestAction(string $Ident, mixed $Value): void
    {
        // Nachrichten von der HTML-Darstellung schicken immer den Ident passend zur Eigenschaft; der Wert wird nicht
        // gebraucht, die Variable wird umgeschaltet. Andere Idents werden an der Systemgrenze abgewiesen.
        if (!in_array($Ident, self::SWITCHES, true)) {
            throw new Exception('Invalid ident: ' . $Ident);
        }
        $variableID = $this->ReadPropertyInteger($Ident);
        if (!IPS_VariableExists($variableID)) {
            $this->SendDebug('Error in RequestAction', 'Variable to be updated does not exist', 0);
            return;
        }
        // Ohne Aktion lässt sich die Variable nicht schalten; RequestAction würde nur eine Warnung ins Log schreiben
        if (!HasAction($variableID)) {
            $this->SendDebug('RequestAction', 'Variable has no action: ' . $variableID, 0);
            return;
        }
        // Umschalten des Werts der Variable
        $currentValue = GetValue($variableID);
        RequestAction($variableID, !$currentValue);
    }


    public function GetVisualizationTile(): string
    {
        // Erstaufbau: die Kachel bekommt den vollen Stand, danach geht jede Wertänderung wieder hinaus
        $this->SetBuffer('UpdateHashes', '');

        // Füge statisches HTML aus Datei hinzu
        $module = file_get_contents(__DIR__ . '/module.html');
        if ($module === false) {
            $this->LogMessage('module.html could not be loaded', KL_ERROR);
            return '';
        }

        // Füge ein Skript hinzu, um beim Laden, analog zu Änderungen bei Laufzeit, die Werte zu setzen.
        // Das doppelte Kodieren ist beabsichtigt: es liefert die Nachricht als JS-Stringliteral.
        $initialHandling = '<script>handleMessage(' . $this->EncodeJSON($this->GetFullUpdateMessage()) . ')</script>';

        // Gebe alles zurück.
        // Wichtig: $initialHandling nach hinten, da die Funktion handleMessage erst im HTML definiert wird
        return $module . $initialHandling;
    }



    // Generiere eine Nachricht, die alle Elemente in der HTML-Darstellung aktualisiert.
    // Die Reihenfolge der Schlüssel ist Teil des Vertrags mit handleMessage (z. B. altname nach name).
    private function GetFullUpdateMessage(): string
    {
        $result = [];

        for ($i = 1; $i <= 10; $i++) {
            $schalterID = $this->ReadPropertyInteger("Schalter$i");
            if (IPS_VariableExists($schalterID)) {
                $prefix = "schalter$i";
                $result[$prefix] = $this->CheckAndGetValueFormatted("Schalter$i");
                $result[$prefix . 'breite'] = $this->ReadPropertyFloat("Schalter{$i}Breite");
                $result[$prefix . 'color'] = $this->GetColor($schalterID, "Schalter$i");

                if ($this->ReadPropertyBoolean("Schalter{$i}NameSwitch")) {
                    $result[$prefix . 'name'] = IPS_GetName($schalterID);
                }

                $iconSwitch = $this->ReadPropertyBoolean("Schalter{$i}IconSwitch");
                $varIconSwitch = $this->ReadPropertyBoolean("Schalter{$i}VarIconSwitch");
                if ($iconSwitch) {
                    $icon = $this->GetIcon($schalterID, $varIconSwitch);
                    if ($icon !== "Transparent") {
                        $result[$prefix . 'icon'] = $icon;
                    }
                }

                if ($this->ReadPropertyBoolean("Schalter{$i}AssoSwitch")) {
                    $result[$prefix . 'asso'] = $this->CheckAndGetValueFormatted("Schalter$i");
                }
            }
        }

        // -1 = keine eigene Hintergrundfarbe: die Kachel bleibt durchsichtig
        $farbe = $this->ReadPropertyInteger('Kachelhintergrundfarbe');
        $result['hintergrundfarbe'] = $farbe < 0 ? 'transparent' : '#' . sprintf('%06X', $farbe);
        $result['infomenueschriftfarbe'] = '#' . sprintf('%06X', $this->ReadPropertyInteger('InfoMenueSchriftfarbe'));
        // px, auch wenn Migrate eine em-Angabe noch nicht umgerechnet hat
        $result['schriftgroesse'] = self::FontPx($this->ReadPropertyFloat('Schriftgroesse'));
        $result['transparenz'] = $this->ReadPropertyFloat('Bildtransparenz');
        $result['bildanzeige'] = $this->ReadPropertyInteger('Bildanzeige');
        $result['vollebreite'] = $this->ReadPropertyBoolean('ButtonVolleBreite');
        $result['eckenradius'] = $this->ReadPropertyInteger('ButtonEckenradius');
        $result['abstand'] = $this->ReadPropertyInteger('ButtonAbstand');
        $result['umbruch'] = $this->ReadPropertyInteger('ButtonUmbruch');
        for ($i = 1; $i <= 10; $i++) {
            $result["schalter{$i}altname"] = $this->ReadPropertyString("Schalter{$i}AltName");
        }

        // Hintergrund nur, wenn einer angezeigt wird; mit registriertem Hook als Adresse statt als Data-URI
        $background = $this->BackgroundImage();
        if ($background !== '') {
            $result['bgimage'] = $this->ImageReference('bgimage', $background);
        }

        return $this->EncodeJSON($result);
    }

    // Der angezeigte Hintergrund als Data-URI, leer ohne Hintergrund. Ein ausgewähltes Medienobjekt hat Vorrang
    // (unabhängig vom Standard-Hintergrund); ist es kein unterstütztes Bild, gibt es keinen Hintergrund.
    // Kodiert wird nur, was angezeigt wird.
    private function BackgroundImage(): string
    {
        $imageID = $this->ReadPropertyInteger('bgImage');
        if (IPS_MediaExists($imageID)) {
            $image = IPS_GetMedia($imageID);
            if ($image['MediaType'] !== MEDIATYPE_IMAGE) {
                return '';
            }
            $imageFile = explode('.', $image['MediaFile']);
            $mime = self::IMAGE_TYPES[end($imageFile)] ?? '';
            // IPS_GetMediaContent liefert den Inhalt bereits base64-codiert
            return $mime === '' ? '' : 'data:' . $mime . ';base64,' . IPS_GetMediaContent($imageID);
        }

        return $this->ReadPropertyBoolean('BG_Off') ? $this->DefaultBackgroundImage() : '';
    }

    // Standard-Hintergrund als Data-URI. Eigene Methode, damit die Tests sehen, wann er kodiert wird.
    protected function DefaultBackgroundImage(): string
    {
        $content = file_exists(self::DEFAULT_BACKGROUND) ? file_get_contents(self::DEFAULT_BACKGROUND) : false;
        if ($content === false) {
            $this->SendDebug('Image', 'Default background could not be loaded', 0);
            return '';
        }
        return 'data:image/png;base64,' . base64_encode($content);
    }

    // Hook-Adresse statt Data-URI, sobald der Hook in diesem Kernel-Lauf registriert ist. Die Version (Hash
    // des Inhalts) steht in der Adresse: neuer Inhalt ergibt eine neue Adresse, der Browser darf lange cachen.
    // Was die Ausgabegrenze eines Hooks sprengen würde, bleibt eingebettet wie bisher.
    private function ImageReference(string $key, string $dataUri): string
    {
        $token = $this->ImageHookActive() ? $this->ReadAttributeString('ImageHookToken') : '';
        $comma = strpos($dataUri, ',');
        if ($token === '' || $comma === false || !str_starts_with($dataUri, 'data:')
            || intdiv((strlen($dataUri) - $comma - 1) * 3, 4) > $this->HookBodyLimit()) {
            return $dataUri;
        }
        return '/hook/' . self::IMAGE_HOOK . $this->InstanceID . '?k=' . rawurlencode($key)
            . '&v=' . substr(hash('sha256', $dataUri), 0, 16) . '&t=' . $token;
    }

    private function ImageHookActive(): bool
    {
        return $this->GetBuffer('ImageHook') === '1';
    }

    private function EnsureImageHookToken(): void
    {
        if ($this->ImageHookActive() && $this->ReadAttributeString('ImageHookToken') === '') {
            $this->WriteAttributeString('ImageHookToken', bin2hex(random_bytes(16)));
        }
    }

    // Größte Antwort, die Symcon unverändert ausliefert (ScriptOutputBufferLimit, ab Werk 1 MiB), mit Reserve.
    private function HookBodyLimit(): int
    {
        $limit = 1048576;
        try {
            $option = IPS_GetOption('ScriptOutputBufferLimit');
            if (is_numeric($option) && (int) $option > 0) {
                $limit = (int) $option;
            }
        } catch (Throwable $e) {
            $this->SendDebug('Image', 'ScriptOutputBufferLimit: ' . $e->getMessage(), 0);
        }
        return max(0, $limit - 1024);
    }

    // /hook/widgetsimages/<ID>?k=bgimage&v=<Version>&t=<Token>: der aktuell angezeigte Hintergrund.
    // Ohne gültiges Token keine Antwort, außer dem Hintergrund kein Bildschlüssel.
    protected function ProcessHookData(): void
    {
        $token = $this->ImageHookActive() ? $this->ReadAttributeString('ImageHookToken') : '';
        $given = isset($_GET['t']) && is_string($_GET['t']) ? $_GET['t'] : '';
        if ($token === '' || !hash_equals($token, $given)) {
            $this->SendStatus(403);
            return;
        }
        $key = isset($_GET['k']) && is_string($_GET['k']) ? $_GET['k'] : '';
        $data = $key === 'bgimage' ? $this->BackgroundImage() : '';
        $comma = strpos($data, ',');
        $mime = $comma === false ? '' : substr($data, 5, (int) strpos($data, ';') - 5);
        $bytes = $comma === false ? false : base64_decode(substr($data, $comma + 1), true);
        if (!str_starts_with($data, 'data:') || !in_array($mime, self::IMAGE_TYPES, true) || $bytes === false) {
            $this->SendStatus(404);
            return;
        }
        $version = substr(hash('sha256', $data), 0, 16);
        $current = isset($_GET['v']) && $_GET['v'] === $version;
        // Nur die passende Version darf lange gecacht werden; eine alte Adresse bekommt den neuen Inhalt ungecacht.
        $this->SendHeader('Cache-Control: ' . ($current ? 'private, max-age=31536000, immutable' : 'no-cache'));
        $this->SendHeader('ETag: "' . $version . '"');
        $this->SendHeader('X-Content-Type-Options: nosniff');
        if ($current && trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === '"' . $version . '"') {
            $this->SendStatus(304);
            return;
        }
        $this->SendHeader('Content-Type: ' . $mime);
        $this->SendHeader('Content-Length: ' . strlen($bytes));
        echo $bytes;
    }

    // Eigene Methoden für Kopfzeilen und Status, damit die Tests den Hook ohne Webserver prüfen können.
    protected function SendHeader(string $header): void
    {
        header($header);
    }

    protected function SendStatus(int $code): void
    {
        http_response_code($code);
    }

    // Wie bisher json_encode mit Standard-Flags (maskierte Schrägstriche halten Namen aus dem Skript-Tag heraus);
    // ungültiges UTF-8 wird ersetzt, statt die ganze Nachricht zu verlieren, und das Ergebnis ist immer ein String.
    private function EncodeJSON(mixed $data): string
    {
        try {
            return json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $this->LogMessage('Visualization JSON: ' . $e->getMessage(), KL_ERROR);
            return '{}';
        }
    }

    // Schickt die Nachrichten eines Schlüssels nur, wenn sie sich von den zuletzt dazu gesendeten unterscheiden.
    // Die Prüfwerte (md5) stehen im Puffer UpdateHashes; ApplyChanges und der Erstaufbau leeren ihn.
    private function SendUpdateIfChanged(string $key, string ...$messages): void
    {
        $hashes = json_decode($this->GetBuffer('UpdateHashes'), true);
        $hashes = is_array($hashes) ? $hashes : [];
        $hash = md5(serialize($messages));
        if (($hashes[$key] ?? null) === $hash) {
            return;
        }
        foreach ($messages as $message) {
            $this->UpdateVisualizationValue($message);
        }
        $hashes[$key] = $hash;
        $this->SetBuffer('UpdateHashes', (string) json_encode($hashes));
    }

    // false, wenn die Variable fehlt – wie bisher
    private function CheckAndGetValueFormatted(string $property): string|false
    {
        $id = $this->ReadPropertyInteger($property);
        if (IPS_VariableExists($id)) {
            return GetValueFormatted($id);
        }
        return false;
    }


    // Leer = keine Farbe (keine in der Darstellung oder Schalter „Variablen-Farbe verwenden“ aus)
    private function GetColor(int $id, string $property): string
    {
        if (!$this->ReadPropertyBoolean($property . 'ColorSwitch')) {
            return '';
        }
        $style = $this->ValueStyle($id);
        return $style['color'] === -1 ? '' : sprintf('%06X', $style['color']);
    }

    // Icon des aktuellen Werts: Variablen-Icon ($varicon) oder aus Darstellung/Profil; "Transparent" = keins
    private function GetIcon(int $id, bool $varicon): string
    {
        if ($varicon) {
            $icon = IPS_GetObject($id)['ObjectIcon'];
        } else {
            $icon = $this->ValueStyle($id)['icon'];
        }
        return $icon !== '' ? $icon : 'Transparent';
    }

    // Farbe (-1 = keine) und Icon ('' = keins) des aktuellen Werts. Darstellungen: Optionen (Aufzählung,
    // Wertanzeige), Intervalle, Schalter, sonst ICON/COLOR der Darstellung. Ein Profil zählt nur als
    // Darstellung „Altes Profil“ oder ganz ohne Darstellung, wie bisher: Assoziation, sonst Profil-Icon.
    private function ValueStyle(int $id): array
    {
        $value = GetValue($id);
        $presentation = IPS_GetVariablePresentation($id);
        if (isset($presentation['PRESENTATION']) && !isset($presentation['PROFILE'])) {
            return self::PresentationStyle($presentation, $value);
        }
        $variable = IPS_GetVariable($id);
        $profile = $presentation['PROFILE'] ?? ($variable['VariableCustomProfile'] ?: $variable['VariableProfile']);
        $style = ['color' => -1, 'icon' => ''];
        if (!is_string($profile) || $profile === '' || !IPS_VariableProfileExists($profile)) {
            return $style;
        }
        $p = IPS_GetVariableProfile($profile);
        foreach ($p['Associations'] as $association) {
            if (isset($association['Value'], $association['Color']) && $association['Value'] == $value) {
                $style['color'] = (int) $association['Color'];
                break;
            }
        }
        foreach ($p['Associations'] as $association) {
            if (isset($association['Value']) && ($association['Icon'] ?? '') != '' && $association['Value'] == $value) {
                $style['icon'] = (string) $association['Icon'];
                break;
            }
        }
        if ($style['icon'] === '' && ($p['Icon'] ?? '') != '') {
            $style['icon'] = (string) $p['Icon'];
        }
        return $style;
    }

    private static function PresentationStyle(array $presentation, mixed $value): array
    {
        $color = isset($presentation['COLOR']) && is_numeric($presentation['COLOR']) ? (int) $presentation['COLOR'] : -1;
        $icon = is_string($presentation['ICON'] ?? null) ? $presentation['ICON'] : '';
        // Schalter: eigenes Icon für Aus nur mit USE_ICON_FALSE
        if (isset($presentation['ICON_TRUE'])) {
            $icon = (string) (!$value && !empty($presentation['USE_ICON_FALSE']) ? ($presentation['ICON_FALSE'] ?? '') : $presentation['ICON_TRUE']);
        }
        // Aufzählung: Color; Wertanzeige: ColorValue nur mit ColorActive. Icon nur mit IconActive.
        $apply = static function (array $o) use (&$color, &$icon): void {
            $c = array_key_exists('ColorActive', $o) ? ($o['ColorActive'] ? ($o['ColorValue'] ?? -1) : -1) : ($o['Color'] ?? -1);
            if (is_numeric($c) && (int) $c !== -1) {
                $color = (int) $c;
            }
            if (!empty($o['IconActive']) && is_string($o['IconValue'] ?? null) && $o['IconValue'] !== '') {
                $icon = $o['IconValue'];
            }
        };
        $options = json_decode((string) ($presentation['OPTIONS'] ?? ''), true);
        foreach (is_array($options) ? $options : [] as $option) {
            if (is_array($option) && array_key_exists('Value', $option) && $option['Value'] == $value) {
                $apply($option);
                break;
            }
        }
        if (!empty($presentation['INTERVALS_ACTIVE']) && is_numeric($value)) {
            $intervals = json_decode((string) ($presentation['INTERVALS'] ?? ''), true);
            foreach (is_array($intervals) ? $intervals : [] as $interval) {
                if (is_array($interval) && is_numeric($interval['IntervalMinValue'] ?? null) && is_numeric($interval['IntervalMaxValue'] ?? null)
                    && $value >= $interval['IntervalMinValue'] && $value <= $interval['IntervalMaxValue']) {
                    $apply($interval);
                    break;
                }
            }
        }
        return ['color' => $color, 'icon' => $icon];
    }

}
