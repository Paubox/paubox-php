<?php
namespace Paubox\Service;

class ApiHelper
{
    const REQUEST_TIMEOUT_SECONDS = 30;

    function callToAPIByPost($uri, $auth_header, $request_body)
    {
        $header['accept'] = "application/json";

        if (null != $auth_header) {
            $header['Authorization'] = $auth_header;
        }

        $response = \Httpful\Request::post($uri)->sendsJson()
            ->addHeaders($header)
            ->body($request_body)
            ->timeout(self::REQUEST_TIMEOUT_SECONDS)
            ->strictSSL(true)
            ->send();

        return $response->raw_body;
    }

    function callToAPIByGet($uri, $auth_header)
    {
        $header['accept'] = "application/json";
        if (null != $auth_header) {
            $header['Authorization'] = $auth_header;
        }

        $response = \Httpful\Request::get($uri)->sendsJson()
            ->addHeaders($header)
            ->timeout(self::REQUEST_TIMEOUT_SECONDS)
            ->strictSSL(true)
            ->send();

        return $response->raw_body;
    }

    function callToAPIByPostWithResponse($uri, $auth_header, $request_body)
    {
        $header['accept'] = "application/json";
        if (null != $auth_header) {
            $header['Authorization'] = $auth_header;
        }

        $response = \Httpful\Request::post($uri)->sendsJson()
            ->addHeaders($header)
            ->body($request_body)
            ->timeout(self::REQUEST_TIMEOUT_SECONDS)
            ->strictSSL(true)
            ->send();

        return $response;
    }

    function callToAPIByGetWithResponse($uri, $auth_header)
    {
        $header['accept'] = "application/json";
        if (null != $auth_header) {
            $header['Authorization'] = $auth_header;
        }

        $response = \Httpful\Request::get($uri)->sendsJson()
            ->addHeaders($header)
            ->timeout(self::REQUEST_TIMEOUT_SECONDS)
            ->strictSSL(true)
            ->send();

        return $response;
    }

    function buildRawGetRequest($uri, $auth_header)
    {
        $header['accept'] = "*/*";
        if (null != $auth_header) {
            $header['Authorization'] = $auth_header;
        }

        return \Httpful\Request::get($uri)
            ->addHeaders($header)
            ->withoutAutoParsing()
            ->timeout(self::REQUEST_TIMEOUT_SECONDS)
            ->strictSSL(true);
    }

    function callToAPIByGetRawWithResponse($uri, $auth_header)
    {
        return $this->buildRawGetRequest($uri, $auth_header)->send();
    }

    function callToAPIByPatch($uri, $auth_header, $request_body)
    {
        $header['accept'] = "application/json";
        if (null != $auth_header) {
            $header['Authorization'] = $auth_header;
        }

        $response = \Httpful\Request::patch($uri)->sendsJson()
            ->addHeaders($header)
            ->body($request_body)
            ->timeout(self::REQUEST_TIMEOUT_SECONDS)
            ->strictSSL(true)
            ->send();

        return $response->raw_body;
    }

    function callToAPIByDeleteWithResponse($uri, $auth_header)
    {
        $header['accept'] = "application/json";
        if (null != $auth_header) {
            $header['Authorization'] = $auth_header;
        }

        $response = \Httpful\Request::delete($uri)->sendsJson()
            ->addHeaders($header)
            ->timeout(self::REQUEST_TIMEOUT_SECONDS)
            ->strictSSL(true)
            ->send();

        return $response;
    }

    function callToAPIByPutWithResponse($uri, $auth_header, $request_body)
    {
        $header['accept'] = "application/json";
        if (null != $auth_header) {
            $header['Authorization'] = $auth_header;
        }

        $response = \Httpful\Request::put($uri)->sendsJson()
            ->addHeaders($header)
            ->body($request_body)
            ->timeout(self::REQUEST_TIMEOUT_SECONDS)
            ->strictSSL(true)
            ->send();

        return $response;
    }

    function callToAPIByPatchWithResponse($uri, $auth_header, $request_body)
    {
        $header['accept'] = "application/json";
        if (null != $auth_header) {
            $header['Authorization'] = $auth_header;
        }

        $response = \Httpful\Request::patch($uri)->sendsJson()
            ->addHeaders($header)
            ->body($request_body)
            ->timeout(self::REQUEST_TIMEOUT_SECONDS)
            ->strictSSL(true)
            ->send();

        return $response;
    }

    function callToAPIByPostMultipartWithResponse($uri, $auth_header, $fields, $files)
    {
        $header['accept'] = "application/json";
        if (null != $auth_header) {
            $header['Authorization'] = $auth_header;
        }

        $response = \Httpful\Request::post($uri)
            ->addHeaders($header)
            ->body($fields)
            ->attach($files)
            ->timeout(self::REQUEST_TIMEOUT_SECONDS)
            ->strictSSL(true)
            ->send();

        return $response;
    }
}

?>