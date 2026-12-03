<?php

use Orchestra\Testbench\Foundation\Application;

// A Laravel app without this package's service provider, so Larastan can't
// discover the Blueprint macros and only the shipped stub declares them.
return Application::create(
    basePath: null,
    options: ['extra' => ['dont-discover' => ['*']]],
);
