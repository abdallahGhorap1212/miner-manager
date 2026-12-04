<?php

namespace App\Http\Requests;

use App\Contracts\Repositories\MinerRepository;
use App\Data\MinerData;
use App\Data\UpdatePoolUrlData;
use App\Rules\StratumUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMinerPoolRequest extends FormRequest
{
    private MinerData $minerData;

    /**
     * The repository loads the owner's miner first. The policy then sees that DTO.
     */
    public function authorize(MinerRepository $miners): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $this->minerData = $miners->findOwned((int) $user->id, (int) $this->route('miner'));

        return $user->can('update', $this->minerData);
    }

    /**
     * Only the pool URL can be changed through this endpoint.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'pool_url' => ['required', 'string', 'max:255', new StratumUrl],
        ];
    }

    public function miner(): MinerData
    {
        return $this->minerData;
    }

    public function toData(): UpdatePoolUrlData
    {
        /** @var array{pool_url: string} $validated */
        $validated = $this->validated();

        return UpdatePoolUrlData::fromValidated($validated);
    }
}
