<?php

use Bitrix\Crm\Timeline\TimelineType;
use Bitrix\Crm\Binding\{ContactCompanyTable, EntityBinding};
use Bitrix\Crm\ContactTable;
use Bitrix\Crm\Integrity\DuplicateEntity;
use \Bitrix\Crm\Timeline;

define('BX_UTF', true);
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_BUFFER_USED', true);
define("NO_AGENT_CHECK", true);

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');
\Bitrix\Main\Loader::includeModule('crm');

$request = Bitrix\Main\Application::getInstance()->getContext()->getRequest();
global $USER;
$currentUser = $USER->GetID();

if ($request['active'] === 'findContactByCompany') {
    $arContacts = [];
    if ($request['companyId']) {
        $idsContactByCompany =  ContactCompanyTable::getCompanyContactIDs(
            $request['companyId']
        );

        $resContacts = \Bitrix\Crm\ContactTable::getList(array(
            'select' => array('ID', 'NAME', 'LAST_NAME', 'SECOND_NAME'),
            'filter' => array(
                "ID"      => $idsContactByCompany,
            ),
            'order' => array('ID' => 'DESC')
        ));

        while( $arContact = $resContacts->fetch() )
        {
            $arContacts[$arContact['ID']] = $arContact;
        }
        header('Content-Type: application/json');
        echo json_encode($arContacts);
    }
}
if ($request['active'] === 'checkContactPhone') {
    if ($request['params']['phone']) {
        checkContactPhone($request['params']);
    }
}

if ($request['active'] === 'createContact') {
    if ($request['dataForm']["name_first"] && $request['dataForm']["name_last"] && $request['dataForm']["user_phone"]) {
        $arContactFields = [
            "NAME" => $request['dataForm']["name_first"],
            "LAST_NAME" => $request['dataForm']["name_last"],
            "SECOND_NAME" => $request['dataForm']["name_second"],
            "ASSIGNED_BY_ID" => $currentUser,
            "MODIFY_BY_ID" => $currentUser,
        ];
        $arContact = \Bitrix\Crm\ContactTable::add($arContactFields);
        if ($arContact->isSuccess())
        {
            $idContact = $arContact->getId();
            $params = [];
            $params['contactId'] = $idContact;
            $params['phone'] = $request['dataForm']["user_phone"];
            updatePhoneContact($params);
            if ($request['dataForm']["companyId"]) {
                bindCompany($request['dataForm']["companyId"], $idContact);
            }
        }

        echo $arContact->getId();
    }
}

if ($request['active'] === 'searchCompany') {
    $companies = [];
    if ($request['inn']) {
        $dbRes = CCrmCompany::GetList(array('TITLE' => 'ASC'), array("=UF_CRM_1614707321464" => $request['inn']), ['ID', 'TITLE', 'UF_CRM_1614707300942']);
        while ($arRes = $dbRes->Fetch()) {
            $companies[] = $arRes;
        }
        header('Content-Type: application/json');
        echo json_encode($companies);
    }

}
if ($request['active'] === 'searchContactByName') {

    if ($request['data']['phone']) {
        $contactIds = dubSearchContactByPhone($request['data']);
    }
    $contacts = [];
        $filter = [
            'NAME' => $request['data']['name'],
            'LAST_NAME' => $request['data']['lastName'],
            'CHECK_PERMISSIONS' => 'N',
        ];
        if ($contactIds) {
            $filter['ID'] = $contactIds;
        }
        if ($request['data']['secondName']) {
            $filter['SECOND_NAME'] = $request['data']['secondName'];
        }
        if ($request['data']['companyId']) {
            $filter['COMPANY_ID'] = $request['data']['companyId'];
        }
        $select = [
            'ID',
            'NAME',
            'LAST_NAME',
            'SECOND_NAME',
            'FULL_NAME',
            'COMPANY_ID',
            'DATE_CREATE'
        ];
        $dbRes = CCrmContact::GetListEx(['DATE_CREATE' => 'ASC'], $filter, $select);
        while ($arRes = $dbRes->Fetch()) {
            $contacts[] = $arRes;
        }
        header('Content-Type: application/json');
        echo json_encode($contacts);


}
if ($request['active'] === 'bindContactCompany') {
    if ($request['companyId'] && $request['contactId']) {
        $res = bindCompany($request['companyId'], $request['contactId']);
    }
    if ($res) {
        header('Content-Type: application/json');
        echo json_encode([]);
    }
}
if ($request['active'] === 'findDeals') {
    $deals = [];
    $usersId =
    $themesId =
    $groupThemesId = [];
    $contactId = (int)$request['contactId'];
    $companyId = (int)$request['companyId'];
    if ($companyId && $contactId) {
        $arStatus = \CCrmStatus::GetStatusList('SOURCE');
        $linkedDeals = \Bitrix\Crm\Binding\DealContactTable::getContactDealIDs(
           $contactId
        );
        if (!empty($linkedDeals)) {
            $dbRes = CCrmDeal::GetListEx(
                array('ID' => 'DESC'),
                array("ID" => $linkedDeals),
                false,
                false,
                ['ID', 'TITLE', 'DATE_CREATE','ASSIGNED_BY_ID', 'CONTACT_ID', 'COMPANY_ID', 'STAGE_ID', 'CLOSED', 'SOURCE_ID', 'UF_CRM_GROUP_THEME', 'UF_CRM_THEME_OBRASHCHENIYA']
            );
            while ($arRes = $dbRes->Fetch()) {
                if ($arRes['COMPANY_ID'] == $companyId || !$arRes['COMPANY_ID']) {
                    $categoryID = \Bitrix\Crm\Category\DealCategory::resolveFromStageID(
                        $arRes['STAGE_ID']
                    );
                    $arRes['DATE_CREATE'] = FormatDate("d F Y H:i", MakeTimeStamp($arRes['DATE_CREATE']));
                    $arRes['STATUS'] = CCrmDeal::GetStageName($arRes['STAGE_ID'], $categoryID);
                    if ($arRes['CLOSED'] === 'Y') {
                        if (!empty($arRes['UF_CRM_GROUP_THEME'])) {
                            $groupThemesId[] = $arRes['UF_CRM_GROUP_THEME'];
                        }
                        if (!empty($arRes['UF_CRM_THEME_OBRASHCHENIYA'])) {
                            $themesId[] = $arRes['UF_CRM_THEME_OBRASHCHENIYA'];
                        }
                        $arRes['SOURCE'] = $arStatus[$arRes['SOURCE_ID']];
                    } else {
                        $arRes['CATEGORY'] = \Bitrix\Crm\Category\DealCategory::getName($categoryID);
                        $usersId[] = $arRes['ASSIGNED_BY_ID'];
                    }
                    $deals[] = $arRes;
                }
            }
            $users = getUserName($usersId);
            $groupThemes = getGroupThemeNames($groupThemesId);
            $themes = getThemeNames($themesId);
            foreach($deals as &$deal) {
                if (!empty($deal['ASSIGNED_BY_ID'])) {
                    $deal['ASSIGNED_BY_ID'] = $users[$deal['ASSIGNED_BY_ID']]['LAST_NAME'] . ' ' . $users[$deal['ASSIGNED_BY_ID']]['NAME'] . ' ' . $users[$deal['ASSIGNED_BY_ID']]['SECOND_NAME'];
                }
                $deal['GROUP_THEME'] = $groupThemes[$deal['UF_CRM_GROUP_THEME']] ?? '';
                $deal['THEME'] = $themes[$deal['UF_CRM_THEME_OBRASHCHENIYA']] ?? '';
            }
            unset($deal);
        }
        header('Content-Type: application/json');
        echo json_encode($deals);
    }

}
if ($request['active'] === 'createDeal') {
    if ((int)$request['data']['contactId'] && (int)$request['data']['category'] && (int)$request['data']['companyId']) {
        createDeal($request['data']);
    }
}
if ($request['active'] === 'createCompany') {
    if ($request['data']['phone'] && $request['data']['inn'] && $request['data']['name']) {
        createCompany($request['data']);
    }
}
if ($request['active'] === 'getCategoryDeal') {
    $categories = \Bitrix\Crm\Category\DealCategory::getAll($enableDefault = false, $sort = null);
    $categoriesList = [];
    foreach ($categories as $category) {
        $categoriesList[] = [
            'NAME' => $category['NAME'],
            'VALUE' => $category['ID']
        ];
    }
    header('Content-Type: application/json');
    echo json_encode($categoriesList);

}
if ($request['active'] === 'setPhoneToContact') {
    if ($request['params']['contactId'] && $request['params']['phone']) {
        updatePhoneContact($request['params']);
    }
}
function updatePhoneContact($params) {
    if ($params['contactId'] && $params['phone']) {
        $phones = [];
        $phone = preg_replace("/[^0-9]/", '', $params['phone']);
        $data= \Bitrix\Crm\FieldMultiTable::getList([
            'select'=>['VALUE'],
            'filter'=>['ELEMENT_ID' => (int)$params['contactId']],
            //'limit'=>1,

        ]);
        while($p = $data->fetch()) {
            $phoneContact = preg_replace("/[^0-9]/", '', $p['VALUE']);
            if ($phoneContact == $phone) {
                $phones[] = $phoneContact;
            }
            $formatPhoneContact = substr($phoneContact, 1);
            $formatPhone = substr($phone, 1);
            if ($formatPhoneContact == $formatPhone) {
                $phones[] = $phoneContact;
            }
        }
        if (!$phones) {
            $ds = new \CCrmFieldMulti;
            $arContactID = [
                'ELEMENT_ID' => (int)$params['contactId'],
                'ENTITY_ID' => 'CONTACT',
                'VALUE' => $phone,
                'TYPE_ID'	=>	'PHONE',
                'VALUE_TYPE'	=>	'WORK',
                'COMPLEX_ID'	=>	'PHONE_WORK'
            ];

            $ds->Add($arContactID);
        }
    }
    return true;
}

function bindCompany($companyId, $contactId) {

    $companyBindings = EntityBinding::prepareEntityBindings(
        \CCrmOwnerType::Company,
        [$companyId]
    );
    if (is_array($companyBindings))
    {
        ContactCompanyTable::bindCompanies($contactId, $companyBindings);
    }

   return  ContactTable::update($contactId, array('COMPANY_ID' => $companyId))->isSuccess();

}

function createDeal($data) {
    global $USER;
    $arFields = array(
        "COMPANY_ID" => $data['companyId'],
        "CONTACT_ID" => $data['contactId'],
        "TITLE" => "Заявка от " . date("d.m.Y H:i:s") ,
        "ASSIGNED_BY_ID" => $USER->GetID(),
        "CATEGORY_ID" => \Bitrix\Main\Web\Json::decode($data['category'])['VALUE']

    );
    $entity = new CCrmDeal(false);
    $deal = $entity->Add($arFields, $bUpdateSearch = true, $options = array());

    header('Content-Type: application/json');
    echo json_encode($deal);
}
function createCompany($data) {
    if ($data['name'] && $data['inn']) {
        global $USER;
        $arFields = array(
            "UF_CRM_575529FFBEC66" => $data['inn'],
            "UF_CRM_1459283984" => $data['name'],
            "UF_CRM_1455803898" => (int)($data['kpp']),
            "TITLE" => $data['inn'],
            "ASSIGNED_BY_ID" => $USER->GetID(),
            "CONTACT_ID" => $data['contactId']
        );
        $entity = new CCrmCompany(false);
        $company = $entity->Add($arFields, $bUpdateSearch = true, $options = array());
        if ($data['contactId']) {
            bindCompany($company, $data['contactId']);
        }

        header('Content-Type: application/json');
        echo json_encode($company);
    }
}

function dubSearchContactByPhone($data) {
    \Bitrix\Main\Loader::requireModule('crm');

    /**
     * Телефон который будем искать
     * @var string
     */
    $phone = $data['phone'];

    /**
     * Список всех ID контактов с этим телефонным номером
     * @var int[]
     */
    $contactIds = [];


    $adapter = \Bitrix\Crm\EntityAdapterFactory::create([
        'FM' => [
            'PHONE' => [
                ['VALUE' => $phone]
            ]
        ],
    ],
        \CCrmOwnerType::Contact
    );

    $dups = (new \Bitrix\Crm\Integrity\ContactDuplicateChecker())
        ->findDuplicates(
            $adapter,
            new \Bitrix\Crm\Integrity\DuplicateSearchParams([
                'FM.PHONE',
            ])
        );

    foreach($dups as &$dup)
    {
        if(!($dup instanceof \Bitrix\Crm\Integrity\Duplicate))
        {
            continue;
        }

        $entities = $dup->getEntities();
        if(!(is_array($entities) && !empty($entities)))
        {
            continue;
        }

        //Each entity type limited by 50 items
        foreach($entities as &$entity)
        {
            if(!($entity instanceof DuplicateEntity))
            {
                continue;
            }

            if ( $entity->getEntityTypeID() !== \CCrmOwnerType::Contact)
            {
                continue;
            }

            $contactIds[] = $entity->getEntityID();
        }
    }

    return $contactIds;
}

function getThemeNames($themesId)
{
    if (empty($themesId)) {
        return [];
    }
    $dbRes = \Bitrix\Iblock\Elements\ElementThemesdealTable::getList([
        'select' => ['ID', 'NAME'],
        'order' => ['NAME' => 'ASC'],
        'filter' => ['ACTIVE' => true]
    ]);
    $items = [];
    while ($arRes = $dbRes->fetch()) {
        $items[$arRes['ID']] = $arRes['NAME'];
    }
    return $items;
}

function getGroupThemeNames($groupThemesId)
{
   if (empty($groupThemesId)) {
       return [];
   }
    $dbRes = \Bitrix\Iblock\Elements\ElementGroupthemsTable::getList([
        'select' => ['ID', 'NAME'],
        'order' => ['NAME' => 'ASC'],
        'filter' => ['ACTIVE' => true]
    ]);
    $items = [];
    while ($arRes = $dbRes->fetch()) {
        $items[$arRes['ID']] = $arRes['NAME'];
    }
    return $items;
}

function getUserName($usersId){
    if (!$usersId) {
        return;
    }
    $users = [];
    $rsUser = Bitrix\Main\UserTable::getList([
        'filter' => [
            'ID' => $usersId
        ],
        'select' => [
            'ID',
            'NAME',
            'LAST_NAME',
            'SECOND_NAME'
        ]
    ]);
    while ($user = $rsUser->fetch())
    {
        $users[$user['ID']] = $user;
    }
    return $users;
}

function addCallToTimelineDeal($phone, $dealId, $attach) {
    if (!$dealId && !$phone) {
        die();
    }
    global $USER;
    $settings = [
        'HAS_FILES' => 'N'
    ];
    if ($attach) {
        $settings = [
            'HAS_FILES' => 'Y'
        ];
    }
   // TimelineType::ACTIVITY
    \Bitrix\Crm\Timeline\CommentEntry::create(
        array(
            'TEXT' => 'Звонок с номера ' . $phone,
            'FILES' => $attach,
            'SETTINGS' => $settings, //cодержит ли файл комментарий
            'AUTHOR_ID' => $USER->GetID(), //ID пользователя, от которого будет добавлен комментарий
            'BINDINGS' => array(array('ENTITY_TYPE_ID' => 2, 'ENTITY_ID' => $dealId)) // привязка к сущности CRM: ENTITY_TYPE_ID - тип сущности CRM (2 - Сделка), 'ENTITY_ID' - ID сделки в системе.
        )
    );

}