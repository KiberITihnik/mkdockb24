<?php
require_once($_SERVER["DOCUMENT_ROOT"] . "/local/lib/ajax/common_header.php");

use Local\Services\VerifyMultiFieldsContact\VerifyContactAndDealCard;

$postData = $_POST;

try {
    $smartDzService = VerifyContactAndDealCard::processRequest($postData);

    $response = json_encode(array(
        'success' => true,
        'message' => 'Data processed successfully',
        'smartDzService' => $smartDzService,
    ));

    header('Content-Type: application/json');
    echo $response;
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error']);
}
?>