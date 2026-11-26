<div class="page-title-container">
    <div class="row">
        <div class="col-12 col-sm-7">
            <h1 class="mb-0 pb-0 display-4" id="title">{{ $title }}</h1>
            @isset($sub)
                <div class="text-muted mt-1">{{ $sub }}</div>
            @endisset
        </div>
        @isset($action)
            <div class="col-12 col-sm-5 d-flex align-items-start justify-content-end gap-2 mt-2 mt-sm-0">
                {!! $action !!}
            </div>
        @endisset
    </div>
</div>
@include('layouts.partials.flash')
