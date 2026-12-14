<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Consulta únicamente la fórmula molecular publicada por PubChem.
 * No calcula fórmulas ni crea datos cuando la búsqueda no identifica una sola sustancia.
 */
class FormulaQuimicaPubChemService
{
    private const BASE_URL = 'https://pubchem.ncbi.nlm.nih.gov/rest/pug';

    public function __construct(private readonly TraducirNombreIngredienteService $traductor)
    {
    }

    /**
     * @return array{estado: 'ENCONTRADA'|'NO_ENCONTRADA'|'AMBIGUA', formula_quimica?: string, nombre_ingles?: string}
     */
    public function buscarPorNombre(string $nombreIngrediente): array
    {
        $nombreIngrediente = trim($nombreIngrediente);

        if ($nombreIngrediente === '') {
            return ['estado' => 'NO_ENCONTRADA'];
        }

        // Primero intenta con el nombre original, que puede estar ya reconocido por PubChem.
        $resultadoOriginal = $this->buscarFormulaDeCoincidencias($nombreIngrediente);
        if ($resultadoOriginal['estado'] === 'ENCONTRADA') {
            return $resultadoOriginal;
        }

        // Si no hay una fórmula única, traduce el nombre ingresado y vuelve a consultar PubChem.
        $nombreIngles = $this->traductor->traducirAlIngles($nombreIngrediente);
        if ($nombreIngles === null) {
            return ['estado' => $resultadoOriginal['estado']];
        }

        $resultadoIngles = $this->buscarFormulaDeCoincidencias($nombreIngles);
        if ($resultadoIngles['estado'] === 'ENCONTRADA') {
            return $resultadoIngles + ['nombre_ingles' => $nombreIngles];
        }

        // Si ambos nombres son ambiguos o no existen, no se asocia una fórmula por aproximación.
        return [
            'estado' => $resultadoOriginal['estado'] === 'AMBIGUA' || $resultadoIngles['estado'] === 'AMBIGUA'
                ? 'AMBIGUA'
                : 'NO_ENCONTRADA',
            'nombre_ingles' => $nombreIngles,
        ];
    }

    /**
     * Obtiene la fórmula de los resultados de un nombre.
     * Varias coincidencias se aceptan solo si todas comparten la misma fórmula molecular.
     * Esto cubre mezclas de estereoisómeros sin adivinar entre fórmulas distintas.
     *
     * @return array{estado: 'ENCONTRADA'|'NO_ENCONTRADA'|'AMBIGUA', formula_quimica?: string}
     */
    private function buscarFormulaDeCoincidencias(string $nombre): array
    {
        $respuestaCids = $this->consultar(
            self::BASE_URL.'/compound/name/'.rawurlencode($nombre).'/cids/JSON'
        );

        if ($respuestaCids === null) {
            return ['estado' => 'NO_ENCONTRADA'];
        }

        $cids = collect($respuestaCids->json('IdentifierList.CID', []))
            ->filter(fn ($cid) => is_numeric($cid))
            ->unique()
            ->values();

        if ($cids->isEmpty()) {
            return ['estado' => 'NO_ENCONTRADA'];
        }

        // Evita consultas demasiado grandes cuando el nombre coincide con muchos compuestos.
        if ($cids->count() > 50) {
            return ['estado' => 'AMBIGUA'];
        }

        $respuestaFormula = $this->consultar(
            self::BASE_URL.'/compound/cid/'.$cids->implode(',').'/property/MolecularFormula/JSON'
        );

        if ($respuestaFormula === null) {
            return ['estado' => 'NO_ENCONTRADA'];
        }

        $propiedades = collect($respuestaFormula->json('PropertyTable.Properties', []));
        $formulas = $propiedades
            ->pluck('MolecularFormula')
            ->map(fn ($formula) => trim((string) $formula))
            ->filter()
            ->unique()
            ->values();

        // Si PubChem no informa fórmula para todos los resultados, se evita una asociación parcial.
        if ($propiedades->count() !== $cids->count() || $formulas->isEmpty()) {
            return ['estado' => 'AMBIGUA'];
        }

        if ($formulas->count() !== 1) {
            return ['estado' => 'AMBIGUA'];
        }

        return [
            'estado' => 'ENCONTRADA',
            'formula_quimica' => $formulas->first(),
        ];
    }

    /**
     * Devuelve null solo cuando PubChem informa que el compuesto no existe.
     * Los problemas de conectividad se propagan para no confundirlos con una fórmula inexistente.
     */
    private function consultar(string $url): ?\Illuminate\Http\Client\Response
    {
        try {
            $respuesta = Http::acceptJson()
                ->connectTimeout(5)
                ->timeout(12)
                ->get($url);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('No fue posible conectar con la fuente química.', previous: $exception);
        }

        if ($respuesta->status() === 404) {
            return null;
        }

        if ($respuesta->failed()) {
            throw new RuntimeException('La fuente química respondió con HTTP '.$respuesta->status().'.');
        }

        return $respuesta;
    }
}
