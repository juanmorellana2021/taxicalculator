<?php

namespace App\Models;

class User
{
    public string $phone;
    public ?string $email;
    public bool $isVerified = false;

    public function __construct(string $phone, ?string $email = null)
    {
        $this->phone = $phone;
        $this->email = $email;
    }
}
