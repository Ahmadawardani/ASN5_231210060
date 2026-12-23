@if ($errors->any())
    <div class="u-alert u-alert-danger mb-4">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="mb-4 pb-3" style="border-bottom: 1px solid var(--u-border);">
    <div class="mb-3">
        <h3 class="u-card-title">Identitas dan system prompt</h3>
        <p class="u-meta mb-0">Aturan dasar, peran asisten, serta model default bila berbeda dari konfigurasi global</p>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <label for="name" class="u-label">Nama persona</label>
            <input type="text"
                   id="name"
                   name="name"
                   class="u-input @error('name') is-invalid @enderror"
                   value="{{ old('name', $persona->name ?? '') }}"
                   maxlength="100"
                   required>
            @error('name')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="default_model" class="u-label">Model default (opsional)</label>
            <input type="text"
                   id="default_model"
                   name="default_model"
                   class="u-input u-mono @error('default_model') is-invalid @enderror"
                   value="{{ old('default_model', $persona->default_model ?? '') }}"
                   placeholder="{{ $defaultModel }}">
            @error('default_model')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-12">
            <label for="description" class="u-label">Deskripsi singkat (opsional)</label>
            <input type="text"
                   id="description"
                   name="description"
                   class="u-input @error('description') is-invalid @enderror"
                   value="{{ old('description', $persona->description ?? '') }}"
                   maxlength="255">
            @error('description')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-12">
            <label for="system_prompt" class="u-label">System prompt</label>
            <textarea id="system_prompt"
                      name="system_prompt"
                      rows="7"
                      maxlength="5000"
                      class="u-textarea u-mono @error('system_prompt') is-invalid @enderror"
                      style="font-size: 13px;"
                      required>{{ old('system_prompt', $persona->system_prompt ?? '') }}</textarea>
            @error('system_prompt')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

<div>
    <div class="mb-3">
        <h3 class="u-card-title">Parameter inferensi</h3>
        <p class="u-meta mb-0">Pengaturan determinisme, jendela konteks, serta batas token keluaran Ollama</p>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <label for="temperature" class="u-label">Temperature (0 – 2)</label>
            <input type="number"
                   step="0.1"
                   min="0"
                   max="2"
                   id="temperature"
                   name="temperature"
                   class="u-input u-mono @error('temperature') is-invalid @enderror"
                   value="{{ old('temperature', $persona->temperature ?? 0.7) }}"
                   required>
            @error('temperature')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-3">
            <label for="top_p" class="u-label">Top P (0 – 1)</label>
            <input type="number"
                   step="0.05"
                   min="0"
                   max="1"
                   id="top_p"
                   name="top_p"
                   class="u-input u-mono @error('top_p') is-invalid @enderror"
                   value="{{ old('top_p', $persona->top_p ?? 0.9) }}"
                   required>
            @error('top_p')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-3">
            <label for="num_ctx" class="u-label">Num Ctx (512 – 32768)</label>
            <input type="number"
                   min="512"
                   max="32768"
                   id="num_ctx"
                   name="num_ctx"
                   class="u-input u-mono @error('num_ctx') is-invalid @enderror"
                   value="{{ old('num_ctx', $persona->num_ctx ?? 4096) }}"
                   required>
            @error('num_ctx')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-3">
            <label for="max_tokens" class="u-label">Max tokens (opsional)</label>
            <input type="number"
                   min="1"
                   id="max_tokens"
                   name="max_tokens"
                   class="u-input u-mono @error('max_tokens') is-invalid @enderror"
                   value="{{ old('max_tokens', $persona->max_tokens ?? '') }}"
                   placeholder="Tidak dibatasi">
            @error('max_tokens')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="form-check">
        <input type="checkbox"
               class="form-check-input"
               id="is_default"
               name="is_default"
               value="1"
               {{ old('is_default', $persona->is_default ?? false) ? 'checked' : '' }}>
        <label class="form-check-label" for="is_default" style="font-size: 13px; color: var(--u-text-secondary);">
            Jadikan persona default untuk sesi chat baru
        </label>
    </div>
</div>
