@extends('layouts.admin')

@section('title', 'AI Configuration')

@section('breadcrumb')
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></div>
        <div class="breadcrumb-item"><a href="{{ route('admin.settings.index') }}">Settings</a></div>
        <div class="breadcrumb-item active">AI Configuration</div>
    </div>
@endsection

@section('main-content')
    <div class="row">
        <div class="col-12 col-md-6 col-lg-6">
            <div class="card">
                <form action="{{ route('admin.settings.ai.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h4>Wolinet AI Configuration</h4>
                        @if($hasDbKey)
                            <span class="badge badge-success">Key Saved (Admin)</span>
                        @elseif($hasEnvKey)
                            <span class="badge badge-info">Using .env Key</span>
                        @else
                            <span class="badge badge-warning">Key Not Set</span>
                        @endif
                    </div>

                    <div class="card-body">
                        <div class="form-group">
                            <label for="wolinet_api_key">Wolinet API Key</label>
                            <input type="password" name="wolinet_api_key" id="wolinet_api_key" class="form-control"
                                value="" autocomplete="new-password"
                                placeholder="{{ $hasDbKey ? '•••••••••••••••• (saved — leave blank to keep)' : 'Enter your Wolinet API key' }}">
                            <small class="form-text text-muted">
                                Leave blank to keep the saved key unchanged, or configure <code>WOLINET_API_KEY</code> in <code>.env</code>.
                            </small>
                        </div>

                        <div class="form-group">
                            <label for="wolinet_base_url">Wolinet API Base URL</label>
                            <input type="url" name="wolinet_base_url" id="wolinet_base_url" class="form-control"
                                value="{{ old('wolinet_base_url', $settings['wolinet_base_url'] ?? $defaultBaseUrl) }}"
                                placeholder="https://lango.wolinet.com/v1">
                            <small class="form-text text-muted">
                                Default: <code>{{ $defaultBaseUrl }}</code>
                            </small>
                        </div>

                        <div class="form-group">
                            <label for="wolinet_model">Wolinet Model</label>
                            <select name="wolinet_model" id="wolinet_model" class="form-control select2">
                                @foreach($models as $key => $label)
                                    <option value="{{ $key }}"
                                        {{ old('wolinet_model', $settings['wolinet_model'] ?? $defaultModel) == $key ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">
                                Default: <code>{{ $defaultModel }}</code>
                            </small>
                        </div>
                    </div>

                    <div class="card-footer text-right">
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-12 col-md-6 col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h4>About Wolinet AI</h4>
                </div>
                <div class="card-body">
                    <p>
                        Wolinet AI powers Maarifazone's AI Study Assistant, AI Course Builder, and AI Studio using an
                        OpenAI-compatible REST &amp; SSE streaming API.
                    </p>
                    <p>
                        Review endpoints, models, and credentials in the
                        <a href="https://docs.wolinet.com/" target="_blank" rel="noopener noreferrer">Wolinet AI Documentation</a>.
                    </p>
                    <div class="alert alert-info mb-0">
                        <strong>Environment Config:</strong> You can also manage credentials via <code>WOLINET_API_KEY</code>,
                        <code>WOLINET_BASE_URL</code>, <code>WOLINET_MODEL</code>, and <code>WOLINET_TIMEOUT</code> in your server's <code>.env</code> file.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
