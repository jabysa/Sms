<?php

// Match the unqualified cURL calls in the drivers without opening a connection.
namespace Jaby\Sms\Drivers {
    function curl_init($url) { return (object) ['url' => $url, 'options' => []]; }
    function curl_setopt($handle, $key, $value) { $handle->options[$key] = $value; return true; }
    function curl_setopt_array($handle, $options) { $handle->options = $options; return true; }
    function curl_getinfo($handle, $key) { return $GLOBALS['httpCode']; }
    function curl_error($handle) { return 'timeout'; }
    function curl_exec($handle)
    {
        $GLOBALS['requests'][] = $handle;
        return $GLOBALS['reply'];
    }
}
