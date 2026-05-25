    protected function getSavedScopeAndConfiguration(
        UI\Form\EntityEditorConfiguration $configuration,
        $configScope,
        bool $isForceDefaultConfig
    ): array
    {

        $scopeConfigId = (empty($this->arResult['SCOPE_PREFIX'])
            ? $this->configID
            : $this->arResult['SCOPE_PREFIX']
        );

        if (!$configScope) {
            $configScope = UI\Form\EntityEditorConfigScope::UNDEFINED;
        }
        if (!UI\Form\EntityEditorConfigScope::isDefined($configScope)) {
            $configScope = $configuration->getScope($scopeConfigId);
        }

//-------------------------------------------------------------------------------

        if ($scopeConfigId === 'company_details'){
            $dealID = intval(explode('/crm/company/details/', $_SERVER['REQUEST_URI'])[1]);

            $company = CCrmCompany::GetList([], ['ID' => $dealID], ['UF_*'], false)->Fetch()['UF_CRM_1614584657198'];

            if (isset($company)) {
                if ($company == '124') {
                    $configScope = [];
                    $configScope['userScopeId'] = '1';
                    $configScope['scope'] = 'CUSTOM';
                } else {
                    $configScope = [];
                    $configScope['userScopeId'] = '2';
                    $configScope['scope'] = 'CUSTOM';
                }

            }

        }

        if($scopeConfigId === 'deal_details_c_1'){
            $configScope = [];
            $configScope['userScopeId'] = '3';
            $configScope['scope'] = 'CUSTOM';
        }elseif ($scopeConfigId === 'deal_details'){
            $configScope = '';
        }

//-------------------------------------------------------------------------------
