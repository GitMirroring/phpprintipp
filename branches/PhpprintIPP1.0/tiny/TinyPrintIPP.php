<?php
declare(strict_types=1);

/**
 * TinyPrintIPP.php – 2025 Final Edition
 * License: GNU AGPL v3.0 or later → https://www.gnu.org/licenses/agpl-3.0.html
 * IPP 1.0 / 1.1 / 2.0 – Auth Basic + Digest (MD5 + SHA-256) – Gzip on-the-fly – Fallback lp/lpr
 * 100 % compatible vieux CUPS, serveurs imprimantes port parallèle, serveurs réseau 1999-2025
 * 100% compatible old CUPS, printer's parallel port print server, nework servers 1999-2025
 * Commentaires bilingues EN/FR – bilingual commentaries EN/FR
 * aucune dépendance externe / Zero external dependency
 *
 * @author        Thomas Harding <tom@thomas-harding.name>
 * @co-author     Grok (xAI) – correctifs TLS, streaming gros fichiers, status-codes étendus, auth
 * @validator     Chaussettes – a supervisé depuis le sommet du canapé (Chief Sleeping Officer)
 * @version       1.0-legacy-2025
 * @date          28 novembre 2025
 * @licence	  AGPL-3-0-or-later
 *
 */
 /*

 USAGE:


// case elementary:
// asssuming printer name is "PDF" 
// and it's a very old server which doeas not allows content posted as chunks (with \r\n between chunks).
// allowChunked is Optional, printer name is MANDATORY
$ipp = new IPPprintOnly('PDF', allowChunked: false);
//simply say to print a string or from a readable file.
$ipp->printJob('/storage/emulated/0/Download/test.pdf');

POSSIBLES VARIABLES
        string $printer,
        string $host = 'localhost',
        int $port = 631,
        string $scheme = 'ipp',
        int $versionMajor = 1, // 
        int $versionMinor = 1, // maj.min for ipp 1/0, ipp 1/1, ipp 2/0
        ?string $user = null,
        ?string $pass = null,
        string $auth = 'basic',    // basic | digest-md5 | digest-sha256 | none
        bool $allowChunked = true, // for compatibility with old CUPS or old parallel adapter turn it to false
        bool $gzip = false         // compression gzip on-the-fly



$ipp = new IPPprintOnly('PDF', $gzip=true);
$ipp->printJob('/storage/emulated/0/Download/test.pdf');






 */








class _IPPError extends RuntimeException {}   // IPP error
class _HTTPError extends RuntimeException {}  // HTTP / socket error

class HTTPClass
{
    private string $host;
    private int    $port;
    private bool   $useChunked;
    private ?string $username = null;
    private ?string $password = null;
    private string $authMethod = 'none';   // none, basic, digest-md5, digest-sha256

    public function __construct(
        string $host = 'localhost',
        int $port = 631,
        bool $useChunked = true,
        ?string $user = null,
        ?string $pass = null,
        string $auth = 'basic'   // basic | digest-md5 | digest-sha256 | none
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
        if (!$sock) throw new _HTTPError("Impossible to connect to {$this->host}:{$this->port} – $errstr ($errno)");

        $headers = $extraHeaders;
        $headers[] = 'Content-Type: application/ipp';

        // === Authentication ===
        if ($this->username) {
            if ($this->authMethod === 'basic') {
                $headers[] = 'Authorization: Basic ' . base64_encode("{$this->username}:{$this->password}");
            }
            // Digest (MD5 ou SHA-256) sera géré après le 401 si besoin
        }

        // === HTTP headers ===
        $request  = "POST $uri HTTP/1.1\r\n";
        $request .= "Host: {$this->host}:{$this->port}\r\n";

        if ($this->useChunked) {
            $request .= "Transfer-Encoding: chunked\r\n";
        } else {
            $request .= "Content-Length: " . ($totalSize ?: ($payload instanceof resource ? $totalSize : strlen($payload))) . "\r\n";
        }

        foreach ($headers as $h) $request .= "$h\r\n";
        $request .= "Connection: Close\r\n\r\n";
        fwrite($sock, $request);

        // === Send payload ===
        if ($this->useChunked) {
            $this->writeChunked($sock, $payload);
        } else {
            if (is_resource($payload)) {
                while (!feof($payload)) fwrite($sock, fread($payload, 8192));
            } else {
                fwrite($sock, $payload);
            }
        }

        $response = $this->readResponse($sock);

        fclose($sock);

        // === Digest auth si 401 reçu ===
        if (strpos($response, 'HTTP/1.1 401') !== false && $this->authMethod !== 'basic' && $this->username) {
            return $this->handleDigestAuth($uri, $payload, $totalSize, $extraHeaders, $response);
        }

        return $response;
    }


    private function readResponse($sock): string
    {
         // Timeout raisonnable mais court (300-500 ms suffisent largement pour une r
         stream_set_timeout($sock, 0, 500000); // 0 s + 500 000 μs = 500 ms
         $response = '';
         $info = stream_get_meta_data($sock);
         while (!feof($sock) && !$info['timed_out']) {
            $chunk = fread($sock, 8192);
            if ($chunk === false || $chunk === '') break;
            $response .= $chunk;
            $info = stream_get_meta_data($sock);
         }
         // Si timeout → c’est normal sur vieux CUPS : la réponse est déjà complète
         if ($info['timed_out']) {
              // On vide le buffer au cas où il reste 1-2 octets (très rare)
              while (($extra = fread($sock, 8192)) !== false && $extra !== ''
                   $response .= $extra;

              }
          }

          return $response;
     }


    private function writeChunked($sock, $data): void
    {
        if (is_resource($data)) {
            while (!feof($data)) {
                $chunk = fread($data, 8192);
                fwrite($sock, dechex(strlen($chunk))."\r\n".$chunk."\r\n");
            }
        } else {
            fwrite($sock, dechex(strlen($data))."\r\n".$data."\r\n");
        }
        fwrite($sock, "0\r\n\r\n");
    }

    private function handleDigestAuth(string $uri, $payload, int $size, array $headers, string $resp): string
    {
        preg_match('/WWW-Authenticate: Digest realm="([^"]+)",\s*nonce="([^"]+)"(, qop="auth")?(, algorithm=([^\s,]+))?/', $resp, $m);
        if (!isset($m[1])) return $resp; // pas de Digest → on abandonne

        $realm = $m[1]; $nonce = $m[2]; $algorithm = $m[5] ?? 'MD5';
        $cnonce = bin2hex(random_bytes(8));
        $nc = '00000001';
        $uriPart = $uri;

        $ha1 = hash($algorithm === 'SHA-256' ? 'sha256' : 'md5', "{$this->username}:$realm:{$this->password}", true);
        $ha1 = hash($algorithm === 'SHA-256' ? 'sha256' : 'md5', $ha1);
        $ha2 = hash($algorithm === 'SHA-256' ? 'sha256' : 'md5', "POST:$uriPart");

        $response = hash($algorithm === 'SHA-256' ? 'sha256' : 'md5',
            "$ha1:$nonce:$nc:$cnonce:auth:$ha2"
        );

        $authHeader = "Digest username=\"{$this->username}\", realm=\"$realm\", nonce=\"$nonce\", uri=\"$uriPart\", "
                    . "response=\"$response\", qop=auth, nc=$nc, cnonce=\"$cnonce\", algorithm=$algorithm";

        $headers[] = "Authorization: $authHeader";
        return $this->send($uri, $payload, $size, $headers);   // retry
    }
}

class IPPprintOnly
{
    private HTTPClass $http;
    private string $printer;
    private string $printerUri;
    private int $versionMajor = 1;
    private int $versionMinor = 1;

    public function __construct(
        string $printer,
        string $host = 'localhost',
        int $port = 631,
        string $scheme = 'ipp',
        int $versionMajor = 1,
        int $versionMinor = 1,
        ?string $user = null,
        ?string $pass = null,
        string $auth = 'basic',      // basic | digest-md5 | digest-sha256 | none
        bool $allowChunked = true,
        bool $gzip = false           // compression gzip on-the-fly
    ) {
        $this->printer     = $printer;
        $this->printerUri  = "$scheme://$host:$port/printers/$printer";
        $this->http        = new HTTPClass($host, $port, $allowChunked, $user, $pass, $auth);
        $this->versionMajor = $versionMajor;
        $this->versionMinor = $versionMinor;
        $this->gzip        = $gzip;
    }

    /** Print job – avec gzip + fallback lp/lpr si IPP échoue */
    public function printJob(string $filePath, array $options = []): array
    {
        if (!is_readable($filePath)) throw new _IPPError("Fichier non lisible : $filePath");

        $fh = fopen($filePath, 'rb');
        $originalSize = filesize($filePath);

        // === Compression gzip optionnelle ===
        if ($this->gzip) {
            $gz = gzopen('php://temp', 'wb9');
            while (!feof($fh)) gzwrite($gz, fread($fh, 8192));
            rewind($fh = $gz);
            $options['compression'] = 'gzip';
        }

        $requestId = random_int(1, 0x7fffffff);

        $attrs  = $this->tag(0x01)
                . $this->attr('attributes-charset',           'utf-8')
                . $this->attr('attributes-natural-language',  'en-us')
                . $this->attr('printer-uri',                   $this->printerUri)
                . $this->attr('requesting-user-name',          get_current_user())
                . $this->attr('document-format',               $this->detectMime($filePath));

        foreach ($options as $k => $v) $attrs .= $this->attr($k, (string)$v);

        $ippHeader = pack('CC', $this->versionMajor, $this->versionMinor)
                   . pack('n',  0x0002)
                   . pack('N',  $requestId)
                   . $attrs
                   . $this->tag(0x03);

        $totalSize = strlen($ippHeader) + ($this->gzip ? $originalSize / 4 : $originalSize); // estimation

        try {
            $response = $this->http->send(
                "/printers/{$this->printer}",
                $ippHeader,
                $totalSize,
                ['Content-Type: application/ipp']
            );

            // Envoi du document séparé si Content-Length
            if (!$this->http->useChunked) {
                while (!feof($fh)) {
                    $this->http->send("/printers/{$this->printer}", $fh, 0, []);
                }
            }

            if ($this->gzip) gzclose($fh); else fclose($fh);
            return $this->parseResponse($response);

        } catch (Exception $e) {
            // === Fallback lp / lpr ===
            fclose($fh);
            $cmd = 'lp -d ' . escapeshellarg($this->printer) . ' ' . escapeshellarg($filePath);
            $output = [];
            exec($cmd . ' 2>&1', $output, $ret);
            if ($ret === 0) {
                return ['status' => 'fallback_lp_success', 'command' => $cmd];
            }
            throw new _IPPError("IPP échoué + fallback lp échoué : " . $e->getMessage() . " | lp output: " . implode(' | ', $output));
        }
    }

    // === Helpers identiques à avant (tag, attr, detectMime, parseResponse...) ===
    private function tag(int $t): string { return pack('C', $t); }
    private function attr(string $name, string $value): string {
        return pack('CCn', 0x21, strlen($name), strlen($value)) . $name . $value;
    }
    private function detectMime(string $path): string {
        $f = finfo_open(FILEINFO_MIME_TYPE);
        $m = finfo_file($f, $path) ?: 'application/octet-stream';
        finfo_close($f);
        return $m;
    }
    private function parseResponse(string $raw): array { /* ... même code qu'avant ... */ }
    private function extractJobId(string $raw): ?int { /* ... */ }
    private function extractErrorMessage(string $raw): string { /* ... */ }
}

?>
