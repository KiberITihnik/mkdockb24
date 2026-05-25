<?php

Bitrix\Main\Loader::registerAutoLoadClasses(null, [
    'Local\Integrations\Tools\Loggers\LogToFile'            => '/local/lib/Integrations/tools/loggers/logtofile.php',
    'Local\Integrations\Tools\Deals\DealService'            => '/local/lib/Integrations/tools/deals/dealservice.php',
    'Local\Integrations\Tools\Disk\DiskService'             => '/local/lib/Integrations/tools/disk/DiskService.php',
    'Local\Integrations\Tools\Tasks\TaskService'            => '/local/lib/Integrations/tools/tasks/taskservice.php',
    'Local\Integrations\Tools\Comments\CommentService'      => '/local/lib/Integrations/tools/comments/commentservice.php',
    'Local\Integrations\Tools\Timeline\TimelineService'     => '/local/lib/Integrations/tools/timeline/timelineservice.php',
    'Local\Integrations\Tools\Files\FileService'            => '/local/lib/Integrations/tools/files/fileservice.php',
    'Local\Integrations\Tools\CsvFiles\CsvFileService'      => '/local/lib/Integrations/tools/files/csvfileservice.php',
    'Local\Integrations\Tools\Users\UserService'            => '/local/lib/Integrations/tools/users/userservice.php',
    'Local\Integrations\Tools\Iblocks\IblockService'        => '/local/lib/Integrations/tools/iblocks/iblockservice.php',
    'Local\Integrations\Tools\HighloadBlock\HighloadBlockHelper'        => '/local/lib/Integrations/tools/highloadBlock/HighloadBlockHelper.php',

    'Local\Integrations\Tools\Contacts\ContactService'      => '/local/lib/Integrations/tools/contacts/contactservice.php',
    'Local\Integrations\Tools\Fields\EnumFieldService'      => '/local/lib/Integrations/tools/fields/enumfieldservice.php',
    'Local\Integrations\Tools\Mail\BitrixMailService'       => '/local/lib/Integrations/tools/mail/bitrixmailservice.php',

    'Local\Integrations\Tools\Messengers\Viber\Redsms\RedsmsApiSimple' => '/local/lib/Integrations/tools/messengers/viber/class/redsms.php',
    'Local\Integrations\Tools\Messengers\ViberService'      => '/local/lib/Integrations/tools/messengers/viberservice.php',

    'Local\Integrations\SigmaToSed\TaskManager'             => '/local/lib/Integrations/SigmaToSed/class/taskManager.php',
    'Local\Integrations\SigmaToSed\DataTransfer'            => '/local/lib/Integrations/SigmaToSed/class/dataTransfer.php',

    'Local\Integrations\DealAutoAnswer\DealAutoAnswer'      => '/local/lib/Integrations/dealautoanswer/dealautoanswer.php',
    'Local\Integrations\DealAutoAnswerTask\DealAutoAnswerBase'      => '/local/lib/Integrations/dealautoanswertask/dealautoanswerbase.php',
    'Local\Integrations\DealAutoAnswerTask\DealAutoAnswerFirst'      => '/local/lib/Integrations/dealautoanswertask/dealautoanswerfirst.php',
    'Local\Integrations\DealAutoAnswerTask\DealAutoAnswerSecond'      => '/local/lib/Integrations/dealautoanswertask/dealautoanswersecond.php',
    'Local\Uploads\Ratings\RatingUploadService'             => '/local/lib/uploads/ratings/RatingUploadService.php',
    'Local\Uploads\Ul\Pu\Service'                           => '/local/lib/uploads/ul/pu/Service.php',
    'Local\Uploads\Ul\UlUploadService'                      => '/local/lib/uploads/ul/UlUploadService.php',
    'Local\Uploads\Fl\FlUploadService'                      => '/local/lib/uploads/fl/FlUploadService.php',
    'Local\Integrations\Dashboard\DashboardExport'          => '/local/lib/Integrations/dashboard/dashboardexport.php',
    'Local\Integrations\zup\ZupIntegration'                 => '/local/lib/Integrations/zup/ZupIntegration.php',
    'Local\Integrations\zup\DelegationTaskHandler'          => '/local/lib/Integrations/zup/DelegationTaskHandler.php',

    'Local\Service\CustomRest\CrmCompanyListByPhone' => '/local/lib/Service/CustomRest/CrmCompanyListByPhone.php',
    'Local\Service\CustomRest\CrmContactListByPhone' => '/local/lib/Service/CustomRest/CrmContactListByPhone.php',
    'Local\Service\CustomRest\CrmContactCustomList' => '/local/lib/Service/CustomRest/CrmContactCustomList.php',
    'Local\Service\CustomRest\CrmEntityCustomMergeBatch' => '/local/lib/Service/CustomRest/CrmEntityCustomMergeBatch.php',

    'Local\Services\Cascana\CascanaService'                 => '/local/lib/services/cascana/CascanaService.php',
    'Local\Services\ReceiptSubscriptionService\ReceiptSubscriptionService' => '/local/lib/services/receiptSubscriptionService/ReceiptSubscriptionService.php',

    'Local\UserTypes\CUserTypeAdditionalThemesList'         => '/local/lib/usertypes/cusertypeadditionalthemeslist/CUserTypeAdditionalThemesList.php',
    'Local\UserTypes\CUserTypeStringWithList'               => '/local/lib/usertypes/cusertypestringwithlist/CUserTypeStringWithList.php',

    'Local\Services\VerifyMultiFieldsContact\AddVerifyDealCardService'     => '/local/lib/services/verifyMultiFieldsContact/AddVerifyDealCardService.php',
    'Local\Services\VerifyMultiFieldsContact\SearchContactService'         => '/local/lib/services/verifyMultiFieldsContact/SearchContactService.php',
    'Local\Services\VerifyMultiFieldsContact\VerifyContactAndDealCard'     => '/local/lib/services/verifyMultiFieldsContact/VerifyContactAndDealCard.php',

    'Local\Integrations\Itil\TaskServices'                  => '/local/lib/Integrations/Itil/TaskServices.php',
    'Local\Integrations\Itil\TaskCreatorController'         => '/local/lib/Integrations/Itil/TaskCreatorController.php',
    'Local\Integrations\Itil\GroupScrumController'          => '/local/lib/Integrations/Itil/GroupScrumController.php',

    'Local\Integrations\RossetiOutage\RossetiOutageService'          => '/local/lib/Integrations/RossetiOutage/RossetiOutageService.php',
    'Local\Integrations\RossetiOutage\RossetiOutageController'       => '/local/lib/Integrations/RossetiOutage/RossetiOutageController.php',
    //'Local\Services\Dadata\DadataService'                 => '/local/lib/services/dadata/DadataService.php',

    'Local\Integrations\Chib\ChibIntegration'               => '/local/lib/Integrations/Chib/ChibIntegration.php',
    'Local\Services\Chib\ChibService'                       => '/local/lib/services/chib/ChibService.php',

    'Lib\Agent\NoteUser'                                    => '/local/lib/Agent/NoteUser.php',
    'Lib\Agent\DealToAnswerMailing'                         => '/local/lib/Agent/DealToAnswerMailing.php',

    'serviceJornal'               => '/local/lib/services/service-lists-list/serviceJornal.php',
    'Lib\XLSXWriter'                    => '/local/lib/xlsxwriter.php',

    'Local\Services\Histori_deal\HistoriDeal'                   => '/local/lib/services/histori_deal/histori_deal.php',
    'Local\services\service_deal\RepeatedDealDefinition'       => '/local/lib/services/service_deal/RepeatedDealDefinition.php',

    'Lib\UserType\CUserTypeStageDeal'   => '/local/lib/UserType/CUserTypeStageDeal.php',
    'Lib\UserType\CUserTypeCrmSourceList'   => '/local/lib/UserType/CUserTypeCrmSourceList.php',
    'Lib\Event\CrmDeal'                 => '/local/lib/Event/CrmDeal.php',
    'Lib\Event\YmshEvent'               => '/local/lib/Event/YmshEvent.php',
    'Lib\Event\Task'                    => '/local/lib/Event/Task.php',
    'Lib\Event\CustomRestManager' => '/local/lib/Event/CustomRestManager.php',
    'Lib\Handler'                       => '/local/lib/Handler.php',
    'Lib\Agent\NoteUserTimeline'        => '/local/lib/Agent/NoteUserTimeline.php',
    'Lib\Agent\EventSend'               => '/local/lib/Agent/EventSend.php',
    'Lib\Event\UpdateAppeal'            => '/local/lib/Event/UpdateAppeal.php',
    'Lib\Event\Itgrix'                  => '/local/lib/Event/Itgrix.php',
    'Lib\Event\EntityDetailsTabs' => '/local/lib/Event/EntityDetailsTabs.php',
    'Lib\Event\CriticalGroup' => '/local/lib/Event/CriticalGroup.php',
    'Lib\Event\CrmContact' => '/local/lib/Event/CrmContact.php',


    'Lib\Event\IMMessenger' => '/local/lib/Event/IMMessenger.php',
    'Local\Tools\CommentOld' => '/local/tools/commentOld.php',
    'Local\Tools\CTaskCommentItemOld' => '/local/tools/commentitemOld.php',

    // Временное решение отправки уведомлений о делегировании, после исправления можно удалить.
    'Lib\Event\TaskDelegateNotifyFix' => '/local/lib/Event/TaskDelegateNotifyFix.php',

    'Lib\Agent\IndicateAbsencePersonalData' => '/local/lib/Agent/IndicateAbsencePersonalData.php',
    'Lib\Handlers\Company\IndicationAbsencePersonalData' => '/local/lib/handlers/company/IndicationAbsencePersonalData.php',
    'two_comment_task'                  => '/local/lib/services/two_comment_task/two_comment_task.php',
    'Local\Tools\Extension\ExtensionManager'               => '/local/lib/tools/extension/ExtensionManager.php',
    'Lib\Crm\Deal\DealController'               => '/local/lib/Crm/Deal/DealController.php',
    'Local\Integrations\DataLake\DataLakeIntegration'               => '/local/lib/Integrations/DataLake/DataLakeIntegration.php',
    'Local\Integrations\DataLake\DataLakeService'               => '/local/lib/services/DataLake/DataLakeService.php',
    'Lib\Agent\AgentController'               => '/local/lib/Agent/AgentController.php',
    'Lib\Intranet\CustomCIntranetUtils'               => '/local/lib/Intranet/CustomCIntranetUtils.php',
    'TaskDeadline\TaskChange'                    => '/local/lib/services/task_kray_srok/TaskChange.php',
    'ZniVodaCounter\VodaCounter'         =>  '/local/lib/services/wm.servicesettings/class/VodaCounter.php',
    'Local\Features\WorkDaysCalc\WorkDaysCalc' => '/local/lib/features/WorkDaysCalc/WorkDaysCalc.php',
    'Local\Uploads\ArchiveData\AddUmshService' => '/local/lib/uploads/archive_data/umsh/addumsh.php',
    'autoresponse\AutoResponse'                    => '/local/lib/services/auto_response/class/AutoResponse.php',
    'Lib\Agent\Remark'        => '/local/lib/Agent/Remark.php',
    'Lib\Crm\Deal\AppealMPI'        => '/local/lib/Crm/Deal/AppealMPI.php',
    'Local\Service\CrmContactService' => '/local/lib/Service/CrmContactService.php',
	'Local\Service\CrmCompanyService' => '/local/lib/Service/CrmCompanyService.php',
    'Local\Service\CrmCustomTabService' => '/local/lib/Service/CrmCustomTabService.php',
    'SendMassengers\Massengers' => '/local/lib/services/masengers/class/Massengers.php',
    'EmailReader\EmailReaderService'         =>  '/local/lib/services/email_reader/EmailReader.php',

    'Local\Service\RabbitMQ\Consumer\RabbitMQConsumer' => '/local/lib/Service/RabbitMQ/Consumer/RabbitMQConsumer.php',
    'Local\Service\RabbitMQ\Producer\RabbitMQProducer' => '/local/lib/Service/RabbitMQ/Producer/RabbitMQProducer.php',
    'Local\Service\RabbitMQ\AbstractRabbitMQConnector' => '/local/lib/Service/RabbitMQ/AbstractRabbitMQConnector.php',
    'Local\Service\RabbitMQ\JsonMessageHandler' => '/local/lib/Service/RabbitMQ/JsonMessageHandler.php',

    'Lib\Event\InsElsStopList' => '/local/lib/Event/InsElsStopList.php',

    'Local\Components\Bit\GradeList\DealReportComponent' => '/local/components/bit/grade.list/class.php',
    'dubleDeal' => '/local/lib/services/dubledeal/dubleDeal.php',
    'Lib\Agent\Deal\IntermediateResponse' => '/local/lib/Agent/Deal/IntermediateResponse.php',

    'Local\Services\Unisender\TimelineRecord' => '/local/lib/services/unisender/TimelineRecord.php',
    'Local\Services\Unisender\UnisenderMailing' => '/local/lib/services/unisender/UnisenderMailing.php',
    'Local\Oracle' => '/local/lib/oracle/OCIdb.php',
    'Local\services\smsInfo\SmsInfo' => '/local/lib/services/smsInfo/SmsInfo/SmsInfo.php',
    'Local\Components\Ues\GradeList\DealReportComponent' => '/local/components/ues/face.to.face.service.report.ul/class.php',
    'Lib\Agent\TaskController'        => '/local/lib/Agent/TaskController.php',

    'Local\Integrations\LKUL2\LKULIntegration' => '/local/lib/Integrations/LKUL2/LKULIntegration.php',
    'Local\Tools\DB\MSSQL' => '/local/lib/tools/dbconnections/mssqlconnection.php',
    'Local\ActionFilter\TokenAuth' => '/local/lib/ActionFilter/TokenAuth.php',
    'Local\Controller\ExternalData' => '/local/lib/Controller/ExternalData.php'
]);

