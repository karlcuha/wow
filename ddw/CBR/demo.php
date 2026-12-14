<?php
if (PHP_SAPI !== 'cli') exit;
if (PHP_VERSION_ID < 80100) exit("Нужен PHP 8.1 или новее\n");

$php = [PHP_BINARY];
if (PHP_OS_FAMILY === 'Windows' && (!extension_loaded('soap') || !extension_loaded('openssl'))) {
    $php[] = '-d';
    $php[] = 'extension_dir=' . dirname(PHP_BINARY) . '/ext';
    foreach (['soap', 'openssl'] as $module) {
        if (!extension_loaded($module)) {
            $php[] = '-d';
            $php[] = 'extension=' . $module;
        }
    }
}
$check = 'exit(extension_loaded("soap") && extension_loaded("openssl") && extension_loaded("simplexml") ? 0 : 1);';
$streams = [STDIN, STDOUT, STDERR];
if (proc_close(proc_open([...$php, '-r', $check], $streams, $pipes)) !== 0) {
    exit("Проверьте расширения PHP soap, openssl и simplexml\n");
}

$socket = stream_socket_server('tcp://127.0.0.1:0');
if (!$socket) exit("Не удалось открыть локальный порт\n");
$address = stream_socket_get_name($socket, false);
fclose($socket);
putenv('CBR_PORT=' . explode(':', $address)[1]);
$server = proc_open([...$php, '-S', $address], $streams, $pipes, __DIR__);
if (!$server) exit("Сервер не запустился\n");
$status = 0;
try {
    for ($i = 0; $i < 100; $i++) {
        usleep(50000);
        $ready = @stream_socket_client('tcp://' . $address, $errno, $error, 0.2);
        if ($ready) {
            fclose($ready);
            break;
        }
    }
    if (!$ready) throw new RuntimeException('Сервер не отвечает');
    foreach ([[], ['R01235', '2023-03-01', '2023-03-15']] as $args) {
        echo $args ? "\nКурс доллара за 1–15 марта 2023 года\n" : "Курсы на сегодня\n";
        $client = proc_open([...$php, 'client.php', ...$args], [STDIN, ['pipe', 'w'], STDERR], $pipes, __DIR__);
        echo stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        if (proc_close($client) !== 0) $status = 1;
    }
} finally {
    proc_terminate($server);
    proc_close($server);
}
exit($status);
