<?php

namespace ChelBit\Base\Installer\File;

use \ChelBit\Base\Installer\Core\BaseInstaller;
use \ChelBit\Base\Installer\Core\InstallerException;
use \Bitrix\Main\IO;
use \ChelBit\Base\Installer\Core\Installable;
use \ChelBit\Base\Installer\Core\InstallMode;

abstract class FileInstaller extends BaseInstaller
{
    public array $excludedFiles = [
        '.',
        '..',
        '.gitkeep'
    ];
    public array $namespacedDirs = [
        'js',
        'components',
        'gadjets',
        'activities'
    ];
    protected array $errors = [];

    /**
     * Копирует файлы
     * @param string $sourceDir Исходная папка
     * @param string $targetDir Папка, в которую будут скопированы файлы
     * @throws InstallerException
     */
    public function __construct(
        protected readonly string $sourceDir,
        protected readonly string $targetDir,
    )
    {
        if (!is_dir($this->sourceDir)) {
            throw new InstallerException("Directory '{$this->sourceDir}' does not exist");
        }

        if (!is_dir($this->targetDir) && !$this->proceedTargetDirNotFound()) {
            throw new InstallerException("Directory '{$this->targetDir}' does not exist");
        }

        clearstatcache();
    }

    abstract public function installFile($source, $target): bool;

    abstract public function uninstallFile($source, $target): bool;

    public function install(): void
    {
        $this->installMode = InstallMode::$install;
        $this->manageFile($this->getFiles());
        parent::install();
    }

    public function uninstall(): void
    {
        $this->installMode = InstallMode::$uninstall;
        $this->manageFile($this->getFiles());
        parent::uninstall();
    }

    protected function getFiles(): array
    {
        return $this->getRecursiveFileStructure($this->sourceDir);
    }

    protected function getRecursiveFileStructure($path) {
        $path = rtrim($path, '/');
        $foundFiles = glob($path . '/{*,.*}', GLOB_BRACE);

        $files = [];
        foreach ($foundFiles as $file) {
            if(in_array(basename($file), $this->excludedFiles))
                continue;

            if(is_dir($file)) {
                $dirStructure = $this->getRecursiveFileStructure($file);
                $files[basename($file)] = $dirStructure ?: [];
                continue;
            }

            $fileName = str_replace($path.'/', '', $file);
            $fileName = explode('/', $fileName);

            $files[] = reset($fileName);
        }

        return $files;
    }

    protected function proceedTargetDirNotFound(): bool
    {
        return mkdir($this->targetDir, 0755, recursive: true);
    }

    /**
     * @throws InstallerException
     * TODO РЕФАКТОРИНГ
     */
    protected function manageFile(string|array $file, string|array ...$path): void
    {
        $target = [$this->targetDir];
        $source = [$this->sourceDir];

        foreach ($path as $dir) {
            $target[] = $dir;
            $source[] = $dir;
        }

        foreach ($file as $childDir => $child) {
            $fileTarget = $target;
            $fileSource = $source;


            if (is_array($child)) {
                $childPath = [...$path, $childDir];

                $targetDir = implode('/', $fileTarget) . '/' . $childDir . '/';
                $targetDir = IO\Path::getDirectory($targetDir);

                if (!is_dir($targetDir) && InstallMode::isInstallMethod($this->getInstallMethod())) {
                    mkdir($targetDir, 0755, true);
                }

                $this->manageFile($child, ...$childPath);

                if (is_dir($targetDir) && InstallMode::isUninstallMethod($this->getInstallMethod()) && empty(glob($targetDir . '/*/*'))) {
                    rmdir($targetDir);
                }

                continue;
            }

            if(!empty($child)) {
                $fileTarget[] = $child;
                $fileSource[] = $child;
            }

            $fileTarget = implode('/', $fileTarget);
            $fileSource = implode('/', $fileSource);


            if (!call_user_func([$this, $this->getFileInstallMethod()], $fileSource, $fileTarget)) {
                $this->errors[] = $fileTarget;
            }

        }
    }

    protected function proceedErrors(): void
    {
        foreach ($this->errors as $error) {
            continue;
        }
    }

    public function getFileInstallMethod(): string
    {
        return $this->installMode ? 'installFile' : 'uninstallFile';
    }
}