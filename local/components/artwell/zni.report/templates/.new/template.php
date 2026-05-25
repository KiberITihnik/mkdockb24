<button class="ui-btn ui-btn-success download-excel" onclick="$('.zni-report').tableExport({type:'excel'});">Экспорт в Excel</button>
<?

$APPLICATION->IncludeComponent(
    'bitrix:main.ui.filter',
    '',
    [
        'FILTER_ID' => 'report_list',
        'GRID_ID' => 'report_list',
        'FILTER' => $arResult['FILTER'],
        'ENABLE_LIVE_SEARCH' => true,
        'ENABLE_LABEL' => true
    ]
);
?>

<br><br><br>
<table border="2" class="zni-report">
    <thead>
        <tr>
            <td bgcolor="#F2F2F2" rowspan="5" style="width: 100px;background-color: #F2F2F2">ID</td>
            <td bgcolor="#F2F2F2" rowspan="5" style="width: 100px;background-color: #F2F2F2">Дата подачи зни</td>
            <td bgcolor="#F2F2F2" rowspan="5" style="width: 100px;">Дата начала работ</td>
            <td bgcolor="#F2F2F2" rowspan="5" style="width: 100px;">Дата приемки</td>
            <td bgcolor="#F2F2F2" rowspan="5" style="width: 100px;">Тип документа ЗНИ</td>
            <td bgcolor="#F2F2F2" rowspan="5" style="width: 200px;">Название документа ЗНИ</td>
            <td bgcolor="#F2F2F2" rowspan="5" style="width: 100px;">ФИО инициатора ЗНИ</td>
            <td bgcolor="#F2F2F2" rowspan="5" style="width: 100px;">Подразделение инициатора</td>
            <td bgcolor="#F2F2F2" rowspan="5" style="width: 100px;">Другие подразделения, получающие выгоды от внедрения (текстовое поле)</td>
            <td bgcolor="#F2F2F2" colspan="15">Предварительная оценка</td>
            <td bgcolor="#F2F2F2" style="width: 500px">Прогнозные затраты по итогам написания ТЗ</td>
            <td bgcolor="#F2F2F2" colspan="6">Фактические затраты по факту реализации ЗНИ</td>
            <td bgcolor="#F2F2F2" colspan="6" rowspan="3">Фактический экономический эффект, через 3 мес. с момента реализации ЗНИ</td>
        </tr>
        <tr>
            <td bgcolor="#F2F2F2" rowspan="2" colspan="4">Предполагаемый экономический эффект (по плану инициатора ЗНИ)</td>
            <td bgcolor="#F2F2F2" colspan="8">Затраты</td>
            <td bgcolor="#DEF3E5" rowspan="3" style="width: 300px;"> Оценка выгоды по расчетам экономистов
                (при планируемой выгоде более 100 000 руб. в мес.)
            </td>
            <td  bgcolor="#DEF3E5" rowspan="3" style="width: 300px;">  Оценка сокращения трудозатрат по расчетам HR
                (при планируемом сокращении трудозатрат более чем 100 000 руб. в пересчете на ФОТ)
            </td>
            <td bgcolor="#DEF3E5" rowspan="3" style="width: 300px;"> Оценка суммы предполагаемых штрафов
                (при заявленой экономии от минимизации штрафов более 100 000 руб. в мес.)
            </td>
            <td bgcolor="#F2F2F2" colspan="7">Затраты</td>
        </tr>
        <tr>
            <td bgcolor="#F2F2F2" colspan="3">Управление оптимизации бизнес-процессов</td>
            <td bgcolor="#F2F2F2" colspan="5">Управление бизнес-приложений</td>
            <td bgcolor="#F2F2F2">Управление оптимизации бизнес-процессов</td>
            <td bgcolor="#F2F2F2" colspan="2">Управление оптимизации бизнес-процессов</td>
            <td bgcolor="#F2F2F2" colspan="4">Управление бизнес-приложений</td>
        </tr>
        <tr>
            <td bgcolor="#DEF3E5" style="width: 150px;">Выгода</td>
            <td bgcolor="#DEF3E5" style="width: 150px;">Сокращение трудозатрат</td>
            <td bgcolor="#DEF3E5" style="width: 200px;">Экономия от минимизации рисков
                (сумма риска * вероятность получить убыток от риска за месяц работы без данной доработки)</td>
                <td bgcolor="#DEF3E5" style="width: 200px;" >Экономия от минимизации штрафов
                    (сумма штрафа * вероятность получить штраф за месяц работы без данной доработки)</td>
            <td bgcolor="#FFF0CC" style="width: 150px;">Необходимость написания ТЗ</td>
            <td bgcolor="#FFF0CC" style="width: 150px;">Плановые трудозатраты на написание ТЗ</td>
            <td bgcolor="#FFE199" style="width: 150px;">Фактические трудозатраты на предварительную оценку</td>
            <td bgcolor="#FFF0CC" style="width: 150px;">Плановые трудозатраты на реализацию ЗНИ своими силами</td>
            <td bgcolor="#FFF0CC" style="width: 150px;">Плановые дополнительные затраты, необходимые для реализации ЗНИ</td>
            <td bgcolor="#FFF0CC" style="width: 150px;">Плановая стоимость работ подрядчика</td>
            <td bgcolor="#FFF0CC" style="width: 150px;">Плановые трудозатраты на реализацию ЗНИ с помощью роботизации (если есть возможность реализовать)</td>
            <td bgcolor="#FFF0CC" style="width: 150px;">Плановые дополнительные затраты, необходимые для реализации ЗНИ с помощью роботизации</td>
            <td bgcolor="#FFF0CC" style="height: 150px;width: 150px;"> Прогнозные затраты на реализацию по итогам написания ТЗ</td>
            <td bgcolor="#FFE199" colspan="2" > Фактические трудозатраты на реализацию ЗНИ УОБП	</td>
            <td bgcolor="#FFE199" colspan="2" > Фактические трудозатраты на реализацию ЗНИ	</td>
            <td bgcolor="#FFE199" style="width: 150px;"> Фактические дополнительные затраты, необходимые для реализации ЗНИ</td>
            <td bgcolor="#FFE199" style="width: 150px;"> Фактическая стоимость работ подрядчика</td>
            
            <td bgcolor="##00BFFF" colspan="3">Инициатор</td>
            <td bgcolor="#F2F2F2"  style="width: 150px;" colspan="1">Экономисты</td>
            <td  bgcolor="#F2F2F2"  style="width: 150px;" colspan="1">Юристы</td>
            <td bgcolor="#F2F2F2"  style="width: 150px;" colspan="1">HR</td>

        </tr>
    <tr>
        <td bgcolor="#DEF3E5">руб. в мес.</td>
        <td bgcolor="#DEF3E5">чел*час в мес.</td>
        <td bgcolor="#DEF3E5">руб. в мес.</td>
        <td bgcolor="#DEF3E5">руб. в мес.</td>
        <td bgcolor="#FFF0CC">Да/Нет</td>
        <td bgcolor="#FFF0CC">чел*час</td>
        <td bgcolor="#FFE199">чел*час</td>
        <td bgcolor="#FFF0CC">чел*час</td>
        <td bgcolor="#FFF0CC">руб.</td>
        <td bgcolor="#FFF0CC">руб.</td>
        <td bgcolor="#FFF0CC">чел*час</td>
        <td bgcolor="#FFF0CC">руб.</td>
        <td bgcolor="#DEF3E5">руб. в мес.</td>
        <td bgcolor="#DEF3E5">чел*час в мес.</td>
        <td bgcolor="#DEF3E5">руб. в мес.</td>
        <td bgcolor="#FFF0CC">руб.</td>
        <td bgcolor="#FFE199" style="width: 150px">чел*час</td>
        <td bgcolor="#FFE199" style="width: 150px">ФОТ в руб.</td>
        <td bgcolor="#FFE199" style="width: 150px">чел*час</td>
        <td bgcolor="#FFE199" style="width: 150px">ФОТ в руб.</td>
        <td bgcolor="#FFE199">руб.</td>
        <td bgcolor="#FFE199">руб.</td>
        <!-- <td bgcolor="#00BFFF">руб. в мес.</td> -->
        <!-- <td bgcolor="#00BFFF">руб. в мес.</td> -->
        <!-- <td bgcolor="#00BFFF">руб. в мес.</td> -->

            <td bgcolor="#00BFFF" style="width: 150px;" > Фактическая выгода, руб. в мес.</td>
            <td bgcolor="#00BFFF" style="width: 150px;"> Факт минимизации штрафов, руб. в мес.</td>
            <td bgcolor="#00BFFF" style="width: 150px;"> Факт сокращения трудозатрат, руб. в мес.</td>
            
            <!-- <td bgcolor="#BDE7CB" style="width: 150px;"> 3 мес. с момента реализации ЗНИ</td> -->
            <!-- <td bgcolor="#BDE7CB" style="width: 150px;"> 6 мес. с момента реализации ЗНИ</td>
            <td bgcolor="#BDE7CB" style="width: 150px;"> 12 мес. с момента реализации ЗНИ</td> -->
            <!-- <td bgcolor="#BDE7CB" style="width: 150px;"> 3 мес. с момента реализации ЗНИ</td> -->
            <!-- <td bgcolor="#BDE7CB" style="width: 150px;"> 6 мес. с момента реализации ЗНИ</td>
            <td bgcolor="#BDE7CB" style="width: 150px;"> 12 мес. с момента реализации ЗНИ</td> -->
            <!-- <td bgcolor="#BDE7CB" style="width: 150px;"> 3 мес. с момента реализации ЗНИ</td> -->
            <!-- <td bgcolor="#BDE7CB" style="width: 150px;"> 6 мес. с момента реализации ЗНИ</td>
            <td bgcolor="#BDE7CB" style="width: 150px;"> 12 мес. с момента реализации ЗНИ</td> -->

            <td bgcolor="#BDE7CB" style="width: 150px;" >руб. в мес.</td>
            <!-- <td bgcolor="#BDE7CB">руб.</td>
            <td bgcolor="#BDE7CB">руб.</td> -->
            <td bgcolor="#BDE7CB" style="width: 150px;" >руб. в мес.</td>
            <!-- <td bgcolor="#BDE7CB">руб.</td>
            <td bgcolor="#BDE7CB">руб.</td> -->
            <td bgcolor="#BDE7CB" style="width: 150px;" >руб. в мес.</td>
            <!-- <td bgcolor="#BDE7CB">час.</td>
            <td bgcolor="#BDE7CB">час.</td> -->

    </tr>
    </thead>
    <tbody>
        <?foreach ($arResult['DEALS'] as $deal):
            $dateCreate = new DateTime();
            $dateCreate = $dateCreate->setTimestamp(strtotime($deal['DATE_CREATE']));
            $deal['DATE_CREATE'] = $dateCreate->format('d.m.Y');


            ?>
        <tr>
            <td><a href="/crm/deal/details/<?=$deal['ID']?>/"><?=$deal['ID']?></a></td>
            <td><?=$deal['DATE_CREATE']?></td>
            <td><?=$deal['UF_CRM_1621198217970']?></td>
            <td><?=$deal['UF_CRM_1620381200']?></td>
            <td><?=$deal['DIRECTION']?></td>
            <td><?=$deal['UF_CRM_1613722228802']?></td>
            <td><?echo "{$deal['CREATED_BY_LAST_NAME']} {$deal['CREATED_BY_NAME']} {$deal['CREATED_BY_SECOND_NAME']}"?></td>
            <td><?=$deal['DEPARTMENT']?></td>
            <td><?=$deal['UF_CRM_1620295295360']?></td>
            <td><?echo number_format(str_replace('|RUB','',$deal['UF_CRM_1611753219852']), 2, ',', '');?></td>
            <td><?echo number_format($deal['UF_CRM_1611753285416'],2,',','')?></td>
            <td><?echo number_format($deal['UF_CRM_1614773192']*$deal['UF_CRM_1611764133038']/100,2,',','')?></td>
            <td><?echo number_format(($deal['UF_CRM_1614773448']*$deal['UF_CRM_PROPERTY_VEROYATNOST_POLUCHIT_SHTRAF_']/100),2,',','')?></td>
            <td><?echo ($deal['UF_CRM_1612433919387']==='0')?'Нет':'Да'?></td>
            <td><?=$deal['UF_CRM_1612434439363']?></td>
            <td><?=$deal['UF_CRM_1614773735']?></td>
            <td><?=$deal['UF_CRM_1612433850805']?></td>
            <td><?echo number_format(str_replace('|RUB','',$deal['UF_CRM_1612433873389']), 2, ',', '');?></td>
            <td><?echo number_format(str_replace('|RUB','',$deal['UF_CRM_1612433889724']), 2, ',', '');?></td>
            <td><?=$deal['UF_CRM_1612433973243']?></td>
            <td><?echo number_format(str_replace('|RUB','',$deal['UF_CRM_1612434150102']), 2, ',', '');?></td>
            <td><?echo number_format(str_replace('|RUB','',$deal['UF_CRM_1612434565819']), 2, ',', '');?></td>
            <td><?str_replace('|RUB','',$deal['UF_CRM_1612434525436']);?></td>
            <td><?echo number_format($deal['UF_CRM_1618591126252'],2,',','')?></td>
            <td><?echo number_format($deal['UF_CRM_1614774342'],2,',','')?></td>
            <td><?=$deal['UF_CRM_1612504969380']?></td>
            <td><?echo number_format($deal['UF_CRM_1612504969380'] * 400,2,',','')?></td>
            <td><?=$deal['UF_CRM_1612504919653']?></td>
            <td><?echo number_format($deal['UF_CRM_1612504919653'] * 400,2,',','')?></td>
            <td><?echo number_format(str_replace('|RUB','',$deal['UF_CRM_1612504934501']),2,',','')?></td>
            <td><?echo number_format($deal['UF_CRM_1612504943796'],2,',','')?></td>
            
            <!-- Фактическая выгода, руб. -->
            <td bgcolor="#00BFFF"><?echo number_format($deal['UF_CRM_1612504841012'],2,',','')?></td>  
            <!-- Указание фактической суммы минимизированных рисков -->
            <!-- <td bgcolor="#00BFFF"><?echo number_format($deal['UF_CRM_1614774706'],2,',','')?></td> -->
            <td bgcolor="#00BFFF"><?echo number_format($deal['UF_CRM_1618602512812'],2,',','')?></td>
            <!-- Факт сокращения трудозатрат, чел.час -->
            <!-- <td bgcolor="#00BFFF"><?echo number_format($deal['UF_CRM_1612504876460'],2,',','')?></td> -->
            <td bgcolor="#00BFFF"><?echo number_format($deal['UF_CRM_1667203198170'],2,',','')?></td>

            <td><?echo number_format($deal['UF_CRM_1621241238'],2,',','')?></td>
            <!-- <td><?echo number_format($deal['UF_CRM_1621241247'],2,',','')?></td>
            <td><?echo number_format($deal['UF_CRM_1621241262'],2,',','')?></td> -->

            <td><?echo number_format($deal['UF_CRM_1621241288'],2,',','')?></td>
            <!-- <td><?echo number_format($deal['UF_CRM_1621241293'],2,',','')?></td>
            <td><?echo number_format($deal['UF_CRM_1621241306'],2,',','')?></td> -->

            <!-- <td><?echo number_format($deal['UF_CRM_1621241348'],2,',','')?></td> -->
            <td><?echo number_format($deal['UF_CRM_1667211466997'],2,',','')?></td>
            <!-- <td><?echo number_format($deal['UF_CRM_1621241353'],2,',','')?></td>
            <td><?echo number_format($deal['UF_CRM_1621241364'],2,',','')?></td> -->
        </tr>
    <?endforeach;?>
    </tbody>
</table>
<script type="text/javascript">
    BX.addCustomEvent('BX.Main.Filter:apply', BX.delegate(function (command, params) {
            window.location.reload();
    }));
</script>