<?

namespace Local\UserTypes;

abstract class IblockPropList
{
    public static function PrepareSettings($arProperty)
    {
        $settings = $arProperty['USER_TYPE_SETTINGS'];
        if (!is_array($settings)) {
            $settings = [];
        }

        return $settings;
    }

    protected static function GetPropertyDropDownList(array $arValues, $arProperty, $value, $strHTMLControlName, $sID = '', $sAttr = ''): string
    {
        if ($arProperty['MULTIPLE'] !== 'Y') { // add empty value
            array_unshift($arValues, ['ID' => '', 'NAME' => GetMessage('IBLOCK_PROP_ELEMENT_LIST_NO_VALUE')]);
        }
        return static::GetDropdownList($arValues, $strHTMLControlName['VALUE'], $value['VALUE'], ($arProperty['MULTIPLE'] === 'Y'), $arProperty['COL_COUNT'], $sID, $sAttr, ($arProperty['USE_SEARCH'] === 'Y'));
    }

    protected static function GetDropDownList(array $arValues, $name, $value, $bMultiple = false, $size = 10, $sID = '', $sAttr = '', $bSearch = false): string
    {
        if (!is_array($value)) {
            $value = [$value];
        }

        if ($bMultiple) {
            $html = '<input type="hidden" name="' . $name . '[]" value=""><select size="' . $size . '" name="' . $name . '[]" multiple=multiple';
            $bSearch && ($html .= ' data-search');
        } else {
            $html = '<select name="' . $name . '"';
        }
        if (!empty($sID)) {
            $html .= ' id="' . htmlspecialchars($sID) . '"';
        }
        if (!empty($sAttr)) {
            $html .= ' ' . $sAttr;
        }
        $html .= '>';

        foreach ($arValues as $key => $val) {
            $attr = [];
            if (is_array($val)) {
                if (is_set($val, 'DATA')) {
                    foreach ($val['DATA'] as $kk => $vv) {
                        $attr[] = 'data-' . toLower($kk) . '="' . htmlspecialchars($vv) . '"';
                    }
                }
                $key = $val['ID'];
                $val = $val['NAME'];
            }

            $html .= '<option value="' . $key . '"';
            if (in_array($key, $value)) {
                $html .= ' selected';
            }
            if (!empty($attr)) {
                $html .= ' ' . join(' ', $attr);
            }
            $html .= '>' . $val . '</option>';
        }

        $html .= '</select>';
        return $html;
    }
}
