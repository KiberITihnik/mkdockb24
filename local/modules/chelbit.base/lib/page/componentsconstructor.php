<?php

namespace ChelBit\Base\Page;

use ChelBit\Base\Tools\MacrosReplacer;

class ComponentsConstructor {


    public function __construct(
        protected readonly string $pageTemplatePath,
        protected readonly string $pagePath,
        protected readonly array $components
    ) {

    }

    public function constructPage() {
        copy($this->pageTemplatePath, $this->pagePath);

        $pageComponentsStr = '';

        foreach($this->components as $component) {
            $pageComponentsStr .= '<?$APPLICATION->IncludeComponent('."\n\"".$component["COMPONENT"]."\", \n\"".$component["TEMPLATE"]."\", \n[\n";
            foreach($component["PARAMETERS"] as $key => $value) {
                $pageComponentsStr .= '"'.$key.'" => '. (is_string($value) ? "\"$value\"" : $value) .",\n";
            }
            $pageComponentsStr .= "\n]\n);?>\n";

            foreach($component["MACROS"] as $macros => $replace) {
                $value = null;

                if(is_callable($replace))
                    $value = call_user_func($replace);
                else if(!is_null($replace))
                    $value = $replace;

                $pageComponentsStr = str_replace($macros, $value, $pageComponentsStr);
            }
        }


        $this->replaceComponentsMacros($pageComponentsStr);
    }

    public function replaceComponentsMacros($replace) {
        MacrosReplacer::replaceFile($this->pagePath, ['#COMPONENTS#' =>  $replace]);
    }
}