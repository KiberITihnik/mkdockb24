<?php

class BovidSliderComponent extends \CBitrixComponent
{
    public function executeComponent()
    {
        \Bitrix\Main\Loader::includeModule('iblock');

        $this->arResult = \Bitrix\Iblock\Elements\ElementBovidsliderTable::getList([
            'select' => ['ID', 'NAME', 'CODE', 'SORT', 'DETAIL_TEXT',
                         'ELEMENT_ID_' => 'ELEMENT_ID', 'GROUP_ID_' => 'GROUP_ID',
                         'DURATION_' => 'DURATION'    , 'DATA_FROM_BD_' => 'DATA_FROM_BD'],
            'filter' => ['=ACTIVE' => 'Y'],
            'order'  => ['SORT' => 'ASC'],
        ])->fetchAll();

        $prefix = date('H:i:s').'  ';
        $file = $_SERVER['DOCUMENT_ROOT'] . '/local/log/services/bovid/bovid_'.date('Y-m-d').'.log';
        file_put_contents($file, $prefix.'arResult:'.PHP_EOL);
        file_put_contents($file, print_r($this->arResult, true), FILE_APPEND);

//        $this->replaceAllDetailTextTemplateToBdData();                        // No actual
//        $this->hideSomeBovidsliderElementsAtFirstWorkDayOfMonth();            // No actual
        $this->putAllElementsToGroups();

        file_put_contents($file, $prefix.'Modify arResult:'.PHP_EOL, FILE_APPEND);
        file_put_contents($file, print_r($this->arResult, true), FILE_APPEND);
        file_put_contents($file, '---------------------------------'.PHP_EOL, FILE_APPEND);

        $this->includeComponentTemplate();
    }

    private function replaceAllDetailTextTemplateToBdData()             // TODO - delete after Nasty work
    {
        foreach ($this->arResult as $key => $value) {
            $value['DETAIL_TEXT'] = str_replace('#DATA_FROM_BD#', '', $value['DETAIL_TEXT']);
            $this->arResult[$key] = $value;
        }
    }

    private function hideSomeBovidsliderElementsAtFirstWorkDayOfMonth()
    {
        $hideCodeSet = ['countpeopleinofficemonth', 'countcallpeople', 'countcallback'];
        if (!$this->isTodayFirstWorkDayOfMonth()) return;

        $filtered = [];
        foreach ($this->arResult as $value) {
            $isFilterCase = in_array($value['CODE'], $hideCodeSet);
            if ($isFilterCase) continue;

            $filtered[] = $value;
        }

        $this->arResult = $filtered;
    }

    private function isTodayFirstWorkDayOfMonth()
    {
        $today = date('d.m.Y');
        $firstWorkDay = date('d.m.Y',strtotime('+0 weekdays'.date('F Y')));

        return ($today === $firstWorkDay);
    }

    private function putAllElementsToGroups()
    {
        $result = [];
        $mediaSet = ['video', 'image'];

        foreach ($this->arResult as $key => $value)
        {
            $groupId  = intval($value['GROUP_ID_VALUE']);
            $groupKey = 'GROUP_'.$groupId;

            $bdValue = $value['DATA_FROM_BD_VALUE'];
            $isNumericValue = !in_array($bdValue, $mediaSet);
            if ($isNumericValue) {
                $bdValue = number_format($bdValue, 0, '', ' ');
            }

            $element = [
                'TEXT'              => $value['DETAIL_TEXT'],
                'VALUE'             => $bdValue,
                'ELEMENT_ID'        => intval($value['ELEMENT_ID_VALUE']),
                'ELEMENT_DURATION'  => $value['DURATION_VALUE'],
            ];
            $result[$groupKey]['GROUP_ELEMENTS'][] = $element;
        }
        unset($value);

        foreach ($result as $groupKey => $groupValue)
        {
            foreach ($groupValue['GROUP_ELEMENTS'] as $currentGroupElement)
            {
                $media = $currentGroupElement['VALUE'];
                if (in_array($media, $mediaSet)) {
                    $afterHref = '';
                    if ($media === $mediaSet[0]) $afterHref = explode('href="', $currentGroupElement['TEXT'])[1];   // video
                    if ($media === $mediaSet[1]) $afterHref = explode('src="', $currentGroupElement['TEXT'])[1];    // image

                    $href = explode('"', $afterHref)[0];                    // href url
                    $newGroupElement = [
                        'SRC'               => $href,
                        'VALUE'             => $media,
                        'ELEMENT_ID'        => intval($currentGroupElement['ELEMENT_ID_VALUE']),
                        'ELEMENT_DURATION'  => $currentGroupElement['DURATION_VALUE'],
                    ];
                    $result[$groupKey]['GROUP_ELEMENTS'] = $newGroupElement;
                    break;
                }
            }
            $result[$groupKey]['GROUP_SIZE']     = count($groupValue['GROUP_ELEMENTS']);
            $result[$groupKey]['GROUP_DURATION'] = $groupValue['GROUP_ELEMENTS'][0]['ELEMENT_DURATION'];   // group duration = duration first element of group
        }
//        $this->arResult = array_merge($this->arResult, $result);
        $this->arResult = $result;
    }

}