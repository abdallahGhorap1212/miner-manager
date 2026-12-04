@extends('layouts.app', ['title' => 'Add a miner'])

@section('content')
    <div class="page-head">
        <div>
            <h1>Add a miner</h1>
            <p class="lede">A rig needs a name people recognise, the address it answers on, a stratum pool, and a worker name the pool already knows.</p>
        </div>
    </div>

    <form class="panel" method="POST" action="{{ route('miners.store') }}">
        @csrf
        <div class="form-grid">
            <div>
                <label for="name">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="100" autofocus>
            </div>
            <div>
                <label for="ip_address">IP address</label>
                <input id="ip_address" type="text" name="ip_address" value="{{ old('ip_address') }}" required placeholder="192.168.1.20" autocomplete="off">
            </div>
            <div class="wide">
                <label for="pool_url">Pool URL</label>
                <input id="pool_url" type="text" name="pool_url" value="{{ old('pool_url') }}" required maxlength="255" placeholder="stratum+tcp://pool.example.com:3333" spellcheck="false">
                <p class="hint">Only stratum+tcp:// or stratum+ssl://, with a host and a port. The worker stays a separate field.</p>
            </div>
            <div class="wide">
                <label for="worker_name">Worker name</label>
                <input id="worker_name" type="text" name="worker_name" value="{{ old('worker_name') }}" required maxlength="100" pattern="[A-Za-z0-9._-]+" autocomplete="off">
                <p class="hint">Letters, numbers, dots, underscores, and hyphens.</p>
            </div>
        </div>
        <div class="actions">
            <button class="primary" type="submit">Save miner</button>
            <a class="quiet" href="{{ route('miners.index') }}">Back to the yard</a>
        </div>
    </form>
@endsection
