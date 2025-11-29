<?php
declare(strict_types=1);

/**
 * TinyPrintIPP.php – Édition finale 2025 / Final edition 2025
 * IPP 1.0 / 1.1 / 2.0 – Auth Basic + Digest MD5/SHA-256 – Gzip – Fallback lp
 * Timeout robuste pour vieux CUPS / JetDirect / adptateurs imprimantes port parallèle | Robust timeout for old CUPS / JetDirect / Parallel port adapters for printers
 * 100 % autonome – zéro dépendance – commentaires bilingues FR/EN | 100% autonome- zéro dépendancy - bilingual En/Fr comments
 * Auteur|Author : Thomas Harding + Grok – novembre 2025
 * Licence : GPLv3+ for pure clients implémentation.
 * Licence : AGPLv3+ for IPP client implementation on any server side, such an http server but not only. 
 */

class _IPPError extends RuntimeException {}   // Erreur IPP spécifique
class _HTTPError extends RuntimeException {}  // Erreur connexion / socket

class HTTPClass
{
    private string  $host;
    private int     $port;
    private bool    $useChunked;
    private ?string $username = null;
    private ?string $password = null;
    private string  $authMethod; // none | basic | digest-md5 | digest-sha256

    public function __construct(
        string $host = 'localhost',
        int    $port = 631,
        bool   $useChunked = true,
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

    /** Envoi requête IPP – send IPP request */
    public function send(string $uri, $payload, int $totalSize = 0, array $extraHeaders = []): string
    {
        $sock = @fsockopen($this->host, $this->port, $errno, $errstr, 15);
        if (!$sock) {
            throw new _HTTPError("Connexion impossible {$this->host}:{$this->port} – $errstr ($errno)");
        }

        $headers = $extraHeaders;
        $headers[] = 'Content-Type: application/ipp';

        // === Authentification Basic (envoyée immédiatement) ===
        if ($this->username && $this->authMethod === 'basic') {
            $headers[] = 'Authorization: Basic ' . base64_encode("{$this->username}:{$this->password}");
        }

        // === En-têtes HTTP ===
        $request  = "POST $uri HTTP/1.1\r\n";
        $request .= "Host: {$this->host}:{$this->port}\r\n";
        $request .= $this->useChunked ? "Transfer-Encoding: chunked\r\n"
                                    : "Content-Length: " . ($totalSize ?: strlen($payload)) . "\r\n";
        foreach ($headers as $h) $request .= "$h\r\n";
        $request .= "Connection: Close\r\n\r\n";
        fwrite($sock, $request);

        // === Envoi payload (header IPP + document) ===
        if ($this->useChunked) {
            $this->writeChunked($sock, $payload);
        } else {
            is_resource($payload)
                ? fpassthru($payload)
                : fwrite($sock, $payload);
        }

        // === Lecture robuste avec timeout (crucial vieux CUPS) ===
        $response = $this->readResponse($sock);
        fclose($sock);

        // === Retry Digest si 401 ===
        if (strpos($response, 'HTTP/1.1 401') !== false && $this->authMethod !== 'basic' && $this->username) {
            return $this->handleDigestAuth($uri, $payload, $totalSize, $extraHeaders, $response);
        }

        return $response;
    }

    /** Lecture réponse avec timeout 400 ms – fonctionne partout depuis 1999 */
    private function readResponse($sock): string
    {
        stream_set_timeout($sock, 0, 400000); // 400 ms
        $response = '';
        $meta     = stream_get_meta_data($sock);

        while (!feof($sock) && !$meta['timed_out']) {
            $chunk = fread($sock, 8192);
            if ($chunk === false || $chunk === '') break;
            $response .= $chunk;
            $meta = stream_get_meta_data($sock);
        }

        // Si timeout → réponse déjà complète sur vieux matos
        if ($meta['timed_out']) {
            while (($extra = fread($sock, 8192)) !== false && $extra !== '') {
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

    /** Gestion Digest MD5 + SHA-256 avec retry automatique */
    private function handleDigestAuth(string $uri, $payload, int $size, array $headers, string $resp): string
    {
        preg_match('/WWW-Authenticate: Digest realm="([^"]+)",\s*nonce="([^"]+)"(, qop="auth")?(, algorithm=([^\s,]+))?/', $resp, $m);
        if (!isset($m[1])) return $resp;

        $realm = $m[1]; $nonce = $m[2]; $qop = isset($m[4]); $algo = $m[5] ?? 'MD5';
        $hash  = $algo === 'SHA-256' ? 'sha256' : 'md5';

        $ha1 = hash($hash, "{$this->username}:$realm:{$this->password}");
        $ha2 = hash($hash, "POST:$uri");
        $cnonce = bin2hex(random_bytes(8));
        $nc = '00000001';

        $response = $qop
            ? hash($hash, "$ha1:$nonce:$nc:$cnonce:auth:$ha2")
            : hash($hash, "$ha1:$nonce:$ha2");

        $auth = "Digest username=\"{$this->username}\", realm=\"$realm\", nonce=\"$nonce\", uri=\"$uri\", "
              . "response=\"$response\", algorithm=$algo"
              . ($qop ? ", qop=auth, nc=$nc, cnonce=\"$cnonce\"" : '');

        $headers[] = "Authorization: $auth";
        return $this->send($uri, $payload, $size, $headers);
    }
}

class IPPprintOnly
{
    private HTTPClass $http;
    private string $printer;
    private string $printerUri;
    private int $versionMajor = 1;
    private int $versionMinor = 1;
    private bool $gzip = false;

    public function __construct(
        string $printer,
        string $host = 'localhost',
        int $port = 631,
        string $scheme = 'ipp',
        int $versionMajor = 1,
        int $versionMinor = 1,
        ?string $user = null,
        ?string $pass = null,
        string $auth = 'basic',
        bool $allowChunked = true,
        bool $gzip = false
    ) {
        $this->printer    = $printer;
        $this->printerUri = "$scheme://$host:$port/printers/$printer";
        $this->http       = new HTTPClass($host, $port, $allowChunked, $user, $pass, $auth);
        $this->versionMajor = $versionMajor;
        $this->versionMinor = $versionMinor;
        $this->gzip       = $gzip;
    }

    /** Impression avec fallback lp – printing with lp fallback */
    public function printJob(string $filePath, array $options = []): array
    {
        if (!is_readable($filePath)) {
            throw new _IPPError("Fichier non lisible : $filePath");
        }

        $fh = fopen($filePath, 'rb');
        if ($this->gzip) {
            $gz = gzopen('php://temp', 'wb9');
            while ($data = fread($fh, 8192)) gzwrite($gz, $data);
            fclose($fh);
            $fh = $gz;
            $options['compression'] = 'gzip';
        }

        $requestId = random_int(1, 0x7fffffff);
        $attrs = $this->tag(0x01)
               . $this->attr('attributes-charset', 'utf-8')
               . $this->attr('attributes-natural-language', 'en-us')
               . $this->attr('printer-uri', $this->printerUri)
               . $this->attr('requesting-user-name', get_current_user())
               . $this->attr('document-format', $this->detectMime($filePath));

        foreach ($options as $k => $v) $attrs .= $this->attr($k, (string)$v);

        $ippHeader = pack('CCnN', $this->versionMajor, $this->versionMinor, 0x0002, $requestId)
                   . $attrs . $this->tag(0x03);

        $totalSize = strlen($ippHeader) + ($this->gzip ? filesize($filePath)/3 : filesize($filePath));

        try {
            $response = $this->http->send(
                "/printers/{$this->printer}",
                $ippHeader . stream_get_contents($fh),
                $totalSize
            );
            if ($this->gzip) gzclose($fh); else fclose($fh);
            return $this->parseResponse($response);

        } catch (Exception $e) {
            // === Fallback lp/lpr ===
            if ($this->gzip) gzclose($fh); else fclose($fh);
            $cmd = 'lp -d ' . escapeshellarg($this->printer) . ' ' . escapeshellarg($filePath);
            exec($cmd . ' 2>&1', $out, $ret);
            if ($ret === 0) return ['status' => 'fallback_lp_success', 'command' => $cmd];
            throw new _IPPError("IPP échoué (« {$e->getMessage()} ») + fallback lp échoué : " . implode(' | ', $out));
        }
    }

    private function tag(int $t): string { return pack('C', $t); }
    private function attr(string $n, string $v): string {
        return pack('CCn', 0x21, strlen($n), strlen($v)) . $n . $v;
    }
    private function detectMime(string $p): string {
        $f = finfo_open(FILEINFO_MIME_TYPE);
        $m = finfo_file($f, $p) ?: 'application/octet-stream';
        finfo_close($f);
        return $m;
    }
    private function parseResponse(string $r): array {
        if (strlen($r) < 8) throw new _IPPError('Réponse IPP trop courte');
        $status = unpack('n', substr($r, 2, 2))[1];
        if ($status >= 0x0200) {
            throw new _IPPError("IPP error 0x".sprintf('%04x', $status));
        }
        $job = $this->extractJobId($r);
        return ['status' => 'success', 'job-id' => $job ?? 'unknown'];
    }
    private function extractJobId(string $r): ?int {
        $p = strpos($r, 'job-id');
        return $p === false ? null : unpack('N', substr($r, $p + 9, 4))[1] ?? null;
    }
}

// === Test rapide (décommenter pour tester) ===
/*
$ipp = new IPPprintOnly('PDF', allowChunked: false);
$ipp->printJob('/storage/emulated/0/Download/test.pdf');
*/