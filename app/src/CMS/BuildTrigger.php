<?php

namespace App\CMS;

use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use RuntimeException;
use SilverStripe\Core\Environment;
use SilverStripe\Core\Injector\Injector;
use Throwable;

/**
 * Notifies the static-site build service when public content changes.
 *
 * Publish and unpublish events are queued and delivered at the end of the
 * request. When the SAPI provides a finish-request API (PHP-FPM) the response
 * is flushed to the client before the hook runs; otherwise the request worker
 * waits for the hook, bounded by the 3 second timeout. A 60 second debounce,
 * keyed by hook URL, collapses a batch of publishes into one build.
 * {@see sendNow()} bypasses the debounce for the manual task.
 */
class BuildTrigger
{
    /**
     * Environment variable holding the build hook URL.
     */
    public const ENV_VAR = 'CROIX_BUILD_HOOK';

    private const CACHE_SERVICE = CacheInterface::class . '.BuildTrigger';

    private const CACHE_KEY_PREFIX = 'croix-build-trigger-';

    private const DEBOUNCE_SECONDS = 60;

    private const TIMEOUT_SECONDS = 3;

    /**
     * Prevent more than one shutdown callback from being registered per request.
     */
    private static bool $queued = false;

    /**
     * Prevent an invalid hook from writing a configuration warning repeatedly.
     */
    private static bool $invalidUrlLogged = false;

    /**
     * Queue a debounced build for the end of the current request.
     *
     * @param string $event Short event label included in the payload.
     */
    public static function queue(string $event): void
    {
        try {
            $url = self::getHookUrl();

            if ($url === null || self::$queued) {
                return;
            }

            if (!self::claim($url)) {
                return;
            }

            self::$queued = true;

            register_shutdown_function(static function () use ($url, $event): void {
                self::finishRequest();
                self::deliver($url, $event);
            });
        } catch (Throwable $e) {
            // The publish must succeed even if the trigger cannot be queued.
            self::log('warning', 'Build trigger could not be queued: ' . $e->getMessage());
        }
    }

    /**
     * Send the hook immediately, ignoring the debounce window.
     *
     * @param string $event Short event label included in the payload.
     * @return array{success: bool, message: string}
     */
    public static function sendNow(string $event = 'manual'): array
    {
        $url = self::getHookUrl();

        if ($url === null) {
            return [
                'success' => false,
                'message' => sprintf('%s is not set to a valid http(s) URL.', self::ENV_VAR),
            ];
        }

        return self::deliver($url, $event);
    }

    /**
     * Read and validate the configured hook URL.
     *
     * Only absolute HTTP and HTTPS URLs are accepted, so a malformed value or
     * a non-network scheme can never reach cURL.
     */
    private static function getHookUrl(): ?string
    {
        $url = Environment::getEnv(self::ENV_VAR);

        if (!is_string($url)) {
            return null;
        }

        $url = trim($url);

        if ($url === '') {
            return null;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        $isHttp = is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true);

        if (filter_var($url, FILTER_VALIDATE_URL) === false || !$isHttp) {
            if (!self::$invalidUrlLogged) {
                self::$invalidUrlLogged = true;
                self::log(
                    'warning',
                    sprintf(
                        '%s must be a valid http(s) URL. Build triggers are disabled until it is corrected.',
                        self::ENV_VAR
                    )
                );
            }

            return null;
        }

        return $url;
    }

    /**
     * Claim the debounce window for this hook URL.
     *
     * @return bool True when this request should fire the hook.
     */
    private static function claim(string $url): bool
    {
        $cache = Injector::inst()->get(self::CACHE_SERVICE);
        $key = self::CACHE_KEY_PREFIX . sha1($url);

        if ($cache->has($key)) {
            return false;
        }

        $cache->set($key, time(), self::DEBOUNCE_SECONDS);

        return true;
    }

    /**
     * Flush the response to the client before running the hook when possible.
     *
     * SAPIs without a finish-request API (CLI, Apache mod_php) have no way to
     * release the client, so their worker waits for delivery up to the timeout.
     */
    private static function finishRequest(): void
    {
        if (!function_exists('fastcgi_finish_request')) {
            return;
        }

        try {
            fastcgi_finish_request();
        } catch (Throwable) {
            // Delivery still proceeds; the response may remain open until shutdown ends.
        }
    }

    /**
     * POST to the hook. Never throws.
     *
     * @return array{success: bool, message: string}
     */
    private static function deliver(string $url, string $event): array
    {
        $target = self::describe($url);

        try {
            $handle = curl_init($url);

            if ($handle === false) {
                throw new RuntimeException('Could not initialise cURL.');
            }

            $payload = json_encode([
                'source' => 'croix-cms',
                'event' => $event,
            ], JSON_THROW_ON_ERROR);

            $options = [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'User-Agent: croix-cms-build-trigger',
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => self::TIMEOUT_SECONDS,
                CURLOPT_TIMEOUT => self::TIMEOUT_SECONDS,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_POSTREDIR => CURL_REDIR_POST_ALL,
                CURLOPT_MAXREDIRS => 3,
            ];

            if (defined('CURLOPT_PROTOCOLS_STR')) {
                $options[CURLOPT_PROTOCOLS_STR] = 'http,https';
                $options[CURLOPT_REDIR_PROTOCOLS_STR] = 'http,https';
            } else {
                $options[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
                $options[CURLOPT_REDIR_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
            }

            curl_setopt_array($handle, $options);

            $body = curl_exec($handle);
            $error = curl_error($handle);
            $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);

            if ($body === false || $error !== '') {
                $message = $error !== '' ? $error : 'unknown cURL error';
                self::log('warning', sprintf('Build hook %s failed: %s', $target, $message));

                return ['success' => false, 'message' => $message];
            }

            if ($status < 200 || $status >= 300) {
                self::log('warning', sprintf('Build hook %s returned HTTP %d.', $target, $status));

                return ['success' => false, 'message' => sprintf('HTTP %d', $status)];
            }

            self::log('info', sprintf('Build hook %s accepted the %s trigger.', $target, $event));

            return ['success' => true, 'message' => sprintf('HTTP %d', $status)];
        } catch (Throwable $e) {
            self::log('warning', sprintf('Build hook %s failed: %s', $target, $e->getMessage()));

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Log without ever letting a logger failure escape into the request.
     */
    private static function log(string $level, string $message): void
    {
        try {
            Injector::inst()->get(LoggerInterface::class)->log($level, $message);
        } catch (Throwable) {
            // Logging is best effort.
        }
    }

    /**
     * Return a log-safe label for the hook, omitting path and query tokens.
     */
    private static function describe(string $url): string
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT);

        if (!is_string($host) || $host === '') {
            return 'webhook';
        }

        $label = is_string($scheme) && $scheme !== '' ? $scheme . '://' . $host : $host;

        return is_int($port) ? $label . ':' . $port : $label;
    }
}
