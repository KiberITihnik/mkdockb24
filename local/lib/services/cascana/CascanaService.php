<?php
namespace Local\Services\Cascana;

use Local\Tools\WebService\CurlWebService;


class CascanaService
{ 
    //const AUTH_BEARER = 'eyJhbGciOiJodHRwOi8vd3d3LnczLm9yZy8yMDAxLzA0L3htbGRzaWctbW9yZSNobWFjLXNoYTI1NiIsInR5cCI6IkpXVCJ9.eyJodHRwOi8vc2NoZW1hcy54bWxzb2FwLm9yZy93cy8yMDA1LzA1L2lkZW50aXR5L2NsYWltcy9uYW1lIjoibGV5bWFhbnRAQ09SUC5VUkFMU0JZVC5SVSIsImh0dHA6Ly9zY2hlbWFzLm1pY3Jvc29mdC5jb20vd3MvMjAwOC8wNi9pZGVudGl0eS9jbGFpbXMvcm9sZSI6IkNhc2NhbmEiLCJpc3MiOiJDYXNjYW5hIn0.tLIR3nOjwMTtPXTG5jNRiD8dN2z93N_uNQcNJpxzU2E';
   //const AUTH_BEARER = 'eyJhbGciOiJodHRwOi8vd3d3LnczLm9yZy8yMDAxLzA0L3htbGRzaWctbW9yZSNobWFjLXNoYTI1NiIsInR5cCI6IkpXVCJ9.eyJodHRwOi8vc2NoZW1hcy5taWNyb3NvZnQuY29tL3dzLzIwMDgvMDYvaWRlbnRpdHkvY2xhaW1zL3JvbGUiOiJDYXNjYW5hIiwiaHR0cDovL3NjaGVtYXMueG1sc29hcC5vcmcvd3MvMjAwNS8wNS9pZGVudGl0eS9jbGFpbXMvbmFtZSI6Inh0aWtob2V2ZyIsInByZWZlcnJlZF91c2VybmFtZSI6Inh0aWtob2V2ZyIsImlzcyI6IkNhc2NhbmEifQ.ilCcJ7jp686KXCzHRbP-V3WAmwbytNz5N6FoSQ94lQ0';
	//const AUTH_BEARER = 'eyJhbGciOiJSUzI1NiIsInR5cCIgOiAiSldUIiwia2lkIiA6ICJDT19VTTRER0U3Q2tkcENKUnh6dTNDSVc1Q1JRWWhUaGFoOE1FWnlvbmhBIn0.eyJleHAiOjE3MzgwMDE5ODMsImlhdCI6MTczNzk1ODc4MywiYXV0aF90aW1lIjoxNzM3OTU4NzgyLCJqdGkiOiJlNzIwMmIyZS1jNDkyLTQ0NDMtYjU3Ni05M2M2NWQxYzAyNTYiLCJpc3MiOiJodHRwczovL29tbmktYXV0aC1pbnRsYi51cmFsc2J5dC5ydS9yZWFsbXMvUHJvZHVjdCIsImF1ZCI6WyJwcm9kdWN0IiwiYWNjb3VudCJdLCJzdWIiOiJhZGFiMjU2Zi0zYmMyLTRiYWYtYTIxYy1lNGU5YTlhZWMwYWYiLCJ0eXAiOiJCZWFyZXIiLCJhenAiOiJwcm9kdWN0Iiwic2Vzc2lvbl9zdGF0ZSI6IjlkZWE4YzUxLTA3OTgtNDZkMS04YzljLWVhMjA5Nzg1ZWVlNSIsImFjciI6IjEiLCJhbGxvd2VkLW9yaWdpbnMiOlsiKiIsIi8qIl0sInJlYWxtX2FjY2VzcyI6eyJyb2xlcyI6WyJvZmZsaW5lX2FjY2VzcyIsInVtYV9hdXRob3JpemF0aW9uIiwiZGVmYXVsdC1yb2xlcy1wcm9kdWN0Il19LCJyZXNvdXJjZV9hY2Nlc3MiOnsiYWNjb3VudCI6eyJyb2xlcyI6WyJtYW5hZ2UtYWNjb3VudCJdfX0sInNjb3BlIjoicHJvZHVjdC1zY29wZSBwcm9maWxlIGVtYWlsIiwic2lkIjoiOWRlYThjNTEtMDc5OC00NmQxLThjOWMtZWEyMDk3ODVlZWU1IiwidXBuIjoic3RlcGFuLnNhenlraW4iLCJlbWFpbF92ZXJpZmllZCI6dHJ1ZSwibmFtZSI6IlN0ZXBhbiBTYXppa2luIiwiZ3JvdXBzIjpbIi9wcm9kdWN0LWFkbWlucyIsIi9wcm9kdWN0LXN1cGVydmlzb3JzIiwiL3Byb2R1Y3QtdXNlcnMiXSwicHJlZmVycmVkX3VzZXJuYW1lIjoic3RlcGFuLnNhenlraW4iLCJnaXZlbl9uYW1lIjoiU3RlcGFuIiwiZmFtaWx5X25hbWUiOiJTYXppa2luIiwiZW1haWwiOiJzLnNhemlraW5Ad2h5aGFwcGVuLnJ1In0.FYXQ3OrsRt5UMrEtupUX4ghlC1oTdSgoN1SFLcx_7feSXL7LWOOz5fpnwoF6KH-GKeAk1nUc9TuSZZH9VWkE4GjJNFwPtw2LcgjMsVcGe72bwb0JVZr7-T1-TLxYcH2PM2_2oF5Bb5pvcvrCg2ppMwJg01KFdyH0ANUL5ALXiL05Lw-wUmvdXVgi4alEAhY-XF0acBZpLO0s3B8j3ORny893P3KNnU1YEHbH82-cB2Or7szXkJC3UnHxTkirjSHAfTdnInmyfRlEzJ90ibhf5tbVY89eIp9zoRqG7Vm6tC4Z7sHBbLxb7kfnRR7tfIllxMG_Xx8NJVLZW2_ZJxrMsQ';
	const AUTH_BEARER = 'eyJhbGciOiJodHRwOi8vd3d3LnczLm9yZy8yMDAxLzA0L3htbGRzaWctbW9yZSNobWFjLXNoYTI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJFeHRlcm5hbEFwaSJ9.SUX4f8apr_go2OqsH2iI0pOwlMUCeEJARYvxkB6c1wA';
	// const CASCANA_URL = 'http://cas-k8s-balancer2.corp.uralsbyt.ru/cec-cascana-api/graphql';
    //const CASCANA_URL = 'http://cas-k8s-balancer2.corp.uralsbyt.ru/product-api/graphql';
    // const CASCANA_URL = 'http://omni-intlb.uralsbyt.ru/product-api/graphql';
    const CASCANA_URL = 'https://omni-web-intlb.ad.uralsbyt.ru/core/product-api/graphql';
    const QUERY_1     = '{"query":"query {messages {byRequestIds(requestIds: ';
    const QUERY_2     = ') {direction, attachments {id, name, url, extension}}}}","variables":{}}';

    public function __construct()
    {
    }

    public static function getFilesByDealId(int $dealId = 0) : array
    {
        if ($dealId === 0) return [];

        $curl = new CurlWebService();

        $params  = self::QUERY_1 . $dealId . self::QUERY_2;
        $options =
        [
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
        ];

        $curl->setHeader('Content-Type' , 'application/json');
        $curl->setHeader('Authorization', 'Bearer ' . self::AUTH_BEARER);
        $curl->setAdditionalOptions($options);

        $json = $curl->request(self::CASCANA_URL, $params, $curl::METHOD_POST);
        $data = json_decode($json, true);

        return is_array($data) ? $data : [];
    }

}