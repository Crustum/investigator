<?php
declare(strict_types=1);

namespace TestApp\Controller;

use Cake\Http\Response;
use Cake\Http\ServerRequest;

/**
 * Base controller for test application controllers.
 */
abstract class Controller
{
    /**
     * Current request instance.
     *
     * @var \Cake\Http\ServerRequest
     */
    protected ServerRequest $request;

    /**
     * Set view variables.
     *
     * @param array<string, mixed>|string $name Variable name or data map.
     * @param mixed $value Variable value when passing a single name.
     * @return void
     */
    protected function set(array|string $name, mixed $value = null): void
    {
    }

    /**
     * Render a template.
     *
     * @param string $template Template name.
     * @return \Cake\Http\Response
     */
    protected function render(string $template): Response
    {
        return new Response();
    }
}
