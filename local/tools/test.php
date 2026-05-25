<?php
$client = new SoapClient("http://10.78.0.134/gis_fl/ws/FLLKExchange.1cws?wsdl");
$dates = $client->__soapCall("get_list_date", array(array(
    "LSNumber" => '250000091016',
    "DivisionCode" => 'OSE202',
    "task_res" => 0,
    'type' => 0,
    'type_code' => '3'
)));
echo '<pre>';
print_r($dates);