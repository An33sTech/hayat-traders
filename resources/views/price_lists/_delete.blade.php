<form method="POST" action="{{ route('price-lists.destroy', $priceList) }}"
    data-confirm-title="Delete Price List" data-confirm-action="Delete Price List"
    data-confirm="Delete the {{ $priceList->company->name }} price list for {{ $priceList->period_month->format('F Y') }}, version {{ $priceList->version }}? This removes it from Price Lists and disables its print link.">
    @csrf
    @method('DELETE')
    @include('components.financial-operation-key')
    <button type="submit" class="{{ ($dropdown ?? false) ? 'dropdown-item text-danger' : 'btn btn-outline-danger' }}">
        <i class="bi bi-trash me-1" aria-hidden="true"></i>Delete Price List
    </button>
</form>
