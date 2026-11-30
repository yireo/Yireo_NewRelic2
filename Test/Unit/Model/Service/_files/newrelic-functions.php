<?php
declare(strict_types=1);

namespace Yireo\NewRelic2\Model\Service;

function newrelic_custom_metric($name, $value)
{
    $GLOBALS['newrelic2_test_calls'][] = [substr(__FUNCTION__, strrpos(__FUNCTION__, '\\') + 1), func_get_args()];
}

function newrelic_add_custom_parameter($name, $value)
{
    $GLOBALS['newrelic2_test_calls'][] = [substr(__FUNCTION__, strrpos(__FUNCTION__, '\\') + 1), func_get_args()];
}

function newrelic_background_job($flag)
{
    $GLOBALS['newrelic2_test_calls'][] = [substr(__FUNCTION__, strrpos(__FUNCTION__, '\\') + 1), func_get_args()];
}

function newrelic_name_transaction($name)
{
    $GLOBALS['newrelic2_test_calls'][] = [substr(__FUNCTION__, strrpos(__FUNCTION__, '\\') + 1), func_get_args()];
}

function newrelic_set_appname($name, $license, $xmit)
{
    $GLOBALS['newrelic2_test_calls'][] = [substr(__FUNCTION__, strrpos(__FUNCTION__, '\\') + 1), func_get_args()];
}
