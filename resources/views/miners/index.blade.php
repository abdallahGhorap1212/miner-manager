@extends('layouts.app', ['title' => 'Your miners'])

@section('content')
    <div class="page-head">
        <div>
            <h1>Your miners</h1>
            <p class="lede">Each card is a rig you own. Open one to move it to another stratum pool. That change is written down and cannot be edited later.</p>
        </div>
        <a class="button" href="{{ route('miners.create') }}">Add a miner</a>
    </div>

    <section class="stats" aria-label="Fleet summary">
        <div class="stat"><b>{{ $fleet->rigCount }}</b><span>Rigs in the yard</span></div>
        <div class="stat"><b>{{ $fleet->poolCount }}</b><span>Pools in use</span></div>
        <div class="stat"><b>{{ $fleet->changeCount }}</b><span>Pool changes on record</span></div>
    </section>

    @if ($fleet->miners->isEmpty())
        <div class="empty">
            <h2>The yard is empty</h2>
            <p>Add the first rig with its address, worker, and a stratum+tcp or stratum+ssl pool.</p>
            <a class="button" href="{{ route('miners.create') }}">Add a miner</a>
        </div>
    @else
        <div class="rig-list">
            @foreach ($fleet->miners as $miner)
                <a class="rig" href="{{ route('miners.show', $miner->id) }}">
                    <div>
                        <h2>{{ $miner->name }}</h2>
                        <span class="chip">{{ $miner->workerName }}</span>
                    </div>
                    <dl class="meta">
                        <div><dt>Address</dt><dd>{{ $miner->ipAddress }}</dd></div>
                        <div><dt>Pool</dt><dd>{{ $miner->poolUrl }}</dd></div>
                    </dl>
                </a>
            @endforeach
        </div>
    @endif
@endsection
