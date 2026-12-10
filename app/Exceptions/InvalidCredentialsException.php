<?php

namespace App\Exceptions;

class InvalidCredentialsException extends DomainHttpException
{
    protected const STATUS = 401;

    public function __construct(string $message = 'Wrong username or password.')
    {
        parent::__construct($message);
    }
}
