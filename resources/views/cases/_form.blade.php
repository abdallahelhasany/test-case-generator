@php
    $v = fn (string $key, $default = '') => old($key, $case ? match ($key) {
        'field_name' => $case->field_name,
        'category' => $case->category->value,
        'title' => $case->title,
        'value' => $valueText,
        'omitted' => $case->omitted,
        'outcome' => $case->accepted ? 'accepted' : 'rejected',
        'expected_status' => $case->expected_status,
        'reason' => $case->reason,
        'needs_existing' => $case->needs_existing,
        default => $default,
    } : $default);
@endphp
<form method="POST" action="{{ $action }}" class="stack">
    @csrf
    @if ($case) @method('PUT') @endif
    <div class="form-grid">
        <div>
            <label class="lbl">Field</label>
            <select class="input" name="field_name">
                <option value="">Whole payload</option>
                @foreach ($schema->fields as $f)
                    <option value="{{ $f->name }}" @selected($v('field_name') === $f->name)>{{ $f->name }}</option>
                @endforeach
            </select>
            @error('field_name')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="lbl">Class</label>
            <select class="input" name="category">
                @foreach ($categories as $cat)<option value="{{ $cat->value }}" @selected($v('category', 'invalid') === $cat->value)>{{ $cat->label() }}</option>@endforeach
            </select>
            @error('category')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div style="grid-column: span 2">
            <label class="lbl">Title</label>
            <input class="input" name="title" value="{{ $v('title') }}" maxlength="200" required>
            @error('title')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="lbl">Input value</label>
            <input class="input mono" name="value" value="{{ $v('value') }}" placeholder='19, true, null or "text"' maxlength="2000">
            <div class="hint">Typed as JSON when it parses (19, true, null), otherwise sent as text.</div>
            @error('value')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="lbl">Expected outcome</label>
            <select class="input" name="outcome">
                <option value="accepted" @selected($v('outcome', 'rejected') === 'accepted')>Accepted</option>
                <option value="rejected" @selected($v('outcome', 'rejected') === 'rejected')>Rejected</option>
            </select>
            @error('outcome')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="lbl">Expected status</label>
            <input class="input" type="number" min="100" max="599" name="expected_status" value="{{ $v('expected_status', $schema->success_status) }}" required>
            @error('expected_status')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div style="grid-column: span 2">
            <label class="lbl">Reason (one line)</label>
            <input class="input" name="reason" value="{{ $v('reason') }}" maxlength="255" required>
            @error('reason')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div style="display:flex;flex-direction:column;gap:6px;justify-content:flex-end">
            <label class="check"><input type="checkbox" name="omitted" value="1" @checked($v('omitted'))> Leave the field out</label>
            <label class="check"><input type="checkbox" name="needs_existing" value="1" @checked($v('needs_existing'))> Needs an existing record</label>
        </div>
    </div>
    <div class="actions"><button class="btn btn-primary" type="submit">{{ $submit }}</button>
        @if ($case)<a class="btn btn-quiet" href="{{ route('schemas.show', $schema) }}">Cancel</a>@endif</div>
</form>
