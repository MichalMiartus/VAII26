<?php

namespace App\Support;

class LayoutContext
{
    private static array $sidebarProjects = [];

    public static function setSidebarProjects(array $projects): void
    {
        self::$sidebarProjects = $projects;
    }

    public static function getSidebarProjects(): array
    {
        return self::$sidebarProjects;
    }
}