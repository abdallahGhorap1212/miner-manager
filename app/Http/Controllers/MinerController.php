<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMinerRequest;
use App\Http\Requests\UpdateMinerPoolRequest;
use App\Services\MinerService;
use App\Services\PoolChangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MinerController extends Controller
{
    public function __construct(
        private MinerService $miners,
        private PoolChangeService $poolChanges,
    ) {}

    public function index(Request $request): View
    {
        return view('miners.index', [
            'fleet' => $this->miners->fleetFor((int) $request->user()->id),
        ]);
    }

    public function create(): View
    {
        return view('miners.create');
    }

    public function store(StoreMinerRequest $request): RedirectResponse
    {
        $miner = $this->miners->create((int) $request->user()->id, $request->toData());

        return redirect()->route('miners.show', $miner->id)->with('status', 'Miner added.');
    }

    public function show(Request $request, int $miner): View
    {
        $details = $this->miners->details((int) $request->user()->id, $miner);

        Gate::authorize('view', $details->miner);

        return view('miners.show', [
            'miner' => $details->miner,
            'poolChanges' => $details->changes,
        ]);
    }

    /**
     * The form request loads the miner through the repository before this runs.
     * The route is rate-limited with the "pool-updates" limiter.
     */
    public function updatePool(UpdateMinerPoolRequest $request, int $miner): RedirectResponse
    {
        $changed = $this->poolChanges->change(
            (int) $request->user()->id,
            $miner,
            $request->toData(),
            $request->ip(),
        );

        return redirect()
            ->route('miners.show', $miner)
            ->with('status', $changed ? 'Pool URL updated.' : 'The pool URL is unchanged.');
    }
}
