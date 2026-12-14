<?php
$client = new SoapClient(null, [
    'location' => 'http://127.0.0.1:' . (getenv('CBR_PORT') ?: 8000) . '/server.php',
    'uri' => 'urn:currencies'
]);

try {
    if ($argc === 1) {
        echo $client->getValutes(), PHP_EOL;
    } elseif ($argc === 4) {
        echo $client->getValute(strtoupper($argv[1]), $argv[2], $argv[3]), PHP_EOL;
    } else {
        exit("Пример запуска php client.php R01235 2023-03-01 2023-03-15\n");
    }
} catch (SoapFault $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
