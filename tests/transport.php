<?php

// Match the unqualified cURL calls in the drivers without opening a connection.
namespace Jaby\Sms\Drivers {
    function curl_init($url)
    {
        if ($GLOBALS['failCurlInit'] ?? false) {
            return false;
        }
        return (object) ['url' => $url, 'options' => []];
    }

    function curl_setopt_array($handle, $options)
    {
        $handle->options = $options;
        return true;
    }

    function curl_getinfo($handle, $key)
    {
        return $handle->info[$key];
    }

    function curl_error($handle)
    {
        return $handle->error;
    }

    function curl_exec($handle)
    {
        $handle->info = [CURLINFO_HTTP_CODE => $GLOBALS['httpCode']];
        $handle->error = $GLOBALS['reply'] === false ? 'timeout' : '';
        $GLOBALS['requests'][] = $handle;
        return $GLOBALS['reply'];
    }
}
