<?php

namespace App\Services;

final class PublicRequestNotification
{
    private const CONTACTS = ['contact@vnvevents.com', 'info@vnvevents.com'];

    public static function send(
        EmailService $mailer,
        string $subject,
        string $body,
        string $reference,
        string $extraRecipient = ''
    ): bool {
        $recipients = [...self::CONTACTS, 'theresa.johnson@vnvevents.com'];
        $extraRecipient = strtolower(trim($extraRecipient));
        if (filter_var($extraRecipient, FILTER_VALIDATE_EMAIL) && !in_array($extraRecipient, $recipients, true)) {
            $recipients[] = $extraRecipient;
        }

        return self::deliver($mailer, $subject, $body, $reference, $recipients);
    }

    public static function sendRecruitment(EmailService $mailer, string $subject, string $body, string $reference): bool
    {
        return self::deliver($mailer, $subject, $body, $reference, [...self::CONTACTS, 'jonny.dev2020@gmail.com']);
    }

    private static function deliver(EmailService $mailer, string $subject, string $body, string $reference, array $recipients): bool
    {
        $results = $mailer->sendBulkEmail($recipients, $subject, $body);
        foreach ($recipients as $recipient) {
            if (!($results[$recipient] ?? false)) {
                error_log('Public request ' . $reference . ' notification failed for ' . $recipient . '.');
            }
        }

        return in_array(true, $results, true);
    }
}
