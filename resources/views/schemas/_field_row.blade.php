@php
    $i = $i ?? 0;
    $row = $row ?? [];
    $val = fn (string $k) => $row[$k] ?? '';
    $err = fn (string $k) => $errors->first("fields.$i.$k");
@endphp
<div class="field-row" data-field-row>
    <div class="head">
        <div style="flex:0 0 28px"><span class="meta">#<span data-row-number>{{ $i + 1 }}</span></span></div>
        <div>
            <label class="lbl">Field name</label>
            <input class="input" name="fields[{{ $i }}][name]" value="{{ $val('name') }}" placeholder="e.g. email" required maxlength="64">
            @if ($err('name'))<div class="field-error">{{ $err('name') }}</div>@endif
        </div>
        <div>
            <label class="lbl">Type</label>
            <select class="input" name="fields[{{ $i }}][type]" data-type-select>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected($val('type') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
            @if ($err('type'))<div class="field-error">{{ $err('type') }}</div>@endif
        </div>
        <div class="flags">
            <label class="check"><input type="checkbox" name="fields[{{ $i }}][required]" value="1" @checked(filter_var($val('required'), FILTER_VALIDATE_BOOLEAN))> Required</label>
            <label class="check" data-for="string integer email phone"><input type="checkbox" name="fields[{{ $i }}][unique]" value="1" @checked(filter_var($val('unique'), FILTER_VALIDATE_BOOLEAN))> Unique</label>
        </div>
        <div style="flex:0 0 auto"><button type="button" class="btn btn-quiet" data-remove-row>Remove</button></div>
    </div>
    @if ($err('unique'))<div class="field-error">{{ $err('unique') }}</div>@endif
    <div class="opts">
        <div data-for="integer decimal date">
            <label class="lbl">Min</label>
            <input class="input" name="fields[{{ $i }}][min]" value="{{ $val('min') }}" placeholder="18 / 5.00 / 2026-01-01">
            @if ($err('min'))<div class="field-error">{{ $err('min') }}</div>@endif
        </div>
        <div data-for="integer decimal date">
            <label class="lbl">Max</label>
            <input class="input" name="fields[{{ $i }}][max]" value="{{ $val('max') }}" placeholder="99 / 5000.00 / 2026-12-31">
            @if ($err('max'))<div class="field-error">{{ $err('max') }}</div>@endif
        </div>
        <div data-for="string">
            <label class="lbl">Min length</label>
            <input class="input" type="number" min="0" max="1000" name="fields[{{ $i }}][min_length]" value="{{ $val('min_length') }}">
            @if ($err('min_length'))<div class="field-error">{{ $err('min_length') }}</div>@endif
        </div>
        <div data-for="string email">
            <label class="lbl">Max length</label>
            <input class="input" type="number" min="1" max="1000" name="fields[{{ $i }}][max_length]" value="{{ $val('max_length') }}">
            @if ($err('max_length'))<div class="field-error">{{ $err('max_length') }}</div>@endif
        </div>
        <div data-for="string">
            <label class="lbl">Pattern (regex)</label>
            <input class="input mono" name="fields[{{ $i }}][pattern]" value="{{ $val('pattern') }}" placeholder="/^[A-Z]{3}-[0-9]{4}$/">
            @if ($err('pattern'))<div class="field-error">{{ $err('pattern') }}</div>@endif
        </div>
        <div data-for="string">
            <label class="lbl">Sample matching the pattern</label>
            <input class="input mono" name="fields[{{ $i }}][sample]" value="{{ $val('sample') }}" placeholder="SAV-2026">
            @if ($err('sample'))<div class="field-error">{{ $err('sample') }}</div>@endif
        </div>
        <div data-for="enum" style="grid-column: span 2">
            <label class="lbl">Allowed values, comma separated</label>
            <input class="input" name="fields[{{ $i }}][enum_values]" value="{{ is_array($val('enum_values')) ? implode(', ', $val('enum_values')) : $val('enum_values') }}" placeholder="admin, editor, viewer">
            @if ($err('enum_values'))<div class="field-error">{{ $err('enum_values') }}</div>@endif
            @foreach ($errors->get("fields.$i.enum_values.*") as $messages)<div class="field-error">{{ $messages[0] }}</div>@endforeach
        </div>
    </div>
</div>
