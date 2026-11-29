<?php declare(strict_types=1);

// phpcs:ignoreFile

use Yireo\NewRelic2TestFixture\Recorder;

if (extension_loaded('newrelic')) {
    return;
}

function newrelic_get_browser_timing_header($flag = true)
{
    return "document.documentElement.dataset.newrelic2Header = 'executed'; window.NREUM = window.NREUM || {};";
}

function newrelic_get_browser_timing_footer($flag = true)
{
    return "document.documentElement.dataset.newrelic2Footer = 'executed';";
}

function newrelic_custom_metric($name, $value)
{
    Recorder::record(__FUNCTION__, func_get_args());
}

function newrelic_add_custom_parameter($name, $value)
{
    Recorder::record(__FUNCTION__, func_get_args());
}

function newrelic_name_transaction($name)
{
    Recorder::record(__FUNCTION__, func_get_args());
}

function newrelic_set_appname($name, $license = '', $xmit = false)
{
    Recorder::record(__FUNCTION__, [$name, $xmit]);
}

function newrelic_set_user_attributes($user, $account, $product)
{
    Recorder::record(__FUNCTION__, func_get_args());
}

function newrelic_background_job($flag = true)
{
    Recorder::record(__FUNCTION__, func_get_args());
}

function newrelic_ignore_apdex()
{
    Recorder::record(__FUNCTION__, []);
}
