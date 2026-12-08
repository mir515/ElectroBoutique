<?php

declare(strict_types=1);

namespace App\Utils;

/** Creates safe verification links and hands messages to PHP's configured mail transport. */
final class EmailVerification
{
    /** @var Config */
    private $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    public function localUrl(string $token): string
    {
        return $this->config->baseUrl() . 'verifier-email?jeton=' . rawurlencode($token);
    }

    public function send(string $email, string $token): bool
    {
        $publicUrl = rtrim((string) $this->config->get('app.public_url', ''), '/');
        if ($publicUrl === '' || !filter_var($publicUrl, FILTER_VALIDATE_URL)) {
            return false;
        }

        $url = $publicUrl . $this->localUrl($token);
        $headers = ['Content-Type: text/plain; charset=UTF-8'];
        $from = trim((string) $this->config->get('mail.from', ''));
        if ($from !== '' && filter_var($from, FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'From: ElectroBoutique <' . $from . '>';
        }
        $body = "Bonjour,\n\nConfirmez votre adresse e-mail pour activer votre compte ElectroBoutique :\n" . $url
            . "\n\nCe lien est valable 24 heures et ne peut être utilisé qu’une seule fois.\n";

        return mail($email, 'Confirmez votre adresse e-mail — ElectroBoutique', $body, implode("\r\n", $headers));
    }
}
