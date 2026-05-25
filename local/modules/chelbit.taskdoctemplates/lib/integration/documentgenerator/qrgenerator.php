<?php

namespace ChelBit\Arrival\QrGenerator;

use Bitrix\Main\ArgumentException;
use Bitrix\Main\NotImplementedException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use ChelBit\Arrival\Helper;
use QRcode\QRcode;
use QRcode\QRstr;
use function count;

class QrGenerator extends documentGenerator
{
    public function __construct(
        private readonly int $dealID,
        private array $data,

        int $storageByUserId = 1,
        string $path = '/Служебное/qr-code.docx',
        string $targetUser = "user_0"
    ) {
        try {
            parent::__construct($storageByUserId, $path, $targetUser);
        } catch (\Exception $e) {
            $this->sendNotification($e->getMessage(), 'Ошибка инициализации');
        }
    }

    /**
     * Запуск генерации документа
     * @throws NotImplementedException
     * @throws ObjectPropertyException
     * @throws ArgumentException
     * @throws SystemException
     * @throws \Exception
     */
    public function Run(): bool
    {
        if (!$this->isLoad) {
            return false;
        }
        
        $documentTitle = 'qr-' . $this->data['DEAL']['data']['ID'] . '-' . $this->data['PRODUCT']['data']['ID'];

        $this->generateQR(
            Helper::getDealLinkTemplate($this->data['DEAL']['data']['ID']),
            Helper::$QR_DEAL,
        );
        $this->generateQR(
            Helper::getProductLinkTemplate($this->data['PRODUCT']['data']['ID']),
            Helper::$QR_PRODUCT,
        );

        $this->data['QR'] = [
            'data' => [
                'DEAL' => Helper::$QR_DEAL,
                'PRODUCT' => Helper::$QR_PRODUCT
            ],
            'fields' => [
                'DEAL' => ['TYPE' => 'png'],
                'PRODUCT' => ['TYPE' => 'png']
            ]
        ];

        foreach ($this->getVariables() as $variable) {
            if (!(count($variable['path']) == 2 && $variable['path'][0] !== '')) {
                continue;
            }
            
            if (empty($this->data[$variable['path'][0]]['data'][$variable['path'][1]])) {
                continue;
            }

            if (!isset($this->data[$variable['path'][0]]['data'][$variable['path'][1]])) {
                continue;
            }

            if ($this->data[$variable['path'][0]]['fields'][$variable['path'][1]]['TYPE'] == 'png') {
                $this->setImageValue($variable['key'], [
                    'path' => $this->data[$variable['path'][0]]['data'][$variable['path'][1]],
                    'width' => 150,
                    'height' => 150
                ]);

                continue;
            }

            $this->arSetValue([
                $this->data[$variable['path'][0]]['data'][$variable['path'][1]],
                $this->data[$variable['path'][0]]['fields'][$variable['path'][1]]
            ], $variable);
        }
        
//        if (count($this->getVariables()) > 0) {
//            throw new \Exception("В документе $documentTitle заполнены не все поля!");
//        }
        
        $this->clearVariables();
        $this->saveForBITRIX($documentTitle, $this->dealID);

        unlink(Helper::$QR_DEAL);
        unlink(Helper::$QR_PRODUCT);

        return true;
    }

    /**
     * Генерирует файл QR-кода
     * @param $internalLink
     * @param $file
     * @return void
     */
    private function generateQR($internalLink, $file): void
    {
        QRcode::png(
            $_SERVER['HTTP_HOST'] . $internalLink,
            $file,
            QRstr::QR_ECLEVEL_L,
            4, 2
        );
    }
}
