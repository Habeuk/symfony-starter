<?php

declare(strict_types=1);

/**
 * Générateur du squelette standard d'une entité (conventions de docs/CONVENTIONS.md).
 *
 * Usage : php bin/generate-entity.php spec.json
 *         php bin/generate-entity.php < spec.json
 *
 * Génère : Entity, DTO, FormType, Repository et VisibilityFilter (référentiel global).
 * Format de la spécification : docs/outillage/generateur-entite.md.
 * Les collections inverses des relations ManyToOne restent à ajouter dans
 * l'entité cible (un rappel est affiché en fin d'exécution). Aucun fichier
 * existant n'est écrasé. La migration reste à produire (make:migration).
 */

$root = getenv('GENERATE_ENTITY_ROOT') ?: dirname(__DIR__);

function fail(string $message): never {
  fwrite(STDERR, $message . "\n");
  exit(1);
}

function q(string $value): string {
  return var_export($value, true);
}

function snake(string $value): string {
  return trim(strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $value) ?? $value), '_');
}

function arr(array $values): string {
  return '[' . implode(', ', array_map('q', array_map('strval', $values))) . ']';
}

function tpl(string $template, array $vars): string {
  foreach ($vars as $key => $value) {
    $template = str_replace('{{' . $key . '}}', (string) $value, $template);
  }
  return $template;
}

function entityProp(array $f): string {
  $base = ['NAME' => $f['name'], 'LABEL' => $f['label'] ?? $f['name']];
  switch ($f['type']) {
    case 'string':
      $required = (bool) ($f['required'] ?? false);
      $t = <<<'PHP'
  /**
   * {{LABEL}}.
   */
  #[ORM\Column(length: {{LENGTH}}{{NULLABLE}})]
  private {{TYPE}} ${{NAME}} = {{DEFAULT}};
PHP;
      return tpl($t, $base + ['LENGTH' => (string) ($f['length'] ?? 255), 'NULLABLE' => $required ? '' : ', nullable: true', 'TYPE' => $required ? 'string' : '?string', 'DEFAULT' => $required ? "''" : 'null']) . "\n\n";
    case 'text':
      $t = <<<'PHP'
  /**
   * {{LABEL}}.
   */
  #[ORM\Column(type: Types::TEXT, nullable: true)]
  private ?string ${{NAME}} = null;
PHP;
      return tpl($t, $base) . "\n\n";
    case 'int':
      $t = <<<'PHP'
  /**
   * {{LABEL}}.
   */
  #[ORM\Column(type: Types::SMALLINT, options: ['default' => {{DEFAULT}}])]
  private int ${{NAME}} = {{DEFAULT}};
PHP;
      return tpl($t, $base + ['DEFAULT' => (string) ($f['default'] ?? 0)]) . "\n\n";
    case 'bool':
      $t = <<<'PHP'
  /**
   * {{LABEL}}.
   */
  #[ORM\Column(options: ['default' => {{DEFAULT}}])]
  private bool ${{NAME}} = {{DEFAULT}};
PHP;
      return tpl($t, $base + ['DEFAULT' => !empty($f['default']) ? 'true' : 'false']) . "\n\n";
    case 'entity':
      $inversed = !empty($f['inversedBy']) ? ", inversedBy: '" . $f['inversedBy'] . "'" : '';
      $t = <<<'PHP'
  /**
   * {{LABEL}}.
   */
  #[ORM\ManyToOne(targetEntity: {{TARGET}}::class{{INVERSED}})]
  #[ORM\JoinColumn(name: '{{COLUMN}}', nullable: {{NULLABLE}}, onDelete: '{{ONDELETE}}')]
  private ?{{TARGET}} ${{NAME}} = null;
PHP;
      return tpl($t, $base + ['TARGET' => $f['target'], 'INVERSED' => $inversed, 'COLUMN' => snake($f['name']) . '_id', 'NULLABLE' => 'true', 'ONDELETE' => $f['onDelete'] ?? 'RESTRICT']) . "\n\n";
  }
  fail('Type de champ non supporté : ' . (string) $f['type']);
}

function entityAccessors(array $f): string {
  $name = $f['name'];
  $label = $f['label'] ?? $name;
  $type = $f['type'];
  $typeStr = match ($type) {
    'int' => 'int',
    'bool' => 'bool',
    'entity' => '?' . $f['target'],
    'text' => '?string',
    default => !empty($f['required']) ? 'string' : '?string',
  };
  if ($type === 'string' || $type === 'text') {
    $required = $type === 'string' && !empty($f['required']);
    if ($required) {
      $expr = !empty($f['uppercase']) ? 'strtoupper(trim($' . $name . '))' : 'trim($' . $name . ')';
      $body = sprintf("    \$this->%s = %s;\n    return \$this;", $name, $expr);
    }
    else {
      $body = sprintf("    \$%s = \$%s !== null ? trim(\$%s) : null;\n    \$this->%s = (\$%s === null || \$%s === '') ? null : \$%s;\n    return \$this;", $name, $name, $name, $name, $name, $name, $name);
    }
  }
  else {
    $body = sprintf("    \$this->%s = \$%s;\n    return \$this;", $name, $name);
  }
  $t = <<<'PHP'
  /**
   * Retourne {{LABEL}}.
   */
  public function get{{CAP}}(): {{TYPE}} {
    return $this->{{NAME}};
  }

  /**
   * Définit {{LABEL}}.
   */
  public function set{{CAP}}({{TYPE}} ${{NAME}}): static {
{{BODY}}
  }
PHP;
  return tpl($t, ['LABEL' => $label, 'CAP' => ucfirst($name), 'TYPE' => $typeStr, 'NAME' => $name, 'BODY' => $body]) . "\n\n";
}

function dtoProperty(array $f, string $vg): string {
  $name = $f['name'];
  $label = $f['label'] ?? $name;
  $type = $f['type'];
  $required = !empty($f['required']);
  $groups = $type === 'entity'
    ? ['self::VIEW', 'self::CREATE', 'self::EDIT', 'self::ADMIN']
    : ['self::VIEW', 'self::LIST', 'self::CREATE', 'self::EDIT', 'self::ADMIN'];
  if (!empty($f['reference']) && $type !== 'entity') {
    $groups[] = 'self::REFERENCE';
  }
  $attrs = [];
  $colType = $type === 'int' ? 'ColumnType::NUMBER' : ($type === 'bool' ? 'ColumnType::BOOLEAN' : 'ColumnType::TEXT');
  $attrs[] = '#[ColumnLabel(' . q($label) . ', type: ' . $colType . ', sortable: ' . (!empty($f['sortable']) ? 'true' : 'false') . ', order: ' . (int) $f['order'] . ')]';
  if (in_array($type, ['string', 'text'], true) && $required) {
    $attrs[] = '#[Assert\\NotBlank(message: ' . q($label . ' est obligatoire.') . ', groups: [' . $vg . '])]';
  }
  if ($type === 'string' && isset($f['length'])) {
    $len = (int) $f['length'];
    $attrs[] = '#[Assert\\Length(max: ' . $len . ', maxMessage: ' . q($label . ' ne doit pas dépasser ' . $len . ' caractères.') . ', groups: [' . $vg . '])]';
  }
  if (!empty($f['regex'])) {
    $attrs[] = '#[Assert\\Regex(pattern: ' . q((string) $f['regex']) . ', message: ' . q((string) ($f['regex_message'] ?? ($label . ' est invalide.'))) . ', groups: [' . $vg . '])]';
  }
  if ($type === 'entity') {
    if ($required) {
      $attrs[] = '#[Assert\\NotNull(message: ' . q($label . ' est obligatoire.') . ', groups: [' . $vg . '])]';
    }
    $attrs[] = '#[EntityReference(entityClass: ' . $f['target'] . '::class)]';
  }
  if ($type === 'int' && (isset($f['min']) || isset($f['max']))) {
    $args = [];
    if (isset($f['min'])) {
      $args[] = 'min: ' . (int) $f['min'];
    }
    if (isset($f['max'])) {
      $args[] = 'max: ' . (int) $f['max'];
    }
    $args[] = 'notInRangeMessage: ' . q((string) ($f['range_message'] ?? ($label . ' est hors de la plage autorisée.')));
    $attrs[] = '#[Assert\\Range(' . implode(', ', $args) . ', groups: [' . $vg . '])]';
  }
  $attrs[] = '#[Groups([' . implode(', ', $groups) . '])]';
  $decl = match ($type) {
    'int' => 'public int $' . $name . ' = ' . (int) ($f['default'] ?? 0) . ';',
    'bool' => 'public bool $' . $name . ' = ' . (!empty($f['default']) ? 'true' : 'false') . ';',
    'entity' => 'public ?' . $f['target'] . 'Dto $' . $name . ' = null;',
    default => 'public ?string $' . $name . ' = null;',
  };
  $t = <<<'PHP'
  /**
   * {{LABEL}}.
   */
{{ATTRS}}
  {{DECL}}
PHP;
  return tpl($t, ['LABEL' => $label, 'ATTRS' => implode("\n", array_map(static fn (string $a): string => '  ' . $a, $attrs)), 'DECL' => $decl]) . "\n\n";
}

function formField(array $f): string {
  $name = $f['name'];
  $label = $f['label'] ?? $name;
  $type = $f['type'];
  $required = !empty($f['required']);
  if ($type === 'string') {
    $t = <<<'PHP'
      ->add('{{NAME}}', TextType::class, [
        'label' => {{LABEL}},
        'required' => {{REQUIRED}},
        'attr' => [
          'placeholder' => {{LABEL}},
          'maxlength' => {{LENGTH}}
        ]
      ])
PHP;
    return tpl($t, ['NAME' => $name, 'LABEL' => q($label), 'REQUIRED' => $required ? 'true' : 'false', 'LENGTH' => (string) ($f['length'] ?? 255)]) . "\n";
  }
  if ($type === 'text') {
    $t = <<<'PHP'
      ->add('{{NAME}}', TextareaType::class, [
        'label' => {{LABEL}},
        'required' => {{REQUIRED}},
        'attr' => [
          'placeholder' => {{LABEL}},
          'rows' => 3
        ]
      ])
PHP;
    return tpl($t, ['NAME' => $name, 'LABEL' => q($label), 'REQUIRED' => $required ? 'true' : 'false']) . "\n";
  }
  if ($type === 'int') {
    $t = <<<'PHP'
      ->add('{{NAME}}', NumberType::class, [
        'label' => {{LABEL}},
        'required' => {{REQUIRED}},
        'scale' => 0,
        'attr' => [
          'min' => {{MIN}},
          'max' => {{MAX}}
        ]
      ])
PHP;
    return tpl($t, ['NAME' => $name, 'LABEL' => q($label), 'REQUIRED' => $required ? 'true' : 'false', 'MIN' => (string) ($f['min'] ?? 0), 'MAX' => (string) ($f['max'] ?? 999999)]) . "\n";
  }
  if ($type === 'bool') {
    $t = <<<'PHP'
      ->add('{{NAME}}', CheckboxType::class, [
        'label' => {{LABEL}},
        'required' => false
      ])
PHP;
    return tpl($t, ['NAME' => $name, 'LABEL' => q($label)]) . "\n";
  }
  if ($type === 'entity') {
    $t = <<<'PHP'
      ->add('{{NAME}}', EntitySelectType::class, [
        'class' => {{TARGET}}::class,
        'label' => {{LABEL}},
        'required' => {{REQUIRED}},
        'attr' => [
          'placeholder' => {{PLACEHOLDER}}
        ],
        'reference' => [
          'display_fields' => {{DISPLAY}},
          'search_fields' => {{SEARCH}},
          'min_length' => 2
        ]
      ])
PHP;
    return tpl($t, ['NAME' => $name, 'TARGET' => $f['target'], 'LABEL' => q($label), 'REQUIRED' => $required ? 'true' : 'false', 'PLACEHOLDER' => q('Sélectionnez ' . mb_strtolower($label)), 'DISPLAY' => '[' . implode(', ', array_map('q', $f['display_fields'] ?? ['name'])) . ']', 'SEARCH' => '[' . implode(', ', array_map('q', $f['search_fields'] ?? ['name'])) . ']']) . "\n";
  }
  fail('Type de champ non supporté : ' . (string) $type);
}

$specFile = $argv[1] ?? null;
if ($specFile !== null && !is_file($specFile)) {
  fail("Fichier de spécification introuvable : {$specFile}");
}
$raw = $specFile !== null ? file_get_contents($specFile) : stream_get_contents(STDIN);
try {
  $spec = json_decode($raw ?: '', true, 512, JSON_THROW_ON_ERROR);
} catch (\Throwable $e) {
  fail('JSON invalide : ' . $e->getMessage());
}
$entity = (string) ($spec['entity'] ?? '');
if (preg_match('/^[A-Z][A-Za-z0-9]*$/', $entity) !== 1) {
  fail('Champ "entity" invalide.');
}
$table = (string) ($spec['table'] ?? snake($entity));
$fields = $spec['fields'] ?? [];
$menu = $spec['menu'] ?? [];
$statusLabel = (string) ($spec['status_label'] ?? 'Actif');
$description = (string) ($spec['description'] ?? "Entité {$entity}.");
// UuidTrait par défaut (convention) ; "uuid": false pour une donnée technique ou éphémère.
$withUuid = ($spec['uuid'] ?? true) !== false;
$roles = $menu['roles'] ?? ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'];
$vg = 'self::CREATE, self::EDIT, self::ADMIN';

$order = 2;
foreach ($fields as &$f) {
  $f['order'] = $f['order'] ?? $order;
  $order = max($order, (int) $f['order']) + 1;
}
unset($f);
$statusOrder = $order;

$unique = [];
foreach (($spec['unique'] ?? []) as $u) {
  $uf = $u['fields'] ?? [];
  if ($uf === []) {
    continue;
  }
  $unique[] = [
    'name' => $u['name'] ?? 'UNIQ_' . strtoupper($table) . '_' . strtoupper(implode('_', array_map('snake', $uf))),
    'fields' => $uf,
    'message' => $u['message'] ?? 'Cette valeur est déjà utilisée.',
  ];
}

$paths = [
  'entity' => $root . "/src/Entity/{$entity}.php",
  'dto' => $root . "/src/DTO/{$entity}Dto.php",
  'form' => $root . "/src/Form/Type/{$entity}FormType.php",
  'repo' => $root . "/src/Repository/{$entity}Repository.php",
  'filter' => $root . "/src/Security/QueryFilter/Entity/{$entity}VisibilityFilter.php",
];
foreach ($paths as $path) {
  if (file_exists($path)) {
    fail("Le fichier existe déjà : {$path}");
  }
}

$hasEntity = false;
$hasTypes = false;
$hasString = false;
$hasText = false;
$hasInt = false;
$hasBool = false;
$reminders = [];
$entityProps = '';
$entityAccessors = '';
$dtoProps = '';
$formFields = '';
$targets = [];
foreach ($fields as $f) {
  $type = (string) $f['type'];
  $hasEntity = $hasEntity || $type === 'entity';
  $hasTypes = $hasTypes || in_array($type, ['text', 'int', 'bool'], true);
  $hasString = $hasString || $type === 'string';
  $hasText = $hasText || $type === 'text';
  $hasInt = $hasInt || $type === 'int';
  $hasBool = $hasBool || $type === 'bool';
  $entityProps .= entityProp($f);
  $entityAccessors .= entityAccessors($f);
  $dtoProps .= dtoProperty($f, $vg);
  $formFields .= formField($f);
  if ($type === 'entity') {
    $targets[] = (string) $f['target'];
    if (!empty($f['inversedBy'])) {
      $reminders[] = "Ajouter la collection inverse {$f['target']}::{$f['inversedBy']} (initialisation + add/remove).";
    }
  }
}

$title = '';
foreach ($fields as $f) {
  if (($f['name'] ?? '') === 'name') {
    $title = <<<'PHP'
  /**
   * Retourne le libellé pour l'affichage générique (BaseDto::title).
   */
  public function getTitle(): string {
    return $this->name;
  }

PHP;
    break;
  }
}

$entityUses = [
  "use App\\DTO\\{$entity}Dto;",
  'use App\\Enum\\ScopeEnum;',
  "use App\\Repository\\{$entity}Repository;",
  'use Doctrine\\ORM\\Mapping as ORM;',
  'use Habeuk\\HbkSymfony\\Attribute\\MenuFrontendConfig;',
  'use Habeuk\\HbkSymfony\\Enum\\PermissionEnum;',
  'use Habeuk\\HbkSymfony\\Shared\\Doctrine\\AbstractBaseEntity;',
  'use Habeuk\\HbkSymfony\\Shared\\Doctrine\\Traits\\StatusTrait;',
  'use Habeuk\\HbkSymfony\\Shared\\Doctrine\\Traits\\TimestampableTrait;',
  'use Symfony\\Component\\ObjectMapper\\Attribute\\Map;',
];
if ($withUuid) {
  $entityUses[] = 'use Habeuk\\HbkSymfony\\Shared\\Doctrine\\Traits\\UuidTrait;';
}
if ($hasTypes) {
  $entityUses[] = 'use Doctrine\\DBAL\\Types\\Types;';
}
if ($unique !== []) {
  $entityUses[] = 'use Symfony\\Bridge\\Doctrine\\Validator\\Constraints\\UniqueEntity;';
}
sort($entityUses);

$entityAttrs = [
  "#[Map(target: {$entity}Dto::class)]",
  "#[ORM\\Entity(repositoryClass: {$entity}Repository::class)]",
  '#[ORM\\Table(name: ' . q($table) . ')]',
];
foreach ($unique as $u) {
  $entityAttrs[] = '#[ORM\\UniqueConstraint(name: ' . q($u['name']) . ', fields: ' . arr($u['fields']) . ')]';
  $entityAttrs[] = '#[UniqueEntity(fields: ' . arr($u['fields']) . ', message: ' . q($u['message']) . ')]';
}
$entityAttrs[] = tpl(<<<'PHP'
#[MenuFrontendConfig(
  enabled: true,
  label: {{LABEL}},
  entity: {{ENTITY}},
  icon: {{ICON}},
  order: {{ORDER}},
  permissions: [
    PermissionEnum::VIEW,
    PermissionEnum::CREATE,
    PermissionEnum::EDIT,
    PermissionEnum::DELETE
  ],
  scope: ScopeEnum::GLOBAL,
  requireOwnership: false,
  roles: {{ROLES}}
)]
PHP, ['LABEL' => q((string) ($menu['label'] ?? $entity)), 'ENTITY' => q($entity), 'ICON' => q((string) ($menu['icon'] ?? 'pi pi-file')), 'ORDER' => (string) (int) ($menu['order'] ?? 0), 'ROLES' => '[' . implode(', ', array_map(static fn ($r): string => q((string) $r), $roles)) . ']']);
$entityAttrs[] = '#[ORM\\HasLifecycleCallbacks]';

$entityPhp = tpl(<<<'PHP'
<?php

declare(strict_types=1);

namespace App\Entity;

{{USES}}

/**
 * {{DESCRIPTION}}
 */
{{ATTRS}}
class {{ENTITY}} extends AbstractBaseEntity {

  use TimestampableTrait;
  use StatusTrait;
{{UUID}}
{{PROPS}}  public function __construct() {
    $now = new \DateTimeImmutable();
    $this->createdAt = $now;
    $this->updatedAt = $now;
    // StatusTrait met false par défaut : une donnée créée par l'administration est active.
    $this->activate();
  }

{{ACCESSORS}}{{TITLE}}}
PHP, ['UUID' => $withUuid ? "  use UuidTrait;\n" : '', 'USES' => implode("\n", $entityUses), 'ENTITY' => $entity, 'DESCRIPTION' => $description, 'ATTRS' => implode("\n", $entityAttrs), 'PROPS' => $entityProps, 'ACCESSORS' => $entityAccessors, 'TITLE' => $title]);

$dtoUses = [
  "use App\\Entity\\{$entity};",
  'use Habeuk\\HbkSymfony\\Attribute\\ColumnLabel;',
  'use Habeuk\\HbkSymfony\\DTO\\BaseDto;',
  'use Habeuk\\HbkSymfony\\Enum\\ColumnType;',
  'use Symfony\\Component\\ObjectMapper\\Attribute\\Map;',
  'use Symfony\\Component\\Serializer\\Attribute\\Groups;',
  'use Symfony\\Component\\Validator\\Constraints as Assert;',
];
if ($hasEntity) {
  $dtoUses[] = 'use Habeuk\\HbkSymfony\\Attribute\\EntityReference;';
  foreach (array_unique($targets) as $target) {
    $dtoUses[] = "use App\\Entity\\{$target};";
  }
}
$dtoUses = array_values(array_unique($dtoUses));
sort($dtoUses);
$dtoProps .= tpl(<<<'PHP'
  /**
   * Élément actif ou désactivé.
   */
  #[ColumnLabel({{LABEL}}, type: ColumnType::BOOLEAN, order: {{ORDER}})]
  #[Groups([self::VIEW, self::LIST, self::CREATE, self::EDIT, self::ADMIN])]
  public bool $status = true;
PHP, ['LABEL' => q($statusLabel), 'ORDER' => (string) $statusOrder]) . "\n";
$dtoPhp = tpl(<<<'PHP'
<?php

declare(strict_types=1);

namespace App\DTO;

{{USES}}

/**
 * DTO de {{ENTITY}}.
 */
#[Map(target: {{ENTITY}}::class)]
class {{ENTITY}}Dto extends BaseDto {

{{PROPS}}}
PHP, ['USES' => implode("\n", $dtoUses), 'ENTITY' => $entity, 'PROPS' => $dtoProps]);

$formUses = [
  "use App\\DTO\\{$entity}Dto;",
  'use App\\Entity\\User;',
  'use Symfony\\Component\\Form\\AbstractType;',
  'use Symfony\\Component\\Form\\Extension\\Core\\Type\\CheckboxType;',
  'use Symfony\\Component\\Form\\Extension\\Core\\Type\\SubmitType;',
  'use Symfony\\Component\\Form\\FormBuilderInterface;',
  'use Symfony\\Component\\OptionsResolver\\OptionsResolver;',
];
if ($hasString) {
  $formUses[] = 'use Symfony\\Component\\Form\\Extension\\Core\\Type\\TextType;';
}
if ($hasText) {
  $formUses[] = 'use Symfony\\Component\\Form\\Extension\\Core\\Type\\TextareaType;';
}
if ($hasInt) {
  $formUses[] = 'use Symfony\\Component\\Form\\Extension\\Core\\Type\\NumberType;';
}
if ($hasEntity) {
  $formUses[] = 'use Habeuk\\HbkSymfony\\Form\\Type\\EntitySelectType;';
  foreach (array_unique($targets) as $target) {
    $formUses[] = "use App\\Entity\\{$target};";
  }
}
$formUses = array_values(array_unique($formUses));
sort($formUses);
$formFields .= tpl(<<<'PHP'
      ->add('status', CheckboxType::class, [
        'label' => {{LABEL}},
        'required' => false
      ])
      ->add('submit', SubmitType::class, [
        'label' => 'Enregistrer',
        'attr' => [
          'class' => 'btn btn-primary'
        ]
      ]);
PHP, ['LABEL' => q($statusLabel)]);
$formPhp = tpl(<<<'PHP'
<?php

declare(strict_types=1);

namespace App\Form\Type;

{{USES}}

/**
 * Formulaire générique de {{ENTITY}}.
 *
 * @extends AbstractType<null>
 */
class {{ENTITY}}FormType extends AbstractType {

  public function buildForm(FormBuilderInterface $builder, array $options): void {
    $builder
{{FIELDS}}
  }

  public function configureOptions(OptionsResolver $resolver): void {
    $resolver->setDefaults([
      'data_class' => {{ENTITY}}Dto::class,
      'current_user' => null,
      'csrf_protection' => false
    ]);
    $resolver->setAllowedTypes('current_user', [
      'null',
      User::class
    ]);
  }

}
PHP, ['USES' => implode("\n", $formUses), 'ENTITY' => $entity, 'FIELDS' => $formFields]);

$repoPhp = tpl(<<<'PHP'
<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\{{ENTITY}};
use Doctrine\Persistence\ManagerRegistry;
use Habeuk\HbkSymfony\Repository\BaseRepository;
use Habeuk\HbkSymfony\Security\QueryFilter\EntityVisibilityFilter;

/**
 * Repository de {{ENTITY}}.
 *
 * @extends BaseRepository<{{ENTITY}}>
 */
class {{ENTITY}}Repository extends BaseRepository {

  public function __construct(ManagerRegistry $registry, EntityVisibilityFilter $entityVisibilityFilter) {
    parent::__construct($registry, {{ENTITY}}::class, $entityVisibilityFilter);
  }

}
PHP, ['ENTITY' => $entity]);

$filterPhp = tpl(<<<'PHP'
<?php

declare(strict_types=1);

namespace App\Security\QueryFilter\Entity;

use App\Entity\{{ENTITY}};
use Doctrine\ORM\QueryBuilder;
use Habeuk\HbkSymfony\Security\QueryFilter\Entity\AbstractQueryVisibilityFilter;
use Habeuk\HbkSymfony\Shared\Doctrine\BaseUser;

/**
 * Filtre de visibilité pour {{ENTITY}}.
 */
final readonly class {{ENTITY}}VisibilityFilter extends AbstractQueryVisibilityFilter {

  public function supports(string $entityClass): bool {
    return $entityClass === {{ENTITY}}::class;
  }

  public function apply(QueryBuilder $qb, BaseUser $user, string $rootAlias, string $entityClass): void {
    // Référentiel global : la visibilité est contrôlée par MenuFrontendConfig.
  }

}
PHP, ['ENTITY' => $entity]);

$contents = ['entity' => $entityPhp, 'dto' => $dtoPhp, 'form' => $formPhp, 'repo' => $repoPhp, 'filter' => $filterPhp];
foreach ($contents as $key => $content) {
  @mkdir(dirname($paths[$key]), 0775, true);
  file_put_contents($paths[$key], $content);
  echo "Généré : {$paths[$key]}\n";
}
foreach (array_unique($reminders) as $reminder) {
  echo "Rappel : {$reminder}\n";
}
