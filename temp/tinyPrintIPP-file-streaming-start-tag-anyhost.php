<?php
declare(strict_types=1);

/**
 * TinyPrintIPP.php – version 2025 corrigée & enrichie
 * - Streaming réel des gros fichiers (plus de file_get_contents !)
 * - printer-uri + host + port + ipp version configurables proprement
 * - Support IPP 1.0 / 1.1 / 2.0 (start-tag 0x01 ou 0x02)
 */

class _IPPError extends RuntimeException {}
class _HTTPError extends RuntimeException {}

class HTTPClass
{
    private string $host;
    private int $port;

    public function __construct(string $host = 'localhost', int $port = 631)
    {
        $this->host = $host;
        $this->port = $port;
    }

    /** POST avec streaming (fichier ou resource) */
    public function post(string $uri, $data, array $headers = []): string
    {
        $sock = @fsockopen($this->host, $this->port, $errno, $errstr, 15);
        if (!$sock) throw new _HTTPError("Connexion échouée {$this->host}:$this->port – $errstr ($errno)");

        $request  = "POST $uri HTTP/1.1\r\n";
        $request .= "Host: {$this->host}:{$this->port}\r\n";
        $request .= "Transfer-Encoding: chunked\r\n";
        foreach ($headers as $h) $request .= "$h\r\n";
        $request .= "\r\n";

        fwrite($sock, $request);

        // streaming réel
        if (is_resource($data)) {
            while (!feof($data)) {
                $chunk = fread($data, 8192);
                fwrite($sock, dechex(strlen($chunk)) . "\r\n" . $chunk . "\r\n");
            }
        } else {
            fwrite($sock, dechex(strlen($data)) . "\r\n" . $data . "\r\n");
        }
        fwrite($sock, "0\r\n\r\n"); // fin du chunked

        $response = stream_get_contents($sock);
        fclose($sock);
        if ($response === false) throw new _HTTPError('Réponse vide');
        return $response;
    }
}

class IPPprintOnly
{
    private HTTPClass $http;
    private string $printerName;
    private string $printerUri;
    private int $versionMajor = 1;  // 1 ou 2
    private int $versionMinor = 1;  // 0 ou 1

    /** Constructeur ultra-flexible */
    public function __construct(
        string $printerName,
        string $host = 'localhost',
        int $port = 631,
        string $scheme = 'ipp',        // ipp ou ipps ou http/https
        int $versionMajor = 1,
        int $versionMinor = 1
    ) {
        $this->printerName   = $printerName;
        $this->printerUri    = "$scheme://$host:$port/printers/$printerName";
        $this->http          = new HTTPClass($host, $port);
        $this->versionMajor  = $versionMajor;
        $this->versionMinor  = $versionMinor;
    }

    /** Envoi d’un job – accepte chemin fichier OU resource (fopen) */
    public function printJob($fileOrResource, array $options = [], bool $isPath = true): array
    {
        $fh = $isPath ? @fopen($fileOrResource, 'rb') : $fileOrResource;
        if (!$fh) throw new _IPPError("Impossible d’ouvrir le document");

        $requestId = random_int(1, 0x7fffffff);

        $operationAttrs = $this->tag(0x01) // operation-attributes-tag
            . $this->attr('attributes-charset',           'utf-8')
            . $this->attr('attributes-natural-language',  'en-us')
            . $this->attr('printer-uri',                   $this->printerUri)
            . $this->attr('requesting-user-name',          get_current_user())
            . $this->attr('document-format',               $this->detectMime($fileOrResource, $isPath));

        foreach ($options as $k => $v) {
            $operationAttrs .= $this->attr($k, (string)$v);
        }

        $packet  = pack('CC', $this->versionMajor, $this->versionMinor) // version
                 . pack('n',  0x0002)                                  // Print-Job
                 . pack('N',  $requestId)
                 . $operationAttrs
                 . $this->tag(0x03);                                    // end-of-attributes

        // On envoie le header IPP d’abord, puis le document en chunked
        $raw = $this->http->post(
            "/printers/{$this->printerName}",
            $packet . ($isPath ? '' : ''), // si chemin → on stream plus tard
            ['Content-Type: application/ipp']
        );

        // Si c’est un chemin, on stream le fichier séparément (gros fichiers OK)
        if ($isPath) {
            $raw .= $this->http->post(
                "/printers/{$this->printerName}",
                $fh,
                ['Content-Type: application/ipp', 'Expect:'] // on évite le 100-continue
            );
            fclose($fh);
        }

        return $this->parseResponse($raw);
    }

    private function tag(int $t): string { return pack('C', $t); }

    private function attr(string $name, string $value): string
    {
        return pack('CC', 0x21, strlen($name)) . $name
             . pack('n',  strlen($value))     . $value;
    }

    private function detectMime($fileOrResource, bool $isPath): string
    {
        if (!$isPath) {
            $start = is_resource($fileOrResource) ? stream_get_contents($fileOrResource, 4, 0) : substr($fileOrResource, 0, 4);
            if ($start === "%PDF") return 'application/pdf';
            if ($start === "\x1f\x8b") return 'application/vnd.cups-postscript';
            return 'application/octet-stream';
        }
        $f = finfo_open(FILEINFO_MIME_TYPE);
        $m = finfo_file($f, $fileOrResource) ?: 'application/octet-stream';
        finfo_close($f);
        return $m;
    }

    private function parseResponse(string $raw): array
    {
        if (strlen($raw) < 8) throw new _IPPError('Réponse IPP trop courte');
        $status = unpack('n', substr($raw, 2, 2))[1];
        if ($status >= 0x0200) {
            $msg = $this->extractErrorMessage($raw);
            throw new _IPPError("IPP error 0x" . sprintf('%04x', $status) . " – $msg");
        }
        $jobId = $this->extractJobId($raw);
        return ['status' => 'success', 'code' => $status, 'job-id' => $jobId ?? 'unknown'];
    }

    private function extractJobId(string $raw): ?int
    {
        $pos = strpos($raw, 'job-id');
        return $pos === false ? null : unpack('N', substr($raw, $pos + 9, 4))[1] ?? null;
    }

    private function extractErrorMessage(string $raw): string
    {
        $pos = strpos($raw, 'status-message');
        if ($pos === false) return 'unknown';
        $len = unpack('n', substr($raw, $pos + 14, 2))[1];
        return substr($raw, $pos + 16, $len);
    }
}

// =============================================================================
// Exemple rapide
if (php_sapi_name() === 'cli' && realpath(__FILE__) === realpath($_SERVER['SCRIPT_NAME'] ?? '')) {
    $ipp = new IPPprintOnly(
        printerName:   'PDF',           // ton imprimante CUPS
        host:          '192.168.1.20', // ou localhost
        port:          631,
        scheme:        'ipp',
        versionMajor:  2,               // ← IPP 2.0 si tu veux tester
        versionMinor:  0
    );

    $ipp->printJob('/home/thomas/gros_fichier_de_150Mo.pdf');
}