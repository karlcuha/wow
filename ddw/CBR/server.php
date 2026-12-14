<?php
require __DIR__ . '/cbr.php';
date_default_timezone_set('Europe/Moscow');
ini_set('display_errors', '0');

function getValutes()
{
    $rates = requestCBR('GetCursOnDateXML', ['On_date' => date('Y-m-d') . 'T00:00:00']);
    $list = requestCBR('EnumValutesXML', ['Seld' => false]);

    $codes = [];
    foreach ($list->children() as $item) {
        $symbol = trim((string)$item->VcharCode);
        if ($symbol !== '') {
            $codes[$symbol] = trim((string)$item->Vcode);
        }
    }

    $data = [];
    foreach ($rates->children() as $rate) {
        $symbol = trim((string)$rate->VchCode);
        if (empty($codes[$symbol])) {
            throw new SoapFault('Server', 'Не найден код валюты ' . $symbol);
        }
        $data[] = [
            'code' => $codes[$symbol],
            'name' => trim((string)$rate->Vname),
            'value' => (float)$rate->Vcurs
        ];
    }
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

function getValute($code, $from, $to)
{
    foreach ([$from, $to] as $date) {
        $day = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$day || $day->format('Y-m-d') !== $date) {
            throw new SoapFault('Client', 'Укажите дату в формате ГГГГ-ММ-ДД');
        }
    }
    if ($from > $to || !preg_match('/^R[0-9]{5}[A-Z]?$/D', $code)) {
        throw new SoapFault('Client', 'Проверьте код валюты и порядок дат');
    }

    $rates = requestCBR('GetCursDynamicXML', [
        'FromDate' => $from . 'T00:00:00',
        'ToDate' => $to . 'T00:00:00',
        'ValutaCode' => $code
    ]);
    $data = [];
    foreach ($rates->children() as $rate) {
        $data[] = [
            'date' => (new DateTime($rate->CursDate))->format('d.m.Y'),
            'value' => (float)$rate->Vcurs
        ];
    }
    return json_encode($data, JSON_THROW_ON_ERROR);
}

$server = new SoapServer(null, ['uri' => 'urn:currencies']);
$server->addFunction(['getValutes', 'getValute']);
$server->handle();
