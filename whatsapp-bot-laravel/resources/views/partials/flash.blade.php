@if (session('success'))
    <div class="alert alert-success" role="status">
        <i class="ph ph-check-circle"></i>
        <div>{{ session('success') }}</div>
    </div>
@endif
@if (session('error'))
    <div class="alert alert-error" role="alert">
        <i class="ph ph-warning-circle"></i>
        <div>{{ session('error') }}</div>
    </div>
@endif
