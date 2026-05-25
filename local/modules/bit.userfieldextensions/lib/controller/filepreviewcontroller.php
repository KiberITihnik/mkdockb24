<?
declare(strict_types=1);
namespace Bit\UserFieldExtensions\Controller;
use \Bitrix\Main\Engine\Controller;
use \Bitrix\Main\Diag\Debug;
use \Bitrix\Main\Engine\Response\AjaxJson;
use \Bitrix\Main\Error;

class FilePreviewController extends Controller {
    public function configureActions(): array
	{
		return ['getFilePreview' => [
            'prefilters' => [

            ]
        ]];
	}

    public function returnError(Error $error) : AjaxJson {
        $this->errorCollection->setError($error);
        return AjaxJson::createError($this->errorCollection);
    }

    public function getFilePreviewAction($fileId) : AjaxJson {
        
        if(empty($fileId) || !is_int($fileId = intval($fileId))) 
            $this->returnError(new Error("Некорректный ID файла"));
        
        if(extension_loaded('imagick') === false)
            $this->returnError(new Error("Не установлено расширение Imagick"));

        $fileArr = \CFile::GetFileArray($fileId);


        $result = false;
        switch($fileArr["CONTENT_TYPE"]) {			
            case "application/pdf":
                try {
                    $image = new \Imagick($_SERVER["DOCUMENT_ROOT"] . $fileArr["SRC"] . '[0]');
                    $image->setImageFormat('png');
                    $result = AjaxJson::createSuccess(['image' => base64_encode($image->getimageblob()), 'size' => ['height' => $image->getImageHeight(), 'width' => $image->getImageWidth()]]);
                } catch (\ImagickException) {
                    return AjaxJson::createSuccess([]);
                }
                break;
            case "image/png":
            case "image/jpg":
            case "image/jpeg":
            case "application/octet-stream":
					if (substr($fileArr["SRC"], -3) !== 'pdf') {
						$fileArr = \CFile::ResizeImageGet($fileId, ['width' => 400, 'height' => 400], BX_RESIZE_IMAGE_PROPORTIONAL_ALT, true);
                        try {
                            $image = new \Imagick($_SERVER["DOCUMENT_ROOT"] . $fileArr["src"]);
                        } catch (\ImagickException) {
                            return AjaxJson::createSuccess([]);
                        }
                    } else {
                        try {
                            $image = new \Imagick($_SERVER["DOCUMENT_ROOT"] . $fileArr["SRC"]);
                            $image->setImageFormat('png');
                        } catch (\ImagickException) {
                            return AjaxJson::createSuccess([]);
                        }
                    }

            try {
                $result = AjaxJson::createSuccess(['image' => base64_encode($image->getimageblob()), 'size' => ['height' => $image->getImageHeight(), 'width' => $image->getImageWidth()]]);
            } catch (\ImagickException) {
                return AjaxJson::createSuccess([]);
            }
            break;

            default:
                return AjaxJson::createSuccess([]);

        }

        return $result;
    }

}
?>