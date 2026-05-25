<?php

namespace Sprint\Migration;


class Version20241023133615 extends Version
{
    protected $author = "lozovart";

    protected $description = "";

    protected $moduleVersion = "4.13.1";

    /**
     * @throws Exceptions\HelperException
     * @return bool|void
     */
    public function up()
    {
        $helper = $this->getHelperManager();
    $hlblockId = $helper->Hlblock()->saveHlblock(array (
  'NAME' => 'VerifyNumberPhone',
  'TABLE_NAME' => 'verify_number_phone',
  'LANG' => 
  array (
    'ru' => 
    array (
      'NAME' => 'Верификация номера телефона',
    ),
  ),
));
    $helper->Hlblock()->saveGroupPermissions($hlblockId, array (
  'administrators' => 'W',
));
        $helper->Hlblock()->saveField($hlblockId, array (
  'FIELD_NAME' => 'UF_TYPE',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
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
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Тип контакта',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => 'Тип контакта',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => 'Тип контакта',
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
            $helper->Hlblock()->saveField($hlblockId, array (
  'FIELD_NAME' => 'UF_VERIFY',
  'USER_TYPE_ID' => 'boolean',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'N',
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
    'ru' => 'Верифицирован флажок',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => 'Верифицирован флажок',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => 'Верифицирован флажок',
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
            $helper->Hlblock()->saveField($hlblockId, array (
  'FIELD_NAME' => 'UF_CONTACT_ID',
  'USER_TYPE_ID' => 'double',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'N',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'Y',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'PRECISION' => 4,
    'SIZE' => 20,
    'MIN_VALUE' => 0.0,
    'MAX_VALUE' => 0.0,
    'DEFAULT_VALUE' => NULL,
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Id контакта',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => 'Id контакта',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => 'Id контакта',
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
            $helper->Hlblock()->saveField($hlblockId, array (
  'FIELD_NAME' => 'UF_VALUE',
  'USER_TYPE_ID' => 'string',
  'XML_ID' => '',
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
    'ROWS' => 1,
    'REGEXP' => '',
    'MIN_LENGTH' => 0,
    'MAX_LENGTH' => 0,
    'DEFAULT_VALUE' => '',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Номер телефона',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => 'Номер телефона',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => 'Номер телефона',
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
        }
}
