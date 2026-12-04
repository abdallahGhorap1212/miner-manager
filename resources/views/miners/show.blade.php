@extends('layouts.app', ['title' => $miner->name])

@section('content')
    <div class="page-head">
        <div>
            <p class="hint">Rig</p>
            <h1>{{ $miner->name }}</h1>
        </div>
        <a class="quiet" href="{{ route('miners.index') }}">All miners</a>
    </div>

    <section class="panel">
        <div class="identity">
            <div><span>IP address</span><strong>{{ $miner->ipAddress }}</strong></div>
            <div><span>Worker</span><strong>{{ $miner->workerName }}</strong></div>
            <div class="wide"><span>Pool</span><code>{{ $miner->poolUrl }}</code></div>
        </div>
    </section>

    <section class="panel">
        <h2>Move this rig</h2>
        <p class="hint">This updates the pool only. The worker name stays as it is. Changes are limited to 10 per minute and written to the audit log.</p>
        <form method="POST" action="{{ route('miners.pool.update', $miner->id) }}">
            @csrf
            @method('PATCH')
            <label for="pool_url">New pool URL</label>
            <input id="pool_url" type="text" name="pool_url" value="{{ old('pool_url', $miner->poolUrl) }}" required maxlength="255" spellcheck="false">
            <button class="primary" type="submit">Update pool</button>
        </form>
    </section>

    <section class="panel">
        <h2>Pool changes</h2>
        @if ($poolChanges->isEmpty())
            <p class="hint">No pool changes yet. The first move will show up here with the old pool, the new pool, and the address it came from.</p>
        @else
            <ol class="timeline">
                @foreach ($poolChanges as $change)
                    <li>
                        <span class="dot" aria-hidden="true"></span>
                        <div>
                            <strong>{{ $change->actorName }}</strong>
                            <small> moved the pool · {{ $change->changedAtLabel() }} · {{ $change->ipAddress }}</small>
                            <div class="swap"><span>From</span><code>{{ $change->oldPoolUrl }}</code></div>
                            <div class="swap"><span>To</span><code>{{ $change->newPoolUrl }}</code></div>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
@endsection
