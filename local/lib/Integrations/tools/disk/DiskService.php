<?php
namespace Local\Integrations\Tools\Disk;

use Bitrix\Main\Loader;
use Bitrix\Disk\File;
use Bitrix\Disk\Folder;
use Bitrix\Disk\Driver;

class DiskService
{
    private $storage;

    public function __construct($storageId)
    {
        Loader::includeModule('disk');
        $this->storage = Driver::getInstance()->getStorageByCommonId($storageId);

        if ($this->storage === null) {
            throw new \Exception("Storage not found.");
        }
    }

    public function getFilesFromFolder($folderName)
    {
        $rootFolder = $this->storage->getRootObject();

        if ($rootFolder === null) {
            throw new \Exception("Root folder not found.");
        }

        $securityContext = $this->storage->getCurrentUserSecurityContext();
        $folders = $rootFolder->getChildren($securityContext, [
            'filter' => ['=NAME' => $folderName]
        ]);

        $targetFolder = null;
        foreach ($folders as $folder) {
            if ($folder instanceof Folder && $folder->getName() === $folderName) {
                $targetFolder = $folder;
                break;
            }
        }

        if ($targetFolder === null) {
            throw new \Exception("Folder not found.");
        }

        return $this->getFilesWithExternalLinks($targetFolder, $securityContext);
    }

    private function getFilesWithExternalLinks(Folder $folder, $securityContext)
    {
        $files = $folder->getChildren($securityContext);
        $fileLinks = [];

        foreach ($files as $file) {
            if ($file instanceof File) {
                $urlManager = Driver::getInstance()->getUrlManager();
                $extLink = $file->addExternalLink([
                    'CREATED_BY' => 1,
                    'TYPE' => \Bitrix\Disk\Internals\ExternalLinkTable::TYPE_MANUAL,
                ]);
                $extLinkUrl = $urlManager->getShortUrlExternalLink([
                    'hash' => $extLink->getHash(),
                    'action' => 'default',
                ], true);

                $fileLinks[] = [
                    'name' => $file->getName(),
                    'link' => $extLinkUrl,
                    'hash' => $extLink->getHash()
                ];
            }
        }

        return $fileLinks;
    }
}