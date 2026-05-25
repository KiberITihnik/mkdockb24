<?php
require_once(__DIR__ . '/crest.php');

$result = CRest::installApp();
$res = CRest::call(
	'placement.bind',
	[
	'PLACEMENT' => 'CALL_CARD',
	'HANDLER' => 'https://intranet.uralsbyt.ru/local/application/app_ext_call_card/index.php',
	'TITLE' => 'ЮЛ',
	]);
if($result['rest_only'] === false):?>
	<head>
		<script src="//api.bitrix24.com/api/v1/"></script>
		<?php if($result['install'] == true):?>
			<script>
				BX24.init(function(){
					BX24.installFinish();
				});
			</script>
		<?php endif;?>
	</head>
	<body>
		<?php if($result['install'] == true):?>
			installation has been finished
		<?php else:?>
			installation error
		<?php endif;?>
	</body>
<?php endif;