<?php

use App\Models\Configuracao;

if (!function_exists('configuracao')) {
    function configuracao()
    {
        static $config = null;
        if ($config === null) {
            $config = Configuracao::first();
        }
        return $config;
    }
}

if (!function_exists('logo_escola')) {
    function logo_escola()
    {
        $config = configuracao();
        if ($config && $config->logo) {
            return asset('storage/' . $config->logo);
        }
        return asset('template/assets/images/tuni.png'); // fallback
    }
}

if (!function_exists('nome_escola')) {
    function nome_escola()
    {
        $config = configuracao();
        return $config->nome_escola ?? config('app.name', 'Gestão Escolar');
    }
}