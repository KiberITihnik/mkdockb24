<?php
declare(strict_types=1);

namespace BIT\QuickPhrases\Helpers;

use \Bitrix\Main\Engine\CurrentUser;

class RightsManager
{
    private CurrentUser $currentUser;

    public function __construct()
    {
        $this->currentUser = CurrentUser::get();
    }

    public function getId()
    {
        return $this->currentUser->getId();
    }

    public function getUserGroups()
    {
        return $this->currentUser->getUserGroups();
    }
}