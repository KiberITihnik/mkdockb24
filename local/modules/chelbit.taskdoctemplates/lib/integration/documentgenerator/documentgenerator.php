<?php

namespace ChelBit\Arrival\QrGenerator;

use Bitrix\Crm\Entity\Contact;
use Bitrix\Crm\EntityRequisite;
use Bitrix\Disk\Driver;
use Bitrix\Disk\Internals\FileTable;
use Bitrix\Disk\Internals\FolderTable;
use Bitrix\Disk\Storage;
use Bitrix\DocumentGenerator\Document;
use Bitrix\DocumentGenerator\Integration\Disk\ProxyType;
use Bitrix\DocumentGenerator\Template;
use Bitrix\Location\Entity\Address;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\IO\File;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\NotImplementedException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\Result;
use Bitrix\Main\SystemException;
use Bitrix\Main\UserTable;
use CCrmOwnerType;
use CCurrencyLang;
use CFile;
use CIMNotify;
use CUser;
use CUserFieldEnum;
use Exception;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;
use function FormatDate;
use function MakeTimeStamp;
use const IM_NOTIFY_SYSTEM;

abstract class documentGenerator extends TemplateProcessor
{

    protected const Debug = false;

    public bool $isLoad = false;

    /**
     * ID пользователя запустившего бизнес-процесс
     *
     * @var int
     */
    protected int $targetUser = 0;
    /**
     * Тег для группировки нотификаций
     *
     * @var String
     */
    protected string $notifyTAG = '';

    private array $cacheParseField = [];


    /**
     * @throws LoaderException
     * @throws ArgumentException
     * @throws SystemException
     */
    public function __construct($storageByUserId, $path, $user = 'user_0')
    {
        
        Loader::includeModule('disk');
        Loader::includeModule('im');
        Loader::includeModule('documentgenerator');
        Loader::includeModule('currency');
        Settings::setTempDir(__DIR__ . '/temp');
        
        $this->targetUser = (int)explode('_', $user)[1];
        $driver = Driver::getInstance();

        $storage = $driver->getStorageByUserId($storageByUserId);
        $folder = $storage->getRootObject();
        $pathTemplateSplit = explode('/', $path);

        $documentTemplate = null;
        try {
            foreach ($pathTemplateSplit as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if (($key + 1) != count($pathTemplateSplit)) {
                    if (!$folder) {
                        break;
                    }

                    $folder = $folder->getChild(['=NAME' => $value, 'TYPE' => FolderTable::TYPE_FOLDER]);
                    continue;

                }

                $file = $folder->getChild(['=NAME' => $value, 'TYPE' => FileTable::TYPE_FILE]);
                if ($file) {
                    $documentTemplate = $_SERVER['DOCUMENT_ROOT'] . CFile::GetByID($file->getFileId())->arResult[0]['SRC'];

                    break;
                }
            }

            if (is_null($documentTemplate)) {
                $this->sendNotification('Не удалось найти файл шаблона!', 'Ошибка');
            } else {
                try {
                    parent::__construct($documentTemplate);
                    $this->isLoad = true;
                } catch (Exception $e) {
                    $this->sendNotification('Не удалось загрузить файл шаблона!', 'Ошибка');
                }
            }
        } catch (Exception $e) {
            $this->sendNotification('Ошибка при поиске файла шаблона!', 'Ошибка');
        }
        
    }

    /**
     * Отправка уведомления пользователю
     *
     * @param $text
     * @param string $title
     * @param int $type
     * @return void
     */
    protected function sendNotification($text, string $title = '', int $type = IM_NOTIFY_SYSTEM): void
    {
        if (empty($title)) {
            return;
        }

        if (empty($this->targetUser)) {
            return;
        }
        $r = \Psr\Http\Message\StreamInterface::class;
        $text = "<b>$title</b>" . PHP_EOL . $text;

        if (empty($this->notifyTAG)) {
            $this->notifyTAG = md5(__CLASS__ . microtime());
        }
        CIMNotify::Add([
            "TO_USER_ID" => $this->targetUser,
            "NOTIFY_MESSAGE" => $text,
            "NOTIFY_TAG" => $this->notifyTAG,
            "NOTIFY_TYPE" => $type,
        ]);

    }

    /**
     * @throws NotImplementedException
     * @throws Exception
     */
    protected function saveForBITRIX($fileName, $entityId, $entityTypeId = null): Result
    {
        $this->saveAs($this->tempDocumentFilename . '.docx');

        $storage = Storage::load([
                'MODULE_ID' => 'documentgenerator',
                'ENTITY_TYPE' => ProxyType::className(),
                'ENTITY_ID' => 'documentgenerator',
            ], ['ROOT_OBJECT']);
        $file = $storage->uploadFile(CFile::MakeFileArray($this->tempDocumentFilename . '.docx'), [
                'NAME' => md5(microtime()),
                'CREATED_BY' => $this->targetUser,
            ]);

        $obAddWordRes = \Bitrix\DocumentGenerator\Model\FileTable::add([
            'STORAGE_TYPE' => 'Bitrix\DocumentGenerator\Storage\Disk',
            'STORAGE_WHERE' => $file['ID']
        ]);
        
        //TODO: нужно, видимо, выбрать ненужный шаблон. На тесте работало с несуществующим шаблоном
        $template = Template::loadById(24);
        $template->setSourceType('bitrix\\crm\\integration\\documentgenerator\\dataprovider\\' . (is_null($entityTypeId) ? 'deal' : 'dynamic' . $entityTypeId));
        
        $result = Document::upload($template, $entityId, $fileName, 1, $obAddWordRes->getId());
        File::deleteFile($this->tempDocumentFilename . '.docx');

        return $result;
    }

    /**
     * Удаляет не подменённые переменные в шаблоне.
     * @return void
     */
    protected function clearVariables(): void
    {
        foreach ($this->getVariables() as $variable) {
            $this->setValue($variable['key'], '');
        }
    }

    /**
     * Получение переменных
     *
     * @return array
     */
    public function getVariables($regExp = ''): array
    {
        $variables = parent::getVariables();
        $newVariables = [];
        foreach ($variables as $variable) {
            if (!empty($regExp)) {
                preg_match($regExp, $variable, $matches, PREG_OFFSET_CAPTURE, 0);
                if (empty($matches)) {
                    continue;
                }
            }

            $result = [
                'key' => $variable,
                'path' => [],
                'func' => '',
                'index' => 0,
            ];
            if (strpos($variable, '#')) {
                $splitValue = explode('#', $variable);
                $result['index'] = (int)$splitValue[1];
                $variable = $splitValue[0];
            }
            if (strpos($variable, '|')) {
                $splitValue = explode('|', $variable);
                $result['func'] = $splitValue[1];
                $variable = $splitValue[0];
            }
            $result['path'] = explode('&gt;', $variable);
            $newVariables[] = $result;
        }
        return $newVariables;
    }

    protected function setHtmlBlockValue($search, $value): void
    {
        $newDocumentWithSection = new PhpWord();
        $newSection = $newDocumentWithSection->addSection();
        $value = $this->xmlEntities(htmlentities($value));
        CustomHtml::addHtml($newSection, $value);

        $customContainer = new CustomContainer($newSection);

        $this->setComplexBlock($search, $customContainer);
    }

    private function xmlEntities($str): array|string
    {
        $xml = [
            '&#34;',
            '&#38;',
            '&#38;',
            '&#60;',
            '&#62;',
            '&#160;',
            '&#161;',
            '&#162;',
            '&#163;',
            '&#164;',
            '&#165;',
            '&#166;',
            '&#167;',
            '&#168;',
            '&#169;',
            '&#170;',
            '&#171;',
            '&#172;',
            '&#173;',
            '&#174;',
            '&#175;',
            '&#176;',
            '&#177;',
            '&#178;',
            '&#179;',
            '&#180;',
            '&#181;',
            '&#182;',
            '&#183;',
            '&#184;',
            '&#185;',
            '&#186;',
            '&#187;',
            '&#188;',
            '&#189;',
            '&#190;',
            '&#191;',
            '&#192;',
            '&#193;',
            '&#194;',
            '&#195;',
            '&#196;',
            '&#197;',
            '&#198;',
            '&#199;',
            '&#200;',
            '&#201;',
            '&#202;',
            '&#203;',
            '&#204;',
            '&#205;',
            '&#206;',
            '&#207;',
            '&#208;',
            '&#209;',
            '&#210;',
            '&#211;',
            '&#212;',
            '&#213;',
            '&#214;',
            '&#215;',
            '&#216;',
            '&#217;',
            '&#218;',
            '&#219;',
            '&#220;',
            '&#221;',
            '&#222;',
            '&#223;',
            '&#224;',
            '&#225;',
            '&#226;',
            '&#227;',
            '&#228;',
            '&#229;',
            '&#230;',
            '&#231;',
            '&#232;',
            '&#233;',
            '&#234;',
            '&#235;',
            '&#236;',
            '&#237;',
            '&#238;',
            '&#239;',
            '&#240;',
            '&#241;',
            '&#242;',
            '&#243;',
            '&#244;',
            '&#245;',
            '&#246;',
            '&#247;',
            '&#248;',
            '&#249;',
            '&#250;',
            '&#251;',
            '&#252;',
            '&#253;',
            '&#254;',
            '&#255;'
        ];
        $html = [
            '&quot;',
            '&amp;',
            '&amp;',
            '&lt;',
            '&gt;',
            '&nbsp;',
            '&iexcl;',
            '&cent;',
            '&pound;',
            '&curren;',
            '&yen;',
            '&brvbar;',
            '&sect;',
            '&uml;',
            '&copy;',
            '&ordf;',
            '&laquo;',
            '&not;',
            '&shy;',
            '&reg;',
            '&macr;',
            '&deg;',
            '&plusmn;',
            '&sup2;',
            '&sup3;',
            '&acute;',
            '&micro;',
            '&para;',
            '&middot;',
            '&cedil;',
            '&sup1;',
            '&ordm;',
            '&raquo;',
            '&frac14;',
            '&frac12;',
            '&frac34;',
            '&iquest;',
            '&Agrave;',
            '&Aacute;',
            '&Acirc;',
            '&Atilde;',
            '&Auml;',
            '&Aring;',
            '&AElig;',
            '&Ccedil;',
            '&Egrave;',
            '&Eacute;',
            '&Ecirc;',
            '&Euml;',
            '&Igrave;',
            '&Iacute;',
            '&Icirc;',
            '&Iuml;',
            '&ETH;',
            '&Ntilde;',
            '&Ograve;',
            '&Oacute;',
            '&Ocirc;',
            '&Otilde;',
            '&Ouml;',
            '&times;',
            '&Oslash;',
            '&Ugrave;',
            '&Uacute;',
            '&Ucirc;',
            '&Uuml;',
            '&Yacute;',
            '&THORN;',
            '&szlig;',
            '&agrave;',
            '&aacute;',
            '&acirc;',
            '&atilde;',
            '&auml;',
            '&aring;',
            '&aelig;',
            '&ccedil;',
            '&egrave;',
            '&eacute;',
            '&ecirc;',
            '&euml;',
            '&igrave;',
            '&iacute;',
            '&icirc;',
            '&iuml;',
            '&eth;',
            '&ntilde;',
            '&ograve;',
            '&oacute;',
            '&ocirc;',
            '&otilde;',
            '&ouml;',
            '&divide;',
            '&oslash;',
            '&ugrave;',
            '&uacute;',
            '&ucirc;',
            '&uuml;',
            '&yacute;',
            '&thorn;',
            '&yuml;'
        ];

        $str = str_replace($html, $xml, $str);
        $str = str_ireplace($html, $xml, $str);

        return $str;
    }

    /**
     * @throws ObjectPropertyException
     * @throws SystemException
     * @throws ArgumentException
     */
    protected function arSetValue($dataAndField, $variable): void
    {
        $value = $this->arGetValue($dataAndField[0], $dataAndField[1]);
        if (!empty($variable['func'])) {
            $value = $this->customFunc($variable['func'], $value);
        }

        $this->setValue($variable['key'], is_string($value) ? htmlspecialchars($value) : $value);
    }

    /**
     * @throws ObjectPropertyException
     * @throws ArgumentException
     * @throws SystemException
     */
    protected function arGetValue($data, $field)
    {

        if ($field['TYPE'] == 'crm' && isset($field['SETTINGS']['COMPANY']) && $field['SETTINGS']['COMPANY'] == 'Y') {
            $field['TYPE'] = 'crm_company';
        }
        if ($field['TYPE'] == 'crm' && isset($field['SETTINGS']['CONTACT']) && $field['SETTINGS']['CONTACT'] == 'Y') {
            $field['TYPE'] = 'crm_contact';
        }
        if ($field['TYPE'] == 'string' && isset($field['USER_FIELD']['MULTIPLE']) && $field['USER_FIELD']['MULTIPLE'] == 'Y') {
            $field['TYPE'] = 'string_multiple';
        }


        switch ($field['TYPE']) {
            case 'string_multiple':
            case 'bit_new_type_html':
                return $data;
            case 'double':
            case 'string':
            case 'png':
                return (string)$data;
            case 'datetime':
            case 'date':
                return $data->toString();
            case 'employee':
                if (!isset($this->cacheParseField['employee']) || !isset($this->cacheParseField['employee'][ $data ])) {
                    $this->cacheParseField['employee'][ $data ] = CUser::GetByID($data)->Fetch();
                }
                return $this->cacheParseField['employee'][ $data ];
            case 'crm_company':
                if (!isset($this->cacheParseField['crm_company']) || !isset($this->cacheParseField['crm_company'][ $data ])) {
                    $requisite = new EntityRequisite();
                    $rs = $requisite->getList([
                        "filter" => [
                            "ENTITY_ID" => $data,
                            "ENTITY_TYPE_ID" => CCrmOwnerType::Company,
                        ]
                    ]);
                    $this->cacheParseField['crm_company'][ $data ] = $rs->fetchAll()[0];
                }
                return $this->cacheParseField['crm_company'][ $data ];
            case 'crm_contact':
                if (!isset($this->cacheParseField['crm_contact']) || !isset($this->cacheParseField['crm_contact'][ $data ])) {
                    $contact = new Contact();
                    $this->cacheParseField['crm_contact'][ $data ] = $contact->getByID($data);
                }
                return $this->cacheParseField['crm_contact'][ $data ];
            case 'file':
                return [
                    'type' => 'file',
                    'data' => array_map(function ($item) {
                        return CFile::GetByID($item)->arResult[0];
                    }, $data)
                ];
            case 'money':
                if (empty($data)) {
                    return '';
                }
                $data = explode('|', $data);
                return str_replace(chr(194) . chr(160), ' ', html_entity_decode(CCurrencyLang::CurrencyFormat($data[0], $data[1])));
            case 'enumeration':
                if (empty($data)) {
                    return '';
                }
                if (!isset($this->cacheParseField['enumeration']) || !isset($this->cacheParseField['enumeration'][ $data ])) {
                    $this->cacheParseField['enumeration'][ $data ] = CUserFieldEnum::GetList([], ['ID' => $data])->Fetch()['VALUE'];
                }
                return $this->cacheParseField['enumeration'][ $data ];
            case 'user':
                if (!isset($this->cacheParseField['user']) || !isset($this->cacheParseField['user'][ $data ])) {
                    $this->cacheParseField['user'][ $data ] = UserTable::getById($data)->Fetch();
                }
                return $this->cacheParseField['user'][ $data ];
            case 'user_multiply':
                if (empty($data)) {
                    return [];
                }
                return UserTable::getList([
                    "filter" => [
                        "=ID" => $data,
                    ]
                ])->fetchAll();
            case 'address':
                $explodedData = explode("|", $data);
                $lastElement = array_pop($explodedData);
                $address = null;
                if (is_numeric($lastElement)) {
                    $address = Address::load($lastElement);
                    return implode(", ", $address->toArray()["fieldCollection"]);
                } else {
                    return $explodedData[0];
                }
            default:
                $this->sendNotification($field['TYPE'], 'Неизвестный тип ');
                break;
        }
    }

    protected function customFunc($func, $value)
    {
        switch ($func) {
            case 'fromDate':
                if (empty($value)) {
                    return '';
                }
                $value = MakeTimeStamp($value);
                $value = FormatDate('d F Y', $value) . ' года';
                break;
            case 'fromDateWithoutYearWord':
                if (empty($value)) {
                    return '';
                }
                $value = MakeTimeStamp($value);
                $value = FormatDate('d F Y', $value);
                break;
            case 'date_quotes_d_F_Y':
                if (empty($value)) {
                    return '';
                }
                $value = MakeTimeStamp($value);
                $value = FormatDate('«d» F Y', $value);
                break;
            case 'toYear':
                if (empty($value)) {
                    return '';
                }
                $value = MakeTimeStamp($value);
                $value = FormatDate('Y', $value);
                break;
            case 'removeCurrencySymbol':
                if (empty($value)) {
                    return '';
                }
                $value = preg_replace("/[^0-9., ]+/", "", $value);
                $value = trim($value);
                break;
            case 'money':
                $value = number_format(floatval($value), 2, '.', ' ');
                break;
            case 'initials':
                $initials = "";
                if ($name = mb_substr($value["NAME"], 0, 1)) {
                    $initials .= $name . ".";
                }
                if ($secondName = mb_substr($value["SECOND_NAME"], 0, 1)) {
                    $initials .= $secondName . ".";
                }
                $value = $value["LAST_NAME"] . " " . $initials;
                break;
            case 'jobtitle_initials':
                $initials = "";

                if ($name = mb_substr($value["NAME"], 0, 1)) {
                    $initials .= $name . ".";
                }

                if ($secondName = mb_substr($value["SECOND_NAME"], 0, 1)) {
                    $initials .= $secondName . ".";
                }

                $value = $value["WORK_POSITION"] . " " . $value["LAST_NAME"] . " " . $initials;
                $value = trim($value);

                break;
            case 'months':
                $value = (int)$value;
                $wordForm = [
                    "месяц",
                    "месяцев",
                    "месяца",
                ];
                $number100 = $value % 100;
                $number10 = $number100 % 10;
                if ($number100 > 10 && $number100 < 20) {
                    $value .= " " . $wordForm[1];

                } elseif ($number10 > 1 && $number10 < 5) {
                    $value .= " " . $wordForm[2];
                } elseif ($number10 == 1) {
                    $value .= " " . $wordForm[0];
                } else {
                    $value .= " " . $wordForm[1];
                }

                break;
            case 'implodeComma':
                if (!is_array($value)) {
                    return $value;
                }
                $value = implode(", ", $value);
                break;
            case 'votingResult':
                $memberCount = count($value);
                if ($memberCount == 0) {
                    return 0;
                }

                $voteMembers = "(";
                for ($i = 0; $i < $memberCount; ++$i) {
                    $initials = "";

                    if ($name = mb_substr($value[ $i ]["NAME"], 0, 1)) {
                        $initials .= $name . ".";
                    }

                    if ($secondName = mb_substr($value[ $i ]["SECOND_NAME"], 0, 1)) {
                        $initials .= $secondName . ".";
                    }

                    $voteMembers .= $value[ $i ]["LAST_NAME"] . " " . $initials;
                    $voteMembers .= ($i != $memberCount - 1) ? ", " : ")";
                }
                $value = $memberCount . " " . $voteMembers;
                break;
            case 'withYearSymbol':
                $value .= " г.";
                break;
            default:
                break;
        }

        if (str_contains($func, '~')) {
            $value = $value[ str_replace('~', '', $func) ];
        }

        return $value;
    }
}
