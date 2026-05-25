<?php
return [
    'controllers' => [
        'value' => [
            'defaultNamespace' => '\\ChelBit\\TaskDocTemplates\\Controller',
        ],
        'readonly' => true,
    ],
    'loggers' => [
        'value' => [
            'crypt' => [
                'className' => '\\Chelbit\\TaskDocTemplates\\Logger',
                'constructorParams' => [$_SERVER["DOCUMENT_ROOT"].'/upload/'.(new \DateTime())->format('d.m.Y').'.log'],
            ],
        ],
        'readonly' => true,
    ],
];