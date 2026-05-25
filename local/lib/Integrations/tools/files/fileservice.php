<?php

namespace Local\Integrations\Tools\Files;

class FileService
{
    public function __construct()
    {

    }

    public static function createDirectoryPool($directories = [])
    {
        if (!is_array($directories) || count($directories) === 0) return false;

        $isCreatedAll = true;
        foreach ($directories as $path)
        {
            if (is_dir($path)) continue;

            $res = mkdir($path, 0755,  $recursive = true);
            if ($res === false) {
                echo 'Can not create directory: '.$path.PHP_EOL;
                $isCreatedAll = false;
            }
        }

        return $isCreatedAll;
    }

    public static function clearDirectoryByFileMask($directory = '', $fileMask = '') : bool
    {
        if (!is_string($directory) || $directory === '') return false;
        if (!is_string($fileMask) || $fileMask === '') return false;

        $path = $directory.$fileMask;
        $files = glob($path);
        if ($files === false) return true;
        if (is_array($files) && count($files) === 0) return true;

        $isDeletedAll = true;
        foreach ($files as $file)
        {
            $res = unlink($file);
            if ($res === false) {
                echo 'Can not delete file with path: '.$path.PHP_EOL;
                $isDeletedAll = false;
            }
        }
        return $isDeletedAll;
    }

    public static function checkPoolFilesExist($files = [], $baseDirectory = '')
    {
        if (!is_array($files) || count($files) === 0) return false;
        if (!is_dir($baseDirectory)) return false;

        $isExistAllFiles = true;
        foreach ($files as $file)
        {
            $fullFileName = $baseDirectory.$file;
            if (!file_exists($fullFileName)) {
                $isExistAllFiles = false;
                echo 'File not exist: '.$fullFileName.PHP_EOL;
                continue;
            }
        }
        return $isExistAllFiles;
    }

    public static function getPoolFilesTotalSize($files = [], $baseDirectory = '')
    {
        if (!is_array($files) || count($files) === 0) return false;
        if (!is_dir($baseDirectory)) return false;

        $totalSize = 0;
        $isExistAllFiles = true;
        foreach ($files as $file)
        {
            $fullFileName = $baseDirectory.$file;
            if (!file_exists($fullFileName)) {
                $isExistAllFiles = false;
                echo 'File not exist: '.$fullFileName.PHP_EOL;
                continue;
            }

            $totalSize += filesize($fullFileName);
        }
        if (!$isExistAllFiles) return false;

        return $totalSize;
    }

    public static function checkAllFilesDateWithDayOffset($files = [], $offset = 0)
    {
        if (!is_array($files) || count($files) === 0) return false;
        if (!is_int($offset) || $offset < 0 || $offset > 30) return false;

        $dateFormat = 'Y-m-d';
        $date = new \DateTime();

        $interval = 'P'.$offset.'D';
        $date->sub(new \DateInterval($interval));
        $checkDate = $date->format($dateFormat);

        $isAllFilesDateOk = true;
        foreach ($files as $path)
        {
            if (!file_exists($path)) {
                echo 'Can not find file with path: '.$path.PHP_EOL;
                $isAllFilesDateOk = false;
                continue;
            }

            $fileDate = date($dateFormat, filemtime($path));
            if ($fileDate !== $checkDate) {
                echo 'Can not find file with path: '.$path.PHP_EOL;
                $isAllFilesDateOk = false;
            }
        }

        return $isAllFilesDateOk;
    }

    public static function movePoolFiles($files = [], $sourcePath = '', $destinationPath = '')
    {
        if (!is_array($files) || count($files) === 0) return false;
        if (!is_string($sourcePath) || $sourcePath === '') return false;
        if (!is_string($destinationPath) || $destinationPath === '') return false;

        if (!is_dir($sourcePath)) {
            echo 'Can not find directory with path: '.$sourcePath.PHP_EOL;
            return false;
        }
        if (!is_dir($destinationPath)) {
            echo 'Can not find directory with path: '.$destinationPath.PHP_EOL;
            return false;
        }

        $isAllFilesMovedOk = true;
        foreach ($files as $file)
        {
            $path = $sourcePath.$file;
            if (!file_exists($path)) {
                echo 'Can not find file with path: '.$path.PHP_EOL;
                $isAllFilesMovedOk = false;
                continue;
            }

            $res = rename($path, $destinationPath.$file);
            if ($res === false) {
                echo 'Can not move file with path: '.$path.PHP_EOL;
                $isAllFilesMovedOk = false;
            };
        }

        return $isAllFilesMovedOk;
    }

}
