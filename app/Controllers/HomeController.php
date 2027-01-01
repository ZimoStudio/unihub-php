<?php

class HomeController
{
    public function index(): void
    {
        view('home', [
            'pageTitle' => 'UniHub | Your Campus Marketplace',
        ]);
    }
}