<?php

final class VigenciaPlan
{
    public static function calcularFin(string $fechaInicio, int $cantidad, string $unidad): string
    {
        if ($cantidad < 1 || !in_array($unidad, ['dias', 'semanas', 'meses', 'anios'], true)) {
            throw new InvalidArgumentException('Duración de plan inválida.');
        }

        $inicio = new DateTimeImmutable($fechaInicio);

        if ($unidad === 'dias') {
            return $inicio->modify('+' . ($cantidad - 1) . ' days')->format('Y-m-d');
        }
        if ($unidad === 'semanas') {
            return $inicio->modify('+' . (($cantidad * 7) - 1) . ' days')->format('Y-m-d');
        }

        $meses = $unidad === 'anios' ? $cantidad * 12 : $cantidad;
        $primerDiaDestino = $inicio->modify('first day of this month')->modify("+$meses months");
        if ((int) $inicio->format('d') === 1) {
            return $primerDiaDestino->modify('-1 day')->format('Y-m-d');
        }
        $diaFin = min(
            (int) $inicio->format('d') - 1,
            (int) $primerDiaDestino->format('t')
        );

        return $primerDiaDestino->setDate(
            (int) $primerDiaDestino->format('Y'),
            (int) $primerDiaDestino->format('m'),
            $diaFin
        )->format('Y-m-d');
    }
}
