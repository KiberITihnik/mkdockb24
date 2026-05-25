<?php
return [
    'controllers' => [
        'value' => [
            'defaultNamespace' => '\\ChelBit\\CryptoIntegration\\Controller',
        ],
        'readonly' => true,
    ],
    'loggers' => [
        'value' => [
            'crypt' => [
                'className' => '\\Chelbit\\CryptoIntegration\\Logger',
                'constructorParams' => [$_SERVER["DOCUMENT_ROOT"].'/upload/'.(new \DateTime())->format('d.m.Y').'.log'],
            ],
        ],
        'readonly' => true,
    ],
];