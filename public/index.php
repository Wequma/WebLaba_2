<?php

use App\Kernel;

// Єдина точка входу: вебсервер віддає сюди всі адреси (лекція 6, Kernel).
require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
