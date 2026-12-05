@extends('layouts.admin')

@section('title', 'Media Storage Vault (RustFS + R2)')

@section('breadcrumb')
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></div>
        <div class="breadcrumb-item"><a href="{{ route('admin.settings.index') }}">Settings</a></div>
        <div class="breadcrumb-item active">Media Storage Vault</div>
    </div>
@endsection

@section('main-content')
    {{-- Live Infrastructure Status Cards --}}
    <div class="row mb-3">
        <div class="col-md-3">
            <div class="card card-statistic-1 mb-3">
                <div class="card-icon {{ $health['rustfs']['ok'] ? 'bg-success' : 'bg-warning' }}">
                    <i class="fas fa-server"></i>
                </div>
                <div class="card-wrap">
                    <div class="card-header"><h4>RustFS S3 Vault</h4></div>
                    <div class="card-body" style="font-size: 16px;">
                        <span id="health-rustfs-badge" class="badge {{ $health['rustfs']['ok'] ? 'badge-success' : 'badge-warning' }}">
                            {{ $health['rustfs']['ok'] ? 'Connected' : 'Local Fallback' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-statistic-1 mb-3">
                <div class="card-icon {{ $health['worker']['ok'] ? 'bg-primary' : 'bg-secondary' }}">
                    <i class="fas fa-film"></i>
                </div>
                <div class="card-wrap">
                    <div class="card-header"><h4>FFmpeg HLS Worker</h4></div>
                    <div class="card-body" style="font-size: 16px;">
                        <span id="health-worker-badge" class="badge {{ $health['worker']['ok'] ? 'badge-success' : 'badge-secondary' }}">
                            {{ $health['worker']['ok'] ? 'Online (AES-128)' : 'Offline' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-statistic-1 mb-3">
                <div class="card-icon {{ $health['r2']['ok'] ? 'bg-info' : 'bg-light' }}">
                    <i class="fas fa-cloud {{ $health['r2']['ok'] ? 'text-white' : 'text-muted' }}"></i>
                </div>
                <div class="card-wrap">
                    <div class="card-header"><h4>Cloudflare R2 Edge</h4></div>
                    <div class="card-body" style="font-size: 16px;">
                        <span id="health-r2-badge" class="badge {{ $health['r2']['ok'] ? 'badge-info' : ($health['r2']['enabled'] ? 'badge-danger' : 'badge-light') }}">
                            {{ $health['r2']['ok'] ? 'Mirroring Active' : ($health['r2']['enabled'] ? 'Check Keys' : 'Optional / Off') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-statistic-1 mb-3">
                <div class="card-icon bg-dark">
                    <i class="fas fa-photo-video"></i>
                </div>
                <div class="card-wrap">
                    <div class="card-header"><h4>Hosted Media Assets</h4></div>
                    <div class="card-body" style="font-size: 16px;">
                        {{ number_format($health['stats']['total_assets']) }}
                        <small class="text-muted d-block" style="font-size: 11px;">
                            {{ $health['stats']['videos'] }} videos ({{ $health['stats']['hls_ready'] }} HLS) &bull; {{ $health['stats']['documents'] }} docs
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                    <div>
                        <h4 class="mb-0"><i class="fas fa-hdd mr-2"></i> Sovereign Media Storage Vault (RustFS + FFmpeg HLS + Cloudflare R2)</h4>
                        <small class="text-muted">Instructors &amp; Course Builders never see these internals — all uploads automatically route through this engine behind the scenes.</small>
                    </div>
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <button type="button" id="btn-test-media-connection" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-plug mr-1"></i> Test Connection
                        </button>
                        @if (!empty($config['rustfs']['console_url']))
                            <a href="{{ $config['rustfs']['console_url'] }}" target="_blank" rel="noopener" class="btn btn-outline-dark btn-sm">
                                <i class="fas fa-external-link-alt mr-1"></i> Open RustFS Console
                            </a>
                        @endif
                        <form action="{{ route('admin.settings.media.sync-r2') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-info btn-sm" {{ empty($config['r2']['enabled']) ? 'disabled' : '' }}>
                                <i class="fas fa-sync mr-1"></i> Sync to R2
                            </button>
                        </form>
                        <a href="{{ route('admin.settings.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>
                </div>

                <div id="media-test-result" class="mx-4 mt-3 d-none"></div>

                <form action="{{ route('admin.settings.media.update') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        {{-- Storage Strategy --}}
                        <div class="form-row mb-4">
                            <div class="form-group col-md-5">
                                <label class="font-weight-bold">Storage Engine Mode</label>
                                <select name="media_storage_driver" class="form-control">
                                    <option value="auto" {{ ($config['driver'] ?? 'auto') === 'auto' ? 'selected' : '' }}>Auto (RustFS + R2 when online, private Local fallback)</option>
                                    <option value="rustfs" {{ ($config['driver'] ?? '') === 'rustfs' ? 'selected' : '' }}>Self-Hosted RustFS Only</option>
                                    <option value="rustfs_r2" {{ ($config['driver'] ?? '') === 'rustfs_r2' ? 'selected' : '' }}>RustFS Primary + Cloudflare R2 Edge Mirror</option>
                                    <option value="local" {{ ($config['driver'] ?? '') === 'local' ? 'selected' : '' }}>Private Local Disk Vault Only</option>
                                </select>
                            </div>
                            <div class="form-group col-md-7 d-flex align-items-end">
                                <div class="alert alert-light border mb-0 w-100 py-2 px-3 small">
                                    <strong>Active Buckets:</strong>
                                    @if (!empty($health['rustfs']['buckets']))
                                        <span class="text-success">{{ implode(', ', $health['rustfs']['buckets']) }}</span>
                                    @else
                                        <span class="text-muted">Private local vault (`storage/app/private/media-vault`)</span>
                                    @endif
                                    &bull; <strong>MCP Ops:</strong>
                                    <span class="badge {{ $health['mcp']['ok'] ? 'badge-success' : 'badge-light' }}">{{ $health['mcp']['ok'] ? 'Online' : 'Standby' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            {{-- RustFS Primary Object Storage --}}
                            <div class="col-md-6">
                                <div class="card border">
                                    <div class="card-header bg-light">
                                        <h4 class="mb-0"><i class="fas fa-database text-primary mr-1"></i> Self-Hosted RustFS (Apache-2.0 S3)</h4>
                                    </div>
                                    <div class="card-body">
                                        <div class="form-group">
                                            <label>Internal S3 API Endpoint</label>
                                            <input type="url" name="rustfs_endpoint" class="form-control" value="{{ old('rustfs_endpoint', $config['rustfs']['endpoint']) }}" placeholder="http://127.0.0.1:9100">
                                        </div>
                                        <div class="form-row">
                                            <div class="form-group col-md-6">
                                                <label>RustFS Console URL</label>
                                                <input type="url" name="rustfs_console_url" class="form-control" value="{{ old('rustfs_console_url', $config['rustfs']['console_url']) }}" placeholder="http://127.0.0.1:9101">
                                            </div>
                                            <div class="form-group col-md-6">
                                                <label>RustFS MCP Server URL</label>
                                                <input type="url" name="rustfs_mcp_url" class="form-control" value="{{ old('rustfs_mcp_url', $config['rustfs']['mcp_url']) }}" placeholder="http://127.0.0.1:9102">
                                            </div>
                                        </div>
                                        <div class="form-row">
                                            <div class="form-group col-md-6">
                                                <label>Access Key</label>
                                                <input type="text" name="rustfs_access_key" class="form-control" value="{{ old('rustfs_access_key', $config['rustfs']['access_key']) }}">
                                            </div>
                                            <div class="form-group col-md-6">
                                                <label>Secret Key <small class="text-muted">(leave blank to keep)</small></label>
                                                <input type="password" name="rustfs_secret_key" class="form-control" placeholder="••••••••••••">
                                            </div>
                                        </div>
                                        <div class="form-row mb-0">
                                            <div class="form-group col-md-4 mb-0">
                                                <label>Raw Bucket</label>
                                                <input type="text" name="rustfs_bucket_raw" class="form-control" value="{{ old('rustfs_bucket_raw', $config['rustfs']['bucket_raw']) }}">
                                            </div>
                                            <div class="form-group col-md-4 mb-0">
                                                <label>HLS Bucket</label>
                                                <input type="text" name="rustfs_bucket_hls" class="form-control" value="{{ old('rustfs_bucket_hls', $config['rustfs']['bucket_hls']) }}">
                                            </div>
                                            <div class="form-group col-md-4 mb-0">
                                                <label>Docs Bucket</label>
                                                <input type="text" name="rustfs_bucket_docs" class="form-control" value="{{ old('rustfs_bucket_docs', $config['rustfs']['bucket_docs']) }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- FFmpeg HLS Worker & Cloudflare R2 --}}
                            <div class="col-md-6">
                                <div class="card border mb-3">
                                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                        <h4 class="mb-0"><i class="fas fa-film text-warning mr-1"></i> FFmpeg Adaptive HLS Worker</h4>
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="media_worker_enabled" name="media_worker_enabled" value="1" {{ old('media_worker_enabled', $config['worker']['enabled']) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="media_worker_enabled">Enabled</label>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="form-group">
                                            <label>Worker HTTP Endpoint</label>
                                            <input type="url" name="media_worker_url" class="form-control" value="{{ old('media_worker_url', $config['worker']['url']) }}" placeholder="http://127.0.0.1:9105">
                                        </div>
                                        <div class="form-row mb-0">
                                            <div class="form-group col-md-6 mb-0">
                                                <label>Webhook Secret <small class="text-muted">(leave blank to keep)</small></label>
                                                <input type="password" name="media_webhook_secret" class="form-control" placeholder="••••••••••••">
                                            </div>
                                            <div class="form-group col-md-6 mb-0">
                                                <label>Laravel Callback URL</label>
                                                <input type="url" name="media_webhook_url" class="form-control" value="{{ old('media_webhook_url', $config['worker']['webhook_url']) }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="card border mb-0">
                                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                        <h4 class="mb-0"><i class="fas fa-cloud text-info mr-1"></i> Cloudflare R2 Edge Mirror (Zero Egress)</h4>
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="r2_enabled" name="r2_enabled" value="1" {{ old('r2_enabled', $config['r2']['enabled']) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="r2_enabled">Enabled</label>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="form-row">
                                            <div class="form-group col-md-6">
                                                <label>R2 S3 Endpoint</label>
                                                <input type="url" name="r2_endpoint" class="form-control" value="{{ old('r2_endpoint', $config['r2']['endpoint']) }}" placeholder="https://<account>.r2.cloudflarestorage.com">
                                            </div>
                                            <div class="form-group col-md-6">
                                                <label>R2 Bucket Name</label>
                                                <input type="text" name="r2_bucket_hls" class="form-control" value="{{ old('r2_bucket_hls', $config['r2']['bucket_hls']) }}" placeholder="maarifa23">
                                            </div>
                                        </div>
                                        <div class="form-row">
                                            <div class="form-group col-md-6">
                                                <label>R2 Edge Custom Domain / Public URL <small class="text-muted">(0-latency CDN)</small></label>
                                                <input type="url" name="r2_public_domain" class="form-control" value="{{ old('r2_public_domain', $config['r2']['public_domain']) }}" placeholder="https://cdn.maarifa23.com">
                                            </div>
                                            <div class="form-group col-md-6">
                                                <label>Basin Iceberg Catalog URI <small class="text-muted">(optional)</small></label>
                                                <input type="url" name="r2_catalog_uri" class="form-control" value="{{ old('r2_catalog_uri', $config['r2']['catalog_uri'] ?? '') }}" placeholder="https://catalog.cloudflarestorage.com/<account>/<bucket>">
                                            </div>
                                        </div>
                                        <div class="form-row mb-0">
                                            <div class="form-group col-md-6 mb-0">
                                                <label>R2 Access Key ID</label>
                                                <input type="text" name="r2_access_key" class="form-control" value="{{ old('r2_access_key', $config['r2']['access_key']) }}">
                                            </div>
                                            <div class="form-group col-md-6 mb-0">
                                                <label>R2 Secret Access Key <small class="text-muted">(leave blank to keep)</small></label>
                                                <input type="password" name="r2_secret_key" class="form-control" placeholder="••••••••••••">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer bg-whitesmoke text-right">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fas fa-save mr-1"></i> Save Media Vault Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.getElementById('btn-test-media-connection')?.addEventListener('click', async function() {
    const btn = this;
    const box = document.getElementById('media-test-result');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Testing...';
    try {
        const res = await fetch('{{ route('admin.settings.media.test') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        });
        const data = await res.json();
        const h = data.health || {};
        box.className = 'mx-4 mt-3 alert ' + (h.rustfs?.ok ? 'alert-success' : 'alert-warning');
        box.innerHTML = '<strong>Connection Diagnostic:</strong> '
            + 'RustFS: <b>' + (h.rustfs?.ok ? 'Online (' + (h.rustfs.buckets || []).join(', ') + ')' : ('Offline — ' + (h.rustfs?.error || 'Local fallback active'))) + '</b> | '
            + 'FFmpeg Worker: <b>' + (h.worker?.ok ? 'Online' : 'Offline') + '</b> | '
            + 'Cloudflare R2: <b>' + (h.r2?.ok ? 'Connected' : (h.r2?.enabled ? 'Error' : 'Disabled')) + '</b>';
        box.classList.remove('d-none');
    } catch (e) {
        box.className = 'mx-4 mt-3 alert alert-danger';
        box.textContent = 'Connection check failed: ' + e.message;
        box.classList.remove('d-none');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-plug mr-1"></i> Test Connection';
    }
});
</script>
@endpush

