<?php

namespace App\Services;

class Cap7ASystem
{
    public function __construct(public readonly string $id, public readonly string $product = 'cap7a')
    {
        abort_unless(($product === 'cap7a' && in_array($id, ['tail', 'spike'], true))
            || ($product === 'cap5a' && $id === 'spike'), 404);
    }

    public static function forRoute(string $id): self
    {
        return new self($id, request()->routeIs('cap5a.*') ? 'cap5a' : 'cap7a');
    }

    public function config(string $key, mixed $default = null): mixed
    {
        return config($this->product.'.systems.'.$this->id.'.'.$key, $default);
    }

    public function capabilities(): array
    {
        return [
            'commands' => true,
            'daily' => true,
            'screen' => (new Cap7AScreenSessions($this))->enabled(),
            'threshold_unit' => $this->id === 'tail' ? 'percent' : 'grayscale',
        ];
    }

    public function requireCapability(string $capability): void
    {
        abort_unless(($this->capabilities()[$capability] ?? false) === true, 403,
            'Hệ thống '.strtoupper($this->id).' chưa hỗ trợ chức năng này.');
    }

    public function cachePrefix(): string
    {
        if ($this->config('transport') === 'iot') {
            return $this->product.':'.$this->id.':iot:'.hash('sha256', (string) config('iot.url').'|'.(string) $this->config('device_id')).':';
        }

        return $this->product.':'.$this->id.':'.hash('sha256', (string) $this->config('thingsboard_url').'|'.(string) $this->config('device_id')).':';
    }
}
