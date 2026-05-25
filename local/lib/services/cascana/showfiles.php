<?php

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

CModule::IncludeModule('crm'); //crm
CJSCore::init("sidepanel");

?>

<!DOCTYPE html>
<html>

<head>
    <link rel="stylesheet" href="/local/css/cascanashowfiles.css">
</head>

<table class="main-grid-table deal-file-table">
    <thead class="main-grid-header"">
    <tr class=" main-grid-row-head deal-file-table-head">
        <th class="main-grid-cell-head main-grid-cell-static main-grid-cell-checkbox">
                    <span class="main-grid-cell-head-container">
                        <span class="main-grid-checkbox-container main-grid-head-checkbox-container">
                            <input class="main-grid-checkbox main-grid-row-checkbox main-grid-check-all"
                                   type="checkbox" title="Отметить все/снять отметку у всех">
                        </span>
                    </span>
        </th>
        <th class="main-grid-cell-head main-grid-cell-left main-grid-col-sortable main-grid-draggable preview">
            <div class="main-grid-cell-inner preview" >
                <span class="main-grid-head-title">Превью</span>
            </div>
        </th>
        <th class="main-grid-cell-head main-grid-cell-left main-grid-col-sortable main-grid-draggable">
            <div class="main-grid-cell-inner" >
                <span class="main-grid-head-title">Название</span>
            </div>
        </th>
        <th class="main-grid-cell-head main-grid-cell-left main-grid-col-sortable main-grid-draggable" >
            <div class="main-grid-cell-inner" >
                <span class="main-grid-head-title">Изменен</span>
            </div>
        </th>
        <th class="main-grid-cell-head main-grid-cell-left main-grid-col-sortable main-grid-draggable">
            <div class="main-grid-cell-inner" >
                <span class="main-grid-head-title">Размер</span>
            </div>
        </th>
        <th class="main-grid-cell-head main-grid-cell-static main-grid-special-empty"></th>
    </tr>
    </thead>

    <tbody class="deal-file-table-tbody">
        <?
        $url = $_SERVER['HTTP_REFERER'];
        $deal_url = explode('/', $url, -1);
        $deal_id = array_pop($deal_url);

        $arFilter = array(
            "ID" => $deal_id, //выбираем определенную сделку по ID
            "CHECK_PERMISSIONS" => "N" //не проверять права доступа текущего пользователя
        );
        $arSelectFields = array(
            'ID',
            'UF_CRM_1615486334735', //пользовательское свойство
        );

        $res = CCrmDeal::GetListEx([], $arFilter, false, false,	$arSelectFields, []);
        while ($fields = $res->fetch()) {
            $arfields = $fields["UF_CRM_1615486334735"];
            foreach ($arfields as $file) {
                $d_File = CFile::GetByID($file);
                $deal_File = $d_File->Fetch();?>

                <tr class="main-grid-row main-grid-row-body" data-object-id="<?php echo $deal_File["ID"];?>">
                    <td class="main-grid-cell main-grid-cell-checkbox">
                                <span class="main-grid-cell-content">
                                    <input type="checkbox" class="main-grid-row-checkbox main-grid-checkbox" title="Отметить для редактирования">
                                </span>
                    </td>
                    <td class="main-grid-cell main-grid-cell-left preview">
                        <div class="main-grid-cell-inner preview">

                            <a href=<?php echo '"'.'https://'.$_SERVER['SERVER_NAME'].'/upload/'.$deal_File['SUBDIR'].'/'.$deal_File['FILE_NAME'].'"';?>
                               target="_blank"
                               onmouseover = "showDoc('<?php echo $deal_File['ID'];?>')"
                               onmouseout = "hideDoc('<?php echo $deal_File['ID'];?>')"
                            >
                                <img src=<?php echo '"'.'https://'.$_SERVER['SERVER_NAME'].'/upload/'.$deal_File['SUBDIR'].'/'.$deal_File['FILE_NAME'].'"';?>>
                                </img>
                            </a>
                        </div>
                    </td>
                    <td class="main-grid-cell main-grid-cell-left">
                        <div class="main-grid-cell-inner">
                                    <span class="main-grid-cell-content" >
                                        <span class="bx-disk-folder-title" style="cursor: pointer;"
                                              data-title=<?php echo '"'.$deal_File['FILE_NAME'].'"';?>>
                                            <a href=<?php echo '"'.'https://'.$_SERVER['SERVER_NAME'].'/upload/'.$deal_File['SUBDIR'].'/'.$deal_File['FILE_NAME'].'"';?>
                                               target="_blank"
                                               onmouseover = "showDoc('<?php echo $deal_File['ID'];?>')"
                                               onmouseout = "hideDoc('<?php echo $deal_File['ID'];?>')"
                                            >
                                                    <?php echo $deal_File['FILE_NAME'];?>
                                                </a>
                                                <span id="<?php echo $deal_File['ID'];?>" style="display: none; position: absolute;">
                                                    <img class="tooltip" src=<?php echo '"'.'https://'.$_SERVER['SERVER_NAME'].'/upload/'.$deal_File['SUBDIR'].'/'.$deal_File['FILE_NAME'].'"';?>>
                                                    </img>
                                                </span>
                                        </span>
                                    </span>
                        </div>
                    </td>
                    <td class="main-grid-cell main-grid-cell-left" >
                        <div class="main-grid-cell-inner">
                                    <span class="main-grid-cell-content">
                                        <?php echo $deal_File['TIMESTAMP_X'];?>
                                    </span>
                        </div>
                    </td>
                    <td class="main-grid-cell main-grid-cell-left" >
                        <div class="main-grid-cell-inner">
                                    <span class="main-grid-cell-content">
                                        <?php echo number_format($deal_File['FILE_SIZE'] / 1024, 2) . ' KB';?>
                                    </span>
                        </div>
                    </td>
                    <td class="main-grid-cell"></td>
                </tr>
            <?}?>
        <?}?>
    </tbody>
</table>

<div class="downloadbuttons">
    <button class="ui-btn ui-btn-success" onclick="DL_ARC('ALL')">Скачать все</button>
    <button class="ui-btn ui-btn-success" onclick="DL_ARC('NOT')">Скачать выбранные</button>
</div>


<script>
    (function($) {
        $.fn.checkboxTable = function() {
            target = this;

            // Клик по checkbox в шапке таблицы.
            $(target).on('click', 'thead input.main-grid-checkbox', function() {
                var check = this;
                $(this).parents('table').find('tbody input.main-grid-row-checkbox').each(function() {
                    if ($(check).is(':checked')) {
                        $(this).prop('checked', true);
                        $(this).parents('tr.main-grid-row.main-grid-row-body').addClass('filerowselected');
                    } else {
                        $(this).prop('checked', false);
                        $(this).parents('tr.main-grid-row.main-grid-row-body').removeClass('filerowselected');
                    }
                });
            });

            // Клик по checkbox в строке таблицы.
            $(target).on('click', 'tbody input.main-grid-row-checkbox', function() {
                var parents = $(this).parents('table.main-grid-table.deal-file-table');
                if ($(this).is(':checked')) {
                    $(this).parents('tr.main-grid-row.main-grid-row-body').addClass('filerowselected');
                    $(parents).find('thead input.main-grid-checkbox').prop('checked', true);
                } else {
                    $(this).parents('tr.main-grid-row.main-grid-row-body').removeClass('filerowselected');
                    if ($(parents).find('tbody :checkbox:checked').length == 0) {
                        $(parents).find('thead input.main-grid-checkbox').prop('checked', false);
                    }
                }
            });

            // Клик по строке таблицы
            $(target).on('click', 'tbody.deal-file-table-tbody tr', function(event) {
                console.log(event.target);
                if (event.target.tagName === 'SPAN' || event.target.tagName === 'TD' || event.target.tagName === 'DIV') {
                    console.log($(this).find('input.main-grid-row-checkbox'));
                    $(this).find('input.main-grid-row-checkbox').trigger('click');
                }
            });
        };
    })(jQuery);

    async function DL_ARC(choose) {
        function getPageTitle() {
            const el = document.getElementById('pagetitle');
            if (el && el.innerText.trim()) {
                return el.innerText.trim().replace(/[^a-z0-9а-яё\-_\s]/gi, '_');
            }
            // Фолбэк: заголовок вкладки
            return (document.title || 'DealArchive').trim().replace(/[^a-z0-9а-яё\-_\s]/gi, '_');
        }

        const Appeal = 'Archive--' + getPageTitle() + '.zip';
        const ID = [];

        let Trows;
        if (choose === 'ALL'){
            Trows = document.getElementsByClassName('main-grid-row main-grid-row-body');
        }
        if (choose === 'NOT'){
            Trows = document.getElementsByClassName('main-grid-row main-grid-row-body filerowselected');
        }

        for (let Trow of Trows)
        {
            let dealId = Trow.dataset.objectId;
            if (dealId !== undefined)
            {
                ID.push(dealId);
            }
        }

        if (ID.length === 0) return;

        const ArchiveDATA = {
            ArcTitle: Appeal,
            AppealDocsID: ID,
        };
        const arc_json = JSON.stringify(ArchiveDATA);

        const url_zip = "/local/lib/services/cascana/createarchive.php";
        const response = await fetch( url_zip , {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json;charset=utf-8'
            },
            body: arc_json,
        });

        const blob = await response.blob(); // download as Blob object

        $(".downloadbuttons").append('<a>');
        const link = $(".downloadbuttons a")[0];

        link.setAttribute('type', 'hidden');
        link.setAttribute('href', URL.createObjectURL(blob));
        link.setAttribute('download', Appeal);
        link.click();
        link.remove();
    }

    function showDoc(ID) {
        document.getElementById(ID).style.display="block";
    }
    function hideDoc(ID) {
        document.getElementById(ID).style.display="none";
    }
</script>

<script>
    $('.deal-file-table').checkboxTable();
</script>

</html>