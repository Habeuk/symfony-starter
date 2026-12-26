<?php
declare(strict_types = 1);
namespace App\Seed;

use App\Command\CreateAdminCommand;
use App\Entity\User;
use App\Enum\Role;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * Crée les comptes de test décrits dans un fichier YAML (par défaut data/seed/users.yaml).
 *
 * - Refusé en production.
 * - Chaque compte porte un UUID fixe : un compte dont l'UUID existe déjà est
 *   ignoré sans être modifié (mot de passe compris) ; relançable sans doublon.
 * - Le mot de passe est écrit en clair dans le YAML (comptes jetables) puis haché à l'import.
 * - Tout-ou-rien : à la moindre erreur, rien n'est écrit.
 */
final class UserSeeder {

  public const DEFAULT_FILE = 'users.yaml';

  public function __construct(private readonly EntityManagerInterface $entityManager, private readonly UserRepository $userRepository,
    private readonly UserPasswordHasherInterface $passwordHasher, private readonly ValidatorInterface $validator,
    #[Autowire('%kernel.project_dir%/data/seed')] private readonly string $seedDir, #[Autowire('%kernel.environment%')] private readonly string $environment) {}

  public function seed(?string $file = null, bool $dryRun = false): SeedReport {
    $report = new SeedReport('Comptes de test', $dryRun);
    if ($this->environment === 'prod') {
      $report->addError('Les comptes de test ne peuvent pas être créés en production.');
      return $report;
    }

    $path = $file ?? $this->seedDir . '/' . self::DEFAULT_FILE;
    $entries = $this->loadEntries($path, $report);
    if ($entries === null) {
      return $report;
    }

    /** @var list<array{user: User, label: string, password: string}> $plan */
    $plan = [];
    /** @var array<string, string> $seen valeur unique (uuid, email, téléphone) => référence */
    $seen = [];
    foreach ($entries as $index => $entry) {
      $item = $this->prepareEntry(sprintf('users[%d]', $index), $entry, $seen, $report);
      if ($item !== null) {
        $plan[] = $item;
      }
    }
    if ($report->hasErrors() || $plan === []) {
      return $report;
    }
    foreach ($plan as $item) {
      $report->addCreated($item['label']);
    }
    if ($dryRun) {
      return $report;
    }

    $this->entityManager->wrapInTransaction(function () use ($plan): void {
      foreach ($plan as $item) {
        $item['user']->setHashedPassword($this->passwordHasher->hashPassword($item['user'], $item['password']));
        $this->entityManager->persist($item['user']);
      }
    });
    return $report;
  }

  /**
   * @return list<mixed>|null
   */
  private function loadEntries(string $path, SeedReport $report): ?array {
    if (! is_file($path)) {
      $report->addError(sprintf('Fichier de données introuvable : %s', $path));
      return null;
    }
    try {
      $data = Yaml::parseFile($path);
    }
    catch (\Throwable $e) {
      $report->addError(sprintf('YAML invalide (%s) : %s', $path, $e->getMessage()));
      return null;
    }
    if (! is_array($data) || ! isset($data['users']) || ! is_array($data['users']) || ! array_is_list($data['users'])) {
      $report->addError(sprintf('Le fichier %s doit contenir une liste "users".', $path));
      return null;
    }
    return $data['users'];
  }

  /**
   * @param array<string, string> $seen
   * @return array{user: User, label: string, password: string}|null
   */
  private function prepareEntry(string $ref, mixed $entry, array &$seen, SeedReport $report): ?array {
    if (! is_array($entry)) {
      $report->addError(sprintf('%s : entrée invalide.', $ref));
      return null;
    }
    $uuidValue = is_string($entry['uuid'] ?? null) ? trim($entry['uuid']) : '';
    if (! Uuid::isValid($uuidValue)) {
      $report->addError(sprintf('%s : champ "uuid" manquant ou invalide.', $ref));
      return null;
    }
    $uuid = Uuid::fromString($uuidValue);
    $email = is_string($entry['email'] ?? null) ? mb_strtolower(trim($entry['email'])) : '';
    $label = $email !== '' ? $email : $ref;
    $phone = $this->optionalString($entry, 'phone');

    // Unicité dans le fichier (uuid, email, téléphone).
    foreach ([
      'uuid' => $uuid->toRfc4122(),
      'email' => $email,
      'téléphone' => $phone
    ] as $field => $value) {
      if ($value === null || $value === '') {
        continue;
      }
      $key = $field . ':' . $value;
      if (isset($seen[$key])) {
        $report->addError(sprintf('%s : %s %s déjà utilisé par %s.', $label, $field, $value, $seen[$key]));
        return null;
      }
      $seen[$key] = $label;
    }

    if ($this->userRepository->findOneBy([
      'uuid' => $uuid
    ]) !== null) {
      $report->addSkipped($label . ' (déjà présent)');
      return null;
    }
    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
      $report->addError(sprintf('%s : email manquant ou invalide.', $ref));
      return null;
    }
    $password = is_scalar($entry['password'] ?? null) ? (string) $entry['password'] : '';
    if (mb_strlen($password) < CreateAdminCommand::PASSWORD_MIN_LENGTH) {
      $report->addError(sprintf('%s : "password" manquant ou trop court (%d caractères minimum).', $label, CreateAdminCommand::PASSWORD_MIN_LENGTH));
      return null;
    }

    try {
      $roles = $this->stringList($entry, 'roles', [
        Role::ROLE_USER->value
      ]);
      if (! in_array(Role::ROLE_USER->value, $roles, true)) {
        $roles[] = Role::ROLE_USER->value;
      }
      $user = new User();
      $user->setUuid($uuid);
      $user->setEmail($email);
      $user->phone = $phone;
      $user->setFirstName($this->optionalString($entry, 'firstName'));
      $user->setLastName($this->optionalString($entry, 'lastName'));
      // setRoles lève une exception sur une valeur inconnue.
      $user->setRoles($roles);
    }
    catch (\Throwable $e) {
      $report->addError(sprintf('%s : %s', $label, $e->getMessage()));
      return null;
    }
    $user->setIsVerified($this->bool($entry, 'verified', true));
    $user->setStatus($this->bool($entry, 'status', true));

    // Contraintes de l'entité : e-mail déjà pris en base…
    $violations = $this->validator->validate($user);
    if (count($violations) > 0) {
      foreach ($violations as $violation) {
        $field = $violation->getPropertyPath();
        $report->addError(sprintf('%s : %s%s', $label, $field !== '' ? $field . ' — ' : '', $violation->getMessage()));
      }
      return null;
    }

    $extraRoles = array_diff($roles, [
      Role::ROLE_USER->value
    ]);
    $label .= ($extraRoles !== [] ? ' · ' . implode(', ', $extraRoles) : '') . ($user->isVerified() ? '' : ' · non activé');
    return [
      'user' => $user,
      'label' => $label,
      'password' => $password
    ];
  }

  /**
   * @param array<mixed> $entry
   * @param list<string> $default
   * @return list<string>
   */
  private function stringList(array $entry, string $key, array $default): array {
    if (! array_key_exists($key, $entry)) {
      return $default;
    }
    $value = $entry[$key];
    if (! is_array($value) || ! array_is_list($value)) {
      throw new \InvalidArgumentException(sprintf('"%s" doit être une liste.', $key));
    }
    return array_values(array_unique(array_map(static fn (mixed $v): string => is_scalar($v) ? trim((string) $v) : '', $value)));
  }

  /**
   * @param array<mixed> $entry
   */
  private function optionalString(array $entry, string $key): ?string {
    $value = $entry[$key] ?? null;
    if (! is_scalar($value)) {
      return null;
    }
    $value = trim((string) $value);
    return $value === '' ? null : $value;
  }

  /**
   * @param array<mixed> $entry
   */
  private function bool(array $entry, string $key, bool $default): bool {
    $value = $entry[$key] ?? $default;
    return is_bool($value) ? $value : $default;
  }
}
