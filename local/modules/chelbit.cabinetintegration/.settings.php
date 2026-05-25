<?php
return [
    'controllers' => [
        'value' => [
            'defaultNamespace' => '\\ChelBit\\CabinetIntegration\\Controller',
        ],
        'readonly' => true,
    ],
    'loggers' => [
        'value' => [
            'cabinet' => [
                'className' => '\\Chelbit\\CabinetIntegration\\Logger',
                'constructorParams' => [$_SERVER["DOCUMENT_ROOT"].'/upload/lk_fl_log/'.(new \DateTime())->format('d.m.Y').'.log'],
            ],
        ],
        'readonly' => true,
    ],
];