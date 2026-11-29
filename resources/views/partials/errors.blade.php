@if ($errors->any())
    <div class="alert-error" role="alert">
        <p class="font-semibold">Please check the following:</p>
        <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
@if (session('rejected'))
    <div class="alert-warn" role="status">
        <p class="font-semibold">Some AI text was rejected because your approved facts do not support it. Safe wording was kept instead.</p>
        <ul class="mt-1 list-disc pl-5">@foreach (session('rejected') as $reason)<li>{{ $reason }}</li>@endforeach</ul>
    </div>
@endif
