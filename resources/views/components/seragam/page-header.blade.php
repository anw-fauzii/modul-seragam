@props([
    'title',
    'subtitle' => '',
    'icon' => 'pe-7s-box2',
    'backRoute' => null,
    'createRoute' => null,
    'createPolicyModel' => null,
    'createLabel' => 'TAMBAH BARU',
])

<div class="app-page-title">
    <div class="page-title-wrapper">
        <div class="page-title-heading">
            <div class="page-title-icon text-white shadow-sm"
                style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 12px;">
                <i class="{{ $icon }}" style="color: white;"></i>
            </div>
            <div>
                {{ $title }}
                @if ($subtitle !== '')
                    <div class="page-title-subheading">
                        {{ $subtitle }}
                    </div>
                @endif
            </div>
        </div>

        <div class="page-title-actions flex-wrap">
            @isset($actions)
                {{ $actions }}
            @endisset

            {{ $slot }}

            @if ($createRoute && (!$createPolicyModel || auth()->user()?->can('create', $createPolicyModel)))
                <a href="{{ $createRoute }}" class="btn text-white shadow-sm"
                    style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 8px;">
                    <i class="fa fa-plus-circle mr-1"></i> {{ $createLabel }}
                </a>
            @endif

            @if ($backRoute)
                <a href="{{ $backRoute }}" class="btn text-white shadow-sm"
                    style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 8px;">
                    <i class="fa fa-reply mr-1"></i> Kembali
                </a>
            @endif
        </div>
    </div>
</div>

