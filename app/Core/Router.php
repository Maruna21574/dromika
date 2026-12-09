<?php
final class Router
{
    private array $routes = [];

    public function add(string $method, string $path, array $handler): void
    {
        $re = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path) . '/?$#u';
        $this->routes[] = [$method, $re, $handler];
    }
    public function get(string $p, array $h): void { $this->add('GET', $p, $h); }
    public function post(string $p, array $h): void { $this->add('POST', $p, $h); }

    public function dispatch(string $method, string $uri): void
    {
        $path = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');
        if ($path !== '/' && str_ends_with($path, '/')) $path = rtrim($path, '/');
        $allowed = false;
        foreach ($this->routes as [$m, $re, $h]) {
            if (!preg_match($re, $path, $mt)) continue;
            if ($m !== $method && !($method === 'HEAD' && $m === 'GET')) { $allowed = true; continue; }
            $params = array_filter($mt, 'is_string', ARRAY_FILTER_USE_KEY);
            [$class, $fn] = $h;
            (new $class())->$fn($params);
            return;
        }
        if ($allowed) { http_response_code(405); exit('Metóda nie je povolená.'); }
        (new ShopController())->notFound();
    }
}
