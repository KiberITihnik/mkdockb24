<?php
return [
    'controllers' => [
        'value' => [
            'defaultNamespace' => '\\ChelBit\\OracleIntegration\\Controller',
        ],
        'readonly' => true,
    ],
    'loggers' => [
        'value' => [
            'crypt' => [
                'className' => '\\Chelbit\\OracleIntegration\\Logger',
                'constructorParams' => [$_SERVER["DOCUMENT_ROOT"].'/upload/'.(new \DateTime())->format('d.m.Y').'.log'],
            ],
        ],
        'readonly' => true,
    ],
];