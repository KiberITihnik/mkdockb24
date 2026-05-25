<?php

namespace ChelBit\TaskDocTemplates\DocumentGenerator;

use Bitrix\Crm\Entity\Contact;
use Bitrix\Crm\EntityRequisite;
use Bitrix\Disk\Driver;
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
use Bitrix\Main\SiteTable;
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
    protected static $macroOpeningChars = '${';
    public bool $isLoad = false;

    private array $cacheParseField = [];


    /**
     * @throws LoaderException
     * @throws ArgumentException
     * @throws SystemException
     */
    public function __construct(int $templateFileId)
    {

        Loader::includeModule('im');
        Loader::includeModule('documentgenerator');
        Settings::setTempDir(__DIR__ . '/temp');

        try {
            $documentTemplatePath = $_SERVER["DOCUMENT_ROOT"].\CFile::GetPath($templateFileId);

            if (is_null($documentTemplatePath) || $documentTemplatePath === false) {
                \ChelBit\TaskDocTemplates\Logger::write(LOG_ERR, 'Не удалось загрузить файл шаблона!');
            } else {
                try {
                    parent::__construct($documentTemplatePath);
                    $this->isLoad = true;
                } catch (Exception $e) {
                    \ChelBit\TaskDocTemplates\Logger::write(LOG_ERR, 'Не удалось загрузить файл шаблона!');
                }
            }
        } catch (Exception $e) {
            \ChelBit\TaskDocTemplates\Logger::write(LOG_ERR, 'Ошибка при поиске файла шаблона!');
        }
        
    }


    /**
     * @throws NotImplementedException
     * @throws Exception
     */
    protected function saveForBITRIX(string $path)
    {
        $this->saveAs($path);

        return true;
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
                return $data->format('d.m.Y');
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
                \ChelBit\TaskDocTemplates\Logger::write(LOG_ERR, 'Неизвестный тип поля ' . $field["TYPE"]);
                return '';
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
            case 'fio_genitive':
                $petr = new \Petrovich();
                $fio = explode(' ', $value);
                $value = "{$petr->lastname($fio[0], \Petrovich::CASE_GENITIVE)} {$petr->firstname($fio[1], \Petrovich::CASE_GENITIVE)} {$petr->middlename($fio[2], \Petrovich::CASE_GENITIVE)}";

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

    protected static function ensureMacroCompleted($macro)
    {
        if (substr($macro, 0, 2) !== static::$macroOpeningChars && substr($macro, -1) !== static::$macroClosingChars) {
            $macro = static::$macroOpeningChars . $macro . static::$macroClosingChars;
        }

        return $macro;
    }

    /**
     * Clone a block.
     *
     * @param string $blockname
     * @param int $clones How many time the block should be cloned
     * @param bool $replace
     * @param bool $indexVariables If true, any variables inside the block will be indexed (postfixed with #1, #2, ...)
     * @param array $variableReplacements Array containing replacements for macros found inside the block to clone
     *
     * @return null|string
     */
    public function cloneBlock($blockname, $clones = 1, $replace = true, $indexVariables = false, $variableReplacements = null)
    {
        $xmlBlock = null;
        $matches = [];
        $escapedMacroOpeningChars = static::$macroOpeningChars;
        $escapedMacroClosingChars = static::$macroClosingChars;
        preg_match(
        //'/(.*((?s)<w:p\b(?:(?!<w:p\b).)*?\{{' . $blockname . '}<\/w:.*?p>))(.*)((?s)<w:p\b(?:(?!<w:p\b).)[^$]*?\{{\/' . $blockname . '}<\/w:.*?p>)/is',
            '/(.*((?s)<w:p\b(?:(?!<w:p\b).)*?\\' . $escapedMacroOpeningChars . $blockname . $escapedMacroClosingChars . '<\/w:.*?p>))(.*)((?s)<w:p\b(?:(?!<w:p\b).)[^$]*?\\' . $escapedMacroOpeningChars . '\/' . $blockname . $escapedMacroClosingChars . '<\/w:.*?p>)/is',
            //'/(.*((?s)<w:p\b(?:(?!<w:p\b).)*?\\'. $escapedMacroOpeningChars . $blockname . '}<\/w:.*?p>))(.*)((?s)<w:p\b(?:(?!<w:p\b).)[^$]*?\\'.$escapedMacroOpeningChars.'\/' . $blockname . '}<\/w:.*?p>)/is',
            $this->tempDocumentMainPart,
            $matches
        );

        if (isset($matches[3])) {
            $xmlBlock = $matches[3];
            if ($indexVariables) {
                $cloned = $this->indexClonedVariables($clones, $xmlBlock);
            } elseif ($variableReplacements !== null && is_array($variableReplacements)) {
                $cloned = $this->replaceClonedVariables($variableReplacements, $xmlBlock);
            } else {
                $cloned = [];
                for ($i = 1; $i <= $clones; ++$i) {
                    $cloned[] = $xmlBlock;
                }
            }

            if ($replace) {
                $this->tempDocumentMainPart = str_replace(
                    $matches[2] . $matches[3] . $matches[4],
                    implode('', $cloned),
                    $this->tempDocumentMainPart
                );
            }
        }

        return $xmlBlock;
    }

    /**
     * Replace a block.
     *
     * @param string $blockname
     * @param string $replacement
     */
    public function replaceBlock($blockname, $replacement): void
    {
        $matches = [];
        $escapedMacroOpeningChars = preg_quote(static::$macroOpeningChars);
        $escapedMacroClosingChars = preg_quote(static::$macroClosingChars);
        preg_match(
            '/(<\?xml.*)(<w:p.*>' . $escapedMacroOpeningChars . $blockname . $escapedMacroClosingChars . '<\/w:.*?p>)(.*)(<w:p.*' . $escapedMacroOpeningChars . '\/' . $blockname . $escapedMacroClosingChars . '<\/w:.*?p>)/is',
            $this->tempDocumentMainPart,
            $matches
        );

        if (isset($matches[3])) {
            $this->tempDocumentMainPart = str_replace(
                $matches[2] . $matches[3] . $matches[4],
                $replacement,
                $this->tempDocumentMainPart
            );
        }
    }

    protected function fixBrokenMacros($documentPart)
    {
        $brokenMacroOpeningChars = substr(static::$macroOpeningChars, 0, 1);
        $endMacroOpeningChars = substr(static::$macroOpeningChars, 1);
        $macroClosingChars = static::$macroClosingChars;

        return preg_replace_callback(
            '/\\' . $brokenMacroOpeningChars . '(?:\\' . $endMacroOpeningChars . '|[^{$]*\>\{)[^' . $macroClosingChars . '$]*\}/U',
            function ($match) {
                return strip_tags($match[0]);
            },
            $documentPart
        );
    }


    /**
     * Find all variables in $documentPartXML.
     *
     * @param string $documentPartXML
     *
     * @return string[]
     */
    protected function getVariablesForPart($documentPartXML)
    {
        $matches = [];
        $escapedMacroOpeningChars = preg_quote(static::$macroOpeningChars);
        $escapedMacroClosingChars = preg_quote(static::$macroClosingChars);

        preg_match_all("/$escapedMacroOpeningChars(.*?)$escapedMacroClosingChars/i", $documentPartXML, $matches);

        return $matches[1];
    }

    /**
     * Replaces variable names in cloned
     * rows/blocks with indexed names.
     *
     * @param int $count
     * @param string $xmlBlock
     *
     * @return string
     */
    protected function indexClonedVariables($count, $xmlBlock)
    {
        $results = [];
        $escapedMacroOpeningChars = preg_quote(static::$macroOpeningChars);
        $escapedMacroClosingChars = preg_quote(static::$macroClosingChars);

        for ($i = 1; $i <= $count; ++$i) {
            $results[] = preg_replace("/$escapedMacroOpeningChars([^:]*?)(:.*?)?$escapedMacroClosingChars/", static::$macroOpeningChars . '\1#' . $i . '\2' . static::$macroClosingChars, $xmlBlock);
        }

        return $results;
    }

    protected function splitTextIntoTexts($text)
    {
        if (!$this->textNeedsSplitting($text)) {
            return $text;
        }
        $matches = [];
        if (preg_match('/(<w:rPr.*<\/w:rPr>)/i', $text, $matches)) {
            $extractedStyle = $matches[0];
        } else {
            $extractedStyle = '';
        }

        $unformattedText = preg_replace('/>\s+</', '><', $text);
        $result = str_replace([static::$macroOpeningChars, static::$macroClosingChars], ['</w:t></w:r><w:r>' . $extractedStyle . '<w:t xml:space="preserve">' . static::$macroOpeningChars, static::$macroClosingChars . '</w:t></w:r><w:r>' . $extractedStyle . '<w:t xml:space="preserve">'], $unformattedText);

        return str_replace(['<w:r>' . $extractedStyle . '<w:t xml:space="preserve"></w:t></w:r>', '<w:r><w:t xml:space="preserve"></w:t></w:r>', '<w:t>'], ['', '', '<w:t xml:space="preserve">'], $result);
    }

    protected function textNeedsSplitting($text)
    {
        $escapedMacroOpeningChars = preg_quote(static::$macroOpeningChars);
        $escapedMacroClosingChars = preg_quote(static::$macroClosingChars);

        return 1 === preg_match('/[^>]' . $escapedMacroOpeningChars . '|' . $escapedMacroClosingChars . '[^<]/i', $text);
    }

    public function setMacroOpeningChars(string $macroOpeningChars): void
    {
        static::$macroOpeningChars = $macroOpeningChars;
    }

    public function setMacroClosingChars(string $macroClosingChars): void
    {
        static::$macroClosingChars = $macroClosingChars;
    }

    public function setMacroChars(string $macroOpeningChars, string $macroClosingChars): void
    {
        static::$macroOpeningChars = $macroOpeningChars;
        static::$macroClosingChars = $macroClosingChars;
    }
}
