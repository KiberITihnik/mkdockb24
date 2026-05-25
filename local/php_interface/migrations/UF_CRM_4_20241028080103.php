<?php

namespace Sprint\Migration;


class UF_CRM_4_20241028080103 extends Version
{
    protected $description = "Миграция пользовательский полей \"Супертаблицы\" с bitrixc5.uralsbyt.ru";

    protected $moduleVersion = "4.8.2";

    /**
     * @throws Exceptions\HelperException
     * @return bool|void
     */
    public function up()
    {
        $helper = $this->getHelperManager();
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1701428943914',
  'USER_TYPE_ID' => 'date',
  'XML_ID' => '',
  'SORT' => '1',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 
    array (
      'TYPE' => 'NONE',
      'VALUE' => '',
    ),
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Дата постановки задания',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => 'Дата постановки задания',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => 'Дата постановки задания',
  ),
  'ERROR_MESSAGE' => 
  array (
    'ru' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'ru' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700037858330',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Участок',
    'fr' => 'Участок',
    'la' => 'Участок',
    'pl' => 'Участок',
    'ru' => 'Участок',
    'ua' => 'Участок',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Участок',
    'fr' => 'Участок',
    'la' => 'Участок',
    'pl' => 'Участок',
    'ru' => 'Участок',
    'ua' => 'Участок',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Участок',
    'fr' => 'Участок',
    'la' => 'Участок',
    'pl' => 'Участок',
    'ru' => 'Участок',
    'ua' => 'Участок',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038054060',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Населенный пункт',
    'fr' => 'Населенный пункт',
    'la' => 'Населенный пункт',
    'pl' => 'Населенный пункт',
    'ru' => 'Населенный пункт',
    'ua' => 'Населенный пункт',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Населенный пункт',
    'fr' => 'Населенный пункт',
    'la' => 'Населенный пункт',
    'pl' => 'Населенный пункт',
    'ru' => 'Населенный пункт',
    'ua' => 'Населенный пункт',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Населенный пункт',
    'fr' => 'Населенный пункт',
    'la' => 'Населенный пункт',
    'pl' => 'Населенный пункт',
    'ru' => 'Населенный пункт',
    'ua' => 'Населенный пункт',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038060887',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Улица',
    'fr' => 'Улица',
    'la' => 'Улица',
    'pl' => 'Улица',
    'ru' => 'Улица',
    'ua' => 'Улица',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Улица',
    'fr' => 'Улица',
    'la' => 'Улица',
    'pl' => 'Улица',
    'ru' => 'Улица',
    'ua' => 'Улица',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Улица',
    'fr' => 'Улица',
    'la' => 'Улица',
    'pl' => 'Улица',
    'ru' => 'Улица',
    'ua' => 'Улица',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038067815',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Дом',
    'fr' => 'Дом',
    'la' => 'Дом',
    'pl' => 'Дом',
    'ru' => 'Дом',
    'ua' => 'Дом',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Дом',
    'fr' => 'Дом',
    'la' => 'Дом',
    'pl' => 'Дом',
    'ru' => 'Дом',
    'ua' => 'Дом',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Дом',
    'fr' => 'Дом',
    'la' => 'Дом',
    'pl' => 'Дом',
    'ru' => 'Дом',
    'ua' => 'Дом',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038074415',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Литера',
    'fr' => 'Литера',
    'la' => 'Литера',
    'pl' => 'Литера',
    'ru' => 'Литера',
    'ua' => 'Литера',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Литера',
    'fr' => 'Литера',
    'la' => 'Литера',
    'pl' => 'Литера',
    'ru' => 'Литера',
    'ua' => 'Литера',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Литера',
    'fr' => 'Литера',
    'la' => 'Литера',
    'pl' => 'Литера',
    'ru' => 'Литера',
    'ua' => 'Литера',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038081111',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Корпус',
    'fr' => 'Корпус',
    'la' => 'Корпус',
    'pl' => 'Корпус',
    'ru' => 'Корпус',
    'ua' => 'Корпус',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Корпус',
    'fr' => 'Корпус',
    'la' => 'Корпус',
    'pl' => 'Корпус',
    'ru' => 'Корпус',
    'ua' => 'Корпус',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Корпус',
    'fr' => 'Корпус',
    'la' => 'Корпус',
    'pl' => 'Корпус',
    'ru' => 'Корпус',
    'ua' => 'Корпус',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038088199',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Квартира',
    'fr' => 'Квартира',
    'la' => 'Квартира',
    'pl' => 'Квартира',
    'ru' => 'Квартира',
    'ua' => 'Квартира',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Квартира',
    'fr' => 'Квартира',
    'la' => 'Квартира',
    'pl' => 'Квартира',
    'ru' => 'Квартира',
    'ua' => 'Квартира',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Квартира',
    'fr' => 'Квартира',
    'la' => 'Квартира',
    'pl' => 'Квартира',
    'ru' => 'Квартира',
    'ua' => 'Квартира',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038195779',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Литера квартиры',
    'fr' => 'Литера квартиры',
    'la' => 'Литера квартиры',
    'pl' => 'Литера квартиры',
    'ru' => 'Литера квартиры',
    'ua' => 'Литера квартиры',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Литера квартиры',
    'fr' => 'Литера квартиры',
    'la' => 'Литера квартиры',
    'pl' => 'Литера квартиры',
    'ru' => 'Литера квартиры',
    'ua' => 'Литера квартиры',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Литера квартиры',
    'fr' => 'Литера квартиры',
    'la' => 'Литера квартиры',
    'pl' => 'Литера квартиры',
    'ru' => 'Литера квартиры',
    'ua' => 'Литера квартиры',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038221741',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Абонентский номер',
    'fr' => 'Абонентский номер',
    'la' => 'Абонентский номер',
    'pl' => 'Абонентский номер',
    'ru' => 'Абонентский номер',
    'ua' => 'Абонентский номер',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Абонентский номер',
    'fr' => 'Абонентский номер',
    'la' => 'Абонентский номер',
    'pl' => 'Абонентский номер',
    'ru' => 'Абонентский номер',
    'ua' => 'Абонентский номер',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Абонентский номер',
    'fr' => 'Абонентский номер',
    'la' => 'Абонентский номер',
    'pl' => 'Абонентский номер',
    'ru' => 'Абонентский номер',
    'ua' => 'Абонентский номер',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038239431',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Лицевой счет',
    'fr' => 'Лицевой счет',
    'la' => 'Лицевой счет',
    'pl' => 'Лицевой счет',
    'ru' => 'Лицевой счет',
    'ua' => 'Лицевой счет',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Лицевой счет',
    'fr' => 'Лицевой счет',
    'la' => 'Лицевой счет',
    'pl' => 'Лицевой счет',
    'ru' => 'Лицевой счет',
    'ua' => 'Лицевой счет',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Лицевой счет',
    'fr' => 'Лицевой счет',
    'la' => 'Лицевой счет',
    'pl' => 'Лицевой счет',
    'ru' => 'Лицевой счет',
    'ua' => 'Лицевой счет',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038248861',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'ФИО потребителя',
    'fr' => 'ФИО потребителя',
    'la' => 'ФИО потребителя',
    'pl' => 'ФИО потребителя',
    'ru' => 'ФИО потребителя',
    'ua' => 'ФИО потребителя',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'ФИО потребителя',
    'fr' => 'ФИО потребителя',
    'la' => 'ФИО потребителя',
    'pl' => 'ФИО потребителя',
    'ru' => 'ФИО потребителя',
    'ua' => 'ФИО потребителя',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'ФИО потребителя',
    'fr' => 'ФИО потребителя',
    'la' => 'ФИО потребителя',
    'pl' => 'ФИО потребителя',
    'ru' => 'ФИО потребителя',
    'ua' => 'ФИО потребителя',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038257805',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '№ ИПУ',
    'fr' => '№ ИПУ',
    'la' => '№ ИПУ',
    'pl' => '№ ИПУ',
    'ru' => '№ ИПУ',
    'ua' => '№ ИПУ',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => '№ ИПУ',
    'fr' => '№ ИПУ',
    'la' => '№ ИПУ',
    'pl' => '№ ИПУ',
    'ru' => '№ ИПУ',
    'ua' => '№ ИПУ',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => '№ ИПУ',
    'fr' => '№ ИПУ',
    'la' => '№ ИПУ',
    'pl' => '№ ИПУ',
    'ru' => '№ ИПУ',
    'ua' => '№ ИПУ',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038266493',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Тип ИПУ',
    'fr' => 'Тип ИПУ',
    'la' => 'Тип ИПУ',
    'pl' => 'Тип ИПУ',
    'ru' => 'Тип ИПУ',
    'ua' => 'Тип ИПУ',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Тип ИПУ',
    'fr' => 'Тип ИПУ',
    'la' => 'Тип ИПУ',
    'pl' => 'Тип ИПУ',
    'ru' => 'Тип ИПУ',
    'ua' => 'Тип ИПУ',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Тип ИПУ',
    'fr' => 'Тип ИПУ',
    'la' => 'Тип ИПУ',
    'pl' => 'Тип ИПУ',
    'ru' => 'Тип ИПУ',
    'ua' => 'Тип ИПУ',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038278935',
  'USER_TYPE_ID' => 'date',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 
    array (
      'TYPE' => 'NONE',
      'VALUE' => '',
    ),
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Дата показаний',
    'fr' => 'Дата показаний',
    'la' => 'Дата показаний',
    'pl' => 'Дата показаний',
    'ru' => 'Дата показаний',
    'ua' => 'Дата показаний',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Дата показаний',
    'fr' => 'Дата показаний',
    'la' => 'Дата показаний',
    'pl' => 'Дата показаний',
    'ru' => 'Дата показаний',
    'ua' => 'Дата показаний',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Дата показаний',
    'fr' => 'Дата показаний',
    'la' => 'Дата показаний',
    'pl' => 'Дата показаний',
    'ru' => 'Дата показаний',
    'ua' => 'Дата показаний',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038294270',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Показания день',
    'fr' => 'Показания день',
    'la' => 'Показания день',
    'pl' => 'Показания день',
    'ru' => 'Показания день',
    'ua' => 'Показания день',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Показания день',
    'fr' => 'Показания день',
    'la' => 'Показания день',
    'pl' => 'Показания день',
    'ru' => 'Показания день',
    'ua' => 'Показания день',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Показания день',
    'fr' => 'Показания день',
    'la' => 'Показания день',
    'pl' => 'Показания день',
    'ru' => 'Показания день',
    'ua' => 'Показания день',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038302663',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Показания ночь',
    'fr' => 'Показания ночь',
    'la' => 'Показания ночь',
    'pl' => 'Показания ночь',
    'ru' => 'Показания ночь',
    'ua' => 'Показания ночь',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Показания ночь',
    'fr' => 'Показания ночь',
    'la' => 'Показания ночь',
    'pl' => 'Показания ночь',
    'ru' => 'Показания ночь',
    'ua' => 'Показания ночь',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Показания ночь',
    'fr' => 'Показания ночь',
    'la' => 'Показания ночь',
    'pl' => 'Показания ночь',
    'ru' => 'Показания ночь',
    'ua' => 'Показания ночь',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038310766',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Показания пик',
    'fr' => 'Показания пик',
    'la' => 'Показания пик',
    'pl' => 'Показания пик',
    'ru' => 'Показания пик',
    'ua' => 'Показания пик',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Показания пик',
    'fr' => 'Показания пик',
    'la' => 'Показания пик',
    'pl' => 'Показания пик',
    'ru' => 'Показания пик',
    'ua' => 'Показания пик',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Показания пик',
    'fr' => 'Показания пик',
    'la' => 'Показания пик',
    'pl' => 'Показания пик',
    'ru' => 'Показания пик',
    'ua' => 'Показания пик',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038333158',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Выявлено самовольное подключение (реквизиты акта)',
    'fr' => 'Выявлено самовольное подключение (реквизиты акта)',
    'la' => 'Выявлено самовольное подключение (реквизиты акта)',
    'pl' => 'Выявлено самовольное подключение (реквизиты акта)',
    'ru' => 'Выявлено самовольное подключение (реквизиты акта)',
    'ua' => 'Выявлено самовольное подключение (реквизиты акта)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Выявлено самовольное подключение (реквизиты акта)',
    'fr' => 'Выявлено самовольное подключение (реквизиты акта)',
    'la' => 'Выявлено самовольное подключение (реквизиты акта)',
    'pl' => 'Выявлено самовольное подключение (реквизиты акта)',
    'ru' => 'Выявлено самовольное подключение (реквизиты акта)',
    'ua' => 'Выявлено самовольное подключение (реквизиты акта)',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Выявлено самовольное подключение (реквизиты акта)',
    'fr' => 'Выявлено самовольное подключение (реквизиты акта)',
    'la' => 'Выявлено самовольное подключение (реквизиты акта)',
    'pl' => 'Выявлено самовольное подключение (реквизиты акта)',
    'ru' => 'Выявлено самовольное подключение (реквизиты акта)',
    'ua' => 'Выявлено самовольное подключение (реквизиты акта)',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700038344808',
  'USER_TYPE_ID' => 'boolean',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 0,
    'DISPLAY' => 'CHECKBOX',
    'LABEL' => 
    array (
      0 => NULL,
      1 => NULL,
    ),
    'LABEL_CHECKBOX' => 
    array (
      'ru' => 'Выполнено повторное отключение',
      'br' => 'Выполнено повторное отключение',
      'fr' => 'Выполнено повторное отключение',
      'la' => 'Выполнено повторное отключение',
      'pl' => 'Выполнено повторное отключение',
      'ua' => 'Выполнено повторное отключение',
    ),
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Выполнено повторное отключение',
    'fr' => 'Выполнено повторное отключение',
    'la' => 'Выполнено повторное отключение',
    'pl' => 'Выполнено повторное отключение',
    'ru' => 'Выполнено повторное отключение',
    'ua' => 'Выполнено повторное отключение',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Выполнено повторное отключение',
    'fr' => 'Выполнено повторное отключение',
    'la' => 'Выполнено повторное отключение',
    'pl' => 'Выполнено повторное отключение',
    'ru' => 'Выполнено повторное отключение',
    'ua' => 'Выполнено повторное отключение',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Выполнено повторное отключение',
    'fr' => 'Выполнено повторное отключение',
    'la' => 'Выполнено повторное отключение',
    'pl' => 'Выполнено повторное отключение',
    'ru' => 'Выполнено повторное отключение',
    'ua' => 'Выполнено повторное отключение',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700039697587',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Причины повторного не отключения',
    'fr' => 'Причины повторного не отключения',
    'la' => 'Причины повторного не отключения',
    'pl' => 'Причины повторного не отключения',
    'ru' => 'Причины повторного не отключения',
    'ua' => 'Причины повторного не отключения',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Причины повторного не отключения',
    'fr' => 'Причины повторного не отключения',
    'la' => 'Причины повторного не отключения',
    'pl' => 'Причины повторного не отключения',
    'ru' => 'Причины повторного не отключения',
    'ua' => 'Причины повторного не отключения',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Причины повторного не отключения',
    'fr' => 'Причины повторного не отключения',
    'la' => 'Причины повторного не отключения',
    'pl' => 'Причины повторного не отключения',
    'ru' => 'Причины повторного не отключения',
    'ua' => 'Причины повторного не отключения',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Проводка скрыта, нет доступа к ПУ',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => 'd3c69b3226ab7809a6b005ae3b09825b',
    ),
    1 => 
    array (
      'VALUE' => 'Нет доступа к Щиту (в карман, в подъезд)',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => 'd5919fb7ca4cc73167d28dfa9e29471a',
    ),
    2 => 
    array (
      'VALUE' => 'Свой вариант',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => '4c1c85b5ea94958407874ec91b35ef00',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700039708866',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Подтверждено отключенное состояние (реквизиты акта)',
    'fr' => 'Подтверждено отключенное состояние (реквизиты акта)',
    'la' => 'Подтверждено отключенное состояние (реквизиты акта)',
    'pl' => 'Подтверждено отключенное состояние (реквизиты акта)',
    'ru' => 'Подтверждено отключенное состояние (реквизиты акта)',
    'ua' => 'Подтверждено отключенное состояние (реквизиты акта)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Подтверждено отключенное состояние (реквизиты акта)',
    'fr' => 'Подтверждено отключенное состояние (реквизиты акта)',
    'la' => 'Подтверждено отключенное состояние (реквизиты акта)',
    'pl' => 'Подтверждено отключенное состояние (реквизиты акта)',
    'ru' => 'Подтверждено отключенное состояние (реквизиты акта)',
    'ua' => 'Подтверждено отключенное состояние (реквизиты акта)',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Подтверждено отключенное состояние (реквизиты акта)',
    'fr' => 'Подтверждено отключенное состояние (реквизиты акта)',
    'la' => 'Подтверждено отключенное состояние (реквизиты акта)',
    'pl' => 'Подтверждено отключенное состояние (реквизиты акта)',
    'ru' => 'Подтверждено отключенное состояние (реквизиты акта)',
    'ua' => 'Подтверждено отключенное состояние (реквизиты акта)',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700039734137',
  'USER_TYPE_ID' => 'boolean',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 0,
    'DISPLAY' => 'CHECKBOX',
    'LABEL' => 
    array (
      0 => NULL,
      1 => NULL,
    ),
    'LABEL_CHECKBOX' => 
    array (
      'ru' => 'Подготовлено заявление в полицию',
      'br' => 'Подготовлено заявление в полицию',
      'fr' => 'Подготовлено заявление в полицию',
      'la' => 'Подготовлено заявление в полицию',
      'pl' => 'Подготовлено заявление в полицию',
      'ua' => 'Подготовлено заявление в полицию',
    ),
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Подготовлено заявление в полицию',
    'fr' => 'Подготовлено заявление в полицию',
    'la' => 'Подготовлено заявление в полицию',
    'pl' => 'Подготовлено заявление в полицию',
    'ru' => 'Подготовлено заявление в полицию',
    'ua' => 'Подготовлено заявление в полицию',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Подготовлено заявление в полицию',
    'fr' => 'Подготовлено заявление в полицию',
    'la' => 'Подготовлено заявление в полицию',
    'pl' => 'Подготовлено заявление в полицию',
    'ru' => 'Подготовлено заявление в полицию',
    'ua' => 'Подготовлено заявление в полицию',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Подготовлено заявление в полицию',
    'fr' => 'Подготовлено заявление в полицию',
    'la' => 'Подготовлено заявление в полицию',
    'pl' => 'Подготовлено заявление в полицию',
    'ru' => 'Подготовлено заявление в полицию',
    'ua' => 'Подготовлено заявление в полицию',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700039751451',
  'USER_TYPE_ID' => 'boolean',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 0,
    'DISPLAY' => 'CHECKBOX',
    'LABEL' => 
    array (
      0 => NULL,
      1 => NULL,
    ),
    'LABEL_CHECKBOX' => 
    array (
      'ru' => 'Направлено заявление в полицию',
      'br' => 'Направлено заявление в полицию',
      'fr' => 'Направлено заявление в полицию',
      'la' => 'Направлено заявление в полицию',
      'pl' => 'Направлено заявление в полицию',
      'ua' => 'Направлено заявление в полицию',
    ),
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Направлено заявление в полицию',
    'fr' => 'Направлено заявление в полицию',
    'la' => 'Направлено заявление в полицию',
    'pl' => 'Направлено заявление в полицию',
    'ru' => 'Направлено заявление в полицию',
    'ua' => 'Направлено заявление в полицию',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Направлено заявление в полицию',
    'fr' => 'Направлено заявление в полицию',
    'la' => 'Направлено заявление в полицию',
    'pl' => 'Направлено заявление в полицию',
    'ru' => 'Направлено заявление в полицию',
    'ua' => 'Направлено заявление в полицию',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Направлено заявление в полицию',
    'fr' => 'Направлено заявление в полицию',
    'la' => 'Направлено заявление в полицию',
    'pl' => 'Направлено заявление в полицию',
    'ru' => 'Направлено заявление в полицию',
    'ua' => 'Направлено заявление в полицию',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700039765289',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
    'fr' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
    'la' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
    'pl' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
    'ru' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
    'ua' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
    'fr' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
    'la' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
    'pl' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
    'ru' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
    'ua' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
    'fr' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
    'la' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
    'pl' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
    'ru' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
    'ua' => 'Заявление в полицию о несанкционированном подкл. (исх. №, дата (ДД.ММ.ГГГГ))',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700039776952',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Дата, номер акта о несанкционированном подкл.',
    'fr' => 'Дата, номер акта о несанкционированном подкл.',
    'la' => 'Дата, номер акта о несанкционированном подкл.',
    'pl' => 'Дата, номер акта о несанкционированном подкл.',
    'ru' => 'Дата, номер акта о несанкционированном подкл.',
    'ua' => 'Дата, номер акта о несанкционированном подкл.',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Дата, номер акта о несанкционированном подкл.',
    'fr' => 'Дата, номер акта о несанкционированном подкл.',
    'la' => 'Дата, номер акта о несанкционированном подкл.',
    'pl' => 'Дата, номер акта о несанкционированном подкл.',
    'ru' => 'Дата, номер акта о несанкционированном подкл.',
    'ua' => 'Дата, номер акта о несанкционированном подкл.',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Дата, номер акта о несанкционированном подкл.',
    'fr' => 'Дата, номер акта о несанкционированном подкл.',
    'la' => 'Дата, номер акта о несанкционированном подкл.',
    'pl' => 'Дата, номер акта о несанкционированном подкл.',
    'ru' => 'Дата, номер акта о несанкционированном подкл.',
    'ua' => 'Дата, номер акта о несанкционированном подкл.',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700039785929',
  'USER_TYPE_ID' => 'file',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'Y',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'I',
  'SHOW_IN_LIST' => 'N',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'LIST_WIDTH' => 0,
    'LIST_HEIGHT' => 0,
    'MAX_SHOW_SIZE' => 0,
    'MAX_ALLOWED_SIZE' => 0,
    'EXTENSIONS' => 
    array (
    ),
    'TARGET_BLANK' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Акты',
    'fr' => 'Акты',
    'la' => 'Акты',
    'pl' => 'Акты',
    'ru' => 'Акты',
    'ua' => 'Акты',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Акты',
    'fr' => 'Акты',
    'la' => 'Акты',
    'pl' => 'Акты',
    'ru' => 'Акты',
    'ua' => 'Акты',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Акты',
    'fr' => 'Акты',
    'la' => 'Акты',
    'pl' => 'Акты',
    'ru' => 'Акты',
    'ua' => 'Акты',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700039806098',
  'USER_TYPE_ID' => 'file',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'Y',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'N',
  'SHOW_IN_LIST' => 'N',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'LIST_WIDTH' => 0,
    'LIST_HEIGHT' => 0,
    'MAX_SHOW_SIZE' => 0,
    'MAX_ALLOWED_SIZE' => 0,
    'EXTENSIONS' => 
    array (
    ),
    'TARGET_BLANK' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Фото',
    'fr' => 'Фото',
    'la' => 'Фото',
    'pl' => 'Фото',
    'ru' => 'Фото',
    'ua' => 'Фото',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Фото',
    'fr' => 'Фото',
    'la' => 'Фото',
    'pl' => 'Фото',
    'ru' => 'Фото',
    'ua' => 'Фото',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Фото',
    'fr' => 'Фото',
    'la' => 'Фото',
    'pl' => 'Фото',
    'ru' => 'Фото',
    'ua' => 'Фото',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700039848178',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'N',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 5,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Примечание',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1700041600665',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Тип заявки',
    'fr' => 'Тип заявки',
    'la' => 'Тип заявки',
    'pl' => 'Тип заявки',
    'ru' => 'Тип заявки',
    'ua' => 'Тип заявки',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Тип заявки',
    'fr' => 'Тип заявки',
    'la' => 'Тип заявки',
    'pl' => 'Тип заявки',
    'ru' => 'Тип заявки',
    'ua' => 'Тип заявки',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Тип заявки',
    'fr' => 'Тип заявки',
    'la' => 'Тип заявки',
    'pl' => 'Тип заявки',
    'ru' => 'Тип заявки',
    'ua' => 'Тип заявки',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Проверить на СП, отключить',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '0a7b3ddf8c93d358793a28b6032752e4',
    ),
    1 => 
    array (
      'VALUE' => 'Отключить',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => 'e3521e8f64fb2333587b99d06b46abaa',
    ),
    2 => 
    array (
      'VALUE' => 'Снять КП',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => 'a4b894b78080831f0fda335335a28a33',
    ),
    3 => 
    array (
      'VALUE' => 'Проверка отключенного состояния, без отключения',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => '6bb4bafbf39877203a4d1927248ec16e',
    ),
    4 => 
    array (
      'VALUE' => 'Проверка состояния объекта (разрушка, наличие напряжения)',
      'DEF' => 'N',
      'SORT' => '400',
      'XML_ID' => 'd6f3dda0faeffd7f3e1688b85db71301',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1701427037236',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Результат выполненной работы',
    'fr' => 'Результат выполненной работы',
    'it' => 'Результат выполненной работы',
    'la' => 'Результат выполненной работы',
    'pl' => 'Результат выполненной работы',
    'ru' => 'Результат выполненной работы',
    'ua' => 'Результат выполненной работы',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Результат выполненной работы',
    'fr' => 'Результат выполненной работы',
    'it' => 'Результат выполненной работы',
    'la' => 'Результат выполненной работы',
    'pl' => 'Результат выполненной работы',
    'ru' => 'Результат выполненной работы',
    'ua' => 'Результат выполненной работы',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Результат выполненной работы',
    'fr' => 'Результат выполненной работы',
    'it' => 'Результат выполненной работы',
    'la' => 'Результат выполненной работы',
    'pl' => 'Результат выполненной работы',
    'ru' => 'Результат выполненной работы',
    'ua' => 'Результат выполненной работы',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Произведено повторное отключение (нарушил)',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => 'ea74dda94fff16dc2278daf62bc825ae',
    ),
    1 => 
    array (
      'VALUE' => 'Подтверждение отключенного состояния (не нарушил)',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '3a6e808d0e6574f665d0c92e0d218dc8',
    ),
    2 => 
    array (
      'VALUE' => 'Нет возможности введения повторного ограничения (нарушил)',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => 'afca3ced653b0641628aec46e5164e4d',
    ),
    3 => 
    array (
      'VALUE' => 'Не требуется проверка',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => '86ab5cc925e0d59bb18c50e13c57c260',
    ),
    4 => 
    array (
      'VALUE' => 'Недоступ',
      'DEF' => 'N',
      'SORT' => '400',
      'XML_ID' => '19982326412e2ab0e7558c3ea0bbb0ff',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1701427223521',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Подключение осуществлено',
    'fr' => 'Подключение осуществлено',
    'la' => 'Подключение осуществлено',
    'pl' => 'Подключение осуществлено',
    'ru' => 'Подключение осуществлено',
    'ua' => 'Подключение осуществлено',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Подключение осуществлено',
    'fr' => 'Подключение осуществлено',
    'la' => 'Подключение осуществлено',
    'pl' => 'Подключение осуществлено',
    'ru' => 'Подключение осуществлено',
    'ua' => 'Подключение осуществлено',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Подключение осуществлено',
    'fr' => 'Подключение осуществлено',
    'la' => 'Подключение осуществлено',
    'pl' => 'Подключение осуществлено',
    'ru' => 'Подключение осуществлено',
    'ua' => 'Подключение осуществлено',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Через учёт',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '70dd73481ab9a2636e8b4dc683d8c3ee',
    ),
    1 => 
    array (
      'VALUE' => 'С нарушением расчётной схемы',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => 'b6baf9b3caadd41984ed5b112b3e6c7c',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1701427267947',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Требуется опломбирование?',
    'fr' => 'Требуется опломбирование?',
    'la' => 'Требуется опломбирование?',
    'pl' => 'Требуется опломбирование?',
    'ru' => 'Требуется опломбирование?',
    'ua' => 'Требуется опломбирование?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Требуется опломбирование?',
    'fr' => 'Требуется опломбирование?',
    'la' => 'Требуется опломбирование?',
    'pl' => 'Требуется опломбирование?',
    'ru' => 'Требуется опломбирование?',
    'ua' => 'Требуется опломбирование?',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Требуется опломбирование?',
    'fr' => 'Требуется опломбирование?',
    'la' => 'Требуется опломбирование?',
    'pl' => 'Требуется опломбирование?',
    'ru' => 'Требуется опломбирование?',
    'ua' => 'Требуется опломбирование?',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '2276d0fc30be6428e4cd43f46c046f8e',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => 'e41546538249558e75dac2a22f5e6348',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1701429002959',
  'USER_TYPE_ID' => 'date',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 
    array (
      'TYPE' => 'NONE',
      'VALUE' => '',
    ),
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Крайний срок выполнения',
    'fr' => 'Крайний срок выполнения',
    'la' => 'Крайний срок выполнения',
    'pl' => 'Крайний срок выполнения',
    'ru' => 'Крайний срок выполнения',
    'ua' => 'Крайний срок выполнения',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Крайний срок выполнения',
    'fr' => 'Крайний срок выполнения',
    'la' => 'Крайний срок выполнения',
    'pl' => 'Крайний срок выполнения',
    'ru' => 'Крайний срок выполнения',
    'ua' => 'Крайний срок выполнения',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Крайний срок выполнения',
    'fr' => 'Крайний срок выполнения',
    'la' => 'Крайний срок выполнения',
    'pl' => 'Крайний срок выполнения',
    'ru' => 'Крайний срок выполнения',
    'ua' => 'Крайний срок выполнения',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1701852550360',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Объект пригоден для проживания?',
    'fr' => 'Объект пригоден для проживания?',
    'la' => 'Объект пригоден для проживания?',
    'pl' => 'Объект пригоден для проживания?',
    'ru' => 'Объект пригоден для проживания?',
    'ua' => 'Объект пригоден для проживания?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Объект пригоден для проживания?',
    'fr' => 'Объект пригоден для проживания?',
    'la' => 'Объект пригоден для проживания?',
    'pl' => 'Объект пригоден для проживания?',
    'ru' => 'Объект пригоден для проживания?',
    'ua' => 'Объект пригоден для проживания?',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Объект пригоден для проживания?',
    'fr' => 'Объект пригоден для проживания?',
    'la' => 'Объект пригоден для проживания?',
    'pl' => 'Объект пригоден для проживания?',
    'ru' => 'Объект пригоден для проживания?',
    'ua' => 'Объект пригоден для проживания?',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '5dc90d2566dbd896c1fb8c861ac90d10',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '4cd3f0463a82db04c22ef065ca8c8026',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1702032556479',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Электроснабжение имеется?',
    'fr' => 'Электроснабжение имеется?',
    'la' => 'Электроснабжение имеется?',
    'pl' => 'Электроснабжение имеется?',
    'ru' => 'Электроснабжение имеется?',
    'ua' => 'Электроснабжение имеется?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Электроснабжение имеется?',
    'fr' => 'Электроснабжение имеется?',
    'la' => 'Электроснабжение имеется?',
    'pl' => 'Электроснабжение имеется?',
    'ru' => 'Электроснабжение имеется?',
    'ua' => 'Электроснабжение имеется?',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Электроснабжение имеется?',
    'fr' => 'Электроснабжение имеется?',
    'la' => 'Электроснабжение имеется?',
    'pl' => 'Электроснабжение имеется?',
    'ru' => 'Электроснабжение имеется?',
    'ua' => 'Электроснабжение имеется?',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => 'b891c1ee3f17829a5bf58deba94501d0',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '25b6fd7923c61f860542102cfcb94c62',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1702976372',
  'USER_TYPE_ID' => 'crm',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'Y',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'DEAL' => 'Y',
    'DYNAMIC_141' => 'Y',
    'LEAD' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Привязанные элементы',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1702978686230',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Повторное ограничение введено ДА /НЕТ',
    'fr' => 'Повторное ограничение введено ДА /НЕТ',
    'it' => 'Повторное ограничение введено ДА /НЕТ',
    'la' => 'Повторное ограничение введено ДА /НЕТ',
    'pl' => 'Повторное ограничение введено ДА /НЕТ',
    'ru' => 'Повторное ограничение введено ДА /НЕТ',
    'ua' => 'Повторное ограничение введено ДА /НЕТ',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Повторное ограничение введено ДА /НЕТ',
    'fr' => 'Повторное ограничение введено ДА /НЕТ',
    'it' => 'Повторное ограничение введено ДА /НЕТ',
    'la' => 'Повторное ограничение введено ДА /НЕТ',
    'pl' => 'Повторное ограничение введено ДА /НЕТ',
    'ru' => 'Повторное ограничение введено ДА /НЕТ',
    'ua' => 'Повторное ограничение введено ДА /НЕТ',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Повторное ограничение введено ДА /НЕТ',
    'fr' => 'Повторное ограничение введено ДА /НЕТ',
    'it' => 'Повторное ограничение введено ДА /НЕТ',
    'la' => 'Повторное ограничение введено ДА /НЕТ',
    'pl' => 'Повторное ограничение введено ДА /НЕТ',
    'ru' => 'Повторное ограничение введено ДА /НЕТ',
    'ua' => 'Повторное ограничение введено ДА /НЕТ',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '06e0ef34814ae4816bb9947afc953761',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => 'd8ebd1a121115e29ecb691864d592fce',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1702978745803',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Номер пломбы, если «Да»',
    'fr' => 'Номер пломбы, если «Да»',
    'la' => 'Номер пломбы, если «Да»',
    'pl' => 'Номер пломбы, если «Да»',
    'ru' => 'Номер пломбы, если «Да»',
    'ua' => 'Номер пломбы, если «Да»',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Номер пломбы, если «Да»',
    'fr' => 'Номер пломбы, если «Да»',
    'la' => 'Номер пломбы, если «Да»',
    'pl' => 'Номер пломбы, если «Да»',
    'ru' => 'Номер пломбы, если «Да»',
    'ua' => 'Номер пломбы, если «Да»',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Номер пломбы, если «Да»',
    'fr' => 'Номер пломбы, если «Да»',
    'la' => 'Номер пломбы, если «Да»',
    'pl' => 'Номер пломбы, если «Да»',
    'ru' => 'Номер пломбы, если «Да»',
    'ua' => 'Номер пломбы, если «Да»',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1702978891629',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Комментарий, если «Нет»',
    'fr' => 'Комментарий, если «Нет»',
    'it' => 'Комментарий, если «Нет»',
    'la' => 'Комментарий, если «Нет»',
    'pl' => 'Комментарий, если «Нет»',
    'ru' => 'Комментарий, если «Нет»',
    'ua' => 'Комментарий, если «Нет»',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Комментарий, если «Нет»',
    'fr' => 'Комментарий, если «Нет»',
    'it' => 'Комментарий, если «Нет»',
    'la' => 'Комментарий, если «Нет»',
    'pl' => 'Комментарий, если «Нет»',
    'ru' => 'Комментарий, если «Нет»',
    'ua' => 'Комментарий, если «Нет»',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Комментарий, если «Нет»',
    'fr' => 'Комментарий, если «Нет»',
    'it' => 'Комментарий, если «Нет»',
    'la' => 'Комментарий, если «Нет»',
    'pl' => 'Комментарий, если «Нет»',
    'ru' => 'Комментарий, если «Нет»',
    'ua' => 'Комментарий, если «Нет»',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Общая скрутка на несколько квартир',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => 'b6decc00f90c536447a70b974542c697',
    ),
    1 => 
    array (
      'VALUE' => 'Нет доступа к ВРУ /ПУ',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '0a4fe41279d4de16ec209a5a64016119',
    ),
    2 => 
    array (
      'VALUE' => 'Ввод скрыт',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => 'b015afbe1b6223e14057885125b5c390',
    ),
    3 => 
    array (
      'VALUE' => 'Не допустили /агрессия',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => '71219715416ee3ccec77745e914c9c77',
    ),
    4 => 
    array (
      'VALUE' => 'Отсутствие потребителя/требуется УО',
      'DEF' => 'N',
      'SORT' => '400',
      'XML_ID' => 'ae572bdcd8e271053028f216592aa203',
    ),
    5 => 
    array (
      'VALUE' => 'ПУ в квартире /тамбуре',
      'DEF' => 'N',
      'SORT' => '500',
      'XML_ID' => '845bf17cc21ac961409a7898e9fe8d70',
    ),
    6 => 
    array (
      'VALUE' => 'СП более 2-х раз',
      'DEF' => 'N',
      'SORT' => '600',
      'XML_ID' => 'ad342ffaee0417ca40f83cc3a3fcf4ac',
    ),
    7 => 
    array (
      'VALUE' => 'Полная оплата',
      'DEF' => 'N',
      'SORT' => '700',
      'XML_ID' => '4f41e0901d656be7069a92a0b4bca3ce',
    ),
    8 => 
    array (
      'VALUE' => 'Новый собственник',
      'DEF' => 'N',
      'SORT' => '800',
      'XML_ID' => '98579a6eac8e95d104c90b823f1a248e',
    ),
    9 => 
    array (
      'VALUE' => 'СВО',
      'DEF' => 'N',
      'SORT' => '900',
      'XML_ID' => 'dcf4ee6001671ef266a666dd982eda4d',
    ),
    10 => 
    array (
      'VALUE' => 'Иное',
      'DEF' => 'N',
      'SORT' => '1000',
      'XML_ID' => 'd3bef9812c5172901e5af1376843d117',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1703060702295',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Опломбирование выполнено?',
    'fr' => 'Опломбирование выполнено?',
    'la' => 'Опломбирование выполнено?',
    'pl' => 'Опломбирование выполнено?',
    'ru' => 'Опломбирование выполнено?',
    'ua' => 'Опломбирование выполнено?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Опломбирование выполнено?',
    'fr' => 'Опломбирование выполнено?',
    'la' => 'Опломбирование выполнено?',
    'pl' => 'Опломбирование выполнено?',
    'ru' => 'Опломбирование выполнено?',
    'ua' => 'Опломбирование выполнено?',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Опломбирование выполнено?',
    'fr' => 'Опломбирование выполнено?',
    'la' => 'Опломбирование выполнено?',
    'pl' => 'Опломбирование выполнено?',
    'ru' => 'Опломбирование выполнено?',
    'ua' => 'Опломбирование выполнено?',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => 'c11db73a5af87b9da84d080e1cdfac80',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '6c2ff9debdcb22acd7fb3d2d79237bb7',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1703094684782',
  'USER_TYPE_ID' => 'date',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 
    array (
      'TYPE' => 'NONE',
      'VALUE' => '',
    ),
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Сопроводительное составлено и подписано главным инженером',
    'fr' => 'Сопроводительное составлено и подписано главным инженером',
    'la' => 'Сопроводительное составлено и подписано главным инженером',
    'pl' => 'Сопроводительное составлено и подписано главным инженером',
    'ru' => 'Сопроводительное составлено и подписано главным инженером',
    'ua' => 'Сопроводительное составлено и подписано главным инженером',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Сопроводительное составлено и подписано главным инженером',
    'fr' => 'Сопроводительное составлено и подписано главным инженером',
    'la' => 'Сопроводительное составлено и подписано главным инженером',
    'pl' => 'Сопроводительное составлено и подписано главным инженером',
    'ru' => 'Сопроводительное составлено и подписано главным инженером',
    'ua' => 'Сопроводительное составлено и подписано главным инженером',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Сопроводительное составлено и подписано главным инженером',
    'fr' => 'Сопроводительное составлено и подписано главным инженером',
    'la' => 'Сопроводительное составлено и подписано главным инженером',
    'pl' => 'Сопроводительное составлено и подписано главным инженером',
    'ru' => 'Сопроводительное составлено и подписано главным инженером',
    'ua' => 'Сопроводительное составлено и подписано главным инженером',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1703137907210',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Потребитель присутствует?',
    'fr' => 'Потребитель присутствует?',
    'la' => 'Потребитель присутствует?',
    'pl' => 'Потребитель присутствует?',
    'ru' => 'Потребитель присутствует?',
    'ua' => 'Потребитель присутствует?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Потребитель присутствует?',
    'fr' => 'Потребитель присутствует?',
    'la' => 'Потребитель присутствует?',
    'pl' => 'Потребитель присутствует?',
    'ru' => 'Потребитель присутствует?',
    'ua' => 'Потребитель присутствует?',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Потребитель присутствует?',
    'fr' => 'Потребитель присутствует?',
    'la' => 'Потребитель присутствует?',
    'pl' => 'Потребитель присутствует?',
    'ru' => 'Потребитель присутствует?',
    'ua' => 'Потребитель присутствует?',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '5735cdef5bc368dd5bf055e84fb583f5',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '31a6fe5ffb6e751a17cee02fbc85b60f',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1703137994771',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Надлежаще уведомлен, если «Нет»?',
    'fr' => 'Надлежаще уведомлен, если «Нет»?',
    'la' => 'Надлежаще уведомлен, если «Нет»?',
    'pl' => 'Надлежаще уведомлен, если «Нет»?',
    'ru' => 'Надлежаще уведомлен, если «Нет»?',
    'ua' => 'Надлежаще уведомлен, если «Нет»?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Надлежаще уведомлен, если «Нет»?',
    'fr' => 'Надлежаще уведомлен, если «Нет»?',
    'la' => 'Надлежаще уведомлен, если «Нет»?',
    'pl' => 'Надлежаще уведомлен, если «Нет»?',
    'ru' => 'Надлежаще уведомлен, если «Нет»?',
    'ua' => 'Надлежаще уведомлен, если «Нет»?',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Надлежаще уведомлен, если «Нет»?',
    'fr' => 'Надлежаще уведомлен, если «Нет»?',
    'la' => 'Надлежаще уведомлен, если «Нет»?',
    'pl' => 'Надлежаще уведомлен, если «Нет»?',
    'ru' => 'Надлежаще уведомлен, если «Нет»?',
    'ua' => 'Надлежаще уведомлен, если «Нет»?',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => 'c58bb341d2c6d3e8eabb622fcf889737',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '6d774cc4def02052b64890118825cff1',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1703138058089',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Имеются два свидетеля?',
    'fr' => 'Имеются два свидетеля?',
    'la' => 'Имеются два свидетеля?',
    'pl' => 'Имеются два свидетеля?',
    'ru' => 'Имеются два свидетеля?',
    'ua' => 'Имеются два свидетеля?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Имеются два свидетеля?',
    'fr' => 'Имеются два свидетеля?',
    'la' => 'Имеются два свидетеля?',
    'pl' => 'Имеются два свидетеля?',
    'ru' => 'Имеются два свидетеля?',
    'ua' => 'Имеются два свидетеля?',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Имеются два свидетеля?',
    'fr' => 'Имеются два свидетеля?',
    'la' => 'Имеются два свидетеля?',
    'pl' => 'Имеются два свидетеля?',
    'ru' => 'Имеются два свидетеля?',
    'ua' => 'Имеются два свидетеля?',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '57eaaa2a26bb9bafcf9b4c75cc0d12f8',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '22b0804c18b77be4ee42eb4f23f852a0',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1703138093513',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Направлен на рассмотрение?',
    'fr' => 'Направлен на рассмотрение?',
    'la' => 'Направлен на рассмотрение?',
    'pl' => 'Направлен на рассмотрение?',
    'ru' => 'Направлен на рассмотрение?',
    'ua' => 'Направлен на рассмотрение?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Направлен на рассмотрение?',
    'fr' => 'Направлен на рассмотрение?',
    'la' => 'Направлен на рассмотрение?',
    'pl' => 'Направлен на рассмотрение?',
    'ru' => 'Направлен на рассмотрение?',
    'ua' => 'Направлен на рассмотрение?',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Направлен на рассмотрение?',
    'fr' => 'Направлен на рассмотрение?',
    'la' => 'Направлен на рассмотрение?',
    'pl' => 'Направлен на рассмотрение?',
    'ru' => 'Направлен на рассмотрение?',
    'ua' => 'Направлен на рассмотрение?',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '639b395977e91513fca7401db86069de',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '88009d7d0659bec2556546f8b33ffee2',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1703140683369',
  'USER_TYPE_ID' => 'date',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 
    array (
      'TYPE' => 'NONE',
      'VALUE' => '',
    ),
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Письмо направлено',
    'fr' => 'Письмо направлено',
    'la' => 'Письмо направлено',
    'pl' => 'Письмо направлено',
    'ru' => 'Письмо направлено',
    'ua' => 'Письмо направлено',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Письмо направлено',
    'fr' => 'Письмо направлено',
    'la' => 'Письмо направлено',
    'pl' => 'Письмо направлено',
    'ru' => 'Письмо направлено',
    'ua' => 'Письмо направлено',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Письмо направлено',
    'fr' => 'Письмо направлено',
    'la' => 'Письмо направлено',
    'pl' => 'Письмо направлено',
    'ru' => 'Письмо направлено',
    'ua' => 'Письмо направлено',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1703140727556',
  'USER_TYPE_ID' => 'date',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 
    array (
      'TYPE' => 'NONE',
      'VALUE' => '',
    ),
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Результат (ответ от полиции)',
    'fr' => 'Результат (ответ от полиции)',
    'la' => 'Результат (ответ от полиции)',
    'pl' => 'Результат (ответ от полиции)',
    'ru' => 'Результат (ответ от полиции)',
    'ua' => 'Результат (ответ от полиции)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Результат (ответ от полиции)',
    'fr' => 'Результат (ответ от полиции)',
    'la' => 'Результат (ответ от полиции)',
    'pl' => 'Результат (ответ от полиции)',
    'ru' => 'Результат (ответ от полиции)',
    'ua' => 'Результат (ответ от полиции)',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Результат (ответ от полиции)',
    'fr' => 'Результат (ответ от полиции)',
    'la' => 'Результат (ответ от полиции)',
    'pl' => 'Результат (ответ от полиции)',
    'ru' => 'Результат (ответ от полиции)',
    'ua' => 'Результат (ответ от полиции)',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1703140800055',
  'USER_TYPE_ID' => 'file',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'Y',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'N',
  'SHOW_IN_LIST' => 'N',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'LIST_WIDTH' => 0,
    'LIST_HEIGHT' => 0,
    'MAX_SHOW_SIZE' => 0,
    'MAX_ALLOWED_SIZE' => 0,
    'EXTENSIONS' => 
    array (
    ),
    'TARGET_BLANK' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Информация о потребителе',
    'fr' => 'Информация о потребителе',
    'la' => 'Информация о потребителе',
    'pl' => 'Информация о потребителе',
    'ru' => 'Информация о потребителе',
    'ua' => 'Информация о потребителе',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Информация о потребителе',
    'fr' => 'Информация о потребителе',
    'la' => 'Информация о потребителе',
    'pl' => 'Информация о потребителе',
    'ru' => 'Информация о потребителе',
    'ua' => 'Информация о потребителе',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Информация о потребителе',
    'fr' => 'Информация о потребителе',
    'la' => 'Информация о потребителе',
    'pl' => 'Информация о потребителе',
    'ru' => 'Информация о потребителе',
    'ua' => 'Информация о потребителе',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1703140860749',
  'USER_TYPE_ID' => 'file',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'N',
  'SHOW_IN_LIST' => 'N',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'LIST_WIDTH' => 0,
    'LIST_HEIGHT' => 0,
    'MAX_SHOW_SIZE' => 0,
    'MAX_ALLOWED_SIZE' => 0,
    'EXTENSIONS' => 
    array (
    ),
    'TARGET_BLANK' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Результат (ответ от полиции)',
    'fr' => 'Результат (ответ от полиции)',
    'la' => 'Результат (ответ от полиции)',
    'pl' => 'Результат (ответ от полиции)',
    'ru' => 'Результат (ответ от полиции)',
    'ua' => 'Результат (ответ от полиции)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Результат (ответ от полиции)',
    'fr' => 'Результат (ответ от полиции)',
    'la' => 'Результат (ответ от полиции)',
    'pl' => 'Результат (ответ от полиции)',
    'ru' => 'Результат (ответ от полиции)',
    'ua' => 'Результат (ответ от полиции)',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Результат (ответ от полиции)',
    'fr' => 'Результат (ответ от полиции)',
    'la' => 'Результат (ответ от полиции)',
    'pl' => 'Результат (ответ от полиции)',
    'ru' => 'Результат (ответ от полиции)',
    'ua' => 'Результат (ответ от полиции)',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_TYPE_OF_WORK',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'LIST',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Вид работы',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Вид работы (ограничения ФЛ)',
    'ua' => '',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Вид работы (ограничения ФЛ)',
    'ua' => '',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Приостановление',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '621b0ea308a19b37731dc70333ab35bd',
    ),
    1 => 
    array (
      'VALUE' => 'Ограничение',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => '3e8ffc332c29c874e072589942d4c31e',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_DONE',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'LIST',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Выполнено',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '2f2bc711c799c1752ef88cfe7ede0308',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => 'ec8c14b6fc7d7f8b5d54af849302c7be',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1707826323285',
  'USER_TYPE_ID' => 'date',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 
    array (
      'TYPE' => 'NONE',
      'VALUE' => '',
    ),
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => 'Рабочий срок для подрядчика',
    'fr' => 'Рабочий срок для подрядчика',
    'la' => 'Рабочий срок для подрядчика',
    'pl' => 'Рабочий срок для подрядчика',
    'ru' => 'Рабочий срок для подрядчика',
    'ua' => 'Рабочий срок для подрядчика',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => 'Рабочий срок для подрядчика',
    'fr' => 'Рабочий срок для подрядчика',
    'la' => 'Рабочий срок для подрядчика',
    'pl' => 'Рабочий срок для подрядчика',
    'ru' => 'Рабочий срок для подрядчика',
    'ua' => 'Рабочий срок для подрядчика',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => 'Рабочий срок для подрядчика',
    'fr' => 'Рабочий срок для подрядчика',
    'la' => 'Рабочий срок для подрядчика',
    'pl' => 'Рабочий срок для подрядчика',
    'ru' => 'Рабочий срок для подрядчика',
    'ua' => 'Рабочий срок для подрядчика',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1708792220075',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Номер письма напоминания подрядчику при истечении крайнего рабочего срока',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => 'Номер письма напоминания подрядчику при истечении крайнего рабочего срока',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => 'Номер письма напоминания подрядчику при истечении крайнего рабочего срока',
  ),
  'ERROR_MESSAGE' => 
  array (
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'ru' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1708792243976',
  'USER_TYPE_ID' => 'date',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 
    array (
      'TYPE' => 'NONE',
      'VALUE' => '',
    ),
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Дата письма напоминания подрядчику при истечении крайнего рабочего срока',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => 'Дата письма напоминания подрядчику при истечении крайнего рабочего срока',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => 'Дата письма напоминания подрядчику при истечении крайнего рабочего срока',
  ),
  'ERROR_MESSAGE' => 
  array (
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'ru' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1708792371347',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Результат работы подрядчика',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => 'Результат работы подрядчика',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => 'Результат работы подрядчика',
  ),
  'ERROR_MESSAGE' => 
  array (
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'ru' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Заменён признан рассчитанным',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '26d92ae47c0f9d11f1778f0c09e694ed',
    ),
    1 => 
    array (
      'VALUE' => 'Отсутствует тех. возможность установки 485/пр',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '2286635d487558050066f2c30a659110',
    ),
    2 => 
    array (
      'VALUE' => 'Не удалось связаться с клиентом',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => 'a08d5d380058897d2f997630bb3bd485',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1708792426496',
  'USER_TYPE_ID' => 'file',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'Y',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'N',
  'SHOW_IN_LIST' => 'N',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'LIST_WIDTH' => 0,
    'LIST_HEIGHT' => 0,
    'MAX_SHOW_SIZE' => 0,
    'MAX_ALLOWED_SIZE' => 0,
    'EXTENSIONS' => 
    array (
    ),
    'TARGET_BLANK' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'В случае не дозвонов письмо о прекращении заявки',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => 'В случае не дозвонов письмо о прекращении заявки',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => 'В случае не дозвонов письмо о прекращении заявки',
  ),
  'ERROR_MESSAGE' => 
  array (
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'ru' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1708792525754',
  'USER_TYPE_ID' => 'file',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'Y',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'N',
  'SHOW_IN_LIST' => 'N',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'LIST_WIDTH' => 0,
    'LIST_HEIGHT' => 0,
    'MAX_SHOW_SIZE' => 0,
    'MAX_ALLOWED_SIZE' => 0,
    'EXTENSIONS' => 
    array (
    ),
    'TARGET_BLANK' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'В случае отсутствия тех. возможности, акт обследования в соответствии с приказом Минстроя 485/пр',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => 'В случае отсутствия тех. возможности, акт обследования в соответствии с приказом Минстроя 485/пр',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => 'В случае отсутствия тех. возможности, акт обследования в соответствии с приказом Минстроя 485/пр',
  ),
  'ERROR_MESSAGE' => 
  array (
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'ru' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1708797143070',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'По результату уточнения с клиентом, либо по результату поверки, учёт подлежит замене?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => 'По результату уточнения с клиентом, либо по результату поверки, учёт подлежит замене?',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => 'По результату уточнения с клиентом, либо по результату поверки, учёт подлежит замене?',
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '724e81027dc2a7be744fafe77ecca1d8',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '839009ad9b4e9aa9deb9271efab12c44',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1709203802608',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Вид работы (в ТСО)',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Вид работы (в ТСО)',
    'ua' => '',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Вид работы (в ТСО)',
    'ua' => '',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Проверка, опломбировка',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '2e6d1830051737dbe71a66db452a1639',
    ),
    1 => 
    array (
      'VALUE' => 'Замена',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => 'dd602e8411c565c0cd286e694ed103ba',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1709203894081',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Номер сопроводительного письма в ТСО',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Номер сопроводительного письма в ТСО',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Номер сопроводительного письма в ТСО',
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1709203924433',
  'USER_TYPE_ID' => 'date',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 
    array (
      'TYPE' => 'NONE',
      'VALUE' => '',
    ),
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Дата сопроводительного письма в ТСО',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Дата сопроводительного письма в ТСО',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Дата сопроводительного письма в ТСО',
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1709203996120',
  'USER_TYPE_ID' => 'file',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'N',
  'SHOW_IN_LIST' => 'N',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'LIST_WIDTH' => 0,
    'LIST_HEIGHT' => 0,
    'MAX_SHOW_SIZE' => 0,
    'MAX_ALLOWED_SIZE' => 0,
    'EXTENSIONS' => 
    array (
    ),
    'TARGET_BLANK' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Ответ от ТСО',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Ответ от ТСО',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Ответ от ТСО',
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1709204110715',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Номер письма напоминания в ТСО',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Номер письма напоминания в ТСО',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Номер письма напоминания в ТСО',
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1709204130435',
  'USER_TYPE_ID' => 'date',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 
    array (
      'TYPE' => 'NONE',
      'VALUE' => '',
    ),
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Дата письма напоминания в ТСО',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Дата письма напоминания в ТСО',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Дата письма напоминания в ТСО',
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1710404909122',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Удалось связаться с клиентом?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Удалось связаться с клиентом?',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Удалось связаться с клиентом?',
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => 'e0654ab537853abc2c86d23760f493ea',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '416ae3f3ca0e83a6445bd27ad532c373',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1710404968252',
  'USER_TYPE_ID' => 'datetime',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 
    array (
      'TYPE' => 'NONE',
      'VALUE' => '',
    ),
    'USE_SECOND' => 'Y',
    'USE_TIMEZONE' => 'N',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Дата/время звонка',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Дата/время звонка',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Дата/время звонка',
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1710405133752',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Подключение выполнено',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Подключение выполнено',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Подключение выполнено',
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => 'cfea40194d1adca05843b458a7bc1a6e',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '0a3a17bd5499834f9fbfc6b2dcf3cdab',
    ),
    2 => 
    array (
      'VALUE' => 'Отсутствие тех. возможности',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => 'c14149bf6117942663df5dee70584ebb',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1710406381104',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Тип потребителя',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Тип потребителя',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Тип потребителя',
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'В списке неотключаемых',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '5aa994d667632dc33e757c5d571e388c',
    ),
    1 => 
    array (
      'VALUE' => 'Обычный клиент',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '11013e37136583943f49c08f4411aac8',
    ),
    2 => 
    array (
      'VALUE' => 'С актом ТБ',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => '683abb12b34298c50951317c8c615ef6',
    ),
    3 => 
    array (
      'VALUE' => 'С актом АБ',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => 'b0577b08fdb5c161f380e99683c68758',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1710406425820',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Вид работы (ограничения ЮЛ)',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Вид работы (ограничения ЮЛ)',
    'ua' => '',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Вид работы (ограничения ЮЛ)',
    'ua' => '',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Приостановление',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '44c67a760e0bb92ec9a111a6cfdfc3c2',
    ),
    1 => 
    array (
      'VALUE' => 'Ограничение',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '30d4a40ee0c3397e9dd160670293a40d',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1710406452455',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Выполнено (ограничения ЮЛ)',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Выполнено (ограничения ЮЛ)',
    'ua' => '',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Выполнено (ограничения ЮЛ)',
    'ua' => '',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '4ed31f4d7ea906569ea4a08021dc6729',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '80926d91c1d602ef92b1ac1df61d088c',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1710406508911',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Причина, если "Нет"',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Причина, если "Нет"',
    'ua' => '',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Причина, если "Нет"',
    'ua' => '',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Нет доступа к ПУ',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '44ea01dff1d3f237e209edbde4ff68bc',
    ),
    1 => 
    array (
      'VALUE' => 'Предоставлен платёжный документ',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => 'b8a10d42d5a16c4f57926e2a319067f7',
    ),
    2 => 
    array (
      'VALUE' => 'Агрессия',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => '8050030efee316a430970ba700b84edf',
    ),
    3 => 
    array (
      'VALUE' => 'Иное',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => 'ef8bc121adf00bb043d9cd315a251b9a',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1710413190',
  'USER_TYPE_ID' => 'iblock_element',
  'XML_ID' => 'UF_CRM_4_1710413190',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'LIST',
    'LIST_HEIGHT' => 1,
    'IBLOCK_ID' => 'lists:supertables_jobs_types_priorities',
    'DEFAULT_VALUE' => '',
    'ACTIVE_FILTER' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Приоритет',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Приоритет',
    'ua' => '',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Приоритет',
    'ua' => '',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Приоритет',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Приоритет',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1711016495520',
  'USER_TYPE_ID' => 'datetime',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'Y',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 
    array (
      'TYPE' => 'NONE',
      'VALUE' => '',
    ),
    'USE_SECOND' => 'Y',
    'USE_TIMEZONE' => 'N',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Звонок',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Звонок',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Звонок',
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1711016524',
  'USER_TYPE_ID' => 'file',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'Y',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'LIST_WIDTH' => 0,
    'LIST_HEIGHT' => 0,
    'MAX_SHOW_SIZE' => 0,
    'MAX_ALLOWED_SIZE' => 0,
    'EXTENSIONS' => 
    array (
    ),
    'TARGET_BLANK' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'В случае недозвонов письмо о прекращении процедуры проверки',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1711017032308',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Вид работы (проверка)',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Вид работы (проверка)',
    'ua' => '',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Вид работы (проверка)',
    'ua' => '',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Проверка визуальная',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '11ac9a4e62f98e97917d30f5ceb7861a',
    ),
    1 => 
    array (
      'VALUE' => 'Проверка инструментальная',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '1b27d399551373b415fbdb949c3977be',
    ),
    2 => 
    array (
      'VALUE' => 'Переопломбировка',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => '132d1239796941b38dfba6cdef6e9cc9',
    ),
    3 => 
    array (
      'VALUE' => 'Настройка',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => 'e9650616c3e8d8e1afe5f1aa49c1e689',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1711017085006',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'По результату проверки узел учёта',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => 'По результату проверки узел учёта',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => 'По результату проверки узел учёта',
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'является расчётным',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => '078e8446346b8e0a83af834ab8cc2180',
    ),
    1 => 
    array (
      'VALUE' => 'забракован',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '4ddb8eb3d927e86ab96c119fc0b9ada8',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1711017200286',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'При проверке производилось опломбирование?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => 'При проверке производилось опломбирование?',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => 'При проверке производилось опломбирование?',
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '0',
      'XML_ID' => 'e00a217f0aedf9bf51a535b26a603348',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => 'fe2199e1dcd17fc11dd8b73a37012524',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_COMPANY',
  'USER_TYPE_ID' => 'crm',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'COMPANY' => 'Y',
    'LEAD' => 'N',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Объект',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => '',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => '',
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1713441819',
  'USER_TYPE_ID' => 'integer',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'N',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'MIN_VALUE' => 0,
    'MAX_VALUE' => 0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'ID папки "Акты" на Диске',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_1715840054',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'en' => '',
    'ru' => 'Район',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'en' => '',
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'en' => '',
    'ru' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'en' => NULL,
    'ru' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_STATUS_VIEWED',
  'USER_TYPE_ID' => 'boolean',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 0,
    'DISPLAY' => 'CHECKBOX',
    'LABEL' => 
    array (
      0 => '',
      1 => '',
    ),
    'LABEL_CHECKBOX' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Просмотрено',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Просмотрено',
    'ua' => '',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Просмотрено',
    'ua' => '',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_BASKET',
  'USER_TYPE_ID' => 'boolean',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 0,
    'DISPLAY' => 'CHECKBOX',
    'LABEL' => 
    array (
      0 => '',
      1 => '',
    ),
    'LABEL_CHECKBOX' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Корзина',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Корзина',
    'ua' => '',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Корзина',
    'ua' => '',
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => '',
    'ua' => '',
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_ACT_FIELD_FILE_IDS',
  'USER_TYPE_ID' => 'integer',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'Y',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'MIN_VALUE' => 0,
    'MAX_VALUE' => 0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'ID файлов для поля "Акты"',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_ACT_NUMBER',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Номер акта',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_ACT_DATE',
  'USER_TYPE_ID' => 'date',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'DEFAULT_VALUE' => 
    array (
      'TYPE' => 'NONE',
      'VALUE' => '',
    ),
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Дата акта',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_FILES_LINKS',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Ссылки на файлы',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_CURRENT_BALANCE_RUB',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Текущее сальдо, руб.',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_FULL_ADDRESS',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Полный адрес',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_POST_INDEX',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Почтовый индекс',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_PHOTO_FIELD_FILE_IDS',
  'USER_TYPE_ID' => 'integer',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'Y',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'N',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'MIN_VALUE' => 0,
    'MAX_VALUE' => 0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'ID файлов для поля "Фото"',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_PHOTOS_FOLDER_ID',
  'USER_TYPE_ID' => 'integer',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'N',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'MIN_VALUE' => 0,
    'MAX_VALUE' => 0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'ID папки "Фото" на Диске',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_BFL_ADDRESS',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'SIZE' => 20,
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Адрес из БФЛ',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_SKP_LISTS_2_3_COMPLETED',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'LIST',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Выполнено (СКП списки 2, 3)',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => 'c25304b5bd1348763b296657c44fecf1',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => 'af190857f6382fd21bde86f3b5b75752',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_SKP_LISTS_2_3_REASON_IF_NO',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'LIST',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Причина, если «Нет» (СКП списки 2, 3)',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Нет доступа к ПУ',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '4f57c104848c33f6d1f9900ecaea1268',
    ),
    1 => 
    array (
      'VALUE' => 'Нет доступа в карман/квартиру',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => '00f98ffc7860d30bc848ab6aafa0fe4a',
    ),
    2 => 
    array (
      'VALUE' => 'Агрессия',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => 'b57bd96b7e78d4902371c7d858c1964d',
    ),
    3 => 
    array (
      'VALUE' => 'Отсутствие потребителя',
      'DEF' => 'N',
      'SORT' => '400',
      'XML_ID' => 'fa9b2f6fc68801d1f89d266804d7ae2e',
    ),
    4 => 
    array (
      'VALUE' => 'Иное',
      'DEF' => 'N',
      'SORT' => '500',
      'XML_ID' => 'f96c649de2caf24a06036344e64042f4',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_SKP_IVS_COMPLETED',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'LIST',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Выполнено (СКП ИВС)',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '229edda00947e302750a45a93e842129',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => '5a51d1d40c8a3cd53adf41acab9068b2',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_SKP_IVS_REASON_IF_NO',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'LIST',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Причина, если «Нет» (СКП ИВС)',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Нет доступа к ПУ',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '9e95ad16a069365dbee74528b1eff781',
    ),
    1 => 
    array (
      'VALUE' => 'Нет доступа в карман/квартиру',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => 'aba6be581d2539a4b7253ec40dc43244',
    ),
    2 => 
    array (
      'VALUE' => 'Агрессия',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => '051593d4a985518b8c4f6b7553499ab1',
    ),
    3 => 
    array (
      'VALUE' => 'Отсутствие потребителя',
      'DEF' => 'N',
      'SORT' => '400',
      'XML_ID' => '5aca2d44a6fb547bed3cadbd2a7f9507',
    ),
    4 => 
    array (
      'VALUE' => 'Иное',
      'DEF' => 'N',
      'SORT' => '500',
      'XML_ID' => '9189f7ee03fac3bded4f678b13e2d571',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_SKP_NSU_COMPLETED',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'LIST',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Выполнено (СКП НСУ)',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Да',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '01f9e7df9c31fce88781183dffa2919c',
    ),
    1 => 
    array (
      'VALUE' => 'Нет',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => 'ee565fbc93dbbace8c0e92552893f81c',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_4',
  'FIELD_NAME' => 'UF_CRM_4_SKP_NSU_REASON_IF_NO',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => NULL,
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'E',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'Y',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'LIST',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'br' => '',
    'fr' => '',
    'it' => '',
    'la' => '',
    'pl' => '',
    'ru' => 'Причина, если «Нет» (СКП НСУ)',
    'ua' => '',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ERROR_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'HELP_MESSAGE' => 
  array (
    'br' => NULL,
    'fr' => NULL,
    'it' => NULL,
    'la' => NULL,
    'pl' => NULL,
    'ru' => NULL,
    'ua' => NULL,
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Нет доступа к ПУ',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => 'badd589d47bd587517fc7664e2fb48a6',
    ),
    1 => 
    array (
      'VALUE' => 'Нет доступа в карман/квартиру',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => '7478ad98d5ee9936ded04197cba2c452',
    ),
    2 => 
    array (
      'VALUE' => 'Агрессия',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => '1db7dba9c43cac3b89073c50a7dd5fa4',
    ),
    3 => 
    array (
      'VALUE' => 'Отсутствие потребителя',
      'DEF' => 'N',
      'SORT' => '400',
      'XML_ID' => 'c3c38c408298bb1cfb412728d26eb364',
    ),
    4 => 
    array (
      'VALUE' => 'Иное',
      'DEF' => 'N',
      'SORT' => '500',
      'XML_ID' => 'd6ea8e2c23a9f05a6b2ed451f803d93e',
    ),
  ),
));
    }

    public function down()
    {
        //your code ...
    }
}
