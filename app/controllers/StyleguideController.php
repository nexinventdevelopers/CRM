<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

/** Living style guide: every custom component in every state. */
final class StyleguideController extends Controller
{
    public function index(): void
    {
        $this->view('styleguide/index', ['title' => 'Design system']);
    }
}
