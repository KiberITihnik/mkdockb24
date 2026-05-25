var SECTION_VISIBILITY  = BX.namespace('SECTION_VISIBILITY')
SECTION_VISIBILITY.showIcon = '<svg style="width:14px; height: 14px;" aria-hidden="true" focusable="false" data-prefix="fas" data-icon="chevron-down" class="" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><path fill="currentColor" d="M207.029 381.476L12.686 187.132c-9.373-9.373-9.373-24.569 0-33.941l22.667-22.667c9.357-9.357 24.522-9.375 33.901-.04L224 284.505l154.745-154.021c9.379-9.335 24.544-9.317 33.901.04l22.667 22.667c9.373 9.373 9.373 24.569 0 33.941L240.971 381.476c-9.373 9.372-24.569 9.372-33.942 0z"></path></svg>';
SECTION_VISIBILITY.hideIcon = '<svg style="width:14px; height: 14px;" aria-hidden="true" focusable="false" data-prefix="fas" data-icon="chevron-up" class="" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><path fill="currentColor" d="M240.971 130.524l194.343 194.343c9.373 9.373 9.373 24.569 0 33.941l-22.667 22.667c-9.357 9.357-24.522 9.375-33.901.04L224 227.495 69.255 381.516c-9.379 9.335-24.544 9.317-33.901-.04l-22.667-22.667c-9.373-9.373-9.373-24.569 0-33.941L207.03 130.525c9.372-9.373 24.568-9.373 33.941-.001z"></path></svg>';
SECTION_VISIBILITY.hasDataIcon = '<svg style="width:10px; height: 10px;" aria-hidden="true" focusable="false" data-prefix="fas" data-icon="dot-circle" class="" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path fill="#86ad03" d="M256 8C119.033 8 8 119.033 8 256s111.033 248 248 248 248-111.033 248-248S392.967 8 256 8zm80 248c0 44.112-35.888 80-80 80s-80-35.888-80-80 35.888-80 80-80 80 35.888 80 80z"></path></svg>';
SECTION_VISIBILITY.hasNotDataIcon = '<svg style="width:10px; height: 10px;" aria-hidden="true" focusable="false" data-prefix="fas" data-icon="dot-circle" class="" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path fill="#cccccc" d="M256 8C119.033 8 8 119.033 8 256s111.033 248 248 248 248-111.033 248-248S392.967 8 256 8zm80 248c0 44.112-35.888 80-80 80s-80-35.888-80-80 35.888-80 80-80 80 35.888 80 80z"></path></svg>';
SECTION_VISIBILITY.infoIcon = '<svg version="1.1" id="Capa_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="14px" y="14px" viewBox="0 0 512 512" style="width:14px; height: 14px;enable-background:new 0 0 512 512;" xml:space="preserve"><g><g><path d="M256,0C114.497,0,0,114.507,0,256c0,141.503,114.507,256,256,256c141.503,0,256-114.507,256-256 C512,114.497,397.492,0,256,0z M256,472c-119.393,0-216-96.615-216-216c0-119.393,96.615-216,216-216 c119.393,0,216,96.615,216,216C472,375.393,375.384,472,256,472z"/></g></g><g><g><path d="M256,214.33c-11.046,0-20,8.954-20,20v128.793c0,11.046,8.954,20,20,20s20-8.955,20-20.001V234.33 C276,223.284,267.046,214.33,256,214.33z"/></g></g><g><g><circle cx="256" cy="162.84" r="27"/></g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g></svg>';
SECTION_VISIBILITY.pop = {};
SECTION_VISIBILITY.FL = [
    "Автоинформирование-Показания",
    "Автоинформирование-Долги",
    "ГОРСЕРВ-заявка на бытовые услуги",
    "Тарифы и нормативы потребления",
    "Начисления способы",
    "Оплата способы",
    "Общежития",
    "ЛК",
    "Качество доставки квитанций",
    "Прочие консультации",
    "Качество работы фронтофиса. Тема не определена, требует решения руководителя",
    "Организация работы фронт-офиса"
];
SECTION_VISIBILITY.FL_DOLG = [
    "Заключение, Расторжение, Переоформление, Разделение, Выдача договора",
    "Показания ПУ прием",
    "Бытовое начсиление, в т.ч. Перерасчёты",
    "ОДН, в т.ч. Перерасчёты",
    "АКТ БУ, в т.ч. Перерасчёты",
    "Пеня, в т.ч. Перерасчёты",
    "Внесение изменений в базу данных",
    "Тариф заявление на смену",
];
SECTION_VISIBILITY.FL_OPL_DOLG = [
    "Претенезии о задолженности (досудебные)",
    "Сумма к оплате",
    "Реструктуризация долга",
    "Справки выдача",
    "Поиск оплаты",
    "Перенос оплаты",
    "Возврат оплаты",
];
SECTION_VISIBILITY.FL_VZYSC = [
    "Арест снятие, отзыв ИД",
    "Возврат ДС - по ИД",
    "Ненадлежащий должник",
    "Начислении ГП",
    "Исковое производство",
    "Банкротсктво ФЛ",
    "Ограничение, уведомление",
];
SECTION_VISIBILITY.UL = [
    "Договорнорасчётный вопрос",
    "Оплата, Долг",
    "Ограничения",
    "Общая консультация",
    "Автоинформирование-Показания",
    "Автоинформирование-Долги",
    "ЛК, ЭДО",
    "Тема не определена, напарвлено в отдел по работе с ЮЛ",
    "НЭСК",
    "ПУ",
];
SECTION_VISIBILITY.FL_ENERG = [
    "Ущерб вследствие некачественной поставки",
    "Качество поставки",
    "МПИ, срок службы, консультация по установке ПУ",
    "Замена, установка в ИЖС ПУ заявка",
    "Замена, установка в МКД ПУ заявка",
    "Опломбирование  ПУ в МКД заявка",
    "Опломбирование ПУ в МКД заявка",
    "Опломбирование в ИЖС ПУ заявка",
    "Опломбирование  в ИЖС ПУ заявка",
    "Проверка в ИЖС ПУ, в т.ч. Неисправность",
    "Проверка в МКД ПУ, в т.ч. Неисправность",
    "Спор по установке ПУ",
    "Снятие пломбы самостоятельное на приборе учета ИЖС",
    "Снятие пломбы самостоятельное на приборе учета МКД",
    "Хищение проверка несанкционированного потребления",
    "Настройка тарификатора, времени в  ПУ в ИЖС",
    "Настройка тарификатора, времени в  ПУ МКД",
];
SECTION_VISIBILITY.themes = [
    {
        'ID':44,
        'NAME':'ФЛ Дог-Расч'
    },
    {
        'ID':45,
        'NAME':'ФЛ Общее'
    },
    {
        'ID':46,
        'NAME':'ФЛ Оплата, Долг'
    },
    {
        'ID':47,
        'NAME':'ФЛ Взыскание'
    },
    {
        'ID':48,
        'NAME':'ЮЛ'
    },
    {
        'ID':49,
        'NAME':'ФЛ Энергоучет'
    },
];
SECTION_VISIBILITY.popups = {
    // 63: '',
    // 64: '',
    // 65: '',
    // 66: '',
    // 67: '',
    68: 'Оплату необходимо производить до 10 числа месяца, следующего за расчетным. С 01 мая 2021 г. оплатить коммунальную услугу по электроснабжению без взимания комиссии можно будет следующими способами: 1. Личный кабинет физических лиц ООО «Уралэнергосбыт»; 2. ПАО «Сбербанк» – в офисах, через онлайн-сервисы или устройства самообслуживания;  3. Подразделения АО «Почта России», при отсутствии на территории офисов и устройств самообслуживания ПАО «Сбербанк»',
    69: '!!!Установка и опломбировка ИПУ в общежитиях НЕ ВОЗМОЖНА без реконструкции общедомовых сетей. 1. Общежития без ОДПУ: начисление производится количеству зарегистрированных в соответствии с нормативом потребления. Перерасчеты при временном отсутствии  - ПРОИЗВОДЯТСЯ; 2. Общежития с ОДПУ: общий расход по ОДПУ за месяц/общее кол-во зарегистрированных во всем доме*кол-во зарегистрированных в жилом помещении. Перерасчеты при временном отсутствии  - НЕ ПРОИЗВОДЯТСЯ.',
    70: 'Возможности ЛК: 1. Вы сможете передавать показания и отслеживать их историю. 2. Оплачивать счета за электроэнергию без комиссии. Чеки об оплате оперативно приходят на личную электронную почту. 3. Просматривать квитанции, каждый месяц они сохраняются в Личном кабинете. Информация размещается раньше чем придёт бумажная квитанция и сможете отказаться от неё при желании. 4. В один личный кабинет возможно завести лицевые счета родственников для оплаты и передачи показаний. ЛК очень удобен в использовании. Инструкция по регистрации в личном кабинете расположена на сайте Уралэнергосбыт.',
    71: 'Заявление "Заявление о недоставке квитанций" заполняет оператор и выдает на подпись потребителю',
    72 : 'Устная консультация',
    74: 'Необходимо предоставить паспорт (при наличии несоверш. собственников скан страницы паспорта родителей с детьми), документ о праве собственности, показание ПУ (фото, паспорт). Рекомендовано решение суда для разделения ЛС, договор соцнайма, договор купли-продажи (при смене собственника и наличии долга на ЛС), справка о количестве зарегистрированных (при отсутствии ПУ). Номер телефона, эл/почта для контакта с потребителем. В зависимости от темы, содержание пакета может меняться.',
    75: 'Ввод показаний, сверка ПУ, рекомендация способов передачи показаний (ЛК, 8-800-2222-500, 8-351-214-71-14, сайт, при оплате через Сбербанк)',
    76:'Необходимо предоставить паспорт, документ о праве собственности. Подтверждения оснований для перерасчета. Номер телефона, эл/почта для контакта с потребителем.',
    77:'Необходимо предоставить паспорт, документ о праве собственности. Подтверждения оснований для перерасчета. Номер телефона, эл/почта для контакта с потребителем.',
    78:'Необходимо предоставить паспорт, документ о праве собственности. Подтверждения оснований для перерасчета (при наличии сам АКТ БУ). Номер телефона, эл/почта для контакта с потребителем.',
    79:'Необходимо предоставить паспорт, документ о праве собственности. Подтверждения оснований для перерасчета. Номер телефона, эл/почта для контакта с потребителем',
    80:'Необходимо предоставить паспорт, документ о праве собственности. Документ, подтверждающий изменение состава семьи. Номер телефона, эл/почта для контакта с потребителем.',
    81: '1. Для понижающего тарифа: паспорт, документ о праве собственности, технический паспорт на дом (должна быть указана стац. эл/плита или стац. эл/отопление) или акт разграничения балансовой принадлежности, подтверждающий наличие стац. эл/плиты или стац. эл/котла. Номер телефона, эл/почта для контакта с потребителем. Подтверждение перевода строящегося дома или садового домика из нежилого в жилой. В сельской местности при строительстве дома тариф населения ""Общий"". Для тарифа сельской местности необходимо подтверждение, что дом переведен в статус ""ЖИЛОЙ"" (ЕГРН).2. Для изменения тарифа, дифференцированного по зонам суток: паспорт, документ о праве собственности, показание, заявление ""Заявление на смену тарифа"". Информируем клиента, что изменения тарифа произойдет с 1-го числа месяца следующего за расчетным.',
    82: 'Необходимо предоставить паспорт, документ о праве собственности. При необходимости платежные документы, подтверждающие оплату. Номер телефона, эл/почта для контакта с потребителем.',
    83: 'Необходимо предоставить паспорт, документ о праве собственности',
    84: 'Рассрочка не принимается, если потребитель уже отключен или документы в суде. Необходимо предоставить паспорт, документ о праве собственности. Принимаем заявление о рассрочке с указанием желаемого графика погашения задолженности. Номер телефона, эл/почта для контакта с потребителем.',
    85: 'Уточняем для чего нужна справка (для приставов см. раздел "ФЛ Взыскание"). Необходимо предоставить паспорт, документ о праве собственности. Формируем справку с факсимильной подписью Святых А.Б. и печатью и отправляем на печать. В случае, если потребителю необходим подлинник справки как вариант сохраняем в pdf и направляем по эл. почте потребителю, в остальных случаях звоним руководителю.',
    86: 'Необходимо предоставить паспорт, документ о праве собственности. Платежные документы, подтверждающие оплату (!!!Внимательно прочитать чек об оплате и вкладку "Платежи" в БФЛ "Сигма"). Номер телефона, эл/почта для контакта с потребителем.',
    87: 'Необходимо предоставить паспорт, документ о праве собственности. Платежные документы, подтверждающие оплату. Номер телефона, эл/почта для контакта с потребителем.',
    88: 'Необходимо предоставить паспорт, документ о праве собственности. Платежные документы на сумму не менее суммы переплаты. Банковские реквизиты для перечисления переплаты. Номер телефона, эл/почта для контакта с потребителем.',
    91: 'См. таблицу ПИР. Паспорт и регистрация, выписка о наличии собственности или отмена судебного приказа, справка о списании денежных средств, реквизиты для возврата.',
    92: 'См. таблицу ПИР. Необходимо предоставить паспорт, документ о праве собственности. Номер телефона, эл/почта для контакта с потребителем.',
    93: 'См. таблицу ПИР. Необходимо предоставить паспорт, документ о праве собственности. Номер телефона, эл/почта для контакта с потребителем.',
    94: 'Необходимо предоставить паспорт, документ о праве собственности, определение Арбитражного суда ЧО. Номер телефона, эл/почта для контакта с потребителем. Мораторная задолженность определяется до даты принятия заявления Арбитражным судом о признании должника банкротом. Мораторная задолженность считается таковой при завершении реализации имущества гражданина и освобождения от исполнения обязательств. После до даты принятия заявления Арбитражным судом потребитель должен оплачивать текущую задолженность в полном объеме.',
    95: 'Необходимо предоставить паспорт, документ о праве собственности, подтверждения оплаты. Ограничения/возобновления по заявкам УЭС за задолженность в МРСК стоимость услуги 1000,00руб. (потребителю отдельно будет выставлен счет). Номер телефона, эл/почта для контакта с потребителем. ',
    // 96: '',
    // 97: '',
    // 98: '',
    // 99: '',
    // 100: '',
    // 101: '',
    // 102: '',
    // 103: '',
    104: '1. претензия потребителя в произвольной форме с указанием размера ущерба; 2. документы, подтверждающие право собственности потребителя на поврежденное имущество (кассовые и товарные чеки, гарантийные обязательства, выданные при покупке имущества, а также иные документы, подтверждающие право собственности); 3. акты обследования поврежденного имущества, составленные организацией, уполномоченной изготовителем поврежденного имущества на выполнение функций по гарантийному и послегарантийному обслуживанию электробытового прибора (сервисного центра), с указанием причины повреждения и стоимости ремонта; 4. иные документы, подтверждающие наличие и размер ущерба, понесенного потребителем в связи с поставкой электрической энергии ненадлежащего качества либо с перерывами в электроснабжении более допустимых. 5. Необходимо предоставить паспорт, документ о праве собственности. Номер телефона, эл/почта для контакта с потребителем.',
    105: 'Принимаем заявление "Заявление Общий бланк" о низком качестве поставляемой ЭЭ. Сообщаем потребителю о создании комиссии, дата и время ее проведения будет сообщено по телефону. Необходимо предоставить паспорт, документ о праве собственности. Номер телефона, эл/почта для контакта с потребителем.',
    106: 'Если у ПУ закончился МПИ, то будет поверяться ПУ, но не меняться. Необходимо предоставить паспорт, документ о праве собственности. Номер телефона, эл/почта для контакта с потребителем.',
    107: '1. Если ПУ типа Матрица (расположен на столбе) находится в рабочем состоянии, то потребителю запрещено устанавливать другой ПУ. 2. Оформить два обращения: В Энергоучет и БФЛ (для занесения в базу данных). 3. Необходимо предоставить паспорт, документ о праве собственности. Номер телефона, эл/почта для контакта с потребителем. Принимаем ""Заявление на замену, опломб., снятие пломбы на ПУ"", в котором необходимо указать причину. ПО ЭЭ - заявка будет перенаправлена в сетевую организацию (СО). Потребитель может самостоятельно обратиться  в СО. По ТЭ - устанавливает собственник.',
    108: '1. Если ПУ типа АСКУЭ находится в рабочем состоянии, то потребителю запрещено менять, устанавливать другой ПУ. 2. Оформить два обращения: в Энергоучет и БФЛ (для занесения в базу данных). 3. Обозначить потребителю, что срок обработки согласно законодательству до 6 мес. 4. Принимаем ""Заявление на замену, опломб., снятие пломбы на ПУ"", в котором указываем причину. По ТЭ устанавливает собственник. 5. Необходимо предоставить паспорт, документ о праве собственности. Номер телефона, эл/почта для контакта с потребителем.',
    109: '1. Если ПУ типа АСКУЭ находится в рабочем состоянии, то потребителю запрещено менять, устанавливать другой ПУ. 2.  Оформить два обращения: В Энергоучет и БФЛ (для занесения в базу данных). 3. Рекомендовано паспорт, подтверждение права собственности 4. Указание причины, показания демонтированного и нового ПУ, паспорт ПУ. 5. Номер телефона, эл/почта для контакта с потребителем. 6. Принимаем ""Заявление на замену, опломб., снятие пломбы на ПУ""',
    110: '1. Если ПУ типа Матрица (расположен на столбе) находится в рабочем состоянии, то потребителю запрещено устанавливать другой ПУ. 2. Рекомендовано паспорт, подтверждение права собственности и указание причины. 3. Номер телефона, эл/почта для контакта с потребителем. 4. Заявка будет перенаправлена в СО. Потребитель может самостоятельно обратиться  в СО.',
    111: '1. Оформить два обращения: в Энергоучет и БФЛ (для занесения в базу данных). 2. Принимаем ""Заявление на замену, опломб., снятие пломбы на ПУ"" 3. Заявка будет перенаправлена в СО. Потребитель может самостоятельно обратиться  в СО. 4.  Необходимо предоставить паспорт, подтверждение права собственности и указание причины. Номер телефона, эл/почта для контакта с потребителем.',
    112: 'Принимаем "Заявление на замену, опломб., снятие пломбы на ПУ". Обозначить потребителю, что срок замены ПУ в случае неисправности за счет ГП согласно законодательству до 6 мес. (способ начисления: первые 3 месяца - по среднему расходу, далее - по нормативу). Потребитель может за свой счет заменить ПУ и подать заявку на опломбировку.  Необходимо предоставить паспорт, подтверждение права собственности и указание причины. Номер телефона, эл/почта для контакта с потребителем.',
    113: 'Принимаем "Заявление на замену, опломб., снятие пломбы на ПУ". При проверке будет составлен Акт о технической возможности установки ИПУ (ИЖС, коммунальные квартиры, квартиры коридорного типа и т.д.). По ТЭ  только для услуги отопления.  Необходимо предоставить паспорт, подтверждение права собственности и указание причины. Номер телефона, эл/почта для контакта с потребителем.',
    114: 'Принимаем заявление "Заявление Общий бланк" с указанием причины снятия пломбы. Необходимо предоставить паспорт, документ о праве собственности. Номер телефона, эл/почта для контакта с потребителем. Заявка будет перенаправлена в СО. Потребитель может самостоятельно обратиться  в СО.',
    115: 'Принимаем заявление "Заявление Общий бланк" с указанием причины снятия пломбы. Фото ПУ (номер ПУ, пломбы и показание) и оформляем заявку на опломбировку ПУ. Необходимо предоставить паспорт, подтверждение права собственности. Номер телефона, эл/почта для контакта с потребителем.',
    116: 'Принимаем заявление "Заявление Общий бланк". Рекомендовано паспорт, подтверждение права собственности и указание причины.',
    117: 'Принимаем "Заявление на замену, опломб., снятие пломбы на ПУ". Заявление будет отправлено в СО либо потребитель может самостоятельно обратиться в СО. Рекомендовано паспорт, подтверждение права собственности.',
    118: 'Принимаем "Заявление на замену, опломб., снятие пломбы на ПУ". Информируем о стоимости работ (пока отсутствует калькуляция). Потребитель может самостоятельно выполнить перетарификацию ПУ в специализированной организации. Рекомендовано паспорт, подтверждение права собственности.',
};
SECTION_VISIBILITY.addShowButton = function (afterNode) {
    var showButton = BX.create('div', {
        events: {
            click: BX.proxy(
                function(){
                    var button = BX.proxy_context;
                    var buttonContainer = BX.findParent(button, { tag: 'div' });
                    var sectionHeader = BX.findParent(buttonContainer, { tag: 'div' });
                    var sectionTitle = BX.findChildByClassName(sectionHeader, 'ui-entity-editor-header-title');
                    var section = BX.findParent(sectionHeader, { tag: 'div' });
                    var sectionContent = BX.findChildByClassName(section,'ui-entity-editor-section-content');
                    BX.adjust(sectionContent, { style: { display: 'block' } });
                    BX.remove(button);
                    SECTION_VISIBILITY.addHideButton(buttonContainer)
                },
                this
            )
        },
        html: '<span style="font-size: 1.5em; cursor: pointer; color: #2fc6f8; font-weight: bold" class="show-section-content">' + SECTION_VISIBILITY.showIcon + '</span>'
    })
    BX.append(showButton, afterNode);
}
SECTION_VISIBILITY.addHideButton = function (afterNode) {
    var showButton = BX.create('div', {
        events: {
            click: BX.proxy(
                function(){
                    var button = BX.proxy_context;
                    var buttonContainer = BX.findParent(button, { tag: 'div' });
                    var sectionHeader = BX.findParent(buttonContainer, { tag: 'div' });
                    var sectionTitle = BX.findChildByClassName(sectionHeader, 'ui-entity-editor-header-title');
                    var section = BX.findParent(sectionHeader, { tag: 'div' });
                    var sectionContent = BX.findChildByClassName(section,'ui-entity-editor-section-content');
                    BX.adjust(sectionContent, { style: { display: 'none' } });
                    BX.remove(button);
                    SECTION_VISIBILITY.addShowButton(buttonContainer)
                },
                this
            )
        },
        html: '<span style="font-size: 1.5em; cursor: pointer; color: #2fc6f8; font-weight: bold" class="show-section-content">' + SECTION_VISIBILITY.hideIcon + '</span>'
    })
    BX.append(showButton, afterNode);
}
SECTION_VISIBILITY.init = function () {
    if(!BX.CrmActivityEditor) return;
    var editorName = Object.keys(BX.CrmActivityEditor.items)[0];
    if (!editorName) {
        return;
    }
    var containerId = BX.CrmActivityEditor.items[editorName]._settings.containerID;
    if (!containerId) {
        return;
    }
    var container = BX(containerId);
    if (!container) {
        return;
    }
    var sections = BX.findChildrenByClassName(container,'ui-entity-editor-section')
    sections.shift();
    sections.map(function(section){
        var sectionId = section.attributes['data-cid'].value;
        var sectionHeader = BX.findChildByClassName(section,'ui-entity-editor-section-header');
        var sectionTitle = BX.findChildByClassName(sectionHeader, 'ui-entity-editor-header-title');
        var sectionContent = BX.findChildByClassName(section,'ui-entity-editor-section-content');
        var buttonContainer = BX.findChildByClassName(sectionHeader, 'visibility-buttons');
        if (!buttonContainer) {
            buttonContainer = BX.create('div', {
                attrs: {
                    className: "visibility-buttons"
                }
            });
            BX.insertAfter(buttonContainer, sectionTitle);
        }
        var button = BX.findChildByClassName(buttonContainer, 'show-section-content');
        if (button){
            button.remove();
        }
        var button = BX.findChildByClassName(buttonContainer, 'hide-section-content');
        if (button){
            button.remove();
        }
        SECTION_VISIBILITY.addShowButton(buttonContainer);
        BX.adjust(sectionContent, { style: { display: 'none' } });
    })

    var url = window.location.href.split('/crm/deal/details')[1];
    if(url ==='/0/?category_id=1' || url === '/0/?category_id=1&IFRAME=Y&IFRAME_TYPE=SIDE_SLIDER' ){
        var sectionsZNI = BX.findChildrenByClassName(container,'ui-entity-editor-section-edit');
        sectionsZNI.shift();
        sectionsZNI.map(function (section){
            section.style = 'display:none;';
        })
        document.querySelector("[data-cid='UF_CRM_1614328010']").style = 'display:none;';
        document.querySelector("[data-cid='UF_CRM_1620210560']").style = 'display:none;';
        document.querySelector("[data-cid='ASSIGNED_BY_ID']").style = 'display:none;';
        document.querySelector("[data-cid='UF_CRM_1620297330']").style = 'display:none;';
        document.querySelector("[data-cid='UF_CRM_1618594057735']").style = 'display:none;';
        document.querySelector("[data-cid='UF_CRM_1621198217970']").style = 'display:none;';
        document.querySelector("[data-cid='UF_CRM_1619119279356']").style = 'display:none;';
        document.querySelector("[data-cid='UF_CRM_1619119234599']").style = 'display:none;';
        document.querySelector("[data-cid='UF_CRM_1620381200']").style = 'display:none;';




        // document.querySelector(".ui-btn-success").addEventListener('click',(e)=>{
        //     e.preventDefault();
        //     return false;
        //     let selectDead = document.getElementsByName('UF_CRM_1621195564')[0];
        //     if(selectDead.selectedOptions[0].label === 'Да'){
        //         if(document.getElementsByName('UF_CRM_1621195609')[0].value === ''){
        //             document.getElementsByName('UF_CRM_1621195609')[0].parentElement.parentElement.parentElement.parentElement.classList.add('ui-entity-editor-field-error');
        //             return false;
        //         }
        //         if(document.getElementsByName('UF_CRM_1621195620')[0].value === ''){
        //             document.getElementsByName('UF_CRM_1621195620')[0].parentElement.parentElement.parentElement.parentElement.classList.add('ui-entity-editor-field-error');
        //             return false;
        //         }
        //
        //     }
        //     console.dir(selectDead)
        //     //console.log(123)
        // })
        document.querySelector("[data-cid='UF_CRM_1621195564']").addEventListener('change',(e)=>{
            if(e.target.value === '324'){
                //console.dir(document.getElementsByName('UF_CRM_1621195609')[0])
                //document.querySelector("[data-cid='UF_CRM_1621195609']").value = '';
                //document.querySelector("[data-cid='UF_CRM_1621195609']").innerHTML = '';
                document.getElementsByName('UF_CRM_1621195609')[0].value = '';
                document.getElementsByName('UF_CRM_1621195609')[0].innerHTML = '';
                document.getElementsByName('UF_CRM_1621195620')[0].value = '';


            }

        })



    }







    var tabs = document.querySelectorAll('.crm-entity-section-tab');
    // if(tabs){
    //     tabs.forEach((el)=>{
    //         if(el.dataset.tabId !== 'main' &&
    //             el.dataset.tabId !== 'tab_lists_53' &&
    //             el.dataset.tabId !== 'tab_deal' &&
    //             el.dataset.tabId !== 'tab_tree' &&
    //             el.dataset.tabId !== 'tab_event'
    //         ) {
    //             el.style='display:none';
    //         }
    //     })
    // }

}
SECTION_VISIBILITY.initInfo = function (){
    var fields = document.querySelectorAll('[data-cid*="UF_CRM_"] > div.ui-entity-editor-content-block');
    var fieldsContainers = document.querySelectorAll('[data-cid*="UF_CRM_"]');
    var fieldsContainersNew = [];
    for (let i =0; i < fieldsContainers.length;i++){
        if(fieldsContainers[i].style.display !== 'none'){
            fieldsContainersNew.push(fieldsContainers[i])
        }
    }
    for (let i =0; i < fields.length;i++){
        if(fieldsContainersNew[i].dataset.cid){
            if(SECTION_VISIBILITY.infoTitles[fieldsContainersNew[i].dataset.cid]){
                var popupText = '<div class="popup-text">'+SECTION_VISIBILITY.infoTitles[fieldsContainersNew[i].dataset.cid]+'</div>';
                var infoContainer = BX.create('div', {
                    attrs: {
                        className: "information"
                    },
                    dataset: {
                        uf: fieldsContainersNew[i].dataset.cid
                    },
                    html: '<span style="font-size: 1.5em; cursor: pointer; color: #2fc6f8; font-weight: bold" class="show-section-content">' + SECTION_VISIBILITY.infoIcon +  '</span>' + popupText
                });
                if(!document.querySelector('[data-uf="'+fieldsContainersNew[i].dataset.cid+'"]')){
                    fields[i].appendChild(infoContainer)
                    fields[i].style = "display:flex;justify-content: space-between;";
                }

            }
        }
    }

}
SECTION_VISIBILITY.fieldUpdate = function (event) {

    if(event.eventsNamespace === "BX.UI.EntityEditorField") {
        //console.log(event)
        // var xpath = "//div[contains(text(),'Автоинформирование-Показания')][last()]";
        // var matchingElement = document.evaluate(xpath, document, null, XPathResult.FIRST_ORDERED_NODE_TYPE, null).singleNodeValue;
        // if (matchingElement) {
        //     if (matchingElement.parentElement.parentElement) {
        //         if (localStorage.getItem('popupSaved') !== '1') {
        //             var divSaved = document.createElement('div');
        //             divSaved.classList.add('saved-options');
        //             divSaved.style = 'display:none';
        //             document.querySelector('body').insertBefore(divSaved, document.querySelector('.bx-layout-table'));
        //             for (let i = 0; i < matchingElement.parentElement.parentElement.children.length; i++) {
        //                 //console.log(matchingElement.parentElement.parentElement.children[i].cloneNode())
        //                 document.querySelector('.saved-options').appendChild(matchingElement.parentElement.parentElement.children[i].cloneNode(true))
        //             }
        //             SECTION_VISIBILITY.popup = matchingElement.parentElement.parentElement;
        //             localStorage.setItem('popupSaved', 1);
        //
        //         }
        //     }
        // }
        let themeValue = '';
        let type;
        let selectorTheme = document.getElementsByName('UF_CRM_1613758882792')[0];
        selectorTheme.addEventListener('change',(e)=>{
            themeValue = e.target.value;
            switch (themeValue) {
                case '44':
                    type = SECTION_VISIBILITY.FL;
                    break;
                case '45':
                    type = SECTION_VISIBILITY.FL_DOLG;
                    break;
                case '46':
                    type = SECTION_VISIBILITY.FL_OPL_DOLG;
                    break;
                case '47':
                    type = SECTION_VISIBILITY.FL_VZYSC;
                    break;
                case '48':
                    type = SECTION_VISIBILITY.UL;
                    break;
                case '49':
                    type = SECTION_VISIBILITY.FL_ENERG;
                    break;
            }
            let themes = document.getElementsByName('UF_CRM_1613758965076')[0];

            if (themeValue !== '') {
                [...themes.options].forEach((element) => {
                    element.style = 'display:block';
                    if (type.find(el => el === element.innerText) === undefined) element.style = 'display:none;'
                })
            }
        })
        let theme = document.getElementsByName('UF_CRM_1613758965076')[0];
        // if(theme){
        //     theme.addEventListener('change',(e)=>{
        //         if(SECTION_VISIBILITY.popups[e.target.value] !== undefined && SECTION_VISIBILITY.pop[e.target.value]!== 1){
        //             alert(SECTION_VISIBILITY.popups[e.target.value]);
        //             SECTION_VISIBILITY.pop[e.target.value] = 1;
        //             //console.log(SECTION_VISIBILITY.pop)
        //         }
        //         // var dialog = new BX.CDialog({
        //         //     'title' : 'title',
        //         //     'content' : '',
        //         //     'width':400,
        //         //     'height':400
        //         // });
        //         // dialog.Show();
        //
        //     })
        // }


        if(theme){
            theme.addEventListener('change',(e)=>{
                if(SECTION_VISIBILITY.popups[e.target.value] !== undefined && SECTION_VISIBILITY.pop[e.target.value]!== 1){
                    alert(SECTION_VISIBILITY.popups[e.target.value]);
                    SECTION_VISIBILITY.pop[e.target.value] = 1;
                }
                console.log(SECTION_VISIBILITY.dialog)
                if(e.target.value == 108 ||
                    e.target.value == 109 ||
                    e.target.value == 118 ||
                    e.target.value == 136 ||
                    e.target.value == 244 ||
                    e.target.value == 245 ||
                    e.target.value == 140
                ){

                    let code = '';
                    switch (e.target.value){
                        case '108':
                            code = '2';
                            break;
                        case '109':
                            code = '5';
                            break;
                        case '118':
                            code = '9';
                            break;
                        case '112':
                            code = '2';
                            break;
                        case '244':
                            code = '3';
                            break;
                        case '245':
                            code = '3';
                            break;
                        case '140':
                            code = '2';
                            break;
                    }
                    if(SECTION_VISIBILITY.dialog)SECTION_VISIBILITY.dialog.Show();
                }

            })
        }


        // if (document.getElementsByName('UF_CRM_1613758882792')[0] !== undefined) {
        //     themeValue = document.getElementsByName('UF_CRM_1613758882792')[0].value;
        // } else {
        //     let theme = document.querySelector('[data-cid*="UF_CRM_1613758882792"] > div.ui-entity-editor-content-block > .field-wrap > .field-item').innerText.trim();
        //     let findTheme = SECTION_VISIBILITY.themes.find(el => el.NAME === theme);
        //     if (findTheme !== undefined) themeValue = findTheme.ID.toString();
        // }
        // let popup = SECTION_VISIBILITY.popup;
        //
        // if (popup) {
        //     for (let i = 0; i < popup.children.length; i++) {
        //         popup.children[i].style = 'display:block';
        //     }
        //     var type;
        //     switch (themeValue) {
        //         case '44':
        //             type = SECTION_VISIBILITY.FL;
        //             break;
        //         case '45':
        //             type = SECTION_VISIBILITY.FL_DOLG;
        //             break;
        //         case '46':
        //             type = SECTION_VISIBILITY.FL_OPL_DOLG;
        //             break;
        //         case '47':
        //             type = SECTION_VISIBILITY.FL_VZYSC;
        //             break;
        //         case '48':
        //             type = SECTION_VISIBILITY.UL;
        //             break;
        //         case '49':
        //             type = SECTION_VISIBILITY.FL_ENERG;
        //             break;
        //     }
        //     console.log(themeValue)
        //     if (themeValue !== '') {
        //         [...popup.children].forEach((element) => {
        //             if (type.find(el => el === JSON.parse(element.dataset.item).NAME) === undefined) element.style = 'display:none;'
        //         })
        //     }
        //     //if (document.querySelector('[name="UF_CRM_1613758965076"]').value === '')
        //         //alert('Рекомендовано предоставить паспорт, документ о праве собственности, подтверждения показаний ПУ. А также разделение задолженности на Л\\С. В зависимости от темы, содержание пакета может меняться');
        // }
    }
}
SECTION_VISIBILITY.disableFields = function (){

    if(SECTION_VISIBILITY.ZniCategory !== '1')return false;
    var fields = document.querySelectorAll('[data-cid*=UF_CRM]');

    fields.forEach((field) =>{
        if(field.dataset.cid === 'UF_CRM_1618224114978')return;
        if(SECTION_VISIBILITY.ZniStage !== 'C1:NEW'){
            var changeButton = field.parentElement.parentElement.querySelector('.ui-entity-editor-header-actions');
            if(changeButton)
                changeButton.remove();
            var newContent = field.querySelector('.ui-entity-editor-content-block');

            if(newContent)
                newContent.style = 'pointer-events: none;';
        }else{
            if(field.parentElement.parentElement.dataset.cid !== 'main'){

                var changeButton = field.parentElement.parentElement.querySelector('.ui-entity-editor-header-actions');
                if(changeButton)
                    changeButton.remove();
                var newContent = field.querySelector('.ui-entity-editor-content-block');
                if(newContent)
                    newContent.style = 'pointer-events: none;';
            }
        }

    })
}
var urlParts = document.location.href.split('/crm/contact/details/');
SECTION_VISIBILITY.contactId = parseInt(urlParts[1]);
BX.ajax.get(
    '/local/tools/contact-section-visibility.php?contactId=' + SECTION_VISIBILITY.contactId,
    {},
    function (data) {
        SECTION_VISIBILITY.settings = JSON.parse(data)['sections'];
        SECTION_VISIBILITY.init();
    }
);
var urlParts = document.location.href.split('/crm/deal/details/');
SECTION_VISIBILITY.dealID = parseInt(urlParts[1]);
let data = {};
if(!isNaN(SECTION_VISIBILITY.dealID))data = {'dealID':SECTION_VISIBILITY.dealID};
BX.ajax.get(
    '/local/tools/info-titles.php',
    data,
    function (data) {
        data = JSON.parse(data);
        SECTION_VISIBILITY.infoTitles = data.TITLES;
        if(data.dealStage){
            SECTION_VISIBILITY.ZniCategory = data.dealCategory;
            SECTION_VISIBILITY.ZniStage = data.dealStage;
            SECTION_VISIBILITY.disableFields();
        }
        // if(data.POPUPS){
        //     SECTION_VISIBILITY.popups = data.POPUPS;
        // }
    }
);
BX.addCustomEvent('BX.Crm.EntityEditor:onRefreshLayout', function(){
    SECTION_VISIBILITY.init();
SECTION_VISIBILITY.initInfo();
    SECTION_VISIBILITY.disableFields();
});
BX.addCustomEvent('onAjaxSuccessFinish', function(e){

    if(e.url === '/local/tools/info-titles.php' || e.url === '/bitrix/tools/uf.php'){

        // var observer = new MutationObserver(function(mutations) {
        //     mutations.forEach(function(mutation) {
        //         if (mutation.type === "attributes" && mutation.attributeName === 'data-value') {
        //             let value = JSON.parse(mutation.target.dataset.value);
        //             if(SECTION_VISIBILITY.popups[value.VALUE] !== undefined)
        //                 alert(SECTION_VISIBILITY.popups[value.VALUE]);
        //         }
        //     });
        // });
        //
        // if(theme){
        //     observer.observe(theme, {
        //         attributes: true //configure it to listen to attribute changes
        //     });
        // }
        SECTION_VISIBILITY.initInfo();
    }
});
BX.addCustomEvent('BX.Crm.EntityEditor:onInit', function(){
    SECTION_VISIBILITY.init();
    SECTION_VISIBILITY.disableFields();
});
BX.addCustomEvent('BX.UI.Viewer.Controller:onSetItems',(event)=>{
    let popup = document.querySelector('.crm-list-end-deal-text');
})
BX.addCustomEvent('BX.UI.ActionPanel:created',(event)=>{
    let popup = document.querySelector('.crm-list-end-deal-text');
})
BX.addCustomEvent('onControlChanged',function (event){

    SECTION_VISIBILITY.fieldUpdate(event);
});
SECTION_VISIBILITY.saveIS = function (){
    let workDate = document.querySelector('#input-opt');

    let dealPUNum = document.querySelector("[name='UF_CRM_1617651569886']").value = workDate.value;
    let position = '',puNum = '';
    if(document.querySelector(".guid-position").classList.contains('disable-popup-el')){
        position = document.querySelector(".guid-postion-input").value;
    }
    if(document.querySelector(".pu-row").classList.contains('disable-popup-el')){
        puNum = ''
    }else{
        puNum = document.querySelector('.pu-num').value;
    }



    document.querySelector("[name='UF_CRM_1621840742443']").value = document.querySelector('#input-opt').value;
    document.querySelector("[name='UF_CRM_1621840078747']").value = position;
    document.querySelector("[name='UF_CRM_1621840063304']").value = puNum;
    document.querySelector("[name='UF_CRM_1621840093716']").value = '1';

    SECTION_VISIBILITY.dialog.Close();
}
BX.ready(()=>{
    let taskDetails = document.querySelector('.task-view-buttonset');
    if(taskDetails){
        let taskID = document.location.href.split('/tasks/task/view/')[1].split('/')[0];
        BX.ajax.get(
            '/local/tools/taskResponsible.php?taskID=' + taskID,
            {},
            function (data) {
                let hide = JSON.parse(data);
                //console.log(hide.hide)
                if(hide.hide === false){
                    taskDetails.style = 'display:block!important';
                }
            }
        );
    }
    var searchParams = new URLSearchParams(document.location.search);
    var companyID = searchParams.get("company_id");
    if(companyID !== null){
        var code = '3';
        BX.ajax.get(
            '/local/tools/sendToIS.php?companyId='+companyID+'&code='+code,
            {},
            function (data) {
                data = JSON.parse(data);
                console.log(data)
                SECTION_VISIBILITY.dialog = new BX.CDialog({
                    'title' : 'Выберите дополнительные параметры для отправки в ИС Энергоучет',
                    'content' : `
                                            <h2>Выберите дату предполагаемую дату работ</h2>
                                            <input type="text" id="input-opt" style="display: none" />
                                                <div id="pick-opt"></div>
                                            <div class="flex-parent">
                                            <div class="pu-row ${data.listPU.style}">
                                                <h2>Номер ПУ</h2>
                                                <select class="pu-num" >
                                                <option disabled>Выберите номер ПУ</option>
                                                <option value="${data.listPU.values}">${data.listPU.values}</option>
                                                </select>
                                            </div>
                                            <div class="guid-position-row" >
                                                <h2>Место установки пу</h2>
                                                <select class="guid-position ${data.position.select}">
                                                <option disabled>Выберите позицию</option>
                                                <option value="${data.position.values}">${data.position.values}</option>
                                                </select>
                                                <input class="guid-postion-input ${data.position.input}" type="text"/>
                                            </div>
                                            </div>

                                            <br>
                                            <button class="ui-btn ui-btn-success" onclick="SECTION_VISIBILITY.saveIS(this)">Отправить</button>
                                            `,
                    'width':600,
                    'height':600
                });
                picker.attach({
                    target: "input-opt",
                    container: "pick-opt",
                    disableday : data.dates,
                    startmon: true
                });

            }

        );
    }


})

//UI::Select::change


