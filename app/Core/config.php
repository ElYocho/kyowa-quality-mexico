<?php

function config(?string $key = null, mixed $default = null): mixed
{
    static $config = null;

    if ($config === null) {
        $envFile = dirname(__DIR__, 2) . '/env.php';
        $exampleFile = dirname(__DIR__, 2) . '/env.example.php';
        $config = is_file($envFile) ? require $envFile : require $exampleFile;
    }

    if ($key === null) {
        return $config;
    }

    return $config[$key] ?? $default;
}
