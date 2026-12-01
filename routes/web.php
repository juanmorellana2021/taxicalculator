<?php

return [
    'POST /auth/send-code' => ['App\\Controllers\\AuthController', 'sendVerificationCode'],
    'POST /auth/verify' => ['App\\Controllers\\AuthController', 'verifyCode'],
];
