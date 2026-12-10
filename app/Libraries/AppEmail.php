<?php

namespace App\Libraries;

use CodeIgniter\Email\Email;

class AppEmail extends Email
{
    /**
     * In development (e.g. local XAMPP with outdated CA bundle), allow stream_socket_client
     * with dev SSL context so Gmail/SMTP STARTTLS works without certificate verify failure.
     */
    protected function smtpConnect()
    {
        if (ENVIRONMENT === 'production') {
            return parent::smtpConnect();
        }

        if ($this->isSMTPConnected()) {
            return true;
        }

        $ssl = 'tcp://';
        if ($this->SMTPPort === 465) {
            $ssl = 'tls://';
        }
        if ($this->SMTPCrypto === 'ssl') {
            $ssl = 'ssl://';
        }

        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ],
        ]);

        $this->SMTPConnect = @stream_socket_client(
            $ssl . $this->SMTPHost . ':' . $this->SMTPPort,
            $errno,
            $errstr,
            $this->SMTPTimeout,
            STREAM_CLIENT_CONNECT,
            $ctx
        );

        if (!$this->isSMTPConnected()) {
            $this->setErrorMessage(lang('Email.SMTPError', [$errno . ' ' . $errstr]));
            return false;
        }

        stream_set_timeout($this->SMTPConnect, $this->SMTPTimeout);
        $this->setErrorMessage($this->getSMTPData());

        if ($this->SMTPCrypto === 'tls') {
            $this->sendCommand('hello');
            $this->sendCommand('starttls');
            $crypto = stream_socket_enable_crypto(
                $this->SMTPConnect,
                true,
                STREAM_CRYPTO_METHOD_TLSv1_0_CLIENT
                | STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT
                | STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT
                | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT
            );

            if ($crypto !== true) {
                $this->setErrorMessage(lang('Email.SMTPError', [$this->getSMTPData()]));
                return false;
            }
        }

        return $this->sendCommand('hello');
    }
}
