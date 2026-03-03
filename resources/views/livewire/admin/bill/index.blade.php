<div wire:init="load">
    <div class="card">
        <div class="card-header d-md-flex justify-content-between align-items-center">
            <div>
                {{ trans('global.list') }} de la facturation
                <a href="{{ route('admin.docs.manual', ['path' => 'invoices.html']) }}" target="_blank" class="ml-1">
                    <i class="fa fa-question-circle"></i>
                </a>
            </div>
            <a href="{{ route('admin.bill.xml.index') }}" class="btn btn-xs btn-outline-primary" target="_blank"><i class="fas fa-list mr-2"></i>Liste des fichiers SEPA <i class="fas fa-external-link-alt ml-2"></i></a>
        </div>
        <h6 class="p-2 text-muted">
            * Les factures (SEPA) en erreur ne seront pas intégrées dans la génération du fichier
        </h6>

        <div class="card-body position-relative" style="min-height: 220px;">
            @include('livewire.admin.bill.assets.analysis')
            @include('livewire.admin.bill.assets.filters-invoices')
            @include('livewire.admin.bill.assets.loader')
            @livewire(
            'components.progress-bar',
            ['initialBatchId' => $currentBatchId ?? null],
            key('progress-bar-'.$month.'-'.$year.'-'.$teamId.'-'.$status.'-'.$clientType.'-'.md5($search).'-'.$sepaPath)
            )
            <div class="position-relative mt-2">
                @if($ready)
                    <div
                        wire:loading.flex
                        class="position-absolute align-items-center justify-content-center"
                        style="inset: 0; background: rgba(255,255,255,0.7); z-index: 20;"
                    >
                        <div class="text-center">
                            <div class="spinner-border text-primary mb-2" role="status"></div>
                            <div class="small text-muted">Mise à jour des factures…</div>
                        </div>
                    </div>
                    @if($duplicatesCount)
                        <div class="bg-light p-2">
                            <div class="alert alert-warning mb-0">
                                Attention : {{ $duplicatesCount }} numéro(s) de facture en double détecté(s) sur la période filtrée. Contactez les développeurs en mettant une capture d'écran de l'alerte et de la date de facturation
                            </div>
                        </div>
                    @endif
                    <livewire:admin.bill.invoice-table
                        :month="$month"
                        :year="$year"
                        :team-id="$teamId"
                        :status="$status"
                        :tags="$tags"
                        :client-type="$clientType"
                        :search="$search"
                        :per-page="$perPage"
                        :sepa-path="$sepaPath"
                        :wire:key="'invoice-table-'.$month.'-'.$year.'-'.$teamId.'-'.$status.'-'.$clientType.'-'.md5($search).'-'.$perPage.'-'.md5($sepaPath)"
                    />
                @endif
            </div>
        </div>
    </div>
    @section('scripts')
        @parent
        <script>
            window.openInvoices = window.openInvoices || [];

            function setRowOpenState(id, open) {
                const row = document.getElementById('inv-row-' + id);
                const details = document.getElementById('inv-details-' + id);
                if (!row || !details) return;

                if (open) {
                    details.classList.remove('d-none');
                    row.classList.add('bg-info', 'text-white');
                    const link = row.children[2]?.querySelector('a');
                    if (link) link.classList.add('text-white');
                    const link2 = row.children[4]?.querySelector('a');
                    if (link2) link2.classList.add('text-white');

                    if (!window.openInvoices.includes(id)) {
                        window.openInvoices.push(id);
                    }
                } else {
                    details.classList.add('d-none');
                    row.classList.remove('bg-info', 'text-white');
                    const link = row.children[2]?.querySelector('a');
                    if (link) link.classList.remove('text-white');
                    const link2 = row.children[4]?.querySelector('a');
                    if (link2) link2.classList.remove('text-white');
                    window.openInvoices = window.openInvoices.filter(function (v) {
                        return v !== id;
                    });
                }
            }

            function toggleInvoiceDetails(id) {
                const details = document.getElementById('inv-details-' + id);
                const isOpen = details && !details.classList.contains('d-none');
                setRowOpenState(id, !isOpen);
            }

            document.addEventListener('livewire:load', function () {
                Livewire.hook('message.processed', function () {
                    if (!Array.isArray(window.openInvoices)) return;

                    window.openInvoices.forEach(function (id) {
                        setRowOpenState(id, true);
                    });
                });
            });

            window.addEventListener('download-file', function (event) {
                const url = event.detail.url;
                const filename = event.detail.filename || '';

                const link = document.createElement('a');
                link.href = url;
                if (filename) {
                    link.setAttribute('download', filename);
                }
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            });

            {{-- SUPPRIMÉ : le handler jQuery selectAll qui interférait avec Alpine.js --}}
            {{-- La sélection est maintenant gérée entièrement par Alpine.js dans invoice-table.blade.php --}}

        </script>
    @endsection
</div>
