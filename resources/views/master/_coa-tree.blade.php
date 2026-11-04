@foreach($coaTree->get($parentId, collect()) as $account)
    @continue(in_array((int) $account->id, $path, true))
    @php
        $children = $coaTree->get((int) $account->id, collect());
        $hasChildren = $children->isNotEmpty();
        $rowJson = json_encode($account->toArray(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        $searchText = strtolower($account->code.' '.$account->name.' '.$account->type);
        $typeLabel = [
            'asset' => 'Aset',
            'liability' => 'Kewajiban',
            'equity' => 'Ekuitas',
            'income' => 'Pendapatan',
            'expense' => 'Beban',
        ][$account->type] ?? ucfirst($account->type);
    @endphp
    <li class="coa-item" data-search="{{ $searchText }}">
        <div class="coa-node">
            <div class="coa-main">
                @if($hasChildren)
                    <button type="button" class="coa-toggle" aria-expanded="true" aria-label="Buka atau tutup {{ $account->name }}">
                        <i class="bi bi-chevron-down"></i>
                    </button>
                @else
                    <span class="coa-spacer"></span>
                @endif
                <i class="coa-folder bi {{ $hasChildren ? 'bi-folder' : 'bi-file-earmark' }}"></i>
                <span class="coa-code">{{ $account->code }}</span>
                <span class="coa-name" title="{{ $account->name }}">{{ $account->name }}</span>
                <span class="coa-meta">
                    <span class="coa-type">{{ $typeLabel }}</span>
                </span>
            </div>
            <div class="coa-actions">
                <button type="button" class="btn btn-sm btn-warning editMaster" data-id="{{ $account->id }}" data-row="{{ $rowJson }}" title="Edit">
                    <i class="bi bi-pencil"></i>
                </button>
                <form method="POST" action="{{ route('master.coa.destroy', $account->id) }}" onsubmit="return confirm('Hapus data COA ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                        <i class="bi bi-trash"></i>
                    </button>
                </form>
            </div>
        </div>
        @if($hasChildren)
            <ul class="coa-children">
                @include('master._coa-tree', ['coaTree' => $coaTree, 'parentId' => $account->id, 'path' => array_merge($path, [(int) $account->id])])
            </ul>
        @endif
    </li>
@endforeach
