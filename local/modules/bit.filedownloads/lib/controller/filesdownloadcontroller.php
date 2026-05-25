<?
declare(strict_types=1);
namespace Bit\FileDownloads\Controller;
use \Bitrix\Main\Engine\Controller;
use \Bitrix\Main\Diag\Debug;
use \Bitrix\Main\Engine\Response\AjaxJson;
use \Bitrix\Main\Error;
use \ZipArchive as Zip;

class FilesDownloadController extends Controller {
    public function configureActions(): array
    {
        return ['filesDownload' => [
            'prefilters' => [

            ]
        ]];
    }

    public function returnError(Error $error) : AjaxJson {
        $this->errorCollection->setError($error);
        return AjaxJson::createError($this->errorCollection);
    }

    public function filesDownloadAction($filesIds, $entityId) : AjaxJson {
        $filesIds = array_filter($filesIds, fn ($fileId) => intval($fileId) > 0);

        if(empty($filesIds))
            $this->returnError(new Error("Некорректный ID файла"));

        $zip = new Zip();

        if(!is_dir($_SERVER["DOCUMENT_ROOT"] . '/upload/zip/'))
            mkdir($_SERVER["DOCUMENT_ROOT"] . '/upload/zip/',0755);

        $filenamePhysical = 'filesdownload_'.date('d-m-Y_H-i-s') . '.zip';
        $fileName = ($entityId . '.zip' ?: $filenamePhysical);
        $zip->open($_SERVER["DOCUMENT_ROOT"] . '/upload/zip/'.$filenamePhysical, Zip::CREATE | Zip::OVERWRITE);

        $addedFileNames = [];
        foreach($filesIds as &$fileId) {
            $fileId = intval($fileId);
            $fileArr = \CFile::GetFileArray($fileId);
            if ($fileArr["SRC"]) {
                $originalFileName = $fileArr["FILE_NAME"];
                $newFileName = $originalFileName;
                $counter = 1;
                while (in_array($newFileName, $addedFileNames)) {
                    $fileParts = pathinfo($originalFileName);
                    $newFileName = $fileParts['filename'] . '_' . $counter . '.' . $fileParts['extension'];
                    $counter++;
                }
                $zip->addFile($_SERVER["DOCUMENT_ROOT"] . $fileArr["SRC"], $newFileName);
                $addedFileNames[] = $newFileName;
            }
        }

        $zip->close();


        return AjaxJson::createSuccess(['src' => '/upload/zip/'.$filenamePhysical, 'filename' => $fileName]);
    }
}
?>