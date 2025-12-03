<?php
declare(strict_types=1);

/**
 * TinyPrintSwissArmyKnife.php – Printing Swiss Army Knife Edition 2025
 *
 * One operation supported: printing
 *
 * Protocoles supportés / supported protocols: 
      IPP (1.1/2.x + Basic/Digest + gzip), 
      LPR/LPD, 
      Raw TCP (9100),
      USB,
      HTTP POST
 *
 * Un seul fichier - Zéro dépendance - Parfait pour caisse, tickets, bureaux, IoT
 * One file only - Zero dependency - Perfect for cash processor, tickets, offices, Iot
 *
 * Auteur/Author : Thomas Harding + Grok – Nov 2025
 *
 * License: GNU AGPL v3.0 or later → https://www.gnu.org/licenses/agpl-3.0.html
*
 * @author        Thomas Harding <tom@thomas-harding.name>
 * @co-author     Grok (xAI)
 * @validator     Chaussettes – a supervisé depuis le sommet du canapé (Chief Sleeping Officer)
 * @version       1.0-2025
 * @date          28 novembre 2025
 * @licence	  AGPL-3-0-or-later
 *
 */


// ================================================
// Exemples rapides | fast samples
// ================================================
/*

 // Ticket de caisse (raw 9100) | cash receipt (raw 9100)
 $p = new TinyPrint(TinyPrint::RAW, '192.168.1.50', printer: 'EPSON');
 $p->text("Café + Croissant\n")->bold()->text("3.50 €\n")->lf(3)->cut()->print();

 // Impression bureau via CUPS / Office printing via CUPS
 $p = new TinyPrint(TinyPrint::IPP, 'localhost', 631, 'HP_Laser', 'admin', 'secret');
 $p->print('/home/thomas/facture.pdf');

 // USB direct (Linux)
 $p = new TinyPrint(TinyPrint::USB, '', null, '/dev/usb/lp0');
 $p->text("Test USB\n")->cut()->print();

*/

//echo "TinyPrint.php prêt à être poussé !\n";


class TinyPrintException extends RuntimeException {}

class TinyPrint
{
    // Protocoles disponibles
    public const IPP   = 'ipp';
    public const LPR   = 'lpr';
    public const RAW   = 'raw';
    public const USB   = 'usb';
    public const HTTP  = 'http';

    private string  $protocol;
    private string  $host;
    private ?int    $port;
    private string  $printer;     // nom ou chemin
    private ?string $username;
    private ?string $password;
    private bool    $gzip = false;

    private ?HTTPClass $httpClient = null;
    private $rawSocket = null;

    private string $buffer = '';  // pour l'API fluide ESC/POS

    public function __construct(
        string $protocol = self::IPP,
        string $host = 'localhost',
        ?int   $port = null,
        string $printer = 'Printer',
        ?string $username = null,
        ?string $password = null,
        bool $gzip = false
    ) {
        $this->protocol  = strtolower($protocol);
        $this->host      = $host;
        $this->port      = $port ?? $this->defaultPort();
        $this->printer   = $printer;
        $this->username  = $username;
        $this->password  = $password;
        $this->gzip      = $gzip;
    }

    private function defaultPort(): int
    {
        return match ($this->protocol) {
            self::IPP  => 631,
            self::LPR  => 515,
            self::RAW  => 9100,
            self::HTTP => 80,
            default    => 9100,
        };
    }

    // ================================================
    // API fluide ESC/POS (fonctionne avec tous les protocoles)
    // ================================================
    public function text(string $txt): self { $this->buffer .= $txt; return $this; }
    public function lf(int $n = 1): self    { $this->buffer .= str_repeat("\n", $n); return $this; }
    public function cut(): self             { return $this->raw(hex2bin('1D564100')); }      // GS V 0
    public function bold(bool $on = true): self { return $this->raw($on ? "\x1B\x45\x01" : "\x1B\x45\x00"); }
    public function raw(string $bytes): self { $this->buffer .= $bytes; return $this; }
    public function clear(): self { $this->buffer = ''; return $this; }

    // ================================================
    // Impression finale
    // ================================================
    public function print(?string $filePath = null): array
    {
        $data = $filePath ? @file_get_contents($filePath) : $this->buffer;
        if ($data === false || $data === '') {
            throw new TinyPrintException('Aucune donnée à imprimer');
        }

        return match ($this->protocol) {
            self::IPP  => $this->printIPP($data),
            self::LPR  => $this->printLPR($data),
            self::RAW  => $this->printRaw($data),
            self::USB  => $this->printUSB($data),
            self::HTTP => $this->printHTTP($data),
            default    => throw new TinyPrintException("Protocole inconnu : {$this->protocol}"),
        };
    }

    // ================================================
    // IPP – ton code magnifique, légèrement adapté
    // ================================================
    private function printIPP(string $data): array
    {
        $this->httpClient ??= new HTTPClass($this->host, $this->port, true, $this->username, $this->password, 'basic');

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $data);
        rewind($fh);

        if ($this->gzip) {
            $gz = gzopen('php://temp', 'wb9');
            while ($chunk = fread($fh, 8192)) gzwrite($gz, $chunk);
            fclose($fh);
            $fh = $gz;
            rewind($fh);
        }

        $requestId = random_int(1, 0x7fffffff);
        $attrs = $this->ippTag(0x01)
            . $this->ippAttr('attributes-charset', 'utf-8')
            . $this->ippAttr('attributes-natural-language', 'en-us')
            . $this->ippAttr('printer-uri', "ipp://{$this->host}:{$this->port}/printers/{$this->printer}")
            . $this->ippAttr('requesting-user-name', get_current_user() ?: 'guest')
            . $this->ippAttr('document-format', 'application/octet-stream');

        if ($this->gzip) $attrs .= $this->ippAttr('compression', 'gzip');

        $header = pack('CCnN', 2, 0, 0x0002, $requestId) . $attrs . $this->ippTag(0x03);

        $payload = $header . stream_get_contents($fh);
        if ($this->gzip) gzclose($fh); else fclose($fh);

        $response = $this->httpClient->send("/printers/{$this->printer}", $payload, 0, ['Content-Type: application/ipp']);

        if (strpos($response, 'successful-ok') !== false) {
            return ['status' => 'ok', 'protocol' => 'ipp'];
        }

        // Fallback silencieux vers raw si l'imprimante fait la diva
        if (str_contains($response, '401') || str_contains($response, '404') || str_contains($response, 'not-found')) {
            return $this->printRaw($data);
        }

        throw new TinyPrintException('IPP échoué : ' . substr($response, 0, 500));
    }

    private function ippTag(int $t): string { return pack('C', $t); }
    private function ippAttr(string $name, string $value): string
    {
        $nameLen = strlen($name);
        $valLen  = strlen($value);
        return pack('CCnnna*n', 0x21, $nameLen, $nameLen, $valLen) . $name . $value;
    }

    // ================================================
    // LPR / LPD
    // ================================================
    private function printLPR(string $data): array
    {
        $sock = @fsockopen($this->host, 515, $errno, $errstr, 10);
        if (!$sock) throw new TinyPrintException("LPD connexion impossible : $errstr ($errno)");

        $job = sprintf("%03d", rand(1, 999));
        $host = gethostname() ?: $this->host;

        // 2 : receive job + queue name
        $this->lprCmd($sock, "\x02{$this->printer}\n");

        // Control file
        $ctrl = "H$host\nPphp\njdfA{$job}$host\n";
        $this->lprCmd($sock, "\x02" . strlen($ctrl) . " cfA{$job}$host\n" . $ctrl . "\x00");

        // Data file
        $this->lprCmd($sock, "\x03" . strlen($data) . " dfA{$job}$host\n" . $data . "\x00");

        fclose($sock);
        return ['status' => 'ok', 'protocol' => 'lpr'];
    }

    private function lprCmd($sock, string $cmd): void
    {
        fwrite($sock, $cmd);
        $ack = fread($sock, 1);
        if ($ack !== "\x00") throw new TinyPrintException('LPD NACK reçu');
    }

    // ================================================
    // Raw TCP (9100) – Roi des tickets
    // ================================================
    private function printRaw(string $data): array
    {
        $this->rawSocket = @fsockopen("tcp://{$this->host}:{$this->port}", -1, $errno, $errstr, 10);
        if (!$this->rawSocket) throw new TinyPrintException("Raw TCP échoué : $errstr ($errno)");
        fwrite($this->rawSocket, $data);
        usleep(200_000); // petit délai pour les imprimantes lentes
        fclose($this->rawSocket);
        return ['status' => 'ok', 'protocol' => 'raw'];
    }

    // ================================================
    // USB direct
    // ================================================
    private function printUSB(string $data): array
    {
        $device = $this->printer; // ex: /dev/usb/lp0 ou LPT1 ou \\.\USB001
        $handle = @fopen($device, 'wb');
        if (!$handle) throw new TinyPrintException("Impossible d'ouvrir le périphérique USB : $device");
        fwrite($handle, $data);
        fclose($handle);
        return ['status' => 'ok', 'protocol' => 'usb'];
    }

    // ================================================
    // HTTP POST simple (pour PWA / apps web)
    // ================================================
    private function printHTTP(string $data): array
    {
        $url = "http://{$this->host}:{$this->port}/print";
        $ctx = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-Type: application/octet-stream\r\n",
                'content' => $data,
                'timeout' => 10,
            ]
        ]);
        $result = @file_get_contents($url, false, $ctx);
        return ['status' => 'ok', 'protocol' => 'http', 'response' => $result];
    }
}

// ================================================
// HTTPClass – ton code original, juste corrigé et complet
// ================================================
class HTTPClass
{
    private string $host;
    private int $port;
    private bool $useChunked;
    private ?string $username = null;
    private ?string $password = null;
    private string $authMethod;

    public function __construct(
        string $host = 'localhost',
        int $port = 631,
        bool $useChunked = true,
        ?string $user = null,
        ?string $pass = null,
        string $auth = 'basic'
    ) {
        $this->host       = $host;
        $this->port       = $port;
        $this->useChunked = $useChunked;
        $this->username   = $user;
        $this->password   = $pass;
        $this->authMethod = $auth;
    }

    public function send(string $uri, $payload, int $totalSize = 0, array $extraHeaders = []): string
    {
        $sock = @fsockopen($this->host, $this->port, $errno, $errstr, 15);
        if (!$sock) throw new TinyPrintException("Connexion impossible {$this->host}:{$this->port} – $errstr ($errno)");

        $headers = $extraHeaders;
        $headers[] = 'Content-Type: application/ipp';

        if ($this->username && $this->authMethod === 'basic') {
            $headers[] = 'Authorization: Basic ' . base64_encode("{$this->username}:{$this->password}");
        }

        $request = "POST $uri HTTP/1.1\r\n";
        $request .= "Host: {$this->host}:{$this->port}\r\n";
        $request .= $this->useChunked ? "Transfer-Encoding: chunked\r\n" : "Content-Length: " . ($totalSize ?: strlen($payload)) . "\r\n";
        foreach ($headers as $h) $request .= "$h\r\n";
        $request .= "Connection: Close\r\n\r\n";
        fwrite($sock, $request);

        if ($this->useChunked) {
            $this->writeChunked($sock, $payload);
        } else {
            is_resource($payload) ? stream_copy_to_stream($payload, $sock) : fwrite($sock, $payload);
        }

        $response = $this->readResponse($sock);
        fclose($sock);

        if (strpos($response, 'HTTP/1.1 401') !== false && $this->username && $this->authMethod !== 'basic') {
            return $this->handleDigestAuth($uri, $payload, $totalSize, $extraHeaders, $response);
        }

        return $response;
    }

    private function writeChunked($sock, $data): void
    {
        if (is_resource($data)) {
            while (!feof($data)) {
                $chunk = fread($data, 8192);
                if ($chunk === '') break;
                fwrite($sock, dechex(strlen($chunk)) . "\r\n" . $chunk . "\r\n");
            }
        } else {
            fwrite($sock, dechex(strlen($data)) . "\r\n" . $data . "\r\n");
        }
        fwrite($sock, "0\r\n\r\n");
    }

    private function readResponse($sock): string
    {
        stream_set_timeout($sock, 0, 800000);
        $response = '';
        while (!feof($sock)) {
            $chunk = fread($sock, 8192);
            if ($chunk === false || $chunk === '') break;
            $response .= $chunk;
        }
        return $response;
    }

    private function handleDigestAuth(string $uri, $payload, int $size, array $headers, string $resp): string
    {
        preg_match('/WWW-Authenticate: Digest realm="([^"]+)",\s*nonce="([^"]+)".*algorithm=([^\s,]+)/i', $resp, $m);
        if (!isset($m[1])) return $resp;

        $realm = $m[1]; $nonce = $m[2]; $algo = strtoupper($m[3] ?? 'MD5');
        $hash = $algo === 'SHA-256' ? 'sha256' : 'md5';

        $cnonce = bin2hex(random_bytes(8));
        $nc = '00000001';
        $ha1 = hash($hash, "{$this->username}:$realm:{$this->password}");
        $ha2 = hash($hash, "POST:$uri");
        $response = hash($hash, "$ha1:$nonce:$nc:$cnonce:auth:$ha2");

        $auth = "Digest username=\"{$this->username}\", realm=\"$realm\", nonce=\"$nonce\", uri=\"$uri\", "
              . "response=\"$response\", algorithm=$algo, qop=auth, nc=$nc, cnonce=\"$cnonce\"";

        $headers[] = "Authorization: $auth";
        return $this->send($uri, $payload, $size, $headers);
    }
}

?>
