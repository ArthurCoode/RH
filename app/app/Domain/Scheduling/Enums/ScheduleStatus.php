<?php

namespace App\Domain\Scheduling\Enums;

/**
 * Rascunho: a escala pode mudar (gerar, editar). Publicada: igual à última versão gravada.
 * Mexer numa publicada volta para rascunho; a versão publicada continua valendo.
 */
enum ScheduleStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}
