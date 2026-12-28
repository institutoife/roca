<div id="descargas" class="border rounded p-3 mb-3">
    <h3 class="h5">Descargar rol en PDF</h3>
    @if(session('error'))
        <div class="alert alert-warning" role="alert">{{ session('error') }}</div>
    @endif
    @error('hermano_id')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    <p id="sin-participantes" class="text-muted mb-0 {{ $participantes->isNotEmpty() ? 'd-none' : '' }}">
        Este rol todavía no tiene participantes habilitados para descargar.
    </p>
    <div id="controles-descarga" class="{{ $participantes->isEmpty() ? 'd-none' : '' }}">
        <a class="btn btn-success mb-3" href="{{ route('descargar.rol', $rol) }}">
            <i class="fas fa-download" aria-hidden="true"></i> Descargar todo el rol
        </a>
        <form action="{{ route('descargar.rol', $rol) }}" method="GET">
            <label for="descarga-hermano">¿De qué hermano desea descargar el rol?</label>
            <div class="row align-items-end">
                <div class="col-md-8 mb-2">
                    <select id="descarga-hermano" name="hermano_id" class="form-control" required>
                        <option value="">Seleccione un participante</option>
                        @foreach($participantes as $participante)
                            <option value="{{ $participante->id }}" @selected(old('hermano_id') == $participante->id)>
                                {{ $participante->nombre }} {{ $participante->apellidos }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 mb-2">
                    <button type="submit" class="btn btn-outline-success">Descargar del hermano</button>
                </div>
            </div>
            <small class="text-muted">Solo se muestran hermanos habilitados que participan en este rol.</small>
        </form>
    </div>
</div>
