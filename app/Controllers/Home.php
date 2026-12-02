<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        helper(['url', 'form']);
        return view('home/index', [
            'title'     => 'SPACENEST',
            'page'      => 'index.php',
            'bodyClass' => 'min-h-screen overflow-x-hidden',
        ]);
    }
}
