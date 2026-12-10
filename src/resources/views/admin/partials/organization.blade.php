{{-- Organizacja, której katalog pokazuje panel (Contracts\CurrentOrganization polygonu): nazwa bieżącej i — gdy konto ma
kilka kontekstów albo żadnego bieżącego — przełączenie w tej sesji (trasa polygonu AccountRoutes::ORGANIZATION_SWITCH).
Konto bez organizacji dostaje komunikat zamiast danych. --}}
@inject('currentOrganization', \Simplysmart\Polygon\Contracts\CurrentOrganization::class)
@php($zoneDefinition = app(\Simplysmart\Polygon\Contracts\CurrentZone::class)->get())
@php($contexts = $currentOrganization->contexts())
@php($organization = $currentOrganization->visible())
<div class="pg-panel__section pg-panel__entry-meta" aria-label="{{ text('shop::admin.organization.label') }}">
    @if ($organization !== null)
        <span class="pg-badge pg-badge--info"><x-polygon::icon name="building" />{{ text('shop::admin.organization.label') }}: {{ $organization->contextName() }}</span>
    @endif
    @if ($contexts === [])
        <span class="pg-panel__muted">{{ text('shop::admin.organization.none') }}</span>
    @elseif (count($contexts) > 1 || $organization === null)
        @foreach ($contexts as $context)
            @if (! $context->current)
                <form method="POST" action="{{ route($zoneDefinition->routeName(\Simplysmart\Polygon\Http\AccountRoutes::ORGANIZATION_SWITCH)) }}">
                    @csrf
                    <input type="hidden" name="{{ \Simplysmart\Polygon\Http\Controllers\Account\OrganizationField::NAME }}" value="{{ $context->organization->token }}">
                    @if ($context->role !== null)
                        <input type="hidden" name="{{ \Simplysmart\Polygon\Http\Controllers\Account\OrganizationField::ROLE }}" value="{{ $context->role }}">
                    @endif
                    <button class="pg-button pg-button--text" type="submit">{{ text('shop::admin.organization.switch') }}: {{ $context->label($zoneDefinition) }}</button>
                </form>
            @endif
        @endforeach
    @endif
</div>
