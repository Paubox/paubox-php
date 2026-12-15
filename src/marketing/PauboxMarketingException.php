<?php
namespace Paubox\Marketing;

class PauboxMarketingException extends \Exception
{
    private $statusCode;
    private $url;
    private $responseBody;
    private $errorName;

    public function __construct($message, $statusCode = null, $url = null, $responseBody = null, $errorName = null, $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->statusCode = $statusCode;
        $this->url = $url;
        $this->responseBody = $responseBody;
        $this->errorName = $errorName;
    }

    public function getStatusCode()
    {
        return $this->statusCode;
    }

    public function getUrl()
    {
        return $this->url;
    }

    public function getResponseBody()
    {
        return $this->responseBody;
    }

    public function getErrorName()
    {
        return $this->errorName;
    }
}
