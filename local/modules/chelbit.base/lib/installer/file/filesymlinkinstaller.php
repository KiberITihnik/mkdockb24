<?php

namespace ChelBit\Base\Installer\File;

use Exception;
use \ChelBit\Base\Installer\Core\InstallerException;

/**
 * Устанавливает файлы путем создания символьных ссылок
 */
class FileSymlinkInstaller extends FileInstaller
{
    public function installFile($source, $target) : bool {
        return symlink($source, $target);
    }

    public function uninstallFile($source, $target) : bool {
        return file_exists($target) && is_link($target) && unlink($target);
    }
}