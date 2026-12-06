<?php

namespace App\Services;

use DomainException;

final class SupportRequestForm
{
    private const SESSION_KEY = 'support_request_csrf';

    public static function csrfToken(array &$session): string
    {
        $token = $session[self::SESSION_KEY] ?? null;
        if (!is_string($token) || !preg_match('/\A[a-f0-9]{48}\z/', $token)) {
            $token = bin2hex(random_bytes(24));
            $session[self::SESSION_KEY] = $token;
        }
        return $token;
    }

    public static function renewCsrfToken(array &$session): string
    {
        unset($session[self::SESSION_KEY]);
        return self::csrfToken($session);
    }

    /** @return array{name:string,email:string,message:string,discard:bool} */
    public static function validate(array $post, array $session): array
    {
        $submittedToken = $post['_token'] ?? null;
        $sessionToken = $session[self::SESSION_KEY] ?? null;
        if (!is_string($submittedToken) || !is_string($sessionToken)
            || $submittedToken === '' || !hash_equals($sessionToken, $submittedToken)) {
            throw new DomainException('Your form session expired. Refresh the page and try again.');
        }

        // A filled hidden field is an automated submission. Do not email or store it.
        if (self::field($post, 'website_confirm') !== '') {
            return ['name' => '', 'email' => '', 'message' => '', 'discard' => true];
        }

        $name = trim(preg_replace('/[\x00-\x1F\x7F]/', ' ', self::field($post, 'name')));
        $email = trim(self::field($post, 'email'));
        $message = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', self::field($post, 'message')));

        if ($name === '' || mb_strlen($name) > 120
            || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || $message === '' || mb_strlen($message) > 5000) {
            throw new DomainException('Please provide your name, a valid email address and a message of up to 5,000 characters.');
        }

        return ['name' => $name, 'email' => $email, 'message' => $message, 'discard' => false];
    }

    private static function field(array $post, string $key): string
    {
        $value = $post[$key] ?? null;
        return is_string($value) ? $value : '';
    }
}
