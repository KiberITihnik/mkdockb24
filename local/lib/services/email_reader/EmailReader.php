<?php

namespace EmailReader;
use \Bitrix\Main\Loader;
use CIBlockElement;


class EmailReaderService
{
    const SERVER = '{mail.uralsbyt.ru:993/imap/ssl/novalidate-cert}INBOX';
    private const LOGIN = 'support_principals@uralsbyt.ru';
    private const PASSWORD = 'H@fjf743hfTf!%$g4';

    const IblockPrincipal = '157';
    const RobotUserID = '4867';
    const loginRobot = 'robot-email';
    const PASSWORDROBOT = 'swobt33/vZfa/43';
    const AdminEmail = 'wm@wm76.ru';

    /**
     * Обрабатывает все письма в почтовом ящике
     *
     * @param string $server Сервер IMAP
     * @param string $username Логин
     * @param string $password Пароль
     * @param string $baseSavePath Базовый путь для сохранения (будет создана подпапка для каждого письма)
     * @return array Результаты обработки всех писем
     */

    public static function EmailOpen2(){
        try {
            $server = self::SERVER;
            $username = self::LOGIN;
            $password = self::PASSWORD;
            $savePath = '/home/bitrix/www/upload/email_attachments';

            // Создаем директорию, если она не существует
            if (!file_exists($savePath)) {
                mkdir($savePath, 0777, true);
            }

            self::baclog($savePath, '$savePath');
            $allResults = self::processAllEmails($server, $username, $password, $savePath);
            self::DealAdd($allResults);

            file_put_contents($savePath . '/results.json', json_encode($allResults, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        } catch (Exception $e) {
            die("Ошибка: " . $e->getMessage());
        }
    }

    public static function processAllEmails($server, $username, $password, $baseSavePath) {
        $mbox = imap_open($server, $username, $password);
        if (!$mbox) {
            throw new Exception('Не удалось подключиться к почтовому ящику: ' . imap_last_error());
        }

        $emails = imap_search($mbox, 'UNSEEN');
        if (!$emails) {
            imap_close($mbox);
            return [];
        }

        $results = [];

        foreach ($emails as $msgNumber) {
            $emailSavePath = $baseSavePath . '/email_' . $msgNumber;
            if (!file_exists($emailSavePath)) {
                mkdir($emailSavePath, 0777, true);
            }

            try {
                $results[$msgNumber] = self::processSingleEmail($mbox, $msgNumber, $emailSavePath);
            } catch (Exception $e) {
                $results[$msgNumber] = [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ];
            }
        }
        imap_close($mbox);
        return $results;
    }

    public static function processSingleEmail($mbox, $msgNumber, $savePath) {
        $result = [
            'headers' => [],
            'text' => [
                'plain' => '',
                'html' => ''
            ],
            'attachments' => [],
            'inline_attachments' => [],
            'save_path' => $savePath
        ];

        $headers = imap_headerinfo($mbox, $msgNumber);
        $result['headers'] = [
            'subject' => self::decodeMimeHeader($headers->subject),
            'from' => $headers->fromaddress,
            'to' => $headers->toaddress,
            'date' => $headers->date,
            'message_id' => $headers->message_id
        ];

        $structure = imap_fetchstructure($mbox, $msgNumber);
        self::processEmailPart($mbox, $msgNumber, $structure, '', $savePath, $result);
        imap_setflag_full($mbox, $msgNumber, "\\Seen");
        return $result;
    }

    public static function processEmailPart($mbox, $msgNumber, $part, $partNum, $savePath, &$result) {
        $data = imap_fetchbody($mbox, $msgNumber, $partNum);

        switch ($part->encoding) {
            case 3: $data = base64_decode($data); break;
            case 4: $data = quoted_printable_decode($data); break;
        }

        if ($part->type === 0) {
            $charset = self::getPartCharset($part);
            $text = mb_convert_encoding($data, 'UTF-8', $charset);

            if (strtolower($part->subtype) === 'plain') {
                if (preg_match('/\r?\n\r?\n(.*)/s', $text, $matches)) {
                    $body = $matches[1];
                    $messageParts = preg_split('/\r?\n\r?\n/', $body, 2);
                    $mainText = $messageParts[0];
                    $mainText = preg_replace('/^.*пишет:\s*\n/', '', $mainText);
                    $mainText = preg_replace('/^>.*$/m', '', $mainText);
                    $mainText = trim(preg_replace(['/\s+/', '/\n\n+/'], [' ', "\n"], $mainText));
                    $result['text']['plain'] = self::decodeHtmlEntities($mainText);
                }
            } elseif (strtolower($part->subtype) === 'html') {
                $text = self::decodeHtmlEntities($text);
                $text = strip_tags($text);
                $text = preg_replace("/(^[\r\n]*|[\r\n]+)[\s\t]*[\r\n]+/", "\n", $text);
                $text = trim($text);
                $result['text']['html'] = $text;
            }
        }
        // Обработка вложений и inline-вложений
        elseif ($part->type === 3 || $part->ifdisposition || ($part->ifid && strpos($part->id, '@') !== false)) {
            $isInline = ($part->ifdisposition && strtolower($part->disposition) === 'inline') ||
                (!$part->ifdisposition && $part->ifid);
            $isAttachment = (!$part->ifdisposition || strtolower($part->disposition) === 'attachment');

            if ($isInline || $isAttachment) {
                $attachment = self::saveAttachment($part, $data, $savePath);

                if ($isInline && $part->ifid) {
                    $attachment['content_id'] = trim($part->id, '<>');
                    $attachment['is_inline'] = true;
                } else {
                    $attachment['is_inline'] = false;
                }

                $result['attachments'][] = $attachment;
            }
        }

        if (!empty($part->parts)) {
            foreach ($part->parts as $index => $subPart) {
                $prefix = $partNum ? $partNum . '.' : '';
                self::processEmailPart($mbox, $msgNumber, $subPart, $prefix . ($index + 1), $savePath, $result);
            }
        }
    }

    public static function saveAttachment($part, $data, $savePath) {
        $filename = self::getFilenameFromPart($part);

        // Для inline-вложений используем content-id, если нет имени файла
        if (empty($filename) && $part->ifid) {
            $contentId = trim($part->id, '<>');
            $extension = self::getExtensionFromMime($part->subtype);
            $filename = $contentId . $extension;
        }

        // Генерируем уникальное имя, если все еще нет имени файла
        if (empty($filename)) {
            $extension = self::getExtensionFromMime($part->subtype);
            $filename = 'file_' . uniqid() . $extension;
        }

        $filePath = $savePath . '/' . $filename;
        file_put_contents($filePath, $data);

        return [
            'filename' => $filename,
            'path' => $filePath,
            'size' => strlen($data),
            'mime' => strtolower($part->subtype),
            'encoding' => $part->encoding
        ];
    }

    public static function getExtensionFromMime($mimeType) {
        $mimeMap = [
            'jpeg' => '.jpg',
            'jpg' => '.jpg',
            'png' => '.png',
            'gif' => '.gif',
            'pdf' => '.pdf',
            'msword' => '.doc',
            'vnd.openxmlformats-officedocument.wordprocessingml.document' => '.docx',
            'vnd.ms-excel' => '.xls',
            'vnd.openxmlformats-officedocument.spreadsheetml.sheet' => '.xlsx',
            'octet-stream' => '.bin'
        ];

        $type = strtolower($mimeType);
        return $mimeMap[$type] ?? '.' . $type;
    }

    public static function decodeMimeHeader($str) {
        if($str) {
            $parts = imap_mime_header_decode($str);
            $result = '';
            foreach ($parts as $part) {
                if($part->charset == 'default'){
                    $part->charset = 'KOI8-R';
                }
                $result .= mb_convert_encoding($part->text, 'UTF-8', $part->charset ?? 'KOI8-R');
            }
            return self::decodeHtmlEntities(preg_replace('/[^\w\.\-]/u', '_', $result));
        }
        return '';
    }

    public static function decodeHtmlEntities($text) {
        // Декодируем HTML-сущности (включая эмодзи)
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Обрабатываем Unicode-символы в формате &#128992;
        $text = preg_replace_callback('/&#(\d+);/', function($matches) {
            return mb_convert_encoding('&#' . $matches[1] . ';', 'UTF-8', 'HTML-ENTITIES');
        }, $text);

        // Обрабатываем Unicode-символы в формате &#x1F7E0;
        $text = preg_replace_callback('/&#x([0-9a-fA-F]+);/', function($matches) {
            return mb_convert_encoding('&#x' . $matches[1] . ';', 'UTF-8', 'HTML-ENTITIES');
        }, $text);

        return $text;
    }

    public static function getFilenameFromPart($part) {
        // Проверяем dparameters (предпочтительно)
        if (!empty($part->dparameters)) {
            foreach ($part->dparameters as $param) {
                if (strtolower($param->attribute) === 'filename') {
                    return self::decodeMimeHeader($param->value);
                }
            }
        }

        // Проверяем parameters
        if (!empty($part->parameters)) {
            foreach ($part->parameters as $param) {
                if (strtolower($param->attribute) === 'name') {
                    return self::decodeMimeHeader($param->value);
                }
            }
        }

        return '';
    }

    public static function getPartCharset($part) {
        if (!empty($part->parameters)) {
            foreach ($part->parameters as $param) {
                if (strtolower($param->attribute) === 'charset') {
                    return $param->value;
                }
            }
        }
        return 'KOI8-R';
    }






    public static function EmailError(){
        $param = date('d.m.Y H:i:s').' Ошибка соединения с почтой робота. Проверьте подключение';
        $current = print_r( $param, true);
        $send_to = self::AdminEmail;
        $headers = 'From: '.self::AdminEmail;
        mail($send_to ,'LOGS',$current, '');


    }



    public static function DealAdd($dealParam){
        if(\CModule::IncludeModule('crm'))

            $companyId = 3128962;
        $managerId = self::RobotUserID;
        $userId = $managerId;
        $groupTheme = 3098630;
        $theme = 3468306; //  прочие консультации 3128971
        if($dealParam){
            $arFile = [];

            self::baclog($dealParam, '$dealParam');


            foreach ($dealParam as $addParam){

                if(!empty($addParam['attachments'])){
                    foreach ($addParam['attachments'] as $file){

                        $arFile[] = \CFile::MakeFileArray($file['path']);
                    }
                }


                $string = $addParam['headers']['from'];
                preg_match('/<([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})>/', $string, $matches);

                if (isset($matches[1])) {
                    $email = $matches[1];
                    echo "Найденный email: " . $email;
                } else {
                    self::baclog('Email не найден в строке или не соответствует формату.', 'email');

                }

                $principal= self::EmailListPrincipal($email);
                //   self::baclog($principal, '$principal');
                if($principal != 0 && $principal['prop']['NUMBER_LS']['VALUE'] && $principal['prop']['CODE_SERVICE']['VALUE']){
                    $companyId = $principal['prop']['NUMBER_LS']['VALUE'];
                    if(!empty($addParam['text']['html'])){
                        $bodyText = $addParam['text']['html'];
                    }else{
                        $bodyText = $addParam['text']['plain'];
                    }
                    $arFields =[
                        // "TITLE" => $addParam["title"],
                        "TYPE_ID" => "SALE",
                        "STAGE_ID" => "NEW",
                        "COMPANY_ID" => $companyId,
                        "OPENED" => "Y",
                        "ASSIGNED_BY_ID" => $managerId,
                        "CREATED_BY_ID" =>$userId,
                        "CATEGORY"=>0,
                        "SOURCE_ID"=> 'WEBFORM',
                        "COMMENTS"=> $bodyText, //HTMLToTxt(base64_decode($addParam['body']))
                        "UF_CRM_GROUP_THEME" =>$groupTheme,
                        "UF_CRM_THEME_OBRASHCHENIYA" =>$theme,
                        // "UF_CRM_1616747432915"=>$addParam['from'], // email
                        "UF_CRM_1615535331993" =>$addParam["headers"]['subject'], //strip_tags(base64_decode($addParam['body'])), //Описание задачи для БэкОфиса
                        'UF_CRM_1615486334735' => $arFile,
                        'UF_CRM_1615483178917'=>$principal['prop']['CODE_SERVICE']['VALUE'],
                        //'UF_CRM_1613758972533'=>'скоро будет заполнен'
                    ];
                    self::baclog($arFields, '$arFields');
                    try {
                        //   self::baclog($arFields, '$arFields');
                        $options = ['CURRENT_USER'=>$managerId]; //из под админа
                        $deal = new \CCrmDeal(false);
                        $dealId = $deal->Add($arFields,true,$options);
                        self::baclog($dealId, '$dealId');
                        if ( !$dealId )
                        {

                            self::baclog($arFields['RESULT_MESSAGE'], 'RESULT_MESSAGE');
                            self::baclog($deal->LAST_ERROR, '$deal->LAST_ERROR');
                        }
                    } catch (Exception $e) {
                        self::baclog($e->getMessage(), '$e->getMessage()');
                        echo 'PHP перехватил исключение: ',  $e->getMessage(), "\n";
                    }

                } else {
					self::baclog('отсутствует принципал или NUMBER_LS или CODE_SERVICE в iblock 157.', 'error');
				}

            }

        }
    }


    public static function EmailListPrincipal($email){
        if(\CModule::IncludeModule('iblock'))
            $iblock = self::IblockPrincipal;
        $arSelect = Array("ID", "IBLOCK_ID", "NAME", "PROPERTY_*");
        $arFilter = Array("IBLOCK_ID"=>IntVal($iblock), "PROPERTY_EMAIL"=>"%".$email."%", "ACTIVE"=>"Y");
        $res = CIBlockElement::GetList(Array(), $arFilter, false, Array("nPageSize"=>1), $arSelect);
        $arResult = [];
        $i =0;
        while($ob = $res->GetNextElement()){
            $i++;
            $arFields = $ob->GetFields();
            $arResult = $arFields;
            $arProps = $ob->GetProperties();
            $arResult['prop'] = $arProps;

        }
        if($i == 0){
            return 0;
        }else{
            return $arResult;
        }

    }

    public static function baclog($arResIblock, $nameLog=null){
        $log = "\n------------------------\n";
        $log .= print_r($arResIblock, 1);
        $log .= "\n------------------------\n";
        file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/local/log/services/email_reader/email_reader'.date('d.m.Y').'.log', date('d.m.Y H:i:s').' - '.$nameLog.' = '.$log,
            FILE_APPEND);
    }

}