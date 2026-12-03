<?php

declare(strict_types=1);

// Regressionstests ohne laufendes Symcon: Module Strict, Payload wie bisher, Hintergrund über den eigenen Hook.
require __DIR__ . '/bootstrap.php';
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

const VOR_FILTER = '5d49264'; // letzter Stand, der jede Aktualisierung an die Kachel schickte

// VM_UPDATE nur bei geänderter Nachricht (Wert oder Anzeigetext): Zeilen [Bezeichnung, erwartete Nachrichten, gesendete Nachrichten].
// Läuft auch gegen den Stand vor dem Filter; dort müssen genau die Zeilen fallen, die keine Nachricht erwarten.
function nachrichtenfilter(): array
{
    global $variables;
    world();
    profile('Switch.Color', [assoc(0, 'Aus', 'Power', 0xFF0000), assoc(1, 'An', 'Bulb', 0x00FF00)], 'Light');
    variable(101, false, 'Aus', 'Licht', 'Switch.Color');
    variable(102, false, 'Aus', 'Pumpe', 'Switch.Color');
    $m = tile(12600);
    $m->properties['Schalter1'] = 101;
    $m->properties['Schalter2'] = 102;
    $m->ApplyChanges();
    $zeilen = [];
    $zaehle = static function (string $label, int $erwartet, callable $aktion) use ($m, &$zeilen): void {
        $vorher = count($m->updates);
        $aktion();
        $zeilen[] = [$label, $erwartet, count($m->updates) - $vorher];
    };
    // $Data wie von Symcon: [neuer Wert, geändert, alter Wert, Zeitstempel]
    $update = static fn (int $id, array $data): callable => static fn () => $m->MessageSink(0, $id, VM_UPDATE, $data);
    $zaehle('Right after ApplyChanges the current details go out once, even without a new value', 2, $update(101, [false, false, false, 1]));
    $zaehle('Update without a new value and unchanged text sends nothing', 0, $update(101, [false, false, false, 1]));
    $variables[101]['formatted'] = 'Aus (neu)';
    $zaehle('Changed display text without a new value is sent (suffix, presentation)', 2, $update(101, [false, false, false, 1]));
    $variables[101]['value'] = true;
    $variables[101]['formatted'] = 'An';
    $zaehle('Changed value sends value and details', 2, $update(101, [true, true, false, 2]));
    $variables[102]['value'] = true;
    $variables[102]['formatted'] = 'An';
    $zaehle('Another switch sends its own messages', 2, $update(102, [true, true, false, 3]));
    // Die Kachel liest den aktuellen Wert: nach mehreren schnellen Änderungen sind die Nachrichten dieselben
    $zaehle('Identical messages are not sent again (memory per switch)', 0, $update(101, [true, true, false, 4]));
    $zaehle('ApplyChanges still sends the full update', 1, static fn () => $m->ApplyChanges());
    $zaehle('After ApplyChanges the same messages go out again', 2, $update(101, [true, true, false, 5]));
    $zaehle('... but only once', 0, $update(101, [true, true, false, 6]));
    $m->GetVisualizationTile();
    $zaehle('After the initial build of a tile they go out again', 2, $update(101, [true, true, false, 7]));
    $m->GetVisualizationTile();
    $zaehle('Without $Data[1] (other format) the update is sent', 2, $update(102, []));
    return $zeilen;
}

// Führt diese Datei mit einer anderen Fassung der Kachel in einem eigenen Prozess aus: [Exitcode, Ausgabe].
function unterprozess(string $moduleFile, string $mode): array
{
    $command = 'WIDGETS_MODULE=' . escapeshellarg($moduleFile) . ' ' . escapeshellarg(PHP_BINARY) . ' '
        . escapeshellarg(__FILE__) . ' ' . escapeshellarg($mode) . ' 2>&1';
    exec($command, $lines, $code);
    return [$code, implode("\n", $lines)];
}

if (($argv[1] ?? '') === 'nachrichtenfilter') {
    // Gegenprobe: dieselben Schritte mit einer anderen Fassung der Kachel
    echo json_encode(nachrichtenfilter(), JSON_THROW_ON_ERROR);
    exit(0);
}

$source = file_get_contents(__DIR__ . '/../Widgets/module.php');
$html = file_get_contents(__DIR__ . '/../Widgets/module.html');
$png = file_get_contents(__DIR__ . '/../imgs/kachelhintergrund1.png');
$defaultUri = 'data:image/png;base64,' . base64_encode($png);

// --- Identität wie die Store-Version 1.0 -----------------------------------------------------------------
// Andere GUIDs oder ein anderer Name machen jede bestehende Instanz zur Waise („InstanceInterface is not available“).
$library = json_decode(file_get_contents(__DIR__ . '/../library.json'), true, 512, JSON_THROW_ON_ERROR);
$module = json_decode(file_get_contents(__DIR__ . '/../Widgets/module.json'), true, 512, JSON_THROW_ON_ERROR);
check($library['id'] === '{09A93475-7EB7-9AE6-26AC-F7AFD90F4676}', 'Library GUID as in Store version 1.0');
check($module['id'] === '{21A6460A-A907-7FBC-898F-745EE3CD1E14}', 'Module GUID as in Store version 1.0');
check($module['name'] === 'TileVisu Button Tile' && $module['prefix'] === 'RMH', 'Module name and prefix as in Store version 1.0');
check(str_contains($source, "\nclass TileVisuButtonTile extends IPSModuleStrict"), 'Class name matches the module name');

// --- Module Strict -------------------------------------------------------------------------------------
check(str_starts_with($source, "<?php\n\ndeclare(strict_types=1);\n"), 'strict_types is the first statement');
check(get_parent_class(TileVisuButtonTile::class) === 'IPSModuleStrict', 'Module extends IPSModuleStrict');
$untyped = [];
foreach ((new ReflectionClass(TileVisuButtonTile::class))->getMethods() as $method) {
    if ($method->getDeclaringClass()->getName() !== TileVisuButtonTile::class) continue;
    $typed = $method->hasReturnType();
    foreach ($method->getParameters() as $parameter) $typed = $typed && $parameter->hasType();
    if (!$typed) $untyped[] = $method->getName();
}
check($untyped === [], 'Every module method has typed parameters and a return type');
check((string) (new ReflectionMethod(TileVisuButtonTile::class, 'ProcessHookData'))->getReturnType() === 'void',
    'ProcessHookData returns void, compatible with the HookInstance overlay');
try {
    (new class extends IPSModuleStrict { public function probe(): void { $this->RegisterPropertyBoolean('X', 1); } })->probe();
    throw new LogicException('int accepted as bool');
} catch (TypeError $e) {
    check(true, 'SDK double enforces strict types (RegisterPropertyBoolean with 1 fails)');
}

world();
$m = tile(12345, false);
$expectedTypes = ['bgImage' => 'integer', 'BG_Off' => 'boolean', 'Schriftgroesse' => 'float', 'Bildtransparenz' => 'float',
    'Kachelhintergrundfarbe' => 'integer', 'InfoMenueSchriftfarbe' => 'integer'];
for ($i = 1; $i <= 10; $i++) {
    $expectedTypes += ["Schalter$i" => 'integer', "Schalter{$i}Breite" => 'float', "Schalter{$i}AltName" => 'string'];
}
$expectedTypes = array_slice($expectedTypes, 0, 4, true) + ['Bildanzeige' => 'integer'] + array_slice($expectedTypes, 4, 1, true)
    + ['ButtonVolleBreite' => 'boolean', 'ButtonEckenradius' => 'integer', 'ButtonAbstand' => 'integer', 'ButtonUmbruch' => 'integer']
    + array_slice($expectedTypes, 5, null, true);
foreach (['NameSwitch', 'IconSwitch', 'VarIconSwitch', 'AssoSwitch', 'ColorSwitch'] as $flag) {
    for ($i = 1; $i <= 10; $i++) $expectedTypes["Schalter$i$flag"] = 'boolean';
}
check($m->propertyTypes === $expectedTypes, 'Create registers 91 properties with fixed types (unused SchalterNSchriftgroesse gone, Bildanzeige, SchalterNColorSwitch and the button layout new)');
check($m->properties['BG_Off'] === false && $m->properties['Schalter1NameSwitch'] === true && $m->properties['Schalter10IconSwitch'] === true
    && $m->properties['Schalter1VarIconSwitch'] === false && $m->properties['Schalter10AssoSwitch'] === true,
    'Boolean defaults are real booleans; new instances start without default background');
check($m->properties['Schriftgroesse'] === 16.0 && $m->properties['Bildtransparenz'] === 0.7 && $m->properties['Schalter5Breite'] === 100.0
    && $m->properties['Kachelhintergrundfarbe'] === -1 && $m->properties['InfoMenueSchriftfarbe'] === 0xFFFFFF && $m->properties['bgImage'] === 0,
    'Numeric defaults: font size 16 px, no own tile background color (-1 = transparent)');

$runlevel = 0;
$m->ApplyChanges();
check($m->updates === [] && ($m->messages[0] ?? []) === [IPS_KERNELSTARTED], 'Before KR_READY nothing is sent, only IPS_KERNELSTARTED is subscribed');
$runlevel = KR_READY;
$m->MessageSink(0, 0, IPS_KERNELSTARTED, []);
check(count($m->updates) === 1 && !isset($m->messages[0]), 'IPS_KERNELSTARTED runs ApplyChanges and drops the kernel subscription');
check($m->references === [] && $m->messages === [], 'Nothing selected: no references and no subscriptions on ID 0');
check(latest($m)['hintergrundfarbe'] === 'transparent' && !isset(latest($m)['bgimage']),
    'A new instance shows neither the default background nor an own background color');

// --- Erstaufbau und Payload wie bisher -----------------------------------------------------------------
world();
profile('Switch.Color', [assoc(0, 'Aus', 'Power', 0xFF0000), assoc(1, 'An', 'Bulb', 0x00FF00)], 'Light');
profile('Switch.NoIcon', [assoc(0, 'Aus', '', -1), assoc(1, 'An', '', -1)]);
for ($i = 1; $i <= 10; $i++) variable(100 + $i, true, 'An', 'Schalter ' . $i, 'Switch.Color');
variable(103, false, 'Aus', 'Ventil', 'Switch.NoIcon');
variable(107, true, 'An', 'Tür', 'Switch.Color', '', 'Door');
$m = tile();
for ($i = 1; $i <= 10; $i++) $m->properties["Schalter$i"] = 100 + $i;
$m->properties['Schalter8'] = 999; // gelöschte Variable
$m->properties['Schalter1Breite'] = 120.5;
$m->properties['Schalter2NameSwitch'] = false;
$m->properties['Schalter4AssoSwitch'] = false;
$m->properties['Schalter5IconSwitch'] = false;
$m->properties['Schalter6VarIconSwitch'] = true; // Variable ohne eigenes Icon
$m->properties['Schalter7VarIconSwitch'] = true;
$m->properties['Schalter9AltName'] = 'Neun';
$m->properties['Kachelhintergrundfarbe'] = -1;
$m->properties['Schriftgroesse'] = 1.5;
$m->ApplyChanges();
$state = latest($m);
$expected = [];
for ($i = 1; $i <= 10; $i++) {
    if ($i === 8) continue;
    array_push($expected, "schalter$i", "schalter{$i}breite", "schalter{$i}color");
    if ($i !== 2) $expected[] = "schalter{$i}name";
    if (!in_array($i, [3, 5, 6], true)) $expected[] = "schalter{$i}icon";
    if ($i !== 4) $expected[] = "schalter{$i}asso";
}
array_push($expected, 'hintergrundfarbe', 'infomenueschriftfarbe', 'schriftgroesse', 'transparenz', 'bildanzeige',
    'vollebreite', 'eckenradius', 'abstand', 'umbruch');
for ($i = 1; $i <= 10; $i++) $expected[] = "schalter{$i}altname";
$expected[] = 'bgimage';
check(array_keys($state) === $expected, 'Full update carries the same keys in the same order as before');
check(array_keys(snapshot($m)) === $expected, 'Initial tile state carries the same keys in the same order');
check($state['schalter1'] === 'An' && $state['schalter1breite'] === 120.5 && $state['schalter1color'] === '00FF00'
    && $state['schalter1name'] === 'Schalter 1' && $state['schalter1icon'] === 'Bulb' && $state['schalter1asso'] === 'An',
    'Switch values as before');
check($state['schalter3color'] === '' && $state['schalter7icon'] === 'Door' && $state['schalter9altname'] === 'Neun' && $state['schalter1altname'] === '',
    'Colors, variable icons and alternative names as before');
check($state['hintergrundfarbe'] === 'transparent' && $state['infomenueschriftfarbe'] === '#FFFFFF'
    && (float) $state['schriftgroesse'] === 24.0 && $state['transparenz'] === 0.7, 'Tile settings as before, transparent marker kept, an em font size not yet migrated goes out in px');
check($state['bgimage'] === $defaultUri, 'Default background as before (hook not registered)');
$watched = [101, 102, 103, 104, 105, 106, 107, 999, 109, 110];
check(array_keys($m->references) === $watched && array_keys($m->messages) === $watched
    && array_unique(array_map('json_encode', $m->messages)) === [101 => json_encode([VM_UPDATE])],
    'References and VM_UPDATE only for selected objects');

$m->updates = [];
$m->MessageSink(0, 101, VM_UPDATE, []);
check(count($m->updates) === 2 && json_decode($m->updates[0], true) === ['Schalter1' => 'An'], 'Variable update sends the formatted value first');
check(array_keys(json_decode($m->updates[1], true)) === ['Schalter1Color', 'Schalter1name', 'Schalter1icon', 'Schalter1asso', 'Schalter1AltName'],
    'Then color, name, icon, value and alternative name as before');
$m->updates = [];
$m->MessageSink(0, 102, VM_UPDATE, []);
check(array_keys(json_decode($m->updates[1], true)) === ['Schalter2Color', 'Schalter2icon', 'Schalter2asso', 'Schalter2AltName'],
    'Switch settings apply to updates as before');
$m->updates = [];
$m->MessageSink(0, 555, VM_UPDATE, []);
$m->MessageSink(0, 101, 10505, []);
check($m->updates === [], 'Unrelated senders and messages are ignored');
$m->properties['Schalter4'] = 101;
$m->ApplyChanges();
$m->updates = [];
$m->MessageSink(0, 101, VM_UPDATE, []);
check(count($m->updates) === 4 && json_decode($m->updates[2], true) === ['Schalter4' => 'An'], 'A variable used by two switches updates both');
check(array_keys(json_decode($m->updates[3], true)) === ['Schalter1Color', 'Schalter1name', 'Schalter1icon', 'Schalter1asso', 'Schalter1AltName',
    'Schalter4Color', 'Schalter4name', 'Schalter4icon', 'Schalter4AltName'], 'The second message repeats the first as before');

$m->properties['Schalter1AltName'] = '</script><script>alert(1)</script>';
$m->ApplyChanges();
$document = $m->GetVisualizationTile();
check(str_starts_with($document, $html), 'Tile document is module.html unchanged plus the initial script');
check(substr_count($document, '</script>') === substr_count($html, '</script>') + 1, 'An alternative name cannot close the initial script');
check(snapshot($m)['schalter1altname'] === '</script><script>alert(1)</script>', 'The alternative name arrives unchanged');
variable(110, true, "Ung\xFCltig", "Ung\xFCltig", 'Switch.Color');
$m->ApplyChanges();
check(latest($m)['schalter10name'] === "Ung\u{FFFD}ltig", 'Invalid UTF-8 is replaced instead of losing the whole update');
$m->properties['Schriftgroesse'] = INF;
$m->ApplyChanges();
check(end($m->updates) === '{}' && $m->logs !== [], 'An unencodable update becomes {} with a log entry instead of a TypeError');
$m->properties['Schriftgroesse'] = 1.0;

$m->RequestAction('Schalter1', 1);
check($actions === [[101, false]], 'RequestAction toggles the switch variable');
$actions = [];
$m->RequestAction('Schalter8', 6);
check($actions === [], 'A deleted switch variable is not touched');
$GLOBALS['variables'][102]['action'] = false;
$m->RequestAction('Schalter2', 1);
check($actions === [], 'A variable without action is not switched (no warning in the log)');
foreach (['bgImage', 'Schalter11', 'Schriftgroesse', ''] as $ident) {
    try {
        $m->RequestAction($ident, 1);
        throw new LogicException('Ident accepted');
    } catch (Exception $e) {
        check(str_starts_with($e->getMessage(), 'Invalid ident:') && $actions === [], "Ident \"$ident\" is rejected");
    }
}

// --- Hintergrund über den eigenen Hook -----------------------------------------------------------------
world();
$hookAvailable = true;
$m = tile();
check($m->hooks === ['widgetsimages/12345'] && $m->buffers['ImageHook'] === '1', 'Hook is registered natively in Create');
check($m->attributes['ImageHookToken'] === '', 'No token before ApplyChanges');
$m->ApplyChanges();
$token = $m->attributes['ImageHookToken'];
check(strlen($token) === 32 && ctype_xdigit($token), 'ApplyChanges creates a 128-bit hook token');
$state = snapshot($m);
$version = substr(hash('sha256', $defaultUri), 0, 16);
check($state['bgimage'] === '/hook/widgetsimages/12345?k=bgimage&v=' . $version . '&t=' . $token, 'Default background is sent as versioned hook address');
check(latest($m)['bgimage'] === $state['bgimage'], 'The update message uses the same address');
$document = $m->GetVisualizationTile();
check(!str_contains($document, 'base64'), 'Tile document carries no Base64 image');
check(strlen($document) < strlen($html) + 1000, 'Tile document is module.html plus a small initial script');
$m->ApplyChanges();
check($m->attributes['ImageHookToken'] === $token, 'Token stays stable across ApplyChanges');

$q = query($state['bgimage']);
$body = $m->hook($q);
check($m->status === 200 && $body === $png, 'Hook delivers the background bytes');
check(sentHeader($m, 'Content-Type') === 'image/png' && sentHeader($m, 'Content-Length') === (string) strlen($png), 'Hook sends image type and length');
check(sentHeader($m, 'Cache-Control') === 'private, max-age=31536000, immutable', 'Current version may be cached long, privately');
check(sentHeader($m, 'ETag') === '"' . $version . '"' && sentHeader($m, 'X-Content-Type-Options') === 'nosniff', 'ETag is the version, nosniff is set');
$body = $m->hook($q, ['HTTP_IF_NONE_MATCH' => '"' . $version . '"']);
check($m->status === 304 && $body === '' && sentHeader($m, 'Content-Type') === null, 'Matching If-None-Match answers 304 without body');
$body = $m->hook(['k' => 'bgimage', 'v' => 'veraltet', 't' => $token]);
check($m->status === 200 && $body === $png && sentHeader($m, 'Cache-Control') === 'no-cache', 'Outdated address gets the current content uncached');
$m->hook(['k' => 'bgimage', 'v' => 'veraltet', 't' => $token], ['HTTP_IF_NONE_MATCH' => '"' . $version . '"']);
check($m->status === 200, 'No 304 for an outdated address');
$m->hook(['k' => 'bgimage', 't' => $token]);
check($m->status === 200 && sentHeader($m, 'Cache-Control') === 'no-cache', 'Address without version is not cached');
$rejected = ['wrong token' => ['k' => 'bgimage', 'v' => $version, 't' => str_repeat('0', 32)], 'missing token' => ['k' => 'bgimage', 'v' => $version],
    'empty token' => ['k' => 'bgimage', 't' => ''], 'token as array' => ['k' => 'bgimage', 't' => [$token]]];
foreach ($rejected as $label => $get) {
    $body = $m->hook($get);
    check($m->status === 403 && $body === '' && $m->sent === [], "Hook rejects the request with 403 ($label)");
}
$unknown = ['unknown key' => ['k' => 'schalter1', 't' => $token], 'missing key' => ['t' => $token],
    'key in other case' => ['k' => 'BGIMAGE', 't' => $token], 'key as array' => ['k' => ['bgimage'], 't' => $token]];
foreach ($unknown as $label => $get) {
    $body = $m->hook($get);
    check($m->status === 404 && $body === '' && $m->sent === [], "Hook answers 404 ($label)");
}

image(500, 'media/500.jpg', 'jpeg-bytes-1');
$m->properties['bgImage'] = 500;
$m->ApplyChanges();
$address = latest($m)['bgimage'];
check(str_starts_with($address, '/hook/widgetsimages/12345?k=bgimage&v=') && $address !== $state['bgimage'], 'Own background image gets its own address');
check($m->hook(query($address)) === 'jpeg-bytes-1' && sentHeader($m, 'Content-Type') === 'image/jpeg', 'Hook delivers the own image with its type');
image(500, 'media/500.jpg', 'jpeg-bytes-2');
$m->ApplyChanges();
$changed = latest($m)['bgimage'];
check($changed !== $address && $m->hook(query($changed)) === 'jpeg-bytes-2', 'Changed image content gets a new address');
check($m->hook(query($address)) === 'jpeg-bytes-2' && sentHeader($m, 'Cache-Control') === 'no-cache', 'The old address delivers the new content uncached');
image(500, 'media/500.JPG', 'jpeg-bytes-3');
$m->ApplyChanges();
check(!isset(latest($m)['bgimage']), 'Unsupported file name stays without background as before');
$m->hook(['k' => 'bgimage', 't' => $token]);
check($m->status === 404, 'Hook answers 404 while no background is shown');

// --- Rückfall ohne Hook --------------------------------------------------------------------------------
world();
image(500, 'media/500.jpg', 'jpeg-bytes');
$n = tile(12346);
$n->ApplyChanges();
check($n->hooks === ['widgetsimages/12346'] && ($n->buffers['ImageHook'] ?? null) === '', 'An unregistered hook is remembered as inactive');
check(latest($n)['bgimage'] === $defaultUri && snapshot($n)['bgimage'] === $defaultUri, 'Without hook the default background stays embedded exactly as before');
check($n->attributes['ImageHookToken'] === '', 'Without hook no token is created');
$n->properties['bgImage'] = 500;
$n->ApplyChanges();
check(latest($n)['bgimage'] === 'data:image/jpeg;base64,' . base64_encode('jpeg-bytes'), 'Without hook the own image stays embedded exactly as before');
$body = $n->hook(['k' => 'bgimage', 't' => '']);
check($n->status === 403 && $body === '', 'Without hook the endpoint answers nothing');

// --- Bilder über der Ausgabegrenze bleiben eingebettet -------------------------------------------------
world();
$hookAvailable = true;
$options['ScriptOutputBufferLimit'] = 32768; // kleiner als der Standard-Hintergrund
$m = tile();
$m->ApplyChanges();
check(latest($m)['bgimage'] === $defaultUri && snapshot($m)['bgimage'] === $defaultUri, 'Default background above the hook output limit stays embedded');
$options['ScriptOutputBufferLimit'] = 1024 + 3000; // 3000 Byte Nutzlast
image(500, 'big.png', str_repeat('x', 3000));
$m->properties['bgImage'] = 500;
$m->ApplyChanges();
check(str_starts_with(latest($m)['bgimage'], '/hook/widgetsimages/12345?k=bgimage&v='), 'Image exactly at the limit goes through the hook');
image(500, 'big.png', str_repeat('x', 3001));
$m->ApplyChanges();
check(latest($m)['bgimage'] === 'data:image/png;base64,' . base64_encode(str_repeat('x', 3001)), 'One byte above the limit stays embedded');
unset($options['ScriptOutputBufferLimit']);
$m->ApplyChanges();
check(str_starts_with(latest($m)['bgimage'], '/hook/'), 'With the factory limit (1 MiB) it goes through the hook again');

// --- Kein Hintergrund wird kodiert, wenn keiner angezeigt wird -----------------------------------------
world();
variable(101, true, 'An', 'Licht');
$m = tile();
$m->properties['BG_Off'] = false;
$m->properties['Schalter1'] = 101;
$m->ApplyChanges();
$state = snapshot($m);
check(!isset(latest($m)['bgimage']) && !isset($state['bgimage']), 'Without background the payload carries no bgimage key, as before');
check($m->defaultEncodings === 0 && $mediaContentCalls === 0, 'Without background nothing is read or encoded (update and tile)');
$m->updates = [];
$m->MessageSink(0, 101, VM_UPDATE, []);
check(count($m->updates) === 2 && $m->defaultEncodings === 0 && $mediaContentCalls === 0, 'Variable updates never encode the background');
$m->properties['BG_Off'] = true;
$m->ApplyChanges();
check($m->defaultEncodings === 1 && latest($m)['bgimage'] === $defaultUri, 'A shown default background is encoded once per full update');
$m->MessageSink(0, 101, VM_UPDATE, []);
check($m->defaultEncodings === 1, 'Variable updates do not encode the shown background either');
foreach (['own.png' => [MEDIATYPE_IMAGE, 1], 'own.svg' => [MEDIATYPE_IMAGE, 0], 'not-an-image.png' => [0, 0]] as $file => [$type, $reads]) {
    image(500, $file, 'own', $type);
    $m->properties['bgImage'] = 500;
    $m->defaultEncodings = 0;
    $mediaContentCalls = 0;
    $m->ApplyChanges();
    check($m->defaultEncodings === 0 && $mediaContentCalls === $reads && isset(latest($m)['bgimage']) === ($reads === 1),
        "Selected media $file: default background not encoded, media read only if shown");
}
world();
$hookAvailable = true;
$m = tile();
$m->ApplyChanges();
$m->defaultEncodings = 0;
$m->hook(['k' => 'bgimage', 't' => str_repeat('f', 32)]);
$m->hook(['k' => 'schalter1', 't' => $m->attributes['ImageHookToken']]);
check($m->defaultEncodings === 0, 'Rejected hook requests encode nothing');

// --- VM_UPDATE nur bei geänderter Nachricht (Wert oder Anzeigetext) ------------------------------------
$zeilen = nachrichtenfilter();
foreach ($zeilen as [$label, $erwartet, $ist]) {
    check($ist === $erwartet, $label . ' (' . $ist . ' messages)');
}
$repo = escapeshellarg(dirname(__DIR__));
exec('git -C ' . $repo . ' cat-file -e ' . escapeshellarg(VOR_FILTER . '^{commit}') . ' 2>/dev/null', $unused, $gitCode);
if ($gitCode !== 0) {
    echo 'SKIP: ' . VOR_FILTER . ' not available, no counter-check of the message filter' . PHP_EOL;
} else {
    // module.php und module.html des früheren Stands in ein Temp-Verzeichnis, dort im eigenen Prozess
    $dir = sys_get_temp_dir() . '/widgets-test-' . bin2hex(random_bytes(6));
    mkdir($dir . '/Widgets', 0700, true);
    foreach (['module.php', 'module.html'] as $datei) {
        file_put_contents($dir . '/Widgets/' . $datei,
            (string) shell_exec('git -C ' . $repo . ' show ' . escapeshellarg(VOR_FILTER . ':Widgets/' . $datei)));
    }
    [$code, $json] = unterprozess($dir . '/Widgets/module.php', 'nachrichtenfilter');
    foreach (['module.php', 'module.html'] as $datei) {
        unlink($dir . '/Widgets/' . $datei);
    }
    rmdir($dir . '/Widgets');
    rmdir($dir);
    $vorher = $code === 0 ? json_decode($json, true, 512, JSON_THROW_ON_ERROR) : [];
    $fallend = array_column(array_filter($vorher, static fn (array $z): bool => $z[1] !== $z[2]), 0);
    $still = array_column(array_filter($zeilen, static fn (array $z): bool => $z[1] === 0), 0);
    check($code === 0 && $still !== [] && $fallend === $still,
        'Counter-check: without the filter (' . VOR_FILTER . ') exactly the ' . count($still) . ' checks expecting no message fail');
}

// --- Farbe und Icon aus Darstellungen ------------------------------------------------------------------
world();
profile('Versteckt', [assoc(1, 'x', 'Bulb', 0xFF0000)], 'Bulb');
$d = tile(12500);
$stil = static function (mixed $wert, array $darstellung, string $profil = '') use ($d): array {
    variable(20500, $wert, 'Text', 'Darstellung', $profil);
    $GLOBALS['variables'][20500]['presentation'] = $darstellung;
    $d->properties['Schalter1'] = 20500;
    $d->ApplyChanges();
    $voll = latest($d);
    return [$voll['schalter1color'], $voll['schalter1icon'] ?? null];
};
$aufzaehlung = ['PRESENTATION' => '{52D9E126-D7D2-2CBB-5E62-4CF7BA7C5D82}', 'ICON' => '', 'OPTIONS' => json_encode([
    ['Value' => 0, 'Caption' => 'Aus', 'Color' => -1, 'IconActive' => false, 'IconValue' => ''],
    ['Value' => 1, 'Caption' => 'An', 'Color' => 0x0080FF, 'IconActive' => true, 'IconValue' => 'person-walking'],
])];
check($stil(1, $aufzaehlung, 'Versteckt') === ['0080FF', 'person-walking'], 'Enumeration: color and icon of the matching option (a profile underneath does not count)');
check($stil(0, $aufzaehlung) === ['', null], 'Enumeration option without color and icon: no color, no icon');
$wertanzeige = ['PRESENTATION' => '{3319437D-7CDE-699D-750A-3C6A3841FA75}', 'ICON' => 'bolt', 'OPTIONS' => json_encode([
    ['Value' => true, 'Caption' => 'An', 'ColorActive' => false, 'ColorValue' => 0x00FF00, 'IconActive' => false, 'IconValue' => 'acorn'],
    ['Value' => false, 'Caption' => 'Aus', 'ColorActive' => true, 'ColorValue' => 0xF55243, 'IconActive' => true, 'IconValue' => 'person-walking'],
])];
check($stil(true, $wertanzeige) === ['', 'bolt'], 'Value presentation: inactive color and icon of an option do not count, icon of the presentation instead');
check($stil(false, $wertanzeige) === ['F55243', 'person-walking'], 'Value presentation: active color and icon of an option');
$intervalle = ['PRESENTATION' => '{3319437D-7CDE-699D-750A-3C6A3841FA75}', 'ICON' => '', 'INTERVALS_ACTIVE' => true, 'INTERVALS' => json_encode([
    ['IntervalMinValue' => 0, 'IntervalMaxValue' => 20, 'ColorActive' => true, 'ColorValue' => -1, 'IconActive' => false, 'IconValue' => ''],
    ['IntervalMinValue' => 21, 'IntervalMaxValue' => 100, 'ColorActive' => true, 'ColorValue' => 0x00FF00, 'IconActive' => true, 'IconValue' => 'plug'],
])];
check($stil(53, $intervalle) === ['00FF00', 'plug'] && $stil(5, $intervalle) === ['', null], 'Value presentation with intervals: color and icon of the interval the value lies in');
check($stil(53, ['INTERVALS_ACTIVE' => false] + $intervalle) === ['', null], 'Inactive intervals do not count');
$schalter = ['PRESENTATION' => '{60AE6B26-B3E2-BDB1-A3A9-BE232C2A4A7C}', 'ICON_TRUE' => 'lightbulb-on', 'ICON_FALSE' => 'lightbulb', 'USE_ICON_FALSE' => true];
check($stil(false, $schalter) === ['', 'lightbulb'] && $stil(true, $schalter) === ['', 'lightbulb-on']
    && $stil(false, ['USE_ICON_FALSE' => false] + $schalter) === ['', 'lightbulb-on'], 'Switch: icon for on, own icon for off only with USE_ICON_FALSE');
$d->MessageSink(0, 20500, VM_UPDATE, []);
check(json_decode(end($d->updates), true)['Schalter1Color'] === '' && json_decode(end($d->updates), true)['Schalter1icon'] === 'lightbulb-on',
    'Value changes use the presentation as well');

// --- Kachel: Farbe, Icon-Container, Zurücksetzen ------------------------------------------------------
check(preg_match_all('~<span class="hidden" id="schalter(\d+)icon"~', $html) === 10 && !str_contains($html, '<img class="hidden" id="schalter'),
    'All ten icons sit in a container: the icon block replaces the <i> without keeping its id');
check(str_contains($html, "'#' + wert") && str_contains($html, "removeProperty('--schalter' + n + 'color')"),
    'The tile turns the hex color into a CSS color and removes it when empty');
check(str_contains($html, "schluessel.indexOf('hintergrundfarbe') >= 0") && str_contains($html, 'function resetSchalter(n)'),
    'A full update resets all switches first, so switched-off parts disappear');

// --- Schriftgröße in px, Umrechnung aus 1.0.x ---------------------------------------------------------
$mig = tile(12600);
$umgerechnet = json_decode($mig->Migrate(json_encode(['configuration' => ['Schriftgroesse' => 1.5, 'Schalter1' => 0], 'attributes' => []])), true);
check($umgerechnet['configuration'] === ['Schriftgroesse' => 24.0, 'Schalter1' => 0] && $umgerechnet['attributes'] === []
    && str_contains($mig->Migrate(json_encode(['configuration' => ['Schriftgroesse' => 1.0], 'attributes' => new stdClass()])), '"Schriftgroesse":16.0'),
    'Migrate converts an em font size from 1.0.x to px once (1.5 em = 24 px, 1 em = 16 px), the rest stays');
check($mig->Migrate(json_encode(['configuration' => ['Schriftgroesse' => 16.0], 'attributes' => []])) === ''
    && $mig->Migrate(json_encode(['configuration' => [], 'attributes' => []])) === '', 'Migrate changes nothing for px values or without the property');
check(str_contains($html, "wert + 'px'") && !str_contains($html, "wert + 'rem'"), 'The tile sets the font size in px');

// --- Bildanzeige und Variablen-Farbe ------------------------------------------------------------------
world();
profile('Switch.Color', [assoc(0, 'Aus', 'Power', 0xFF0000), assoc(1, 'An', 'Bulb', 0x00FF00)], 'Light');
variable(101, true, 'An', 'Licht', 'Switch.Color');
$e = tile(12700);
$e->properties['Schalter1'] = 101;
$e->ApplyChanges();
check($e->properties['Bildanzeige'] === 0 && latest($e)['bildanzeige'] === 0 && $e->properties['Schalter3ColorSwitch'] === true
    && latest($e)['schalter1color'] === '00FF00', 'Defaults: image fills the tile as before, switches use the variable color');
$e->properties['Bildanzeige'] = 3;
$e->properties['Schalter1ColorSwitch'] = false;
$e->ApplyChanges();
check(latest($e)['bildanzeige'] === 3 && latest($e)['schalter1color'] === '', 'Image display and switched-off variable color reach the open tile with the full update');
$GLOBALS['variables'][101]['value'] = false;
$GLOBALS['variables'][101]['formatted'] = 'Aus';
$e->MessageSink(0, 101, VM_UPDATE, [false, true, true, 1]);
check(json_decode(end($e->updates), true)['Schalter1Color'] === '', 'Value changes keep the switched-off variable color');
check(str_contains($html, "case 'bildanzeige'") && str_contains($html, '/ var(--bild-groesse, cover)') && !preg_match('~background-size:\s*cover~', $html),
    'The tile maps the image display to background size and position; cover stays the fallback');
$felder = (string) file_get_contents(__DIR__ . '/../Widgets/form.json');
check(substr_count($felder, 'ColorSwitch"') === 10 && str_contains($felder, '"name": "Bildanzeige"'), 'Form offers the image display and a color switch per button');

// --- Ränder aus der Visu ------------------------------------------------------------------------------
check(str_contains($html, "['margintop', '--rand-oben']") && str_contains($html, "['marginside', '--rand-seite']")
    && str_contains($html, "['marginbottom', '--rand-unten']") && !str_contains($html, 'margin-top: 40px'),
    'Tile takes its margins from the tile address instead of a fixed 40 px');

// --- Button-Layout ------------------------------------------------------------------------------------
world();
$l = tile(12345, false);
$l->ApplyChanges();
$voll = latest($l);
check($voll['vollebreite'] === false && $voll['eckenradius'] === 5 && $voll['abstand'] === 10 && $voll['umbruch'] === 0,
    'Button layout defaults keep the look up to 1.0.x (own width, 5 px radius, 10 px spacing, wrap)');
$l->properties['ButtonVolleBreite'] = true;
$l->properties['ButtonEckenradius'] = 20;
$l->properties['ButtonAbstand'] = 0;
$l->properties['ButtonUmbruch'] = 1;
$l->ApplyChanges();
$voll = latest($l);
check($voll['vollebreite'] === true && $voll['eckenradius'] === 20 && $voll['abstand'] === 0 && $voll['umbruch'] === 1,
    'Button layout reaches the open tile with the full update');
check(str_contains($html, "classList.toggle('vollbreite', wert === true)") && str_contains($html, "classList.toggle('scrollen', wert === 1)")
    && str_contains($html, 'border-radius: var(--eckenradius, 5px)') && str_contains($html, 'margin: calc(var(--abstand, 10px) * 0.8) calc(var(--abstand, 10px) / 2)'),
    'Tile applies full width, scrolling, corner radius and spacing');
check(str_contains($html, 'scrollbar-width: none') && str_contains($html, '::-webkit-scrollbar') && str_contains($html, "addEventListener('wheel'"),
    'Scrolling hides the scrollbar and follows the mouse wheel');
check(str_contains($html, '.scrollen.ueberlauf .maindiv1') && str_contains($html, '.scrollen.ueberlauf .menueleisterechts') && str_contains($html, 'function pruefeUeberlauf()')
    && str_contains($html, 'leiste.parentElement.clientWidth') && str_contains($html, 'new ResizeObserver(pruefeUeberlauf)'),
    'While buttons must scroll, they run to both tile edges; the margins return once they fit with them');
check(str_contains($html, 'padding: max(7px, 0.15em) max(7px, 0.5em);') && !preg_match('~^\s*padding: 7px;~m', $html),
    'Button padding grows with the font size (7/8 px at 16 px as before)');
check(str_contains($html, 'text-overflow: ellipsis;') && substr_count($html, '<span class="schaltertext">') === 10 && !str_contains($html, '<p class="hidden" id="schalter') && str_contains($html, '/* nie breiter als die Kachel: zu langer Text endet mit …')
    && substr_count($html, '--mindestbreite: var(--schalter') === 10 && str_contains($html, 'min-width: min(var(--mindestbreite, 0px), calc(100% - var(--abstand, 10px)));') && str_contains($html, 'max-width: calc(100% - var(--abstand, 10px));'),
    'Too long button content ends with an ellipsis instead of running out of the tile');
check(str_contains($html, "flex-shrink: 0;\n            min-width: var(--mindestbreite, 0px);\n            max-width: none;")
    && str_contains($html, '.scrollen.vollbreite .menueleisterechts > button'),
    'While scrolling, buttons keep their full text (no ellipsis), also with full width');
foreach (['ButtonVolleBreite', 'ButtonEckenradius', 'ButtonAbstand', 'ButtonUmbruch'] as $feld) {
    check(str_contains($felder, '"name": "' . $feld . '"'), "Form offers $feld");
}

echo 'OK' . PHP_EOL;
