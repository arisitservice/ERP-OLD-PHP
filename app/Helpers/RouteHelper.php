<?php

namespace App\Helpers;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class RouteHelper {

    public static function includeRouteFiles(string $folder){

        $directoryIterator = new RecursiveDirectoryIterator($folder);
        $iterator = new RecursiveIteratorIterator($directoryIterator);

        while ($iterator->valid()) {
            if( !$iterator->isDot() && 
                $iterator->isFile() && 
                $iterator->isReadable() && 
                $iterator->current()->getExtension() === 'php' )
            {
                require $iterator->key();
            }
            $iterator->next();
        }
    }
}