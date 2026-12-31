<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Support\SitePageRegistry;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MenuLinkCheckService
{
    private string $publicOrigin;

    public function __construct(?string $publicOrigin = null)
    {
        $origin = $publicOrigin ?? (string) config('app.public_site_url', config('app.url'));
        $this->publicOrigin = rtrim($origin, '/');
    }

  /**
   * @return array{item_id: int, ok: bool, checked_at: string, status?: int|null, message?: string|null}
   */
  public function checkItem(MenuItem $item): array
  {
    $checkedAt = now()->toIso8601String();

    if ($item->target_type === 'page') {
      $path = SitePageRegistry::pathFor($item->target_ref);
      $ok = $path !== null;

      return $this->persist($item, [
        'item_id' => $item->id,
        'ok' => $ok,
        'checked_at' => $checkedAt,
        'status' => $ok ? 200 : null,
        'message' => $ok ? null : api_message('unknown_page_route'),
      ]);
    }

    if ($item->target_type === 'custom') {
      $url = trim((string) $item->custom_url);
      if ($url === '') {
        return $this->persist($item, [
          'item_id' => $item->id,
          'ok' => false,
          'checked_at' => $checkedAt,
          'message' => api_message('empty_url'),
        ]);
      }

      if (str_starts_with($url, '/')) {
        return $this->checkHttpUrl($item, $this->publicOrigin.$url, $checkedAt);
      }

      return $this->checkHttpUrl($item, $url, $checkedAt);
    }

    return $this->persist($item, [
      'item_id' => $item->id,
      'ok' => true,
      'checked_at' => $checkedAt,
      'message' => api_message('record_targets_are_validated_when_rendered'),
    ]);
  }

  /**
   * @return list<array<string, mixed>>
   */
  public function checkMenu(Menu $menu): array
  {
    $menu->load(['items']);

    $results = [];
    foreach ($menu->items as $item) {
      if (! in_array($item->target_type, ['custom', 'page'], true)) {
        continue;
      }
      $results[] = $this->checkItem($item);
    }

    \App\Support\PublicCache::bump();

    return $results;
  }

  /**
   * @param  array<string, mixed>  $payload
   * @return array<string, mixed>
   */
  private function persist(MenuItem $item, array $payload): array
  {
    $config = $item->config ?? [];
    $config['link_check'] = [
      'ok' => (bool) $payload['ok'],
      'checked_at' => $payload['checked_at'],
      'status' => $payload['status'] ?? null,
      'message' => $payload['message'] ?? null,
    ];
    $item->config = $config;
    $item->save();

    return $payload;
  }

  /**
   * @return array<string, mixed>
   */
  private function checkHttpUrl(MenuItem $item, string $url, string $checkedAt): array
  {
    try {
      $response = Http::timeout(8)->withOptions(['allow_redirects' => true])->head($url);
      if (! $response->successful() && $response->status() === 405) {
        $response = Http::timeout(8)->withOptions(['allow_redirects' => true])->get($url);
      }
      $ok = $response->successful() || in_array($response->status(), [301, 302, 303, 307, 308], true);

      return $this->persist($item, [
        'item_id' => $item->id,
        'ok' => $ok,
        'checked_at' => $checkedAt,
        'status' => $response->status(),
        'message' => $ok ? null : 'HTTP '.$response->status(),
      ]);
    } catch (\Throwable $e) {
      return $this->persist($item, [
        'item_id' => $item->id,
        'ok' => false,
        'checked_at' => $checkedAt,
        'message' => Str::limit($e->getMessage(), 120),
      ]);
    }
  }
}