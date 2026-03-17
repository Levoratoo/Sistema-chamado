@php
    $viteHotFile = public_path('hot');

    if (is_file($viteHotFile)) {
        $hotUrl = trim((string) file_get_contents($viteHotFile));
        $urlParts = parse_url($hotUrl);

        $host = $urlParts['host'] ?? 'localhost';
        $scheme = $urlParts['scheme'] ?? 'http';
        $port = isset($urlParts['port']) ? (int) $urlParts['port'] : ($scheme === 'https' ? 443 : 80);

        if (in_array($host, ['0.0.0.0', '::'], true)) {
            $host = '127.0.0.1';
        }

        $isInvalidTarget = $host === '' || $port < 1 || $port > 65535;

        if ($isInvalidTarget) {
            @unlink($viteHotFile);
        } else {
            $connection = @fsockopen($host, $port, $errno, $errstr, 0.2);

            if ($connection === false) {
                @unlink($viteHotFile);
            } else {
                fclose($connection);
            }
        }
    }
@endphp

@vite(['resources/css/app.css', 'resources/js/app.js'])
