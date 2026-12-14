<?php
function requestCBR($method, $params)
{
    static $client;
    if (!$client) {
        $options = [
            'location' => 'https://www.cbr.ru/DailyInfoWebServ/DailyInfo.asmx',
            'connection_timeout' => 15,
            'cache_wsdl' => WSDL_CACHE_NONE
        ];
        $proxy = parse_url(getenv('HTTPS_PROXY') ?: getenv('https_proxy') ?: '');
        if (isset($proxy['host'], $proxy['port'])) {
            $options['proxy_host'] = $proxy['host'];
            $options['proxy_port'] = $proxy['port'];
        }
        $client = new SoapClient(__DIR__ . '/cbr.wsdl', $options);
    }

    $response = $client->$method($params);
    $result = $response->{$method . 'Result'};
    $xml = simplexml_load_string($result->any, 'SimpleXMLElement', LIBXML_NONET);
    if ($xml === false) {
        throw new SoapFault('Server', 'Ошибка XML от ЦБ');
    }
    return $xml;
}
