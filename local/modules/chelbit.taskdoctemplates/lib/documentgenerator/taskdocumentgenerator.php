<?php

namespace ChelBit\TaskDocTemplates\DocumentGenerator;

use Bitrix\Main\ArgumentException;
use Bitrix\Main\NotImplementedException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use PhpOffice\PhpWord\Escaper\RegExp;
use PhpOffice\PhpWord\Exception\Exception;
use function count;

class TaskDocumentGenerator extends documentGenerator
{


    public function __construct(
        private readonly int $taskId,
        private array $data,
        private int $templateFileId,
    ) {
        try {
            parent::__construct($templateFileId);
        } catch (\Exception $e) {
            \ChelBit\TaskDocTemplates\Logger::write(LOG_ERR, 'Ошибка инициализации');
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
    public function Run($path): bool
    {
        if (!$this->isLoad || empty($path)) {
            return false;
        }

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

        $this->clearVariables();
        return $this->saveForBITRIX($path);
    }

    /**
     * Запуск генерации в строку
     * @throws NotImplementedException
     * @throws ObjectPropertyException
     * @throws ArgumentException
     * @throws SystemException
     * @throws \Exception
     */
    public function RunForString(string $str): bool
    {
        if (empty($str)) {
            return false;
        }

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

        $this->clearVariables();
        return $this->saveForString($str);
    }

    /**
     * Saves the result document.
     *
     * @return string
     */
    public function saveToString(string $str)
    {


        return ;
    }
}
