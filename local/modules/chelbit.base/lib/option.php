<?php

namespace ChelBit\Base;

class Option {

    public static function getFontsPathDir(string $path): array
    {
        $fonts = [];
        if (is_dir($path)) {
            $directories = scandir($path);

            foreach ($directories as $directory) {
                if ($directory != '.' && $directory != '..' && is_dir($path . '/' . $directory)) {
                    $fonts[] = $directory;
                }
            }
        }

        return $fonts;
    }
    public static function getFontsPathFile(string $path): array
    {
        $fonts = [];
        if (is_dir($path)) {
            $directories = scandir($path);

            foreach ($directories as $directory) {
                if ($directory != '.' && $directory != '..' && !is_dir($path . '/' . $directory)) {
                    $fonts[] = $directory;
                }
            }
        }

        return $fonts;
    }

}