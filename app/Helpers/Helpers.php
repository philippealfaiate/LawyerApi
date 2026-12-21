<?php

if (!function_exists('getCountry')) {
    function getCountry()
    {
        return config('app.country', ENV('APP_COUNTRY'));
    }
}
if (!function_exists('setCountry')) {
    function setCountry(string $country)
    {
        $previous = app()['config']->get('app.country');

        app()['config']->set('app.country', $country);
    }
}
