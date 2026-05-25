<?php

namespace ChelBit\Base\Installer;

use Bitrix\Forum\ForumTable;
use Bitrix\Main\Config\Option;
use \Bitrix\Main\IO;
use Bitrix\Main\Loader;
use \ChelBit\Base\Installer\Core\BaseInstaller;
use \ChelBit\Base\Installer\Core\Installable;
use \ChelBit\Base\Installer\Core\InstallerException;

class ForumInstaller extends BaseInstaller
{
    protected array $errors = [];

    /**
     * Устанавливает форум
     * @param string $forumXmlId XML ID форума
     * @param array $addParams Массив параметров в формате аргумента CForumNew::Add
     * @param bool $deleteData Удалять при вызове метода удаления
     * @throws InstallerException
     * @throws \Bitrix\Main\LoaderException
     */
    public function __construct(
        protected readonly string $forumXmlId,
        protected readonly array $addParams,
        protected readonly bool $deleteData = false,
    )
    {
        if (empty($this->forumXmlId)) {
            throw new InstallerException("XML forum ID empty");
        }

        if (empty($this->addParams)) {
            throw new InstallerException("Forum add params empty");
        }

        if(!Loader::includeModule('forum')) {
            throw new InstallerException("Forum module not installed");
        }
    }

    public function install(): void
    {
        $existsForumId = $this->getExistsForumId();
        if(!$existsForumId) {
            $this->result = $this->addForum();
        }
        else $this->result = $existsForumId;

        parent::install();
    }

    public function addForum() {
        $forumId = \CForumNew::Add($this->addParams);

        return $forumId;
    }

    public function uninstall(): void
    {
        $this->result = $forumId = $this->getExistsForumId();

        if($this->deleteData && $forumId) {
            ForumTable::delete($forumId);
        }

        parent::uninstall();
    }

    public function getExistsForumId() : int|null {
        $existsForum = ForumTable::getRow([
            'select' => ['ID'],
            'filter' => ['XML_ID' => $this->forumXmlId]
        ]);

        return ($existsForumId = intval($existsForum["ID"])) && $existsForumId > 0 ? $existsForumId : null;
    }
}