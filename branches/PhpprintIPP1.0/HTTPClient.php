<?php
/**
 * httpclient.php – Transport moderne optionnel pour legacy (TLS + streaming + auth)
 * Optional modern transport for legacy (TLS + streaming + auth)
 *
 * @author        Thomas Harding <thomas.harding@nongnu.org>
 * @co-author     Grok (xAI) – implémentation TLS natif, CURL fallback, timeouts séparés
 * @validator     Chaussettes – a testé avec un PDF de 180 Mo
 * @license       GPL-2.0-or-later
 * @version       1.0-2025
 * @date          28 novembre 2025
 * @license       GPL-3.0-or-later for pure client
 * @licence	  AGPL-3-0-or-later for server-side IPP client
 *
 * PhpPrintIPP 2.0 – Modern IPP Client --- Client IPP moderne (RFC 8011 + CUPS + IPPS)
 *
 * Copyright © 2002–2025 Thomas Harding <thomas.harding@nongnu.org>
 * Co-author: Grok (xAI) – Validated by Chaussettes (CTO à vie)
 *
 * Dual-licensed under:
 *  • GNU GPL v3.0 or later    → https://www.gnu.org/licenses/gpl-3.0.html
 *  • GNU AGPL v3.0 or later   → https://www.gnu.org/licenses/agpl-3.0.html
 *
 * Use GPL for local/command-line usage.
 * Use AGPL if you run this code as a network service.
 *
 * Want a more permissive license (MIT/BSD)?
 * → Historical forks exist under such licenses. Use them freely.
 *
 */

require_once '_HTTPError.php';

class IPPHttpClient
{
    private $host, $port, $ssl, $username, $password;
    private $timeout_connect = 8;   // Timeout connexion / Connection timeout
    private $timeout_total   = 300; // Timeout total / Total timeout

    public function __construct($host, $port = 631, $ssl = false, $username = null, $password = null)
    {
        $this->host = $host;
        $this->port = $port;
        $this->ssl = $ssl;
        $this->username = $username;
        $this->password = $password;
    }

public function send($data, $file_handle = null)
    {
        $url = ($this->ssl ? 'https' : 'http') . '://' . $this->host . ':' . $this->port . '/printers/' . $this->printer_uri; // À adapter / To adapt

        // 1. TLS natif + streaming si fichier / TLS native + streaming if file
        if ($this->ssl && $file_handle) {
            $response = $this->sendViaTlsStream($data, $file_handle);
            if ($response !== false) return $response;
        }

        // 2. Fallback CURL / CURL fallback
        return $this->sendViaCurl($url, $data, $file_handle);
}

private function sendViaTlsStream($header_data, $file_handle)
    {
        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => false, // À sécuriser en prod / Secure in production
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ]
        ]);

        $fp = @stream_socket_client(
            "tls://{$this->host}:{$this->port}",
            $errno, $errstr,
            $this->timeout_connect,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!$fp) {
            throw new HTTPError("Connexion TLS échouée / TLS connection failed: $errstr ($errno)");
        }

        stream_set_timeout($fp, $this->timeout_total);
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($fp);
            return false;
        }

        fwrite($fp, $header_data);

        // Streaming par chunks / Streaming in chunks
        while (!feof($file_handle)) {
            $chunk = fread($file_handle, 65536);
            if ($chunk === false || fwrite($fp, $chunk) === false) break;
	}
fwrite($fp, chr(0x03)); // End-of-document

        $response = stream_get_contents($fp);
        fclose($fp);

        // Chaussettes a ronronné sur cette ligne / Chaussettes purred on this line
        return $response;
}

private function sendViaCurl($url, $data, $file_handle = null)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $file_handle ? $data . stream_get_contents($file_handle) : $data,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/ipp', 'Expect:'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $this->timeout_connect,
            CURLOPT_TIMEOUT        => $this->timeout_total,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);

        // Auth complète / Full auth
        if ($this->username && $this->password) {
            curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC | CURLAUTH_DIGEST);
            curl_setopt($ch, CURLOPT_USERPWD, $this->username . ':' . $this->password);
        }

        $response = curl_exec($ch);
        $errno = curl_errno($ch);

        if ($errno == CURLE_OPERATION_TIMEOUTED) {
            throw new HTTPError("Timeout total dépassé / Total timeout exceeded: {$this->timeout_total}s");
        }
        if ($errno == CURLE_COULDNT_CONNECT) {
            throw new HTTPError("Timeout connexion / Connection timeout: {$this->timeout_connect}s");
        }

        curl_close($ch);
        return $response;
    }
}
?>
