<?php

if (! function_exists('uploads_root')) {
    function uploads_root(): string
    {
        return (string) (env('UPLOADS_ROOT') ?: public_path('uploads'));
    }
}

if (! function_exists('uploads_path')) {
    function uploads_path(string $relative = ''): string
    {
        $root = rtrim(uploads_root(), DIRECTORY_SEPARATOR);

        if ($relative === '') {
            return $root;
        }

        return $root.DIRECTORY_SEPARATOR.ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relative), DIRECTORY_SEPARATOR);
    }
}
