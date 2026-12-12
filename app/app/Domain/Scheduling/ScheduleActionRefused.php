<?php

namespace App\Domain\Scheduling;

use RuntimeException;

/**
 * Edição ou publicação que não dá para fazer (dado inválido, escala sendo gerada, regra
 * obrigatória quebrada). A mensagem é para o gestor e vai direto para a tela.
 */
final class ScheduleActionRefused extends RuntimeException {}
