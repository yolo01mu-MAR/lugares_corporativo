<?php
declare(strict_types=1);
namespace App\Services;

final class MailService
{
    private function debug(string $etapa, string $mensaje): void
    {
        $clave = $_ENV['OTP_DEBUG_KEY'] ?? '';
        $recibida = $_SERVER['HTTP_X_OTP_DEBUG_KEY'] ?? '';
        if (is_string($clave) && strlen($clave) >= 32 && is_string($recibida)
            && hash_equals($clave, $recibida) && !headers_sent()) {
            header('Cache-Control: no-store');
            header('X-OTP-' . $etapa . ': ' . $mensaje);
        }
    }

    private function config(string $key): string
    {
        $value = trim($_ENV[$key] ?? '');
        if ($value === '') throw new \RuntimeException('Falta configuración: '.$key);
        return $value;
    }

    private function request(string $url, string $body, array $headers, int $expected): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2]);
        try {
            $result = curl_exec($ch);
            if ($result === false) throw new \RuntimeException('Error de conexión cURL: '.curl_errno($ch));
            $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($status !== $expected) {
                $data = json_decode($result, true);
                $code = $data['error']['code'] ?? $data['error'] ?? 'desconocido';
                if (!is_string($code) || !preg_match('/^[a-zA-Z0-9_.-]{1,100}$/D', $code)) $code = 'desconocido';
                throw new \RuntimeException('Microsoft HTTP '.$status.' ('.$code.')');
            }
            return $result;
        } finally { curl_close($ch); }
    }

    public function enviar(string $destino, string $asunto, string $html): void
    {
        error_log('[OTP-MAIL] Iniciando servicio de correo.');
        $this->debug('03', 'Servicio de correo iniciado');
        if (!extension_loaded('curl')) throw new \RuntimeException('Activa la extensión PHP curl.');
        $tenant = $this->config('MS365_TENANT_ID');
        $client = $this->config('MS365_CLIENT_ID');
        $secret = $this->config('MS365_CLIENT_SECRET');
        $mailbox = $this->config('MS365_MAILBOX');
        $from = $this->config('MS365_MAIL_FROM');
        foreach ([$mailbox, $from, $destino] as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new \RuntimeException('Dirección de correo inválida.');
        }
        $raw = $this->request('https://login.microsoftonline.com/'.rawurlencode($tenant).'/oauth2/v2.0/token',
            http_build_query(['client_id'=>$client,'client_secret'=>$secret,'scope'=>'https://graph.microsoft.com/.default','grant_type'=>'client_credentials']),
            ['Content-Type: application/x-www-form-urlencoded'], 200);
        $token = json_decode($raw, true)['access_token'] ?? null;
        if (!is_string($token) || $token === '') throw new \RuntimeException('Microsoft no devolvió un token válido.');
        error_log('[OTP-MAIL] Token de Microsoft obtenido correctamente.');
        $this->debug('04', 'Token Microsoft obtenido');
        $payload = ['message'=>['subject'=>$asunto,'body'=>['contentType'=>'HTML','content'=>$html],
            'from'=>['emailAddress'=>['address'=>$from]],
            'replyTo'=>[['emailAddress'=>['address'=>$from]]],
            'toRecipients'=>[['emailAddress'=>['address'=>$destino]]]], 'saveToSentItems'=>true];
        $this->request('https://graph.microsoft.com/v1.0/users/'.rawurlencode($mailbox).'/sendMail',
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ['Authorization: Bearer '.$token,'Content-Type: application/json'], 202);
        error_log('[OTP-MAIL] Microsoft Graph aceptó el envío HTTP 202.');
        $this->debug('05', 'Microsoft Graph HTTP 202');
    }
}
