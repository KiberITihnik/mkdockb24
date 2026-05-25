<?php

namespace Sprint\Migration;


class AddDealAutoanswerTaskStatus20241111091228 extends Version
{
    protected $author = "xkaplaart";

    protected $description = "";

    protected $moduleVersion = "4.12.6";

    /**
     * @throws Exceptions\HelperException
     * @return bool|void
     */
    public function up()
    {
        $helper = $this->getHelperManager();
        $helper->UserTypeEntity()->saveUserTypeEntity(array (
  'ENTITY_ID' => 'CRM_DEAL',
  'FIELD_NAME' => 'UF_CRM_DEAL_AUTOANSWER_TASK_STATUS',
  'USER_TYPE_ID' => 'enumeration',
  'XML_ID' => '',
  'SORT' => '100',
  'MULTIPLE' => 'N',
  'MANDATORY' => 'N',
  'SHOW_FILTER' => 'N',
  'SHOW_IN_LIST' => 'Y',
  'EDIT_IN_LIST' => 'N',
  'IS_SEARCHABLE' => 'N',
  'SETTINGS' => 
  array (
    'DISPLAY' => 'LIST',
    'LIST_HEIGHT' => 1,
    'CAPTION_NO_VALUE' => '',
    'SHOW_NO_VALUE' => 'Y',
  ),
  'EDIT_FORM_LABEL' => 
  array (
    'ru' => 'Статус отправки сообщения',
  ),
  'LIST_COLUMN_LABEL' => 
  array (
    'ru' => 'Статус отправки сообщения',
  ),
  'LIST_FILTER_LABEL' => 
  array (
    'ru' => 'Статус отправки сообщения',
  ),
  'ERROR_MESSAGE' => 
  array (
    'ru' => 'Статус отправки сообщения',
  ),
  'HELP_MESSAGE' => 
  array (
    'ru' => 'Статус отправки сообщения',
  ),
  'ENUM_VALUES' => 
  array (
    0 => 
    array (
      'VALUE' => 'Сообщение доставлено',
      'DEF' => 'N',
      'SORT' => '500',
      'XML_ID' => 'success',
    ),
    1 => 
    array (
      'VALUE' => 'Сообщение не доставлено не найдена контактная информация',
      'DEF' => 'N',
      'SORT' => '500',
      'XML_ID' => 'error-data',
    ),
    2 => 
    array (
      'VALUE' => 'Сообщение не доставлено ошибка отправки',
      'DEF' => 'N',
      'SORT' => '500',
      'XML_ID' => 'error-send',
    ),
  ),
));
    }

}
