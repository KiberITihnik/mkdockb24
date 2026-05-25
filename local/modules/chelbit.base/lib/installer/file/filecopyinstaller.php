<?php

namespace ChelBit\Base\Installer\File;

use Exception;
use \Bitrix\Main\IO;
use \ChelBit\Base\Installer\Core\InstallerException;

/**
 * Устанавливает файлы путем копирования
 */
class FileCopyInstaller extends FileInstaller
{
    public $fileNamePostFix = '_old';
    public function installFile($source, $target) : bool {
        if(file_exists($target)) {
            copy($target, $this->getFileNameWithPostFix($target));
        }

        return copy($source, $target);
    }

    public function uninstallFile($source, $target) : bool {
        $deleted = file_exists($target) && is_file($target) && unlink($target);

        $targetWithPostFix = $this->getFileNameWithPostFix($target);
        if(file_exists($targetWithPostFix)) {
            copy($targetWithPostFix, $target);
            unlink($targetWithPostFix);
        }

        return $deleted;
    }

    public function getFileNameWithPostFix($filename) : string {
        return $filename . $this->fileNamePostFix;
    }
}