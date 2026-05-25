<?
declare(strict_types=1);
namespace Bit\UserFieldExtensions\Controller;
use \Bitrix\Main\Engine\Controller;
use \Bitrix\Main\ErrorCollection;
use \Bitrix\Main\Error;
use \Bitrix\Main\Loader;
use \Bitrix\Main\Config\Option;
use \Bitrix\Main\Engine\ActionFilter;
use \Bitrix\Main\Engine\Response;
use \Bitrix\Main\Diag\Debug;
use \Bitrix\Main\Engine\Response\AjaxJson;
use \Bitrix\Main\FileTable;
use \Bitrix\Main\Application;
use \Bitrix\Main\IO\File;
use \Bitrix\Main\Data\ManagedCache;

class UserFieldFileController extends Controller {
    public function configureActions(): array
    {
        return [];
    }

    public function __construct() {
        parent::__construct();
        $this->errorCollection = new ErrorCollection();

    }

    public function changeFileNameAction($fileId, $fileName) : AjaxJson {

        if(empty($fileId) || empty($fileName)) {
            $this->errorCollection->setError(new Error("Ошибка в параметрах запроса"));
            return AjaxJson::createError($this->errorCollection);
        }

        $file = \CFile::GetByID($fileId)->Fetch();
        if(empty($file)) {
            $this->errorCollection->setError(new Error("Файл с ID $fileId не найден"));
            return AjaxJson::createError($this->errorCollection);
        }

        $newName = $this->renameFile(intval($fileId), $fileName);

        return AjaxJson::createSuccess([$newName]);
    }

    function renameFile(int $fileId, string $newName) {

        $fileArr = \CFile::GetFileArray($fileId);
        if(empty($fileArr))
            return false;

        $path = '/'.\COption::GetOptionString("main", "upload_dir", "upload").'/'.$fileArr['SUBDIR'].'/'.$fileArr['FILE_NAME'];
        $fileExtension = end(explode('.', $fileArr["FILE_NAME"]));
        $newName = "$newName.$fileExtension";
        $newPath = '/'.\COption::GetOptionString("main", "upload_dir", "upload").'/'.$fileArr['SUBDIR'].'/'.$newName;

        if(empty($newName) || empty($fileId) || empty($path))
            return false;

        $connection = Application::getConnection();
        $connection->queryExecute("UPDATE b_file SET FILE_NAME = '$newName', ORIGINAL_NAME = '$newName' WHERE ID = $fileId");
        $file = new File(Application::getDocumentRoot().$path);
        $file->rename(Application::getDocumentRoot().$newPath);

        $cache = new ManagedCache();
        $cache->cleanDir('b_file');

        return $newName;
    }
}
?>