<?php

declare(strict_types=1);

namespace App\Service\Search;

/**
 * Normalisation des saisies de recherche : minuscules et sans accents.
 *
 * La même table sert côté SQL (fonction DQL UNACCENT_LOWER, via TRANSLATE de
 * PostgreSQL) : « peche », « Pêche » et « PÊCHE » se retrouvent. Pas d'extension
 * unaccent à installer.
 */
final class SearchText {

  /**
   * Lettres accentuées (minuscules) et leur équivalent sans accent, caractère par caractère.
   */
  public const ACCENTS = [
    'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'æ' => 'a',
    'ç' => 'c',
    'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
    'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
    'ñ' => 'n',
    'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o', 'œ' => 'o',
    'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
    'ý' => 'y', 'ÿ' => 'y',
  ];

  public static function normalize(string $text): string {
    $text = trim((string) preg_replace('/\s+/u', ' ', mb_strtolower($text)));
    return strtr($text, self::ACCENTS);
  }

  /**
   * Motif LIKE « contient » pour une saisie normalisée (caractères spéciaux échappés).
   */
  public static function containsPattern(string $normalized): string {
    return '%' . addcslashes($normalized, '%_\\') . '%';
  }

  public static function prefixPattern(string $normalized): string {
    return addcslashes($normalized, '%_\\') . '%';
  }

  /**
   * Les deux listes de caractères pour TRANSLATE(from, to), de même longueur.
   *
   * @return array{0: string, 1: string}
   */
  public static function translateArguments(): array {
    return [implode('', array_keys(self::ACCENTS)), implode('', array_values(self::ACCENTS))];
  }
}
