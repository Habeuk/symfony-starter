<?php

declare(strict_types=1);

namespace App\Doctrine\Dql;

use App\Service\Search\SearchText;
use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

/**
 * UNACCENT_LOWER(texte) : texte en minuscules et sans accents (PostgreSQL TRANSLATE),
 * avec la même table que SearchText::normalize().
 */
final class UnaccentLower extends FunctionNode {

  /** @phpstan-ignore property.uninitialized (renseignée par parse(), contrat de FunctionNode) */
  public Node $text;

  public function parse(Parser $parser): void {
    $parser->match(TokenType::T_IDENTIFIER);
    $parser->match(TokenType::T_OPEN_PARENTHESIS);
    $this->text = $parser->StringPrimary();
    $parser->match(TokenType::T_CLOSE_PARENTHESIS);
  }

  public function getSql(SqlWalker $sqlWalker): string {
    [$from, $to] = SearchText::translateArguments();
    return sprintf('TRANSLATE(LOWER(%s), %s, %s)', $sqlWalker->walkStringPrimary($this->text), self::literal($from), self::literal($to));
  }

  /**
   * Littéral SQL standard d'une constante de SearchText (lettres seulement).
   * Connection::quote() n'est pas utilisé : il ouvrirait une connexion à la seule
   * génération du SQL.
   */
  public static function literal(string $value): string {
    return "'" . str_replace("'", "''", $value) . "'";
  }
}
