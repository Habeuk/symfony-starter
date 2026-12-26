<?php

declare(strict_types=1);

namespace App\Service\Audit;

/**
 * Libellé d'un objet dans le journal d'activité (figé à l'écriture).
 *
 * Facultatif : sans cette interface, AuditLogger utilise getTitle(), getName() ou
 * getLabel() s'ils existent, sinon « Type n° id ».
 */
interface AuditSubjectInterface {

  public function getAuditLabel(): string;
}
