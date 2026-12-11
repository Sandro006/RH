<?php
use App\Libraries\Achat\MenuAchat;

echo view('layouts/app', [
    'title' => $title . ' · Gestion RH',
    'active' => $active,
    'breadcrumb' => $breadcrumb,
    'content' => $content,
    'menuAchat' => MenuAchat::liens($permissions),
]);
