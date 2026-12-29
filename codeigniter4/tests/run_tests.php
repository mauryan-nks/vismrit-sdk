<?php

declare(strict_types=1);

// Minimal CI4 BaseConfig / BaseService test shims when executed outside a full app/vendor install
namespace CodeIgniter\Config {
    if (! class_exists(BaseConfig::class)) {
        class BaseConfig {}
    }
    if (! class_exists(BaseService::class)) {
        class BaseService
        {
            private static array $instances = [];
            protected static function getSharedInstance(string $key, ...$params)
            {
                $k = strtolower($key);
                if (! isset(self::$instances[$k])) {
                    self::$instances[$k] = static::$key(...array_merge($params, [false]));
                }
                return self::$instances[$k];
            }
        }
    }
}

namespace {
    spl_autoload_register(static function (string $class): void {
        $mappings = [
            'Vismrit\\Sdk\\'          => __DIR__ . '/../../php/src/',
            'Vismrit\\CodeIgniter4\\' => __DIR__ . '/../src/',
        ];
        foreach ($mappings as $prefix => $dir) {
            if (str_starts_with($class, $prefix)) {
                $rel = substr($class, strlen($prefix));
                $file = $dir . str_replace('\\', '/', $rel) . '.php';
                if (is_file($file)) {
                    require_once $file;
                }
            }
        }
    });

    require_once __DIR__ . '/../src/Helpers/vismrit_helper.php';

    $assert = static function (bool $cond, string $msg): void {
        if (! $cond) {
            fwrite(STDERR, "FAIL: {$msg}\n");
            exit(1);
        }
    };

    putenv('VISMRIT_API_KEY=vts_ci4_env_key');
    putenv('VISMRIT_ADS_BASE_URL=http://127.0.0.1:19899');

    $cfg = new \Vismrit\CodeIgniter4\Config\VismritSdk();
    $assert($cfg->apiKey === 'vts_ci4_env_key', 'Env VISMRIT_API_KEY not loaded');

    $s1 = \Vismrit\CodeIgniter4\Config\Services::vismrit();
    $s2 = vismrit_sdk();
    $assert($s1 === $s2, 'Services::vismrit shared instance mismatch');
    $assert($s1->client()->transport->apiKey === 'vts_ci4_env_key', 'Client transport API key mismatch');

    $url = vismrit_sso_url('ci4_app', 'https://app.vismrit.tech/cb', 'st99');
    $assert(str_starts_with($url, 'https://sso.vismrit.tech/authorize?'), 'SSO helper URL mismatch');
    $assert(str_contains($url, 'client_id=ci4_app'), 'SSO helper client_id missing');

    // Mock HTTP test through CI4 helper overrides
    $routerFile = sys_get_temp_dir() . '/vismrit_ci4_mock_' . bin2hex(random_bytes(4)) . '.php';
    file_put_contents($routerFile, <<<'PHP'
<?php
header('Content-Type: application/json');
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($uri === '/meta') {
    echo json_encode(['status' => 'success', 'service' => 'Vismrit Meta v3']);
} elseif ($uri === '/v1/publisher/summary') {
    echo json_encode(['ok' => true, 'publisher_totals' => ['properties_count' => 3]]);
} else {
    http_response_code(404);
    echo json_encode(['ok' => false]);
}
PHP);

    $port = random_int(19100, 19800);
    $proc = proc_open("php -S 127.0.0.1:{$port} " . escapeshellarg($routerFile), [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    usleep(400000);
    try {
        $lib = vismrit_sdk([
            'api_base_url' => "http://127.0.0.1:{$port}",
            'ads_base_url' => "http://127.0.0.1:{$port}",
        ]);
        $m = $lib->meta->discover();
        $assert(($m['service'] ?? '') === 'Vismrit Meta v3', 'CI4 Meta discover failed');
        $pub = $lib->ads->publisher->summary();
        $assert((int) ($pub['publisher_totals']['properties_count'] ?? 0) === 3, 'CI4 Ads publisher summary failed');
        echo "CODEIGNITER 4 SDK ALL TESTS PASSED\n";
    } finally {
        proc_terminate($proc);
        proc_close($proc);
        @unlink($routerFile);
    }
}
