{{--
    Fix: Remplacement de wire:model.defer="selectAll" + jQuery
    par Alpine.js + @entangle('selected').defer

    - selectAll est géré uniquement côté client (Alpine)
    - selected est synchronisé avec Livewire en mode .defer (pas d'aller-retour serveur)
    - Quand on coche "tout sélectionner", on remplit le tableau selected avec tous les IDs
    - Quand on décoche un élément, on le retire du tableau selected
    - Le serveur ne reçoit que le tableau selected (plus de propriété selectAll)
--}}

@php
    // IDs des factures sélectionnables (exclut les factures payées avec document)
    $selectableIds = $invoices->filter(function($row) {
        return !($row->paid === true && $row->document_id);
    })->pluck('id')->values()->toArray();
@endphp

<div
    x-data="{
        selected: @entangle('selected').defer,
        selectAll: false,
        selectableIds: @js($selectableIds),
        toggleAll() {
            if (this.selectAll) {
                this.selected = [...this.selectableIds];
            } else {
                this.selected = [];
            }
        },
        toggleOne(id, checked) {
            if (checked) {
                this.selected = [...this.selected, id];
            } else {
                this.selected = this.selected.filter(i => i !== id);
            }
            this.selectAll = this.selectableIds.length > 0
                && this.selectableIds.every(i => this.selected.includes(i));
        }
    }"
    x-init="selectAll = selectableIds.length > 0 && selectableIds.every(i => selected.includes(i))"
>
    <div class="bg-light p-2">
        <h4 class="text-center text-muted text-uppercase mb-0">
            Facturation pour <b>{{ $filteredDateBill }}</b>
            <br>
            <span class="fs--1 text-uppercase">filtrage <b>{{\App\Client::TYPE_SELECT[$clientType]}}</b> | total : {{$stat_filtered['count']}} |
                        {{$stat_filtered['paid_count']}} payée(s) |
                        {{$stat_filtered['waiting_count']}} en attente(s) |
                        {{$stat_filtered['blocked_count']}} bloquée(s) |
                        {{$stat_filtered['draft_count']}} brouillon(s)</span>
        </h4>
    </div>
    <div class="d-flex justify-content-center p-2">
        @can('bill_create')
            <button type="button"
                class="btn btn-xs btn-primary mr-1"
                wire:click="calculate"
                @disabled($isCalculating)>
                <span wire:loading wire:target="calculate, recalculateInvoice" class="spinner-border spinner-border-sm mr-2" style="width: 10px; height: 10px"></span>
                <span wire:loading.remove wire:target="calculate, recalculateInvoice">
                    <i class="fas fa-cogs mr-2"></i>Calculer
                </span>
                <span wire:loading wire:target="calculate, recalculateInvoice">Calcul en cours...</span>
            </button>
        @endcan
        @can('bill_finalize')
            <button
                type="button"
                class="btn btn-xs btn-danger"
                wire:click="finalizeSelected"
                wire:loading.attr="disabled"
                wire:target="finalizeSelected"
                @disabled($isCalculating)
                title="{{ empty($selected) ? 'Sélectionnez des factures à finaliser' : 'Finaliser les factures sélectionnées' }}">
                    <span wire:loading wire:target="finalizeSelected" class="spinner-border spinner-border-sm mr-2" style="width: 10px; height: 10px"></span>
                    <span wire:loading.remove wire:target="finalizeSelected">
                        <i class="fas fa-file-invoice mr-2"></i>Finaliser
                    </span>
                    <span wire:loading wire:target="finalizeSelected">Finalisation...</span>
            </button>
        @endcan

        @can('bill_create_sepa')
            <span class="mx-2">|</span>
            <button
                wire:click="generateSepaForSelected"
                wire:loading.attr="disabled"
                @disabled($isCalculating)
                class="btn btn-info btn-xs">
                <span wire:loading.remove wire:target="generateSepaForSelected">
                    <i class="fas fa-file-invoice mr-2"></i>Générer SEPA
                </span>
                <span wire:loading wire:target="generateSepaForSelected">
                    <i class="fas fa-spinner fa-spin"></i>Génération en cours...
                </span>
            </button>
        @endcan
        @if($invoices->where('status', '>=', 300)->whereNull('document_id')->count())
            <button
                class="btn btn-xs btn-warning ml-2"
                wire:click="sendBackEmail"
                wire:loading.attr="disabled"
                wire:target="sendBackEmail"
                @disabled($isCalculating)
                type="button">
                <span wire:loading wire:target="sendBackEmail" class="spinner-border spinner-border-sm mr-1"></span>
                <span wire:loading.remove wire:target="sendBackEmail">Création facture PDF</span>
                <span wire:loading wire:target="sendBackEmail">Création en cours...</span>
            </button>
        @else
            <button
                class="btn btn-xs btn-light ml-2 disabled"
                type="button" disabled title="Toutes les factures sont valides">
                <span style="text-decoration-line: line-through;">Création facture PDF</span>
            </button>
        @endif
        <button
            class="btn btn-xs btn-outline-info ml-2"
            wire:click="exportPaidInvoicesXlsx"
            wire:loading.attr="disabled"
            @disabled($isCalculating)
            title="Exporter les factures payées en Excel">
        <span wire:loading.remove wire:target="exportPaidInvoicesXlsx">
            <i class="fas fa-file-excel mr-2"></i>Export
        </span>
            <span wire:loading wire:target="exportPaidInvoicesXlsx">
            <i class="fas fa-spinner fa-spin mr-2"></i>Génération...
        </span>
        </button>
    </div>
    @if($isCalculating)
        <div class="position-absolute w-100 h-100"
             style="top:0; left:0; background: rgba(255,255,255,0.5); z-index: 10;">
            <div class="d-flex h-100 justify-content-center align-items-center text-muted">
                <div class="bg-info p-4 text-white fs-1">
                    <span class="spinner-border mr-2"></span>
                    Facturation en cours...cela peut prendre quelques minutes...
                    <br>Merci de ne pas effectuer de filtrage
                </div>
            </div>
        </div>
    @endif
    <div class="position-relative">
        <div class="table-responsive" wire:loading.class="opacity-50" wire:target="page">
            <table class="table datatable table-bordered table-striped table-hover mb-0" id="invoicesTable">
                <thead>
                <tr>
                    <th style="width:40px; text-align:center">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox"
                                   class="custom-control-input"
                                   id="selectAllPage"
                                   x-model="selectAll"
                                   @change="toggleAll()"
                            >
                            <label class="custom-control-label" for="selectAllPage"></label>
                        </div>
                    </th>
                    <th>Type</th>
                    <th>{{ trans('global.billing.menu') }}</th>
                    <th>{{ trans('cruds.client.fields.billing_id') }}</th>
                    <th>{{ trans('cruds.client.fields.fullname') }}</th>
                    <th>{{ trans('global.amount') }} € HT</th>
                    <th>{{ trans('global.amount') }} € TTC</th>
                    <th>{{ trans('global.status') }}</th>
                    <th>{{ trans('global.payments.payment_date') }}</th>
                    <th>Tentative</th>
                    <th>XML</th>
                    <th><i class="fas fa-lock" title="Verrouillage"></i></th>
                    <th>PDF</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                @foreach($invoices as $row)
                    @php
                        $payment  = $row->payment ?? [];
                        $client   = $row->client ?? [];
                        $debits   = $payment['debits'] ?? [];
                        $lastDate = count($debits) ? ($debits[count($debits)-1]['date'] ?? null) : null;
                        $lastPath = count($debits) ? ($debits[count($debits)-1]['path'] ?? null) : null;
                        $method   = $payment['method'] ?? null;

                        $name     = $client['name'] ?? '';

                        $isWaiting = $row->isPaymentMethodWaiting();
                        $disabled  = ($row->paid === true && $row->document_id );
                    @endphp
                    <tr id="inv-row-{{ $row->id }}"
                        wire:key="inv-{{ $row->id }}"
                        class="{{ $isWaiting ? 'bg-danger' : '' }}"
                    >
                        @include('livewire.admin.bill.assets.invoice-informations')
                    </tr>

                    <tr id="inv-details-{{ $row->id }}" class="d-none">
                        @include('livewire.admin.bill.assets.invoice-details')
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            {{ $invoices->links() }}
        </div>
    </div>
</div>
