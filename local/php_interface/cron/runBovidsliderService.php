<?php
use Local\Services\BovidSlider;

define("NOT_CHECK_PERMISSIONS", true);
define("NO_KEEP_STATISTIC", true);
define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);
define('NO_AGENT_STATISTIC', true);
define('PUBLIC_AJAX_MODE', true);
define('DisableEventsCheck', true);

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');


$bovid = new BovidSlider\BovidSliderService();

$bovid->setCountPeopleInOffice();                // №3 at Excel         Cascana
$bovid->setCountPeopleInOfficeMonth();           // №4 at Excel         Cascana

$bovid->setAvgWaiting();                         // №5 at Excel         Kuznetsov/Volodko

$bovid->setCountPeoplePreEntry();                // №6 at Excel         Cascana
$bovid->setCountPeopleCallToday();               // №7 at Excel         Cascana
$bovid->setCountPeopleCall();                    // №8 at Excel         Cascana
$bovid->setCountCallBack();                      // №9 at Excel         Cascana
$bovid->setCountActiveLinePeople();              // №10 at Excel        Cascana
$bovid->setCountChatPeople();                    // №11 at Excel        Cascana
$bovid->setCountChatPeopleMonth();               // №12 at Excel        Cascana

$bovid->setCountSitePeople();                    // №13 at Excel        Bitrix
$bovid->setCountSitePeopleMonth();               // №14 at Excel        Bitrix

$bovid->setCountFetchChatPeople();               // №15 at Excel        mock (manual enter)
$bovid->setCountFetchSitePeople();               // №16 at Excel        mock (manual enter)
$bovid->setCountFetchLkPeople();                 // №17 at Excel        mock (manual enter)

$bovid->setCountLkPeople();                      // №18 at Excel        mock (random add)
$bovid->setCountMobilePeople();                  // №19 at Excel        mock (random add)

            //  Total must be: from №3 until №19 (includes both)

//  Cron bitrix start:
//  */15 * * * * /usr/bin/php -f /home/bitrix/www/local/php_interface/cron/runBovidsliderService.php > /home/bitrix/www/local/log/services/bovid/run_`date +\%Y-\%m-\%d \%H-\%i`.log
