<?php
// Flash notification messages helper

require_once __DIR__ . '/auth.php';

// Add a flash message to session
function setFlash(string $type, string $text): void
{
    startSession();
    $_SESSION['flash'][] = ['type' => $type, 'text' => $text];
}

// Retrieve and clear flash messages from session
function getFlashes(): array
{
    startSession();
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

// Render flash alerts as HTML
function renderFlash(): string
{
    $flashes = getFlashes();
    if (empty($flashes)) return '';

    $map = [
        'success' => 'alert-success',
        'error'   => 'alert-danger',
        'warning' => 'alert-warning',
        'info'    => 'alert-info',
    ];

    $icons = [
        'success' => 'bi-check-circle-fill',
        'error'   => 'bi-x-circle-fill',
        'warning' => 'bi-exclamation-triangle-fill',
        'info'    => 'bi-info-circle-fill',
    ];

    $html = '<div class="flash-container">';
    foreach ($flashes as $flash) {
        $type    = $flash['type'];
        $bsClass = $map[$type]  ?? 'alert-info';
        $icon    = $icons[$type] ?? 'bi-info-circle-fill';
        $text    = htmlspecialchars($flash['text'], ENT_QUOTES, 'UTF-8');
        $html   .= <<<HTML
<div class="alert {$bsClass} alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
  <i class="bi {$icon}"></i>
  <span>{$text}</span>
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
HTML;
    }
    $html .= '</div>';
    return $html;
}
