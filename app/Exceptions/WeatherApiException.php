<?php

namespace App\Exceptions;

use Exception;

class WeatherApiException extends Exception
{
    protected int $httpStatus;

    public function __construct(
        string $message,
        int $httpStatus = 502
    ) {
        parent::__construct($message);

        $this->httpStatus = $httpStatus;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }
}
