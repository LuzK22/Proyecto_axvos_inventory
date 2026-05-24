<?php

namespace App\Support;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * SafeHttp — fetch HTTP/S protegido contra SSRF.
 *
 * Reglas:
 *   1. Sólo http/https.
 *   2. El host debe estar en $allowedHosts (whitelist explícita).
 *   3. La resolución DNS no debe apuntar a IPs privadas / loopback / link-local.
 *   4. No se siguen redirects (un 302 podría apuntar a metadata interna).
 *   5. Timeout corto por defecto.
 *
 * Uso:
 *   SafeHttp::fetch($url, config('services.onlyoffice.allowed_hosts'));
 */
class SafeHttp
{
    /**
     * @param string         $url
     * @param array<string>  $allowedHosts  Hosts permitidos (lower-case, sin esquema).
     * @param array<string,mixed> $options  Opciones adicionales: headers, timeout, allow_private (sólo dev/test).
     */
    public static function fetch(string $url, array $allowedHosts, array $options = []): Response
    {
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new RuntimeException('SafeHttp: URL inválida.');
        }

        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException("SafeHttp: esquema no permitido ({$scheme}).");
        }

        $host = strtolower($parts['host']);
        $normalizedAllow = array_map('strtolower', $allowedHosts);

        if ($normalizedAllow === [] || !in_array($host, $normalizedAllow, true)) {
            throw new RuntimeException("SafeHttp: host no autorizado ({$host}).");
        }

        // Permite saltar la validación de IP en localhost cuando el operador lo declara
        // explícitamente (ej. host.docker.internal en dev). En producción debe ser false.
        $allowPrivate = (bool) ($options['allow_private'] ?? false);

        if (!$allowPrivate) {
            $ips = self::resolveIps($host);
            foreach ($ips as $ip) {
                if (self::isPrivateOrReservedIp($ip)) {
                    throw new RuntimeException("SafeHttp: host {$host} resuelve a IP privada/reservada ({$ip}).");
                }
            }
        }

        $headers = (array) ($options['headers'] ?? []);
        $timeout = (int) ($options['timeout'] ?? 10);

        return Http::withHeaders($headers)
            ->withOptions(['allow_redirects' => false])
            ->timeout($timeout)
            ->get($url);
    }

    /**
     * @return array<string>
     */
    private static function resolveIps(string $host): array
    {
        // gethostbynamel sólo retorna IPv4. Para IPv6 también consultamos vía dns_get_record.
        $ipv4 = @gethostbynamel($host) ?: [];
        $ipv6 = [];
        $aaaa = @dns_get_record($host, DNS_AAAA);
        if (is_array($aaaa)) {
            foreach ($aaaa as $rec) {
                if (!empty($rec['ipv6'])) {
                    $ipv6[] = $rec['ipv6'];
                }
            }
        }
        // Si el "host" ya era una IP literal, gethostbynamel devuelve [host].
        return array_values(array_unique(array_merge($ipv4, $ipv6, [$host])));
    }

    private static function isPrivateOrReservedIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }
        // FILTER_FLAG_NO_PRIV_RANGE: rechaza 10/8, 172.16/12, 192.168/16.
        // FILTER_FLAG_NO_RES_RANGE: rechaza loopback, link-local, multicast, reservados.
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) === false;
    }
}
