<?php
namespace Local\Integrations\DataLake;

use Local\Tools\WebService\CurlWebService,
    Bitrix\Main\Web\Json;


class DataLakeIntegration extends CurlWebService {
    public const URL = 'http://10.88.42.10:5400/api/v1/';
    private const METHOD_SEARCH_BY_ADDRESS = 'search/SearchAddressItem';
    //private const METHOD_SEARCH_BY_GUID = 'SearchByGuidOrAddress';
	private const METHOD_SEARCH_BY_GUID = 'search/GetAddressItemByGuid';
    /** @var string */
    protected $errorMessage;

    public function __construct() {
        parent::__construct();
    }

    /**
     * @param string $address
     * @return array
     */
    public function getAddressPartFromLake(string $address = '') : array
    {
        $result = [];
        if (!$address) return $result;
        $fullAddress = $this->getGuidByAddressFromLake($address)[0];       
        if ($fullAddress && $fullAddress['objectguid']) {
            $result = $this->getAddressByPart($fullAddress['objectguid']);
            //file_put_contents('/home/bitrix/www/local/log/getAddressByPart.log',print_r($result,true),FILE_APPEND);
        }
        return $result;
    }

    /**
     * @param string $address
     * @return array
     */
    private function getGuidByAddressFromLake(string $address) : array
    {
        $result = [];
        $pattern = '/РАЙОН/';
        $replacement = '';
        $address = preg_replace($pattern, $replacement, $address);
        try {
            $url = static::URL . static::METHOD_SEARCH_BY_ADDRESS;
            $this->setUserAgent('CRM_Bitrix');
            //$this->setHeader('Content-Type', 'application/x-www-form-urlencoded');
            $params = ['address' => $address];
            $response = $this->request($url,$params,static::METHOD_GET);            
            $responseStatus = $this->getStatusCode();
            if (!$response || $responseStatus !== '200') {
                throw new \Exception('Запрос не обработан. Код ответа сервера ' . $responseStatus);
            }
            $result = json_decode($response, true);
        } catch(\Exception $e) {
            $this->errorMessage = $e->getMessage();
        }
        return $result;
    }

    /**
     * @param string $guid
     * @return array
     */
    private function getAddressByPart(string $guid) : array
    {
        $result = [];
        try {
            $url = static::URL . static::METHOD_SEARCH_BY_GUID;			
           // $params = ['guid_or_address' => $guid];
		   $params = ['object_guid' => $guid];
            $response = $this->request($url,$params,static::METHOD_GET);			
            $responseStatus = $this->getStatusCode();
            if (!$response || $responseStatus !== '200') {
                throw new \Exception('Запрос не обработан. Код ответа сервера ' . $responseStatus);
            }
            $result = json_decode($response, true);			
        } catch(\Exception $e) {
            $this->errorMessage = $e->getMessage();
        }
        return $result;
    }
}