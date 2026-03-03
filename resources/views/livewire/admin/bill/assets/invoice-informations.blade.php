{{--
    Fix: Remplacement de wire:model.defer="selected" par Alpine.js
    - :checked vérifie si l'ID est dans le tableau selected (Alpine)
    - @change appelle toggleOne() pour ajouter/retirer l'ID du tableau
    - Aucun aller-retour serveur : tout est géré côté client
--}}

<td class="text-center">
    @if(!$disabled)
        <label for="checkbok{{ $row->id }}" class="block cursor-pointer p-2 mb-0">
            <input type="checkbox"
                   id="checkbok{{ $row->id }}"
                   class="cursor-pointer invoice-checkbox"
                   :checked="selected.includes({{ $row->id }})"
                   @change="toggleOne({{ $row->id }}, $event.target.checked)"
                   wire:key="chk-{{ $row->id }}">
        </label>
    @endif
</td>
<td>{!! $this->getPaymentIcon($method) !!}</td>

<td>
    <a href="#"
       onclick="toggleInvoiceDetails({{ $row->id }}); return false;"
       class="text-primary font-weight-bold">
        {{ $row->label ?? $row->number }}
    </a>
</td>

<td >{{ $client['billing_id'] ?? '' }}</td>

<td class="text-nowrap">
    <a href="{{route('admin.clients.show', \App\Client::where('billing_id', $client['billing_id'])->first('id'))}}" target="_blank">
        {{ $name }}
    </a>
    @if($row->client_parent)
        <br><div class="small text-muted">Filiale de : {{$row->client_parent}}</div>
    @endif
</td>

<td>
    @if(is_numeric($row->amount))
        {{ number_format((float)$row->amount, 2, ',', ' ') }}
    @endif
</td>

<td>
    @if(is_numeric($row->amount_tax))
        {{ number_format((float)$row->amount_tax, 2, ',', ' ') }}
    @endif
</td>

<td class="text-center" wire:key="paid-{{ $row->id }}">
    @php
        $paidState = $row->payment['paid'] ?? null; // true/false/'waiting'
        $isWaiting = ($paidState === 'waiting');
        $canToggle = !$isWaiting && $row->locked && $row->status >= \App\Enums\InvoiceStatusEnum::PENDING->value; // même garde que le back
        $isPaid    = (bool) $row->paid;
    @endphp

    @if($isWaiting)
        <span class="badge badge-light bg-primary text-white font-weight-bold"
              title="En attente de fichier XML / moyen de paiement">
                                En attente XML
                            </span>
    @else
        <button
            class="badge {{ $isPaid ? 'badge-light bg-success text-white' : 'badge-light' }} font-weight-bold"
            style="border:none; cursor: {{ $canToggle ? 'pointer' : 'not-allowed' }};"
            @if(!$canToggle) disabled @endif
            wire:loading.attr="disabled"
            wire:click="togglePaid({{ $row->id }})"
            title="{{ $canToggle ? 'Basculer payé / non payé' : 'Action indisponible' }}"
        >
            {{ $isPaid ? 'Payé' : 'Non payé' }}
            <span class="spinner-border spinner-border-sm ml-1" style="font-size: 5px; width: 15px; height: 15px;"
                  wire:loading
                  wire:target="togglePaid({{ $row->id }})"
                  role="status" aria-hidden="true"></span>
        </button>


    @endif
</td>

<td>{{ $lastDate }}</td>

<td>{{count($debits)}}</td>

<td>{{ $lastPath }}</td>

<td class="text-center" wire:key="lock-{{ $row->id }}">
    <button
        class="btn btn-link p-0"
        title="{{ $row->locked ? 'Déverrouiller' : 'Verrouiller' }}"
        wire:loading.attr="disabled"
        wire:click="toggleLock({{ $row->id }})">
        @if($row->locked)
            <i class="fas fa-lock text-success"></i>
        @else
            <i class="fas fa-lock-open text-warning"></i>
        @endif
    </button>
</td>

<td class="text-center">
    @if($row->document_id)
        <a href="{{route('secure-storage',$row->document_id)}}" target="_blank" class="text-primary ml-2"><i class="fas fa-file-pdf"></i></a>
    @endif
</td>
<td>
    <div class="d-flex justify-content-center align-items-center">
        @if($row->isFinalized())<span title="facture valide" class="text-success"><i class="fas fa-check"></i></span>@endif
    </div>
</td>
