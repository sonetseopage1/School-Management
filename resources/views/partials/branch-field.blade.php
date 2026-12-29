{{-- Branch picker: the super admin chooses, a branch manager's own branch is implied. --}}
@if (auth()->user()->isSuperAdmin())
    <div>
        <label class="label" for="branch_id"><x-icon name="🏢" /> {{ __('Branch') }}<span class="text-red-400"> *</span></label>
        <select name="branch_id" id="branch_id" class="input" required>
            <option value="">{{ __('Select branch') }}</option>
            @foreach ($branches as $choice)
                <option value="{{ $choice->id }}" @selected((string) old('branch_id', $selected ?? null) === (string) $choice->id)>{{ $choice->t('name') }}</option>
            @endforeach
        </select>
        @error('branch_id')<p class="err">{{ $message }}</p>@enderror
    </div>
@endif
