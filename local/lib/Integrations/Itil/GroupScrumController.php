<?php
namespace Local\Integrations\Itil;
use Local\Integrations\Itil\TaskServices;
class GroupScrumController
{
    private $taskServices;
    public function __construct()
    {
        $this->taskServices = new TaskServices();
    }
    public function processRequest($data, &$userGroups)
    {
        if (empty($data['users'])) {
            echo 'Вы отправили пустой запрос.';
            return false;
        }

        $userGroups = $this->taskServices->getUserGroups($data['users']);
        return $userGroups;
    }
}