<?php
global $APPLICATION;
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetTitle("Обновление поле «Подтверждено», или «Не подтверждено» в ЗНИ");
\Bitrix\Main\UI\Extension::load("ui.stepprocessing"); ?>
    <script>
        let bitProcessing = new BX.UI.StepProcessing.Process({
            id : "zni",
            controller : "bit:userfieldextensions.ymsh",
            messages : {
                DialogTitle : "Обновление поле «Подтверждено», или «Не подтверждено» в ЗНИ",
                DialogSummary : "После запуска произойдет запуск фонового процесса"
            },
            queue : [
                {
                    action : "firstZni",
                    title : "Получаем общее количество завершенных ЗНИ",
                },
                {
                    action : "secondZni",
                    title : "Идет обработка ...",
                }
            ],
            showButtons : {
                stop : true,
                close : true,
                start : true
            }
        });

    </script>
    <style>
        #wrap54{
            display: flex;
            flex-direction: column;
            width: 500px;
        }
        .ui-btn{
            margin-bottom: 10px;
        }
    </style>
    <div id="wrap54">
        <button onclick="bitProcessing.showDialog()" class="ui-btn ui-btn-primary">Запустить</button>
    </div>

<?php require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>