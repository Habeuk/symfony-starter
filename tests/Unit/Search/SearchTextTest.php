<?php

declare(strict_types=1);

namespace App\Tests\Unit\Search;

use App\Doctrine\Dql\UnaccentLower;
use App\Service\Search\SearchText;
use PHPUnit\Framework\TestCase;

/**
 * Normalisation des saisies de recherche (minuscules, sans accents) et motifs LIKE.
 */
final class SearchTextTest extends TestCase {

  public function testNormalizeRemovesCaseAccentsAndExtraSpaces(): void {
    self::assertSame('peche et mais', SearchText::normalize('  Pêche   ET  Maïs '));
    self::assertSame('ngaoundere', SearchText::normalize('Ngaoundéré'));
    self::assertSame('helene', SearchText::normalize('HÉLÈNE'));
    self::assertSame('', SearchText::normalize("  \t "));
  }

  public function testPatternsEscapeLikeWildcards(): void {
    self::assertSame('%100\\%%', SearchText::containsPattern('100%'));
    self::assertSame('a\\_b%', SearchText::prefixPattern('a_b'));
    self::assertSame('%c:\\\\%', SearchText::containsPattern('c:\\'));
  }

  public function testTranslateArgumentsMatchCharacterByCharacter(): void {
    [$from, $to] = SearchText::translateArguments();
    self::assertSame(mb_strlen($from), mb_strlen($to));
    // La cible est en ASCII : un octet par caractère.
    self::assertSame(mb_strlen($from), strlen($to));
  }

  public function testSqlLiteralIsEscaped(): void {
    self::assertSame("'àé'", UnaccentLower::literal('àé'));
    self::assertSame("'l''été'", UnaccentLower::literal("l'été"));
  }
}
