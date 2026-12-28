<?php

namespace App\Services\Mensajes;

use App\Models\Alumno;
use App\Models\ClaseDocente;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Valida a quién puede escribir cada rol en el módulo de mensajería y devuelve
 * el estudiante que debe quedar como contexto del mensaje.
 */
class ValidadorDestinatario
{
    /**
     * Un docente solo escribe a estudiantes o representantes matriculados en
     * los cursos y paralelos que tiene asignados.
     */
    public function contextoParaDocente(User $docente, array $validated): int
    {
        $destinatarioId = (int) ($validated['destinatario_id'] ?? 0);
        $contextoId = isset($validated['contexto_estudiante_id'])
            ? (int) $validated['contexto_estudiante_id']
            : null;

        $alumnos = $this->alumnosDeClases(
            $docente->clasesDocentes()->get(['curso_id', 'paralelo_id'])
        );

        $alumno = $alumnos->first(function (Alumno $a) use ($destinatarioId, $contextoId) {
            if ($contextoId !== null && $contextoId !== $a->id) {
                return false;
            }

            return in_array($destinatarioId, [(int) $a->user_id, (int) $a->representante_user_id], true);
        });

        if (! $alumno) {
            abort(403, 'Solo puedes enviar mensajes a estudiantes o representantes de tus cursos asignados.');
        }

        return $alumno->id;
    }

    /**
     * Un representante solo escribe a docentes que dictan materias en los
     * cursos y paralelos donde están matriculados sus hijos.
     */
    public function contextoParaRepresentante(User $representante, array $validated): int
    {
        $destinatario = User::find($validated['destinatario_id'] ?? null);
        $contextoId = isset($validated['contexto_estudiante_id'])
            ? (int) $validated['contexto_estudiante_id']
            : null;

        if (! $destinatario || $destinatario->rol !== 'DOCENTE') {
            abort(403, 'Solo puedes escribir a los docentes de las materias de tus hijos.');
        }

        foreach ($representante->representados()->with('matriculas')->get() as $alumno) {
            if ($contextoId !== null && $contextoId !== $alumno->id) {
                continue;
            }

            $matriculas = $alumno->matriculas;

            if ($matriculas->isEmpty()) {
                continue;
            }

            $dicta = ClaseDocente::where('user_id', $destinatario->id)
                ->where(function ($q) use ($matriculas) {
                    foreach ($matriculas as $matricula) {
                        $q->orWhere(fn ($sub) => $sub
                            ->where('curso_id', $matricula->curso_id)
                            ->where('paralelo_id', $matricula->paralelo_id));
                    }
                })
                ->exists();

            if ($dicta) {
                return $alumno->id;
            }
        }

        abort(403, 'Solo puedes escribir a los docentes de las materias de tus hijos.');
    }

    /**
     * Ids de los docentes que dictan materias en los cursos del estudiante.
     */
    public function docentesDeEstudiante(User $estudiante): Collection
    {
        $matriculas = $estudiante->estudiantes()->with('matriculas')->get()
            ->flatMap(fn (Alumno $alumno) => $alumno->matriculas);

        if ($matriculas->isEmpty()) {
            return collect();
        }

        return ClaseDocente::where(function ($q) use ($matriculas) {
            foreach ($matriculas as $matricula) {
                $q->orWhere(fn ($sub) => $sub
                    ->where('curso_id', $matricula->curso_id)
                    ->where('paralelo_id', $matricula->paralelo_id));
            }
        })->distinct()->pluck('user_id');
    }

    /**
     * Alumnos matriculados en alguno de los pares curso/paralelo indicados.
     *
     * @param  Collection<int, object>  $clases
     * @return Collection<int, Alumno>
     */
    private function alumnosDeClases(Collection $clases): Collection
    {
        $pares = $clases->map(fn ($clase) => [$clase->curso_id, $clase->paralelo_id])->unique();

        if ($pares->isEmpty()) {
            return collect();
        }

        return Alumno::query()
            ->whereHas('matriculas', function ($q) use ($pares) {
                $q->where(function ($sub) use ($pares) {
                    foreach ($pares as [$cursoId, $paraleloId]) {
                        $sub->orWhere(fn ($m) => $m
                            ->where('curso_id', $cursoId)
                            ->where('paralelo_id', $paraleloId));
                    }
                });
            })
            ->get(['id', 'user_id', 'representante_user_id']);
    }
}
