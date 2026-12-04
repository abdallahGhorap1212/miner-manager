<?php

namespace App\Http\Requests;

use App\Data\CreateMinerData;
use App\Rules\StratumUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMinerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'ip_address' => ['required', 'ip'],
            'pool_url' => ['required', 'string', 'max:255', new StratumUrl],
            'worker_name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
        ];
    }

    public function toData(): CreateMinerData
    {
        /** @var array{name: string, ip_address: string, pool_url: string, worker_name: string} $validated */
        $validated = $this->validated();

        return CreateMinerData::fromValidated($validated);
    }
}
