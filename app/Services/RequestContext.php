<?php
namespace App\Services;

class RequestContext
{
    protected array $data = [];

    public function set(string $key, $value)
    {
        $this->data[$key] = $value;
    }

    public function get(string $key)
    {
        return $this->data[$key] ?? null;
    }
}
?>