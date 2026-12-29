<?php

declare(strict_types=1);

namespace Vismrit\Sdk\Exception;

use RuntimeException;

class VismritException extends RuntimeException
{
    public int $statusCode;
    public ?string $errorCode;
    /** @var mixed */
    public $payload;

    /** @param mixed $payload */
    public function __construct(string $message, int $statusCode = 0, ?string $errorCode = null, $payload = null)
    {
        parent::__construct($message, $statusCode);
        $this->statusCode = $statusCode;
        $this->errorCode = $errorCode;
        $this->payload = $payload;
    }
}
