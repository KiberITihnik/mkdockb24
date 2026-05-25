<?php

namespace Sprint\Migration;


class Version20250801105041 extends Version
{
    protected $author = "udiloanzn";

    protected $description = "";

    protected $moduleVersion = "4.18.4";

    /**
     * @throws Exceptions\HelperException
     * @return bool|void
     */
    public function up()
    {
        $helper = $this->getHelperManager();
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753779604',
  'USER_TYPE_ID' => 'iblock_section',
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
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'IBLOCK_ID' => 1,
    'DEFAULT_VALUE' => '',
    'ACTIVE_FILTER' => 'N',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Структура',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753780527',
  'USER_TYPE_ID' => 'double',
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
    'PRECISION' => 2,
    'SIZE' => 20,
    'MIN_VALUE' => 0.0,
    'MAX_VALUE' => 0.0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Риск в денежном выражении',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753781103',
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
    'ROWS' => 4,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Название документа ЗНИ',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753782097',
  'USER_TYPE_ID' => 'employee',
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
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Соавтор заявителя',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753943786',
  'USER_TYPE_ID' => 'iblock_element',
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
    'DISPLAY' => 'DIALOG',
    'LIST_HEIGHT' => 1,
    'IBLOCK_ID' => 'lists:znidoctype',
    'DEFAULT_VALUE' => '',
    'ACTIVE_FILTER' => 'N',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Типы документа ЗНИ',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944119',
  'USER_TYPE_ID' => 'employee',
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
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Инициатор ЗНИ (текущий пользователь)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944217',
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
    'ru' => 'Описание бизнес-процесса',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944253',
  'USER_TYPE_ID' => 'money',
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
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Экономия денежных средств по расчетам инициатора ЗНИ, в руб.',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944287',
  'USER_TYPE_ID' => 'file',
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
    'LIST_WIDTH' => 0,
    'LIST_HEIGHT' => 0,
    'MAX_SHOW_SIZE' => 0,
    'MAX_ALLOWED_SIZE' => 0,
    'EXTENSIONS' => 
    array (
    ),
    'TARGET_BLANK' => 'N',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Расчёт инициатора - сокращения трудозатрат (HR) - обязателен при наличии сокращении трудозатрат',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944537',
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
    'TARGET_BLANK' => 'N',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Расчёт инициатора – экономический эффект (Экономисты) - обязателен при наличии экономического эффекта!',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944562',
  'USER_TYPE_ID' => 'double',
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
    'PRECISION' => 0,
    'SIZE' => 20,
    'MIN_VALUE' => 0.0,
    'MAX_VALUE' => 0.0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Вероятность наступления риска',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944590',
  'USER_TYPE_ID' => 'double',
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
    'PRECISION' => 0,
    'SIZE' => 20,
    'MIN_VALUE' => 0.0,
    'MAX_VALUE' => 0.0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Сокращение трудозатрат в месяц (чел/часы)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944606',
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
    'ru' => 'Подразделение, подпадающее под сокращение трудозатрат',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944679',
  'USER_TYPE_ID' => 'boolean',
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
    'ru' => 'Сохранение трудозатрат',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944720',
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
    'ru' => 'Прочая выгода (Описание преимуществ от изменений)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944746',
  'USER_TYPE_ID' => 'boolean',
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
    'ru' => 'Реализация человеком нецелесообразна',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944769',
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
    'ru' => 'Описание риска',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944785',
  'USER_TYPE_ID' => 'double',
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
    'PRECISION' => 0,
    'SIZE' => 20,
    'MIN_VALUE' => 0.0,
    'MAX_VALUE' => 0.0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Вероятность получить штраф %',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944841',
  'USER_TYPE_ID' => 'money',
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
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Сумма штрафа, руб. за месяц',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944873',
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
    'ru' => 'Расчёт инициатора по штрафам (Юристы) - обязателен при наличии возможности получить штраф!',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944902',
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
    'ru' => 'Прочие санкции',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753944926',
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
    'ru' => 'Основание для оформления ЗНИ',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
      'VALUE' => 'Требование законодательства',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '51938d676e91ad6e3488e1df6f68c46f',
    ),
    1 => 
    array (
      'VALUE' => 'Требования органов власти',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => '7737f7f82c4f77b1684ff7d4453ba24d',
    ),
    2 => 
    array (
      'VALUE' => 'Устранение ошибок',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => '2a59499fe52db49f3e284498804de051',
    ),
    3 => 
    array (
      'VALUE' => 'Формирование отчетности',
      'DEF' => 'N',
      'SORT' => '400',
      'XML_ID' => 'b9c19cb1fb31c8cf5dc5b2cd37ff1564',
    ),
    4 => 
    array (
      'VALUE' => 'Оптимизация бизнес-процесса',
      'DEF' => 'N',
      'SORT' => '500',
      'XML_ID' => '1838157e1fa44693a02194223dd1e678',
    ),
    5 => 
    array (
      'VALUE' => 'Прочее',
      'DEF' => 'N',
      'SORT' => '600',
      'XML_ID' => '6279043d6f4dfa0d81b02f1171d85d02',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945033',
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
    'ru' => 'Важность',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
      'VALUE' => 'Критичный',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '8a1cc709de30186723ce8c338ab0a905',
    ),
    1 => 
    array (
      'VALUE' => 'Приоритетный',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => '7b023c56a95175e0eb59fa2671c7b846',
    ),
    2 => 
    array (
      'VALUE' => 'Текущий',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => '72ba5b12df84e1f5920441145930634e',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945082',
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
    'ru' => 'Обоснование срочности',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945274',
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
    'ru' => 'Желаемый срок исполнения',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945294',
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
    'ru' => 'Комментарий',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945324',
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
    'ru' => 'Файлы к ЗНИ (Типовая форма описания ЗНИ)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945349',
  'USER_TYPE_ID' => 'integer',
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
    'MIN_VALUE' => 0,
    'MAX_VALUE' => 0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Старый идентификатор',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945378',
  'USER_TYPE_ID' => 'double',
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
    'PRECISION' => 0,
    'SIZE' => 20,
    'MIN_VALUE' => 0.0,
    'MAX_VALUE' => 0.0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'ВыгодаЭкономистовРасчетная',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945405',
  'USER_TYPE_ID' => 'double',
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
    'PRECISION' => 0,
    'SIZE' => 20,
    'MIN_VALUE' => 0.0,
    'MAX_VALUE' => 0.0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'КритерийЮристовРасчетный',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945430',
  'USER_TYPE_ID' => 'boolean',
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
    'ru' => 'Подтверждение Экономисты',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945453',
  'USER_TYPE_ID' => 'boolean',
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
    'ru' => 'Проверка HR',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945474',
  'USER_TYPE_ID' => 'boolean',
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
    'ru' => 'Проверка Юристы',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945508',
  'USER_TYPE_ID' => 'money',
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
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Экономический эффект для робота (рублей)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945561',
  'USER_TYPE_ID' => 'double',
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
    'PRECISION' => 0,
    'SIZE' => 20,
    'MIN_VALUE' => 0.0,
    'MAX_VALUE' => 0.0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Экономический эффект для робота',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945620',
  'USER_TYPE_ID' => 'iblock_element',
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
    'DISPLAY' => 'UI',
    'LIST_HEIGHT' => 1,
    'IBLOCK_ID' => 'structure:departments',
    'DEFAULT_VALUE' => '',
    'ACTIVE_FILTER' => 'N',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Подразделение к которому относится эффект',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945772',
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
    'ru' => 'Другое подразделение (если не выбрано в предыдущем списке)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753945876',
  'USER_TYPE_ID' => 'double',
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
    'PRECISION' => 2,
    'SIZE' => 20,
    'MIN_VALUE' => 0.0,
    'MAX_VALUE' => 0.0,
    'DEFAULT_VALUE' => 1.15,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Коэффициент явочной численности',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946001',
  'USER_TYPE_ID' => 'double',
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
    'PRECISION' => 1,
    'SIZE' => 20,
    'MIN_VALUE' => 0.0,
    'MAX_VALUE' => 0.0,
    'DEFAULT_VALUE' => 1.1,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Коэффициент скорости',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946056',
  'USER_TYPE_ID' => 'double',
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
    'PRECISION' => 0,
    'SIZE' => 20,
    'MIN_VALUE' => 0.0,
    'MAX_VALUE' => 0.0,
    'DEFAULT_VALUE' => 1.0,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Коэффициент ошибок',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946091',
  'USER_TYPE_ID' => 'double',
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
    'PRECISION' => 0,
    'SIZE' => 20,
    'MIN_VALUE' => 0.0,
    'MAX_VALUE' => 0.0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Эффект для робота в часах (чел/час)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946143',
  'USER_TYPE_ID' => 'money',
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
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Эффект для робота по штрафам (рублей)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946167',
  'USER_TYPE_ID' => 'double',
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
    'PRECISION' => 12,
    'SIZE' => 20,
    'MIN_VALUE' => 0.0,
    'MAX_VALUE' => 0.0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Эффект для робота по штрафам',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946228',
  'USER_TYPE_ID' => 'money',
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
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Имиджевый эффект, руб',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946249',
  'USER_TYPE_ID' => 'money',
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
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Суммарный эффект ЗНИ для робота с учетом стоимости часа (рублей)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946282',
  'USER_TYPE_ID' => 'double',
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
    'PRECISION' => 12,
    'SIZE' => 20,
    'MIN_VALUE' => 0.0,
    'MAX_VALUE' => 0.0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Суммарный эффект ЗНИ для робота с учетом стоимости часа',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946325',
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
    'ru' => 'Периодичность робота',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
      'VALUE' => 'разовый',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => 'f18640e14b079ea06b04773f0e230679',
    ),
    1 => 
    array (
      'VALUE' => 'ежемесячный',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => 'f87460c57e552a110266b9bd7c678661',
    ),
    2 => 
    array (
      'VALUE' => 'ежеквартальный',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => 'f93a12f91463bef39524fc10aa3c5ad9',
    ),
    3 => 
    array (
      'VALUE' => 'ежегодный',
      'DEF' => 'N',
      'SORT' => '400',
      'XML_ID' => 'a17b1c5726ca67df4369d4a94c9df2ab',
    ),
    4 => 
    array (
      'VALUE' => 'иной',
      'DEF' => 'N',
      'SORT' => '500',
      'XML_ID' => '0b3de38d634518e8d5e825d0c77013f9',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946390',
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
    'ru' => 'Иная периодичность (пояснение)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946400',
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
    'ROWS' => 4,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'По каким критериям можно определить что робот готов и выполняет свои функции? (для приемки робота)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946423',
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
    'ru' => 'Потребуются ли доработки процесса после реализации?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
      'VALUE' => 'да',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '8c743b7d7bd1b3d20fb9d8fd67584b3f',
    ),
    1 => 
    array (
      'VALUE' => 'нет',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => 'd5653c30a761c2496f19c937e5fdc51e',
    ),
    2 => 
    array (
      'VALUE' => ' не знаю',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => 'fa346fd38e023fe9c2775ea6faa904a8',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946548',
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
    'ru' => 'Потребуется ли отчет?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
      'VALUE' => 'да (нужен строгий формат)',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '0455d3b90c31f896c54ac0fa4c3c3000',
    ),
    1 => 
    array (
      'VALUE' => 'да (формат свободный)',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => '3726096f09da09105899de099c51cb2b',
    ),
    2 => 
    array (
      'VALUE' => 'нет',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => 'ecb89c119b4e418b8195f9aad2b836b5',
    ),
    3 => 
    array (
      'VALUE' => 'не знаю',
      'DEF' => 'N',
      'SORT' => '400',
      'XML_ID' => '39dda6e91b3c0ab30025798c6c5322e6',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946591',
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
    'ru' => 'Потребуется ли протокол ошибок?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
      'VALUE' => 'да (нужен строгий формат)',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '83f01888e1a92a17814837e8be550f03',
    ),
    1 => 
    array (
      'VALUE' => 'да (формат свободный)',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => 'efd0f2d99a4bf0777613f25abaae1f6d',
    ),
    2 => 
    array (
      'VALUE' => 'нет',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => 'db4293c45605bfad14f61c28c95a883e',
    ),
    3 => 
    array (
      'VALUE' => 'не знаю',
      'DEF' => 'N',
      'SORT' => '400',
      'XML_ID' => 'a97de08c3077d8fb10a64541fb6186a5',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946659',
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
    'ru' => 'Откуда робот забирает данные',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
      'VALUE' => ' берет из системы',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => '7e703087dea8d650d5c8e8653bcde8c0',
    ),
    1 => 
    array (
      'VALUE' => 'берет с диска G',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => 'a1bed55c282ce5e2e3820e9f18470f88',
    ),
    2 => 
    array (
      'VALUE' => 'берет с FTP',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => '5f1b36f35c3db3b17f9f2de69d3e2064',
    ),
    3 => 
    array (
      'VALUE' => 'берет из почтового ящика',
      'DEF' => 'N',
      'SORT' => '400',
      'XML_ID' => '6bb4d00993f8f56085ba844d8300f585',
    ),
    4 => 
    array (
      'VALUE' => 'иной',
      'DEF' => 'N',
      'SORT' => '500',
      'XML_ID' => '8d4e0fb47656b1a052a0bfa4a3123afc',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946817',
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
    'ru' => 'Формат входящих файлов?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
      'VALUE' => 'строгий формат',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => 'cc06bca2db380c99beadc14ba507a224',
    ),
    1 => 
    array (
      'VALUE' => 'иной формат',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => '0f7776ef88fd788347d44fcdde1766a7',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946862',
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
    'ru' => 'Робот получит (пример)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946903',
  'USER_TYPE_ID' => 'enumeration',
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
    'DISPLAY' => 'CHECKBOX',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Куда робот отдает результаты',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
      'VALUE' => 'текст на почту',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => 'c76a3159a719a5d81b5df4bc8f2d5280',
    ),
    1 => 
    array (
      'VALUE' => 'файл на G',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => '2795a7310a4dbf01b2caeec6ce1bc559',
    ),
    2 => 
    array (
      'VALUE' => 'файл на FTP',
      'DEF' => 'N',
      'SORT' => '300',
      'XML_ID' => 'edb4fd20c5d40a6ac4645d44f7ca09b6',
    ),
    3 => 
    array (
      'VALUE' => 'иной вариант',
      'DEF' => 'N',
      'SORT' => '400',
      'XML_ID' => 'afd3cb86f9218ef6728c13e2e5b94c2b',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946967',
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
    'ru' => 'Формат исходящих файлов?',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
      'VALUE' => 'строгий формат',
      'DEF' => 'N',
      'SORT' => '100',
      'XML_ID' => 'daf9ad774d14293d1af1cb6015b79507',
    ),
    1 => 
    array (
      'VALUE' => 'иной формат',
      'DEF' => 'N',
      'SORT' => '200',
      'XML_ID' => 'e0216461be41f8c0fd4380e736fc4fbc',
    ),
  ),
));
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_9',
  'FIELD_NAME' => 'UF_CRM_9_1753946997',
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
    'ru' => 'Робот отдаст (пример)',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => NULL,
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => NULL,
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
    }

}
