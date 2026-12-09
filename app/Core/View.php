<?php
final class View
{
    public static array $shared = [];

    public static function render(string $view, array $data = [], string $layout = 'layout/main'): void
    {
        $data += self::$shared;
        $content = self::partial($view, $data);
        if ($layout === '') { echo $content; return; }
        echo self::partial($layout, $data + ['content' => $content]);
    }

    public static function partial(string $view, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require ROOT . '/app/Views/' . $view . '.php';
        return ob_get_clean();
    }
}
