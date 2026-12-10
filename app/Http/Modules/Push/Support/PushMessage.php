<?php

namespace App\Http\Modules\Push\Support;

/** Una notificación tal como sale para los celulares. */
final class PushMessage
{
    /**
     * @param  string  $route  Pantalla de la app que abre al tocarla (p. ej. /loans/{id}).
     * @param  string  $collapseKey  Las de la misma clave se reemplazan en el celular, no se apilan.
     * @param  int|null  $badge  El número del ícono para quien la recibe (null = no lo toca).
     */
    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly string $route,
        public readonly string $collapseKey,
        public readonly ?int $badge = null,
    ) {}

    public function withBadge(?int $badge): self
    {
        return new self($this->title, $this->body, $this->route, $this->collapseKey, $badge);
    }

    /** @return array<string, string|int|null> */
    public function toArray(): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'route' => $this->route, 'collapse_key' => $this->collapseKey, 'badge' => $this->badge];
    }

    /** @param  array<string, string|int|null>  $data */
    public static function fromArray(array $data): self
    {
        return new self($data['title'], $data['body'], $data['route'], $data['collapse_key'], isset($data['badge']) ? (int) $data['badge'] : null);
    }
}
