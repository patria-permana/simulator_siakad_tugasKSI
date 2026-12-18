@php
    $uid = $uid ?? uniqid();
    $opsiList = old('opsi');
    if ($opsiList === null) {
        if ($soal) {
            $opsiList = $soal->opsi->map(fn ($o) => ['teks' => $o->teks, 'is_benar' => $o->is_benar])->all();
        } else {
            $opsiList = [['teks' => '', 'is_benar' => false], ['teks' => '', 'is_benar' => false]];
        }
    } else {
        $opsiList = array_values($opsiList);
    }
    while (count($opsiList) < 2) {
        $opsiList[] = ['teks' => '', 'is_benar' => false];
    }
    $tipeTerpilih = old('tipe', $soal?->tipe?->value ?? \App\Enums\TipeSoalCbt::PilihanGanda->value);
    $benarTerpilih = old('benar_index');
    if ($benarTerpilih === null) {
        foreach ($opsiList as $idx => $o) {
            if (! empty($o['is_benar'])) {
                $benarTerpilih = (string) $idx;
                break;
            }
        }
    }
    $benarTerpilih = $benarTerpilih !== null ? (string) $benarTerpilih : '0';
@endphp
<form id="soal-form-{{ $uid }}" method="POST" action="{{ $action }}" class="space-y-3">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif
    <div class="grid gap-3 sm:grid-cols-4">
        <div class="sm:col-span-4">
            <label class="mb-1 block text-xs font-medium text-slate-600">Pertanyaan</label>
            <textarea name="pertanyaan" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('pertanyaan', $soal?->pertanyaan) }}</textarea>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-600">Tipe Soal</label>
            <select name="tipe" id="tipe-{{ $uid }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                @foreach(\App\Enums\TipeSoalCbt::cases() as $tipe)
                    <option value="{{ $tipe->value }}" @selected($tipeTerpilih === $tipe->value)>{{ $tipe->value }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-600">Bobot</label>
            <input type="number" step="0.01" min="0.01" max="100" name="bobot" value="{{ old('bobot', $soal?->bobot ?? 1) }}" required
                   class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-600">Urutan</label>
            <input type="number" min="1" max="255" name="urutan" value="{{ old('urutan', $soal?->urutan) }}" placeholder="Otomatis"
                   class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
        </div>
    </div>

    <div id="opsi-wrap-{{ $uid }}" class="space-y-2 rounded-lg border border-slate-200 bg-slate-50 p-3">
        <p class="text-xs font-semibold text-slate-600">Opsi Jawaban (pilih satu jawaban benar)</p>
        <div id="opsi-list-{{ $uid }}" class="space-y-2">
            @foreach($opsiList as $idx => $opsi)
                <div class="opsi-row flex items-center gap-2" data-index="{{ $idx }}">
                    <input type="radio" name="benar_index_{{ $uid }}" value="{{ $idx }}" @checked($benarTerpilih === (string) $idx) class="opsi-benar h-4 w-4">
                    <input type="text" name="opsi[{{ $idx }}][teks]" value="{{ $opsi['teks'] ?? '' }}" placeholder="Teks opsi {{ chr(65 + $idx) }}"
                           class="opsi-teks flex-1 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                    <input type="hidden" name="opsi[{{ $idx }}][is_benar]" value="{{ ! empty($opsi['is_benar']) ? 1 : 0 }}" class="opsi-hidden">
                    <button type="button" class="opsi-hapus text-xs text-rose-600 hover:underline">Hapus</button>
                </div>
            @endforeach
        </div>
        <button type="button" id="tambah-opsi-{{ $uid }}" class="text-xs font-medium text-indigo-600 hover:underline">+ Tambah Opsi</button>
    </div>

    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">{{ $submitLabel ?? 'Simpan Soal' }}</button>
</form>
<script>
(function () {
    const uid = @json($uid);
    const form = document.getElementById('soal-form-' + uid);
    const tipe = document.getElementById('tipe-' + uid);
    const wrap = document.getElementById('opsi-wrap-' + uid);
    const list = document.getElementById('opsi-list-' + uid);
    const tambah = document.getElementById('tambah-opsi-' + uid);
    let nextIndex = {{ count($opsiList) }};

    function isEssay() {
        return tipe.value === 'Essay';
    }

    function syncDisabled() {
        wrap.querySelectorAll('input, button.opsi-hapus').forEach(function (el) {
            el.disabled = isEssay();
        });
        if (isEssay()) {
            tambah.classList.add('hidden');
        } else {
            tambah.classList.remove('hidden');
    }
    }

    function renumber() {
        Array.from(list.querySelectorAll('.opsi-row')).forEach(function (row, i) {
            row.dataset.index = i;
            const teks = row.querySelector('.opsi-teks');
            const hidden = row.querySelector('.opsi-hidden');
            const radio = row.querySelector('.opsi-benar');
            teks.name = 'opsi[' + i + '][teks]';
            teks.placeholder = 'Teks opsi ' + String.fromCharCode(65 + i);
            hidden.name = 'opsi[' + i + '][is_benar]';
            radio.value = i;
            radio.name = 'benar_index_' + uid;
        });
    }

    function ensureMinRows() {
        const rows = Array.from(list.querySelectorAll('.opsi-row'));
        if (rows.length === 0) {
            addRow(false);
            addRow(true);
        }
    }

    function addRow(checked) {
        if (list.querySelectorAll('.opsi-row').length >= 5) {
            return;
        }
        const idx = nextIndex++;
        const row = document.createElement('div');
        row.className = 'opsi-row flex items-center gap-2';
        row.innerHTML =
            '<input type="radio" name="benar_index_' + uid + '" value="' + idx + '" class="opsi-benar h-4 w-4">' +
            '<input type="text" name="opsi[' + idx + '][teks]" placeholder="Teks opsi" class="opsi-teks flex-1 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">' +
            '<input type="hidden" name="opsi[' + idx + '][is_benar]" value="0" class="opsi-hidden">' +
            '<button type="button" class="opsi-hapus text-xs text-rose-600 hover:underline">Hapus</button>';
        if (checked) {
            row.querySelector('.opsi-benar').checked = true;
        }
        list.appendChild(row);
        renumber();
        bindRow(row);
    }

    function bindRow(row) {
        row.querySelector('.opsi-hapus').addEventListener('click', function () {
            row.remove();
            ensureMinRows();
            renumber();
        });
        row.querySelector('.opsi-benar').addEventListener('change', function () {
            list.querySelectorAll('.opsi-hidden').forEach(function (h) { h.value = '0'; });
            row.querySelector('.opsi-hidden').value = '1';
        });
    }

    list.querySelectorAll('.opsi-row').forEach(bindRow);

    tambah.addEventListener('click', function () { addRow(false); });
    tipe.addEventListener('change', function () {
        syncDisabled();
        if (!isEssay()) {
            ensureMinRows();
        }
    });

    form.addEventListener('submit', function () {
        if (isEssay()) {
            return;
        }
        const checked = list.querySelector('.opsi-benar:checked');
        list.querySelectorAll('.opsi-row').forEach(function (row) {
            const hidden = row.querySelector('.opsi-hidden');
            hidden.value = (row.querySelector('.opsi-benar') === checked) ? '1' : '0';
        });
        list.querySelectorAll('.opsi-teks').forEach(function (el) {
            el.required = true;
        });
    });

    syncDisabled();
})();
</script>
