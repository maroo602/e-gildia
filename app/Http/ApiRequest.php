<?php

declare(strict_types=1);

namespace App\Http;

use Illuminate\Foundation\Http\FormRequest;

class ApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    public function uid(): int
    {
        return (int)session('uid');
    }

    public function matchesEtag(string $etag): bool
    {
        foreach (explode(',', (string)$this->header('If-None-Match')) as $tag) {
            $tag = (string)preg_replace(['/^W\//', '/-(gzip|br)"$/'], ['', '"'], trim($tag));
            if ($tag === $etag || $tag === '*') {
                return true;
            }
        }
        return false;
    }

    public function raw(string $key): mixed
    {
        return $this->json()->all()[$key] ?? null;
    }

    public function secret(string $key): string
    {
        $v = $this->raw($key);
        return is_string($v) ? $v : '';
    }

    public function int(string $key, int $min = 0, int $max = PHP_INT_MAX): int
    {
        $v = filter_var($this->raw($key) ?? 0, FILTER_VALIDATE_INT);
        return max($min, min($max, $v === false ? 0 : $v));
    }

    public function text(string $key, int $maxLen): string
    {
        $v = $this->raw($key) ?? '';
        return is_string($v) ? mb_substr(trim($v), 0, $maxLen) : '';
    }

    public function day(string $key): ?string
    {
        $v = $this->raw($key);
        if (!is_string($v) || $v === '') {
            return null;
        }
        $d = \DateTime::createFromFormat('!Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : null;
    }

    public function oneOf(string $key, array $allowed, string $default): string
    {
        $v = $this->raw($key);
        return is_string($v) && in_array($v, $allowed, true) ? $v : $default;
    }

    public function items(string $key): array
    {
        $v = $this->raw($key);
        return is_array($v) ? $v : [];
    }
}
