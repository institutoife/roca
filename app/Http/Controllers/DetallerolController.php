<?php

namespace App\Http\Controllers;

use App\Models\Detallerol;
use App\Models\Rol;
use App\Http\Requests\StoreDetallerolRequest;
use App\Http\Requests\UpdateDetallerolRequest;
use App\Models\Hermano;
use Barryvdh\DomPDF\Facade\Pdf;


use App\Http\Requests\RequestAjax;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class DetallerolController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Rol $rol)
    {
        
        $hermanos=Hermano::all();
        return view("detallerol.createsemanas",compact("rol","hermanos"));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreDetallerolRequest $request)
    {
        //dd($request->all());
        $token = $request->input('_token');

        // Itera sobre las fechas y su información asociada
        for ($i = 1; $i <= 4*($request->contadorCards+1); $i++) {
            $fecha = $request->input("fecha$i");
            $preside = $request->input("preside$i");
            $ministra = $request->input("ministra$i");

            switch ($i) {
                case 1:
                    $evento="miercoles";
                    break;
                
                case 2:
                    $evento="sabados";
                    break;
                
                case 3:
                    $evento="domingos";
                    break;
                
                case 4:
                    $evento="predicacion";
                    break;
                
                default:
                    # code...
                    break;
            }

            $detalle = new DetalleRol();
            $detalle->fecha = $fecha;
            $detalle->preside_id = $preside;
            $detalle->ministra_id = $ministra;
            $detalle->rol_id = $request->rol_id;
            $detalle->evento = $evento;

            $detalle->save();
        }

        return redirect()->route("detallerol.ver",$detalle->rol_id);
    }

    /**
     * Display the specified resource.
     */
    public function show(Rol $rol)
    {
        abort_unless($rol->estado, 404);
        $detalleAgrupados = $rol->detalles()->where('estado', 1)
            ->with(['hermanopreside', 'hermanoministra'])->orderBy('id')->get()->chunk(4);
        $participantes = $rol->participantesHabilitados()->get();

        return view('detallerol.show', compact('detalleAgrupados', 'rol', 'participantes'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Detallerol $detallerol)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateDetallerolRequest $request, Detallerol $detallerol)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function deletedetalle(RequestAjax $request)
    {
        $detalle=Detallerol::findOrFail($request->id_detalle);
        $detalle->preside_id=1;
        $detalle->ministra_id=1;
        $detalle->save();
        $nuevoPreside=Hermano::findOrFail(1);
        $nuevoMinistro=Hermano::findOrFail(1);
        $data = [
            'nuevopreside' => $nuevoPreside,
            'nuevoministro' => $nuevoMinistro,
            'participantes' => $detalle->rol->participantesHabilitados()->get(['id', 'nombre', 'apellidos']),
        ];
        return response()->json($data);
    }
    
    public function descargarUltimo(Request $request)
    {
        $rol = Rol::conDetalleHabilitado()->latest('id')->first();

        if (! $rol) {
            return redirect()->route('welcome')
                ->with('error', 'No hay roles habilitados con detalle para descargar.');
        }

        try {
            return $this->descargar($request, $rol);
        } catch (ValidationException $exception) {
            // Los errores de una descarga pública también vuelven a la portada.
            $exception->redirectTo(route('welcome'));
            throw $exception;
        }
    }

    public function descargar(Request $request, Rol $rol)
    {
        abort_unless($rol->estado, 404);
        $request->validate(['hermano_id' => ['nullable', 'integer', 'min:1']]);
        $retorno = $request->routeIs('descargar.ultimo')
            ? route('welcome') : route('detallerol.ver', $rol);

        $detalles = $rol->detalles()->where('estado', 1)
            ->with(['hermanopreside', 'hermanoministra'])->orderBy('id')->get();

        if ($detalles->isEmpty()) {
            return redirect($retorno)
                ->with('error', 'Este rol todavía no tiene detalle para descargar.');
        }

        $hermanos = $rol->participantesHabilitados()
            ->when($request->filled('hermano_id'), fn ($query) => $query->whereKey($request->integer('hermano_id')))
            ->get();

        if ($request->filled('hermano_id') && $hermanos->isEmpty()) {
            throw ValidationException::withMessages([
                'hermano_id' => 'Seleccione un hermano habilitado que participe en este rol.',
            ]);
        }

        if ($hermanos->isEmpty()) {
            return redirect($retorno)
                ->with('error', 'Este rol no tiene participantes habilitados para descargar.');
        }

        $pdf = Pdf::loadView('detallerol.descargarrol', [
            'rol' => $rol,
            'detalleAgrupados' => $detalles->chunk(4),
            'hermanos' => $hermanos,
        ]);
        $nombre = Str::slug($rol->mes).'_'.$rol->gestion;
        if ($request->filled('hermano_id')) {
            $hermano = $hermanos->first();
            $nombre .= '_'.Str::slug($hermano->nombre.' '.$hermano->apellidos);
        }

        return $pdf->download($nombre.'.pdf');
    }


    public function updateparcipantes(RequestAjax $request){
        $detalle=Detallerol::findOrFail($request->id_detalle);
        $detalle->preside_id=$request->id_presididor;
        $detalle->ministra_id=$request->id_ministro;
        $detalle->save();
        $nuevoPreside=Hermano::findOrFail($detalle->preside_id);
        $nuevoMinistro=Hermano::findOrFail($detalle->ministra_id);
        $data = [
            'nuevopreside' => $nuevoPreside,
            'nuevoministro' => $nuevoMinistro,
            'participantes' => $detalle->rol->participantesHabilitados()->get(['id', 'nombre', 'apellidos']),
        ];
        return response()->json($data);
    }
}

