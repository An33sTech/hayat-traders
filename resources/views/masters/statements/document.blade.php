@if(filled($entry->vehicle_number))
    <strong>(Veh: {{ $entry->vehicle_number }})</strong>
@endif
@foreach($entry->invoice_items ?? [] as $item)
    <div>{{ $item->product_model_snapshot }} x {{ $item->quantity }}</div>
@endforeach
@if(filled($entry->purchase_description))
    <div>{{ $entry->purchase_description }}</div>
@endif
@if($entry->relationLoaded('statementScrap'))
    @php($scrap = $entry->statementScrap)
    <div>
        Scrap: {{ number_format($scrap->scrap_weight_kg ?? $scrap->weight_kg, 3) }} KG
        x Rs. {{ number_format($scrap->scrap_rate_per_kg ?? $scrap->rate_per_kg, 2) }}
        = Rs. {{ number_format($scrap->scrap_amount ?? $scrap->total_amount) }}
    </div>
@endif
