<?php

namespace ChelBit\Base\Page;

use ChelBit\Base\Tools\MacrosReplacer;

class Components {
    public static function getComponentsPath(string $pathId) {

    }

    public static function getComponentsFromFile(string $filePath) {
        $resultComponents = [];
        $components = [];
        include($filePath);

        foreach($components as $component) {
            if(empty($component["COMPONENT"]))
                continue;

            $resultComponents[] = [
                'title' => $component["NAME"] ?: $component["COMPONENT"],
                'id' => $component["COMPONENT"],
                ...$component,
            ];
        }

        return $resultComponents;
    }
}